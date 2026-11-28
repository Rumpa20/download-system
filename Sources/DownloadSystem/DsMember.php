<?php

/**
 * Download System
 * Member dashboard: my downloads, uploads, submissions, reviews,
 * download history and saved downloads.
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
 * ?action=downloads;sa=member: personal download dashboard.
 */
function dsMemberMain()
{
	global $context, $txt, $scripturl, $smcFunc, $user_info, $modSettings;

	if (empty($user_info['id']))
		fatal_lang_error('ds_err_login_required', false);

	$context['sub_template'] = 'ds_member';
	$context['page_title'] = $txt['ds_member_menu'];
	ds_linktree(array(array('url' => '', 'name' => $txt['ds_member_menu'])));

	$id_member = (int) $user_info['id'];

	// My uploads / submissions.
	$context['ds_my_uploads'] = array();
	$request = $smcFunc['db_query']('', '
		SELECT f.id_file, f.name, f.status, f.downloads, f.num_reviews, f.rating_sum, f.created_at, f.updated_at, c.name AS cat_name
		FROM {db_prefix}ds_files AS f
			INNER JOIN {db_prefix}ds_categories AS c ON (c.id_cat = f.id_cat)
		WHERE f.id_member = {int:member}
		ORDER BY f.created_at DESC
		LIMIT 100',
		array('member' => $id_member)
	);
	while ($row = $smcFunc['db_fetch_assoc']($request))
	{
		$row['id_file'] = (int) $row['id_file'];
		$row['date_text'] = timeformat((int) $row['created_at']);
		$row['rating'] = $row['num_reviews'] > 0 ? round((int) $row['rating_sum'] / (int) $row['num_reviews'], 1) : 0;
		$context['ds_my_uploads'][] = $row;
	}
	$smcFunc['db_free_result']($request);

	$context['ds_pending_count'] = 0;
	foreach ($context['ds_my_uploads'] as $upload)
		if ($upload['status'] === 'pending')
			$context['ds_pending_count']++;

	// My reviews.
	$context['ds_my_reviews'] = array();
	$request = $smcFunc['db_query']('', '
		SELECT r.id_review, r.rating, r.title, r.body, r.created_at, f.id_file, f.name
		FROM {db_prefix}ds_reviews AS r
			INNER JOIN {db_prefix}ds_files AS f ON (f.id_file = r.id_file)
		WHERE r.id_member = {int:member}
		ORDER BY r.created_at DESC
		LIMIT 50',
		array('member' => $id_member)
	);
	while ($row = $smcFunc['db_fetch_assoc']($request))
	{
		$row['date_text'] = timeformat((int) $row['created_at']);
		$context['ds_my_reviews'][] = $row;
	}
	$smcFunc['db_free_result']($request);

	// Download history.
	$context['ds_history'] = array();
	$request = $smcFunc['db_query']('', '
		SELECT l.id_file, l.id_version, l.downloaded_at, l.status, f.name, v.version
		FROM {db_prefix}ds_download_log AS l
			INNER JOIN {db_prefix}ds_files AS f ON (f.id_file = l.id_file)
			LEFT JOIN {db_prefix}ds_versions AS v ON (v.id_version = l.id_version)
		WHERE l.id_member = {int:member}
		ORDER BY l.downloaded_at DESC
		LIMIT 100',
		array('member' => $id_member)
	);
	while ($row = $smcFunc['db_fetch_assoc']($request))
	{
		$row['date_text'] = timeformat((int) $row['downloaded_at']);
		$context['ds_history'][] = $row;
	}
	$smcFunc['db_free_result']($request);

	// Saved downloads.
	$context['ds_favorites'] = array();
	$request = $smcFunc['db_query']('', '
		SELECT f.id_file, f.name, f.downloads, c.name AS cat_name, fav.created_at
		FROM {db_prefix}ds_favorites AS fav
			INNER JOIN {db_prefix}ds_files AS f ON (f.id_file = fav.id_file)
			INNER JOIN {db_prefix}ds_categories AS c ON (c.id_cat = f.id_cat)
		WHERE fav.id_member = {int:member}
		ORDER BY fav.created_at DESC
		LIMIT 100',
		array('member' => $id_member)
	);
	while ($row = $smcFunc['db_fetch_assoc']($request))
		$context['ds_favorites'][] = $row;
	$smcFunc['db_free_result']($request);

	$context['ds_can_submit'] = allowedTo('download_submit');
}
