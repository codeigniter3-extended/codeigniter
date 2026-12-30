<?php

class Download_helper_test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('download');
	}

	// --------------------------------------------------------------------

	protected function _run_script($script, $env = array())
	{
		$response = $this->run_php_cgi($script, $env);
		$is_cgi = ($response !== FALSE);

		if ( ! $is_cgi)
		{
			$response = $this->run_php_cli($script);
		}

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI or CGI binary is not available.');
		}

		return array($response, $is_cgi);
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

	// --------------------------------------------------------------------

	public function test_force_download_returns_early_for_invalid_inputs()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function &get_mimes()
{
	static \$mimes = array('txt' => 'text/plain');
	return \$mimes;
}
require BASEPATH.'helpers/download_helper.php';
force_download('file.txt', '');
force_download('', 'data');
force_download('missing-file.txt', NULL);
force_download('noextension', 'data', TRUE);
force_download('report.', 'data', TRUE);
echo 'returned';
PHP;

		list($response, $is_cgi) = $this->_run_script($script, array('REQUEST_METHOD' => 'GET'));

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('returned', $response['body']);

		if ($is_cgi)
		{
			$this->assertFalse(isset($response['headers']['content-disposition']));
		}
	}

	// --------------------------------------------------------------------

	public function test_force_download_mime_selection_and_output_buffer_cleanup()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function &get_mimes()
{
	static \$mimes = array(
		'bin' => array('application/zip', 'application/octet-stream'),
		'txt' => 'text/plain'
	);
	return \$mimes;
}
require BASEPATH.'helpers/download_helper.php';
ob_start();
echo 'stale buffer';
force_download(getenv('CI_FILENAME'), 'payload', getenv('CI_SET_MIME') === '1');
echo 'unreachable';
PHP;

		list($response, $is_cgi) = $this->_run_script($script, array(
			'REQUEST_METHOD' => 'GET',
			'CI_FILENAME' => 'archive.bin',
			'CI_SET_MIME' => '1'
		));

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('payload', $response['body']);

		if ($is_cgi)
		{
			$this->assertSame('application/zip', $response['headers']['content-type'][0]);
			$this->assertSame('attachment; filename="archive.bin"', $response['headers']['content-disposition'][0]);
			$this->assertSame('7', $response['headers']['content-length'][0]);
		}

		list($response, $is_cgi) = $this->_run_script($script, array(
			'REQUEST_METHOD' => 'GET',
			'CI_FILENAME' => 'data.unknown',
			'CI_SET_MIME' => '1'
		));

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('payload', $response['body']);

		if ($is_cgi)
		{
			$this->assertSame('application/octet-stream', $response['headers']['content-type'][0]);
			$this->assertSame('attachment; filename="data.unknown"', $response['headers']['content-disposition'][0]);
		}

		list($response, $is_cgi) = $this->_run_script($script, array(
			'REQUEST_METHOD' => 'GET',
			'CI_FILENAME' => 'noextension',
			'CI_SET_MIME' => '0'
		));

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('payload', $response['body']);

		if ($is_cgi)
		{
			$this->assertSame('application/octet-stream', $response['headers']['content-type'][0]);
			$this->assertSame('attachment; filename="noextension"', $response['headers']['content-disposition'][0]);
		}
	}

	// --------------------------------------------------------------------

	public function test_force_download_uppercases_extension_for_legacy_android()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function &get_mimes()
{
	static \$mimes = array('txt' => 'text/plain');
	return \$mimes;
}
require BASEPATH.'helpers/download_helper.php';
force_download('report.txt', 'data', TRUE);
PHP;

		$legacy = $this->run_php_cgi($script, array(
			'REQUEST_METHOD' => 'GET',
			'HTTP_USER_AGENT' => 'Mozilla/5.0 (Linux; U; Android 2.1; en-us) AppleWebKit/525.10+'
		));
		$modern = $this->run_php_cgi($script, array(
			'REQUEST_METHOD' => 'GET',
			'HTTP_USER_AGENT' => 'Mozilla/5.0 (Linux; Android 4.0.4; Galaxy Nexus) AppleWebKit/535.19'
		));

		if ($legacy === FALSE OR $modern === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $legacy['exit_code'], $legacy['stderr']);
		$this->assertSame('attachment; filename="report.TXT"', $legacy['headers']['content-disposition'][0]);
		$this->assertSame('attachment; filename="report.txt"', $modern['headers']['content-disposition'][0]);
		$this->assertSame('data', $legacy['body']);
	}

	// --------------------------------------------------------------------

	public function test_force_download_escapes_quotes_and_backslashes_in_filename()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function &get_mimes()
{
	static \$mimes = array();
	return \$mimes;
}
require BASEPATH.'helpers/download_helper.php';
force_download(getenv('CI_FILENAME'), 'payload', FALSE);
PHP;

		list($response, $is_cgi) = $this->_run_script($script, array(
			'REQUEST_METHOD' => 'GET',
			'CI_FILENAME' => 'report"; filename="evil\\.txt'
		));

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('payload', $response['body']);

		if ($is_cgi)
		{
			$this->assertSame(
				'attachment; filename="report\\"; filename=\\"evil\\\\.txt"',
				$response['headers']['content-disposition'][0]
			);
		}
	}

	// --------------------------------------------------------------------

	public function test_force_download_strips_line_breaks_from_filename()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function &get_mimes()
{
	static \$mimes = array();
	return \$mimes;
}
require BASEPATH.'helpers/download_helper.php';
force_download(getenv('CI_FILENAME'), 'payload', FALSE);
PHP;

		list($response, $is_cgi) = $this->_run_script($script, array(
			'REQUEST_METHOD' => 'GET',
			'CI_FILENAME' => "report\r\nX-Injected: yes.txt"
		));

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('payload', $response['body']);

		if ($is_cgi)
		{
			$this->assertSame(
				'attachment; filename="reportX-Injected: yes.txt"',
				$response['headers']['content-disposition'][0]
			);
			$this->assertArrayNotHasKey('x-injected', $response['headers']);
		}
	}

	// --------------------------------------------------------------------

	public function test_force_download_handles_null_filename_without_php_errors()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$errors_file = tempnam(sys_get_temp_dir(), 'ci_download_errors_');
		$exported_errors_file = var_export($errors_file, TRUE);
		register_shutdown_function(function () use ($errors_file)
		{
			@unlink($errors_file);
		});

		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function &get_mimes()
{
	static \$mimes = array();
	return \$mimes;
}
\$errors = array();
set_error_handler(function (\$severity, \$message) use (&\$errors)
{
	\$errors[] = \$severity.': '.\$message;
	return TRUE;
});
register_shutdown_function(function () use (&\$errors)
{
	file_put_contents({$exported_errors_file}, json_encode(\$errors));
});
require BASEPATH.'helpers/download_helper.php';
force_download(NULL, NULL);
force_download(NULL, 'data');
PHP;

		list($response, $is_cgi) = $this->_run_script($script, array('REQUEST_METHOD' => 'GET'));

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('data', $response['body']);
		$this->assertSame('[]', file_get_contents($errors_file));
	}

}
