<?php

/**
 * Download System - front-end templates.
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
 * Renders one download card (used by most listings).
 *
 * @param array $file
 */
function template_ds_card($file)
{
	global $txt, $scripturl;

	$href = $scripturl . '?action=downloads;sa=view;dl=' . (int) $file['id_file'];
	$thumb = !empty($file['thumbnail']) ? $scripturl . '?action=downloads;sa=media;dl=' . (int) $file['id_file'] . ';thumb=1' : '';

	echo '
		<div class="ds_card">
			<a class="ds_card_thumb" href="', $href, '">';
	if ($thumb !== '')
		echo '
				<img src="', $thumb, '" alt="', ds_h($file['name']), '" loading="lazy" />';
	echo '
				<span class="ds_card_ext">', ds_h($file['fileext']), '</span>
			</a>
			<div class="ds_card_body">
				<h3 class="ds_card_title"><a href="', $href, '">', ds_h($file['name']), '</a></h3>
				<p class="ds_card_meta">
					<span class="ds_badge">', ds_h($file['cat_name']), '</span>
					<span class="ds_stat">&#11015; ', (int) $file['downloads'], '</span>
					<span class="ds_stat">&#9733; ', $file['rating'], '</span>
				</p>
				<p class="ds_card_desc">', ds_h(mb_substr(trim($file['description']), 0, 140)), '</p>
				<p class="ds_card_foot">', ds_h($file['size_text']), ' &middot; ', $file['date_text'], '</p>
			</div>
		</div>';
}

/**
 * Homepage.
 */
function template_ds_home()
{
	global $context, $txt, $scripturl, $settings;

	echo '
	<div id="download_system" class="ds_container">
		<div class="ds_hero">
			<h1>', $txt['ds_menu'], '</h1>
			<p>', $txt['ds_home_welcome'], '</p>
			<form action="', $scripturl, '?action=downloads;sa=search" method="post" class="ds_hero_search" accept-charset="', $context['character_set'], '">
				<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
				<input type="search" name="name" placeholder="', $txt['ds_search_placeholder'], '" />
				<button type="submit" class="button">', $txt['ds_search'], '</button>
			</form>';

	if (!empty($context['ds_announcement']))
		echo '
			<div class="ds_announcement">', ds_h($context['ds_announcement']), '</div>';

	echo '
		</div>';

	// Categories.
	echo '
		<div class="ds_section">
			<h2>', $txt['ds_categories'], '</h2>
			<div class="ds_grid ds_grid_cats">';
	if (empty($context['ds_categories']))
		echo '
				<p class="ds_empty">', $txt['ds_no_categories'], '</p>';
	foreach ($context['ds_categories'] as $cat)
	{
		echo '
				<a class="ds_cat_card" href="', $cat['href'], '">
					<span class="ds_cat_icon">&#128230;</span>
					<span class="ds_cat_name">', ds_h($cat['name']), '</span>
					<span class="ds_cat_count">', (int) $cat['file_count'], ' ', $txt['ds_files_word'], '</span>';
		if (!empty($cat['description']))
			echo '
					<span class="ds_cat_desc">', ds_h(mb_substr(trim($cat['description']), 0, 120)), '</span>';
		echo '
				</a>';
	}
	echo '
			</div>
		</div>';

	// Featured.
	if (!empty($context['ds_featured']))
	{
		echo '
		<div class="ds_section">
			<h2>', $txt['ds_featured'], '</h2>
			<div class="ds_grid">';
		foreach ($context['ds_featured'] as $file)
			template_ds_card($file);
		echo '
			</div>
		</div>';
	}

	// Latest, popular, recently updated.
	$blocks = array(
		'ds_latest' => $txt['ds_latest'],
		'ds_popular' => $txt['ds_popular'],
		'ds_updated' => $txt['ds_recently_updated'],
	);
	foreach ($blocks as $key => $title)
	{
		if (empty($context[$key]))
			continue;

		echo '
		<div class="ds_section">
			<h2>', $title, '</h2>
			<ul class="ds_list">';
		foreach ($context[$key] as $file)
		{
			echo '
				<li class="ds_list_row">
					<a class="ds_list_title" href="', $scripturl, '?action=downloads;sa=view;dl=', (int) $file['id_file'], '">', ds_h($file['name']), '</a>
					<span class="ds_list_meta">', ds_h($file['cat_name']), ' &middot; &#11015; ', (int) $file['downloads'], ' &middot; ', $file['date_text'], '</span>
				</li>';
		}
		echo '
			</ul>
		</div>';
	}

	// Statistics.
	$stats = $context['ds_stats'];
	echo '
		<div class="ds_section">
			<h2>', $txt['ds_stats_title'], '</h2>
			<div class="ds_stats_grid">
				<div class="ds_stat_box"><strong>', (int) $stats['files'], '</strong><span>', $txt['ds_stat_files'], '</span></div>
				<div class="ds_stat_box"><strong>', (int) $stats['categories'], '</strong><span>', $txt['ds_stat_categories'], '</span></div>
				<div class="ds_stat_box"><strong>', (int) $stats['versions'], '</strong><span>', $txt['ds_stat_versions'], '</span></div>
				<div class="ds_stat_box"><strong>', (int) $stats['downloads'], '</strong><span>', $txt['ds_stat_downloads'], '</span></div>
				<div class="ds_stat_box"><strong>', (int) $stats['reviews'], '</strong><span>', $txt['ds_stat_reviews'], '</span></div>
			</div>
		</div>
	</div>';
}

/**
 * Category page.
 */
function template_ds_category()
{
	global $context, $txt, $scripturl;

	$cat = $context['ds_cat'];

	echo '
	<div id="download_system" class="ds_container">
		<div class="ds_cat_header">
			<h1>', ds_h($cat['name']), '</h1>';
	if (!empty($cat['description']))
		echo '
			<p>', ds_h(trim($cat['description'])), '</p>';
	if (!empty($context['ds_can_upload']))
		echo '
			<a class="button ds_btn_primary" href="', $scripturl, '?action=downloads;sa=submit">', $txt['ds_submit'], '</a>';
	echo '
		</div>';

	if (!empty($context['ds_subcats']))
	{
		echo '
		<div class="ds_section">
			<h2>', $txt['ds_subcategories'], '</h2>
			<div class="ds_grid ds_grid_cats">';
		foreach ($context['ds_subcats'] as $sub)
			echo '
				<a class="ds_cat_card" href="', $sub['href'], '">
					<span class="ds_cat_icon">&#128193;</span>
					<span class="ds_cat_name">', ds_h($sub['name']), '</span>
					<span class="ds_cat_count">', (int) $sub['file_count'], ' ', $txt['ds_files_word'], '</span>
				</a>';
		echo '
			</div>
		</div>';
	}

	echo '
		<div class="ds_section">
			<h2>', $txt['ds_files_word'], '</h2>
			<div class="ds_sortbar">
				<span>', $txt['ds_sort'], ':</span>';
	$sorts = array('newest' => 'ds_sort_newest', 'downloads' => 'ds_sort_downloads', 'updated' => 'ds_sort_updated', 'name' => 'ds_sort_name', 'rating' => 'ds_sort_rating');
	foreach ($sorts as $key => $label)
		echo '
				<a class="', $context['ds_sort'] === $key ? 'ds_sort_active' : '', '" href="', $scripturl, '?action=downloads;sa=cat;cat=', (int) $cat['id_cat'], ';sort=', $key, '">', $txt[$label], '</a>';
	echo '
			</div>';

	if (empty($context['ds_files']))
		echo '
			<p class="ds_empty">', $txt['ds_no_files'], '</p>';
	else
	{
		echo '
			<div class="ds_grid">';
		foreach ($context['ds_files'] as $file)
			template_ds_card($file);
		echo '
			</div>
			<div class="ds_pagination">', $context['ds_pagination'], '</div>';
	}
	echo '
		</div>
	</div>';
}

/**
 * Search page.
 */
function template_ds_search()
{
	global $context, $txt, $scripturl;

	$s = $context['ds_search'];

	echo '
	<div id="download_system" class="ds_container">
		<h1>', $txt['ds_search'], '</h1>
		<form action="', $scripturl, '?action=downloads;sa=search" method="post" class="ds_searchform" accept-charset="', $context['character_set'], '">
			<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
			<div class="ds_form_row">
				<label>', $txt['ds_search_name'], '<input type="text" name="name" value="', ds_h($s['name']), '" /></label>
				<label>', $txt['ds_search_desc'], '<input type="text" name="desc" value="', ds_h($s['description']), '" /></label>
			</div>
			<div class="ds_form_row">
				<label>', $txt['ds_search_author'], '<input type="text" name="author" value="', ds_h($s['author']), '" /></label>
				<label>', $txt['ds_search_version'], '<input type="text" name="version" value="', ds_h($s['version']), '" /></label>
				<label>', $txt['ds_search_category'], '
					<select name="cat">
						<option value="0">', $txt['ds_all_categories'], '</option>';
	foreach ($context['ds_categories'] as $cat)
		echo '
						<option value="', (int) $cat['id_cat'], '"', $s['category'] === (int) $cat['id_cat'] ? ' selected' : '', '>', ds_h($cat['name']), '</option>';
	echo '
					</select>
				</label>
				<label>', $txt['ds_sort'], '
					<select name="sort">';
	$sorts = array('newest' => 'ds_sort_newest', 'downloads' => 'ds_sort_downloads', 'updated' => 'ds_sort_updated', 'name' => 'ds_sort_name', 'rating' => 'ds_sort_rating');
	foreach ($sorts as $key => $label)
		echo '
						<option value="', $key, '"', $context['ds_sort'] === $key ? ' selected' : '', '>', $txt[$label], '</option>';
	echo '
					</select>
				</label>
			</div>
			<button type="submit" class="button ds_btn_primary">', $txt['ds_search'], '</button>
		</form>';

	if (!empty($s['author_no_match']))
		echo '
		<p class="ds_empty">', $txt['ds_no_results'], '</p>';

	if (!empty($context['ds_results']))
	{
		echo '
		<div class="ds_section">
			<h2>', $txt['ds_results'], '</h2>
			<div class="ds_grid">';
		foreach ($context['ds_results'] as $file)
			template_ds_card($file);
		echo '
			</div>
			<div class="ds_pagination">', $context['ds_pagination'], '</div>
		</div>';
	}
	elseif (isset($_REQUEST['name']) || isset($_REQUEST['desc']) || isset($_REQUEST['author']) || isset($_REQUEST['version']))
		echo '
		<p class="ds_empty">', $txt['ds_no_results'], '</p>';

	echo '
	</div>';
}

/**
 * Download details page.
 */
function template_ds_details()
{
	global $context, $txt, $scripturl, $modSettings, $user_info;

	$file = $context['ds_file'];
	$version = !empty($context['ds_selected_version']) ? $context['ds_selected_version'] : array();
	$rating = $file['num_reviews'] > 0 ? round((int) $file['rating_sum'] / (int) $file['num_reviews'], 1) : 0;
	$token = !empty($context['ds_token']) ? $context['ds_token'] : '';

	echo '
	<div id="download_system" class="ds_container">
		<div class="ds_detail_head">';

	if (!empty($file['thumbnail']))
		echo '
			<img class="ds_detail_thumb" src="', $scripturl, '?action=downloads;sa=media;dl=', $file['id_file'], ';thumb=1" alt="', ds_h($file['name']), '" />';

	echo '
			<div class="ds_detail_info">
				<h1>', ds_h($file['name']), '</h1>
				<div class="ds_detail_meta">
					<span class="ds_badge">', ds_h($file['cat_name']), '</span>
					<span class="ds_stat">', $txt['ds_downloads_word'], ': <strong>', (int) $file['downloads'], '</strong></span>
					<span class="ds_stat">&#9733; <strong>', $rating, '</strong> / 5 (', (int) $file['num_reviews'], ' ', $txt['ds_reviews_word'], ')</span>
					<span class="ds_badge ds_badge_', $file['status'] === 'approved' ? 'ok' : 'warn', '">', $txt['ds_status_' . $file['status']], '</span>';
	if (!empty($file['featured']))
		echo '
					<span class="ds_badge ds_badge_star">', $txt['ds_featured'], '</span>';
	if (!empty($file['disabled']))
		echo '
					<span class="ds_badge ds_badge_warn">', $txt['ds_disabled_word'], '</span>';
	echo '
				</div>
				<ul class="ds_facts">
					<li><span>', $txt['ds_author'], ':</span> ', ds_h(!empty($file['author']) ? $file['author'] : $file['author_name']), '</li>
					<li><span>', $txt['ds_version'], ':</span> ', ds_h(!empty($version['version']) ? $version['version'] : '-'), '</li>
					<li><span>', $txt['ds_file_size'], ':</span> ', ds_h($file['size_text']), '</li>
					<li><span>', $txt['ds_upload_date'], ':</span> ', $file['date_text'] ?? timeformat((int) $file['created_at']), '</li>
					<li><span>', $txt['ds_updated_date'], ':</span> ', timeformat((int) $file['updated_at']), '</li>
					<li><span>', $txt['ds_file_type'], ':</span> ', ds_h($file['fileext']), ' (', ds_h($file['mime_type']), ')</li>';
	if (!empty($file['requirements']))
		echo '
					<li><span>', $txt['ds_requirements'], ':</span> ', ds_h(trim($file['requirements'])), '</li>';
	if (!empty($file['compatibility']))
		echo '
					<li><span>', $txt['ds_compatibility'], ':</span> ', ds_h(trim($file['compatibility'])), '</li>';
	if (!empty($file['license']))
		echo '
					<li><span>', $txt['ds_license'], ':</span> ', ds_h(trim($file['license'])), '</li>';
	echo '
				</ul>
				<div class="ds_detail_actions">';

	if (!empty($version['id_version']))
	{
		if (!empty($file['disabled']) && !$context['ds_can_moderate'] && !$context['ds_is_owner'])
			echo '
					<span class="ds_disabled_note">', $txt['ds_downloads_disabled'], '</span>';
		else
			echo '
					<a class="button ds_btn_primary ds_download_btn" href="', $scripturl, '?action=downloads;sa=download;dl=', $file['id_file'], ';v=', (int) $version['id_version'], ';token=', $token, '" data-confirm="', $txt['ds_confirm_download'], '">&#11015; ', $txt['ds_download_now'], '</a>';
	}
	else
		echo '
					<span class="ds_disabled_note">', $txt['ds_no_version_available'], '</span>';

	if (!empty($user_info['id']))
		echo '
					<a class="button" href="', $scripturl, '?action=downloads;sa=favorite;dl=', $file['id_file'], ';', $context['session_var'], '=', $context['session_id'], '">', $context['ds_favorite'] ? $txt['ds_unfavorite'] : $txt['ds_favorite'], '</a>';

	if ($context['ds_is_owner'] || $context['ds_can_moderate'])
		echo '
					<a class="button" href="', $scripturl, '?action=downloads;sa=edit;dl=', $file['id_file'], '">', $txt['ds_edit'], '</a>';

	if ($context['ds_can_moderate'])
		echo '
					<a class="button" href="', $scripturl, '?action=admin;area=dsadmin;sa=versions;dl=', $file['id_file'], '">', $txt['ds_adm_versions'], '</a>';

	echo '
				</div>
			</div>
		</div>';

	// Description.
	echo '
		<div class="ds_panel">
			<h2>', $txt['ds_description'], '</h2>
			<div class="ds_description">', nl2br(ds_h(trim($file['description']))), '</div>
		</div>';

	// Screenshots.
	if (!empty($context['ds_screenshots']))
	{
		echo '
		<div class="ds_panel">
			<h2>', $txt['ds_screenshots'], '</h2>
			<div class="ds_screenshots">';
		foreach ($context['ds_screenshots'] as $shot)
			echo '
				<a href="', $shot['href'], '" target="_blank" rel="noopener"><img src="', $shot['href'], '" alt="" loading="lazy" /></a>';
		echo '
			</div>
		</div>';
	}

	// Changelog of the selected version.
	if (!empty($version['changelog']))
		echo '
		<div class="ds_panel">
			<h2>', $txt['ds_changelog'], '</h2>
			<div class="ds_description">', nl2br(ds_h(trim($version['changelog']))), '</div>
		</div>';

	// Versions.
	if (!empty($context['ds_versions']))
	{
		echo '
		<div class="ds_panel">
			<h2>', $txt['ds_version_history'], '</h2>
			<table class="ds_table">
				<thead><tr>
					<th>', $txt['ds_version'], '</th><th>', $txt['ds_release_date'], '</th><th>', $txt['ds_file_size'], '</th><th>', $txt['ds_downloads_word'], '</th><th></th>
				</tr></thead>
				<tbody>';
		foreach ($context['ds_versions'] as $v)
		{
			echo '
				<tr', !empty($v['is_latest']) ? ' class="ds_row_latest"' : '', '>
					<td>', ds_h($v['version']), !empty($v['is_latest']) ? ' <span class="ds_badge ds_badge_ok">' . $txt['ds_latest_version'] . '</span>' : '', '</td>
					<td>', $v['date_text'], '</td>
					<td>', ds_h($v['size_text']), '</td>
					<td>', (int) $v['downloads'], '</td>
					<td>';
			if (!empty($v['can_download']) && empty($file['disabled']) || !empty($v['can_download']) && $context['ds_can_moderate'])
			{
				$vtoken = $v['id_version'] === (int) $version['id_version'] && $token !== '' ? $token : '';
				echo '
						<a href="', $scripturl, '?action=downloads;sa=view;dl=', $file['id_file'], ';v=', (int) $v['id_version'], '">', $txt['ds_details'], '</a>';
			}
			echo '
					</td>
				</tr>';
		}
		echo '
				</tbody>
			</table>
			<p class="ds_small">', $txt['ds_version_select_hint'], '</p>
		</div>';
	}

	// Reviews.
	echo '
		<div class="ds_panel" id="reviews">
			<h2>', $txt['ds_reviews_word'], '</h2>';

	if ($context['ds_can_review'])
	{
		echo '
			<form action="', $scripturl, '?action=downloads;sa=review" method="post" class="ds_review_form" accept-charset="', $context['character_set'], '">
				<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
				', ds_token_field('ds-user'), '
				<input type="hidden" name="dl" value="', $file['id_file'], '" />
				<div class="ds_star_row">
					<span>', $txt['ds_your_rating'], ':</span>
					<div class="ds_stars" data-name="rating">';
		for ($i = 1; $i <= 5; $i++)
			echo '
						<label class="ds_star" data-value="', $i, '"><input type="radio" name="rating" value="', $i, '"', $context['ds_my_rating'] === $i ? ' checked' : '', ' />&#9733;</label>';
		echo '
					</div>
				</div>
				<label>', $txt['ds_review_title'], '<input type="text" name="title" maxlength="190" value="" /></label>
				<label>', $txt['ds_review_body'], '<textarea name="body" rows="4" required></textarea></label>
				<button type="submit" class="button ds_btn_primary">', $context['ds_my_review'] ? $txt['ds_update_review'] : $txt['ds_write_review'], '</button>
			</form>';
	}

	foreach ($context['ds_reviews'] as $review)
	{
		echo '
			<div class="ds_review">
				<div class="ds_review_head">
					<strong>', ds_h(!empty($review['real_name']) ? $review['real_name'] : $review['member_name']), '</strong>
					<span class="ds_stars ds_stars_static" title="', (int) $review['rating'], '/5">';
		for ($i = 1; $i <= 5; $i++)
			echo $i <= (int) $review['rating'] ? '&#9733;' : '&#9734;';
		echo '</span>
					<span class="ds_small">', $review['date_text'], '</span>
				</div>';
		if (!empty($review['title']))
			echo '
				<h3>', ds_h($review['title']), '</h3>';
		echo '
				<p>', nl2br(ds_h(trim($review['body']))), '</p>
				<div class="ds_review_foot">';
		if (!empty($user_info['id']) && $context['ds_can_review'])
			echo '
					<form action="', $scripturl, '?action=downloads;sa=vote" method="post" class="ds_inline_form" accept-charset="', $context['character_set'], '">
						<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
								', ds_token_field('ds-user'), '
						<input type="hidden" name="review" value="', (int) $review['id_review'], '" />
						<button type="submit" name="helpful" value="1" class="linkbutton"', $review['my_vote'] === 1 ? ' disabled' : '', '>&#128077; ', $txt['ds_helpful'], ' (', (int) $review['helpful'], ')</button>
						<button type="submit" name="not_helpful" value="1" class="linkbutton"', $review['my_vote'] === -1 ? ' disabled' : '', '>&#128078; ', $txt['ds_not_helpful'], ' (', (int) $review['not_helpful'], ')</button>
					</form>';
		if ($context['ds_can_report'])
		{
			echo '
					<details class="ds_report_box">
						<summary>', $txt['ds_report'], '</summary>
						<form action="', $scripturl, '?action=downloads;sa=report" method="post" accept-charset="', $context['character_set'], '">
							<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
										', ds_token_field('ds-user'), '
							<input type="hidden" name="review" value="', (int) $review['id_review'], '" />
							<select name="type">';
			foreach (array('inappropriate', 'incorrect', 'copyright') as $type)
				echo '<option value="', $type, '">', $txt['ds_report_' . $type], '</option>';
			echo '
							</select>
							<textarea name="body" rows="2" placeholder="', $txt['ds_report_details'], '"></textarea>
							<button type="submit" class="button">', $txt['ds_report'], '</button>
						</form>
					</details>';
		}
		echo '
				</div>
			</div>';
	}

	if (empty($context['ds_reviews']))
		echo '
			<p class="ds_empty">', $txt['ds_no_reviews'], '</p>';

	echo '
		</div>';

	// Comments.
	echo '
		<div class="ds_panel" id="comments">
			<h2>', $txt['ds_comments_word'], '</h2>';

	if ($context['ds_can_comment'])
	{
		echo '
			<form action="', $scripturl, '?action=downloads;sa=comment" method="post" class="ds_comment_form" accept-charset="', $context['character_set'], '">
				<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
				', ds_token_field('ds-user'), '
				<input type="hidden" name="dl" value="', $file['id_file'], '" />
				<textarea name="body" rows="3" required placeholder="', $txt['ds_write_comment'], '"></textarea>
				<button type="submit" class="button ds_btn_primary">', $txt['ds_comment_post'], '</button>
			</form>';
	}

	foreach ($context['ds_comments']['parents'] as $comment)
	{
		echo '
			<div class="ds_comment">
				<div class="ds_comment_head">
					<strong>', ds_h(!empty($comment['real_name']) ? $comment['real_name'] : $comment['member_name']), '</strong>
					<span class="ds_small">', $comment['date_text'], '</span>';
		if ($context['ds_can_report'])
		{
			echo '
					<form action="', $scripturl, '?action=downloads;sa=report" method="post" class="ds_inline_form" accept-charset="', $context['character_set'], '">
						<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
								', ds_token_field('ds-user'), '
						<input type="hidden" name="comment" value="', (int) $comment['id_comment'], '" />
						<input type="hidden" name="type" value="inappropriate" />
						<button type="submit" class="linkbutton">', $txt['ds_report'], '</button>
					</form>';
		}
		echo '
				</div>
				<p>', nl2br(ds_h(trim($comment['body']))), '</p>';

		if (!empty($context['ds_comments']['replies'][$comment['id_comment']]))
		{
			echo '
				<div class="ds_comment_replies">';
			foreach ($context['ds_comments']['replies'][$comment['id_comment']] as $reply)
			{
				echo '
					<div class="ds_comment ds_comment_reply">
						<div class="ds_comment_head">
							<strong>', ds_h(!empty($reply['real_name']) ? $reply['real_name'] : $reply['member_name']), '</strong>
							<span class="ds_small">', $reply['date_text'], '</span>
						</div>
						<p>', nl2br(ds_h(trim($reply['body']))), '</p>
					</div>';
			}
			echo '
				</div>';
		}

		if ($context['ds_can_comment'])
		{
			echo '
				<details class="ds_reply_box">
					<summary>', $txt['ds_reply'], '</summary>
					<form action="', $scripturl, '?action=downloads;sa=comment" method="post" accept-charset="', $context['character_set'], '">
						<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
								', ds_token_field('ds-user'), '
						<input type="hidden" name="dl" value="', $file['id_file'], '" />
						<input type="hidden" name="parent" value="', (int) $comment['id_comment'], '" />
						<textarea name="body" rows="2" required></textarea>
						<button type="submit" class="button">', $txt['ds_comment_post'], '</button>
					</form>
				</details>';
		}
		echo '
			</div>';
	}

	if (empty($context['ds_comments']['parents']))
		echo '
			<p class="ds_empty">', $txt['ds_no_comments'], '</p>';

	echo '
		</div>';

	// Related downloads.
	if (!empty($context['ds_related']))
	{
		echo '
		<div class="ds_section">
			<h2>', $txt['ds_related'], '</h2>
			<div class="ds_grid">';
		foreach ($context['ds_related'] as $related)
			template_ds_card($related);
		echo '
			</div>
		</div>';
	}

	// Report the download itself.
	if ($context['ds_can_report'])
	{
		echo '
		<div class="ds_panel" id="report">
			<h2>', $txt['ds_report_download'], '</h2>
			<form action="', $scripturl, '?action=downloads;sa=report" method="post" class="ds_report_form" accept-charset="', $context['character_set'], '">
				<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
				', ds_token_field('ds-user'), '
				<input type="hidden" name="dl" value="', $file['id_file'], '" />
				<label>', $txt['ds_report_type'], '
					<select name="type">';
		foreach (array('broken', 'incorrect', 'malware', 'copyright', 'outdated', 'inappropriate') as $type)
			echo '
						<option value="', $type, '">', $txt['ds_report_' . $type], '</option>';
		echo '
					</select>
				</label>
				<label>', $txt['ds_report_details'], '<textarea name="body" rows="3"></textarea></label>
				<button type="submit" class="button">', $txt['ds_report'], '</button>
			</form>
		</div>';
	}

	if (isset($_GET['reported']))
		echo '
		<div class="ds_notice">', $txt['ds_report_thanks'], '</div>';

	echo '
	</div>';
}

/**
 * Upload / edit form.
 */
function template_ds_form()
{
	global $context, $txt, $scripturl, $modSettings;

	$form = $context['ds_form'];
	$mode = !empty($context['ds_form_mode']) ? $context['ds_form_mode'] : 'submit';
	$is_edit = $mode === 'edit';

	echo '
	<div id="download_system" class="ds_container ds_narrow">
		<h1>', $is_edit ? $txt['ds_edit'] : $txt['ds_submit'], '</h1>
		<form action="', $scripturl, '?action=downloads;sa=', $is_edit ? 'edit;dl=' . (int) $form['id_file'] : 'submit', '" method="post" enctype="multipart/form-data" class="ds_upload_form" accept-charset="', $context['character_set'], '">
			<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
			', ds_token_field('ds-user'), '

			<label>', $txt['ds_file'], ' <span class="ds_small">(', $txt['ds_allowed_types'], ': ', ds_h($context['ds_allowed_ext']), ' &middot; ', $txt['ds_max_size'], ': ', ds_h($context['ds_max_size_text']), ')</span>';
	if ($is_edit)
		echo '
			<input type="file" name="ds_file" /> <span class="ds_small">', $txt['ds_replace_hint'], '</span>';
	else
		echo '
			<input type="file" name="ds_file" required />';
	echo '
			</label>

			<label>', $txt['ds_category'], '
				<select name="id_cat"', $is_edit && !ds_can_moderate() ? ' disabled' : '', '>';
	foreach ($context['ds_upload_cats'] as $cat)
	{
		echo '
					<option value="', (int) $cat['id_cat'], '"', (int) ($is_edit ? $form['id_cat'] : $form['id_cat']) === (int) $cat['id_cat'] ? ' selected' : '', '>', ds_h($cat['name']), '</option>';
		if (!empty($context['ds_upload_subcats'][$cat['id_cat']]))
			foreach ($context['ds_upload_subcats'][$cat['id_cat']] as $sub)
				echo '
					<option value="', (int) $sub['id_cat'], '"', (int) $form['id_cat'] === (int) $sub['id_cat'] ? ' selected' : '', '>&nbsp;&nbsp;&#8627; ', ds_h($sub['name']), '</option>';
	}
	echo '
				</select>
			</label>

			<label>', $txt['ds_file_name'], '<input type="text" name="name" maxlength="190" value="', ds_h($form['name']), '" required /></label>

			<label>', $txt['ds_description'], '<textarea name="description" rows="6" required>', ds_h(trim($form['description'])), '</textarea></label>

			<div class="ds_form_row">
				<label>', $txt['ds_requirements'], '<textarea name="requirements" rows="2">', ds_h(!empty($form['requirements']) ? trim($form['requirements']) : ''), '</textarea></label>
				<label>', $txt['ds_compatibility'], '<textarea name="compatibility" rows="2">', ds_h(!empty($form['compatibility']) ? trim($form['compatibility']) : ''), '</textarea></label>
			</div>

			<label>', $txt['ds_license'], '<input type="text" name="license" value="', ds_h(!empty($form['license']) ? trim($form['license']) : ''), '" /></label>';

	if (!$is_edit)
		echo '
			<label>', $txt['ds_version'], '<input type="text" name="version" value="', ds_h(!empty($form['version']) ? $form['version'] : '1.0'), '" maxlength="60" /></label>
			<label>', $txt['ds_release_notes'], '<textarea name="notes" rows="3"></textarea></label>
			<label>', $txt['ds_changelog'], '<textarea name="changelog" rows="3"></textarea></label>';

	if ($is_edit)
	{
		echo '
			<div class="ds_form_row">
				<label>', $txt['ds_new_version'], '<input type="text" name="new_version" maxlength="60" placeholder="', $txt['ds_new_version_hint'], '" /></label>
				<label>', $txt['ds_version_file'], '<input type="file" name="ds_version_file" /></label>
			</div>
			<label>', $txt['ds_release_notes'], '<textarea name="new_version_notes" rows="2"></textarea></label>
			<label>', $txt['ds_changelog'], '<textarea name="new_version_changelog" rows="2"></textarea></label>

			<label>', $txt['ds_screenshots'], ' <span class="ds_small">', $txt['ds_screenshots_hint'], '</span><input type="file" name="ds_screenshots[]" multiple accept="image/*" /></label>';

		if (ds_can_moderate())
		{
			echo '
			<div class="ds_form_row ds_checks">
				<label><input type="checkbox" name="featured"', !empty($form['featured']) ? ' checked' : '', ' /> ', $txt['ds_featured'], '</label>
				<label><input type="checkbox" name="disabled"', !empty($form['disabled']) ? ' checked' : '', ' /> ', $txt['ds_disabled_word'], '</label>
			</div>
			<label>', $txt['ds_status'], '
				<select name="status">';
			foreach (array('approved' => 'ds_status_approved', 'pending' => 'ds_status_pending', 'rejected' => 'ds_status_rejected') as $key => $label)
				echo '
					<option value="', $key, '"', $form['status'] === $key ? ' selected' : '', '>', $txt[$label], '</option>';
			echo '
				</select>
			</label>';
		}

		if (!empty($form['thumbnail']))
			echo '
			<label class="ds_check_label"><input type="checkbox" name="remove_thumb" value="1" /> ', $txt['ds_remove_thumb'], '</label>';
	}

	echo '
			<button type="submit" name="ds_save" value="1" class="button ds_btn_primary">', $is_edit ? $txt['ds_save'] : $txt['ds_upload'], '</button>
		</form>
	</div>';
}

/**
 * Member dashboard.
 */
function template_ds_member()
{
	global $context, $txt, $scripturl, $user_info;

	echo '
	<div id="download_system" class="ds_container">
		<h1>', $txt['ds_member_menu'], '</h1>';

	if (!empty($_GET['pending']))
		echo '
		<div class="ds_notice">', $txt['ds_submitted_pending'], '</div>';

	if ($context['ds_can_submit'])
		echo '
		<p><a class="button ds_btn_primary" href="', $scripturl, '?action=downloads;sa=submit">', $txt['ds_submit'], '</a></p>';

	// My uploads.
	echo '
		<div class="ds_panel">
			<h2>', $txt['ds_my_uploads'], '</h2>';
	if (empty($context['ds_my_uploads']))
		echo '
			<p class="ds_empty">', $txt['ds_no_files'], '</p>';
	else
	{
		echo '
			<table class="ds_table">
				<thead><tr><th>', $txt['ds_file_name'], '</th><th>', $txt['ds_status'], '</th><th>', $txt['ds_downloads_word'], '</th><th>', $txt['ds_rating'], '</th><th>', $txt['ds_upload_date'], '</th></tr></thead>
				<tbody>';
		foreach ($context['ds_my_uploads'] as $upload)
		{
			echo '
				<tr>
					<td><a href="', $scripturl, '?action=downloads;sa=view;dl=', (int) $upload['id_file'], '">', ds_h($upload['name']), '</a><br /><span class="ds_small">', ds_h($upload['cat_name']), '</span></td>
					<td><span class="ds_badge ds_badge_', $upload['status'] === 'approved' ? 'ok' : 'warn', '">', $txt['ds_status_' . $upload['status']], '</span></td>
					<td>', (int) $upload['downloads'], '</td>
					<td>&#9733; ', $upload['rating'], '</td>
					<td>', $upload['date_text'], '</td>
				</tr>';
		}
		echo '
				</tbody>
			</table>';
	}
	echo '
		</div>';

	// Download history.
	echo '
		<div class="ds_panel">
			<h2>', $txt['ds_download_history'], '</h2>';
	if (empty($context['ds_history']))
		echo '
			<p class="ds_empty">', $txt['ds_no_history'], '</p>';
	else
	{
		echo '
			<ul class="ds_list">';
		foreach ($context['ds_history'] as $item)
			echo '
				<li class="ds_list_row">
					<a class="ds_list_title" href="', $scripturl, '?action=downloads;sa=view;dl=', (int) $item['id_file'], '">', ds_h($item['name']), '</a>
					<span class="ds_list_meta">', !empty($item['version']) ? 'v' . ds_h($item['version']) . ' &middot; ' : '', $item['date_text'], '</span>
				</li>';
		echo '
			</ul>';
	}
	echo '
		</div>';

	// My reviews.
	echo '
		<div class="ds_panel">
			<h2>', $txt['ds_my_reviews'], '</h2>';
	if (empty($context['ds_my_reviews']))
		echo '
			<p class="ds_empty">', $txt['ds_no_reviews'], '</p>';
	else
	{
		foreach ($context['ds_my_reviews'] as $review)
			echo '
			<div class="ds_review">
				<div class="ds_review_head">
					<strong><a href="', $scripturl, '?action=downloads;sa=view;dl=', (int) $review['id_file'], '">', ds_h($review['name']), '</a></strong>
					<span class="ds_stars ds_stars_static">';
		for ($i = 1; $i <= 5; $i++)
			echo $i <= (int) $review['rating'] ? '&#9733;' : '&#9734;';
		echo '</span>
					<span class="ds_small">', $review['date_text'], '</span>
				</div>';
		if (!empty($review['title']))
			echo '
				<h3>', ds_h($review['title']), '</h3>';
		echo '
				<p>', nl2br(ds_h(trim($review['body']))), '</p>
			</div>';
	}
	echo '
		</div>';

	// Saved downloads.
	echo '
		<div class="ds_panel">
			<h2>', $txt['ds_favorites'], '</h2>';
	if (empty($context['ds_favorites']))
		echo '
			<p class="ds_empty">', $txt['ds_no_favorites'], '</p>';
	else
	{
		echo '
			<ul class="ds_list">';
		foreach ($context['ds_favorites'] as $fav)
			echo '
				<li class="ds_list_row">
					<a class="ds_list_title" href="', $scripturl, '?action=downloads;sa=view;dl=', (int) $fav['id_file'], '">', ds_h($fav['name']), '</a>
					<span class="ds_list_meta">', ds_h($fav['cat_name']), ' &middot; &#11015; ', (int) $fav['downloads'], '</span>
				</li>';
		echo '
			</ul>';
	}
	echo '
		</div>
	</div>';
}
