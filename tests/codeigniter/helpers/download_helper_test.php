<?php

class Download_helper_test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('download');
	}

	// --------------------------------------------------------------------

	public function test_force_download()
	{
		// Invalid arguments return early without sending a response.
		$this->assertNull(force_download('', 'data'));
		$this->assertNull(force_download('file.txt', ''));

		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function &get_mimes()
{
	static \$mimes = array('txt' => 'text/plain', 'bin' => array('application/octet-stream'));
	return \$mimes;
}
require BASEPATH.'helpers/download_helper.php';
force_download('report.txt', 'hello download', TRUE);
echo 'unreachable';
PHP;

		$response = $this->run_php_cgi($script, array('REQUEST_METHOD' => 'GET'));
		$is_cgi = ($response !== FALSE);

		if ( ! $is_cgi)
		{
			$response = $this->run_php_cli($script);
		}

		if ($response === FALSE)
		{
			$this->fail('PHP CLI or CGI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('hello download', $response['body']);

		if ($is_cgi)
		{
			$this->assertArrayHasKey('content-type', $response['headers']);
			$this->assertStringContains('text/plain', $response['headers']['content-type'][0]);
			$this->assertSame('attachment; filename="report.txt"', $response['headers']['content-disposition'][0]);
			$this->assertSame('14', $response['headers']['content-length'][0]);
		}

		$file_script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function &get_mimes()
{
	static \$mimes = array();
	return \$mimes;
}
require BASEPATH.'helpers/download_helper.php';
\$file = tempnam(sys_get_temp_dir(), 'ci_download_');
file_put_contents(\$file, 'file contents');
register_shutdown_function('unlink', \$file);
force_download(\$file, NULL, FALSE);
echo 'unreachable';
PHP;

		$response = $this->run_php_cgi($file_script, array('REQUEST_METHOD' => 'GET'));
		$is_cgi = ($response !== FALSE);

		if ( ! $is_cgi)
		{
			$response = $this->run_php_cli($file_script);
		}

		if ($response === FALSE)
		{
			$this->fail('PHP CLI or CGI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('file contents', $response['body']);

		if ($is_cgi)
		{
			$this->assertSame('application/octet-stream', $response['headers']['content-type'][0]);
			$this->assertStringContains('attachment; filename="ci_download_', $response['headers']['content-disposition'][0]);
			$this->assertSame('13', $response['headers']['content-length'][0]);
		}
	}

}
