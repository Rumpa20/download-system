<?php

/**
 * Delivery / die()-path scenarios executed as child processes because
 * ds_stream_file() and dsMedia() terminate the request with die().
 *
 * Usage: php scenario.php <scenario-name>
 * Prints RESULT:<json> as the last line of output.
 */

require __DIR__ . '/smf-mock.php';
require __DIR__ . '/helpers.php';

qa_reset();
loadLanguage('DownloadSystem');

$pkg = dirname(__DIR__);
require_once $pkg . '/Sources/DownloadSystem/DsSubs.php';
require_once $pkg . '/Sources/DownloadSystem/DsDownload.php';
require_once $pkg . '/Sources/DownloadSystem/DsFiles.php';
updateSettings(array('ds_storage_path' => getenv('QA_STORAGE') ?: ''));

$scenario = isset($argv[1]) ? $argv[1] : '';

/**
 * Seed: one category, one file with two versions. Returns [$file_row, $versions].
 */
function qa_seed_file($status = 'approved', $disabled = 0, $groups_view = '')
{
	global $qa_pdo, $db_prefix;
	$now = time();

	$qa_pdo->exec('INSERT INTO ' . $db_prefix . 'ds_categories (id_cat, id_parent, cat_order, name, description, icon, groups_view, groups_upload, file_count, created_at)
		VALUES (1, 0, 0, "Apps", "Apps desc", "", ' . $qa_pdo->quote($groups_view) . ', "", 1, ' . $now . ')');

	$payload1 = 'latest-version-payload-with-more-than-sixteen-bytes';
	$payload2 = 'old-version-payload-which-is-also-here';
	$bin1 = ds_storage_dir() . '/ds_' . str_repeat('a', 40) . '.bin';
	$bin2 = ds_storage_dir() . '/ds_' . str_repeat('b', 40) . '.bin';
	file_put_contents($bin1, $payload1);
	file_put_contents($bin2, $payload2);

	$qa_pdo->exec('INSERT INTO ' . $db_prefix . 'ds_files (id_file, id_cat, id_member, author_name, name, description, requirements, compatibility, license, filename, stored_name, filesize, mime_type, fileext, thumbnail, featured, status, disabled, downloads, rating_sum, num_reviews, num_comments, id_version_latest, created_at, updated_at)
		VALUES (10, 1, 3, "Plain Member", "QA App", "desc", "req", "compat", "MIT", "qa-app.zip", ' . $qa_pdo->quote($bin1 !== '' ? basename($bin1) : '') . ', ' . strlen($payload1) . ', "application/zip", "zip", "", 0, ' . $qa_pdo->quote($status) . ', ' . (int) $disabled . ', 0, 0, 0, 0, 1, ' . $now . ', ' . $now . ')');

	$qa_pdo->exec('INSERT INTO ' . $db_prefix . 'ds_versions (id_version, id_file, version, filename, stored_name, filesize, mime_type, fileext, notes, changelog, is_latest, downloads, released_at)
		VALUES (100, 10, "1.0", "qa-app-1.0.zip", ' . $qa_pdo->quote(basename($bin2)) . ', ' . strlen($payload2) . ', "application/zip", "zip", "old", "", 0, 0, ' . ($now - 9999) . ')');
	$qa_pdo->exec('INSERT INTO ' . $db_prefix . 'ds_versions (id_version, id_file, version, filename, stored_name, filesize, mime_type, fileext, notes, changelog, is_latest, downloads, released_at)
		VALUES (101, 10, "2.0", "qa-app-2.0.zip", ' . $qa_pdo->quote(basename($bin1)) . ', ' . strlen($payload1) . ', "application/zip", "zip", "new", "changelog text", 1, 0, ' . $now . ')');

	return array(
		'file' => array('id_file' => 10),
		'latest_bin' => basename($bin1),
		'old_bin' => basename($bin2),
	);
}

function qa_seed_token($id_file, $id_version, $id_member)
{
	global $qa_pdo, $db_prefix;
	$token = hash('sha256', random_bytes(32));
	$qa_pdo->exec('INSERT INTO ' . $db_prefix . "ds_tokens (token, id_file, id_version, id_member, created_at, expires_at, used)
		VALUES ('" . $token . "', " . (int) $id_file . ', ' . (int) $id_version . ', ' . (int) $id_member . ', ' . time() . ', ' . (time() + 900) . ', 0)');
	return $token;
}

function qa_result($data)
{
	echo "\nRESULT:" . json_encode($data) . "\n";
}

$Q = new QaCollector();

if (!in_array($scenario, array('fresh_install', 'duplicate_install', 'install_uninstall', '')))
{
	global $boarddir, $context, $modSettings;
	include $pkg . '/install.php';
}

switch ($scenario) {
	case 'deliver_ok':
		qa_set_user(3);
		qa_grant('download_view');
		qa_seed_file();
		$token = qa_seed_token(10, 101, 3);
		$_GET['dl'] = 10;
		$_REQUEST['token'] = $token;
		echo 'MARK';
		dsDeliver();
		break;

	case 'deliver_range':
		qa_set_user(3);
		qa_grant('download_view');
		qa_seed_file();
		$token = qa_seed_token(10, 101, 3);
		$_GET['dl'] = 10;
		$_REQUEST['token'] = $token;
		$_SERVER['HTTP_RANGE'] = 'bytes=2-5';
		echo 'MARK';
		dsDeliver();
		break;

	case 'deliver_bad_token':
		qa_set_user(3);
		qa_grant('download_view');
		qa_seed_file();
		$_GET['dl'] = 10;
		$_REQUEST['token'] = str_repeat('f', 64);
		try {
			dsDeliver();
			qa_result(array('ok' => false, 'error' => 'no fatal thrown'));
		} catch (DsFatalError $e) {
			qa_result(array('ok' => $e->lang_key === 'ds_err_bad_token', 'key' => $e->lang_key));
		}
		break;

	case 'deliver_no_permission':
		qa_set_user(0);
		qa_revoke('download_view');
		qa_seed_file();
		$_GET['dl'] = 10;
		$_REQUEST['token'] = str_repeat('a', 64);
		try {
			dsDeliver();
			qa_result(array('ok' => false, 'error' => 'no fatal thrown'));
		} catch (DsFatalError $e) {
			qa_result(array('ok' => in_array($e->lang_key, array('ds_err_not_allowed', 'ds_err_bad_token')), 'key' => $e->lang_key));
		}
		break;

	case 'deliver_old_version_locked':
		qa_set_user(3);
		qa_grant('download_view');
		qa_seed_file();
		updateSettings(array('ds_keep_old_versions' => '0'));
		$token = qa_seed_token(10, 100, 3);
		$_GET['dl'] = 10;
		$_GET['v'] = 100;
		$_REQUEST['token'] = $token;
		try {
			dsDeliver();
			qa_result(array('ok' => false, 'error' => 'no fatal thrown'));
		} catch (DsFatalError $e) {
			qa_result(array('ok' => $e->lang_key === 'ds_err_old_version', 'key' => $e->lang_key));
		}
		break;

	case 'deliver_old_version_allowed':
		qa_set_user(3);
		qa_grant('download_view');
		qa_seed_file();
		updateSettings(array('ds_keep_old_versions' => '1'));
		$token = qa_seed_token(10, 100, 3);
		$_GET['dl'] = 10;
		$_GET['v'] = 100;
		$_REQUEST['token'] = $token;
		echo 'MARK';
		dsDeliver();
		break;

	case 'deliver_pending_file_denied':
		qa_set_user(4);
		qa_grant('download_view');
		qa_seed_file('pending');
		$token = qa_seed_token(10, 101, 4);
		$_GET['dl'] = 10;
		$_REQUEST['token'] = $token;
		try {
			dsDeliver();
			qa_result(array('ok' => false, 'error' => 'no fatal thrown'));
		} catch (DsFatalError $e) {
			qa_result(array('ok' => in_array($e->lang_key, array('ds_err_not_allowed', 'ds_err_bad_token')), 'key' => $e->lang_key));
		}
		break;

	case 'deliver_pending_owner_ok':
		qa_set_user(3);
		qa_grant('download_view');
		qa_seed_file('pending');
		$token = qa_seed_token(10, 101, 3);
		$_GET['dl'] = 10;
		$_REQUEST['token'] = $token;
		echo 'MARK';
		dsDeliver();
		break;

	case 'deliver_rate_limited':
		qa_set_user(3);
		qa_grant('download_view');
		qa_seed_file();
		updateSettings(array('ds_dl_rate_limit' => '1'));
		ds_check_rate('download');
		$token = qa_seed_token(10, 101, 3);
		$_GET['dl'] = 10;
		$_REQUEST['token'] = $token;
		try {
			dsDeliver();
			qa_result(array('ok' => false, 'error' => 'no fatal thrown'));
		} catch (DsFatalError $e) {
			qa_result(array('ok' => $e->lang_key === 'ds_err_rate_limited', 'key' => $e->lang_key));
		}
		break;

	case 'deliver_missing_file':
		qa_set_user(3);
		qa_grant('download_view');
		qa_seed_file();
		unlink(ds_storage_dir() . '/ds_' . str_repeat('a', 40) . '.bin');
		$token = qa_seed_token(10, 101, 3);
		$_GET['dl'] = 10;
		$_REQUEST['token'] = $token;
		try {
			dsDeliver();
			qa_result(array('ok' => false, 'error' => 'no fatal thrown'));
		} catch (DsFatalError $e) {
			qa_result(array('ok' => $e->lang_key === 'ds_err_missing', 'key' => $e->lang_key));
		}
		break;

	case 'deliver_group_restricted_denied':
		qa_set_user(3, array(0));
		qa_grant('download_view');
		qa_seed_file('approved', 0, '5');
		$token = qa_seed_token(10, 101, 3);
		$_GET['dl'] = 10;
		$_REQUEST['token'] = $token;
		try {
			dsDeliver();
			qa_result(array('ok' => false, 'error' => 'no fatal thrown'));
		} catch (DsFatalError $e) {
			qa_result(array('ok' => in_array($e->lang_key, array('ds_err_not_allowed', 'ds_err_bad_token')), 'key' => $e->lang_key));
		}
		break;

	case 'deliver_group_restricted_ok':
		qa_set_user(4, array(5));
		qa_grant('download_view');
		qa_seed_file('approved', 0, '5');
		$token = qa_seed_token(10, 101, 4);
		$_GET['dl'] = 10;
		$_REQUEST['token'] = $token;
		echo 'MARK';
		dsDeliver();
		break;

	case 'deliver_token_not_reusable':
		qa_set_user(3);
		qa_grant('download_view');
		qa_seed_file();
		// Token already consumed by a previous delivery: replay must fail.
		$token = qa_seed_token(10, 101, 3);
		global $qa_pdo, $db_prefix;
		$qa_pdo->exec("UPDATE " . $db_prefix . "ds_tokens SET used = 1 WHERE token = '" . $token . "'");
		$_GET['dl'] = 10;
		$_REQUEST['token'] = $token;
		try {
			dsDeliver();
			qa_result(array('ok' => false, 'error' => 'no fatal thrown'));
		} catch (DsFatalError $e) {
			qa_result(array('ok' => $e->lang_key === 'ds_err_bad_token', 'key' => $e->lang_key));
		}
		break;

	case 'media_ok':
		qa_set_user(3);
		qa_grant('download_view');
		qa_seed_file();
		$bin = ds_storage_dir() . '/ds_' . str_repeat('c', 40) . '.bin';
		file_put_contents($bin, 'PNGDATA');
		$qa_pdo2 = null;
		global $qa_pdo, $db_prefix;
		$qa_pdo->exec('INSERT INTO ' . $db_prefix . 'ds_screenshots (id_shot, id_file, id_version, stored_name, mime_type, width, height, created_at)
			VALUES (7, 10, 101, "' . basename($bin) . '", "image/png", 4, 4, ' . time() . ')');
		$_GET['dl'] = 10;
		$_GET['shot'] = 7;
		echo 'MARK';
		dsMedia();
		break;

	case 'install_uninstall':
		qa_set_user(1);
		qa_grant('download_view');
		global $modSettings, $boarddir, $context;
		$pkg = dirname(__DIR__);
		include $pkg . '/install.php';
		$installed1 = qa_result(array('ok' => true, 'phase' => 'installed'));
		include $pkg . '/uninstall.php';
		$tables_left = 0;
		$stmt = $qa_pdo->query('SELECT name FROM sqlite_master WHERE type = "table" AND name LIKE "smf_ds_%"');
		$tables_left = count($stmt->fetchAll(PDO::FETCH_ASSOC));
		$stmt = $qa_pdo->query('SELECT COUNT(*) FROM ' . $db_prefix . "settings WHERE variable LIKE 'ds%'");
		$settings_left = (int) $stmt->fetchColumn();
		qa_result(array('ok' => $tables_left === 0 && $settings_left === 0, 'tables_left' => $tables_left, 'settings_left' => $settings_left));
		break;

	case 'duplicate_install':
		global $boarddir, $context;
		$pkg = dirname(__DIR__);
		include $pkg . '/install.php';
		$first_ok = !empty($context['ds_storage_ok']);
		$message = '';
		include $pkg . '/install.php';
		$message = isset($context['ds_install_message']) ? $context['ds_install_message'] : '';
		qa_result(array('ok' => $first_ok && $message !== '', 'message' => $message));
		break;

	case 'fresh_install':
		global $boarddir, $context;
		$pkg = dirname(__DIR__);
		include $pkg . '/install.php';
		$tables = array();
		$stmt = $qa_pdo->query('SELECT name FROM sqlite_master WHERE type = "table" AND name LIKE "smf_ds_%"');
		foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row)
			$tables[] = $row['name'];
		$perm_count = (int) $qa_pdo->query('SELECT COUNT(*) FROM ' . $db_prefix . 'permissions')->fetchColumn();
		$storage = !empty($modSettings['ds_storage_path']) ? $modSettings['ds_storage_path'] : $boarddir . '/ds_files';
		qa_result(array(
			'ok' => count($tables) === 13 && $perm_count === 8 && is_dir($storage) && file_exists($storage . '/.htaccess') && !empty($modSettings['ds_version']),
			'tables' => count($tables),
			'permissions' => $perm_count,
			'storage' => is_dir($storage),
			'htaccess' => file_exists($storage . '/.htaccess'),
			'version' => isset($modSettings['ds_version']) ? $modSettings['ds_version'] : '',
		));
		break;

	default:
		qa_result(array('ok' => false, 'error' => 'unknown scenario ' . $scenario));
}
