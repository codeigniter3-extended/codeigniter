<?php

class CodeIgniter_test extends CI_TestCase {

	public function test_public_controller_method_does_not_leave_reflection_global()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('ENVIRONMENT', 'testing');
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('VIEWPATH', APPPATH.'views/');
define('SELF', 'index.php');
define('FCPATH', {$project_base});
define('SYSDIR', 'system');
require_once BASEPATH.'core/CodeIgniter.php';
echo 'REFLECTION_GLOBAL='.(isset(\$GLOBALS['reflection']) ? get_class(\$GLOBALS['reflection']) : 'none');
PHP;

		$response = $this->run_php_cgi($script);

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertStringContains('REFLECTION_GLOBAL=none', $response['body']);
	}

	// --------------------------------------------------------------------

	public function test_version_is_3116_dev()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('ENVIRONMENT', 'testing');
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('VIEWPATH', APPPATH.'views/');
define('SELF', 'index.php');
define('FCPATH', {$project_base});
define('SYSDIR', 'system');
require_once BASEPATH.'core/CodeIgniter.php';
echo 'VERSION='.CI_VERSION;
PHP;

		$response = $this->run_php_cgi($script);

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertStringContains('VERSION=3.1.16-dev', $response['body']);
	}

}
