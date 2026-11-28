<?php

/**
 * Download System
 * Member interactions: reviews, ratings, helpful voting, comments,
 * reports and favorites.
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
 * ?action=downloads;sa=comment: add, reply to or edit a comment.
 */
function dsCommentPost()
{
	global $smcFunc, $txt, $scripturl, $modSettings, $user_info;

	isAllowedTo('download_comment');
	checkSession('post');
	verifyToken('ds-user');

	$id_file = isset($_POST['dl']) ? (int) $_POST['dl'] : 0;
	$file = ds_get_file_or_fail($id_file);
	$id_file = (int) $file['id_file'];

	$back = $scripturl . '?action=downloads;sa=view;dl=' . $id_file . '#comments';

	// Editing an own comment is allowed for a short window.
	if (!empty($_POST['edit']))
	{
		$id_comment = (int) $_POST['edit'];

		$request = $smcFunc['db_query']('', '
			SELECT id_comment, id_member, created_at
			FROM {db_prefix}ds_comments
			WHERE id_comment = {int:comment} AND id_file = {int:file}',
			array('comment' => $id_comment, 'file' => $id_file)
		);
		$comment = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);

		if (empty($comment) || (int) $comment['id_member'] !== (int) $user_info['id'])
			fatal_lang_error('ds_err_not_allowed', false);

		if ((int) $comment['created_at'] < time() - 3600 && !ds_can_moderate())
			fatal_lang_error('ds_err_edit_window', false);

		$body = trim((string) $_POST['body']);
		if ($body === '')
			fatal_lang_error('ds_err_required', false);

		$smcFunc['db_query']('', '
			UPDATE {db_prefix}ds_comments
			SET body = {string:body}
			WHERE id_comment = {int:comment}',
			array('body' => mb_substr($body, 0, 65535), 'comment' => $id_comment)
		);

		ds_log('comment_edit', '', $id_file);
		redirectexit($back);
	}

	$body = trim((string) $_POST['body']);
	if ($body === '')
		fatal_lang_error('ds_err_required', false);

	$id_parent = isset($_POST['parent']) ? (int) $_POST['parent'] : 0;
	if ($id_parent > 0)
	{
		$request = $smcFunc['db_query']('', '
			SELECT id_comment
			FROM {db_prefix}ds_comments
			WHERE id_comment = {int:parent} AND id_file = {int:file} AND id_parent = 0',
			array('parent' => $id_parent, 'file' => $id_file)
		);
		$found = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);

		if (empty($found))
			$id_parent = 0;
	}

	$approved = !empty($modSettings['ds_comments_approval']) && !ds_can_moderate() ? 0 : 1;

	$smcFunc['db_insert']('insert',
		'{db_prefix}ds_comments',
		array(
			'id_file' => 'int',
			'id_member' => 'int',
			'member_name' => 'string',
			'id_parent' => 'int',
			'body' => 'string',
			'approved' => 'int',
			'created_at' => 'int',
		),
		array(
			$id_file,
			(int) $user_info['id'],
			(string) $user_info['name'],
			$id_parent,
			mb_substr($body, 0, 65535),
			$approved,
			time(),
		),
		array('id_comment')
	);

	ds_recount_file_aggregates($id_file);
	ds_log('comment_add', '', $id_file);

	redirectexit($back);
}

/**
 * ?action=downloads;sa=review: create or update the own review.
 */
function dsReviewPost()
{
	global $smcFunc, $txt, $scripturl, $modSettings, $user_info;

	isAllowedTo('download_rate');
	checkSession('post');
	verifyToken('ds-user');

	if (empty($modSettings['ds_reviews_enabled']))
		fatal_lang_error('ds_err_not_allowed', false);

	$id_file = isset($_POST['dl']) ? (int) $_POST['dl'] : 0;
	$file = ds_get_file_or_fail($id_file);
	$id_file = (int) $file['id_file'];

	$rating = isset($_POST['rating']) ? (int) $_POST['rating'] : 0;
	$title = isset($_POST['title']) ? trim((string) $_POST['title']) : '';
	$body = isset($_POST['body']) ? trim((string) $_POST['body']) : '';

	if ($rating < 1 || $rating > 5)
		fatal_lang_error('ds_err_rating_range', false);

	$back = $scripturl . '?action=downloads;sa=view;dl=' . $id_file . '#reviews';

	// Duplicate prevention: one review per member per download.
	$request = $smcFunc['db_query']('', '
		SELECT id_review
		FROM {db_prefix}ds_reviews
		WHERE id_file = {int:file} AND id_member = {int:member}',
		array('file' => $id_file, 'member' => (int) $user_info['id'])
	);
	$existing = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	$approved = !empty($modSettings['ds_reviews_approval']) && !ds_can_moderate() ? 0 : 1;
	$now = time();

	if (!empty($existing))
	{
		$smcFunc['db_query']('', '
			UPDATE {db_prefix}ds_reviews
			SET rating = {int:rating}, title = {string:title}, body = {string:body},
				approved = {int:approved}, updated_at = {int:now}
			WHERE id_review = {int:review}',
			array(
				'rating' => $rating,
				'title' => mb_substr($title, 0, 190),
				'body' => mb_substr($body, 0, 65535),
				'approved' => $approved,
				'now' => $now,
				'review' => (int) $existing['id_review'],
			)
		);
	}
	else
	{
		$smcFunc['db_insert']('insert',
			'{db_prefix}ds_reviews',
			array(
				'id_file' => 'int',
				'id_member' => 'int',
				'member_name' => 'string',
				'rating' => 'int',
				'title' => 'string',
				'body' => 'string',
				'helpful' => 'int',
				'not_helpful' => 'int',
				'approved' => 'int',
				'created_at' => 'int',
				'updated_at' => 'int',
			),
			array(
				$id_file,
				(int) $user_info['id'],
				(string) $user_info['name'],
				$rating,
				mb_substr($title, 0, 190),
				mb_substr($body, 0, 65535),
				0,
				0,
				$approved,
				$now,
				$now,
			),
			array('id_review')
		);
	}

	ds_recount_file_aggregates($id_file);
	ds_log('review_add', $file['name'], $id_file);

	redirectexit($back);
}

/**
 * ?action=downloads;sa=vote: helpful / not helpful vote on a review.
 */
function dsReviewVote()
{
	global $smcFunc, $scripturl, $user_info;

	isAllowedTo('download_rate');
	checkSession('post');
	verifyToken('ds-user');

	$id_review = isset($_POST['review']) ? (int) $_POST['review'] : 0;
	$vote = !empty($_POST['not_helpful']) ? -1 : 1;

	$request = $smcFunc['db_query']('', '
		SELECT r.id_review, r.id_file
		FROM {db_prefix}ds_reviews AS r
			INNER JOIN {db_prefix}ds_files AS f ON (f.id_file = r.id_file)
		WHERE r.id_review = {int:review} AND f.status = {string:approved}',
		array('review' => $id_review, 'approved' => 'approved')
	);
	$review = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (empty($review))
		fatal_lang_error('ds_err_not_found', false);

	// One vote per member per review.
	$request = $smcFunc['db_query']('', '
		SELECT id_review
		FROM {db_prefix}ds_review_votes
		WHERE id_review = {int:review} AND id_member = {int:member}',
		array('review' => $id_review, 'member' => (int) $user_info['id'])
	);
	$existing = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (!empty($existing))
		fatal_lang_error('ds_err_already_voted', false);

	$smcFunc['db_insert']('insert',
		'{db_prefix}ds_review_votes',
		array('id_review' => 'int', 'id_member' => 'int', 'vote' => 'int'),
		array($id_review, (int) $user_info['id'], $vote),
		array('id_review', 'id_member')
	);

	$smcFunc['db_query']('', '
		UPDATE {db_prefix}ds_reviews
		SET helpful = helpful + {int:helpful}, not_helpful = not_helpful + {int:not_helpful}
		WHERE id_review = {int:review}',
		array(
			'helpful' => $vote === 1 ? 1 : 0,
			'not_helpful' => $vote === -1 ? 1 : 0,
			'review' => $id_review,
		)
	);

	redirectexit($scripturl . '?action=downloads;sa=view;dl=' . (int) $review['id_file'] . '#reviews');
}

/**
 * ?action=downloads;sa=report: report a download, comment or review.
 */
function dsReportPost()
{
	global $smcFunc, $scripturl, $modSettings, $user_info;

	isAllowedTo('download_report');
	checkSession('post');
	verifyToken('ds-user');

	$types = array('broken', 'incorrect', 'malware', 'copyright', 'outdated', 'inappropriate');
	$type = isset($_POST['type']) && in_array($_POST['type'], $types) ? (string) $_POST['type'] : 'broken';

	$id_file = isset($_POST['dl']) ? (int) $_POST['dl'] : 0;
	$id_comment = isset($_POST['comment']) ? (int) $_POST['comment'] : 0;
	$id_review = isset($_POST['review']) ? (int) $_POST['review'] : 0;

	if ($id_comment > 0)
	{
		$request = $smcFunc['db_query']('', '
			SELECT id_comment, id_file
			FROM {db_prefix}ds_comments
			WHERE id_comment = {int:comment}',
			array('comment' => $id_comment)
		);
		$target = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);
		if (empty($target))
			fatal_lang_error('ds_err_not_found', false);
		$id_file = (int) $target['id_file'];
	}
	elseif ($id_review > 0)
	{
		$request = $smcFunc['db_query']('', '
			SELECT id_review, id_file
			FROM {db_prefix}ds_reviews
			WHERE id_review = {int:review}',
			array('review' => $id_review)
		);
		$target = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);
		if (empty($target))
			fatal_lang_error('ds_err_not_found', false);
		$id_file = (int) $target['id_file'];
	}
	else
	{
		$file = ds_get_file_or_fail($id_file);
		$id_file = (int) $file['id_file'];
	}

	$body = isset($_POST['body']) ? trim((string) $_POST['body']) : '';

	$smcFunc['db_insert']('insert',
		'{db_prefix}ds_reports',
		array(
			'id_file' => 'int',
			'id_comment' => 'int',
			'id_review' => 'int',
			'id_member' => 'int',
			'member_name' => 'string',
			'report_type' => 'string',
			'body' => 'string',
			'status' => 'string',
			'handled_by' => 'int',
			'created_at' => 'int',
			'resolved_at' => 'int',
		),
		array(
			$id_file,
			$id_comment,
			$id_review,
			(int) $user_info['id'],
			(string) $user_info['name'],
			$type,
			mb_substr($body, 0, 65535),
			'open',
			0,
			time(),
			0,
		),
		array('id_report')
	);

	ds_log('report_add', $type, $id_file);

	redirectexit($scripturl . '?action=downloads;sa=view;dl=' . $id_file . ';reported=1');
}

/**
 * ?action=downloads;sa=favorite: toggle a saved download.
 */
function dsFavorite()
{
	global $smcFunc, $scripturl, $user_info;

	if (empty($user_info['id']))
		fatal_lang_error('ds_err_not_allowed', false);

	checkSession('get');

	$id_file = isset($_GET['dl']) ? (int) $_GET['dl'] : 0;
	$file = ds_get_file_or_fail($id_file);
	$id_file = (int) $file['id_file'];

	$request = $smcFunc['db_query']('', '
		SELECT COUNT(*)
		FROM {db_prefix}ds_favorites
		WHERE id_file = {int:file} AND id_member = {int:member}',
		array('file' => $id_file, 'member' => (int) $user_info['id'])
	);
	list ($exists) = $smcFunc['db_fetch_row']($request);
	$smcFunc['db_free_result']($request);

	if (!empty($exists))
	{
		$smcFunc['db_query']('', '
			DELETE FROM {db_prefix}ds_favorites
			WHERE id_file = {int:file} AND id_member = {int:member}',
			array('file' => $id_file, 'member' => (int) $user_info['id'])
		);
	}
	else
	{
		$smcFunc['db_insert']('ignore',
			'{db_prefix}ds_favorites',
			array('id_file' => 'int', 'id_member' => 'int', 'created_at' => 'int'),
			array($id_file, (int) $user_info['id'], time()),
			array('id_file', 'id_member')
		);
	}

	redirectexit($scripturl . '?action=downloads;sa=view;dl=' . $id_file);
}

/**
 * Moderate a review: approve or delete.
 *
 * @param int $id_review
 * @param string $action approve|delete
 */
function ds_moderate_review($id_review, $action)
{
	global $smcFunc, $txt;

	$id_review = (int) $id_review;

	$request = $smcFunc['db_query']('', '
		SELECT id_review, id_file, title
		FROM {db_prefix}ds_reviews
		WHERE id_review = {int:review}',
		array('review' => $id_review)
	);
	$review = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (empty($review))
		fatal_lang_error('ds_err_not_found', false);

	if ($action === 'delete')
	{
		$smcFunc['db_query']('', '
			DELETE FROM {db_prefix}ds_reviews
			WHERE id_review = {int:review}',
			array('review' => $id_review)
		);
		$smcFunc['db_query']('', '
			DELETE FROM {db_prefix}ds_review_votes
			WHERE id_review = {int:review}',
			array('review' => $id_review)
		);
		ds_log('review_delete', $review['title'], (int) $review['id_file']);
	}
	else
	{
		$smcFunc['db_query']('', '
			UPDATE {db_prefix}ds_reviews
			SET approved = 1
			WHERE id_review = {int:review}',
			array('review' => $id_review)
		);
		ds_log('review_approve', $review['title'], (int) $review['id_file']);
	}

	ds_recount_file_aggregates((int) $review['id_file']);
}

/**
 * Moderate a comment: approve or delete.
 *
 * @param int $id_comment
 * @param string $action approve|delete
 */
function ds_moderate_comment($id_comment, $action)
{
	global $smcFunc, $txt;

	$id_comment = (int) $id_comment;

	$request = $smcFunc['db_query']('', '
		SELECT id_comment, id_file
		FROM {db_prefix}ds_comments
		WHERE id_comment = {int:comment}',
		array('comment' => $id_comment)
	);
	$comment = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (empty($comment))
		fatal_lang_error('ds_err_not_found', false);

	if ($action === 'delete')
	{
		$smcFunc['db_query']('', '
			DELETE FROM {db_prefix}ds_comments
			WHERE id_comment = {int:comment} OR id_parent = {int:comment}',
			array('comment' => $id_comment)
		);
		ds_log('comment_delete', '', (int) $comment['id_file']);
	}
	else
	{
		$smcFunc['db_query']('', '
			UPDATE {db_prefix}ds_comments
			SET approved = 1
			WHERE id_comment = {int:comment}',
			array('comment' => $id_comment)
		);
		ds_log('comment_approve', '', (int) $comment['id_file']);
	}

	ds_recount_file_aggregates((int) $comment['id_file']);
}
