<?php

/**
 * Download System
 * Shared helper functions: storage, validation, logging, categories,
 * rate limiting, counters and permissions.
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
 * HTML escape for template output.
 *
 * @param string $value
 * @return string
 */
function ds_h($value)
{
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}


/**
 * Hidden CSRF token field for a form, using the SMF 2.1 token scheme.
 * Creates the token on first use within the request.
 *
 * @param string $action Token action, e.g. 'ds-user' or 'ds-admin'.
 * @return string Hidden input HTML.
 */
function ds_token_field($action)
{
	global $context;

	if (empty($context[$action . '_token']))
		createToken($action);

	return '<input type="hidden" name="' . $context[$action . '_token_var'] . '" value="' . $context[$action . '_token'] . '" />';
}

/**
 * Hard blocklist of extensions that can never be accepted, even if an
 * administrator adds them to the approved list.
 *
 * @return array
 */
function ds_forbidden_extensions()
{
	return array(
		'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phps', 'phtml', 'pht',
		'phar', 'cgi', 'pl', 'py', 'sh', 'bash', 'asp', 'aspx', 'jsp', 'jspx',
		'htaccess', 'htpasswd', 'shtml', 'dll', 'so', 'bin', 'run', 'exe',
	);
}

/**
 * The directory where download files are stored.
 *
 * @return string
 */
function ds_storage_dir()
{
	global $boarddir, $modSettings;

	$path = !empty($modSettings['ds_storage_path']) ? trim($modSettings['ds_storage_path']) : '';
	if ($path === '')
		$path = $boarddir . '/ds_files';

	return rtrim(strtr($path, array('\\' => '/')), '/');
}

/**
 * Make sure the storage directory exists and is protected against direct
 * web access and script execution.
 *
 * @param string|null $dir
 * @return bool True on success.
 */
function ds_ensure_storage_dir($dir = null)
{
	$dir = $dir === null ? ds_storage_dir() : $dir;

	if (!is_dir($dir))
	{
		if (!@mkdir($dir, 0755, true) && !is_dir($dir))
			return false;
	}

	$htaccess = $dir . '/.htaccess';
	if (!file_exists($htaccess))
	{
		$rules = "# Download System - deny all direct web access\n"
			. "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
			. "<IfModule !mod_authz_core.c>\n\tOrder Deny,Allow\n\tDeny from all\n</IfModule>\n"
			. "<FilesMatch \"\\.(php|phtml|php[0-9]|phar|cgi|pl|py|sh)$\">\n\tRequire all denied\n</FilesMatch>\n";
		@file_put_contents($htaccess, $rules);
		@chmod($htaccess, 0644);
	}

	// Guard files for servers that ignore .htaccess.
	foreach (array('index.php', 'index.html') as $guard)
	{
		$guard_file = $dir . '/' . $guard;
		if (!file_exists($guard_file))
		{
			$content = $guard === 'index.php'
				? "<?php\nheader('HTTP/1.1 403 Forbidden');\ndie('Forbidden');\n"
				: '<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>403 Forbidden</h1></body></html>';
			@file_put_contents($guard_file, $content);
			@chmod($guard_file, 0644);
		}
	}

	return is_dir($dir) && is_writable($dir);
}

/**
 * List of administrator-approved file extensions.
 *
 * @return array
 */
function ds_allowed_extensions()
{
	global $modSettings;

	$exts = !empty($modSettings['ds_allowed_ext']) ? $modSettings['ds_allowed_ext'] : 'zip,apk,pdf,png,jpg,jpeg,gif,webp,mp3,ogg,wav,mp4,webm,txt,7z,tar,gz,docx,xlsx,pptx,rtf,odt,epub';
	$exts = explode(',', strtolower($exts));
	$exts = array_map('trim', $exts);
	$exts = array_filter($exts, function($ext) {
		return preg_match('~^[a-z0-9]{1,16}$~', $ext) === 1 && !in_array($ext, ds_forbidden_extensions());
	});

	return array_values(array_unique($exts));
}

/**
 * Map a file extension to the set of MIME types that are acceptable for it.
 *
 * @param string $ext
 * @return array
 */
function ds_ext_mime_whitelist($ext)
{
	$map = array(
		'zip' => array('application/zip', 'application/x-zip-compressed', 'application/x-zip', 'multipart/x-zip', 'application/octet-stream'),
		'7z' => array('application/x-7z-compressed'),
		'tar' => array('application/x-tar'),
		'gz' => array('application/gzip', 'application/x-gzip', 'application/x-tar'),
		'apk' => array('application/vnd.android.package-archive', 'application/zip', 'application/x-zip-compressed', 'application/java-archive', 'application/octet-stream'),
		'pdf' => array('application/pdf', 'application/x-pdf'),
		'docx' => array('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'),
		'xlsx' => array('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'),
		'pptx' => array('application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'),
		'odt' => array('application/vnd.oasis.opendocument.text', 'application/zip'),
		'epub' => array('application/epub+zip', 'application/zip'),
		'rtf' => array('application/rtf', 'text/rtf', 'application/msword'),
		'txt' => array('text/plain', 'text/x-plain', 'text/html'),
		'png' => array('image/png'),
		'jpg' => array('image/jpeg'),
		'jpeg' => array('image/jpeg'),
		'gif' => array('image/gif'),
		'webp' => array('image/webp'),
		'mp3' => array('audio/mpeg', 'audio/mp3', 'audio/x-mpeg'),
		'ogg' => array('audio/ogg', 'application/ogg', 'audio/vorbis'),
		'wav' => array('audio/wav', 'audio/x-wav', 'audio/wave', 'audio/vnd.wave'),
		'mp4' => array('video/mp4', 'audio/mp4'),
		'webm' => array('video/webm', 'audio/webm'),
	);

	return isset($map[$ext]) ? $map[$ext] : array();
}

/**
 * Validate an uploaded file against extension whitelist, sniffed MIME type
 * and content structure. Client supplied data is never trusted.
 *
 * @param string $tmp_file Path to the uploaded/temporary file.
 * @param string $original_name Client supplied file name.
 * @return array array('ext' => ..., 'mime' => ...)
 */
function ds_validate_upload($tmp_file, $original_name)
{
	global $txt;

	if (!is_file($tmp_file) || filesize($tmp_file) === 0)
		fatal_lang_error('ds_err_empty_file', false);

	// Extension from the client name is only used as a hint; it must be whitelisted.
	$dot = strrpos($original_name, '.');
	$ext = $dot !== false ? strtolower(substr($original_name, $dot + 1)) : '';
	if ($ext === '' || preg_match('~^[a-z0-9]{1,16}$~', $ext) !== 1 || in_array($ext, ds_forbidden_extensions()) || !in_array($ext, ds_allowed_extensions()))
		fatal_lang_error('ds_err_bad_ext', false);

	// Sniff the real MIME type from the content.
	if (function_exists('finfo_open'))
	{
		$finfo = finfo_open(FILEINFO_MIME_TYPE);
		$mime = finfo_file($finfo, $tmp_file);
		finfo_close($finfo);
	}
	else
		$mime = function_exists('mime_content_type') ? mime_content_type($tmp_file) : '';

	$mime = strtolower(trim((string) $mime));
	$allowed_mimes = ds_ext_mime_whitelist($ext);

	if (empty($allowed_mimes) || ($mime !== '' && !in_array($mime, $allowed_mimes)))
		fatal_lang_error('ds_err_bad_mime', false);

	// Structure checks: images must really be images, archives must really be archives.
	if (in_array($ext, array('png', 'jpg', 'jpeg', 'gif', 'webp')))
	{
		$info = @getimagesize($tmp_file);
		if ($info === false)
			fatal_lang_error('ds_err_bad_mime', false);

		$image_mimes = array(
			IMAGETYPE_PNG => 'image/png',
			IMAGETYPE_JPEG => 'image/jpeg',
			IMAGETYPE_GIF => 'image/gif',
			IMAGETYPE_WEBP => 'image/webp',
		);
		if (!isset($image_mimes[$info[2]]) || !in_array($image_mimes[$info[2]], $allowed_mimes))
			fatal_lang_error('ds_err_bad_mime', false);
	}
	elseif ($ext === 'pdf' && substr((string) @file_get_contents($tmp_file, false, null, 0, 5), 0, 5) !== '%PDF-')
		fatal_lang_error('ds_err_bad_mime', false);
	elseif (in_array($ext, array('zip', 'docx', 'xlsx', 'pptx', 'odt', 'epub', 'apk')) && substr((string) @file_get_contents($tmp_file, false, null, 0, 4), 0, 2) !== 'PK')
		fatal_lang_error('ds_err_bad_mime', false);

	// Optional administrator configured malware scanner.
	ds_run_malware_scan($tmp_file, $original_name);

	return array('ext' => $ext, 'mime' => $mime !== '' ? $mime : $allowed_mimes[0]);
}

/**
 * Run the optional administrator configured malware scanner on a file.
 *
 * @param string $tmp_file
 * @param string $original_name
 */
function ds_run_malware_scan($tmp_file, $original_name)
{
	global $modSettings, $txt;

	$scanner = !empty($modSettings['ds_malware_scanner']) ? trim($modSettings['ds_malware_scanner']) : '';
	if ($scanner === '')
		return;

	// Only an existing, executable, absolute path is accepted.
	if ($scanner[0] !== '/' || !is_file($scanner) || !is_executable($scanner))
		return;

	@exec(escapeshellcmd($scanner) . ' --stdout ' . escapeshellarg($tmp_file) . ' > /dev/null 2>&1', $output, $return);

	// The scanner only reports "clean" on exit code 0.
	if ($return !== 0)
	{
		ds_log('malware_block', $txt['ds_log_malware_found'] . ': ' . $original_name);
		fatal_lang_error('ds_err_malware', false);
	}
}

/**
 * Move a validated upload into protected storage under an opaque name.
 *
 * @param string $tmp_file
 * @param string $original_name
 * @return array array('stored_name' => ..., 'ext' => ..., 'mime' => ..., 'size' => ..., 'filename' => ...)
 */
function ds_store_uploaded_file($tmp_file, $original_name)
{
	global $txt, $modSettings;

	$max = (int) (!empty($modSettings['ds_max_filesize']) ? $modSettings['ds_max_filesize'] : 10485760);
	if (filesize($tmp_file) > $max)
		fatal_lang_error('ds_err_too_large', false);

	if (!ds_ensure_storage_dir())
		fatal_lang_error('ds_err_no_storage', false);

	$check = ds_validate_upload($tmp_file, $original_name);

	// Everything is stored with a .bin suffix and an opaque random name so no
	// web server configuration can ever execute or guess it. The original
	// extension is kept in the database only.
	$stored = 'ds_' . bin2hex(random_bytes(20)) . '.bin';
	$target = ds_storage_dir() . '/' . $stored;

	if (!@move_uploaded_file($tmp_file, $target) && !@rename($tmp_file, $target))
		fatal_lang_error('ds_err_no_storage', false);
	@chmod($target, 0644);

	return array(
		'stored_name' => $stored,
		'ext' => $check['ext'],
		'mime' => $check['mime'],
		'size' => (int) filesize($target),
		'filename' => ds_safe_display_name($original_name),
	);
}

/**
 * Sanitize a client supplied display name.
 *
 * @param string $name
 * @return string
 */
function ds_safe_display_name($name)
{
	$name = trim(preg_replace('~[\x00-\x1f\\\\/:*?"<>|]~', '', (string) $name));
	if ($name === '')
		$name = 'file';

	return mb_substr($name, 0, 190);
}

/**
 * Resolve and validate a stored file name against the storage directory.
 * Prevents any form of path traversal.
 *
 * @param string $stored_name
 * @return string Absolute path, or '' when invalid.
 */
function ds_resolve_stored_path($stored_name)
{
	$dir = ds_storage_dir();

	// The stored name format is strictly controlled by this system.
	if (!is_string($stored_name) || preg_match('~^ds_[a-f0-9]{40}\.bin$~', $stored_name) !== 1)
		return '';

	$real_dir = realpath($dir);
	if ($real_dir === false)
		return '';

	$real_file = realpath($dir . '/' . $stored_name);
	if ($real_file === false || strpos($real_file, $real_dir . '/') !== 0 || basename($real_file) !== $stored_name)
		return '';

	return $real_file;
}

/**
 * Log an activity entry.
 *
 * @param string $action
 * @param string $details
 * @param int $id_file
 */
function ds_log($action, $details = '', $id_file = 0)
{
	global $smcFunc, $user_info;

	$smcFunc['db_insert']('insert',
		'{db_prefix}ds_log',
		array(
			'id_file' => 'int',
			'id_member' => 'int',
			'member_name' => 'string',
			'action' => 'string',
			'details' => 'string',
			'created_at' => 'int',
		),
		array(
			(int) $id_file,
			(int) $user_info['id'],
			(string) $user_info['name'],
			substr((string) $action, 0, 32),
			mb_substr((string) $details, 0, 65535),
			time(),
		),
		array('id_log')
	);
}

/**
 * The storage rate-limit bucket for the current viewer.
 *
 * @param string $bucket
 * @return string
 */
function ds_rate_key($bucket)
{
	global $user_info;

	if (!empty($user_info['id']))
		$who = 'm' . (int) $user_info['id'];
	else
		$who = 'g' . ds_guest_hash();

	return $bucket . ':' . hash('sha256', $who);
}

/**
 * Anonymous, privacy friendly visitor identity. Based on a random cookie
 * value, never on an IP address.
 *
 * @return string 64 char hash
 */
function ds_guest_hash()
{
	global $modSettings;

	$cookie_name = empty($modSettings['ds_cookie_name']) ? 'dsid' : $modSettings['ds_cookie_name'];
	if (!empty($_COOKIE[$cookie_name]) && preg_match('~^[a-f0-9]{32}$~', $_COOKIE[$cookie_name]))
		$value = $_COOKIE[$cookie_name];
	else
	{
		$value = bin2hex(random_bytes(16));
		$secure = !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off';
		if (!headers_sent())
			@setcookie($cookie_name, $value, array('expires' => time() + 31536000, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax'));
	}

	return hash('sha256', $value);
}

/**
 * Check and consume one slot in a rate limit window. Fatal error when over.
 *
 * @param string $bucket
 */
function ds_check_rate($bucket)
{
	global $smcFunc, $modSettings, $txt;

	$limit = (int) (!empty($modSettings['ds_dl_rate_limit']) ? $modSettings['ds_dl_rate_limit'] : 60);
	if ($limit <= 0)
		return;

	$key = ds_rate_key($bucket);
	$now = time();
	$window = 3600;

	$request = $smcFunc['db_query']('', '
		SELECT count, window_start
		FROM {db_prefix}ds_rate_limit
		WHERE rl_key = {string:key}',
		array('key' => $key)
	);
	$row = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if ($row === false || $row === null)
	{
		$smcFunc['db_insert']('ignore',
			'{db_prefix}ds_rate_limit',
			array('rl_key' => 'string', 'count' => 'int', 'window_start' => 'int'),
			array($key, 0, $now),
			array('rl_key')
		);
		$row = array('count' => 0, 'window_start' => $now);
	}

	if ((int) $row['window_start'] + $window < $now)
	{
		$smcFunc['db_query']('', '
			UPDATE {db_prefix}ds_rate_limit
			SET count = 1, window_start = {int:now}
			WHERE rl_key = {string:key}',
			array('now' => $now, 'key' => $key)
		);
		return;
	}

	if ((int) $row['count'] >= $limit)
		fatal_lang_error('ds_err_rate_limited', false);

	$smcFunc['db_query']('', '
		UPDATE {db_prefix}ds_rate_limit
		SET count = count + 1
		WHERE rl_key = {string:key}',
		array('key' => $key)
	);
}

/**
 * Is the current viewer allowed to see a category?
 *
 * @param array $cat Row from ds_categories.
 * @return bool
 */
function ds_category_visible($cat)
{
	global $user_info;

	if (!empty($user_info['is_admin']))
		return true;

	$groups = ds_group_list($cat['groups_view']);
	if (empty($groups))
		return true;

	$my_groups = empty($user_info['id']) ? array(-1) : $user_info['groups'];
	return count(array_intersect($groups, $my_groups)) > 0;
}

/**
 * Can the current viewer submit into a category?
 *
 * @param array $cat
 * @return bool
 */
function ds_category_uploadable($cat)
{
	global $user_info;

	if (!empty($user_info['is_admin']))
		return true;

	$groups = ds_group_list($cat['groups_upload']);
	if (empty($groups))
		return true;

	$my_groups = empty($user_info['id']) ? array(-1) : $user_info['groups'];
	return count(array_intersect($groups, $my_groups)) > 0;
}

/**
 * Parse a comma separated membergroup list.
 *
 * @param string $list
 * @return array
 */
function ds_group_list($list)
{
	if (trim((string) $list) === '')
		return array();

	$groups = array_map('intval', explode(',', (string) $list));
	$groups = array_filter($groups, function($g) { return $g >= -1; });

	return array_values(array_unique($groups));
}

/**
 * Load all categories ordered for display, optionally only visible ones.
 *
 * @param bool $only_visible
 * @return array id_cat => row
 */
function ds_get_categories($only_visible = true)
{
	global $smcFunc, $txt;

	$request = $smcFunc['db_query']('', '
		SELECT c.id_cat, c.id_parent, c.cat_order, c.name, c.description, c.icon,
			c.groups_view, c.groups_upload, c.file_count, c.created_at
		FROM {db_prefix}ds_categories AS c
		ORDER BY c.cat_order, c.id_cat',
		array()
	);
	$cats = array();
	while ($row = $smcFunc['db_fetch_assoc']($request))
		$cats[(int) $row['id_cat']] = $row;
	$smcFunc['db_free_result']($request);

	if ($only_visible)
		foreach ($cats as $id => $cat)
			if (!ds_category_visible($cat))
				unset($cats[$id]);

	return $cats;
}

/**
 * Build a hierarchy (parent => children) from a category list.
 *
 * @param array $cats
 * @param int $parent
 * @return array
 */
function ds_category_tree($cats, $parent = 0)
{
	$tree = array();
	foreach ($cats as $id => $cat)
		if ((int) $cat['id_parent'] === (int) $parent)
			$tree[$id] = $cat;
	return $tree;
}

/**
 * Can the current viewer see this file row?
 *
 * @param array $file Row from ds_files (with cat data).
 * @param bool $check_status
 * @return bool
 */
function ds_file_visible($file, $check_status = true)
{
	global $user_info;

	if (!empty($user_info['is_admin']))
		return true;

	if ($check_status && (empty($file['status']) || $file['status'] !== 'approved'))
	{
		// Owners can see their own pending submissions.
		if (empty($user_info['id']) || (int) $file['id_member'] !== (int) $user_info['id'])
			return false;
	}

	if (!empty($file['groups_view']) && !ds_category_visible($file))
		return false;

	return true;
}

/**
 * Fetch a single file with its category, dying with an error when unavailable.
 *
 * @param int $id_file
 * @param bool $check_status
 * @return array
 */
function ds_get_file_or_fail($id_file, $check_status = true)
{
	global $smcFunc, $txt, $user_info;

	$request = $smcFunc['db_query']('', '
		SELECT f.*, c.name AS cat_name, c.id_parent, c.groups_view, c.groups_upload
		FROM {db_prefix}ds_files AS f
			INNER JOIN {db_prefix}ds_categories AS c ON (c.id_cat = f.id_cat)
		WHERE f.id_file = {int:file}
		LIMIT 1',
		array('file' => (int) $id_file)
	);
	$file = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if ($file === false || $file === null)
		fatal_lang_error('ds_err_not_found', false);

	$is_owner = !empty($user_info['id']) && (int) $file['id_member'] === (int) $user_info['id'];

	if (!ds_file_visible($file, $check_status)
		|| (!empty($file['disabled']) && !ds_can_moderate() && !$is_owner))
		fatal_lang_error('ds_err_not_allowed', false);

	return $file;
}

/**
 * Does the current viewer have moderation powers over the download system?
 *
 * @return bool
 */
function ds_can_moderate()
{
	global $user_info;

	if (!empty($user_info['is_admin']))
		return true;

	return allowedTo(array('download_manage', 'download_moderate'));
}

/**
 * Recount denormalized per-file aggregates (reviews, comments).
 *
 * @param int $id_file
 */
function ds_recount_file_aggregates($id_file)
{
	global $smcFunc;

	$review = $smcFunc['db_query']('', '
		SELECT COUNT(*) AS num, COALESCE(SUM(rating), 0) AS rating_sum
		FROM {db_prefix}ds_reviews
		WHERE id_file = {int:file} AND approved = 1',
		array('file' => (int) $id_file)
	);
	$review_data = $smcFunc['db_fetch_assoc']($review);
	$smcFunc['db_free_result']($review);

	$comment = $smcFunc['db_query']('', '
		SELECT COUNT(*) AS num
		FROM {db_prefix}ds_comments
		WHERE id_file = {int:file} AND approved = 1',
		array('file' => (int) $id_file)
	);
	$comment_data = $smcFunc['db_fetch_assoc']($comment);
	$smcFunc['db_free_result']($comment);

	$smcFunc['db_query']('', '
		UPDATE {db_prefix}ds_files
		SET num_reviews = {int:num_reviews}, rating_sum = {int:rating_sum}, num_comments = {int:num_comments}
		WHERE id_file = {int:file}',
		array(
			'num_reviews' => (int) $review_data['num'],
			'rating_sum' => (int) $review_data['rating_sum'],
			'num_comments' => (int) $comment_data['num'],
			'file' => (int) $id_file,
		)
	);
}

/**
 * Recount files in a category (including sub categories).
 *
 * @param int $id_cat
 */
function ds_recount_category($id_cat)
{
	global $smcFunc;

	$request = $smcFunc['db_query']('', '
		SELECT COUNT(*) AS num
		FROM {db_prefix}ds_files
		WHERE status = {string:approved} AND id_cat = {int:cat}',
		array('approved' => 'approved', 'cat' => (int) $id_cat)
	);
	$row = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);
	$own = (int) $row['num'];

	$children = $smcFunc['db_query']('', '
		SELECT c.id_cat, COUNT(f.id_file) AS num
		FROM {db_prefix}ds_categories AS c
			LEFT JOIN {db_prefix}ds_files AS f ON (f.id_cat = c.id_cat AND f.status = {string:approved})
		WHERE c.id_parent = {int:cat}
		GROUP BY c.id_cat',
		array('approved' => 'approved', 'cat' => (int) $id_cat)
	);
	$children_total = 0;
	while ($child = $smcFunc['db_fetch_assoc']($children))
	{
		$children_total += (int) $child['num'];
		$smcFunc['db_query']('', '
			UPDATE {db_prefix}ds_categories
			SET file_count = {int:num}
			WHERE id_cat = {int:cat}',
			array('num' => (int) $child['num'], 'cat' => (int) $child['id_cat'])
		);
	}
	$smcFunc['db_free_result']($children);

	$smcFunc['db_query']('', '
		UPDATE {db_prefix}ds_categories
		SET file_count = {int:num}
		WHERE id_cat = {int:cat}',
		array('num' => $own + $children_total, 'cat' => (int) $id_cat)
	);
}

/**
 * Format a file size in human readable form.
 *
 * @param int $bytes
 * @return string
 */
function ds_format_size($bytes)
{
	global $txt;

	$bytes = (int) $bytes;
	$units = array(1073741824 => 'ds_size_gb', 1048576 => 'ds_size_mb', 1024 => 'ds_size_kb', 1 => 'ds_size_b');
	foreach ($units as $size => $key)
		if ($bytes >= $size)
			return sprintf($txt[$key], round($bytes / $size, $size > 1024 ? 1 : 0));

	return sprintf($txt['ds_size_b'], 0);
}

/**
 * Standard breadcrumbs for the download system.
 *
 * @param array $extra
 */
function ds_linktree($extra = array())
{
	global $context, $txt, $scripturl;

	$context['linktree'][] = array(
		'url' => $scripturl . '?action=downloads',
		'name' => $txt['ds_menu'],
	);

	foreach ($extra as $item)
		$context['linktree'][] = $item;
}

/**
 * Delete a stored file from disk if it is no longer referenced by any
 * download or version row.
 *
 * @param string $stored_name
 */
function ds_delete_stored_file($stored_name)
{
	global $smcFunc;

	$path = ds_resolve_stored_path($stored_name);
	if ($path === '')
		return;

	$request = $smcFunc['db_query']('', '
		SELECT
			(SELECT COUNT(*) FROM {db_prefix}ds_files WHERE stored_name = {string:name}) +
			(SELECT COUNT(*) FROM {db_prefix}ds_versions WHERE stored_name = {string:name}) +
			(SELECT COUNT(*) FROM {db_prefix}ds_screenshots WHERE stored_name = {string:name}) +
			(SELECT COUNT(*) FROM {db_prefix}ds_categories WHERE icon = {string:name}) AS refs',
		array('name' => $stored_name)
	);
	$row = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if ((int) $row['refs'] === 0)
		@unlink($path);
}

/**
 * Validate a pagination start offset.
 *
 * @param int $max
 * @return int
 */
function ds_safe_start($max = 2147483647)
{
	$start = isset($_GET['start']) ? (int) $_GET['start'] : 0;
	if ($start < 0)
		$start = 0;

	return min($start, $max);
}
