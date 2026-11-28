<?php

/**
 * Download System 1.0.0 - QA test suite (main process).
 *
 * Executes the real, unmodified mod code against an in-memory SQLite mock of
 * the SMF 2.1.8 environment. Delivery paths that terminate with die() run in
 * child processes via scenario.php.
 *
 * Run: php qa/run_tests.php  (from the repository root)
 */

error_reporting(E_ALL & ~E_DEPRECATED);
require __DIR__ . '/smf-mock.php';
require __DIR__ . '/helpers.php';

$PKG = dirname(__DIR__);
$STORAGE = sys_get_temp_dir() . '/qa-storage-main-' . getmypid();
@mkdir($STORAGE, 0755, true);

require_once $PKG . '/Sources/DownloadSystem/DsSubs.php';
require_once $PKG . '/Sources/DownloadSystem/DsHooks.php';
require_once $PKG . '/Sources/DownloadSystem/DsDownload.php';
require_once $PKG . '/Sources/DownloadSystem/DsFiles.php';
require_once $PKG . '/Sources/DownloadSystem/DsInteract.php';
require_once $PKG . '/Sources/DownloadSystem/DsMember.php';
require_once $PKG . '/Sources/DownloadSystem/DsAdmin.php';
require_once $PKG . '/Sources/DownloadSystem.php';
require_once $PKG . '/Themes/default/DownloadSystem.template.php';
require_once $PKG . '/Themes/default/DownloadSystemAdmin.template.php';

/* ------------------------------------------------------------- helpers */

function qa_scalar($sql, $params = array())
{
	global $smcFunc;
	$req = $smcFunc['db_query']('', $sql, $params);
	$row = $smcFunc['db_fetch_row']($req);
	$smcFunc['db_free_result']($req);
	return ($row === false || $row === null) ? null : $row[0];
}

function qa_redirect($fn)
{
	try
	{
		call_user_func($fn);
		return array(false, '');
	}
	catch (DsRedirect $r)
	{
		return array(true, $r->url);
	}
	catch (DsFatalError $e)
	{
		return array(false, 'fatal:' . $e->lang_key);
	}
}

function qa_reinstall()
{
	global $qa_pdo, $db_prefix, $modSettings, $STORAGE;

	qa_reset();
	$tables = $qa_pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name LIKE 'smf_ds_%'")->fetchAll(PDO::FETCH_COLUMN);
	foreach ($tables as $t)
		$qa_pdo->exec('DROP TABLE IF EXISTS ' . $t);

	qa_set_user(1);
	loadLanguage('DownloadSystem');
	include dirname(__DIR__) . '/install.php';
	updateSettings(array('ds_storage_path' => $STORAGE));
	$qa_pdo->exec('INSERT INTO ' . $db_prefix . 'ds_categories (id_cat, id_parent, cat_order, name, description, icon, groups_view, groups_upload, file_count, created_at)
		VALUES (1, 0, 0, "Base", "", "", "", "", 0, ' . time() . ')');
}

function qa_seed_cat($name = 'Apps', $groups_view = '', $groups_upload = '', $parent = 0)
{
	global $qa_pdo, $db_prefix;
	static $n = 0;
	$n++;
	$id = 100 + $n;
	$qa_pdo->exec('INSERT INTO ' . $db_prefix . 'ds_categories (id_cat, id_parent, cat_order, name, description, icon, groups_view, groups_upload, file_count, created_at)
		VALUES (' . $id . ', ' . (int) $parent . ', ' . $n . ', ' . $qa_pdo->quote($name) . ", '', '', " . $qa_pdo->quote($groups_view) . ', ' . $qa_pdo->quote($groups_upload) . ', 0, ' . time() . ')');
	return $id;
}

function qa_seed_bin($content)
{
	global $modSettings;
	ds_ensure_storage_dir();
	$name = 'ds_' . hash('sha256', $content . microtime(true) . random_bytes(4)) . '.bin';
	$name = 'ds_' . substr($name, 3, 40) . '.bin';
	file_put_contents(ds_storage_dir() . '/' . $name, $content);
	return $name;
}

function qa_seed_ds_file($status = 'approved', $disabled = 0, $groups_view = '', $id_cat = 1, $owner = 3)
{
	global $qa_pdo, $db_prefix;
	$now = time();

	$payload_old = 'old-version-payload-which-is-also-here';
	$payload_latest = 'latest-version-payload-with-more-than-sixteen-bytes';
	$bin_old = qa_seed_bin($payload_old);
	$bin_latest = qa_seed_bin($payload_latest);

	$qa_pdo->exec('INSERT INTO ' . $db_prefix . 'ds_files (id_cat, id_member, author_name, name, description, requirements, compatibility, license, filename, stored_name, filesize, mime_type, fileext, thumbnail, featured, status, disabled, downloads, rating_sum, num_reviews, num_comments, id_version_latest, created_at, updated_at)
		VALUES (' . (int) $id_cat . ', ' . (int) $owner . ', "Seeder", "QA App", "desc", "req", "compat", "MIT", "qa-app.zip", ' . $qa_pdo->quote($bin_latest) . ', ' . strlen($payload_latest) . ', "application/zip", "zip", "", 0, ' . $qa_pdo->quote($status) . ', ' . (int) $disabled . ', 0, 0, 0, 0, 0, ' . $now . ', ' . $now . ')');
	$id_file = (int) $qa_pdo->lastInsertId();

	$qa_pdo->exec('INSERT INTO ' . $db_prefix . 'ds_versions (id_file, version, filename, stored_name, filesize, mime_type, fileext, notes, changelog, is_latest, downloads, released_at)
		VALUES (' . $id_file . ', "1.0", "qa-app-1.0.zip", ' . $qa_pdo->quote($bin_old) . ', ' . strlen($payload_old) . ', "application/zip", "zip", "old", "", 0, 0, ' . ($now - 9999) . ')');
	$id_v_old = (int) $qa_pdo->lastInsertId();

	$qa_pdo->exec('INSERT INTO ' . $db_prefix . 'ds_versions (id_file, version, filename, stored_name, filesize, mime_type, fileext, notes, changelog, is_latest, downloads, released_at)
		VALUES (' . $id_file . ', "2.0", "qa-app-2.0.zip", ' . $qa_pdo->quote($bin_latest) . ', ' . strlen($payload_latest) . ', "application/zip", "zip", "new", "changelog text", 1, 0, ' . $now . ')');
	$id_v_latest = (int) $qa_pdo->lastInsertId();

	$qa_pdo->exec('UPDATE ' . $db_prefix . 'ds_files SET id_version_latest = ' . $id_v_latest . ' WHERE id_file = ' . $id_file);

	return array(
		'id_file' => $id_file,
		'id_version_old' => $id_v_old,
		'id_version_latest' => $id_v_latest,
		'bin_old' => $bin_old,
		'bin_latest' => $bin_latest,
	);
}

function qa_tmp_file($content)
{
	$path = tempnam(sys_get_temp_dir(), 'qaup');
	file_put_contents($path, $content);
	return $path;
}

function qa_upload($tmp, $name)
{
	return array('tmp_name' => $tmp, 'name' => $name, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp), 'type' => 'application/octet-stream');
}

function qa_clear_request()
{
	$_REQUEST = array();
	$_GET = array();
	$_POST = array();
	$_FILES = array();
	unset($_SERVER['HTTP_RANGE']);
}

/* ---------------------------------------------------------------- tests */

$T = new QaCollector();
echo "Download System 1.0.0 - QA suite\n";
echo "PHP " . PHP_VERSION . " - SMF 2.1.8 mock environment\n\n";

/* 1. Installation ------------------------------------------------------ */

$T->group('Install (in-process)');
qa_reinstall();
$ds_tables = $qa_pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name LIKE 'smf_ds_%'")->fetchAll(PDO::FETCH_COLUMN);
$T->eq(13, count($ds_tables), '13 mod tables created');
$T->eq(8, (int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}permissions WHERE permission LIKE {string:p}', array('p' => 'download_%')), '8 permission rows seeded');
$T->eq('1.0.0', isset($modSettings['ds_version']) ? $modSettings['ds_version'] : '', 'ds_version setting recorded');
$T->ok(file_exists($boarddir . '/ds_files/.htaccess'), 'storage .htaccess written');
$T->ok(file_exists($boarddir . '/ds_files/index.php') && file_exists($boarddir . '/ds_files/index.html'), 'storage index guards written');
$T->ok(!empty($context['ds_storage_ok']), 'storage directory reported writable');
$perm_rows = $qa_pdo->query('SELECT id_group, permission FROM ' . $db_prefix . "permissions WHERE permission LIKE 'download_%'")->fetchAll(PDO::FETCH_ASSOC);
$T->ok(count(array_filter($perm_rows, function($r) { return (int) $r['id_group'] === -1 && $r['permission'] === 'download_view'; })) === 1, 'guests can view');
$T->ok(count(array_filter($perm_rows, function($r) { return (int) $r['id_group'] === 0 && $r['permission'] === 'download_submit'; })) === 1, 'regular members can submit');

$T->group('Install (child process scenarios)');
$r = qa_run_scenario('fresh_install');
$T->ok($r['result'] !== null && !empty($r['result']['ok']), 'fresh_install scenario ok: ' . ($r['result'] ? json_encode($r['result']) : substr($r['out'], 0, 300)));
$r = qa_run_scenario('duplicate_install');
$T->ok($r['result'] !== null && !empty($r['result']['ok']), 'duplicate install guard blocks second run');

/* 2. Category management ------------------------------------------------ */

$T->group('Category management');
qa_reinstall();
$_POST = array('name' => 'Hardware', 'description' => 'First cat', 'groups_view' => array('5'), 'groups_upload' => array('0', '5'));
ds_admin_save_category(0);
$id_a = (int) qa_scalar('SELECT MAX(id_cat) FROM {db_prefix}ds_categories');
$T->eq('Hardware', qa_scalar('SELECT name FROM {db_prefix}ds_categories WHERE id_cat = ' . $id_a), 'category created');
$T->eq('5', qa_scalar('SELECT groups_view FROM {db_prefix}ds_categories WHERE id_cat = ' . $id_a), 'view groups stored');
$T->eq('0,5', qa_scalar('SELECT groups_upload FROM {db_prefix}ds_categories WHERE id_cat = ' . $id_a), 'upload groups stored');

$_POST = array('name' => 'Hardware renamed', 'description' => 'Edited');
ds_admin_save_category($id_a);
$T->eq('Hardware renamed', qa_scalar('SELECT name FROM {db_prefix}ds_categories WHERE id_cat = ' . $id_a), 'category renamed');
$T->eq('', qa_scalar('SELECT groups_view FROM {db_prefix}ds_categories WHERE id_cat = ' . $id_a), 'view groups cleared when absent');

$id_b = qa_seed_cat('SubB', '', '', $id_a);
$id_c = qa_seed_cat('SubC', '', '', $id_a);
$T->eq(2, (int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_categories WHERE id_parent = ' . $id_a), 'two subcategories created');
ds_admin_move_category($id_c, -1);
$T->eq('1', (string) qa_scalar('SELECT cat_order FROM {db_prefix}ds_categories WHERE id_cat = ' . $id_c), 'subcategory moved up');
$T->eq('2', (string) qa_scalar('SELECT cat_order FROM {db_prefix}ds_categories WHERE id_cat = ' . $id_b), 'sibling swapped down');

$seed = qa_seed_ds_file('approved', 0, '', $id_a);
$T->fatal(function() use ($id_a) { ds_admin_delete_category($id_a); }, 'ds_err_cat_has_files', 'delete refused: category has files');
$T->fatal(function() use ($id_a) { ds_admin_delete_category($id_a + 100000); }, 'ds_err_not_found', 'delete of missing category fails');
ds_admin_delete_category($id_c);
$T->eq(0, (int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_categories WHERE id_cat = ' . $id_c), 'empty leaf category deleted');
ds_delete_file($seed['id_file']);
ds_admin_delete_category($id_b);
ds_admin_delete_category($id_a);
$T->eq(0, (int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_categories WHERE id_cat = ' . $id_a), 'category deleted once emptied');
$T->eq(0, (int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_categories WHERE id_parent = ' . $id_a), 'orphaned subcategories prevented');

/* 3. Upload validation -------------------------------------------------- */

$T->group('Upload validation');
qa_reinstall();
$zip_path = sys_get_temp_dir() . '/qa-real-' . getmypid() . '.zip';
$za = new ZipArchive();
$za->open($zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$za->addFromString('readme.txt', 'qa payload');
$za->close();
$zip_content = file_get_contents($zip_path);
$png_bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
$tmp_zip = $zip_path;
$tmp_png = qa_tmp_file($png_bytes);
$tmp_php = qa_tmp_file('<?php echo "pwn";');
$tmp_fakepdf = qa_tmp_file('this is definitely not a pdf document');
$tmp_empty = qa_tmp_file('');

$check = ds_validate_upload($tmp_zip, 'archive.zip');
$T->eq('zip', $check['ext'], 'valid ZIP accepted');
$check = ds_validate_upload($tmp_png, 'picture.png');
$T->eq('image/png', $check['mime'], 'valid PNG accepted with sniffed MIME');
$T->fatal(function() use ($tmp_php) { ds_validate_upload($tmp_php, 'shell.php'); }, 'ds_err_bad_ext', 'PHP upload rejected');
$T->fatal(function() use ($tmp_fakepdf) { ds_validate_upload($tmp_fakepdf, 'doc.pdf'); }, 'ds_err_bad_mime', 'fake PDF rejected by header check');
$T->fatal(function() use ($tmp_empty) { ds_validate_upload($tmp_empty, 'x.zip'); }, 'ds_err_empty_file', 'empty upload rejected');
$T->fatal(function() use ($tmp_zip) { ds_validate_upload($tmp_zip, 'archive.exe'); }, 'ds_err_bad_ext', 'blocked extension rejected');
$T->fatal(function() use ($tmp_zip) { ds_validate_upload($tmp_zip, 'archive.whyisthisextlong'); }, 'ds_err_bad_ext', 'malformed extension rejected');

$scanner = sys_get_temp_dir() . '/qa-scanner-' . getmypid() . '.sh';
file_put_contents($scanner, "#!/bin/sh\nexit 1\n");
chmod($scanner, 0755);
updateSettings(array('ds_malware_scanner' => $scanner));
$T->fatal(function() use ($tmp_zip) { ds_validate_upload($tmp_zip, 'archive.zip'); }, 'ds_err_malware', 'malware scanner exit 1 blocks upload');
$T->ok((int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_log WHERE action = {string:a}', array('a' => 'malware_block')) === 1, 'malware block logged');
updateSettings(array('ds_malware_scanner' => ''));

updateSettings(array('ds_max_filesize' => '10'));
$T->fatal(function() use ($tmp_zip) { ds_store_uploaded_file($tmp_zip, 'archive.zip'); }, 'ds_err_too_large', 'oversize upload rejected');
updateSettings(array('ds_max_filesize' => '10485760'));

$stored = ds_store_uploaded_file($tmp_zip, 'my app.zip');
$T->ok(preg_match('~^ds_[a-f0-9]{40}\.bin$~', $stored['stored_name']) === 1, 'stored name is opaque ds_<40hex>.bin');
$T->ok(is_file(ds_storage_dir() . '/' . $stored['stored_name']), 'stored binary exists in protected storage');
$T->eq('my app.zip', $stored['filename'], 'display name sanitized and kept');
$T->eq((string) strlen($zip_content), (string) $stored['size'], 'stored size correct');

/* path traversal */
$T->group('Path traversal protection');
$T->eq('', ds_resolve_stored_path('../../config.php'), 'traversal attempt rejected');
$T->eq('', ds_resolve_stored_path('ds_' . str_repeat('a', 40) . '.php'), 'non-bin suffix rejected');
$T->eq('', ds_resolve_stored_path('ds_' . strtoupper(str_repeat('a', 40)) . '.bin'), 'uppercase hex rejected');
$T->eq('', ds_resolve_stored_path('ds_' . str_repeat('a', 40) . '.bin/../../x'), 'suffix traversal rejected');
$T->eq('', ds_resolve_stored_path('ds_' . str_repeat('a', 40) . '.bin'), 'valid-looking but absent name rejected');
$good = ds_resolve_stored_path($stored['stored_name']);
$T->ok($good !== '' && strpos($good, ds_storage_dir()) === 0 && basename($good) === $stored['stored_name'], 'legitimate stored file resolves');

/* 4. Submission and approval workflow ----------------------------------- */

$T->group('Submission and approval workflow');
qa_reinstall();
qa_set_user(3);
qa_grant('download_submit');
qa_grant('download_view');
$id_cat = qa_seed_cat('SubmitCat');
$submit_zip = qa_tmp_file("PK\x03\x04submission-binary-content");
$_POST = array('ds_save' => '1', 'id_cat' => (string) $id_cat, 'name' => 'Member Tool', 'description' => 'A member submission', 'version' => '1.0', 'notes' => 'notes', 'changelog' => 'initial');
$_FILES = array('ds_file' => qa_upload($submit_zip, 'member-tool.zip'));
list ($ok, $url) = qa_redirect('dsSubmit');
$T->ok($ok && strpos($url, 'member;pending=1') !== false, 'non-moderator submission redirects to pending page: ' . $url);
$id_file = (int) qa_scalar('SELECT MAX(id_file) FROM {db_prefix}ds_files');
$T->eq('pending', qa_scalar('SELECT status FROM {db_prefix}ds_files WHERE id_file = ' . $id_file), 'submission stored as pending');
$T->eq('Member Tool', qa_scalar('SELECT name FROM {db_prefix}ds_files WHERE id_file = ' . $id_file), 'submission data saved');
$id_version = (int) qa_scalar('SELECT id_version_latest FROM {db_prefix}ds_files WHERE id_file = ' . $id_file);
$T->eq(1, (int) qa_scalar('SELECT is_latest FROM {db_prefix}ds_versions WHERE id_version = ' . $id_version), 'initial version marked latest');
$stored_name = (string) qa_scalar('SELECT stored_name FROM {db_prefix}ds_versions WHERE id_version = ' . $id_version);
$T->ok(is_file(ds_storage_dir() . '/' . $stored_name), 'submission binary in protected storage');
$T->ok((int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_log WHERE action = {string:a} AND id_file = ' . $id_file, array('a' => 'upload')) === 1, 'upload logged');
$T->eq(0, (int) qa_scalar('SELECT file_count FROM {db_prefix}ds_categories WHERE id_cat = ' . $id_cat), 'pending submission not counted in category');
$T->fatal(function() use ($id_file) { qa_set_user(4); ds_get_file_or_fail($id_file); }, 'ds_err_not_allowed', 'pending file hidden from other members');
qa_set_user(3);
$f = ds_get_file_or_fail($id_file);
$T->eq($id_file, (int) $f['id_file'], 'owner can view own pending submission');

qa_set_user(1);
ds_approve_file($id_file);
$T->eq('approved', qa_scalar('SELECT status FROM {db_prefix}ds_files WHERE id_file = ' . $id_file), 'moderator approval publishes file');
$T->eq(1, (int) qa_scalar('SELECT file_count FROM {db_prefix}ds_categories WHERE id_cat = ' . $id_cat), 'category file count recounted after approval');

$id_cat2 = qa_seed_cat('ModCat');
qa_set_user(2);
qa_grant('download_submit');
qa_grant('download_moderate');
$mod_zip = qa_tmp_file("PK\x03\x04moderator-binary");
$_POST = array('ds_save' => '1', 'id_cat' => (string) $id_cat2, 'name' => 'Mod Tool', 'description' => 'Moderator submission', 'version' => '1.0');
$_FILES = array('ds_file' => qa_upload($mod_zip, 'mod-tool.zip'));
list ($ok, $url) = qa_redirect('dsSubmit');
$mod_file = (int) qa_scalar('SELECT MAX(id_file) FROM {db_prefix}ds_files');
$T->ok($ok && strpos($url, 'sa=view;dl=') !== false, 'moderator submission goes straight to details page');
$T->eq('approved', qa_scalar('SELECT status FROM {db_prefix}ds_files WHERE id_file = ' . $mod_file), 'moderator submission approved directly');

qa_set_user(4);
$T->fatal(function() { dsSubmit(); }, 'ds_err_not_allowed', 'members without submit permission rejected');
qa_set_user(1);

/* 5. Version management -------------------------------------------------- */

$T->group('Version management');
qa_reinstall();
$seed = qa_seed_ds_file();
$id_file = $seed['id_file'];
$v_old = $seed['id_version_old'];
$v_latest = $seed['id_version_latest'];

$new_bin = qa_tmp_file("PK\x03\x04version-three-binary-content!");
$_POST = array('new_version' => '3.0', 'new_version_notes' => 'third release', 'new_version_changelog' => 'added stuff');
$_FILES = array('ds_version_file' => qa_upload($new_bin, 'qa-app-3.0.zip'));
ds_add_version_row($id_file);
$v_new = (int) qa_scalar('SELECT id_version_latest FROM {db_prefix}ds_files WHERE id_file = ' . $id_file);
$T->ok($v_new > $v_latest, 'new version row added');
$T->eq(0, (int) qa_scalar('SELECT is_latest FROM {db_prefix}ds_versions WHERE id_version = ' . $v_latest), 'previous version demoted');
$T->eq(1, (int) qa_scalar('SELECT is_latest FROM {db_prefix}ds_versions WHERE id_version = ' . $v_new), 'new version marked latest');
$T->eq('3.0', qa_scalar('SELECT version FROM {db_prefix}ds_versions WHERE id_version = ' . $v_new), 'version number stored');
$T->eq('third release', qa_scalar('SELECT notes FROM {db_prefix}ds_versions WHERE id_version = ' . $v_new), 'release notes stored');
$new_stored = (string) qa_scalar('SELECT stored_name FROM {db_prefix}ds_versions WHERE id_version = ' . $v_new);
$T->ok(is_file(ds_storage_dir() . '/' . $new_stored), 'new version binary stored separately');
$T->ok(is_file(ds_storage_dir() . '/' . $seed['bin_latest']), 'historical version binary preserved (never overwritten)');
$T->ok((int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_log WHERE action = {string:a}', array('a' => 'version_release')) === 1, 'version release logged');

ds_delete_version($v_old);
$T->eq(0, (int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_versions WHERE id_version = ' . $v_old), 'historical version deleted');
$T->ok(!is_file(ds_storage_dir() . '/' . $seed['bin_old']), 'deleted version binary removed from disk');
$T->ok(is_file(ds_storage_dir() . '/' . $seed['bin_latest']), 'shared latest binary untouched');

$T->fatal(function() use ($v_new) { ds_delete_version($v_new + 99999); }, 'ds_err_not_found', 'deleting unknown version fails');

// Deleting the latest version promotes the newest remaining one.
ds_delete_version($v_new);
$T->eq($v_latest, (int) qa_scalar('SELECT id_version_latest FROM {db_prefix}ds_files WHERE id_file = ' . $id_file), 'latest pointer promoted after deleting newest');
$T->eq(1, (int) qa_scalar('SELECT is_latest FROM {db_prefix}ds_versions WHERE id_version = ' . $v_latest), 'promoted version flagged latest');
$T->ok(is_file(ds_storage_dir() . '/' . $seed['bin_latest']), 'promoted binary still on disk');

// A single remaining version can never be deleted.
$_POST = array(); $_FILES = array();
$single = qa_seed_ds_file('approved', 0, '', 1, 3);
global $qa_pdo, $db_prefix;
$qa_pdo->exec('DELETE FROM ' . $db_prefix . 'ds_versions WHERE id_version = ' . $single['id_version_old']);
$T->fatal(function() use ($single) { ds_delete_version($single['id_version_latest']); }, 'ds_err_last_version', 'last remaining version cannot be deleted');

/* 6. Download tokens ----------------------------------------------------- */

$T->group('Download tokens');
qa_reinstall();
qa_set_user(3);
$seed = qa_seed_ds_file();
$token = ds_create_download_token($seed['id_file'], $seed['id_version_latest']);
$T->ok(preg_match('~^[a-f0-9]{64}$~', $token) === 1, 'token is opaque 64-hex');
$T->eq($token, ds_create_download_token($seed['id_file'], $seed['id_version_latest']), 'token reused while unexpired (no flood)');
$T->ok(ds_consume_download_token($token, $seed['id_file'], $seed['id_version_latest']), 'valid token consumed');
$T->eq(1, (int) qa_scalar('SELECT used FROM {db_prefix}ds_tokens WHERE token = ' . $qa_pdo->quote($token)), 'token flagged used');
$T->ok(!ds_consume_download_token($token, $seed['id_file'], $seed['id_version_latest']), 'consumed token cannot be replayed');
$T->ok(!ds_consume_download_token(str_repeat('f', 64), $seed['id_file'], $seed['id_version_latest']), 'unknown token rejected');
$T->ok(!ds_consume_download_token('not-a-token', $seed['id_file'], $seed['id_version_latest']), 'malformed token rejected');

$expired = ds_create_download_token($seed['id_file'], $seed['id_version_old']);
$qa_pdo->exec('UPDATE ' . $db_prefix . 'ds_tokens SET expires_at = ' . (time() - 10) . " WHERE token = '" . $expired . "'");
$T->ok(!ds_consume_download_token($expired, $seed['id_file'], $seed['id_version_old']), 'expired token rejected');

qa_set_user(4);
$token4 = ds_create_download_token($seed['id_file'], $seed['id_version_latest']);
$T->ok(ds_consume_download_token($token4, $seed['id_file'], $seed['id_version_latest']), 'own token works for its member');
$member_token = ds_create_download_token($seed['id_file'], $seed['id_version_latest']);
qa_set_user(3);
$T->ok(!ds_consume_download_token($member_token, $seed['id_file'], $seed['id_version_latest']), 'other member cannot use foreign token');
$T->ok(!ds_consume_download_token($token, $seed['id_file'], $seed['id_version_old']), 'version-bound token cannot be used for other version');

/* 7. Download counters and dedupe ---------------------------------------- */

$T->group('Download counters and dedupe');
qa_reinstall();
$seed = qa_seed_ds_file();
$file = array('id_file' => $seed['id_file']);
$version = array('id_version' => $seed['id_version_latest']);
qa_set_user(3);
$T->ok(ds_record_download($file, $version) === true, 'first download counted');
$T->ok(ds_record_download($file, $version) === false, 'refresh inside dedupe window not counted');
$T->eq(1, (int) qa_scalar('SELECT downloads FROM {db_prefix}ds_files WHERE id_file = ' . $seed['id_file']), 'file counter = 1');
$T->eq(1, (int) qa_scalar('SELECT downloads FROM {db_prefix}ds_versions WHERE id_version = ' . $seed['id_version_latest']), 'version counter = 1');
$T->eq(2, (int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_download_log WHERE id_file = ' . $seed['id_file']), 'both attempts logged to history');
$T->ok((int) qa_scalar("SELECT COUNT(*) FROM {db_prefix}ds_download_log WHERE status = 'completed'") === 1, 'first attempt status completed');
$T->ok((int) qa_scalar("SELECT COUNT(*) FROM {db_prefix}ds_download_log WHERE status = 'deduped'") === 1, 'refresh status deduped');
$T->ok((int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_download_log WHERE identity = {string:i}', array('i' => 'm3')) === 2, 'identity is member based, never IP');

qa_set_user(4);
$T->ok(ds_record_download($file, $version) === true, 'different member counted separately');
$day = gmdate('Y-m-d');
$month = gmdate('Y-m');
$T->ok((int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_download_log WHERE day = {string:d}', array('d' => $day)) === 3, 'daily column precomputed');
$T->ok((int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_download_log WHERE month = {string:m}', array('m' => $month)) === 3, 'monthly column precomputed');

// Guest dedupe via anonymous cookie identity.
qa_set_user(0);
$_COOKIE['dsid'] = str_repeat('ab', 16);
$T->ok(ds_record_download($file, $version) === true, 'guest download counted');
$T->ok(ds_record_download($file, $version) === false, 'guest refresh deduped');
$T->ok((int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_download_log WHERE identity LIKE {string:i}', array('i' => 'g%')) === 2, 'guest identity from cookie, not IP');
unset($_COOKIE['dsid']);

/* 8. Reviews and ratings ------------------------------------------------- */

$T->group('Reviews and ratings');
qa_reinstall();
updateSettings(array('ds_reviews_enabled' => '1', 'ds_comments_enabled' => '1'));
$seed = qa_seed_ds_file();
qa_set_user(3);
qa_grant('download_rate');
$_POST = array('dl' => (string) $seed['id_file'], 'rating' => '5', 'title' => 'Great', 'body' => 'Works perfectly');
list ($ok, $url) = qa_redirect('dsReviewPost');
$T->ok($ok && strpos($url, 'sa=view') !== false, 'review posted');
$id_review = (int) qa_scalar('SELECT MAX(id_review) FROM {db_prefix}ds_reviews');
$T->eq(5, (int) qa_scalar('SELECT rating FROM {db_prefix}ds_reviews WHERE id_review = ' . $id_review), 'rating stored');
$T->eq(1, (int) qa_scalar('SELECT num_reviews FROM {db_prefix}ds_files WHERE id_file = ' . $seed['id_file']), 'aggregate recount: one review');
$T->eq(5, (int) qa_scalar('SELECT rating_sum FROM {db_prefix}ds_files WHERE id_file = ' . $seed['id_file']), 'aggregate recount: rating sum');

$_POST['rating'] = '0';
$T->fatal(function() { dsReviewPost(); }, 'ds_err_rating_range', 'rating 0 rejected');
$_POST['rating'] = '6';
$T->fatal(function() { dsReviewPost(); }, 'ds_err_rating_range', 'rating 6 rejected');

$_POST = array('dl' => (string) $seed['id_file'], 'rating' => '4', 'title' => 'Updated', 'body' => 'Revised opinion');
list ($ok, $url) = qa_redirect('dsReviewPost');
$T->ok($ok, 'review updated (upsert)');
$T->eq(1, (int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_reviews WHERE id_file = ' . $seed['id_file']), 'still one review per member');
$T->eq(4, (int) qa_scalar('SELECT rating_sum FROM {db_prefix}ds_files WHERE id_file = ' . $seed['id_file']), 'aggregates updated after edit');

qa_set_user(4);
qa_grant('download_rate');
$_POST = array('review' => (string) $id_review, 'helpful' => '1');
list ($ok, $url) = qa_redirect('dsReviewVote');
$T->ok($ok, 'helpful vote cast');
$T->eq(1, (int) qa_scalar('SELECT helpful FROM {db_prefix}ds_reviews WHERE id_review = ' . $id_review), 'helpful counter incremented');
$T->fatal(function() { dsReviewVote(); }, 'ds_err_already_voted', 'second vote rejected');

qa_set_user(1);
ds_moderate_review($id_review, 'delete');
$T->eq(0, (int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_reviews WHERE id_review = ' . $id_review), 'moderator deleted review');
$T->eq(0, (int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_review_votes WHERE id_review = ' . $id_review), 'review votes cleaned up');
$T->eq(0, (int) qa_scalar('SELECT num_reviews FROM {db_prefix}ds_files WHERE id_file = ' . $seed['id_file']), 'aggregates reset after deletion');

/* 9. Comments ------------------------------------------------------------ */

$T->group('Comments');
qa_reinstall();
$seed = qa_seed_ds_file();
qa_set_user(3);
qa_grant('download_comment');
$_POST = array('dl' => (string) $seed['id_file'], 'body' => 'First comment');
list ($ok, $url) = qa_redirect('dsCommentPost');
$T->ok($ok, 'comment posted');
$id_comment = (int) qa_scalar('SELECT MAX(id_comment) FROM {db_prefix}ds_comments');
$T->eq(1, (int) qa_scalar('SELECT num_comments FROM {db_prefix}ds_files WHERE id_file = ' . $seed['id_file']), 'comment counter recounted');

$_POST = array('dl' => (string) $seed['id_file'], 'body' => 'A reply', 'parent' => (string) $id_comment);
list ($ok, $url) = qa_redirect('dsCommentPost');
$id_reply = (int) qa_scalar('SELECT MAX(id_comment) FROM {db_prefix}ds_comments');
$T->eq($id_comment, (int) qa_scalar('SELECT id_parent FROM {db_prefix}ds_comments WHERE id_comment = ' . $id_reply), 'reply linked to parent');

$_POST = array('dl' => (string) $seed['id_file'], 'body' => 'Edited text', 'edit' => (string) $id_comment);
list ($ok, $url) = qa_redirect('dsCommentPost');
$T->eq('Edited text', qa_scalar('SELECT body FROM {db_prefix}ds_comments WHERE id_comment = ' . $id_comment), 'own comment edited within window');

$qa_pdo->exec('UPDATE ' . $db_prefix . 'ds_comments SET created_at = ' . (time() - 7200) . ' WHERE id_comment = ' . $id_comment);
$_POST = array('dl' => (string) $seed['id_file'], 'body' => 'Too late', 'edit' => (string) $id_comment);
$T->fatal(function() { dsCommentPost(); }, 'ds_err_edit_window', 'editing own comment after 1 hour rejected');

qa_set_user(4);
qa_grant('download_comment');
$_POST = array('dl' => (string) $seed['id_file'], 'body' => 'Hijack', 'edit' => (string) $id_reply);
$T->fatal(function() { dsCommentPost(); }, 'ds_err_not_allowed', 'editing someone else comment rejected');

qa_set_user(1);
ds_moderate_comment($id_comment, 'delete');
$T->eq(0, (int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_comments WHERE id_comment IN (' . $id_comment . ', ' . $id_reply . ')'), 'moderator deletion removes replies too');
$T->eq(0, (int) qa_scalar('SELECT num_comments FROM {db_prefix}ds_files WHERE id_file = ' . $seed['id_file']), 'comment counter reset');

/* 10. Reports ------------------------------------------------------------ */

$T->group('Reporting system');
qa_reinstall();
$seed = qa_seed_ds_file();
qa_set_user(3);
qa_grant('download_report');
foreach (array('malware', 'broken', 'nonsense') as $type)
{
	$_POST = array('dl' => (string) $seed['id_file'], 'type' => $type, 'body' => 'Details about ' . $type);
	list ($ok, $url) = qa_redirect('dsReportPost');
	$T->ok($ok, 'report submitted (' . $type . ')');
}
$types_in_db = $qa_pdo->query('SELECT report_type FROM ' . $db_prefix . 'ds_reports ORDER BY id_report')->fetchAll(PDO::FETCH_COLUMN);
$T->ok(in_array('malware', $types_in_db) && in_array('broken', $types_in_db), 'valid report types stored');
$T->eq('broken', $types_in_db[2], 'invalid report type defaults to broken');

qa_set_user(1);
$_POST = array('ds_report_action' => 'dismiss', 'id_report' => (string) qa_scalar('SELECT MIN(id_report) FROM {db_prefix}ds_reports'));
list ($ok, $url) = qa_redirect('dsAdminReports');
$T->ok($ok, 'report resolution redirects back');
unset($_POST);
$T->ok((int) qa_scalar("SELECT COUNT(*) FROM {db_prefix}ds_reports WHERE status = 'resolved'") === 1, 'admin resolves report');
$T->ok((int) qa_scalar('SELECT handled_by FROM {db_prefix}ds_reports WHERE status = {string:s}', array('s' => 'resolved')) === 1, 'resolver recorded');

/* 11. Favorites ----------------------------------------------------------- */

$T->group('Favorites');
qa_reinstall();
$seed = qa_seed_ds_file();
qa_set_user(3);
qa_grant('download_view');
$_GET = array('dl' => (string) $seed['id_file']);
list ($ok, $url) = qa_redirect('dsFavorite');
$T->ok($ok, 'favorite toggled on');
$T->eq(1, (int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_favorites WHERE id_file = ' . $seed['id_file'] . ' AND id_member = 3'), 'favorite row exists');
list ($ok, $url) = qa_redirect('dsFavorite');
$T->ok($ok, 'favorite toggled off');
$T->eq(0, (int) qa_scalar('SELECT COUNT(*) FROM {db_prefix}ds_favorites WHERE id_file = ' . $seed['id_file'] . ' AND id_member = 3'), 'favorite row removed');

/* 12. Visibility and permission boundaries -------------------------------- */

$T->group('Visibility and permissions');
qa_reinstall();
$cat_restricted = qa_seed_cat('VIP only', '5');
$seed_vip = qa_seed_ds_file('approved', 0, '5', $cat_restricted);
$seed_open = qa_seed_ds_file('approved', 0, '', 1);

qa_set_user(3, array(0));
qa_grant('download_view');
$T->fatal(function() use ($seed_vip) { ds_get_file_or_fail($seed_vip['id_file']); }, 'ds_err_not_allowed', 'group-restricted file hidden from regular member');
$f = ds_get_file_or_fail($seed_open['id_file']);
$T->eq($seed_open['id_file'], (int) $f['id_file'], 'open file visible to regular member');
$T->ok(!isset(ds_get_categories(true)[$cat_restricted]), 'restricted category hidden from member 3');

qa_set_user(4, array(5));
$f = ds_get_file_or_fail($seed_vip['id_file']);
$T->eq($seed_vip['id_file'], (int) $f['id_file'], 'group member can access restricted file');
$T->ok(isset(ds_get_categories(true)[$cat_restricted]), 'restricted category visible to group member');

// Disabled files: owner sees, others not, moderators yes.
qa_set_user(4, array(0));
qa_seed_disabled_update($seed_open['id_file']);
$T->fatal(function() use ($seed_open) { ds_get_file_or_fail($seed_open['id_file']); }, 'ds_err_not_allowed', 'disabled file hidden from non-owner member');
qa_set_user(3, array(0));
$f = ds_get_file_or_fail($seed_open['id_file']);
$T->ok(!empty($f), 'owner still sees own disabled file');
qa_set_user(2);
qa_grant('download_moderate');
$f = ds_get_file_or_fail($seed_open['id_file']);
$T->ok(!empty($f), 'moderator sees disabled file');

// Guests without view permission cannot fetch files.
qa_set_user(0);
qa_revoke('download_view');
$T->fatal(function() use ($seed_open) { ds_get_file_or_fail($seed_open['id_file']); }, 'ds_err_not_allowed', 'guest without view permission rejected');

/* 13. Search, filters, sorting, pagination --------------------------------- */

$T->group('Search, filters and pagination');
qa_reinstall();
$cat_a = qa_seed_cat('SearchA');
$cat_b = qa_seed_cat('SearchB');
ids_seed_search_files($cat_a, $cat_b);
qa_set_user(1);
$T->eq(5, ds_query_files(array(), 'newest', 0, 20, true), 'count_only returns total');
$T->eq(1, ds_query_files(array('name' => 'Alpha'), 'newest', 0, 20, true), 'name filter');
$T->eq(1, ds_query_files(array('description' => 'spreadsheet'), 'newest', 0, 20, true), 'description filter');
$T->eq(1, ds_query_files(array('version' => '2.0'), 'newest', 0, 20, true), 'version filter');
$T->eq(3, ds_query_files(array('featured' => true), 'newest', 0, 20, true), 'featured filter');
$T->eq(2, ds_query_files(array('category' => $cat_b), 'newest', 0, 20, true), 'category filter');
$T->eq(5, ds_query_files(array('member' => 3), 'newest', 0, 20, true), 'member filter');
$by_name = ds_query_files(array(), 'name', 0, 20);
$T->eq('Alpha Tool', $by_name[0]['name'], 'sort by name ascending');
$by_dl = ds_query_files(array(), 'downloads', 0, 20);
$T->eq('Popular Tool', $by_dl[0]['name'], 'sort by most downloaded');
$by_up = ds_query_files(array(), 'updated', 0, 20);
$T->eq('Recent Tool', $by_up[0]['name'], 'sort by recently updated');
$page = ds_query_files(array(), 'name', 1, 1);
$T->eq(1, count($page), 'pagination window returned');
$T->eq('Beta Tool', $page[0]['name'], 'second page shows second item');
qa_set_user(3, array(0));
$T->eq(4, ds_query_files(array(), 'newest', 0, 20, true), 'non-admin sees approved only (pending hidden)');

/* 14. Rate limiting -------------------------------------------------------- */

$T->group('Rate limiting');
qa_reinstall();
updateSettings(array('ds_dl_rate_limit' => '2'));
qa_set_user(3);
ds_check_rate('download');
ds_check_rate('download');
$T->fatal(function() { ds_check_rate('download'); }, 'ds_err_rate_limited', 'third request over limit rejected');
qa_set_user(4);
ds_check_rate('download');
$T->ok(true, 'different member has own bucket');
updateSettings(array('ds_dl_rate_limit' => '0'));
qa_set_user(3);
ds_check_rate('download');
ds_check_rate('download');
ds_check_rate('download');
$T->ok(true, 'limit 0 disables rate limiting');
updateSettings(array('ds_dl_rate_limit' => '60'));

/* 15. Hooks ---------------------------------------------------------------- */

$T->group('Hook registrations');
$actions = array();
ds_hook_actions($actions);
$T->ok(isset($actions['downloads']) && $actions['downloads'] === array('DownloadSystem.php', 'DownloadSystemMain'), 'integrate_actions registers downloads action');
$buttons = array();
ds_hook_menu_buttons($buttons);
$T->ok(isset($buttons['downloads']['href']) && strpos($buttons['downloads']['href'], 'action=downloads') !== false, 'integrate_menu_buttons adds menu button');
$T->ok(isset($buttons['downloads']['sub_buttons']['search'], $buttons['downloads']['sub_buttons']['my'], $buttons['downloads']['sub_buttons']['submit']), 'menu sub-buttons present');
$admin_areas = array();
ds_hook_admin_areas($admin_areas);
$subs = isset($admin_areas['downloads']['areas']['dsadmin']['subsections']) ? $admin_areas['downloads']['areas']['dsadmin']['subsections'] : array();
$T->eq(14, count($subs), 'admin area has 14 subsections');
$T->ok(isset($subs['dashboard'], $subs['files'], $subs['categories'], $subs['uploads'], $subs['versions'], $subs['approvals'], $subs['reviews'], $subs['comments'], $subs['reports'], $subs['stats'], $subs['logs'], $subs['permissions'], $subs['settings'], $subs['about']), 'all admin subsections registered');
$permGroups = array();
$permList = array();
$leftGroups = array();
$hidden = array();
$relabel = array();
ds_hook_permissions($permGroups, $permList, $leftGroups, $hidden, $relabel);
$T->ok(in_array('download_system', $permGroups['membergroup']), 'permission group registered');
$T->eq(7, count(array_intersect(array('download_view', 'download_submit', 'download_rate', 'download_comment', 'download_report', 'download_moderate', 'download_manage'), array_keys($permList['membergroup']))), '7 custom permissions registered');
$credits = array();
ds_hook_credits($credits);
$T->ok(isset($credits['mods'][0]['title']) && $credits['mods'][0]['title'] === 'Download System' && $credits['mods'][0]['author'] === 'Rumpa', 'credits entry present');

/* 16. Template rendering ---------------------------------------------------- */

$T->group('Front page and details rendering');
qa_reinstall();
$cat = qa_seed_cat('RenderCat');
$seed = qa_seed_ds_file('approved', 0, '', $cat);
updateSettings(array('ds_reviews_enabled' => '1', 'ds_comments_enabled' => '1'));
qa_set_user(1);
qa_grant('download_view');
$_GET = array('dl' => (string) $seed['id_file']);
$_REQUEST = array();
dsHome();
$err = ds_render('template_ds_home');
$T->ok($err === '', 'template_ds_home renders' . ($err !== '' ? ' [' . $err . ']' : ''));
$_GET = array('cat' => (string) $cat);
dsCategory();
$err = ds_render('template_ds_category');
$T->ok($err === '', 'template_ds_category renders' . ($err !== '' ? ' [' . $err . ']' : ''));
dsSearch();
$err = ds_render('template_ds_search');
$T->ok($err === '', 'template_ds_search renders' . ($err !== '' ? ' [' . $err . ']' : ''));
$_GET = array('dl' => (string) $seed['id_file']);
dsView();
$err = ds_render('template_ds_details');
$T->ok($err === '', 'template_ds_details renders' . ($err !== '' ? ' [' . $err . ']' : ''));
qa_set_user(3, array(0));
qa_grant('download_submit');
qa_grant('download_view');
$_POST = array();
dsSubmit();
$err = ds_render('template_ds_form');
$T->ok($err === '', 'template_ds_form renders' . ($err !== '' ? ' [' . $err . ']' : ''));
dsMemberMain();
$err = ds_render('template_ds_member');
$T->ok($err === '', 'template_ds_member renders' . ($err !== '' ? ' [' . $err . ']' : ''));

$T->group('Admin interface rendering');
qa_set_user(1);
$_REQUEST = array();
$_GET = array();
$_POST = array();
$admin_pairs = array(
	array('dsAdminDashboard', 'template_ds_admin_dashboard'),
	array('dsAdminFiles', 'template_ds_admin_files'),
	array('dsAdminCategories', 'template_ds_admin_categories'),
	array('dsAdminUploads', 'template_ds_form'),
	array('dsAdminVersions', 'template_ds_admin_versions', 'versions_dl'),
	array('dsAdminApprovals', 'template_ds_admin_approvals'),
	array('dsAdminReviews', 'template_ds_admin_reviews'),
	array('dsAdminComments', 'template_ds_admin_comments'),
	array('dsAdminReports', 'template_ds_admin_reports'),
	array('dsAdminStats', 'template_ds_admin_stats'),
	array('dsAdminLogs', 'template_ds_admin_logs'),
	array('dsAdminPermissions', 'template_ds_admin_permissions'),
	array('dsAdminSettings', 'template_ds_admin_settings'),
	array('dsAdminAbout', 'template_ds_admin_about'),
);
foreach ($admin_pairs as $pair)
{
	$fn = $pair[0];
	$tpl = $pair[1];
	$error = '';
	try
	{
		$_REQUEST = array();
		$_GET = array();
		$_POST = array();
		$_FILES = array();
		if (isset($pair[2]) && $pair[2] === 'versions_dl')
			$_REQUEST['dl'] = (string) qa_scalar('SELECT MIN(id_file) FROM {db_prefix}ds_files');
		call_user_func($fn);
		$rerr = ds_render($tpl);
		if ($rerr !== '' && $error === '')
			$error = 'render: ' . $rerr;
	}
	catch (DsFatalError $e)
	{
		$error = 'fatal:' . $e->lang_key;
	}
	catch (Exception $e)
	{
		$error = get_class($e) . ': ' . $e->getMessage();
	}
	$T->ok($error === '', $fn . ' + ' . $tpl . ($error !== '' ? ' [' . $error . ']' : ''));
}

/* 17. Delivery scenarios (child processes, die() paths) --------------------- */

$T->group('Secure delivery (child processes)');
$checks = array(
	'deliver_ok' => 'mark:latest-version-payload-with-more-than-sixteen-bytes',
	'deliver_range' => 'mark:test',
	'deliver_old_version_allowed' => 'mark:old-version-payload-which-is-also-here',
	'media_ok' => 'mark:PNGDATA',
	'deliver_bad_token' => 'ok',
	'deliver_no_permission' => 'ok',
	'deliver_old_version_locked' => 'ok',
	'deliver_pending_file_denied' => 'ok',
	'deliver_pending_owner_ok' => 'mark:latest-version-payload-with-more-than-sixteen-bytes',
	'deliver_rate_limited' => 'ok',
	'deliver_missing_file' => 'ok',
	'deliver_group_restricted_denied' => 'ok',
	'deliver_group_restricted_ok' => 'mark:latest-version-payload-with-more-than-sixteen-bytes',
	'deliver_token_not_reusable' => 'ok',
);
foreach ($checks as $scenario => $expect)
{
	$r = qa_run_scenario($scenario);
	if (strpos($expect, 'mark:') === 0)
		$T->ok(strpos($r['mark'], substr($expect, 5)) !== false, $scenario . ' delivers expected bytes' . ($r['mark'] === '' ? ' (no output: ' . substr($r['out'], 0, 200) . ')' : ''));
	else
		$T->ok($r['result'] !== null && !empty($r['result']['ok']), $scenario . ' rejected correctly' . ($r['result'] && empty($r['result']['ok']) ? ' (' . json_encode($r['result']) . ')' : ($r['result'] === null ? ' (no result: ' . substr($r['out'], 0, 200) . ')' : '')));
}

/* 18. Uninstall -------------------------------------------------------------- */

$T->group('Uninstall');
$r = qa_run_scenario('install_uninstall');
$T->ok($r['result'] !== null && !empty($r['result']['ok']), 'uninstall drops all tables and ds_ settings: ' . json_encode($r['result']));
qa_reinstall();
$qa_pdo->exec('INSERT INTO ' . $db_prefix . "settings (variable, value) VALUES ('smf_copyright', 'kept')");
include dirname(__DIR__) . '/uninstall.php';
$T->eq(0, (int) qa_scalar("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name LIKE 'smf_ds_%'"), 'all mod tables dropped');
$T->eq('kept', qa_scalar("SELECT value FROM {db_prefix}settings WHERE variable = 'smf_copyright'"), 'unrelated settings preserved');

/* ------------------------------------------------------------ summary */

echo "\n=====================================\n";
echo 'PASS: ' . $T->pass . '  FAIL: ' . $T->fail . "\n";
if ($T->fail > 0)
{
	echo "\nFailed assertions:\n";
	foreach ($T->failures as $f)
		echo ' - ' . $f . "\n";
	exit(1);
}
echo "ALL TESTS PASSED\n";
exit(0);

/* ------------------------------------------------------- late helpers */

function ds_render($function)
{
	$error = '';
	set_error_handler(function($severity, $message, $file, $line) use (&$error) {
		$error = 'php: ' . $message . ' @ ' . basename($file) . ':' . $line;
		return true;
	});
	$level = ob_get_level();
	ob_start();
	try
	{
		call_user_func($function);
		ob_end_clean();
	}
	catch (Throwable $e)
	{
		ob_end_clean();
		restore_error_handler();
		return get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine();
	}
	while (ob_get_level() > $level)
		ob_end_clean();
	restore_error_handler();
	return $error;
}

function ids_seed_search_files($cat_a, $cat_b)
{
	global $qa_pdo, $db_prefix;
	$now = time();
	$rows = array(
		array('Alpha Tool', 'A simple alpha utility', '1.0', 1, 10, 0, 'approved', $now - 5000),
		array('Beta Tool', 'A beta text editor with spreadsheet export', '2.0', 1, 5, 0, 'approved', $now - 4000),
		array('Gamma Widget', 'Widget for dashboards', '1.5', 0, 50, 0, 'pending', $now - 3000),
		array('Popular Tool', 'Very popular', '3.1', 1, 99, 0, 'approved', $now - 100),
	);
	// 'Recent Tool' is the most recently updated.
	$qa_pdo->exec('INSERT INTO ' . $db_prefix . 'ds_files (id_cat, id_member, author_name, name, description, requirements, compatibility, license, filename, stored_name, filesize, mime_type, fileext, thumbnail, featured, status, disabled, downloads, rating_sum, num_reviews, num_comments, id_version_latest, created_at, updated_at)
		VALUES (1, 3, "Member", "Recent Tool", "freshly updated", "", "", "", "recent.zip", "ds_' . str_repeat('e', 40) . '.bin", 10, "application/zip", "zip", "", 0, "approved", 0, 1, 0, 0, 0, 0, ' . $now . ', ' . $now . ')');
	$id_recent = (int) $qa_pdo->lastInsertId();
	$qa_pdo->exec('INSERT INTO ' . $db_prefix . 'ds_versions (id_file, version, filename, stored_name, filesize, mime_type, fileext, notes, changelog, is_latest, downloads, released_at)
		VALUES (' . $id_recent . ', "1.0", "recent.zip", "ds_' . str_repeat('e', 40) . '.bin", 10, "application/zip", "zip", "", "", 1, 0, ' . $now . ')');
	$qa_pdo->exec('UPDATE ' . $db_prefix . 'ds_files SET id_version_latest = ' . (int) $qa_pdo->lastInsertId() . ' WHERE id_file = ' . $id_recent);

	$i = 0;
	foreach ($rows as $row)
	{
		$i++;
		list ($name, $desc, $ver, $featured, $downloads, $disabled, $status, $created) = $row;
		$cat = $i % 2 === 0 ? $cat_b : $cat_a;
		$stored = 'ds_' . str_pad((string) $i, 40, 'f') . '.bin';
		$qa_pdo->exec('INSERT INTO ' . $db_prefix . 'ds_files (id_cat, id_member, author_name, name, description, requirements, compatibility, license, filename, stored_name, filesize, mime_type, fileext, thumbnail, featured, status, disabled, downloads, rating_sum, num_reviews, num_comments, id_version_latest, created_at, updated_at)
			VALUES (' . $cat . ', 3, "Member", ' . $qa_pdo->quote($name) . ', ' . $qa_pdo->quote($desc) . ', "", "", "", ' . $qa_pdo->quote($name . '.zip') . ', ' . $qa_pdo->quote($stored) . ', 10, "application/zip", "zip", "", ' . $featured . ', ' . $qa_pdo->quote($status) . ', ' . $disabled . ', ' . $downloads . ', 0, 0, 0, 0, ' . $created . ', ' . $created . ')');
		$id_file = (int) $qa_pdo->lastInsertId();
		$qa_pdo->exec('INSERT INTO ' . $db_prefix . 'ds_versions (id_file, version, filename, stored_name, filesize, mime_type, fileext, notes, changelog, is_latest, downloads, released_at)
			VALUES (' . $id_file . ', ' . $qa_pdo->quote($ver) . ', ' . $qa_pdo->quote($name . '.zip') . ', ' . $qa_pdo->quote($stored) . ', 10, "application/zip", "zip", "", "", 1, 0, ' . $created . ')');
		$qa_pdo->exec('UPDATE ' . $db_prefix . 'ds_files SET id_version_latest = ' . (int) $qa_pdo->lastInsertId() . ' WHERE id_file = ' . $id_file);
	}
}

function qa_seed_disabled_update($id_file)
{
	global $qa_pdo, $db_prefix;
	$qa_pdo->exec('UPDATE ' . $db_prefix . 'ds_files SET disabled = 1 WHERE id_file = ' . (int) $id_file);
}
