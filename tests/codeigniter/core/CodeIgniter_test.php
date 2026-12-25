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

	public function test_null_charset_configuration_does_not_emit_php_errors()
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
function config_item(\$item) { return NULL; }
\$errors = array();
set_error_handler(function (\$severity, \$message) use (&\$errors)
{
	\$errors[] = \$severity.': '.\$message;
	return TRUE;
});
register_shutdown_function(function () use (&\$errors)
{
	echo "\nERRORS=".json_encode(\$errors);
});
require_once BASEPATH.'core/CodeIgniter.php';
PHP;

		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['output']);
		$this->assertStringContains('ERRORS=[]', $response['output']);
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
