<?php

/**
 * Download System
 * Secure file delivery: one time opaque tokens, server side permission
 * validation, streamed output with resume support and accurate counters.
 *
 * @package DownloadSystem
 * @version 1.0.0
 * @author Rumpa
 * @copyright Rumpa
 * @website https://abruar.online/abruar
 */

if (!defined('SMF'))
	die('Hacking attempt...');

/**
 * Create (or reuse) a single use download token for a member/guest.
 *
 * @param int $id_file
 * @param int $id_version 0 = latest version.
 * @return string The opaque token.
 */
function ds_create_download_token($id_file, $id_version = 0)
{
	global $smcFunc, $user_info;

	$id_file = (int) $id_file;
	$id_version = (int) $id_version;
	$id_member = (int) $user_info['id'];
	$now = time();

	// Housekeeping: drop expired tokens now and then.
	if (random_int(1, 50) === 1)
		$smcFunc['db_query']('', '
			DELETE FROM {db_prefix}ds_tokens
			WHERE expires_at < {int:now} OR used = 1 AND created_at < {int:old}',
			array('now' => $now, 'old' => $now - 3600)
		);

	$request = $smcFunc['db_query']('', '
		SELECT token
		FROM {db_prefix}ds_tokens
		WHERE id_file = {int:file}
			AND id_version = {int:version}
			AND id_member = {int:member}
			AND used = 0
			AND expires_at > {int:now}
		LIMIT 1',
		array(
			'file' => $id_file,
			'version' => $id_version,
			'member' => $id_member,
			'now' => $now,
		)
	);
	$row = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (!empty($row['token']))
		return $row['token'];

	$token = hash('sha256', random_bytes(32));

	$smcFunc['db_insert']('ignore',
		'{db_prefix}ds_tokens',
		array(
			'token' => 'string',
			'id_file' => 'int',
			'id_version' => 'int',
			'id_member' => 'int',
			'created_at' => 'int',
			'expires_at' => 'int',
			'used' => 'int',
		),
		array($token, $id_file, $id_version, $id_member, $now, $now + 900, 0),
		array('token')
	);

	return $token;
}

/**
 * Consume a token: must exist, be unused, unexpired and belong to the
 * current member for this file/version.
 *
 * @param string $token
 * @param int $id_file
 * @param int $id_version 0 = latest.
 * @return bool
 */
function ds_consume_download_token($token, $id_file, $id_version)
{
	global $smcFunc, $user_info;

	if (!is_string($token) || preg_match('~^[a-f0-9]{64}$~', $token) !== 1)
		return false;

	$now = time();

	$request = $smcFunc['db_query']('', '
		SELECT id_member, id_version, expires_at, used
		FROM {db_prefix}ds_tokens
		WHERE token = {string:token}
		LIMIT 1',
		array('token' => $token)
	);
	$row = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (empty($row) || (int) $row['used'] === 1 || (int) $row['expires_at'] < $now)
		return false;

	if ((int) $row['id_member'] !== (int) $user_info['id'])
		return false;

	// A version specific token is required for a version specific download.
	if ((int) $row['id_version'] !== (int) $id_version)
		return false;

	$smcFunc['db_query']('', '
		UPDATE {db_prefix}ds_tokens
		SET used = 1
		WHERE token = {string:token}',
		array('token' => $token)
	);

	return true;
}

/**
 * Record the download in history and update counters, unless the same
 * member/visitor already downloaded this file version inside the dedupe
 * window (prevents refresh inflation without relying on IP addresses).
 *
 * @param array $file
 * @param array $version
 * @return bool True when this download was counted as unique.
 */
function ds_record_download($file, $version)
{
	global $smcFunc, $user_info, $modSettings;

	$id_file = (int) $file['id_file'];
	$id_version = (int) (!empty($version['id_version']) ? $version['id_version'] : 0);
	$id_member = (int) $user_info['id'];
	$now = time();
	$window = (int) (!empty($modSettings['ds_dedupe_window']) ? $modSettings['ds_dedupe_window'] : 86400);
	$identity = $id_member > 0 ? 'm' . $id_member : 'g' . ds_guest_hash();

	$already = $smcFunc['db_query']('', '
		SELECT COUNT(*)
		FROM {db_prefix}ds_download_log
		WHERE id_file = {int:file}
			AND id_version = {int:version}
			AND identity = {string:identity}
			AND downloaded_at > {int:cutoff}',
		array(
			'file' => $id_file,
			'version' => $id_version,
			'identity' => $identity,
			'cutoff' => $now - (int) $window,
		)
	);
	list ($counted) = $smcFunc['db_fetch_row']($already);
	$smcFunc['db_free_result']($already);

	$smcFunc['db_insert']('insert',
		'{db_prefix}ds_download_log',
		array(
			'id_file' => 'int',
			'id_version' => 'int',
			'id_member' => 'int',
			'member_name' => 'string',
			'identity' => 'string',
			'day' => 'string',
			'month' => 'string',
			'downloaded_at' => 'int',
			'status' => 'string',
		),
		array(
			$id_file,
			$id_version,
			$id_member,
			(string) $user_info['name'],
			$identity,
			gmdate('Y-m-d', $now),
			gmdate('Y-m', $now),
			$now,
			$counted > 0 ? 'deduped' : 'completed',
		),
		array('id_dl')
	);

	if ($counted > 0)
		return false;

	$smcFunc['db_query']('', '
		UPDATE {db_prefix}ds_files
		SET downloads = downloads + 1
		WHERE id_file = {int:file}',
		array('file' => $id_file)
	);

	if ($id_version > 0)
		$smcFunc['db_query']('', '
			UPDATE {db_prefix}ds_versions
			SET downloads = downloads + 1
			WHERE id_version = {int:version}',
			array('version' => $id_version)
		);

	return true;
}

/**
 * ?action=downloads;sa=download: deliver a file.
 */
function dsDeliver()
{
	global $smcFunc, $txt, $modSettings, $user_info;

	isAllowedTo('download_view');

	$id_file = isset($_GET['dl']) ? (int) $_GET['dl'] : 0;
	$token = isset($_REQUEST['token']) ? (string) $_REQUEST['token'] : '';

	$file = ds_get_file_or_fail($id_file);
	$id_file = (int) $file['id_file'];

	// Files that are disabled or not approved cannot be delivered.
	if ((!empty($file['disabled']) || $file['status'] !== 'approved') && !ds_can_moderate() && (int) $file['id_member'] !== (int) $user_info['id'])
		fatal_lang_error('ds_err_not_allowed', false);

	// Load the requested version (latest when none given).
	$id_version = isset($_GET['v']) ? (int) $_GET['v'] : 0;

	$request = $smcFunc['db_query']('', '
		SELECT id_version, version, filename, stored_name, filesize, mime_type, fileext, is_latest, released_at
		FROM {db_prefix}ds_versions
		WHERE id_file = {int:file}' . ($id_version > 0 ? '
			AND id_version = {int:version}' : '') . '
		ORDER BY is_latest DESC, released_at DESC, id_version DESC
		LIMIT 1',
		$id_version > 0 ? array('file' => $id_file, 'version' => $id_version) : array('file' => $id_file)
	);
	$version = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (empty($version))
		fatal_lang_error('ds_err_not_found', false);

	// Historical versions can be locked to latest only.
	if (empty($version['is_latest']) && empty($modSettings['ds_keep_old_versions']) && !ds_can_moderate())
		fatal_lang_error('ds_err_old_version', false);

	// The token must exist, be unused, unexpired and bound to this viewer.
	if (!ds_consume_download_token($token, $id_file, (int) $version['id_version']))
	{
		ds_log('download_denied', 'token:' . $id_file . ' v' . (int) $version['id_version'], $id_file);
		fatal_lang_error('ds_err_bad_token', false);
	}

	// Rate limiting protects bandwidth and abuse.
	ds_check_rate('download');

	$path = ds_resolve_stored_path($version['stored_name']);
	if ($path === '' || !is_file($path) || !is_readable($path))
	{
		ds_log('download_failed', 'missing:' . $id_file, $id_file);
		fatal_lang_error('ds_err_missing', false);
	}

	ds_record_download($file, $version);

	ds_stream_file($path, $version['mime_type'], $version['filename'], (int) $version['filesize']);
}

/**
 * Stream a file from protected storage to the client with resume support.
 * Never loads the whole file into memory.
 *
 * @param string $path
 * @param string $mime_type
 * @param string $filename
 * @param int $size
 */
function ds_stream_file($path, $mime_type, $filename, $size)
{
	$filename = ds_safe_display_name($filename);

	while (@ob_get_level() > 0)
		@ob_end_clean();

	header_remove('content-encoding');
	header('content-type: ' . strtr((string) $mime_type, array("\r" => '', "\n" => '')));
	header('content-disposition: attachment; filename="' . strtr($filename, array('"' => '', '\\' => '')) . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
	header('x-content-type-options: nosniff');
	header('cache-control: private, max-age=0, no-cache');
	header('accept-ranges: bytes');
	header('content-length: ' . (int) $size);
	header('last-modified: ' . gmdate('D, d M Y H:i:s', filemtime($path)) . ' GMT');

	@set_time_limit(600);

	// Range request handling for resumable downloads.
	$start = 0;
	$end = (int) $size - 1;

	if (isset($_SERVER['HTTP_RANGE']) && preg_match('~^bytes=(\d*)-(\d*)$~', trim($_SERVER['HTTP_RANGE']), $match))
	{
		if ($match[1] !== '')
			$start = (int) $match[1];
		if ($match[2] !== '')
			$end = min((int) $match[2], $end);

		if ($start > $end || $start >= $size)
		{
			send_http_status(416);
			header('content-range: bytes */' . (int) $size);
			die();
		}

		send_http_status(206);
		header('content-range: bytes ' . $start . '-' . $end . '/' . (int) $size);
		header('content-length: ' . ($end - $start + 1));
	}

	$fp = fopen($path, 'rb');
	if ($fp === false)
		die();

	fseek($fp, $start);
	$chunk = 64 * 1024;
	$remaining = $end - $start + 1;

	while (!feof($fp) && $remaining > 0 && !connection_aborted())
	{
		$buffer = fread($fp, min($chunk, $remaining));
		if ($buffer === false)
			break;
		echo $buffer;
		flush();
		$remaining -= strlen($buffer);
	}
	fclose($fp);

	die();
}

/**
 * ?action=downloads;sa=media: serve a screenshot or thumbnail inline, with
 * the same permission checks as the file itself.
 */
function dsMedia()
{
	global $smcFunc;

	isAllowedTo('download_view');

	$id_file = isset($_GET['dl']) ? (int) $_GET['dl'] : 0;
	$id_shot = isset($_GET['shot']) ? (int) $_GET['shot'] : 0;
	$is_thumb = isset($_GET['thumb']);

	$file = ds_get_file_or_fail($id_file);
	if (!empty($file['disabled']) && !ds_can_moderate())
		fatal_lang_error('ds_err_not_allowed', false);

	$stored_name = '';
	$mime = 'image/png';

	if ($is_thumb && !empty($file['thumbnail']))
	{
		$stored_name = $file['thumbnail'];
		$mime = 'image/png';
	}
	elseif ($id_shot > 0)
	{
		$request = $smcFunc['db_query']('', '
			SELECT stored_name, mime_type
			FROM {db_prefix}ds_screenshots
			WHERE id_shot = {int:shot} AND id_file = {int:file}
			LIMIT 1',
			array('shot' => $id_shot, 'file' => (int) $file['id_file'])
		);
		$shot = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);

		if (empty($shot))
			fatal_lang_error('ds_err_not_found', false);

		$stored_name = $shot['stored_name'];
		$mime = $shot['mime_type'];
	}

	$path = ds_resolve_stored_path($stored_name);
	if ($path === '' || !is_file($path))
		fatal_lang_error('ds_err_not_found', false);

	$size = (int) filesize($path);

	while (@ob_get_level() > 0)
		@ob_end_clean();

	header_remove('content-encoding');
	header('content-type: ' . strtr($mime, array("\r" => '', "\n" => '')));
	header('content-length: ' . $size);
	header('x-content-type-options: nosniff');
	header('cache-control: private, max-age=86400');
	header('content-disposition: inline');

	@readfile($path) or print file_get_contents($path);
	die();
}
