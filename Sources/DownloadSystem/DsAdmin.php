<?php

/**
 * Download System
 * Administration controller: dashboard, file/category management, versions,
 * approvals, reviews, comments, reports, statistics, logs and settings.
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
 * Admin dispatcher for ?action=admin;area=dsadmin.
 */
function dsAdminMain()
{
	global $context, $txt, $sourcedir;

	loadLanguage('DownloadSystem');
	loadTemplate('DownloadSystem');
	loadTemplate('DownloadSystemAdmin');
	loadCSSFile('download-system.css');

	require_once($sourcedir . '/DownloadSystem/DsSubs.php');

	$sections = array(
		'dashboard' => 'dsAdminDashboard',
		'files' => 'dsAdminFiles',
		'categories' => 'dsAdminCategories',
		'uploads' => 'dsAdminUploads',
		'versions' => 'dsAdminVersions',
		'approvals' => 'dsAdminApprovals',
		'reviews' => 'dsAdminReviews',
		'comments' => 'dsAdminComments',
		'reports' => 'dsAdminReports',
		'stats' => 'dsAdminStats',
		'logs' => 'dsAdminLogs',
		'permissions' => 'dsAdminPermissions',
		'settings' => 'dsAdminSettings',
		'about' => 'dsAdminAbout',
	);

	$_REQUEST['sa'] = isset($_REQUEST['sa'], $sections[$_REQUEST['sa']]) ? $_REQUEST['sa'] : 'dashboard';
	$context['ds_admin_sa'] = $_REQUEST['sa'];

	call_user_func($sections[$_REQUEST['sa']]);
}

/**
 * Section 1: Dashboard.
 */
function dsAdminDashboard()
{
	global $context, $txt, $smcFunc;

	if (!ds_can_moderate())
		fatal_lang_error('ds_err_not_allowed', false);

	$context['page_title'] = $txt['ds_adm_dash'];
	$context['sub_template'] = 'ds_admin_dashboard';

	$context['ds_dash_stats'] = ds_global_stats();
	$context['ds_dash_stats']['pending'] = 0;
	$context['ds_dash_stats']['reports'] = 0;
	$context['ds_dash_stats']['unapproved_reviews'] = 0;
	$context['ds_dash_stats']['unapproved_comments'] = 0;

	$request = $smcFunc['db_query']('', '
		SELECT
			(SELECT COUNT(*) FROM {db_prefix}ds_files WHERE status = {string:pending}) AS pending,
			(SELECT COUNT(*) FROM {db_prefix}ds_reports WHERE status = {string:open}) AS reports,
			(SELECT COUNT(*) FROM {db_prefix}ds_reviews WHERE approved = 0) AS reviews,
			(SELECT COUNT(*) FROM {db_prefix}ds_comments WHERE approved = 0) AS comments',
		array('pending' => 'pending', 'open' => 'open')
	);
	$row = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);
	if (!empty($row))
		$context['ds_dash_stats'] += array(
			'pending' => (int) $row['pending'],
			'reports' => (int) $row['reports'],
			'unapproved_reviews' => (int) $row['reviews'],
			'unapproved_comments' => (int) $row['comments'],
		);

	$context['ds_dash_recent'] = ds_query_files(array('limit' => 8, 'not_disabled' => true), 'newest');
	$context['ds_dash_top'] = ds_query_files(array('limit' => 8, 'not_disabled' => true), 'downloads');
}

/**
 * Section 2: All downloads with moderation actions.
 */
function dsAdminFiles()
{
	global $context, $txt, $scripturl;

	if (!ds_can_moderate())
		fatal_lang_error('ds_err_not_allowed', false);

	ds_handle_admin_file_actions();
	createToken('ds-admin');

	$context['page_title'] = $txt['ds_adm_files'];
	$context['sub_template'] = 'ds_admin_files';

	$filters = array(
		'status' => isset($_REQUEST['fstatus']) && in_array($_REQUEST['fstatus'], array('approved', 'pending', 'rejected')) ? (string) $_REQUEST['fstatus'] : '',
		'category' => isset($_REQUEST['fcat']) ? (int) $_REQUEST['fcat'] : 0,
		'name' => isset($_REQUEST['fname']) ? trim((string) $_REQUEST['fname']) : '',
	);
	$context['ds_admin_filters'] = $filters;

	$query_filters = array();
	if ($filters['status'] !== '')
		$query_filters['status'] = $filters['status'];
	if (!empty($filters['category']))
		$query_filters['category'] = $filters['category'];
	if ($filters['name'] !== '')
		$query_filters['name'] = $filters['name'];

	$per_page = 25;
	$total = ds_query_files($query_filters, 'newest', 0, 0, true);
	$start = ds_safe_start(max(0, $total - 1));
	$context['ds_admin_files'] = ds_query_files($query_filters, 'newest', $start, $per_page);
	$context['ds_admin_pagination'] = constructPageIndex($scripturl . '?action=admin;area=dsadmin;sa=files;fstatus=' . urlencode($filters['status']) . ';fcat=' . $filters['category'] . ';fname=' . urlencode($filters['name']), $start, $total, $per_page);

	$context['ds_categories'] = array();
	foreach (ds_get_categories(false) as $id => $cat)
		$context['ds_categories'][] = $cat + array('id_cat' => $id);
}

/**
 * Handle moderation POST actions coming from the file list.
 */
function ds_handle_admin_file_actions()
{
	global $smcFunc, $scripturl;

	if (!isset($_POST['ds_file_action']))
		return;

	checkSession('post');
	verifyToken('ds-admin');

	if (!ds_can_moderate())
		fatal_lang_error('ds_err_not_allowed', false);

	$id_file = isset($_POST['id_file']) ? (int) $_POST['id_file'] : 0;
	$do = (string) $_POST['ds_file_action'];

	if ($do === 'delete')
		ds_delete_file($id_file);
	elseif ($do === 'approve')
		ds_approve_file($id_file);
	elseif ($do === 'reject')
		ds_reject_file($id_file, isset($_POST['reason']) ? trim((string) $_POST['reason']) : '');
	elseif ($do === 'feature')
	{
		$smcFunc['db_query']('', '
			UPDATE {db_prefix}ds_files
			SET featured = 1 - featured
			WHERE id_file = {int:file}',
			array('file' => $id_file)
		);
		ds_log('file_feature', '', $id_file);
	}
	elseif ($do === 'disable')
	{
		$smcFunc['db_query']('', '
			UPDATE {db_prefix}ds_files
			SET disabled = 1 - disabled
			WHERE id_file = {int:file}',
			array('file' => $id_file)
		);
		ds_log('file_disable', '', $id_file);
	}

	redirectexit($scripturl . '?action=admin;area=dsadmin;sa=files');
}

/**
 * Section 3: Category management.
 */
function dsAdminCategories()
{
	global $context, $txt, $scripturl, $smcFunc;

	if (!allowedTo('download_manage'))
		fatal_lang_error('ds_err_not_allowed', false);

	createToken('ds-admin');
	$context['page_title'] = $txt['ds_adm_categories'];
	$context['sub_template'] = 'ds_admin_categories';

	// Reorder.
	if (isset($_GET['move'], $_GET['cat']))
	{
		checkSession('get');
		ds_admin_move_category((int) $_GET['cat'], $_GET['move'] === 'up' ? -1 : 1);
		redirectexit($scripturl . '?action=admin;area=dsadmin;sa=categories');
	}

	// Edit form data.
	$context['ds_edit_cat'] = null;
	if (isset($_GET['edit']))
	{
		$request = $smcFunc['db_query']('', '
			SELECT *
			FROM {db_prefix}ds_categories
			WHERE id_cat = {int:cat}',
			array('cat' => (int) $_GET['edit'])
		);
		$context['ds_edit_cat'] = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);
	}

	$context['ds_membergroups'] = ds_get_membergroups();

	if (isset($_POST['ds_cat_save']))
	{
		checkSession('post');
		verifyToken('ds-admin');

		ds_admin_save_category(!empty($_POST['id_cat']) ? (int) $_POST['id_cat'] : 0);
		redirectexit($scripturl . '?action=admin;area=dsadmin;sa=categories');
	}

	if (isset($_POST['ds_cat_delete']))
	{
		checkSession('post');
		verifyToken('ds-admin');

		ds_admin_delete_category((int) $_POST['id_cat']);
		redirectexit($scripturl . '?action=admin;area=dsadmin;sa=categories');
	}

	$cats = ds_get_categories(false);
	$context['ds_cat_tree'] = array();
	foreach (ds_category_tree($cats, 0) as $id => $cat)
	{
		$context['ds_cat_tree'][] = $cat + array('id_cat' => $id, 'depth' => 0);
		foreach (ds_category_tree($cats, $id) as $sid => $sub)
			$context['ds_cat_tree'][] = $sub + array('id_cat' => $sid, 'depth' => 1);
	}
}

/**
 * Fetch selectable membergroups.
 *
 * @return array
 */
function ds_get_membergroups()
{
	global $smcFunc, $txt;

	$groups = array(
		array('id_group' => -1, 'group_name' => $txt['ds_group_guests']),
		array('id_group' => 0, 'group_name' => $txt['ds_group_regular']),
		array('id_group' => 1, 'group_name' => $txt['ds_group_admins']),
		array('id_group' => 2, 'group_name' => $txt['ds_group_moderators']),
	);

	$request = $smcFunc['db_query']('', '
		SELECT id_group, group_name
		FROM {db_prefix}membergroups
		WHERE id_group > 2 AND min_posts = -1
		ORDER BY group_name',
		array()
	);
	while ($row = $smcFunc['db_fetch_assoc']($request))
		$groups[] = $row;
	$smcFunc['db_free_result']($request);

	return $groups;
}

/**
 * Save a category create/update, including optional icon upload.
 *
 * @param int $id_cat 0 = create.
 */
function ds_admin_save_category($id_cat)
{
	global $smcFunc;

	$name = isset($_POST['name']) ? trim((string) $_POST['name']) : '';
	if ($name === '')
		fatal_lang_error('ds_err_required', false);

	$id_parent = isset($_POST['id_parent']) ? (int) $_POST['id_parent'] : 0;

	// A category can never be its own parent.
	if ($id_cat > 0 && $id_parent === $id_cat)
		$id_parent = 0;

	$groups_view = isset($_POST['groups_view']) && is_array($_POST['groups_view'])
		? implode(',', array_map('intval', $_POST['groups_view']))
		: '';
	$groups_upload = isset($_POST['groups_upload']) && is_array($_POST['groups_upload'])
		? implode(',', array_map('intval', $_POST['groups_upload']))
		: '';

	$icon = '';
	if ($id_cat > 0)
	{
		$request = $smcFunc['db_query']('', '
			SELECT icon FROM {db_prefix}ds_categories
			WHERE id_cat = {int:cat}',
			array('cat' => $id_cat)
		);
		$existing = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);
		$icon = !empty($existing['icon']) ? $existing['icon'] : '';
	}

	if (!empty($_FILES['ds_icon']) && isset($_FILES['ds_icon']['tmp_name']) && $_FILES['ds_icon']['error'] === UPLOAD_ERR_OK)
	{
		$uploaded = ds_store_uploaded_file($_FILES['ds_icon']['tmp_name'], (string) $_FILES['ds_icon']['name']);
		$info = @getimagesize(ds_storage_dir() . '/' . $uploaded['stored_name']);
		if ($info === false || $info[0] > 128 || $info[1] > 128)
		{
			@unlink(ds_storage_dir() . '/' . $uploaded['stored_name']);
			fatal_lang_error('ds_err_icon', false);
		}

		$old = $icon;
		$icon = $uploaded['stored_name'];
		if ($old !== '')
			ds_delete_stored_file($old);
	}

	$now = time();

	if ($id_cat === 0)
	{
		$request = $smcFunc['db_query']('', '
			SELECT COALESCE(MAX(cat_order), -1) + 1 AS next
			FROM {db_prefix}ds_categories
			WHERE id_parent = {int:parent}',
			array('parent' => $id_parent)
		);
		$row = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);

		$smcFunc['db_insert']('insert',
			'{db_prefix}ds_categories',
			array(
				'id_parent' => 'int',
				'cat_order' => 'int',
				'name' => 'string',
				'description' => 'string',
				'icon' => 'string',
				'groups_view' => 'string',
				'groups_upload' => 'string',
				'file_count' => 'int',
				'created_at' => 'int',
			),
			array(
				$id_parent,
				(int) $row['next'],
				mb_substr($name, 0, 190),
				isset($_POST['description']) ? trim((string) $_POST['description']) : '',
				$icon,
				$groups_view,
				$groups_upload,
				0,
				$now,
			),
			array('id_cat')
		);

		ds_log('cat_create', $name);
	}
	else
	{
		$smcFunc['db_query']('', '
			UPDATE {db_prefix}ds_categories
			SET id_parent = {int:parent}, name = {string:name}, description = {string:description},
				icon = {string:icon}, groups_view = {string:groups_view}, groups_upload = {string:groups_upload}
			WHERE id_cat = {int:cat}',
			array(
				'parent' => $id_parent,
				'name' => mb_substr($name, 0, 190),
				'description' => isset($_POST['description']) ? trim((string) $_POST['description']) : '',
				'icon' => $icon,
				'groups_view' => $groups_view,
				'groups_upload' => $groups_upload,
				'cat' => $id_cat,
			)
		);

		ds_log('cat_edit', $name, 0);
	}
}

/**
 * Move a category up or down within its parent level.
 *
 * @param int $id_cat
 * @param int $direction -1 or 1
 */
function ds_admin_move_category($id_cat, $direction)
{
	global $smcFunc;

	$id_cat = (int) $id_cat;

	$request = $smcFunc['db_query']('', '
		SELECT id_cat, id_parent, cat_order
		FROM {db_prefix}ds_categories
		WHERE id_cat = {int:cat}',
		array('cat' => $id_cat)
	);
	$cat = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (empty($cat))
		return;

	$request = $smcFunc['db_query']('', '
		SELECT id_cat, cat_order
		FROM {db_prefix}ds_categories
		WHERE id_parent = {int:parent} AND id_cat != {int:cat}' . ($direction < 0 ? '
			AND cat_order <= {int:order}' : '
			AND cat_order >= {int:order}') . '
		ORDER BY cat_order ' . ($direction < 0 ? 'DESC' : 'ASC') . '
		LIMIT 1',
		array('parent' => (int) $cat['id_parent'], 'cat' => $id_cat, 'order' => (int) $cat['cat_order'])
	);
	$neighbor = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (empty($neighbor))
		return;

	$smcFunc['db_query']('', '
		UPDATE {db_prefix}ds_categories
		SET cat_order = {int:order}
		WHERE id_cat = {int:cat}',
		array('order' => (int) $neighbor['cat_order'], 'cat' => $id_cat)
	);
	$smcFunc['db_query']('', '
		UPDATE {db_prefix}ds_categories
		SET cat_order = {int:order}
		WHERE id_cat = {int:cat}',
		array('order' => (int) $cat['cat_order'], 'cat' => (int) $neighbor['id_cat'])
	);

	ds_log('cat_order', (string) $id_cat);
}

/**
 * Delete a category. Refuses when it still contains files or sub categories.
 *
 * @param int $id_cat
 */
function ds_admin_delete_category($id_cat)
{
	global $smcFunc;

	$id_cat = (int) $id_cat;

	$request = $smcFunc['db_query']('', '
		SELECT
			(SELECT COUNT(*) FROM {db_prefix}ds_files WHERE id_cat = {int:cat}) AS files,
			(SELECT COUNT(*) FROM {db_prefix}ds_categories WHERE id_parent = {int:cat}) AS subs,
			(SELECT COUNT(*) FROM {db_prefix}ds_categories WHERE id_cat = {int:cat}) AS exists_cat',
		array('cat' => $id_cat)
	);
	$row = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (empty($row) || (int) $row['exists_cat'] === 0)
		fatal_lang_error('ds_err_not_found', false);

	if ((int) $row['files'] > 0)
		fatal_lang_error('ds_err_cat_has_files', false);
	if ((int) $row['subs'] > 0)
		fatal_lang_error('ds_err_cat_has_subs', false);

	$request = $smcFunc['db_query']('', '
		SELECT icon FROM {db_prefix}ds_categories
		WHERE id_cat = {int:cat}',
		array('cat' => $id_cat)
	);
	$cat = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	$smcFunc['db_query']('', '
		DELETE FROM {db_prefix}ds_categories
		WHERE id_cat = {int:cat}',
		array('cat' => $id_cat)
	);

	if (!empty($cat['icon']))
		ds_delete_stored_file($cat['icon']);

	ds_log('cat_delete', (string) $id_cat);
}

/**
 * Section 4: Admin upload form (reuses the member submission flow).
 */
function dsAdminUploads()
{
	global $context, $txt;

	if (!allowedTo('download_manage') && !allowedTo('download_submit'))
		fatal_lang_error('ds_err_not_allowed', false);

	dsSubmit();
}

/**
 * Section 5: Version management for one file.
 */
function dsAdminVersions()
{
	global $context, $txt, $scripturl, $smcFunc, $modSettings;

	if (!ds_can_moderate())
		fatal_lang_error('ds_err_not_allowed', false);

	createToken('ds-admin');

	$id_file = isset($_REQUEST['dl']) ? (int) $_REQUEST['dl'] : 0;
	$file = ds_get_file_or_fail($id_file, false);
	$file['id_file'] = (int) $file['id_file'];

	$context['page_title'] = $txt['ds_adm_versions'] . ': ' . $file['name'];
	$context['sub_template'] = 'ds_admin_versions';
	$context['ds_file'] = $file;

	if (isset($_POST['ds_version_delete']))
	{
		checkSession('post');
		verifyToken('ds-admin');

		ds_delete_version((int) $_POST['id_version']);
		redirectexit($scripturl . '?action=admin;area=dsadmin;sa=versions;dl=' . $file['id_file']);
	}

	if (isset($_POST['ds_version_add']))
	{
		checkSession('post');
		verifyToken('ds-admin');

		ds_add_version_row($file['id_file']);
		redirectexit($scripturl . '?action=admin;area=dsadmin;sa=versions;dl=' . $file['id_file']);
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
}

/**
 * Section 6: Pending approvals.
 */
function dsAdminApprovals()
{
	global $context, $txt, $scripturl;

	if (!ds_can_moderate())
		fatal_lang_error('ds_err_not_allowed', false);

	createToken('ds-admin');

	if (isset($_POST['ds_approve']) || isset($_POST['ds_reject']))
	{
		checkSession('post');
		verifyToken('ds-admin');

		$id_file = isset($_POST['id_file']) ? (int) $_POST['id_file'] : 0;
		if (isset($_POST['ds_approve']))
			ds_approve_file($id_file);
		else
			ds_reject_file($id_file, isset($_POST['reason']) ? trim((string) $_POST['reason']) : '');

		redirectexit($scripturl . '?action=admin;area=dsadmin;sa=approvals');
	}

	$context['page_title'] = $txt['ds_adm_approvals'];
	$context['sub_template'] = 'ds_admin_approvals';
	$context['ds_pending'] = ds_query_files(array('status' => 'pending', 'limit' => 100), 'newest');
}

/**
 * Section 7: Reviews moderation.
 */
function dsAdminReviews()
{
	global $context, $txt, $scripturl, $smcFunc;

	if (!ds_can_moderate())
		fatal_lang_error('ds_err_not_allowed', false);

	createToken('ds-admin');

	if (isset($_POST['ds_review_action']))
	{
		checkSession('post');
		verifyToken('ds-admin');

		ds_moderate_review((int) $_POST['id_review'], $_POST['ds_review_action'] === 'approve' ? 'approve' : 'delete');
		redirectexit($scripturl . '?action=admin;area=dsadmin;sa=reviews');
	}

	$context['page_title'] = $txt['ds_adm_reviews'];
	$context['sub_template'] = 'ds_admin_reviews';
	$context['ds_reviews'] = array();

	$request = $smcFunc['db_query']('', '
		SELECT r.*, f.name AS file_name
		FROM {db_prefix}ds_reviews AS r
			INNER JOIN {db_prefix}ds_files AS f ON (f.id_file = r.id_file)
		ORDER BY r.approved ASC, r.created_at DESC
		LIMIT 200',
		array()
	);
	while ($row = $smcFunc['db_fetch_assoc']($request))
	{
		$row['date_text'] = timeformat((int) $row['created_at']);
		$context['ds_reviews'][] = $row;
	}
	$smcFunc['db_free_result']($request);
}

/**
 * Section 8: Comments moderation.
 */
function dsAdminComments()
{
	global $context, $txt, $scripturl, $smcFunc;

	if (!ds_can_moderate())
		fatal_lang_error('ds_err_not_allowed', false);

	createToken('ds-admin');

	if (isset($_POST['ds_comment_action']))
	{
		checkSession('post');
		verifyToken('ds-admin');

		ds_moderate_comment((int) $_POST['id_comment'], $_POST['ds_comment_action'] === 'approve' ? 'approve' : 'delete');
		redirectexit($scripturl . '?action=admin;area=dsadmin;sa=comments');
	}

	$context['page_title'] = $txt['ds_adm_comments'];
	$context['sub_template'] = 'ds_admin_comments';
	$context['ds_comments'] = array();

	$request = $smcFunc['db_query']('', '
		SELECT cm.*, f.name AS file_name
		FROM {db_prefix}ds_comments AS cm
			INNER JOIN {db_prefix}ds_files AS f ON (f.id_file = cm.id_file)
		ORDER BY cm.approved ASC, cm.created_at DESC
		LIMIT 200',
		array()
	);
	while ($row = $smcFunc['db_fetch_assoc']($request))
	{
		$row['date_text'] = timeformat((int) $row['created_at']);
		$context['ds_comments'][] = $row;
	}
	$smcFunc['db_free_result']($request);
}

/**
 * Section 9: Reports dashboard.
 */
function dsAdminReports()
{
	global $context, $txt, $scripturl, $smcFunc, $user_info;

	if (!ds_can_moderate())
		fatal_lang_error('ds_err_not_allowed', false);

	createToken('ds-admin');

	if (isset($_POST['ds_report_action']))
	{
		checkSession('post');
		verifyToken('ds-admin');

		$id_report = (int) $_POST['id_report'];
		$do = (string) $_POST['ds_report_action'];

		if ($do === 'dismiss')
		{
			$smcFunc['db_query']('', '
				UPDATE {db_prefix}ds_reports
				SET status = {string:resolved}, handled_by = {int:mod}, resolved_at = {int:now}
				WHERE id_report = {int:report}',
				array('resolved' => 'resolved', 'mod' => (int) $user_info['id'], 'now' => time(), 'report' => $id_report)
			);
			ds_log('report_resolve', '', 0);
		}
		elseif (in_array($do, array('delete_file', 'disable_file')))
		{
			$request = $smcFunc['db_query']('', '
				SELECT id_file FROM {db_prefix}ds_reports
				WHERE id_report = {int:report}',
				array('report' => $id_report)
			);
			$report = $smcFunc['db_fetch_assoc']($request);
			$smcFunc['db_free_result']($request);

			if (!empty($report['id_file']))
			{
				if ($do === 'delete_file')
					ds_delete_file((int) $report['id_file']);
				else
				{
					$smcFunc['db_query']('', '
						UPDATE {db_prefix}ds_files
						SET disabled = 1
						WHERE id_file = {int:file}',
						array('file' => (int) $report['id_file'])
					);
					ds_log('file_disable', '', (int) $report['id_file']);
				}
			}
		}
		elseif ($do === 'purge')
		{
			$smcFunc['db_query']('', '
				DELETE FROM {db_prefix}ds_reports
				WHERE id_report = {int:report}',
				array('report' => $id_report)
			);
		}

		redirectexit($scripturl . '?action=admin;area=dsadmin;sa=reports');
	}

	$context['page_title'] = $txt['ds_adm_reports'];
	$context['sub_template'] = 'ds_admin_reports';
	$context['ds_reports'] = array();

	$request = $smcFunc['db_query']('', '
		SELECT r.*, f.name AS file_name
		FROM {db_prefix}ds_reports AS r
			LEFT JOIN {db_prefix}ds_files AS f ON (f.id_file = r.id_file)
		ORDER BY r.status ASC, r.created_at DESC
		LIMIT 200',
		array()
	);
	while ($row = $smcFunc['db_fetch_assoc']($request))
	{
		$row['date_text'] = timeformat((int) $row['created_at']);
		$context['ds_reports'][] = $row;
	}
	$smcFunc['db_free_result']($request);
}

/**
 * Section 10: Statistics dashboard with charts.
 */
function dsAdminStats()
{
	global $context, $txt, $smcFunc;

	if (!ds_can_moderate())
		fatal_lang_error('ds_err_not_allowed', false);

	$context['page_title'] = $txt['ds_adm_stats'];
	$context['sub_template'] = 'ds_admin_stats';

	$context['ds_stats'] = ds_global_stats();

	$extra = $smcFunc['db_query']('', '
		SELECT
			(SELECT COUNT(*) FROM {db_prefix}ds_files WHERE status = {string:pending}) AS pending,
			(SELECT COUNT(*) FROM {db_prefix}ds_reports WHERE status = {string:open}) AS reports',
		array('pending' => 'pending', 'open' => 'open')
	);
	$row = $smcFunc['db_fetch_assoc']($extra);
	$smcFunc['db_free_result']($extra);
	$context['ds_stats'] += array('pending' => (int) $row['pending'], 'reports' => (int) $row['reports']);

	$context['ds_daily'] = ds_daily_series(30);
	$context['ds_monthly'] = ds_monthly_series(12);

	$context['ds_top'] = ds_query_files(array('limit' => 10, 'not_disabled' => true), 'downloads');
	$context['ds_recent'] = ds_query_files(array('limit' => 10, 'not_disabled' => true), 'newest');
}

/**
 * Daily download counts for the last N days.
 *
 * @param int $days
 * @return array
 */
function ds_daily_series($days)
{
	global $smcFunc;

	$from = gmdate('Y-m-d', time() - ($days - 1) * 86400);

	$request = $smcFunc['db_query']('', '
		SELECT day, COUNT(*) AS num
		FROM {db_prefix}ds_download_log
		WHERE day >= {string:from} AND status = {string:completed}
		GROUP BY day',
		array('from' => $from, 'completed' => 'completed')
	);
	$map = array();
	while ($row = $smcFunc['db_fetch_assoc']($request))
		$map[$row['day']] = (int) $row['num'];
	$smcFunc['db_free_result']($request);

	$series = array();
	$max = 1;
	for ($i = $days - 1; $i >= 0; $i--)
	{
		$day = gmdate('Y-m-d', time() - $i * 86400);
		$value = isset($map[$day]) ? $map[$day] : 0;
		$max = max($max, $value);
		$series[] = array('label' => $day, 'value' => $value);
	}

	foreach ($series as &$point)
		$point['percent'] = (int) round($point['value'] * 100 / $max);
	unset($point);

	return $series;
}

/**
 * Monthly download counts for the last N months.
 *
 * @param int $months
 * @return array
 */
function ds_monthly_series($months)
{
	global $smcFunc;

	$from = gmdate('Y-m', time() - ($months - 1) * 30 * 86400);

	$request = $smcFunc['db_query']('', '
		SELECT month, COUNT(*) AS num
		FROM {db_prefix}ds_download_log
		WHERE month >= {string:from} AND status = {string:completed}
		GROUP BY month',
		array('from' => $from, 'completed' => 'completed')
	);
	$map = array();
	while ($row = $smcFunc['db_fetch_assoc']($request))
		$map[$row['month']] = (int) $row['num'];
	$smcFunc['db_free_result']($request);

	$series = array();
	$max = 1;
	for ($i = $months - 1; $i >= 0; $i--)
	{
		$month = gmdate('Y-m', gmmktime(12, 0, 0, (int) gmdate('n') - $i, 15, (int) gmdate('Y')));
		$value = isset($map[$month]) ? $map[$month] : 0;
		$max = max($max, $value);
		$series[] = array('label' => $month, 'value' => $value);
	}

	foreach ($series as &$point)
		$point['percent'] = (int) round($point['value'] * 100 / $max);
	unset($point);

	return $series;
}

/**
 * Section 11: Activity logs.
 */
function dsAdminLogs()
{
	global $context, $txt, $scripturl, $smcFunc;

	if (!allowedTo('download_manage'))
		fatal_lang_error('ds_err_not_allowed', false);

	$context['page_title'] = $txt['ds_adm_logs'];
	$context['sub_template'] = 'ds_admin_logs';

	$action = isset($_REQUEST['laction']) ? trim((string) $_REQUEST['laction']) : '';
	$search = isset($_REQUEST['lsearch']) ? trim((string) $_REQUEST['lsearch']) : '';
	$context['ds_log_filter'] = array('action' => $action, 'search' => $search);

	$where = array('1=1');
	$params = array();
	if ($action !== '')
	{
		$where[] = 'action LIKE {string:action}';
		$params['action'] = '%' . $smcFunc['db_escape_wildcard_string']($action) . '%';
	}
	if ($search !== '')
	{
		$where[] = '(details LIKE {string:search} OR member_name LIKE {string:search})';
		$params['search'] = '%' . $smcFunc['db_escape_wildcard_string']($search) . '%';
	}

	$request = $smcFunc['db_query']('', '
		SELECT COUNT(*)
		FROM {db_prefix}ds_log
		WHERE ' . implode(' AND ', $where),
		$params
	);
	list ($total) = $smcFunc['db_fetch_row']($request);
	$smcFunc['db_free_result']($request);

	$per_page = 30;
	$start = ds_safe_start(max(0, $total - 1));

	$context['ds_logs'] = array();
	$request = $smcFunc['db_query']('', '
		SELECT *
		FROM {db_prefix}ds_log
		WHERE ' . implode(' AND ', $where) . '
		ORDER BY created_at DESC, id_log DESC
		LIMIT {int:start}, {int:limit}',
		$params + array('start' => $start, 'limit' => $per_page)
	);
	while ($row = $smcFunc['db_fetch_assoc']($request))
	{
		$row['date_text'] = timeformat((int) $row['created_at']);
		$context['ds_logs'][] = $row;
	}
	$smcFunc['db_free_result']($request);

	$context['ds_pagination'] = constructPageIndex($scripturl . '?action=admin;area=dsadmin;sa=logs;laction=' . urlencode($action) . ';lsearch=' . urlencode($search), $start, $total, $per_page);
}

/**
 * Section 12: Permissions overview.
 */
function dsAdminPermissions()
{
	global $context, $txt, $scripturl;

	if (!allowedTo('download_manage'))
		fatal_lang_error('ds_err_not_allowed', false);

	$context['page_title'] = $txt['ds_adm_permissions'];
	$context['sub_template'] = 'ds_admin_permissions';
	$context['ds_permissions_url'] = $scripturl . '?action=admin;area=permissions;sa=groups';

	$context['ds_membergroups_raw'] = ds_get_membergroups();
	$context['ds_categories'] = array();
	foreach (ds_get_categories(false) as $id => $cat)
		$context['ds_categories'][] = $cat + array('id_cat' => $id);
}

/**
 * Section 13: General settings.
 */
function dsAdminSettings()
{
	global $context, $txt, $scripturl, $modSettings;

	if (!allowedTo('download_manage'))
		fatal_lang_error('ds_err_not_allowed', false);

	createToken('ds-admin');

	$context['page_title'] = $txt['ds_adm_settings'];
	$context['sub_template'] = 'ds_admin_settings';

	if (isset($_POST['ds_settings_save']))
	{
		checkSession('post');
		verifyToken('ds-admin');

		$allowed = array_filter(array_map('trim', explode(',', strtolower((string) $_POST['ds_allowed_ext']))), function($ext) {
			return preg_match('~^[a-z0-9]{1,16}$~', $ext) === 1 && !in_array($ext, ds_forbidden_extensions());
		});

		updateSettings(array(
			'ds_enabled' => !empty($_POST['ds_enabled']) ? '1' : '0',
			'ds_approval_required' => !empty($_POST['ds_approval_required']) ? '1' : '0',
			'ds_reviews_enabled' => !empty($_POST['ds_reviews_enabled']) ? '1' : '0',
			'ds_reviews_approval' => !empty($_POST['ds_reviews_approval']) ? '1' : '0',
			'ds_comments_enabled' => !empty($_POST['ds_comments_enabled']) ? '1' : '0',
			'ds_comments_approval' => !empty($_POST['ds_comments_approval']) ? '1' : '0',
			'ds_keep_old_versions' => !empty($_POST['ds_keep_old_versions']) ? '1' : '0',
			'ds_max_filesize' => (string) max(1024, (int) $_POST['ds_max_filesize']),
			'ds_allowed_ext' => implode(',', $allowed),
			'ds_files_per_page' => (string) max(5, min(100, (int) $_POST['ds_files_per_page'])),
			'ds_dl_rate_limit' => (string) max(0, (int) $_POST['ds_dl_rate_limit']),
			'ds_dedupe_window' => (string) max(60, (int) $_POST['ds_dedupe_window']),
			'ds_homepage_announcement' => trim((string) $_POST['ds_homepage_announcement']),
			'ds_malware_scanner' => trim((string) $_POST['ds_malware_scanner']),
		));

		$new_path = trim((string) $_POST['ds_storage_path']);
		$old_path = !empty($modSettings['ds_storage_path']) ? trim((string) $modSettings['ds_storage_path']) : '';
		if ($new_path !== $old_path)
		{
			if (!ds_ensure_storage_dir($new_path))
				fatal_lang_error('ds_err_no_storage', false);

			updateSettings(array('ds_storage_path' => $new_path));
		}

		ds_log('settings', $new_path);
		redirectexit($scripturl . '?action=admin;area=dsadmin;sa=settings;saved=1');
	}

	$context['ds_settings'] = array(
		'enabled' => !empty($modSettings['ds_enabled']),
		'approval_required' => !empty($modSettings['ds_approval_required']),
		'reviews_enabled' => !empty($modSettings['ds_reviews_enabled']),
		'reviews_approval' => !empty($modSettings['ds_reviews_approval']),
		'comments_enabled' => !empty($modSettings['ds_comments_enabled']),
		'comments_approval' => !empty($modSettings['ds_comments_approval']),
		'keep_old_versions' => !empty($modSettings['ds_keep_old_versions']),
		'max_filesize' => !empty($modSettings['ds_max_filesize']) ? (int) $modSettings['ds_max_filesize'] : 10485760,
		'allowed_ext' => !empty($modSettings['ds_allowed_ext']) ? $modSettings['ds_allowed_ext'] : implode(',', ds_allowed_extensions()),
		'files_per_page' => !empty($modSettings['ds_files_per_page']) ? (int) $modSettings['ds_files_per_page'] : 20,
		'dl_rate_limit' => !empty($modSettings['ds_dl_rate_limit']) ? (int) $modSettings['ds_dl_rate_limit'] : 60,
		'dedupe_window' => !empty($modSettings['ds_dedupe_window']) ? (int) $modSettings['ds_dedupe_window'] : 86400,
		'homepage_announcement' => !empty($modSettings['ds_homepage_announcement']) ? $modSettings['ds_homepage_announcement'] : '',
		'malware_scanner' => !empty($modSettings['ds_malware_scanner']) ? $modSettings['ds_malware_scanner'] : '',
		'storage_path' => !empty($modSettings['ds_storage_path']) ? $modSettings['ds_storage_path'] : '',
	);
	$context['ds_storage_default'] = ds_storage_dir();
	$context['ds_storage_writable'] = ds_ensure_storage_dir();
}

/**
 * Section 14: About.
 */
function dsAdminAbout()
{
	global $context, $txt, $modSettings;

	if (!ds_can_moderate())
		fatal_lang_error('ds_err_not_allowed', false);

	$context['page_title'] = $txt['ds_adm_about'];
	$context['sub_template'] = 'ds_admin_about';
	$context['ds_about_version'] = !empty($modSettings['ds_version']) ? $modSettings['ds_version'] : '1.0.0';
}
