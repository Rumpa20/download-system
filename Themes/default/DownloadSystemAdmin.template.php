<?php

/**
 * Download System - administration templates.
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
 * Section 1: Dashboard.
 */
function template_ds_admin_dashboard()
{
	global $context, $txt, $scripturl;

	$stats = $context['ds_dash_stats'];

	echo '
	<div class="ds_container">
		<h2>', $txt['ds_adm_dash'], '</h2>
		<div class="ds_stats_grid">
			<div class="ds_stat_box"><strong>', (int) $stats['files'], '</strong><span>', $txt['ds_stat_files'], '</span></div>
			<div class="ds_stat_box"><strong>', (int) $stats['categories'], '</strong><span>', $txt['ds_stat_categories'], '</span></div>
			<div class="ds_stat_box"><strong>', (int) $stats['versions'], '</strong><span>', $txt['ds_stat_versions'], '</span></div>
			<div class="ds_stat_box"><strong>', (int) $stats['downloads'], '</strong><span>', $txt['ds_stat_downloads'], '</span></div>
			<div class="ds_stat_box"><strong>', (int) $stats['pending'], '</strong><span>', $txt['ds_stat_pending'], '</span></div>
			<div class="ds_stat_box"><strong>', (int) $stats['reports'], '</strong><span>', $txt['ds_stat_reports'], '</span></div>
			<div class="ds_stat_box"><strong>', (int) $stats['unapproved_reviews'], '</strong><span>', $txt['ds_stat_unapp_reviews'], '</span></div>
			<div class="ds_stat_box"><strong>', (int) $stats['unapproved_comments'], '</strong><span>', $txt['ds_stat_unapp_comments'], '</span></div>
		</div>

		<div class="ds_two_col">
			<div class="ds_panel">
				<h3>', $txt['ds_recently_added'], '</h3>
				<ul class="ds_list">';
	foreach ($context['ds_dash_recent'] as $file)
		echo '
					<li class="ds_list_row"><a class="ds_list_title" href="', $scripturl, '?action=downloads;sa=view;dl=', (int) $file['id_file'], '">', ds_h($file['name']), '</a><span class="ds_list_meta">', $file['date_text'], '</span></li>';
	echo '
				</ul>
			</div>
			<div class="ds_panel">
				<h3>', $txt['ds_most_downloaded'], '</h3>
				<ul class="ds_list">';
	foreach ($context['ds_dash_top'] as $file)
		echo '
					<li class="ds_list_row"><a class="ds_list_title" href="', $scripturl, '?action=downloads;sa=view;dl=', (int) $file['id_file'], '">', ds_h($file['name']), '</a><span class="ds_list_meta">&#11015; ', (int) $file['downloads'], '</span></li>';
	echo '
				</ul>
			</div>
		</div>
	</div>';
}

/**
 * Section 2: Files overview.
 */
function template_ds_admin_files()
{
	global $context, $txt, $scripturl;

	$f = $context['ds_admin_filters'];

	echo '
	<div class="ds_container">
		<h2>', $txt['ds_adm_files'], '</h2>
		<form action="', $scripturl, '?action=admin;area=dsadmin;sa=files" method="post" class="ds_filterbar" accept-charset="', $context['character_set'], '">
			<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
			<input type="text" name="fname" placeholder="', $txt['ds_search_placeholder'], '" value="', ds_h($f['name']), '" />
			<select name="fstatus">
				<option value="">', $txt['ds_all_statuses'], '</option>';
	foreach (array('approved' => 'ds_status_approved', 'pending' => 'ds_status_pending', 'rejected' => 'ds_status_rejected') as $key => $label)
		echo '
				<option value="', $key, '"', $f['status'] === $key ? ' selected' : '', '>', $txt[$label], '</option>';
	echo '
			</select>
			<select name="fcat">
				<option value="0">', $txt['ds_all_categories'], '</option>';
	foreach ($context['ds_categories'] as $cat)
		echo '
				<option value="', (int) $cat['id_cat'], '"', $f['category'] === (int) $cat['id_cat'] ? ' selected' : '', '>', ds_h($cat['name']), '</option>';
	echo '
			</select>
			<button type="submit" class="button">', $txt['ds_filter'], '</button>
		</form>

		<table class="ds_table">
			<thead><tr>
				<th>', $txt['ds_file_name'], '</th><th>', $txt['ds_category'], '</th><th>', $txt['ds_status'], '</th><th>', $txt['ds_downloads_word'], '</th><th>', $txt['ds_actions'], '</th>
			</tr></thead>
			<tbody>';
	foreach ($context['ds_admin_files'] as $file)
	{
		echo '
			<tr>
				<td><a href="', $scripturl, '?action=downloads;sa=view;dl=', (int) $file['id_file'], '">', ds_h($file['name']), '</a>
					<br /><span class="ds_small">', ds_h($file['author']), ' &middot; ', ds_h($file['size_text']), ' &middot; ', ds_h($file['fileext']), '</span></td>
				<td>', ds_h($file['cat_name']), '</td>
				<td><span class="ds_badge ds_badge_', $file['status'] === 'approved' ? 'ok' : 'warn', '">', $txt['ds_status_' . $file['status']], '</span>', !empty($file['disabled']) ? ' <span class="ds_badge ds_badge_warn">' . $txt['ds_disabled_word'] . '</span>' : '', !empty($file['featured']) ? ' <span class="ds_badge ds_badge_star">' . $txt['ds_featured'] . '</span>' : '', '</td>
				<td>', (int) $file['downloads'], '</td>
				<td class="ds_actions_cell">
					<form action="', $scripturl, '?action=admin;area=dsadmin;sa=files" method="post" class="ds_inline_form" accept-charset="', $context['character_set'], '">
						<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
						', ds_token_field('ds-admin'), '
						<input type="hidden" name="id_file" value="', (int) $file['id_file'], '" />
						<button type="submit" name="ds_file_action" value="approve" class="linkbutton">', $txt['ds_approve'], '</button>
						<button type="submit" name="ds_file_action" value="reject" class="linkbutton">', $txt['ds_reject'], '</button>
						<button type="submit" name="ds_file_action" value="feature" class="linkbutton">', $txt['ds_feature'], '</button>
						<button type="submit" name="ds_file_action" value="disable" class="linkbutton">', !empty($file['disabled']) ? $txt['ds_enable'] : $txt['ds_disable'], '</button>
						<button type="submit" name="ds_file_action" value="delete" class="linkbutton ds_confirm" data-confirm="', $txt['ds_confirm_delete'], '">', $txt['ds_delete'], '</button>
					</form>
				</td>
			</tr>';
	}
	echo '
			</tbody>
		</table>
		<div class="ds_pagination">', $context['ds_admin_pagination'], '</div>
	</div>';
}

/**
 * Section 3: Categories.
 */
function template_ds_admin_categories()
{
	global $context, $txt, $scripturl;

	$edit = $context['ds_edit_cat'];
	$is_edit = !empty($edit);

	echo '
	<div class="ds_container">
		<h2>', $txt['ds_adm_categories'], '</h2>

		<form action="', $scripturl, '?action=admin;area=dsadmin;sa=categories" method="post" enctype="multipart/form-data" class="ds_panel ds_cat_form" accept-charset="', $context['character_set'], '">
			<h3>', $is_edit ? $txt['ds_edit_category'] : $txt['ds_create_category'], '</h3>
			<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
			', ds_token_field('ds-admin'), '
			<input type="hidden" name="id_cat" value="', $is_edit ? (int) $edit['id_cat'] : 0, '" />
			<div class="ds_form_row">
				<label>', $txt['ds_category_name'], '<input type="text" name="name" maxlength="190" value="', $is_edit ? ds_h($edit['name']) : '', '" required /></label>
				<label>', $txt['ds_parent_category'], '
					<select name="id_parent">
						<option value="0">', $txt['ds_no_parent'], '</option>';
	$flat = array();
	foreach ($context['ds_cat_tree'] as $cat)
		if ((int) $cat['depth'] === 0 && (!$is_edit || (int) $cat['id_cat'] !== (int) $edit['id_cat']))
			$flat[] = $cat;
	foreach ($flat as $cat)
		echo '
						<option value="', (int) $cat['id_cat'], '"', $is_edit && (int) $edit['id_parent'] === (int) $cat['id_cat'] ? ' selected' : '', '>', ds_h($cat['name']), '</option>';
	echo '
					</select>
				</label>
			</div>
			<label>', $txt['ds_description'], '<textarea name="description" rows="2">', $is_edit ? ds_h(trim($edit['description'])) : '', '</textarea></label>
			<label>', $txt['ds_category_icon'], ' <span class="ds_small">', $txt['ds_icon_hint'], '</span><input type="file" name="ds_icon" accept="image/*" /></label>

			<div class="ds_form_row">
				<label>', $txt['ds_visible_groups'], '<span class="ds_small">', $txt['ds_groups_hint'], '</span>
					<select name="groups_view[]" multiple size="5">';
	foreach ($context['ds_membergroups'] as $group)
	{
		$selected = $is_edit && in_array((string) $group['id_group'], explode(',', (string) $edit['groups_view']));
		echo '
						<option value="', (int) $group['id_group'], '"', $selected ? ' selected' : '', '>', ds_h($group['group_name']), '</option>';
	}
	echo '
					</select>
				</label>
				<label>', $txt['ds_upload_groups'], '<span class="ds_small">', $txt['ds_groups_hint'], '</span>
					<select name="groups_upload[]" multiple size="5">';
	foreach ($context['ds_membergroups'] as $group)
	{
		$selected = $is_edit && in_array((string) $group['id_group'], explode(',', (string) $edit['groups_upload']));
		echo '
						<option value="', (int) $group['id_group'], '"', $selected ? ' selected' : '', '>', ds_h($group['group_name']), '</option>';
	}
	echo '
					</select>
				</label>
			</div>
			<button type="submit" name="ds_cat_save" value="1" class="button ds_btn_primary">', $is_edit ? $txt['ds_save'] : $txt['ds_create'], '</button>
		</form>

		<table class="ds_table">
			<thead><tr>
				<th>', $txt['ds_category'], '</th><th>', $txt['ds_files_word'], '</th><th>', $txt['ds_order'], '</th><th>', $txt['ds_actions'], '</th>
			</tr></thead>
			<tbody>';
	foreach ($context['ds_cat_tree'] as $cat)
	{
		echo '
			<tr>
				<td>', str_repeat('&nbsp;&nbsp;&nbsp;', (int) $cat['depth']), ds_h($cat['name']), '</td>
				<td>', (int) $cat['file_count'], '</td>
				<td>
					<a href="', $scripturl, '?action=admin;area=dsadmin;sa=categories;move=up;cat=', (int) $cat['id_cat'], ';', $context['session_var'], '=', $context['session_id'], '">&#9650;</a>
					<a href="', $scripturl, '?action=admin;area=dsadmin;sa=categories;move=down;cat=', (int) $cat['id_cat'], ';', $context['session_var'], '=', $context['session_id'], '">&#9660;</a>
				</td>
				<td>
					<a class="linkbutton" href="', $scripturl, '?action=admin;area=dsadmin;sa=categories;edit=', (int) $cat['id_cat'], '">', $txt['ds_edit'], '</a>
					<form action="', $scripturl, '?action=admin;area=dsadmin;sa=categories" method="post" class="ds_inline_form" accept-charset="', $context['character_set'], '">
						<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
						', ds_token_field('ds-admin'), '
						<input type="hidden" name="id_cat" value="', (int) $cat['id_cat'], '" />
						<button type="submit" name="ds_cat_delete" value="1" class="linkbutton ds_confirm" data-confirm="', $txt['ds_confirm_cat_delete'], '">', $txt['ds_delete'], '</button>
					</form>
				</td>
			</tr>';
	}
	echo '
			</tbody>
		</table>
	</div>';
}

/**
 * Section 5: Versions of one file.
 */
function template_ds_admin_versions()
{
	global $context, $txt, $scripturl;

	$file = $context['ds_file'];

	echo '
	<div class="ds_container">
		<h2>', $txt['ds_adm_versions'], ': ', ds_h($file['name']), '</h2>
		<p><a href="', $scripturl, '?action=downloads;sa=view;dl=', $file['id_file'], '">', $txt['ds_view_download'], '</a></p>

		<form action="', $scripturl, '?action=admin;area=dsadmin;sa=versions;dl=', $file['id_file'], '" method="post" enctype="multipart/form-data" class="ds_panel" accept-charset="', $context['character_set'], '">
			<h3>', $txt['ds_release_new_version'], '</h3>
			<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
			', ds_token_field('ds-admin'), '
			<div class="ds_form_row">
				<label>', $txt['ds_version'], '<input type="text" name="new_version" maxlength="60" required /></label>
				<label>', $txt['ds_version_file'], ' <span class="ds_small">(', $txt['ds_allowed_types'], ': ', ds_h($context['ds_allowed_ext']), ' &middot; ', $txt['ds_max_size'], ': ', ds_h($context['ds_max_size_text']), ')</span><input type="file" name="ds_version_file" /></label>
			</div>
			<label>', $txt['ds_release_notes'], '<textarea name="new_version_notes" rows="2"></textarea></label>
			<label>', $txt['ds_changelog'], '<textarea name="new_version_changelog" rows="2"></textarea></label>
			<button type="submit" name="ds_version_add" value="1" class="button ds_btn_primary">', $txt['ds_release'], '</button>
		</form>

		<table class="ds_table">
			<thead><tr>
				<th>', $txt['ds_version'], '</th><th>', $txt['ds_release_date'], '</th><th>', $txt['ds_file_size'], '</th><th>', $txt['ds_downloads_word'], '</th><th>', $txt['ds_actions'], '</th>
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
				<td>
					<form action="', $scripturl, '?action=admin;area=dsadmin;sa=versions;dl=', $file['id_file'], '" method="post" class="ds_inline_form" accept-charset="', $context['character_set'], '">
						<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
						', ds_token_field('ds-admin'), '
						<input type="hidden" name="id_version" value="', (int) $v['id_version'], '" />
						<button type="submit" name="ds_version_delete" value="1" class="linkbutton ds_confirm" data-confirm="', $txt['ds_confirm_version_delete'], '"', count($context['ds_versions']) <= 1 ? ' disabled' : '', '>', $txt['ds_delete'], '</button>
					</form>
				</td>
			</tr>';
	}
	echo '
			</tbody>
		</table>
	</div>';
}

/**
 * Section 6: Pending approvals.
 */
function template_ds_admin_approvals()
{
	global $context, $txt, $scripturl;

	echo '
	<div class="ds_container">
		<h2>', $txt['ds_adm_approvals'], '</h2>';
	if (empty($context['ds_pending']))
		echo '
		<p class="ds_empty">', $txt['ds_no_pending'], '</p>';
	else
	{
		foreach ($context['ds_pending'] as $file)
		{
			echo '
		<div class="ds_panel ds_approval_row">
			<h3><a href="', $scripturl, '?action=downloads;sa=view;dl=', (int) $file['id_file'], '">', ds_h($file['name']), '</a></h3>
			<p>', ds_h(mb_substr(trim($file['description']), 0, 200)), '</p>
			<p class="ds_small">', ds_h($file['author']), ' &middot; ', ds_h($file['cat_name']), ' &middot; ', ds_h($file['size_text']), ' &middot; ', $file['date_text'], '</p>
			<form action="', $scripturl, '?action=admin;area=dsadmin;sa=approvals" method="post" class="ds_inline_form" accept-charset="', $context['character_set'], '">
				<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
				', ds_token_field('ds-admin'), '
				<input type="hidden" name="id_file" value="', (int) $file['id_file'], '" />
				<button type="submit" name="ds_approve" value="1" class="button ds_btn_primary">', $txt['ds_approve'], '</button>
				<input type="text" name="reason" placeholder="', $txt['ds_reject_reason'], '" />
				<button type="submit" name="ds_reject" value="1" class="button">', $txt['ds_reject'], '</button>
			</form>
		</div>';
		}
	}
	echo '
	</div>';
}

/**
 * Section 7: Reviews moderation.
 */
function template_ds_admin_reviews()
{
	global $context, $txt, $scripturl;

	echo '
	<div class="ds_container">
		<h2>', $txt['ds_adm_reviews'], '</h2>
		<table class="ds_table">
			<thead><tr><th>', $txt['ds_download'], '</th><th>', $txt['ds_rating'], '</th><th>', $txt['ds_review_body'], '</th><th>', $txt['ds_status'], '</th><th>', $txt['ds_actions'], '</th></tr></thead>
			<tbody>';
	foreach ($context['ds_reviews'] as $review)
	{
		echo '
			<tr>
				<td><a href="', $scripturl, '?action=downloads;sa=view;dl=', (int) $review['id_file'], '">', ds_h($review['file_name']), '</a><br /><span class="ds_small">', ds_h($review['member_name']), '</span></td>
				<td>', (int) $review['rating'], '/5</td>
				<td>', ds_h(!empty($review['title']) ? $review['title'] . ': ' : ''), ds_h(mb_substr(trim($review['body']), 0, 120)), '</td>
				<td>', empty($review['approved']) ? '<span class="ds_badge ds_badge_warn">' . $txt['ds_status_pending'] . '</span>' : '<span class="ds_badge ds_badge_ok">' . $txt['ds_status_approved'] . '</span>', '</td>
				<td>
					<form action="', $scripturl, '?action=admin;area=dsadmin;sa=reviews" method="post" class="ds_inline_form" accept-charset="', $context['character_set'], '">
						<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
						', ds_token_field('ds-admin'), '
						<input type="hidden" name="id_review" value="', (int) $review['id_review'], '" />';
		if (empty($review['approved']))
			echo '
						<button type="submit" name="ds_review_action" value="approve" class="linkbutton">', $txt['ds_approve'], '</button>';
		echo '
						<button type="submit" name="ds_review_action" value="delete" class="linkbutton ds_confirm" data-confirm="', $txt['ds_confirm_delete'], '">', $txt['ds_delete'], '</button>
					</form>
				</td>
			</tr>';
	}
	echo '
			</tbody>
		</table>
	</div>';
}

/**
 * Section 8: Comments moderation.
 */
function template_ds_admin_comments()
{
	global $context, $txt, $scripturl;

	echo '
	<div class="ds_container">
		<h2>', $txt['ds_adm_comments'], '</h2>
		<table class="ds_table">
			<thead><tr><th>', $txt['ds_download'], '</th><th>', $txt['ds_comment'], '</th><th>', $txt['ds_status'], '</th><th>', $txt['ds_actions'], '</th></tr></thead>
			<tbody>';
	foreach ($context['ds_comments'] as $comment)
	{
		echo '
			<tr>
				<td><a href="', $scripturl, '?action=downloads;sa=view;dl=', (int) $comment['id_file'], '">', ds_h($comment['file_name']), '</a><br /><span class="ds_small">', ds_h($comment['member_name']), '</span></td>
				<td>', ds_h(mb_substr(trim($comment['body']), 0, 160)), '</td>
				<td>', empty($comment['approved']) ? '<span class="ds_badge ds_badge_warn">' . $txt['ds_status_pending'] . '</span>' : '<span class="ds_badge ds_badge_ok">' . $txt['ds_status_approved'] . '</span>', '</td>
				<td>
					<form action="', $scripturl, '?action=admin;area=dsadmin;sa=comments" method="post" class="ds_inline_form" accept-charset="', $context['character_set'], '">
						<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
						', ds_token_field('ds-admin'), '
						<input type="hidden" name="id_comment" value="', (int) $comment['id_comment'], '" />';
		if (empty($comment['approved']))
			echo '
						<button type="submit" name="ds_comment_action" value="approve" class="linkbutton">', $txt['ds_approve'], '</button>';
		echo '
						<button type="submit" name="ds_comment_action" value="delete" class="linkbutton ds_confirm" data-confirm="', $txt['ds_confirm_delete'], '">', $txt['ds_delete'], '</button>
					</form>
				</td>
			</tr>';
	}
	echo '
			</tbody>
		</table>
	</div>';
}

/**
 * Section 9: Reports.
 */
function template_ds_admin_reports()
{
	global $context, $txt, $scripturl;

	echo '
	<div class="ds_container">
		<h2>', $txt['ds_adm_reports'], '</h2>
		<table class="ds_table">
			<thead><tr><th>', $txt['ds_report_type'], '</th><th>', $txt['ds_download'], '</th><th>', $txt['ds_report_details'], '</th><th>', $txt['ds_status'], '</th><th>', $txt['ds_actions'], '</th></tr></thead>
			<tbody>';
	foreach ($context['ds_reports'] as $report)
	{
		echo '
			<tr>
				<td>', $txt['ds_report_' . $report['report_type']], '</td>
				<td>', !empty($report['id_file']) ? '<a href="' . $scripturl . '?action=downloads;sa=view;dl=' . (int) $report['id_file'] . '">' . ds_h($report['file_name']) . '</a>' : '-', '</td>
				<td>', ds_h(mb_substr(trim($report['body']), 0, 160)), '<br /><span class="ds_small">', ds_h($report['member_name']), ' &middot; ', $report['date_text'], '</span></td>
				<td>', $report['status'] === 'open' ? '<span class="ds_badge ds_badge_warn">' . $txt['ds_report_open'] . '</span>' : '<span class="ds_badge ds_badge_ok">' . $txt['ds_report_resolved'] . '</span>', '</td>
				<td>
					<form action="', $scripturl, '?action=admin;area=dsadmin;sa=reports" method="post" class="ds_inline_form" accept-charset="', $context['character_set'], '">
						<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
						', ds_token_field('ds-admin'), '
						<input type="hidden" name="id_report" value="', (int) $report['id_report'], '" />';
		if ($report['status'] === 'open')
		{
			echo '
						<button type="submit" name="ds_report_action" value="dismiss" class="linkbutton">', $txt['ds_resolve'], '</button>';
			if (!empty($report['id_file']))
				echo '
						<button type="submit" name="ds_report_action" value="disable_file" class="linkbutton">', $txt['ds_disable'], '</button>
						<button type="submit" name="ds_report_action" value="delete_file" class="linkbutton ds_confirm" data-confirm="', $txt['ds_confirm_delete'], '">', $txt['ds_delete_file'], '</button>';
		}
		echo '
						<button type="submit" name="ds_report_action" value="purge" class="linkbutton ds_confirm" data-confirm="', $txt['ds_confirm_delete'], '">', $txt['ds_purge'], '</button>
					</form>
				</td>
			</tr>';
	}
	echo '
			</tbody>
		</table>
	</div>';
}

/**
 * Section 10: Statistics.
 */
function template_ds_admin_stats()
{
	global $context, $txt, $scripturl;

	$stats = $context['ds_stats'];

	echo '
	<div class="ds_container">
		<h2>', $txt['ds_adm_stats'], '</h2>
		<div class="ds_stats_grid">
			<div class="ds_stat_box"><strong>', (int) $stats['files'], '</strong><span>', $txt['ds_stat_files'], '</span></div>
			<div class="ds_stat_box"><strong>', (int) $stats['categories'], '</strong><span>', $txt['ds_stat_categories'], '</span></div>
			<div class="ds_stat_box"><strong>', (int) $stats['versions'], '</strong><span>', $txt['ds_stat_versions'], '</span></div>
			<div class="ds_stat_box"><strong>', (int) $stats['downloads'], '</strong><span>', $txt['ds_stat_downloads'], '</span></div>
			<div class="ds_stat_box"><strong>', (int) $stats['pending'], '</strong><span>', $txt['ds_stat_pending'], '</span></div>
			<div class="ds_stat_box"><strong>', (int) $stats['reports'], '</strong><span>', $txt['ds_stat_reports'], '</span></div>
		</div>

		<div class="ds_two_col">
			<div class="ds_panel">
				<h3>', $txt['ds_daily_downloads'], '</h3>
				<div class="ds_chart">';
	foreach ($context['ds_daily'] as $point)
		echo '
					<div class="ds_chart_row" title="', $point['label'], ': ', (int) $point['value'], '">
						<span class="ds_chart_label">', ds_h($point['label']), '</span>
						<span class="ds_chart_bar"><span class="ds_chart_fill" style="width: ', (int) $point['percent'], '%"></span></span>
						<span class="ds_chart_value">', (int) $point['value'], '</span>
					</div>';
	echo '
				</div>
			</div>
			<div class="ds_panel">
				<h3>', $txt['ds_monthly_downloads'], '</h3>
				<div class="ds_chart">';
	foreach ($context['ds_monthly'] as $point)
		echo '
					<div class="ds_chart_row" title="', $point['label'], ': ', (int) $point['value'], '">
						<span class="ds_chart_label">', ds_h($point['label']), '</span>
						<span class="ds_chart_bar"><span class="ds_chart_fill" style="width: ', (int) $point['percent'], '%"></span></span>
						<span class="ds_chart_value">', (int) $point['value'], '</span>
					</div>';
	echo '
				</div>
			</div>
		</div>

		<div class="ds_two_col">
			<div class="ds_panel">
				<h3>', $txt['ds_most_downloaded'], '</h3>
				<ul class="ds_list">';
	foreach ($context['ds_top'] as $file)
		echo '
					<li class="ds_list_row"><a class="ds_list_title" href="', $scripturl, '?action=downloads;sa=view;dl=', (int) $file['id_file'], '">', ds_h($file['name']), '</a><span class="ds_list_meta">&#11015; ', (int) $file['downloads'], '</span></li>';
	echo '
				</ul>
			</div>
			<div class="ds_panel">
				<h3>', $txt['ds_recently_added'], '</h3>
				<ul class="ds_list">';
	foreach ($context['ds_recent'] as $file)
		echo '
					<li class="ds_list_row"><a class="ds_list_title" href="', $scripturl, '?action=downloads;sa=view;dl=', (int) $file['id_file'], '">', ds_h($file['name']), '</a><span class="ds_list_meta">', $file['date_text'], '</span></li>';
	echo '
				</ul>
			</div>
		</div>
	</div>';
}

/**
 * Section 11: Activity logs.
 */
function template_ds_admin_logs()
{
	global $context, $txt, $scripturl;

	$filter = $context['ds_log_filter'];

	echo '
	<div class="ds_container">
		<h2>', $txt['ds_adm_logs'], '</h2>
		<form action="', $scripturl, '?action=admin;area=dsadmin;sa=logs" method="post" class="ds_filterbar" accept-charset="', $context['character_set'], '">
			<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
			<input type="text" name="laction" placeholder="', $txt['ds_log_action_filter'], '" value="', ds_h($filter['action']), '" />
			<input type="text" name="lsearch" placeholder="', $txt['ds_log_search'], '" value="', ds_h($filter['search']), '" />
			<button type="submit" class="button">', $txt['ds_filter'], '</button>
		</form>

		<table class="ds_table">
			<thead><tr><th>', $txt['ds_log_time'], '</th><th>', $txt['ds_log_action'], '</th><th>', $txt['ds_log_member'], '</th><th>', $txt['ds_log_details'], '</th></tr></thead>
			<tbody>';
	foreach ($context['ds_logs'] as $log)
		echo '
			<tr>
				<td>', $log['date_text'], '</td>
				<td><span class="ds_badge">', ds_h($log['action']), '</span></td>
				<td>', ds_h($log['member_name']), '</td>
				<td>', ds_h(mb_substr(trim($log['details']), 0, 200)), '</td>
			</tr>';
	echo '
			</tbody>
		</table>
		<div class="ds_pagination">', $context['ds_pagination'], '</div>
	</div>';
}

/**
 * Section 12: Permissions overview.
 */
function template_ds_admin_permissions()
{
	global $context, $txt, $scripturl;

	echo '
	<div class="ds_container">
		<h2>', $txt['ds_adm_permissions'], '</h2>
		<div class="ds_panel">
			<p>', $txt['ds_permissions_intro'], '</p>
			<ul class="ds_perm_list">';
	foreach (array(
		'download_view', 'download_submit', 'download_rate', 'download_comment',
		'download_report', 'download_moderate', 'download_manage',
	) as $perm)
		echo '
				<li><code>', $perm, '</code> - ', $txt['permissionname_' . $perm], '</li>';
	echo '
			</ul>
			<p><a class="button ds_btn_primary" href="', $context['ds_permissions_url'], '">', $txt['ds_edit_permissions'], '</a></p>
		</div>

		<h3>', $txt['ds_category_permissions'], '</h3>
		<table class="ds_table">
			<thead><tr><th>', $txt['ds_category'], '</th><th>', $txt['ds_visible_groups'], '</th><th>', $txt['ds_upload_groups'], '</th></tr></thead>
			<tbody>';
	foreach ($context['ds_categories'] as $cat)
	{
		echo '
			<tr>
				<td>', ds_h($cat['name']), '</td>
				<td>', ds_h(ds_group_names($cat['groups_view'])), '</td>
				<td>', ds_h(ds_group_names($cat['groups_upload'])), '</td>
			</tr>';
	}
	echo '
			</tbody>
		</table>
	</div>';
}

/**
 * Human readable membergroup list for a category.
 *
 * @param string $list
 * @return string
 */
function ds_group_names($list)
{
	global $context, $txt;

	if (trim((string) $list) === '')
		return $txt['ds_all_groups'];

	static $names = null;
	if ($names === null)
	{
		$names = array();
		foreach ($context['ds_membergroups_raw'] as $group)
			$names[$group['id_group']] = $group['group_name'];
	}

	$out = array();
	foreach (ds_group_list($list) as $id)
		$out[] = isset($names[$id]) ? $names[$id] : '#' . $id;

	return implode(', ', $out);
}

/**
 * Section 13: Settings.
 */
function template_ds_admin_settings()
{
	global $context, $txt, $scripturl, $modSettings;

	$s = $context['ds_settings'];

	echo '
	<div class="ds_container ds_narrow">
		<h2>', $txt['ds_adm_settings'], '</h2>';

	if (isset($_GET['saved']))
		echo '
		<div class="ds_notice">', $txt['ds_settings_saved'], '</div>';

	echo '
		<form action="', $scripturl, '?action=admin;area=dsadmin;sa=settings" method="post" class="ds_panel" accept-charset="', $context['character_set'], '">
			<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '" />
			', ds_token_field('ds-admin'), '

			<label class="ds_check_label"><input type="checkbox" name="ds_enabled" value="1"', !empty($s['enabled']) ? ' checked' : '', ' /> ', $txt['ds_enable_system'], '</label>
			<label class="ds_check_label"><input type="checkbox" name="ds_approval_required" value="1"', !empty($s['approval_required']) ? ' checked' : '', ' /> ', $txt['ds_enable_approval'], '</label>
			<label class="ds_check_label"><input type="checkbox" name="ds_reviews_enabled" value="1"', !empty($s['reviews_enabled']) ? ' checked' : '', ' /> ', $txt['ds_enable_reviews'], '</label>
			<label class="ds_check_label"><input type="checkbox" name="ds_reviews_approval" value="1"', !empty($s['reviews_approval']) ? ' checked' : '', ' /> ', $txt['ds_enable_reviews_approval'], '</label>
			<label class="ds_check_label"><input type="checkbox" name="ds_comments_enabled" value="1"', !empty($s['comments_enabled']) ? ' checked' : '', ' /> ', $txt['ds_enable_comments'], '</label>
			<label class="ds_check_label"><input type="checkbox" name="ds_comments_approval" value="1"', !empty($s['comments_approval']) ? ' checked' : '', ' /> ', $txt['ds_enable_comments_approval'], '</label>
			<label class="ds_check_label"><input type="checkbox" name="ds_keep_old_versions" value="1"', !empty($s['keep_old_versions']) ? ' checked' : '', ' /> ', $txt['ds_enable_old_versions'], '</label>

			<label>', $txt['ds_max_size'], '<input type="number" name="ds_max_filesize" min="1024" step="1024" value="', (int) $s['max_filesize'], '" /> <span class="ds_small">', $txt['ds_max_size_hint'], '</span></label>
			<label>', $txt['ds_allowed_types'], '<input type="text" name="ds_allowed_ext" value="', ds_h($s['allowed_ext']), '" /></label>
			<label>', $txt['ds_files_per_page'], '<input type="number" name="ds_files_per_page" min="5" max="100" value="', (int) $s['files_per_page'], '" /></label>
			<label>', $txt['ds_rate_limit'], '<input type="number" name="ds_dl_rate_limit" min="0" value="', (int) $s['dl_rate_limit'], '" /> <span class="ds_small">', $txt['ds_rate_limit_hint'], '</span></label>
			<label>', $txt['ds_dedupe_window'], '<input type="number" name="ds_dedupe_window" min="60" value="', (int) $s['dedupe_window'], '" /> <span class="ds_small">', $txt['ds_dedupe_hint'], '</span></label>
			<label>', $txt['ds_storage_path'], ' <span class="ds_small">(', $context['ds_storage_writable'] ? $txt['ds_storage_ok'] : $txt['ds_storage_fail'], '; ', $txt['ds_current'], ': ', ds_h($context['ds_storage_default']), ')</span><input type="text" name="ds_storage_path" value="', ds_h($s['storage_path']), '" placeholder="', ds_h($context['ds_storage_default']), '" /></label>
			<label>', $txt['ds_malware_scanner'], '<input type="text" name="ds_malware_scanner" value="', ds_h($s['malware_scanner']), '" placeholder="/usr/bin/clamscan" /> <span class="ds_small">', $txt['ds_malware_hint'], '</span></label>
			<label>', $txt['ds_homepage_announcement'], '<textarea name="ds_homepage_announcement" rows="2">', ds_h($s['homepage_announcement']), '</textarea></label>

			<button type="submit" name="ds_settings_save" value="1" class="button ds_btn_primary">', $txt['ds_save'], '</button>
		</form>
	</div>';
}

/**
 * Section 14: About.
 */
function template_ds_admin_about()
{
	global $context, $txt;

	echo '
	<div class="ds_container ds_narrow">
		<h2>', $txt['ds_adm_about'], '</h2>
		<div class="ds_panel">
			<h3>Download System</h3>
			<ul class="ds_facts">
				<li><span>', $txt['ds_about_version'], ':</span> ', ds_h($context['ds_about_version']), '</li>
				<li><span>', $txt['ds_about_developer'], ':</span> Rumpa</li>
				<li><span>', $txt['ds_about_website'], ':</span> <a href="https://abruar.online/abruar" target="_blank" rel="noopener">https://abruar.online/abruar</a></li>
				<li><span>', $txt['ds_about_platform'], ':</span> SMF 2.1.8</li>
				<li><span>', $txt['ds_about_architecture'], ':</span> ', $txt['ds_about_hooks'], '</li>
			</ul>
			<p>', $txt['ds_about_copy'], ' &copy; Rumpa</p>
		</div>
	</div>';
}
