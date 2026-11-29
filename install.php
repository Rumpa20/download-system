<?php

/**
 * Download System - installation script.
 * Executed by the SMF 2.1 Package Manager through <code> in package-info.xml.
 *
 * Creates the database schema with the SMF database abstraction layer,
 * registers default settings and prepares protected file storage.
 *
 * @package DownloadSystem
 * @version 1.0.0
 * @author Rumpa
 * @copyright Rumpa
 * @website https://abruar.online/abruar
 */

if (!defined('SMF'))
	die('Hacking attempt...');

global $smcFunc, $modSettings, $boarddir, $db_type, $context;

// The table-structure API (db_create_table, db_drop_table, ...) lives in the
// database "packages" extension, which the Package Manager does not load
// before running <code> scripts.
if (function_exists('db_extend'))
	db_extend('packages');

// ---- Duplicate installation guard -----------------------------------------
if (!empty($modSettings['ds_version']))
{
	$context['ds_install_message'] = isset($txt) && isset($txt['ds_already_installed'])
		? $txt['ds_already_installed']
		: 'Download System is already installed (version ' . $modSettings['ds_version'] . '). Nothing was changed.';

	return;
}

// ---- Tables ----------------------------------------------------------------

$smcFunc['db_create_table']('{db_prefix}ds_categories',
	array(
		array('name' => 'id_cat', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'auto' => true, 'not_null' => true),
		array('name' => 'id_parent', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'cat_order', 'type' => 'int', 'size' => 10, 'not_null' => true, 'default' => 0),
		array('name' => 'name', 'type' => 'varchar', 'size' => 190, 'not_null' => true, 'default' => ''),
		array('name' => 'description', 'type' => 'text', 'not_null' => true),
		array('name' => 'icon', 'type' => 'varchar', 'size' => 64, 'not_null' => true, 'default' => ''),
		array('name' => 'groups_view', 'type' => 'varchar', 'size' => 255, 'not_null' => true, 'default' => ''),
		array('name' => 'groups_upload', 'type' => 'varchar', 'size' => 255, 'not_null' => true, 'default' => ''),
		array('name' => 'file_count', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'created_at', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
	),
	array(
		array('type' => 'primary', 'columns' => array('id_cat')),
		array('type' => 'index', 'columns' => array('id_parent')),
		array('type' => 'index', 'columns' => array('cat_order')),
	),
	array(),
	'ignore'
);

$smcFunc['db_create_table']('{db_prefix}ds_files',
	array(
		array('name' => 'id_file', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'auto' => true, 'not_null' => true),
		array('name' => 'id_cat', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'id_member', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'author_name', 'type' => 'varchar', 'size' => 190, 'not_null' => true, 'default' => ''),
		array('name' => 'name', 'type' => 'varchar', 'size' => 190, 'not_null' => true, 'default' => ''),
		array('name' => 'description', 'type' => 'text', 'not_null' => true),
		array('name' => 'requirements', 'type' => 'text', 'not_null' => true),
		array('name' => 'compatibility', 'type' => 'text', 'not_null' => true),
		array('name' => 'license', 'type' => 'text', 'not_null' => true),
		array('name' => 'filename', 'type' => 'varchar', 'size' => 190, 'not_null' => true, 'default' => ''),
		array('name' => 'stored_name', 'type' => 'varchar', 'size' => 64, 'not_null' => true, 'default' => ''),
		array('name' => 'filesize', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'mime_type', 'type' => 'varchar', 'size' => 100, 'not_null' => true, 'default' => ''),
		array('name' => 'fileext', 'type' => 'varchar', 'size' => 16, 'not_null' => true, 'default' => ''),
		array('name' => 'thumbnail', 'type' => 'varchar', 'size' => 64, 'not_null' => true, 'default' => ''),
		array('name' => 'featured', 'type' => 'tinyint', 'size' => 1, 'not_null' => true, 'default' => 0),
		array('name' => 'status', 'type' => 'varchar', 'size' => 12, 'not_null' => true, 'default' => 'pending'),
		array('name' => 'disabled', 'type' => 'tinyint', 'size' => 1, 'not_null' => true, 'default' => 0),
		array('name' => 'downloads', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'rating_sum', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'num_reviews', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'num_comments', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'id_version_latest', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'created_at', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'updated_at', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
	),
	array(
		array('type' => 'primary', 'columns' => array('id_file')),
		array('type' => 'index', 'columns' => array('id_cat')),
		array('type' => 'index', 'columns' => array('id_member')),
		array('type' => 'index', 'columns' => array('status')),
		array('type' => 'index', 'columns' => array('featured')),
		array('type' => 'index', 'columns' => array('downloads')),
		array('type' => 'index', 'columns' => array('created_at')),
	),
	array(),
	'ignore'
);

$smcFunc['db_create_table']('{db_prefix}ds_versions',
	array(
		array('name' => 'id_version', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'auto' => true, 'not_null' => true),
		array('name' => 'id_file', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'version', 'type' => 'varchar', 'size' => 60, 'not_null' => true, 'default' => ''),
		array('name' => 'filename', 'type' => 'varchar', 'size' => 190, 'not_null' => true, 'default' => ''),
		array('name' => 'stored_name', 'type' => 'varchar', 'size' => 64, 'not_null' => true, 'default' => ''),
		array('name' => 'filesize', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'mime_type', 'type' => 'varchar', 'size' => 100, 'not_null' => true, 'default' => ''),
		array('name' => 'fileext', 'type' => 'varchar', 'size' => 16, 'not_null' => true, 'default' => ''),
		array('name' => 'notes', 'type' => 'text', 'not_null' => true),
		array('name' => 'changelog', 'type' => 'text', 'not_null' => true),
		array('name' => 'is_latest', 'type' => 'tinyint', 'size' => 1, 'not_null' => true, 'default' => 1),
		array('name' => 'downloads', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'released_at', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
	),
	array(
		array('type' => 'primary', 'columns' => array('id_version')),
		array('type' => 'index', 'columns' => array('id_file')),
		array('type' => 'index', 'columns' => array('id_file', 'is_latest')),
	),
	array(),
	'ignore'
);

$smcFunc['db_create_table']('{db_prefix}ds_screenshots',
	array(
		array('name' => 'id_shot', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'auto' => true, 'not_null' => true),
		array('name' => 'id_file', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'id_version', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'stored_name', 'type' => 'varchar', 'size' => 64, 'not_null' => true, 'default' => ''),
		array('name' => 'mime_type', 'type' => 'varchar', 'size' => 100, 'not_null' => true, 'default' => ''),
		array('name' => 'width', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'height', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'created_at', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
	),
	array(
		array('type' => 'primary', 'columns' => array('id_shot')),
		array('type' => 'index', 'columns' => array('id_file')),
	),
	array(),
	'ignore'
);

$smcFunc['db_create_table']('{db_prefix}ds_reviews',
	array(
		array('name' => 'id_review', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'auto' => true, 'not_null' => true),
		array('name' => 'id_file', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'id_member', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'member_name', 'type' => 'varchar', 'size' => 190, 'not_null' => true, 'default' => ''),
		array('name' => 'rating', 'type' => 'tinyint', 'size' => 1, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'title', 'type' => 'varchar', 'size' => 190, 'not_null' => true, 'default' => ''),
		array('name' => 'body', 'type' => 'text', 'not_null' => true),
		array('name' => 'helpful', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'not_helpful', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'approved', 'type' => 'tinyint', 'size' => 1, 'not_null' => true, 'default' => 1),
		array('name' => 'created_at', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'updated_at', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
	),
	array(
		array('type' => 'primary', 'columns' => array('id_review')),
		array('type' => 'unique', 'columns' => array('id_file', 'id_member')),
		array('type' => 'index', 'columns' => array('approved')),
	),
	array(),
	'ignore'
);

$smcFunc['db_create_table']('{db_prefix}ds_review_votes',
	array(
		array('name' => 'id_review', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'id_member', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'vote', 'type' => 'tinyint', 'size' => 1, 'not_null' => true, 'default' => 1),
	),
	array(
		array('type' => 'primary', 'columns' => array('id_review', 'id_member')),
	),
	array(),
	'ignore'
);

$smcFunc['db_create_table']('{db_prefix}ds_comments',
	array(
		array('name' => 'id_comment', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'auto' => true, 'not_null' => true),
		array('name' => 'id_file', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'id_member', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'member_name', 'type' => 'varchar', 'size' => 190, 'not_null' => true, 'default' => ''),
		array('name' => 'id_parent', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'body', 'type' => 'text', 'not_null' => true),
		array('name' => 'approved', 'type' => 'tinyint', 'size' => 1, 'not_null' => true, 'default' => 1),
		array('name' => 'created_at', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
	),
	array(
		array('type' => 'primary', 'columns' => array('id_comment')),
		array('type' => 'index', 'columns' => array('id_file')),
		array('type' => 'index', 'columns' => array('id_member')),
		array('type' => 'index', 'columns' => array('approved')),
	),
	array(),
	'ignore'
);

$smcFunc['db_create_table']('{db_prefix}ds_reports',
	array(
		array('name' => 'id_report', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'auto' => true, 'not_null' => true),
		array('name' => 'id_file', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'id_comment', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'id_review', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'id_member', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'member_name', 'type' => 'varchar', 'size' => 190, 'not_null' => true, 'default' => ''),
		array('name' => 'report_type', 'type' => 'varchar', 'size' => 32, 'not_null' => true, 'default' => 'broken'),
		array('name' => 'body', 'type' => 'text', 'not_null' => true),
		array('name' => 'status', 'type' => 'varchar', 'size' => 12, 'not_null' => true, 'default' => 'open'),
		array('name' => 'handled_by', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'created_at', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'resolved_at', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
	),
	array(
		array('type' => 'primary', 'columns' => array('id_report')),
		array('type' => 'index', 'columns' => array('id_file')),
		array('type' => 'index', 'columns' => array('status')),
	),
	array(),
	'ignore'
);

$smcFunc['db_create_table']('{db_prefix}ds_log',
	array(
		array('name' => 'id_log', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'auto' => true, 'not_null' => true),
		array('name' => 'id_file', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'id_member', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'member_name', 'type' => 'varchar', 'size' => 190, 'not_null' => true, 'default' => ''),
		array('name' => 'action', 'type' => 'varchar', 'size' => 32, 'not_null' => true, 'default' => ''),
		array('name' => 'details', 'type' => 'text', 'not_null' => true),
		array('name' => 'created_at', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
	),
	array(
		array('type' => 'primary', 'columns' => array('id_log')),
		array('type' => 'index', 'columns' => array('id_file')),
		array('type' => 'index', 'columns' => array('action')),
		array('type' => 'index', 'columns' => array('created_at')),
	),
	array(),
	'ignore'
);

$smcFunc['db_create_table']('{db_prefix}ds_favorites',
	array(
		array('name' => 'id_file', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'id_member', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'created_at', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
	),
	array(
		array('type' => 'primary', 'columns' => array('id_file', 'id_member')),
		array('type' => 'index', 'columns' => array('id_member')),
	),
	array(),
	'ignore'
);

$smcFunc['db_create_table']('{db_prefix}ds_download_log',
	array(
		array('name' => 'id_dl', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'auto' => true, 'not_null' => true),
		array('name' => 'id_file', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'id_version', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'id_member', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'member_name', 'type' => 'varchar', 'size' => 190, 'not_null' => true, 'default' => ''),
		array('name' => 'identity', 'type' => 'varchar', 'size' => 80, 'not_null' => true, 'default' => ''),
		array('name' => 'day', 'type' => 'char', 'size' => 10, 'not_null' => true, 'default' => ''),
		array('name' => 'month', 'type' => 'char', 'size' => 7, 'not_null' => true, 'default' => ''),
		array('name' => 'downloaded_at', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'status', 'type' => 'varchar', 'size' => 16, 'not_null' => true, 'default' => 'completed'),
	),
	array(
		array('type' => 'primary', 'columns' => array('id_dl')),
		array('type' => 'index', 'columns' => array('id_file')),
		array('type' => 'index', 'columns' => array('id_version')),
		array('type' => 'index', 'columns' => array('id_member')),
		array('type' => 'index', 'columns' => array('identity')),
		array('type' => 'index', 'columns' => array('day')),
		array('type' => 'index', 'columns' => array('month')),
		array('type' => 'index', 'columns' => array('downloaded_at')),
	),
	array(),
	'ignore'
);

$smcFunc['db_create_table']('{db_prefix}ds_tokens',
	array(
		array('name' => 'token', 'type' => 'char', 'size' => 64, 'not_null' => true, 'default' => ''),
		array('name' => 'id_file', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'id_version', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'id_member', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'created_at', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'expires_at', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'used', 'type' => 'tinyint', 'size' => 1, 'not_null' => true, 'default' => 0),
	),
	array(
		array('type' => 'primary', 'columns' => array('token')),
		array('type' => 'index', 'columns' => array('id_file')),
		array('type' => 'index', 'columns' => array('expires_at')),
	),
	array(),
	'ignore'
);

$smcFunc['db_create_table']('{db_prefix}ds_rate_limit',
	array(
		array('name' => 'rl_key', 'type' => 'char', 'size' => 80, 'not_null' => true, 'default' => ''),
		array('name' => 'count', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
		array('name' => 'window_start', 'type' => 'int', 'size' => 10, 'unsigned' => true, 'not_null' => true, 'default' => 0),
	),
	array(
		array('type' => 'primary', 'columns' => array('rl_key')),
	),
	array(),
	'ignore'
);

// ---- Settings --------------------------------------------------------------

$defaults = array(
	'ds_version' => '1.0.0',
	'ds_enabled' => '1',
	'ds_approval_required' => '1',
	'ds_reviews_enabled' => '1',
	'ds_reviews_approval' => '0',
	'ds_comments_enabled' => '1',
	'ds_comments_approval' => '0',
	'ds_keep_old_versions' => '1',
	'ds_max_filesize' => '10485760',
	'ds_files_per_page' => '20',
	'ds_dl_rate_limit' => '60',
	'ds_dedupe_window' => '86400',
	'ds_homepage_announcement' => '',
	'ds_malware_scanner' => '',
	'ds_storage_path' => '',
	'ds_allowed_ext' => '',
);

$update = array();
foreach ($defaults as $variable => $value)
	if (!isset($modSettings[$variable]))
		$update[$variable] = $value;

if (!empty($update))
	updateSettings($update);

// ---- Default membergroup permissions ---------------------------------------

$permissionInserts = array(
	array(-1, 'download_view'),
	array(0, 'download_view'),
	array(0, 'download_rate'),
	array(0, 'download_comment'),
	array(0, 'download_report'),
	array(0, 'download_submit'),
	array(2, 'download_view'),
	array(2, 'download_moderate'),
);

$smcFunc['db_insert']('ignore',
	'{db_prefix}permissions',
	array('id_group' => 'int', 'permission' => 'string'),
	$permissionInserts,
	array('id_group', 'permission')
);

// ---- Protected storage -----------------------------------------------------

/**
 * Create and protect the file storage directory.
 */
if (!function_exists('ds_install_storage'))
{
function ds_install_storage()
{
	global $boarddir, $modSettings, $context;

	$path = !empty($modSettings['ds_storage_path']) ? trim($modSettings['ds_storage_path']) : '';
	if ($path === '')
		$path = $boarddir . '/ds_files';

	$ok = is_dir($path);
	if (!$ok)
		$ok = @mkdir($path, 0755, true) || is_dir($path);

	// Hardening: no direct web access, no script execution.
	if ($ok)
	{
		$htaccess = $path . '/.htaccess';
		if (!file_exists($htaccess))
		{
			@file_put_contents($htaccess,
				"# Download System - deny all direct web access\n"
				. "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
				. "<IfModule !mod_authz_core.c>\n\tOrder Deny,Allow\n\tDeny from all\n</IfModule>\n"
				. "<FilesMatch \"\\.(php|phtml|php[0-9]|phar|cgi|pl|py|sh)$\">\n\tRequire all denied\n</FilesMatch>\n");
			@chmod($htaccess, 0644);
		}

		if (!file_exists($path . '/index.php'))
		{
			@file_put_contents($path . '/index.php', "<?php\nheader('HTTP/1.1 403 Forbidden');\ndie('Forbidden');\n");
			@chmod($path . '/index.php', 0644);
		}
		if (!file_exists($path . '/index.html'))
		{
			@file_put_contents($path . '/index.html', '<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>403 Forbidden</h1></body></html>');
			@chmod($path . '/index.html', 0644);
		}

		$ok = is_writable($path);
	}

	$context['ds_storage_ok'] = $ok;

	return $ok;
}
}

ds_install_storage();
