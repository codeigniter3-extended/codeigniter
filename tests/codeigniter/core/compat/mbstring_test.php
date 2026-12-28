<?php

class mbstring_test extends CI_TestCase {

	public function set_up()
	{
		$this->ci_set_config('charset', 'UTF-8');
	}

	public function test_bootstrap()
	{
		$this->assertTrue(function_exists('mb_strlen'));
		$this->assertTrue(function_exists('mb_strpos'));
		$this->assertTrue(function_exists('mb_substr'));
	}

	// ------------------------------------------------------------------------

	/**
	 * @depends	test_bootstrap
	 */
	public function test_mb_strlen()
	{
		$this->assertEquals(ICONV_ENABLED ? 4 : 8, mb_strlen('тест'));
		$this->assertEquals(ICONV_ENABLED ? 4 : 8, mb_strlen('тест', 'UTF-8'));
	}

	// ------------------------------------------------------------------------

	/**
	 * @depends	test_bootstrap
	 */
	public function test_mb_strpos()
	{
		$this->assertEquals(ICONV_ENABLED ? 2 : 4, mb_strpos('тест', 'с'));
		$this->assertFalse(mb_strpos('тест', 'с', 3));
		$this->assertEquals(ICONV_ENABLED ? 2 : 4, mb_strpos('тест', 'с', 1, 'UTF-8'));
	}

	// ------------------------------------------------------------------------

	/**
	 * @depends	test_bootstrap
	 */
	public function test_mb_substr()
	{
		$this->assertEquals(ICONV_ENABLED ? 'стинг' : 'естинг', mb_substr('тестинг', 2));
		$this->assertEquals(ICONV_ENABLED ? 'нг' : 'г', mb_substr('тестинг', -2));
		$this->assertEquals(ICONV_ENABLED ? 'ст' : 'е', mb_substr('тестинг', 2, 2));

		// Native PHP 5.3 mb_substr() treats an explicit NULL length as 0.
		$null_length = (MB_ENABLED && ! is_php('5.4')) ? '' : (ICONV_ENABLED ? 'стинг' : 'естинг');
		$null_length_negative = (MB_ENABLED && ! is_php('5.4')) ? '' : (ICONV_ENABLED ? 'нг' : 'г');
		$this->assertEquals($null_length, mb_substr('тестинг', 2, NULL, 'UTF-8'));
		$this->assertEquals($null_length_negative, mb_substr('тестинг', -2, NULL, 'UTF-8'));
		$this->assertEquals(ICONV_ENABLED ? 'ст' : 'е', mb_substr('тестинг', 2, 2, 'UTF-8'));
	}

	// ------------------------------------------------------------------------

	public function test_compat_fallback_functions_with_iconv()
	{
		$script = $this->compat_script(TRUE, FALSE);
		$result = $this->run_mbstring_fallback_script($script);
		$this->assertTrue($result['checks'] >= 14, 'Expected at least 14 checks, got '.$result['checks']);
	}

	// ------------------------------------------------------------------------

	public function test_compat_fallback_functions_without_iconv()
	{
		$script = $this->compat_script(FALSE, FALSE);
		$result = $this->run_mbstring_fallback_script($script);
		$this->assertTrue($result['checks'] >= 14, 'Expected at least 14 checks, got '.$result['checks']);
	}

	// ------------------------------------------------------------------------

	public function test_null_inputs_with_compat_fallback_no_deprecation()
	{
		$script = $this->compat_script(TRUE, TRUE);
		$result = $this->run_mbstring_fallback_script($script);
		$this->assertTrue($result['checks'] >= 4, 'Expected at least 4 checks, got '.$result['checks']);
	}

	// ------------------------------------------------------------------------

	public function test_null_inputs_without_iconv_fallback_no_deprecation()
	{
		$script = $this->compat_script(FALSE, TRUE);
		$result = $this->run_mbstring_fallback_script($script);
		$this->assertTrue($result['checks'] >= 4, 'Expected at least 4 checks, got '.$result['checks']);
	}

	// ------------------------------------------------------------------------

	/**
	 * Build a subprocess script that loads the mbstring compat file with native
	 * mb_* functions disabled.
	 *
	 * @param	bool	$iconv_enabled
	 * @param	bool	$null_inputs_only
	 * @return	string
	 */
	private function compat_script($iconv_enabled, $null_inputs_only)
	{
		$assertions = var_export(PROJECT_BASE.'tests/mocks/compat_assertions.php', TRUE);
		$baspath = var_export(PROJECT_BASE.'system/', TRUE);
		$compat = var_export(PROJECT_BASE.'system/core/compat/mbstring.php', TRUE);
		$iconv = $iconv_enabled ? 'TRUE' : 'FALSE';

		$body = $null_inputs_only
			? <<<'BODY'
$errors = array();
set_error_handler(function ($severity, $message) use (&$errors)
{
	$errors[] = $severity.': '.$message;
	return TRUE;
});
$result = array(
	'strlen' => mb_strlen(NULL),
	'strpos' => mb_strpos(NULL, 'a'),
	'substr' => mb_substr(NULL, 0, 2)
);
restore_error_handler();

ci_test_assert_same(0, $result['strlen']);
ci_test_assert_false($result['strpos']);
ci_test_assert_same('', $result['substr']);
ci_test_assert_same(array(), $errors);
BODY
			: <<<'BODY'
ci_test_assert_true(function_exists('mb_strlen'));
ci_test_assert_true(function_exists('mb_strpos'));
ci_test_assert_true(function_exists('mb_substr'));
ci_test_assert_equals(ICONV_ENABLED ? 4 : 8, mb_strlen('тест'));
ci_test_assert_equals(ICONV_ENABLED ? 4 : 8, mb_strlen('тест', 'UTF-8'));
ci_test_assert_equals(ICONV_ENABLED ? 2 : 4, mb_strpos('тест', 'с'));
ci_test_assert_equals(ICONV_ENABLED ? FALSE : 4, mb_strpos('тест', 'с', 3));
ci_test_assert_equals(ICONV_ENABLED ? 2 : 4, mb_strpos('тест', 'с', 1, 'UTF-8'));
ci_test_assert_equals(ICONV_ENABLED ? 'стинг' : 'естинг', mb_substr('тестинг', 2));
ci_test_assert_equals(ICONV_ENABLED ? 'нг' : 'г', mb_substr('тестинг', -2));
ci_test_assert_equals(ICONV_ENABLED ? 'ст' : 'е', mb_substr('тестинг', 2, 2));
ci_test_assert_equals(ICONV_ENABLED ? 'стинг' : 'естинг', mb_substr('тестинг', 2, NULL, 'UTF-8'));
ci_test_assert_equals(ICONV_ENABLED ? 'нг' : 'г', mb_substr('тестинг', -2, NULL, 'UTF-8'));
ci_test_assert_equals(ICONV_ENABLED ? 'ст' : 'е', mb_substr('тестинг', 2, 2, 'UTF-8'));
BODY;

		return <<<PHP
require {$assertions};
define('BASEPATH', {$baspath});
function log_message(\$level, \$message) { return TRUE; }
function config_item(\$item) { return \$item === 'charset' ? 'UTF-8' : NULL; }
define('MB_ENABLED', FALSE);
define('ICONV_ENABLED', {$iconv});
require {$compat};
{$body}
ci_test_finish();
PHP;
	}

	// ------------------------------------------------------------------------

	/**
	 * @param	string	$script
	 * @return	array
	 */
	private function run_mbstring_fallback_script($script)
	{
		$response = $this->run_php_cli($script, array(), array(
			'disable_functions' => 'mb_strlen,mb_strpos,mb_substr'
		));
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$combined = $response['output'].$response['stderr'];
		if ($response['exit_code'] !== 0 && strpos($combined, 'Cannot redeclare') !== FALSE)
		{
			$this->markTestSkipped('PHP '.PHP_VERSION.' cannot disable statically compiled mbstring functions.');
		}

		$this->assertSame(0, $response['exit_code'], $combined);
		$this->assertSame('', trim($response['stderr']), $combined);

		$data = json_decode(trim($response['output']), TRUE);
		$this->assertTrue(is_array($data), $combined);
		$this->assertSame(array(), $data['failures'], json_encode($data['failures']));
		$this->assertTrue($data['checks'] > 0, 'Expected at least one check');

		return $data;
	}

}
