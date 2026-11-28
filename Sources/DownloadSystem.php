<?php

/**
 * Download System
 * Main front-end controller: dispatcher, homepage, category browsing,
 * search and the download details page.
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
 * Action dispatcher for ?action=downloads.
 */
function DownloadSystemMain()
{
	global $context, $modSettings, $sourcedir;

	if (empty($modSettings['ds_enabled']))
		fatal_lang_error('ds_disabled', false);

	loadLanguage('DownloadSystem');
	loadTemplate('DownloadSystem');
	loadCSSFile('download-system.css');
	loadJavaScriptFile('download-system.js', array('defer' => true));

	require_once($sourcedir . '/DownloadSystem/DsSubs.php');

	$subActions = array(
		'index' => 'dsHome',
		'cat' => 'dsCategory',
		'view' => 'dsView',
		'search' => 'dsSearch',
		'member' => 'dsMemberMain',
		'submit' => 'dsSubmit',
		'edit' => 'dsEdit',
		'comment' => 'dsCommentPost',
		'review' => 'dsReviewPost',
		'vote' => 'dsReviewVote',
		'report' => 'dsReportPost',
		'favorite' => 'dsFavorite',
		'download' => 'dsDeliver',
		'media' => 'dsMedia',
	);

	$_REQUEST['sa'] = isset($_REQUEST['sa'], $subActions[$_REQUEST['sa']]) ? $_REQUEST['sa'] : 'index';

	// Handlers that live in other files.
	$external = array(
		'member' => 'DsMember.php',
		'submit' => 'DsFiles.php',
		'edit' => 'DsFiles.php',
		'view' => 'DsDownload.php',
		'download' => 'DsDownload.php',
		'media' => 'DsDownload.php',
	);
	if (isset($external[$_REQUEST['sa']]))
		require_once($sourcedir . '/DownloadSystem/' . $external[$_REQUEST['sa']]);
	if (in_array($_REQUEST['sa'], array('comment', 'review', 'vote', 'report', 'favorite')))
		require_once($sourcedir . '/DownloadSystem/DsInteract.php');

	call_user_func($subActions[$_REQUEST['sa']]);
}

/**
 * Homepage of the download center.
 */
function dsHome()
{
	global $context, $txt, $scripturl, $modSettings;

	isAllowedTo('download_view');

	$context['sub_template'] = 'ds_home';
	$context['page_title'] = $txt['ds_menu'];
	ds_linktree();

	$cats = ds_get_categories();
	$context['ds_categories'] = array();
	foreach ($cats as $id => $cat)
		if ((int) $cat['id_parent'] === 0)
			$context['ds_categories'][] = $cat + array('id_cat' => $id, 'href' => $scripturl . '?action=downloads;sa=cat;cat=' . $id);

	$context['ds_featured'] = ds_query_files(array('featured' => true, 'not_disabled' => true), 'featured');
	$context['ds_latest'] = ds_query_files(array('limit' => 10, 'not_disabled' => true), 'newest');
	$context['ds_popular'] = ds_query_files(array('limit' => 10, 'not_disabled' => true), 'downloads');
	$context['ds_updated'] = ds_query_files(array('limit' => 10, 'not_disabled' => true), 'updated');

	$context['ds_stats'] = ds_global_stats();
	$context['ds_announcement'] = !empty($modSettings['ds_homepage_announcement']) ? $modSettings['ds_homepage_announcement'] : '';
}

/**
 * Query the downloads table with standard filters.
 *
 * Filters: category, member, author_ids, featured, version, status,
 * name/description search. Sorting: newest, downloads, updated, name, rating.
 *
 * @param array $filters
 * @param string $sort
 * @param int $start
 * @param int $limit
 * @param bool $count_only
 * @return array|int
 */
function ds_query_files($filters = array(), $sort = 'newest', $start = 0, $limit = 20, $count_only = false)
{
	global $smcFunc, $user_info;

	$where = array('1=1');
	$params = array();

	if (empty($user_info['is_admin']))
	{
		// Regular users only ever see approved files in visible categories.
		$where[] = 'f.status = {string:approved}';
		$params['approved'] = 'approved';
	}
	elseif (!empty($filters['status']))
	{
		$where[] = 'f.status = {string:status}';
		$params['status'] = (string) $filters['status'];
	}

	if (!empty($filters['category']))
	{
		$where[] = '(f.id_cat = {int:cat} OR c.id_parent = {int:cat})';
		$params['cat'] = (int) $filters['category'];
	}

	if (!empty($filters['member']))
	{
		$where[] = 'f.id_member = {int:member}';
		$params['member'] = (int) $filters['member'];
	}

	if (!empty($filters['author_ids']))
	{
		$filters['author_ids'] = array_map('intval', $filters['author_ids']);
		$where[] = 'f.id_member IN ({array_int:author_ids})';
		$params['author_ids'] = $filters['author_ids'];
	}

	if (!empty($filters['featured']))
		$where[] = 'f.featured = 1';

	if (!empty($filters['not_disabled']))
		$where[] = 'f.disabled = 0';

	if (!empty($filters['exclude']))
	{
		$where[] = 'f.id_file != {int:exclude}';
		$params['exclude'] = (int) $filters['exclude'];
	}

	if (!empty($filters['name']))
	{
		$where[] = 'f.name LIKE {string:name}';
		$params['name'] = '%' . $smcFunc['db_escape_wildcard_string']($filters['name']) . '%';
	}

	if (!empty($filters['description']))
	{
		$where[] = '(f.description LIKE {string:desc} OR f.name LIKE {string:name2})';
		$params['desc'] = '%' . $smcFunc['db_escape_wildcard_string']($filters['description']) . '%';
		$params['name2'] = '%' . $smcFunc['db_escape_wildcard_string']($filters['description']) . '%';
	}

	if (!empty($filters['version']))
	{
		$where[] = 'EXISTS (SELECT 1 FROM {db_prefix}ds_versions AS v WHERE v.id_file = f.id_file AND v.version LIKE {string:ver})';
		$params['ver'] = '%' . $smcFunc['db_escape_wildcard_string']($filters['version']) . '%';
	}

	$sorts = array(
		'newest' => 'f.created_at DESC, f.id_file DESC',
		'downloads' => 'f.downloads DESC, f.id_file DESC',
		'updated' => 'f.updated_at DESC, f.id_file DESC',
		'name' => 'f.name ASC, f.id_file ASC',
		'rating' => '(CASE WHEN f.num_reviews > 0 THEN f.rating_sum * 1.0 / f.num_reviews ELSE 0 END) DESC, f.id_file DESC',
	);
	$order = isset($sorts[$sort]) ? $sorts[$sort] : $sorts['newest'];
	$limit = !empty($filters['limit']) ? (int) $filters['limit'] : (int) $limit;

	if ($count_only)
	{
		$request = $smcFunc['db_query']('', '
			SELECT COUNT(*)
			FROM {db_prefix}ds_files AS f
				INNER JOIN {db_prefix}ds_categories AS c ON (c.id_cat = f.id_cat)
			WHERE ' . implode(' AND ', $where),
			$params
		);
		list ($total) = $smcFunc['db_fetch_row']($request);
		$smcFunc['db_free_result']($request);

		return (int) $total;
	}

	$request = $smcFunc['db_query']('', '
		SELECT f.*, c.name AS cat_name, COALESCE(m.real_name, f.author_name) AS author
		FROM {db_prefix}ds_files AS f
			INNER JOIN {db_prefix}ds_categories AS c ON (c.id_cat = f.id_cat)
			LEFT JOIN {db_prefix}members AS m ON (m.id_member = f.id_member)
		WHERE ' . implode(' AND ', $where) . '
		ORDER BY ' . $order . '
		LIMIT {int:start}, {int:limit}',
		$params + array('start' => (int) $start, 'limit' => (int) $limit)
	);

	$files = array();
	while ($row = $smcFunc['db_fetch_assoc']($request))
	{
		$row['id_file'] = (int) $row['id_file'];
		$row['size_text'] = ds_format_size($row['filesize']);
		$row['date_text'] = timeformat((int) $row['created_at']);
		$row['updated_text'] = timeformat((int) $row['updated_at']);
		$row['rating'] = $row['num_reviews'] > 0 ? round((int) $row['rating_sum'] / (int) $row['num_reviews'], 1) : 0;
		$row['href'] = '?action=downloads;sa=view;dl=' . $row['id_file'];
		$files[] = $row;
	}
	$smcFunc['db_free_result']($request);

	return $files;
}

/**
 * Category view: sub categories and files.
 */
function dsCategory()
{
	global $context, $txt, $scripturl, $smcFunc, $modSettings;

	isAllowedTo('download_view');

	$id_cat = isset($_GET['cat']) ? (int) $_GET['cat'] : 0;

	$request = $smcFunc['db_query']('', '
		SELECT id_cat, id_parent, cat_order, name, description, icon, groups_view, groups_upload, file_count
		FROM {db_prefix}ds_categories
		WHERE id_cat = {int:cat}',
		array('cat' => $id_cat)
	);
	$cat = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if ($cat === false || $cat === null || !ds_category_visible($cat))
		fatal_lang_error('ds_err_not_found', false);

	$context['ds_cat'] = $cat;
	$context['page_title'] = $cat['name'];
	$context['sub_template'] = 'ds_category';

	$parents = array();
	if (!empty($cat['id_parent']))
	{
		$request = $smcFunc['db_query']('', '
			SELECT id_cat, name
			FROM {db_prefix}ds_categories
			WHERE id_cat = {int:parent}',
			array('parent' => (int) $cat['id_parent'])
		);
		$parent = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);
		if (!empty($parent))
			$parents[] = array('url' => $scripturl . '?action=downloads;sa=cat;cat=' . $parent['id_cat'], 'name' => $parent['name']);
	}
	$parents[] = array('url' => '', 'name' => $cat['name']);
	ds_linktree($parents);

	// Sub categories.
	$context['ds_subcats'] = array();
	$all_cats = ds_get_categories();
	foreach (ds_category_tree($all_cats, $id_cat) as $id => $sub)
		$context['ds_subcats'][] = $sub + array('id_cat' => $id, 'href' => $scripturl . '?action=downloads;sa=cat;cat=' . $id);

	// Paginated file list.
	$per_page = (int) (!empty($modSettings['ds_files_per_page']) ? $modSettings['ds_files_per_page'] : 20);
	$total = ds_query_files(array('category' => $id_cat, 'not_disabled' => true), 'newest', 0, 0, true);
	$start = ds_safe_start(max(0, $total - 1));
	$context['ds_sort'] = ds_current_sort();
	$context['ds_files'] = ds_query_files(array('category' => $id_cat, 'not_disabled' => true), $context['ds_sort'], $start, $per_page);
	$context['ds_pagination'] = constructPageIndex($scripturl . '?action=downloads;sa=cat;cat=' . $id_cat . ';sort=' . $context['ds_sort'], $start, $total, $per_page);
	$context['ds_can_upload'] = allowedTo('download_submit') && ds_category_uploadable($cat);
}

/**
 * The current requested sort column.
 *
 * @return string
 */
function ds_current_sort()
{
	$valid = array('newest', 'downloads', 'updated', 'name', 'rating');
	$sort = isset($_GET['sort']) && in_array($_GET['sort'], $valid) ? $_GET['sort'] : 'newest';

	return $sort;
}

/**
 * Search form and results.
 */
function dsSearch()
{
	global $context, $txt, $scripturl, $smcFunc, $modSettings;

	isAllowedTo('download_view');

	$context['sub_template'] = 'ds_search';
	$context['page_title'] = $txt['ds_search'];
	ds_linktree();

	$context['ds_categories'] = array();
	foreach (ds_get_categories() as $id => $cat)
		$context['ds_categories'][] = $cat + array('id_cat' => $id);

	$context['ds_results'] = array();
	$context['ds_pagination'] = '';
	$context['ds_sort'] = ds_current_sort();
	$context['ds_search'] = array(
		'name' => isset($_REQUEST['name']) ? trim((string) $_REQUEST['name']) : '',
		'description' => isset($_REQUEST['desc']) ? trim((string) $_REQUEST['desc']) : '',
		'author' => isset($_REQUEST['author']) ? trim((string) $_REQUEST['author']) : '',
		'version' => isset($_REQUEST['version']) ? trim((string) $_REQUEST['version']) : '',
		'category' => isset($_REQUEST['cat']) ? (int) $_REQUEST['cat'] : 0,
	);

	$has_query = $context['ds_search']['name'] !== '' || $context['ds_search']['description'] !== ''
		|| $context['ds_search']['author'] !== '' || $context['ds_search']['version'] !== ''
		|| !empty($context['ds_search']['category']);

	if (!$has_query)
		return;

	$filters = array('not_disabled' => true);

	if ($context['ds_search']['name'] !== '')
		$filters['name'] = $context['ds_search']['name'];
	if ($context['ds_search']['description'] !== '')
		$filters['description'] = $context['ds_search']['description'];
	if ($context['ds_search']['version'] !== '')
		$filters['version'] = $context['ds_search']['version'];
	if (!empty($context['ds_search']['category']))
		$filters['category'] = $context['ds_search']['category'];

	if ($context['ds_search']['author'] !== '')
	{
		// Resolve the author by member name or real name.
		$request = $smcFunc['db_query']('', '
			SELECT id_member
			FROM {db_prefix}members
			WHERE member_name LIKE {string:author} OR real_name LIKE {string:author}',
			array('author' => '%' . $smcFunc['db_escape_wildcard_string']($context['ds_search']['author']) . '%')
		);
		$ids = array();
		while ($row = $smcFunc['db_fetch_assoc']($request))
			$ids[] = (int) $row['id_member'];
		$smcFunc['db_free_result']($request);

		if (empty($ids))
		{
			$context['ds_search']['author_no_match'] = true;
			return;
		}

		$filters['author_ids'] = $ids;
	}

	$per_page = (int) (!empty($modSettings['ds_files_per_page']) ? $modSettings['ds_files_per_page'] : 20);
	$total = ds_query_files($filters, $context['ds_sort'], 0, 0, true);
	$start = ds_safe_start(max(0, $total - 1));
	$context['ds_results'] = ds_query_files($filters, $context['ds_sort'], $start, $per_page);
	$context['ds_pagination'] = constructPageIndex($scripturl . '?action=downloads;sa=search;name=' . urlencode($context['ds_search']['name']) . ';desc=' . urlencode($context['ds_search']['description']) . ';author=' . urlencode($context['ds_search']['author']) . ';version=' . urlencode($context['ds_search']['version']) . ';cat=' . $context['ds_search']['category'] . ';sort=' . $context['ds_sort'], $start, $total, $per_page);
}

/**
 * Download details page.
 */
function dsView()
{
	global $context, $txt, $scripturl, $smcFunc, $modSettings, $user_info;

	isAllowedTo('download_view');

	$id_file = isset($_GET['dl']) ? (int) $_GET['dl'] : 0;
	$file = ds_get_file_or_fail($id_file);
	$file['id_file'] = (int) $file['id_file'];
	$file['size_text'] = ds_format_size((int) $file['filesize']);
	$file['date_text'] = timeformat((int) $file['created_at']);

	$context['ds_file'] = $file;
	$context['page_title'] = $file['name'];
	$context['sub_template'] = 'ds_details';

	$parents = array();
	if (!empty($file['id_parent']))
	{
		$request = $smcFunc['db_query']('', '
			SELECT id_cat, name
			FROM {db_prefix}ds_categories
			WHERE id_cat = {int:parent}',
			array('parent' => (int) $file['id_parent'])
		);
		$parent = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);
		if (!empty($parent))
			$parents[] = array('url' => $scripturl . '?action=downloads;sa=cat;cat=' . $parent['id_cat'], 'name' => $parent['name']);
	}
	$parents[] = array('url' => $scripturl . '?action=downloads;sa=cat;cat=' . $file['id_cat'], 'name' => $file['cat_name']);
	$parents[] = array('url' => '', 'name' => $file['name']);
	ds_linktree($parents);

	// Versions, newest first.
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
		$row['size_text'] = ds_format_size($row['filesize']);
		$row['date_text'] = timeformat((int) $row['released_at']);
		$row['can_download'] = (int) $row['is_latest'] === 1 || !empty($modSettings['ds_keep_old_versions']) || ds_can_moderate();
		$context['ds_versions'][] = $row;
	}
	$smcFunc['db_free_result']($request);

	// Selected version (or the latest).
	$context['ds_selected_version'] = array();
	if (isset($_GET['v']))
	{
		foreach ($context['ds_versions'] as $v)
			if ($v['id_version'] === (int) $_GET['v'])
				$context['ds_selected_version'] = $v;
	}
	if (empty($context['ds_selected_version']))
		foreach ($context['ds_versions'] as $v)
			if (!empty($v['is_latest']))
				$context['ds_selected_version'] = $v;

	// Screenshots.
	$context['ds_screenshots'] = array();
	$request = $smcFunc['db_query']('', '
		SELECT id_shot, mime_type
		FROM {db_prefix}ds_screenshots
		WHERE id_file = {int:file}
		ORDER BY id_shot',
		array('file' => $file['id_file'])
	);
	while ($row = $smcFunc['db_fetch_assoc']($request))
	{
		$row['id_shot'] = (int) $row['id_shot'];
		$row['href'] = $scripturl . '?action=downloads;sa=media;dl=' . $file['id_file'] . ';shot=' . $row['id_shot'];
		$context['ds_screenshots'][] = $row;
	}
	$smcFunc['db_free_result']($request);

	// Reviews.
	$context['ds_reviews'] = array();
	$request = $smcFunc['db_query']('', '
		SELECT r.*, m.real_name
		FROM {db_prefix}ds_reviews AS r
			LEFT JOIN {db_prefix}members AS m ON (m.id_member = r.id_member)
		WHERE r.id_file = {int:file} AND r.approved = 1
		ORDER BY r.created_at DESC
		LIMIT 50',
		array('file' => $file['id_file'])
	);
	while ($row = $smcFunc['db_fetch_assoc']($request))
	{
		$row['id_review'] = (int) $row['id_review'];
		$row['date_text'] = timeformat((int) $row['created_at']);
		$row['my_vote'] = 0;
		$context['ds_reviews'][] = $row;
	}
	$smcFunc['db_free_result']($request);

	if (!empty($user_info['id']) && !empty($context['ds_reviews']))
	{
		$request = $smcFunc['db_query']('', '
			SELECT id_review, vote
			FROM {db_prefix}ds_review_votes
			WHERE id_member = {int:member} AND id_review IN ({array_int:reviews})',
			array('member' => (int) $user_info['id'], 'reviews' => array_map('intval', array_column($context['ds_reviews'], 'id_review')))
		);
		while ($row = $smcFunc['db_fetch_assoc']($request))
			foreach ($context['ds_reviews'] as &$review)
				if ($review['id_review'] === (int) $row['id_review'])
					$review['my_vote'] = (int) $row['vote'];
		$smcFunc['db_free_result']($request);
		unset($review);
	}

	// Comments, one reply level.
	$context['ds_comments'] = ds_load_comments($file['id_file']);

	// Related downloads: same category, most downloaded first.
	$context['ds_related'] = ds_query_files(array('category' => $file['id_cat'], 'not_disabled' => true, 'exclude' => $file['id_file'], 'limit' => 5), 'downloads');

	// Interaction state for the template.
	$context['ds_can_review'] = !empty($user_info['id']) && allowedTo('download_rate') && !empty($modSettings['ds_reviews_enabled']);
	$context['ds_can_comment'] = !empty($user_info['id']) && allowedTo('download_comment') && !empty($modSettings['ds_comments_enabled']);
	$context['ds_can_report'] = allowedTo('download_report');
	$context['ds_can_moderate'] = ds_can_moderate();
	$context['ds_is_owner'] = !empty($user_info['id']) && (int) $file['id_member'] === (int) $user_info['id'];

	$context['ds_my_review'] = 0;
	$context['ds_my_rating'] = 0;
	if (!empty($user_info['id']))
	{
		$request = $smcFunc['db_query']('', '
			SELECT id_review, rating
			FROM {db_prefix}ds_reviews
			WHERE id_file = {int:file} AND id_member = {int:member}',
			array('file' => $file['id_file'], 'member' => (int) $user_info['id'])
		);
		$mine = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);
		if (!empty($mine))
		{
			$context['ds_my_review'] = (int) $mine['id_review'];
			$context['ds_my_rating'] = (int) $mine['rating'];
		}
	}

	$context['ds_favorite'] = false;
	if (!empty($user_info['id']))
	{
		$request = $smcFunc['db_query']('', '
			SELECT COUNT(*)
			FROM {db_prefix}ds_favorites
			WHERE id_file = {int:file} AND id_member = {int:member}',
			array('file' => $file['id_file'], 'member' => (int) $user_info['id'])
		);
		list ($fav) = $smcFunc['db_fetch_row']($request);
		$smcFunc['db_free_result']($request);
		$context['ds_favorite'] = !empty($fav);
	}

	// One time download token for the primary download button.
	$context['ds_token'] = ds_create_download_token($file['id_file'], !empty($context['ds_selected_version']['id_version']) ? (int) $context['ds_selected_version']['id_version'] : 0);

	createToken('ds-user');
}

/**
 * Load approved comments for a file, replies nested one level.
 *
 * @param int $id_file
 * @return array
 */
function ds_load_comments($id_file)
{
	global $smcFunc, $user_info;

	$comments = array('parents' => array(), 'replies' => array());
	$request = $smcFunc['db_query']('', '
		SELECT cm.*, m.real_name
		FROM {db_prefix}ds_comments AS cm
			LEFT JOIN {db_prefix}members AS m ON (m.id_member = cm.id_member)
		WHERE cm.id_file = {int:file} AND cm.approved = 1
		ORDER BY cm.created_at',
		array('file' => (int) $id_file)
	);
	while ($row = $smcFunc['db_fetch_assoc']($request))
	{
		$row['id_comment'] = (int) $row['id_comment'];
		$row['id_parent'] = (int) $row['id_parent'];
		$row['date_text'] = timeformat((int) $row['created_at']);
		$row['can_edit'] = !empty($user_info['id']) && (int) $row['id_member'] === (int) $user_info['id'] && (int) $row['created_at'] > time() - 3600;
		if ($row['id_parent'] === 0)
			$comments['parents'][] = $row;
		else
			$comments['replies'][$row['id_parent']][] = $row;
	}
	$smcFunc['db_free_result']($request);

	return $comments;
}

/**
 * Global statistics for the homepage.
 *
 * @return array
 */
function ds_global_stats()
{
	global $smcFunc;

	$stats = array(
		'files' => 0,
		'categories' => 0,
		'versions' => 0,
		'downloads' => 0,
		'reviews' => 0,
	);

	$request = $smcFunc['db_query']('', '
		SELECT
			(SELECT COUNT(*) FROM {db_prefix}ds_files WHERE status = {string:approved}) AS files,
			(SELECT COUNT(*) FROM {db_prefix}ds_categories) AS categories,
			(SELECT COUNT(*) FROM {db_prefix}ds_versions) AS versions,
			(SELECT COALESCE(SUM(downloads), 0) FROM {db_prefix}ds_files) AS downloads,
			(SELECT COUNT(*) FROM {db_prefix}ds_reviews WHERE approved = 1) AS reviews',
		array('approved' => 'approved')
	);
	$row = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (!empty($row))
		$stats = array(
			'files' => (int) $row['files'],
			'categories' => (int) $row['categories'],
			'versions' => (int) $row['versions'],
			'downloads' => (int) $row['downloads'],
			'reviews' => (int) $row['reviews'],
		);

	return $stats;
}
