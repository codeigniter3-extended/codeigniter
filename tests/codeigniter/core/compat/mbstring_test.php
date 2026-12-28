<?php

class mbstring_test extends CI_TestCase {

	public function set_up()
	{
		$this->ci_set_config('charset', 'UTF-8');
	}

	public function test_bootstrap()
	{
		if (MB_ENABLED)
		{
			return $this->markTestSkipped('ext/mbstring is loaded');
		}

		$this->assertTrue(function_exists('mb_strlen'));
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
		$this->assertEquals(ICONV_ENABLED ? 'стинг' : 'естинг', mb_substr('тестинг', 2, NULL, 'UTF-8'));
		$this->assertEquals(ICONV_ENABLED ? 'нг' : 'г', mb_substr('тестинг', -2, NULL, 'UTF-8'));
		$this->assertEquals(ICONV_ENABLED ? 'ст' : 'е', mb_substr('тестинг', 2, 2, 'UTF-8'));
	}

	// ------------------------------------------------------------------------

	public function test_null_inputs_with_compat_fallback_no_deprecation()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function log_message(\$level, \$message) { return TRUE; }
function config_item(\$item) { return \$item === 'charset' ? 'UTF-8' : NULL; }
define('MB_ENABLED', FALSE);
define('ICONV_ENABLED', TRUE);
\$errors = array();
set_error_handler(function (\$severity, \$message) use (&\$errors)
{
	\$errors[] = \$severity.': '.\$message;
	return TRUE;
});
require BASEPATH.'core/compat/mbstring.php';
\$result = array(
	'strlen' => mb_strlen(NULL),
	'strpos' => mb_strpos(NULL, 'a'),
	'substr' => mb_substr(NULL, 0, 2),
	'errors' => \$errors
);
echo json_encode(\$result);
PHP;

		$response = $this->run_php_cli($script, array(), array(
			'disable_functions' => 'mb_strlen,mb_strpos,mb_substr'
		));
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		if ($response['exit_code'] !== 0 && strpos($response['output'].$response['stderr'], 'Cannot redeclare') !== FALSE)
		{
			$this->markTestSkipped('PHP '.PHP_VERSION.' cannot disable statically compiled mbstring functions.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertSame(0, $data['strlen']);
		$this->assertFalse($data['strpos']);
		$this->assertSame('', $data['substr']);
		$this->assertSame(array(), $data['errors']);
	}

	// ------------------------------------------------------------------------

	public function test_null_inputs_without_iconv_fallback_no_deprecation()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function log_message(\$level, \$message) { return TRUE; }
function config_item(\$item) { return \$item === 'charset' ? 'UTF-8' : NULL; }
define('MB_ENABLED', FALSE);
define('ICONV_ENABLED', FALSE);
\$errors = array();
set_error_handler(function (\$severity, \$message) use (&\$errors)
{
	\$errors[] = \$severity.': '.\$message;
	return TRUE;
});
require BASEPATH.'core/compat/mbstring.php';
\$result = array(
	'strlen' => mb_strlen(NULL),
	'strpos' => mb_strpos(NULL, 'a'),
	'substr' => mb_substr(NULL, 0, 2),
	'errors' => \$errors
);
echo json_encode(\$result);
PHP;

		$response = $this->run_php_cli($script, array(), array(
			'disable_functions' => 'mb_strlen,mb_strpos,mb_substr'
		));
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		if ($response['exit_code'] !== 0 && strpos($response['output'].$response['stderr'], 'Cannot redeclare') !== FALSE)
		{
			$this->markTestSkipped('PHP '.PHP_VERSION.' cannot disable statically compiled mbstring functions.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertSame(0, $data['strlen']);
		$this->assertFalse($data['strpos']);
		$this->assertSame('', $data['substr']);
		$this->assertSame(array(), $data['errors']);
	}

}
