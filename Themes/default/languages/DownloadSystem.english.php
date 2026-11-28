<?php

/**
 * Download System - English language strings.
 *
 * @package DownloadSystem
 * @version 1.0.0
 * @author Rumpa
 * @copyright Rumpa
 * @website https://abruar.online/abruar
 */

if (!defined('SMF'))
	die('Hacking attempt...');

// General / menu.
$txt['ds_menu'] = 'Downloads';
$txt['ds_admin_section'] = 'Download System';
$txt['ds_admin_title'] = 'Download Center';
$txt['ds_member_menu'] = 'My Dashboard';
$txt['ds_submit'] = 'Submit a Download';

// Homepage.
$txt['ds_home_welcome'] = 'Welcome to the Download Center';
$txt['ds_featured'] = 'Featured Downloads';
$txt['ds_latest'] = 'Latest Downloads';
$txt['ds_popular'] = 'Popular Downloads';
$txt['ds_most_downloaded'] = 'Most Downloaded';
$txt['ds_recently_updated'] = 'Recently Updated';
$txt['ds_recently_added'] = 'Recently Added';
$txt['ds_categories'] = 'Categories';
$txt['ds_subcategories'] = 'Subcategories';
$txt['ds_stats_title'] = 'Download Statistics';
$txt['ds_stat_files'] = 'Total Files';
$txt['ds_stat_categories'] = 'Categories';
$txt['ds_stat_versions'] = 'File Versions';
$txt['ds_stat_downloads'] = 'Total Downloads';
$txt['ds_stat_reviews'] = 'Reviews';
$txt['ds_stat_pending'] = 'Pending Submissions';
$txt['ds_stat_reports'] = 'Open Reports';
$txt['ds_stat_unapp_reviews'] = 'Reviews Awaiting Approval';
$txt['ds_stat_unapp_comments'] = 'Comments Awaiting Approval';
$txt['ds_daily_downloads'] = 'Downloads (Last 14 Days)';
$txt['ds_monthly_downloads'] = 'Downloads (Last 12 Months)';
$txt['ds_homepage_announcement'] = 'Announcement';

// File cards and details.
$txt['ds_file'] = 'File';
$txt['ds_file_name'] = 'File Name';
$txt['ds_file_size'] = 'File Size';
$txt['ds_file_type'] = 'File Type';
$txt['ds_details'] = 'Details';
$txt['ds_description'] = 'Description';
$txt['ds_category'] = 'Category';
$txt['ds_all_categories'] = 'All Categories';
$txt['ds_author'] = 'Author';
$txt['ds_version'] = 'Version';
$txt['ds_upload_date'] = 'Uploaded';
$txt['ds_updated_date'] = 'Last Updated';
$txt['ds_release_date'] = 'Release Date';
$txt['ds_downloads_word'] = 'Downloads';
$txt['ds_reviews_word'] = 'Reviews';
$txt['ds_comments_word'] = 'Comments';
$txt['ds_files_word'] = 'Files';
$txt['ds_rating'] = 'Rating';
$txt['ds_requirements'] = 'Minimum Requirements';
$txt['ds_compatibility'] = 'Compatibility';
$txt['ds_license'] = 'License';
$txt['ds_changelog'] = 'Changelog';
$txt['ds_screenshots'] = 'Screenshots';
$txt['ds_related'] = 'Related Downloads';
$txt['ds_download'] = 'Download';
$txt['ds_download_now'] = 'Download Now';
$txt['ds_view_download'] = 'View';
$txt['ds_version_select_hint'] = 'Choose the version you want to download.';
$txt['ds_no_version_available'] = 'No downloadable version is currently available.';
$txt['ds_old_version_warning'] = 'You are about to download an older version of this file.';
$txt['ds_version_history'] = 'Version History';
$txt['ds_latest_version'] = 'Latest';
$txt['ds_release'] = 'Release';
$txt['ds_version_file'] = 'Version File';
$txt['ds_resolve'] = 'Resolve';
$txt['ds_release_notes'] = 'Release Notes';
$txt['ds_new_version'] = 'New Version';
$txt['ds_status'] = 'Status';
$txt['ds_status_approved'] = 'Approved';
$txt['ds_status_pending'] = 'Pending';
$txt['ds_status_rejected'] = 'Rejected';
$txt['ds_disabled_word'] = 'Disabled';
$txt['ds_featured'] = 'Featured';
$txt['ds_current'] = 'Current';

// Search and filters.
$txt['ds_search'] = 'Search Downloads';
$txt['ds_search_name'] = 'File name';
$txt['ds_search_desc'] = 'Description';
$txt['ds_search_author'] = 'Author';
$txt['ds_search_category'] = 'Category';
$txt['ds_search_version'] = 'Version';
$txt['ds_search_placeholder'] = 'Search the download center...';
$txt['ds_filter'] = 'Filter';
$txt['ds_sort'] = 'Sort by';
$txt['ds_sort_newest'] = 'Newest';
$txt['ds_sort_downloads'] = 'Most Downloaded';
$txt['ds_sort_updated'] = 'Recently Updated';
$txt['ds_sort_name'] = 'Alphabetical';
$txt['ds_sort_rating'] = 'Highest Rated';
$txt['ds_results'] = 'Search Results';
$txt['ds_no_results'] = 'No downloads matched your search.';
$txt['ds_all_statuses'] = 'All statuses';

// Submit / edit forms.
$txt['ds_upload'] = 'Upload File';
$txt['ds_create'] = 'Create';
$txt['ds_edit'] = 'Edit';
$txt['ds_save'] = 'Save';
$txt['ds_delete'] = 'Delete';
$txt['ds_approve'] = 'Approve';
$txt['ds_reject'] = 'Reject';
$txt['ds_reject_reason'] = 'Reason for rejection';
$txt['ds_enable'] = 'Enable';
$txt['ds_disable'] = 'Disable downloads';
$txt['ds_feature'] = 'Feature';
$txt['ds_purge'] = 'Delete permanently';
$txt['ds_parent_category'] = 'Parent Category';
$txt['ds_no_parent'] = '(no parent - top level category)';
$txt['ds_category_name'] = 'Category Name';
$txt['ds_create_category'] = 'Create Category';
$txt['ds_edit_category'] = 'Edit Category';
$txt['ds_category_icon'] = 'Category Icon';
$txt['ds_icon_hint'] = 'PNG, GIF, JPG or WebP image, maximum 512 KB.';
$txt['ds_order'] = 'Position';
$txt['ds_visible_groups'] = 'Visible To';
$txt['ds_upload_groups'] = 'Who Can Upload';
$txt['ds_groups_hint'] = 'Hold Ctrl (or Cmd) to select multiple groups. Leave empty to allow everyone.';
$txt['ds_confirm_cat_delete'] = 'Delete this category? Categories containing files or subcategories cannot be deleted.';
$txt['ds_new_version_hint'] = 'Leave empty to keep the current version. Entering a version number stores the current file in the version history and creates a new release.';
$txt['ds_new_version_hint_admin'] = 'Previous versions are kept in the version history and can remain downloadable.';
$txt['ds_replace_hint'] = 'Select a file to replace the current version binary. The previous binary is preserved in the version history.';
$txt['ds_release_new_version'] = 'Publish a New Version';
$txt['ds_remove_thumb'] = 'Remove current thumbnail';
$txt['ds_screenshots_hint'] = 'Optional extra images shown on the details page.';
$txt['ds_submitted_pending'] = 'Your submission has been received and is awaiting moderator approval.';
$txt['ds_downloads_disabled'] = 'Downloads are currently disabled for this file.';

// Member dashboard.
$txt['ds_my_uploads'] = 'My Uploads';
$txt['ds_download_history'] = 'Download History';
$txt['ds_favorites'] = 'Saved Downloads';
$txt['ds_my_reviews'] = 'My Reviews';
$txt['ds_favorite'] = 'Save';
$txt['ds_unfavorite'] = 'Saved';
$txt['ds_no_files'] = 'No downloads found.';
$txt['ds_no_favorites'] = 'You have not saved any downloads yet.';
$txt['ds_no_history'] = 'You have not downloaded anything yet.';
$txt['ds_no_reviews'] = 'You have not written any reviews yet.';
$txt['ds_no_comments'] = 'No comments yet.';
$txt['ds_no_pending'] = 'No pending submissions.';
$txt['ds_no_categories'] = 'No categories have been created yet.';
$txt['ds_your_rating'] = 'Your rating';

// Reviews, comments, reports.
$txt['ds_write_review'] = 'Write a Review';
$txt['ds_review_title'] = 'Review Title';
$txt['ds_review_body'] = 'Your review';
$txt['ds_update_review'] = 'Update Review';
$txt['ds_helpful'] = 'Helpful';
$txt['ds_not_helpful'] = 'Not Helpful';
$txt['ds_write_comment'] = 'Write a Comment';
$txt['ds_comment_post'] = 'Post Comment';
$txt['ds_reply'] = 'Reply';
$txt['ds_comment'] = 'Comment';
$txt['ds_report'] = 'Report';
$txt['ds_report_open'] = 'Report';
$txt['ds_report_type'] = 'What is wrong?';
$txt['ds_report_details'] = 'Additional details';
$txt['ds_report_thanks'] = 'Thank you. Your report has been submitted and will be reviewed by a moderator.';
$txt['ds_report_download'] = 'Report a Download';
$txt['ds_report_resolved'] = 'Resolved';
$txt['ds_report_broken'] = 'Broken download';
$txt['ds_report_incorrect'] = 'Incorrect file';
$txt['ds_report_malware'] = 'Malware suspicion';
$txt['ds_report_copyright'] = 'Copyright concern';
$txt['ds_report_outdated'] = 'Outdated version';
$txt['ds_report_inappropriate'] = 'Inappropriate content';
$txt['ds_confirm_download'] = 'Start downloading this file?';
$txt['ds_confirm_delete'] = 'Are you sure you want to delete this item? This cannot be undone.';
$txt['ds_confirm_version_delete'] = 'Delete this version? The stored binary will be removed permanently.';

// Errors.
$txt['ds_disabled'] = 'The download center is currently disabled.';
$txt['ds_err_required'] = 'Please fill in all required fields.';
$txt['ds_err_no_cats'] = 'There is no category available to upload to yet.';
$txt['ds_err_no_file'] = 'Please select a file to upload.';
$txt['ds_err_empty_file'] = 'The uploaded file is empty.';
$txt['ds_err_too_large'] = 'The uploaded file exceeds the maximum allowed size.';
$txt['ds_err_bad_ext'] = 'This file type is not allowed.';
$txt['ds_err_bad_mime'] = 'The file content does not match an allowed file type.';
$txt['ds_err_malware'] = 'The uploaded file failed the malware scan and was rejected.';
$txt['ds_err_icon'] = 'The category icon must be a valid image (PNG, GIF, JPG or WebP).';
$txt['ds_err_no_storage'] = 'The configured storage directory does not exist or is not writable.';
$txt['ds_err_not_found'] = 'The requested download could not be found.';
$txt['ds_err_not_allowed'] = 'You are not allowed to perform this action.';
$txt['ds_err_login_required'] = 'You must be a registered member to perform this action.';
$txt['ds_err_bad_token'] = 'Your download link has expired. Please reload the page and try again.';
$txt['ds_err_rate_limited'] = 'You have reached the download limit for this hour. Please try again later.';
$txt['ds_err_old_version'] = 'Previous versions of this file are not available for download.';
$txt['ds_err_last_version'] = 'The last remaining version of a file cannot be deleted.';
$txt['ds_err_edit_window'] = 'You can only edit your own comment within one hour of posting it.';
$txt['ds_err_already_voted'] = 'You have already voted on this review.';
$txt['ds_err_rating_range'] = 'Ratings must be between 1 and 5 stars.';
$txt['ds_log_malware_found'] = 'Malware scanner blocked upload';
$txt['ds_already_installed'] = 'Download System is already installed.';

// Admin interface.
$txt['ds_adm_dash'] = 'Dashboard';
$txt['ds_adm_files'] = 'Downloads';
$txt['ds_adm_categories'] = 'Categories';
$txt['ds_adm_uploads'] = 'File Uploads';
$txt['ds_adm_versions'] = 'Version Management';
$txt['ds_adm_approvals'] = 'Pending Approvals';
$txt['ds_adm_reviews'] = 'Reviews';
$txt['ds_adm_comments'] = 'Comments';
$txt['ds_adm_reports'] = 'Reports';
$txt['ds_adm_stats'] = 'Statistics';
$txt['ds_adm_logs'] = 'Activity Logs';
$txt['ds_adm_permissions'] = 'Permissions';
$txt['ds_adm_settings'] = 'General Settings';
$txt['ds_adm_about'] = 'About';
$txt['ds_actions'] = 'Actions';
$txt['ds_delete_file'] = 'Delete File';
$txt['ds_confirm_delete_file'] = 'Delete this download and all of its versions, screenshots, reviews, comments and reports? This cannot be undone.';

// Admin: dashboard.
$txt['ds_adm_recent_files'] = 'Recently Uploaded Files';
$txt['ds_adm_latest_logs'] = 'Latest Activity';

// Admin: files / uploads / versions / approvals.
$txt['ds_dedupe_window'] = 'Download counter dedupe window (seconds)';
$txt['ds_dedupe_hint'] = 'Repeated downloads of the same file by the same visitor within this window are not counted again.';
$txt['ds_rate_limit'] = 'Hourly download limit per visitor';
$txt['ds_rate_limit_hint'] = 'Set to 0 for no limit. Applies per member (or per browser for guests).';
$txt['ds_malware_scanner'] = 'Malware scanner command (optional)';
$txt['ds_malware_hint'] = 'Absolute path of an executable virus scanner. The uploaded file path is appended as the last argument; a non-zero exit code rejects the file. Leave empty to disable.';
$txt['ds_storage_path'] = 'File storage directory';
$txt['ds_storage_path_hint'] = 'Absolute directory where uploaded files are stored. Defaults to a protected ds_files directory inside your forum root. Changing this does not move existing files.';
$txt['ds_storage_ok'] = 'The storage directory exists and is writable.';
$txt['ds_storage_fail'] = 'The storage directory does not exist or is not writable.';
$txt['ds_allowed_types'] = 'Allowed file extensions (comma separated)';
$txt['ds_max_size'] = 'Maximum file size (bytes)';
$txt['ds_max_size_hint'] = 'Cannot exceed the PHP post_max_size/upload_max_filesize limits.';
$txt['ds_files_per_page'] = 'Files per page';
$txt['ds_enable_system'] = 'Enable the download center';
$txt['ds_enable_approval'] = 'Require moderator approval for member submissions';
$txt['ds_enable_reviews'] = 'Enable reviews and ratings';
$txt['ds_enable_reviews_approval'] = 'Require moderator approval for reviews';
$txt['ds_enable_comments'] = 'Enable comments';
$txt['ds_enable_comments_approval'] = 'Require moderator approval for comments';
$txt['ds_enable_old_versions'] = 'Keep previous versions downloadable';
$txt['ds_settings_saved'] = 'Settings saved.';

// Admin: logs.
$txt['ds_log_time'] = 'Time';
$txt['ds_log_action'] = 'Action';
$txt['ds_log_member'] = 'Member';
$txt['ds_log_details'] = 'Details';
$txt['ds_log_action_filter'] = 'Filter by action...';
$txt['ds_log_search'] = 'Search details...';

// Admin: permissions.
$txt['ds_permissions_intro'] = 'The Download System registers the following membergroup permissions. Configure them in the standard SMF permission editor; file delivery always re-validates these permissions server-side before any byte leaves the server.';
$txt['ds_edit_permissions'] = 'Open the SMF Permission Editor';
$txt['ds_category_permissions'] = 'Category Access Overview';
$txt['ds_all_groups'] = 'Everyone';

// Admin: about.
$txt['ds_about_version'] = 'Version';
$txt['ds_about_developer'] = 'Developer';
$txt['ds_about_website'] = 'Website';
$txt['ds_about_platform'] = 'Platform';
$txt['ds_about_architecture'] = 'Architecture';
$txt['ds_about_hooks'] = 'Hook-based integration only: integrate_actions, integrate_menu_buttons, integrate_admin_areas, integrate_load_permissions, integrate_credits. No SMF core file is modified.';
$txt['ds_about_copy'] = 'Copyright';

// Admin: reports.
$txt['ds_report_status'] = 'Status';
$txt['ds_report_target'] = 'Reported Item';
$txt['ds_reporter'] = 'Reported By';
$txt['ds_resolve_report'] = 'Mark Resolved';
$txt['ds_reopen_report'] = 'Reopen';

// Size units (sprintf patterns).
$txt['ds_size_b'] = '%s B';
$txt['ds_size_kb'] = '%s KB';
$txt['ds_size_mb'] = '%s MB';
$txt['ds_size_gb'] = '%s GB';

// Membergroup labels.
$txt['ds_group_guests'] = 'Guests';
$txt['ds_group_regular'] = 'Regular Members';
$txt['ds_group_moderators'] = 'Moderators';
$txt['ds_group_admins'] = 'Administrators';

// Permissions.
$txt['permissiongroup_download_system'] = 'Download System';
$txt['permissionname_download_view'] = 'Browse and download files';
$txt['permissionhelp_download_view'] = 'Allows members to browse the download center and download files that are visible to them.';
$txt['permissionname_download_submit'] = 'Submit downloads';
$txt['permissionhelp_download_submit'] = 'Allows members to upload files. Depending on settings, submissions may require moderator approval.';
$txt['permissionname_download_rate'] = 'Rate and review downloads';
$txt['permissionhelp_download_rate'] = 'Allows members to write reviews and rate downloads with stars.';
$txt['permissionname_download_comment'] = 'Comment on downloads';
$txt['permissionhelp_download_comment'] = 'Allows members to post comments and replies on download pages.';
$txt['permissionname_download_report'] = 'Report downloads';
$txt['permissionhelp_download_report'] = 'Allows members to report broken downloads, malware suspicions, copyright concerns and other problems.';
$txt['permissionname_download_moderate'] = 'Moderate downloads';
$txt['permissionhelp_download_moderate'] = 'Allows members to approve or reject submissions, moderate reviews and comments, and resolve reports.';
$txt['permissionname_download_manage'] = 'Administer the download system';
$txt['permissionhelp_download_manage'] = 'Full administrative control over the download center, including categories, settings and activity logs.';
