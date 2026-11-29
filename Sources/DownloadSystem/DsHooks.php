<?php

/**
 * Download System
 * Hook callbacks. This file contains the complete integration surface with
 * SMF core: no SMF core file is ever modified, everything runs through
 * officially supported integration hooks.
 *
 * Registered hooks (verified against SMF 2.1.8 sources):
 *  - integrate_actions          (index.php, line ~422)
 *  - integrate_menu_buttons     (Sources/Subs.php, line ~5607)
 *  - integrate_admin_areas      (Sources/Subs-Menu.php, line ~74)
 *  - integrate_load_permissions (Sources/ManagePermissions.php, line ~1640)
 *  - integrate_credits          (Sources/Subs.php)
 *
 * @package DownloadSystem
 * @version 1.0.1
 * @author Rumpa
 * @copyright Rumpa
 * @website https://abruar.online/abruar
 */

if (!defined('SMF'))
	die('Hacking attempt...');

/**
 * integrate_actions: register the downloads action.
 *
 * @param array $actionArray
 */
function ds_hook_actions(&$actionArray)
{
	$actionArray['downloads'] = array('DownloadSystem.php', 'DownloadSystemMain');
}

/**
 * integrate_menu_buttons: main menu entry.
 *
 * @param array $buttons
 */
function ds_hook_menu_buttons(&$buttons)
{
	global $txt, $scripturl, $modSettings, $context, $user_info;

	loadLanguage('DownloadSystem', '', false);

	$buttons['downloads'] = array(
		'title' => $txt['ds_menu'],
		'icon' => 'download',
		'href' => $scripturl . '?action=downloads',
		'show' => allowedTo('download_view'),
		'sub_buttons' => array(
			'search' => array(
				'title' => $txt['ds_search'],
				'href' => $scripturl . '?action=downloads;sa=search',
				'show' => allowedTo('download_view'),
			),
			'my' => array(
				'title' => $txt['ds_member_menu'],
				'href' => $scripturl . '?action=downloads;sa=member',
				'show' => empty($user_info['is_guest']) && allowedTo('download_view'),
			),
			'submit' => array(
				'title' => $txt['ds_submit'],
				'href' => $scripturl . '?action=downloads;sa=submit',
				'show' => allowedTo('download_submit'),
			),
		),
	);
}

/**
 * integrate_admin_areas: administration section.
 *
 * @param array $admin_areas
 */
function ds_hook_admin_areas(&$admin_areas)
{
	global $txt;

	loadLanguage('DownloadSystem');

	$admin_areas['downloads'] = array(
		'title' => $txt['ds_admin_section'],
		'permission' => array('download_manage', 'download_moderate'),
		'areas' => array(
			'dsadmin' => array(
				'label' => $txt['ds_admin_title'],
				'file' => 'DownloadSystem/DsAdmin.php',
				'function' => 'dsAdminMain',
				'icon' => 'packages',
				'permission' => array('download_manage', 'download_moderate'),
				'subsections' => array(
					'dashboard' => array($txt['ds_adm_dash']),
					'files' => array($txt['ds_adm_files']),
					'categories' => array($txt['ds_adm_categories']),
					'uploads' => array($txt['ds_adm_uploads']),
					'versions' => array($txt['ds_adm_versions']),
					'approvals' => array($txt['ds_adm_approvals']),
					'reviews' => array($txt['ds_adm_reviews']),
					'comments' => array($txt['ds_adm_comments']),
					'reports' => array($txt['ds_adm_reports']),
					'stats' => array($txt['ds_adm_stats']),
					'logs' => array($txt['ds_adm_logs']),
					'permissions' => array($txt['ds_adm_permissions']),
					'settings' => array($txt['ds_adm_settings']),
					'about' => array($txt['ds_adm_about']),
				),
			),
		),
	);
}

/**
 * integrate_load_permissions: custom permission group and permissions.
 *
 * @param array $permissionGroups
 * @param array $permissionList
 * @param array $leftPermissionGroups
 * @param array $hiddenPermissions
 * @param array $relabelPermissions
 */
function ds_hook_permissions(&$permissionGroups, &$permissionList, &$leftPermissionGroups, &$hiddenPermissions, &$relabelPermissions)
{
	loadLanguage('DownloadSystem', '', false);

	$permissionGroups['membergroup'][] = 'download_system';

	$permissionList['membergroup']['download_view'] = array(false, 'download_system');
	$permissionList['membergroup']['download_submit'] = array(false, 'download_system');
	$permissionList['membergroup']['download_rate'] = array(false, 'download_system');
	$permissionList['membergroup']['download_comment'] = array(false, 'download_system');
	$permissionList['membergroup']['download_report'] = array(false, 'download_system');
	$permissionList['membergroup']['download_moderate'] = array(false, 'download_system');
	$permissionList['membergroup']['download_manage'] = array(false, 'download_system');
}

/**
 * integrate_credits: package credit on the credits page.
 *
 * @param array $credits
 */
function ds_hook_credits(&$credits)
{
	global $modSettings;

	$credits['mods'][] = array(
		'title' => 'Download System',
		'author' => 'Rumpa',
		'version' => !empty($modSettings['ds_version']) ? $modSettings['ds_version'] : '1.0.1',
		'website' => 'https://abruar.online/abruar',
	);
}
