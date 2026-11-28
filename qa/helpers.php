<?php

/**
 * Tiny assertion collector for the QA suite.
 */

class QaCollector
{
	public $pass = 0;
	public $fail = 0;
	public $failures = array();
	public $group = '';

	public function group($name)
	{
		$this->group = $name;
	}

	public function ok($condition, $label)
	{
		if ($condition)
		{
			$this->pass++;
			echo "  [PASS] " . $this->group . ' - ' . $label . "\n";
		}
		else
		{
			$this->fail++;
			$this->failures[] = $this->group . ' - ' . $label;
			echo "  [FAIL] " . $this->group . ' - ' . $label . "\n";
		}
		return (bool) $condition;
	}

	public function eq($expected, $actual, $label)
	{
		$ok = $expected === $actual;
		if (!$ok)
			$label .= ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')';
		return $this->ok($ok, $label);
	}

	public function fatal($fn, $lang_key, $label)
	{
		try
		{
			call_user_func($fn);
			return $this->ok(false, $label . ' (no error raised)');
		}
		catch (DsFatalError $e)
		{
			return $this->ok($e->lang_key === $lang_key, $label . ' [' . $e->lang_key . ']');
		}
	}
}

/**
 * Run a delivery scenario in a child PHP process; returns
 * array('mark' => string-after-MARK, 'result' => array|null, 'code' => int).
 */
function qa_run_scenario($name)
{
	$php = PHP_BINARY;
	$storage = sys_get_temp_dir() . '/qa-storage-' . getmypid();
	$cmd = 'QA_STORAGE=' . escapeshellarg($storage) . ' ' . escapeshellarg($php) . ' ' . escapeshellarg(__DIR__ . '/scenario.php') . ' ' . escapeshellarg($name) . ' 2>&1';
	$out = shell_exec($cmd);
	$code = 0;

	$mark = '';
	if (strpos($out, 'MARK') !== false)
	{
		list (, $after) = explode('MARK', $out, 2);
		$mark = $after;
	}

	$result = null;
	if (preg_match_all('~RESULT:(\{.*?\})~s', $out, $m))
		$result = json_decode(end($m[1]), true);

	return array('out' => $out, 'mark' => $mark, 'result' => $result);
}
