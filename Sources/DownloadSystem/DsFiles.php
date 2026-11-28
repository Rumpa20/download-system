<?php

/**
 * Download System
 * File management: member submissions, editing, file replacement,
 * version management and screenshot uploads.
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
 * Largest upload size PHP currently accepts.
 *
 * @return int
 */
function ds_php_upload_max()
{
	$post_max = (int) ini_get('post_max_size');
	$file_max = (int) ini_get('upload_max_filesize');

	$parse = function($value) {
		$value = trim((string) $value);
		if (preg_match('~^(\d+)([KMG])$~i', $value, $m))
			$value = (int) $m[1] * ($m[2] === 'G' ? 1073741824 : ($m[2] === 'M' ? 1048576 : 1024));
		return (int) $value;
	};

	return min($parse(ini_get('post_max_size')), $parse(ini_get('upload_max_filesize')));
}

/**
 * ?action=downloads;sa=submit: member submission form.
 */
function dsSubmit()
{
	global $context, $txt, $scripturl, $smcFunc, $modSettings, $user_info;

	isAllowedTo('download_submit');

	$context['sub_template'] = 'ds_form';
	$context['page_title'] = $txt['ds_submit'];
	ds_linktree(array(array('url' => '', 'name' => $txt['ds_submit'])));
	createToken('ds-user');

	// Categories this member may upload into.
	$context['ds_upload_cats'] = array();
	$context['ds_upload_subcats'] = array();
	foreach (ds_get_categories() as $id => $cat)
	{
		if (!ds_category_uploadable($cat))
			continue;

		if ((int) $cat['id_parent'] === 0)
			$context['ds_upload_cats'][] = $cat + array('id_cat' => $id);
		else
			$context['ds_upload_subcats'][$cat['id_parent']][] = $cat + array('id_cat' => $id);
	}

	if (empty($context['ds_upload_cats']))
		fatal_lang_error('ds_err_no_cats', false);

	$context['ds_form_mode'] = 'submit';
	$context['ds_form'] = array(
		'id_cat' => 0,
		'name' => '',
		'description' => '',
		'requirements' => '',
		'compatibility' => '',
		'license' => '',
		'version' => '1.0',
		'notes' => '',
		'changelog' => '',
	);
	$context['ds_max_size_text'] = ds_format_size(!empty($modSettings['ds_max_filesize']) ? (int) $modSettings['ds_max_filesize'] : 10485760);
	$context['ds_allowed_ext'] = implode(', ', ds_allowed_extensions());

	if (!isset($_POST['ds_save']))
		return;

	checkSession('post');
	verifyToken('ds-user');

	$id_cat = isset($_POST['id_cat']) ? (int) $_POST['id_cat'] : 0;
	$request = $smcFunc['db_query']('', '
		SELECT id_cat, id_parent, name, groups_view, groups_upload
		FROM {db_prefix}ds_categories
		WHERE id_cat = {int:cat}',
		array('cat' => $id_cat)
	);
	$cat = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (empty($cat) || !ds_category_uploadable($cat))
		fatal_lang_error('ds_err_no_cats', false);

	$name = isset($_POST['name']) ? trim((string) $_POST['name']) : '';
	$description = isset($_POST['description']) ? trim((string) $_POST['description']) : '';
	if ($name === '' || $description === '')
		fatal_lang_error('ds_err_required', false);

	if (empty($_FILES['ds_file']) || !isset($_FILES['ds_file']['tmp_name']) || $_FILES['ds_file']['error'] !== UPLOAD_ERR_OK)
	{
		if (!empty($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > ds_php_upload_max())
			fatal_lang_error('ds_err_too_large', false);
		fatal_lang_error('ds_err_no_file', false);
	}

	$uploaded = ds_store_uploaded_file($_FILES['ds_file']['tmp_name'], (string) $_FILES['ds_file']['name']);

	// Approval workflow: moderators publish directly, everyone else waits.
	$needs_approval = !empty($modSettings['ds_approval_required']) && !ds_can_moderate();
	$status = $needs_approval ? 'pending' : 'approved';
	$now = time();

	$smcFunc['db_insert']('insert',
		'{db_prefix}ds_files',
		array(
			'id_cat' => 'int',
			'id_member' => 'int',
			'author_name' => 'string',
			'name' => 'string',
			'description' => 'string',
			'requirements' => 'string',
			'compatibility' => 'string',
			'license' => 'string',
			'filename' => 'string',
			'stored_name' => 'string',
			'filesize' => 'int',
			'mime_type' => 'string',
			'fileext' => 'string',
			'thumbnail' => 'string',
			'featured' => 'int',
			'status' => 'string',
			'disabled' => 'int',
			'downloads' => 'int',
			'rating_sum' => 'int',
			'num_reviews' => 'int',
			'num_comments' => 'int',
			'id_version_latest' => 'int',
			'created_at' => 'int',
			'updated_at' => 'int',
		),
		array(
			(int) $cat['id_cat'],
			(int) $user_info['id'],
			(string) $user_info['name'],
			mb_substr($name, 0, 190),
			(string) $description,
			isset($_POST['requirements']) ? trim((string) $_POST['requirements']) : '',
			isset($_POST['compatibility']) ? trim((string) $_POST['compatibility']) : '',
			isset($_POST['license']) ? trim((string) $_POST['license']) : '',
			$uploaded['filename'],
			$uploaded['stored_name'],
			$uploaded['size'],
			$uploaded['mime'],
			$uploaded['ext'],
			'',
			0,
			$status,
			0,
			0,
			0,
			0,
			0,
			0,
			$now,
			$now,
		),
		array('id_file')
	);

	$id_file = (int) $smcFunc['db_insert_id']('{db_prefix}ds_files');

	// The initial version record points at the same stored file.
	$version = isset($_POST['version']) ? trim((string) $_POST['version']) : '1.0';
	if ($version === '' || mb_strlen($version) > 60)
		$version = '1.0';

	$smcFunc['db_insert']('insert',
		'{db_prefix}ds_versions',
		array(
			'id_file' => 'int',
			'version' => 'string',
			'filename' => 'string',
			'stored_name' => 'string',
			'filesize' => 'int',
			'mime_type' => 'string',
			'fileext' => 'string',
			'notes' => 'string',
			'changelog' => 'string',
			'is_latest' => 'int',
			'downloads' => 'int',
			'released_at' => 'int',
		),
		array(
			$id_file,
			mb_substr($version, 0, 60),
			$uploaded['filename'],
			$uploaded['stored_name'],
			$uploaded['size'],
			$uploaded['mime'],
			$uploaded['ext'],
			isset($_POST['notes']) ? trim((string) $_POST['notes']) : '',
			isset($_POST['changelog']) ? trim((string) $_POST['changelog']) : '',
			1,
			0,
			$now,
		),
		array('id_version')
	);

	$id_version = (int) $smcFunc['db_insert_id']('{db_prefix}ds_versions');

	$smcFunc['db_query']('', '
		UPDATE {db_prefix}ds_files
		SET id_version_latest = {int:version}
		WHERE id_file = {int:file}',
		array('version' => $id_version, 'file' => $id_file)
	);

	ds_save_screenshots($id_file, $id_version);
	ds_log('upload', $name, $id_file);
	ds_recount_category((int) $cat['id_cat']);

	if ($needs_approval)
		redirectexit($scripturl . '?action=downloads;sa=member;pending=1');
	else
		redirectexit($scripturl . '?action=downloads;sa=view;dl=' . $id_file);
}

/**
 * Store uploaded screenshots and generate a thumbnail for a file.
 *
 * @param int $id_file
 * @param int $id_version
 */
function ds_save_screenshots($id_file, $id_version = 0)
{
	global $smcFunc;

	if (empty($_FILES['ds_screenshots']) || !is_array($_FILES['ds_screenshots']['name']))
		return;

	$thumb_made = false;

	foreach ($_FILES['ds_screenshots']['name'] as $i => $name)
	{
		if (!isset($_FILES['ds_screenshots']['tmp_name'][$i]) || $_FILES['ds_screenshots']['error'][$i] !== UPLOAD_ERR_OK)
			continue;

		$original = (string) $name;
		$tmp = (string) $_FILES['ds_screenshots']['tmp_name'][$i];

		// Screenshots are always images.
		$fake_ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
		if (!in_array($fake_ext, array('png', 'jpg', 'jpeg', 'gif', 'webp')))
			continue;

		$uploaded = ds_store_uploaded_file($tmp, $original);

		$info = @getimagesize(ds_storage_dir() . '/' . $uploaded['stored_name']);

		$smcFunc['db_insert']('insert',
			'{db_prefix}ds_screenshots',
			array(
				'id_file' => 'int',
				'id_version' => 'int',
				'stored_name' => 'string',
				'mime_type' => 'string',
				'width' => 'int',
				'height' => 'int',
				'created_at' => 'int',
			),
			array(
				(int) $id_file,
				(int) $id_version,
				$uploaded['stored_name'],
				$uploaded['mime'],
				(int) ($info !== false ? $info[0] : 0),
				(int) ($info !== false ? $info[1] : 0),
				time(),
			),
			array('id_shot')
		);

		if (!$thumb_made)
		{
			$thumb = ds_make_thumbnail($uploaded['stored_name']);
			if ($thumb !== '')
			{
				$smcFunc['db_query']('', '
					UPDATE {db_prefix}ds_files
					SET thumbnail = {string:thumb}
					WHERE id_file = {int:file} AND (thumbnail = \'\' OR thumbnail IS NULL)',
					array('thumb' => $thumb, 'file' => (int) $id_file)
				);
				$thumb_made = true;
			}
		}
	}
}

/**
 * Create a 320px wide thumbnail for an image in storage.
 *
 * @param string $stored_name
 * @return string Stored name of the thumbnail, '' on failure.
 */
function ds_make_thumbnail($stored_name)
{
	$source = ds_resolve_stored_path($stored_name);
	if ($source === '' || !function_exists('imagecreatetruecolor'))
		return '';

	$info = @getimagesize($source);
	if ($info === false)
		return '';

	$types = array(IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpeg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp');
	if (!isset($types[$info[2]]))
		return '';

	$create = 'imagecreatefrom' . $types[$info[2]];
	$output = 'image' . $types[$info[2]];

	$image = @$create($source);
	if ($image === false)
		return '';

	$width = imagesx($image);
	$height = imagesy($image);
	$target_w = 320;
	if ($width <= $target_w)
	{
		imagedestroy($image);
		return $stored_name;
	}

	$target_h = (int) round($height * $target_w / $width);
	$thumb = imagecreatetruecolor($target_w, $target_h);
	imagealphablending($thumb, false);
	imagesavealpha($thumb, true);
	imagecopyresampled($thumb, $image, 0, 0, 0, 0, $target_w, $target_h, $width, $height);
	imagedestroy($image);

	$stored = 'ds_' . bin2hex(random_bytes(20)) . '.bin';
	$target = ds_storage_dir() . '/' . $stored;

	@$output($thumb, $target);
	imagedestroy($thumb);

	if (!file_exists($target))
		return '';

	@chmod($target, 0644);

	return $stored;
}

/**
 * Can the current viewer edit this file?
 *
 * @param array $file
 * @return bool
 */
function ds_can_edit_file($file)
{
	global $user_info;

	if (!empty($user_info['is_admin']))
		return true;

	if (allowedTo(array('download_manage', 'download_moderate')))
		return true;

	return !empty($user_info['id']) && (int) $file['id_member'] === (int) $user_info['id'];
}

/**
 * ?action=downloads;sa=edit: edit a file, replace its binary, add a
 * version, manage screenshots.
 */
function dsEdit()
{
	global $context, $txt, $scripturl, $smcFunc, $modSettings, $user_info;

	isAllowedTo('download_view');

	$id_file = isset($_GET['dl']) ? (int) $_GET['dl'] : 0;
	$file = ds_get_file_or_fail($id_file, false);
	$file['id_file'] = (int) $file['id_file'];

	if (!ds_can_edit_file($file))
		fatal_lang_error('ds_err_not_allowed', false);

	$context['sub_template'] = 'ds_form';
	$context['page_title'] = $txt['ds_edit'];
	ds_linktree(array(
		array('url' => $scripturl . '?action=downloads;sa=view;dl=' . $file['id_file'], 'name' => $file['name']),
		array('url' => '', 'name' => $txt['ds_edit']),
	));
	createToken('ds-user');

	$context['ds_form_mode'] = 'edit';
	$context['ds_form'] = $file;
	$context['ds_upload_cats'] = array();
	$context['ds_upload_subcats'] = array();

	foreach (ds_get_categories() as $id => $cat)
	{
		if (!ds_can_moderate() && !ds_category_uploadable($cat))
			continue;
		if ((int) $cat['id_parent'] === 0)
			$context['ds_upload_cats'][] = $cat + array('id_cat' => $id);
		else
			$context['ds_upload_subcats'][$cat['id_parent']][] = $cat + array('id_cat' => $id);
	}

	$context['ds_versions'] = array();
	$request = $smcFunc['db_query']('', '
		SELECT id_version, version, filename, filesize, notes, changelog, is_latest, downloads, released_at
		FROM {db_prefix}ds_versions
		WHERE id_file = {int:file}
		ORDER BY released_at DESC, id_version DESC',
		array('file' => $file['id_file'])
	);
	while ($row = $smcFunc['db_fetch_assoc']($request))
	{
		$row['id_version'] = (int) $row['id_version'];
		$row['date_text'] = timeformat((int) $row['released_at']);
		$row['size_text'] = ds_format_size($row['filesize']);
		$context['ds_versions'][] = $row;
	}
	$smcFunc['db_free_result']($request);

	$context['ds_max_size_text'] = ds_format_size(!empty($modSettings['ds_max_filesize']) ? (int) $modSettings['ds_max_filesize'] : 10485760);
	$context['ds_allowed_ext'] = implode(', ', ds_allowed_extensions());

	if (!isset($_POST['ds_save']))
		return;

	checkSession('post');
	verifyToken('ds-user');

	$name = isset($_POST['name']) ? trim((string) $_POST['name']) : '';
	$description = isset($_POST['description']) ? trim((string) $_POST['description']) : '';
	if ($name === '' || $description === '')
		fatal_lang_error('ds_err_required', false);

	$id_cat = (int) $file['id_cat'];
	if (ds_can_moderate() && !empty($_POST['id_cat']))
	{
		$request = $smcFunc['db_query']('', '
			SELECT id_cat FROM {db_prefix}ds_categories
			WHERE id_cat = {int:cat}',
			array('cat' => (int) $_POST['id_cat'])
		);
		$found = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);
		if (!empty($found))
			$id_cat = (int) $found['id_cat'];
	}

	$set = array(
		'name' => mb_substr($name, 0, 190),
		'description' => $description,
		'requirements' => isset($_POST['requirements']) ? trim((string) $_POST['requirements']) : '',
		'compatibility' => isset($_POST['compatibility']) ? trim((string) $_POST['compatibility']) : '',
		'license' => isset($_POST['license']) ? trim((string) $_POST['license']) : '',
		'updated_at' => time(),
	);

	$assign = array(
		'name' => 'string',
		'description' => 'string',
		'requirements' => 'string',
		'compatibility' => 'string',
		'license' => 'string',
	);

	// Only moderators may move files between categories or toggle state.
	if (ds_can_moderate())
	{
		$set['id_cat'] = $id_cat;
		$assign['id_cat'] = 'int';
		$set['disabled'] = !empty($_POST['disabled']) ? 1 : 0;
		$assign['disabled'] = 'int';
		$set['featured'] = !empty($_POST['featured']) ? 1 : 0;
		$assign['featured'] = 'int';
		if (!empty($_POST['status']) && in_array($_POST['status'], array('approved', 'rejected', 'pending')))
		{
			$set['status'] = (string) $_POST['status'];
			$assign['status'] = 'string';
		}
	}

	$update = '';
	foreach ($set as $key => $value)
		$update .= ($update !== '' ? ', ' : '') . $key . ' = {' . $assign[$key] . ':' . $key . '}';

	$smcFunc['db_query']('', '
		UPDATE {db_prefix}ds_files
		SET ' . $update . '
		WHERE id_file = {int:file}',
		$set + array('file' => $file['id_file'])
	);

	// Optional binary replacement of the current latest version.
	if (!empty($_FILES['ds_file']) && isset($_FILES['ds_file']['tmp_name']) && $_FILES['ds_file']['error'] === UPLOAD_ERR_OK)
	{
		$uploaded = ds_store_uploaded_file($_FILES['ds_file']['tmp_name'], (string) $_FILES['ds_file']['name']);
		$old_name = $file['stored_name'];

		$request = $smcFunc['db_query']('', '
			SELECT id_version
			FROM {db_prefix}ds_versions
			WHERE id_file = {int:file} AND is_latest = 1
			LIMIT 1',
			array('file' => $file['id_file'])
		);
		$latest = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);

		if (!empty($latest))
		{
			$smcFunc['db_query']('', '
				UPDATE {db_prefix}ds_versions
				SET stored_name = {string:stored}, filename = {string:filename},
					filesize = {int:size}, mime_type = {string:mime}, fileext = {string:ext}
				WHERE id_version = {int:version}',
				array(
					'stored' => $uploaded['stored_name'],
					'filename' => $uploaded['filename'],
					'size' => $uploaded['size'],
					'mime' => $uploaded['mime'],
					'ext' => $uploaded['ext'],
					'version' => (int) $latest['id_version'],
				)
			);
		}

		$smcFunc['db_query']('', '
			UPDATE {db_prefix}ds_files
			SET stored_name = {string:stored}, filename = {string:filename},
				filesize = {int:size}, mime_type = {string:mime}, fileext = {string:ext}
			WHERE id_file = {int:file}',
			array(
				'stored' => $uploaded['stored_name'],
				'filename' => $uploaded['filename'],
				'size' => $uploaded['size'],
				'mime' => $uploaded['mime'],
				'ext' => $uploaded['ext'],
				'file' => $file['id_file'],
			)
		);

		ds_delete_stored_file($old_name);
		ds_log('file_replace', $name, $file['id_file']);
	}

	// Optional new version release.
	if (isset($_POST['new_version']) && trim((string) $_POST['new_version']) !== '')
		ds_add_version_row($file['id_file']);

	ds_save_screenshots($file['id_file']);

	// Thumbnail removal.
	if (!empty($_POST['remove_thumb']) && !empty($file['thumbnail']))
	{
		ds_delete_stored_file($file['thumbnail']);
		$smcFunc['db_query']('', '
			UPDATE {db_prefix}ds_files
			SET thumbnail = {string:empty}
			WHERE id_file = {int:file}',
			array('empty' => '', 'file' => $file['id_file'])
		);
	}

	ds_log('edit', $name, $file['id_file']);
	ds_recount_category((int) $file['id_cat']);

	redirectexit($scripturl . '?action=downloads;sa=view;dl=' . $file['id_file']);
}

/**
 * Add a new version row for a file. Historical versions are never touched.
 *
 * @param int $id_file
 */
function ds_add_version_row($id_file)
{
	global $smcFunc, $txt;

	$id_file = (int) $id_file;

	$request = $smcFunc['db_query']('', '
		SELECT name, filename, stored_name, filesize, mime_type, fileext
		FROM {db_prefix}ds_files
		WHERE id_file = {int:file}',
		array('file' => $id_file)
	);
	$file = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (empty($file))
		fatal_lang_error('ds_err_not_found', false);

	$version = trim((string) (isset($_POST['new_version']) ? $_POST['new_version'] : ''));
	if ($version === '' || mb_strlen($version) > 60)
		fatal_lang_error('ds_err_required', false);

	$now = time();
	$uploaded = false;

	// A new binary was supplied with this release.
	if (!empty($_FILES['ds_version_file']) && isset($_FILES['ds_version_file']['tmp_name']) && $_FILES['ds_version_file']['error'] === UPLOAD_ERR_OK)
	{
		$uploaded = ds_store_uploaded_file($_FILES['ds_version_file']['tmp_name'], (string) $_FILES['ds_version_file']['name']);
	}

	$stored_name = $uploaded !== false ? $uploaded['stored_name'] : $file['stored_name'];
	$filename = $uploaded !== false ? $uploaded['filename'] : $file['filename'];
	$size = $uploaded !== false ? $uploaded['size'] : (int) $file['filesize'];
	$mime = $uploaded !== false ? $uploaded['mime'] : $file['mime_type'];
	$ext = $uploaded !== false ? $uploaded['ext'] : $file['fileext'];

	// Mark the old latest as historical.
	$smcFunc['db_query']('', '
		UPDATE {db_prefix}ds_versions
		SET is_latest = 0
		WHERE id_file = {int:file} AND is_latest = 1',
		array('file' => $id_file)
	);

	$smcFunc['db_insert']('insert',
		'{db_prefix}ds_versions',
		array(
			'id_file' => 'int',
			'version' => 'string',
			'filename' => 'string',
			'stored_name' => 'string',
			'filesize' => 'int',
			'mime_type' => 'string',
			'fileext' => 'string',
			'notes' => 'string',
			'changelog' => 'string',
			'is_latest' => 'int',
			'downloads' => 'int',
			'released_at' => 'int',
		),
		array(
			$id_file,
			mb_substr($version, 0, 60),
			$filename,
			$stored_name,
			$size,
			$mime,
			$ext,
			isset($_POST['new_version_notes']) ? trim((string) $_POST['new_version_notes']) : '',
			isset($_POST['new_version_changelog']) ? trim((string) $_POST['new_version_changelog']) : '',
			1,
			0,
			$now,
		),
		array('id_version')
	);

	$id_version = (int) $smcFunc['db_insert_id']('{db_prefix}ds_versions');

	$smcFunc['db_query']('', '
		UPDATE {db_prefix}ds_files
		SET id_version_latest = {int:version}, updated_at = {int:now}
		WHERE id_file = {int:file}',
		array('version' => $id_version, 'now' => $now, 'file' => $id_file)
	);

	ds_log('version_release', $file['name'] . ' ' . $version, $id_file);
}

/**
 * Delete a version (moderators only). Never removes the last version.
 *
 * @param int $id_version
 */
function ds_delete_version($id_version)
{
	global $smcFunc, $txt;

	$id_version = (int) $id_version;

	$request = $smcFunc['db_query']('', '
		SELECT v.*, f.id_file
		FROM {db_prefix}ds_versions AS v
			INNER JOIN {db_prefix}ds_files AS f ON (f.id_file = v.id_file)
		WHERE v.id_version = {int:version}',
		array('version' => $id_version)
	);
	$version = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (empty($version))
		fatal_lang_error('ds_err_not_found', false);

	$count = $smcFunc['db_query']('', '
		SELECT COUNT(*) AS num
		FROM {db_prefix}ds_versions
		WHERE id_file = {int:file}',
		array('file' => (int) $version['id_file'])
	);
	$row = $smcFunc['db_fetch_assoc']($count);
	$smcFunc['db_free_result']($count);

	if ((int) $row['num'] <= 1)
		fatal_lang_error('ds_err_last_version', false);

	$was_latest = (int) $version['is_latest'] === 1;

	$smcFunc['db_query']('', '
		DELETE FROM {db_prefix}ds_versions
		WHERE id_version = {int:version}',
		array('version' => $id_version)
	);

	ds_delete_stored_file($version['stored_name']);

	if ($was_latest)
	{
		$request = $smcFunc['db_query']('', '
			SELECT id_version FROM {db_prefix}ds_versions
			WHERE id_file = {int:file}
			ORDER BY released_at DESC, id_version DESC
			LIMIT 1',
			array('file' => (int) $version['id_file'])
		);
		$newest = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);

		if (!empty($newest))
		{
			$id_new = (int) $newest['id_version'];
			$smcFunc['db_query']('', '
				UPDATE {db_prefix}ds_versions
				SET is_latest = 1
				WHERE id_version = {int:version}',
				array('version' => $id_new)
			);
			$smcFunc['db_query']('', '
				UPDATE {db_prefix}ds_files
				SET id_version_latest = {int:version}
				WHERE id_file = {int:file}',
				array('version' => $id_new, 'file' => (int) $version['id_file'])
			);
			ds_sync_latest_file_row((int) $version['id_file']);
		}
	}

	ds_log('version_delete', $version['version'], (int) $version['id_file']);
}

/**
 * Copy the latest version binary info into the file row.
 *
 * @param int $id_file
 */
function ds_sync_latest_file_row($id_file)
{
	global $smcFunc;

	$request = $smcFunc['db_query']('', '
		SELECT filename, stored_name, filesize, mime_type, fileext
		FROM {db_prefix}ds_versions
		WHERE id_file = {int:file} AND is_latest = 1
		LIMIT 1',
		array('file' => (int) $id_file)
	);
	$latest = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (empty($latest))
		return;

	$smcFunc['db_query']('', '
		UPDATE {db_prefix}ds_files
		SET filename = {string:filename}, stored_name = {string:stored},
			filesize = {int:size}, mime_type = {string:mime}, fileext = {string:ext}
		WHERE id_file = {int:file}',
		array(
			'filename' => $latest['filename'],
			'stored' => $latest['stored_name'],
			'size' => (int) $latest['filesize'],
			'mime' => $latest['mime_type'],
			'ext' => $latest['fileext'],
			'file' => (int) $id_file,
		)
	);
}

/**
 * Delete a file, its versions, screenshots and interactions.
 *
 * @param int $id_file
 */
function ds_delete_file($id_file)
{
	global $smcFunc, $txt;

	$id_file = (int) $id_file;

	$request = $smcFunc['db_query']('', '
		SELECT f.*, c.id_parent
		FROM {db_prefix}ds_files AS f
			INNER JOIN {db_prefix}ds_categories AS c ON (c.id_cat = f.id_cat)
		WHERE f.id_file = {int:file}',
		array('file' => $id_file)
	);
	$file = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (empty($file))
		fatal_lang_error('ds_err_not_found', false);

	// Gather every stored binary owned by this file.
	$stored = array($file['stored_name']);
	if (!empty($file['thumbnail']))
		$stored[] = $file['thumbnail'];

	$request = $smcFunc['db_query']('', '
		SELECT stored_name FROM {db_prefix}ds_versions WHERE id_file = {int:file}
		UNION ALL
		SELECT stored_name FROM {db_prefix}ds_screenshots WHERE id_file = {int:file}',
		array('file' => $id_file)
	);
	while ($row = $smcFunc['db_fetch_assoc']($request))
		$stored[] = $row['stored_name'];
	$smcFunc['db_free_result']($request);

	foreach (array(
		'ds_files', 'ds_versions', 'ds_screenshots', 'ds_reviews', 'ds_comments',
		'ds_reports', 'ds_favorites', 'ds_download_log', 'ds_tokens',
	) as $table)
		$smcFunc['db_query']('', '
			DELETE FROM {db_prefix}' . $table . '
			WHERE id_file = {int:file}',
			array('file' => $id_file)
		);

	// Review votes are tied to reviews of this file.
	$smcFunc['db_query']('', '
		DELETE FROM {db_prefix}ds_review_votes
		WHERE id_review NOT IN (SELECT id_review FROM {db_prefix}ds_reviews)',
		array()
	);

	foreach (array_unique($stored) as $name)
	{
		$path = ds_resolve_stored_path($name);
		if ($path !== '')
			@unlink($path);
	}

	ds_log('file_delete', $file['name'], 0);
	ds_recount_category((int) $file['id_cat']);
}

/**
 * Approve a pending file.
 *
 * @param int $id_file
 */
function ds_approve_file($id_file)
{
	global $smcFunc;

	$id_file = (int) $id_file;

	$request = $smcFunc['db_query']('', '
		SELECT name, id_cat FROM {db_prefix}ds_files
		WHERE id_file = {int:file}',
		array('file' => $id_file)
	);
	$file = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (empty($file))
		fatal_lang_error('ds_err_not_found', false);

	$smcFunc['db_query']('', '
		UPDATE {db_prefix}ds_files
		SET status = {string:approved}
		WHERE id_file = {int:file}',
		array('approved' => 'approved', 'file' => $id_file)
	);

	ds_log('file_approve', $file['name'], $id_file);
	ds_recount_category((int) $file['id_cat']);
}

/**
 * Reject a pending file with a recorded reason.
 *
 * @param int $id_file
 * @param string $reason
 */
function ds_reject_file($id_file, $reason = '')
{
	global $smcFunc;

	$id_file = (int) $id_file;

	$request = $smcFunc['db_query']('', '
		SELECT name FROM {db_prefix}ds_files
		WHERE id_file = {int:file}',
		array('file' => $id_file)
	);
	$file = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (empty($file))
		fatal_lang_error('ds_err_not_found', false);

	$smcFunc['db_query']('', '
		UPDATE {db_prefix}ds_files
		SET status = {string:rejected}
		WHERE id_file = {int:file}',
		array('rejected' => 'rejected', 'file' => $id_file)
	);

	ds_log('file_reject', $file['name'] . (!empty($reason) ? ' - ' . $reason : ''), $id_file);
}
