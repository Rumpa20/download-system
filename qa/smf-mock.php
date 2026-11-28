<?php

/**
 * QA harness: minimal SMF 2.1.8 environment backed by SQLite for executing
 * the real Download System code paths. This file mocks ONLY the SMF API
 * surface the mod calls; all mod code runs unmodified.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');
date_default_timezone_set('UTC');

define('SMF', 1);
define('QA', 1);

class DsFatalError extends Exception
{
	public $lang_key;
	public function __construct($lang_key)
	{
		global $txt;
		$this->lang_key = $lang_key;
		parent::__construct('fatal: ' . (isset($txt[$lang_key]) ? $txt[$lang_key] : $lang_key));
	}
}

class DsRedirect extends Exception
{
	public $url;
	public function __construct($url)
	{
		$this->url = $url;
		parent::__construct('redirect: ' . $url);
	}
}

/* ---------------------------------------------------------------- globals */

global $smcFunc, $modSettings, $user_info, $context, $txt, $scripturl,
	$boarddir, $sourcedir, $db_prefix, $db_type, $settings, $options;

$db_prefix = 'smf_';
$db_type = 'sqlite';
$scripturl = 'https://qa.local/index.php';
$boarddir = sys_get_temp_dir() . '/qa-forum-' . getmypid();
$sourcedir = $boarddir . '/Sources';
if (!is_dir($boarddir))
	mkdir($boarddir, 0777, true);

$modSettings = array();
$context = array('character_set' => 'UTF-8', 'session_var' => 'sesc', 'session_id' => 'qa-session', 'linktree' => array());
$txt = array();
$options = array();

// test_current_user() switches this.
function qa_default_user()
{
	return array(
		'id' => 1,
		'name' => 'admin',
		'real_name' => 'Admin',
		'is_admin' => true,
		'is_guest' => false,
		'groups' => array(1),
		'ip' => '127.0.0.1',
	);
}

$user_info = qa_default_user();

/* ------------------------------------------------------------- database */

$qa_pdo = new PDO('sqlite::memory:');
$qa_pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$qa_pdo->exec('PRAGMA foreign_keys = OFF');

function qa_type_to_sqlite($col)
{
	$type = strtolower($col['type']);
	$size = isset($col['size']) ? (int) $col['size'] : 0;

	if (!empty($col['auto']))
		return 'INTEGER PRIMARY KEY AUTOINCREMENT';

	if ($type === 'int' || $type === 'tinyint' || $type === 'smallint' || $type === 'mediumint' || $type === 'bigint' || $type === 'boolean')
		return 'INTEGER';
	if ($type === 'float' || $type === 'double' || $type === 'decimal')
		return 'REAL';

	return 'TEXT';
}

function qa_index_name($table, $cols, $type)
{
	static $n = 0;
	$name = 'idx_' . preg_replace('~[^a-z0-9]~i', '_', $table) . '_' . implode('_', $cols) . '_' . (++$n);
	return strtolower(substr($name, 0, 60));
}

$smcFunc = array();

$smcFunc['db_query'] = function ($options, $query, $params = array()) use ($qa_pdo, $db_prefix) {
	$sql = str_replace('{db_prefix}', $db_prefix, $query);

	// Translate SMF placeholders to PDO named parameters.
	$bind = array();
	$sql = preg_replace_callback('~\{(int|string|float|array_int|array_string|raw):([a-z_0-9]+)\}~i', function ($m) use (&$bind, $params) {
		$type = strtolower($m[1]);
		$name = $m[2];
		if (!array_key_exists($name, $params))
			throw new Exception('Missing query parameter: ' . $name);
		$value = $params[$name];

		if ($type === 'array_int' || $type === 'array_string')
		{
			$values = array_values((array) $value);
			if (empty($values))
				$values = array(0);
			$parts = array();
			foreach ($values as $i => $v)
			{
				$key = $name . '_l' . $i;
				$bind[$key] = $type === 'array_int' ? (int) $v : (string) $v;
				$parts[] = ':' . $key;
			}
			return '(' . implode(', ', $parts) . ')';
		}

		if ($type === 'int')
			$bind[$name] = (int) $value;
		elseif ($type === 'float')
			$bind[$name] = (float) $value;
		elseif ($type === 'raw')
			return (string) $value;
		else
			$bind[$name] = (string) $value;

		return ':' . $name;
	}, $sql);

	if (preg_match('~\{(int|string|float|array_int|array_string|raw):~i', $sql))
		throw new Exception('Untranslated placeholder in query: ' . $sql);

	// SQLite treats backslash as a normal character in LIKE; MySQL and
	// PostgreSQL (SMF's supported engines) both default to backslash as the
	// LIKE escape character. Add it explicitly so escaped wildcard patterns
	// and literal-underscore patterns behave identically.
	$sql = preg_replace('~\bLIKE\s+(:[a-zA-Z_0-9]+)~', 'LIKE $1 ESCAPE \'\\\\\'', $sql);

	$stmt = $qa_pdo->prepare($sql);
	foreach ($bind as $key => $value)
		$stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
	$stmt->execute();

	return $stmt;
};

$smcFunc['db_fetch_assoc'] = function ($stmt) {
	$row = $stmt->fetch(PDO::FETCH_ASSOC);
	return $row === false ? false : $row;
};

$smcFunc['db_fetch_row'] = function ($stmt) {
	$row = $stmt->fetch(PDO::FETCH_NUM);
	return $row === false ? array(false) : $row;
};

$smcFunc['db_free_result'] = function ($stmt) {
	return true;
};

$smcFunc['db_num_rows'] = function ($stmt) {
	return $stmt->rowCount();
};

$smcFunc['db_insert_id'] = function ($table = null) use ($qa_pdo) {
	return (int) $qa_pdo->lastInsertId();
};

$smcFunc['db_insert'] = function ($mode, $table, $cols, $data, $keys) use ($qa_pdo, $db_prefix) {
	if (!isset($data[0]) || !is_array($data[0]))
		$data = array($data);

	$table = str_replace('{db_prefix}', $db_prefix, $table);
	$names = array_keys($cols);
	$rows = array();
	$bind = array();

	foreach ($data as $i => $row)
	{
		$parts = array();
		foreach ($names as $j => $name)
		{
			$key = 'i' . $i . '_' . $name;
			$value = isset($row[$j]) ? $row[$j] : (isset($row[$name]) ? $row[$name] : '');
			$type = strtolower($cols[$name]);
			if ($type === 'int' || $type === 'tinyint' || strpos($type, 'int') !== false)
				$value = (int) $value;
			else
				$value = (string) $value;
			$bind[':' . $key] = $value;
			$parts[] = ':' . $key;
		}
		$rows[] = '(' . implode(', ', $parts) . ')';
	}

	$sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $names) . ') VALUES ' . implode(', ', $rows);
	if ($mode === 'ignore')
		$sql = 'INSERT OR IGNORE INTO ' . $table . ' (' . implode(', ', $names) . ') VALUES ' . implode(', ', $rows);
	elseif ($mode === 'replace')
		$sql = 'INSERT OR REPLACE INTO ' . $table . ' (' . implode(', ', $names) . ') VALUES ' . implode(', ', $rows);

	$stmt = $qa_pdo->prepare($sql);
	foreach ($bind as $key => $value)
		$stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
	$stmt->execute();

	return true;
};

$smcFunc['db_create_table'] = function ($table, $columns, $indexes, $params, $if_exists = 'update') use ($qa_pdo, $db_prefix) {
	$table = str_replace('{db_prefix}', $db_prefix, $table);

	$defs = array();
	foreach ($columns as $col)
	{
		$def = $col['name'] . ' ' . qa_type_to_sqlite($col);
		if (!empty($col['not_null']) && empty($col['auto']))
			$def .= ' NOT NULL';
		if (isset($col['default']) && empty($col['auto']))
			$def .= ' DEFAULT ' . (is_string($col['default']) && !is_numeric($col['default']) ? $qa_pdo->quote($col['default']) : (int) $col['default']);
		$defs[] = $def;
	}

	$pk = array();
	foreach ($columns as $col)
		if (!empty($col['auto']))
			$pk[] = $col['name'];
	if (empty($pk))
		foreach ($indexes as $idx)
			if ($idx['type'] === 'primary')
				$pk = $idx['columns'];
	if (!empty($pk) && count($pk) > 1)
		$defs[] = 'PRIMARY KEY (' . implode(', ', $pk) . ')';

	$qa_pdo->exec('CREATE TABLE IF NOT EXISTS ' . $table . ' (' . implode(', ', $defs) . ')');

	foreach ($indexes as $idx)
	{
		if ($idx['type'] === 'primary' && count($idx['columns']) === 1 && !empty($pk) && count($pk) === 1)
			continue;
		$unique = $idx['type'] === 'unique' ? 'UNIQUE ' : '';
		$qa_pdo->exec('CREATE ' . $unique . 'INDEX IF NOT EXISTS ' . qa_index_name($table, $idx['columns'], $idx['type'])
			. ' ON ' . $table . ' (' . implode(', ', $idx['columns']) . ')');
	}

	return true;
};

$smcFunc['db_drop_table'] = function ($table) use ($qa_pdo, $db_prefix) {
	$table = str_replace('{db_prefix}', $db_prefix, $table);
	$qa_pdo->exec('DROP TABLE IF EXISTS ' . $table);
	return true;
};

$smcFunc['db_escape_wildcard_string'] = function ($string, $translate_characters = array()) {
	return addcslashes((string) $string, '\%_');
};

$smcFunc['db_error'] = function () use ($qa_pdo) {
	return '';
};

$smcFunc['db_transaction'] = function ($type = 'commit') {
	return true;
};

/* ---------------------------------------------------------- SMF helpers */

function qa_reset($fresh = true)
{
	global $qa_pdo, $db_prefix, $modSettings, $context, $user_info;

	$tables = array('settings', 'permissions', 'membergroups', 'members');
	foreach ($tables as $t)
		$qa_pdo->exec('DROP TABLE IF EXISTS ' . $db_prefix . $t);

	$qa_pdo->exec('CREATE TABLE ' . $db_prefix . 'settings (variable VARCHAR(255) PRIMARY KEY, value TEXT NOT NULL)');
	$qa_pdo->exec('CREATE TABLE ' . $db_prefix . 'permissions (id_group INTEGER NOT NULL, permission VARCHAR(64) NOT NULL, add_deny INTEGER NOT NULL DEFAULT 1)');
	$qa_pdo->exec('CREATE TABLE ' . $db_prefix . 'membergroups (id_group INTEGER PRIMARY KEY, group_name VARCHAR(80) NOT NULL, min_posts INTEGER NOT NULL DEFAULT -1)');
	$qa_pdo->exec('CREATE TABLE ' . $db_prefix . 'members (id_member INTEGER PRIMARY KEY, member_name VARCHAR(80) NOT NULL, real_name VARCHAR(80) NOT NULL)');

	$qa_pdo->exec('INSERT INTO ' . $db_prefix . "membergroups (id_group, group_name, min_posts) VALUES (1, 'Administrators', -1), (2, 'Global Moderators', -1), (5, 'VIP', -1), (6, 'Posters', 0)");
	$qa_pdo->exec('INSERT INTO ' . $db_prefix . "members (id_member, member_name, real_name) VALUES (1, 'admin', 'Admin'), (2, 'rumpa', 'Rumpa'), (3, 'member', 'Plain Member'), (4, 'vip', 'VIP Person')");

	// SMF core settings the mod environment relies on.
	$qa_pdo->exec('INSERT INTO ' . $db_prefix . "settings (variable, value) VALUES ('boardurl', 'https://qa.local')");

	$modSettings = array();
	$request = $qa_pdo->query('SELECT variable, value FROM ' . $db_prefix . 'settings');
	foreach ($request->fetchAll(PDO::FETCH_ASSOC) as $row)
		$modSettings[$row['variable']] = $row['value'];

	$context = array('character_set' => 'UTF-8', 'session_var' => 'sesc', 'session_id' => 'qa-session', 'linktree' => array());
	qa_set_user(1);
}

/**
 * Switch the acting user. $group_ids overrides the member's groups.
 */
function qa_set_user($id_member, $group_ids = null)
{
	global $qa_pdo, $db_prefix, $user_info, $modSettings;

	if (empty($id_member))
	{
		$user_info = array('id' => 0, 'name' => 'Guest', 'real_name' => 'Guest', 'is_admin' => false, 'is_guest' => true, 'groups' => array(-1));
		qa_set_permissions(-1);
		return;
	}

	$stmt = $qa_pdo->prepare('SELECT id_member, member_name, real_name FROM ' . $db_prefix . 'members WHERE id_member = ?');
	$stmt->execute(array($id_member));
	$row = $stmt->fetch(PDO::FETCH_ASSOC);
	if (empty($row))
		throw new Exception('No such test member: ' . $id_member);

	$user_info = array(
		'id' => (int) $row['id_member'],
		'name' => $row['member_name'],
		'real_name' => $row['real_name'],
		'is_admin' => $id_member === 1,
		'is_guest' => false,
		'groups' => $group_ids !== null ? array_map('intval', (array) $group_ids) : array($id_member === 1 ? 1 : 0),
		'ip' => '127.0.0.1',
	);

	qa_set_permissions($user_info['is_admin'] ? array('admin') : $user_info['groups']);
}

function qa_set_permissions($what)
{
	global $qa_pdo, $db_prefix, $modSettings;

	// Stored in modSettings-free global; allowedTo reads it.
	$GLOBALS['qa_allowed'] = $what;
}

function qa_grant($perm)
{
	global $qa_allowed;
	if (!in_array('admin', (array) $qa_allowed) && !in_array($perm, (array) $qa_allowed))
		$qa_allowed[] = $perm;
}

function qa_revoke($perm)
{
	global $qa_allowed;
	$qa_allowed = array_values(array_diff((array) $qa_allowed, array($perm)));
}

function allowedTo($permission)
{
	$allowed = isset($GLOBALS['qa_allowed']) ? (array) $GLOBALS['qa_allowed'] : array();

	if (in_array('admin', $allowed))
		return true;

	$permissions = (array) $permission;
	foreach ($permissions as $perm)
		if (in_array($perm, $allowed))
			return true;

	return false;
}

function isAllowedTo($permission)
{
	if (!allowedTo($permission))
		fatal_lang_error('ds_err_not_allowed', false);
}

function fatal_lang_error($error, $log = 'always', $sprintf = array())
{
	throw new DsFatalError($error);
}

function checkSession($type = 'post', $from_action = '', $is_fatal = true)
{
	return true;
}

function verifyToken($action, $type = 'post')
{
	return true;
}

function createToken($action, $type = 'post')
{
	global $context;
	$context[$action . '_token'] = 'qa-token-' . $action;
	$context[$action . '_token_var'] = $action . '_token_var';
	return true;
}

function redirectexit($url = '', $permanent = false)
{
	throw new DsRedirect($url);
}

function updateSettings($changeArray, $updateArray = false)
{
	global $qa_pdo, $db_prefix, $modSettings;

	if (!is_array($changeArray) || empty($changeArray))
		return;

	$stmt = $qa_pdo->prepare('INSERT OR REPLACE INTO ' . $db_prefix . 'settings (variable, value) VALUES (?, ?)');
	foreach ($changeArray as $variable => $value)
	{
		if ($value === null)
			continue;
		$stmt->execute(array($variable, (string) $value));
		$modSettings[$variable] = (string) $value;
	}
}

function constructPageIndex($base_url, &$start, $max_value, $num_per_page, $flexible_start = false)
{
	$pages = (int) ceil($max_value / max(1, $num_per_page));
	return 'PAGES[' . $pages . ']';
}

function timeformat($time, $show_today = true)
{
	return gmdate('Y-m-d H:i', (int) $time);
}

function send_http_status($status)
{
	return true;
}

function loadLanguage($name, $lang = '', $fatal = true)
{
	global $txt;
	if (strpos((string) $name, 'DownloadSystem') !== false && empty($txt['ds_menu']))
		include dirname(__DIR__) . '/Themes/default/languages/DownloadSystem.english.php';
	return true;
}

function loadTemplate($name)
{
	return true;
}

function loadCSSFile($name, $params = array(), $id = '')
{
	return true;
}

function loadJavaScriptFile($name, $params = array(), $id = '')
{
	return true;
}

function ob_clean_all()
{
	while (@ob_get_level() > 0)
		@ob_end_clean();
}

function call_integration_hook($hook, $params = array())
{
	return array();
}
