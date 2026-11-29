<?php

/**
 * Download System - uninstall script.
 * Executed by the SMF 2.1 Package Manager through <code> in package-info.xml.
 *
 * Removes all tables, settings and hook registrations created by this mod.
 * Uploaded files in the storage directory are intentionally preserved so no
 * user data is destroyed; the directory can be removed manually if wanted.
 *
 * @package DownloadSystem
 * @version 1.0.0
 * @author Rumpa
 * @copyright Rumpa
 * @website https://abruar.online/abruar
 */

if (!defined('SMF'))
	die('Hacking attempt...');

global $smcFunc, $modSettings;

// db_drop_table belongs to the database "packages" extension.
if (function_exists('db_extend'))
	db_extend('packages');

$tables = array(
	'ds_categories',
	'ds_files',
	'ds_versions',
	'ds_screenshots',
	'ds_reviews',
	'ds_review_votes',
	'ds_comments',
	'ds_reports',
	'ds_log',
	'ds_favorites',
	'ds_download_log',
	'ds_tokens',
	'ds_rate_limit',
);

foreach ($tables as $table)
	$smcFunc['db_drop_table']('{db_prefix}' . $table);

// Remove our settings only - never touch unrelated SMF data.
$smcFunc['db_query']('', '
	DELETE FROM {db_prefix}settings
	WHERE variable LIKE {string:prefix}',
	array('prefix' => 'ds\_%')
);

// Clean cached hook copies from modSettings.
$hook_settings = array();
foreach (array('integrate_actions', 'integrate_menu_buttons', 'integrate_admin_areas', 'integrate_load_permissions', 'integrate_credits') as $hook)
	if (isset($modSettings[$hook]))
		$hook_settings[$hook] = '';

if (!empty($hook_settings))
	updateSettings($hook_settings, true);
