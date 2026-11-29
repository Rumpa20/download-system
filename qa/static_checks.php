<?php

/**
 * Static checks for the Download System package.
 * Run: php qa/static_checks.php  (from the repository root; set SMF_SOURCE to a
 * pristine SMF 2.1.8 checkout for the hook-verification checks)
 */

define('SMF', 'qa');

$PKG = dirname(__DIR__);
$SMF = getenv('SMF_SOURCE') ?: '/workspace/github__SimpleMachines__SMF';
$fail = 0;

function check($ok, $label, &$fail)
{
	echo ($ok ? '[PASS] ' : '[FAIL] ') . $label . "\n";
	if (!$ok)
		$fail++;
}

// 1. Lint every shipped PHP file.
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PKG));
$php_files = array();
foreach ($it as $f)
{
	$p = $f->getPathname();
	if (substr($p, -4) === '.php')
		$php_files[] = $p;
}
sort($php_files);
foreach ($php_files as $p)
{
	exec('/tmp/php -l ' . escapeshellarg($p) . ' 2>&1', $out, $code);
	check($code === 0, 'php -l: ' . basename($p), $fail);
	unset($out);
}

// 2. package-info.xml is valid XML and self-consistent.
$xml = @simplexml_load_file($PKG . '/package-info.xml');
check($xml !== false, 'package-info.xml is valid XML', $fail);
check((string) $xml->id === 'Rumpa:DownloadSystem', 'package id Rumpa:DownloadSystem', $fail);
check((string) $xml->version === '1.0.0', 'package version 1.0.0', $fail);
$hook_names = array();
foreach ($xml->{'install'}[0]->hook as $h)
	$hook_names[] = (string) $h['hook'];
check(count($hook_names) === 5, '5 install hooks declared: ' . implode(', ', $hook_names), $fail);
$un_hooks = array();
$all_reverse = true;
foreach ($xml->{'uninstall'}[0]->hook as $h)
{
	$un_hooks[] = (string) $h['hook'];
	if ((string) $h['reverse'] !== 'true')
		$all_reverse = false;
}
check($un_hooks === $hook_names && $all_reverse, 'uninstall removes the same 5 hooks with reverse=true', $fail);

// SMF package semantics: for require-file/require-dir the *name attribute* is the
// source path inside the package (parsePackageInfo() in Subs-Package.php uses
// $action->fetch('@name') for existence checks and as the copy source); the node
// value is only a description. Every name must exist in the package root.
foreach (array('install', 'uninstall') as $phase)
{
	foreach ($xml->{$phase}->require_file as $rf)
		check(file_exists($PKG . '/' . (string) $rf['name']), $phase . ' require-file source exists (name attr): ' . (string) $rf['name'], $fail);
	foreach ($xml->{$phase}->require_dir as $rd)
		check(is_dir($PKG . '/' . (string) $rd['name']), $phase . ' require-dir source exists (name attr): ' . (string) $rd['name'], $fail);
}
foreach (array('install', 'uninstall') as $phase)
{
	foreach ($xml->{$phase}->readme as $rd)
		check(file_exists($PKG . '/' . (string) $rd), $phase . ' readme file exists (node value): ' . (string) $rd, $fail);
}
foreach (array('readme' => 'README-INSTALL.txt', 'code' => 'install.php') as $tag => $file)
	check(isset($xml->{'install'}[0]->{$tag}), 'install has <' . $tag . '>', $fail);
check(file_exists($PKG . '/docs/README-INSTALL.txt') && file_exists($PKG . '/docs/README-UNINSTALL.txt'), 'package readme files exist', $fail);
check(isset($xml->{'uninstall'}[0]->code), 'uninstall has <code>', $fail);

// install.php/uninstall.php must load the database "packages" extension:
// db_create_table/db_drop_table are only registered by db_extend('packages')
// (Subs-Db-mysql.php:122 -> DbPackages-mysql.php db_packages_init()).
foreach (array('install.php', 'uninstall.php') as $script)
{
	$src = file_get_contents($PKG . '/' . $script);
	check(strpos($src, "db_extend('packages')") !== false && strpos($src, "function_exists('db_extend')") !== false,
		$script . ' loads db_extend(\'packages\') before table operations', $fail);
}

// Language files must be installed directly into $languagedir (loadLanguage()
// never scans subdirectories).
$lang_ok = true;
foreach ($xml->{'install'}[0]->require_file as $rf)
{
	if (strpos((string) $rf['name'], 'languages/') === false)
		continue;
	if (basename((string) $rf['name']) !== (string) $rf['name'] || (string) $rf['destination'] !== '$languagedir')
		$lang_ok = false;
}
check($lang_ok, 'language files install flat into $languagedir (loadLanguage-compatible)', $fail);

// 3. Registered hooks really exist in SMF 2.1.8.
$smf_hits = array(
	'integrate_actions' => array($SMF . '/index.php', "call_integration_hook('integrate_actions'"),
	'integrate_menu_buttons' => array($SMF . '/Sources/Subs.php', "call_integration_hook('integrate_menu_buttons'"),
	'integrate_admin_areas' => array($SMF . '/Sources/Subs-Menu.php', "'integrate_' . \$menu_context['current_action'] . '_areas'"),
	'integrate_load_permissions' => array($SMF . '/Sources/ManagePermissions.php', "call_integration_hook('integrate_load_permissions'"),
	'integrate_credits' => array($SMF . '/Sources/Who.php', "call_integration_hook('integrate_credits'"),
);
foreach ($smf_hits as $hook => $where)
	check(strpos(file_get_contents($where[0]), $where[1]) !== false, 'hook exists in SMF 2.1.8: ' . $hook . ' (' . basename($where[0]) . ')', $fail);

// 4. SQL safety: single-quoted SQL only (no PHP interpolation possible) and no superglobal concatenation in SQL lines.
$mod_files = array_merge(array($PKG . '/Sources/DownloadSystem.php'), glob($PKG . '/Sources/DownloadSystem/*.php'), array($PKG . '/install.php', $PKG . '/uninstall.php'));
$sql_bad = 0;
foreach ($mod_files as $p)
{
	$src = file_get_contents($p);
	if (preg_match("~db_query\(''\s*,\s*\"~", $src))
	{
		check(false, 'double-quoted SQL literal in ' . basename($p) . ' (interpolation risk)', $fail);
		$sql_bad++;
	}
	foreach (explode("\n", $src) as $i => $line)
	{
		if (preg_match('~\b(SELECT|INSERT INTO|UPDATE |DELETE FROM)\b~i', $line) && preg_match('~\$_(GET|POST|REQUEST|COOKIE|SERVER)~', $line))
		{
			check(false, basename($p) . ':' . ($i + 1) . ' superglobal on SQL line', $fail);
			$sql_bad++;
		}
	}
}
if ($sql_bad === 0)
	check(true, 'all SQL single-quoted placeholders, no superglobals in SQL lines (scan complete)', $fail);

// 5. Language files: identical key sets, no syntax leftovers.
$lang_dir = $PKG . '/Themes/default/languages';
$keys = array();
foreach (array('english', 'bengali') as $lang)
{
	$f = $lang_dir . '/DownloadSystem.' . $lang . '.php';
	$before = $GLOBALS['txt'] ?? array();
	unset($GLOBALS['txt']);
	$GLOBALS['txt'] = array();
	include $f;
	$keys[$lang] = array_keys($GLOBALS['txt']);
}
check(count($keys['english']) > 200, 'english file has ' . count($keys['english']) . ' keys', $fail);
$missing = array_diff($keys['english'], $keys['bengali']);
$extra = array_diff($keys['bengali'], $keys['english']);
check(count($missing) === 0 && count($extra) === 0, 'bengali key set identical to english (' . count($keys['bengali']) . ' keys)', $fail);

// 6. All $txt keys used by code exist in the English file.
$used = array();
foreach (array_merge($mod_files, glob($PKG . '/Themes/default/*.template.php')) as $p)
{
	if (preg_match_all("~\\\$txt\['([a-z0-9_]+)'\]~i", file_get_contents($p), $m))
		foreach ($m[1] as $k)
			$used[$k] = true;
}
$undefined = array();
foreach (array_keys($used) as $k)
	if (!in_array($k, $keys['english']))
		$undefined[] = $k;
check(count($undefined) === 0, 'every $txt key used in code is defined (' . count($used) . ' keys used)' . (count($undefined) ? ' missing: ' . implode(', ', $undefined) : ''), $fail);

// 7. CSS/JS assets present and CSS has responsive breakpoints.
$css = file_get_contents($PKG . '/Themes/default/css/download-system.css');
check(strpos($css, '@media') !== false && substr_count($css, '@media') >= 2, 'CSS has responsive breakpoints', $fail);
check(file_exists($PKG . '/Themes/default/scripts/download-system.js'), 'JS asset present', $fail);

// 8. No SMF core file modified: the SMF tree is a pristine git clone.
exec('git -C ' . escapeshellarg($SMF) . ' status --porcelain 2>&1', $git_status, $code);
check($code === 0 && trim(implode("\n", $git_status)) === '', 'SMF 2.1.8 source tree untouched', $fail);

echo "\n" . ($fail === 0 ? 'ALL STATIC CHECKS PASSED' : $fail . ' STATIC CHECK(S) FAILED') . "\n";
exit($fail === 0 ? 0 : 1);
