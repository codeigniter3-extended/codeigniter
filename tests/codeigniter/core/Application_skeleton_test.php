<?php

class Application_skeleton_test extends CI_TestCase {

	/**
	 * All shipped application PHP files and the front controller must be valid
	 * PHP on every supported runtime.
	 */
	public function test_application_skeleton_php_files_lint()
	{
		$files = $this->application_php_files();
		$this->assertTrue(count($files) > 0, 'Expected shipped application PHP files.');

		$binary = $this->_find_php_binary('php');
		if ($binary === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		foreach ($files as $file)
		{
			$response = $this->run_php_lint($binary, $file);
			$this->assertSame(
				0,
				$response['exit_code'],
				'Lint failed for '.$file."\n".$response['output']
			);
			$this->assertStringContains('No syntax errors detected', $response['output']);
		}
	}

	// ------------------------------------------------------------------------

	/**
	 * Boot the shipped skeleton with full error reporting and ensure the
	 * default route renders without warnings, notices, or deprecations.
	 */
	public function test_application_skeleton_default_route_boots_without_errors()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
chdir({$project_base});
\$_SERVER['REQUEST_URI'] = '/';
\$_SERVER['SCRIPT_NAME'] = '/index.php';
\$_SERVER['PHP_SELF'] = '/index.php';
\$_SERVER['HTTP_HOST'] = 'localhost';
\$_SERVER['SERVER_NAME'] = 'localhost';
\$_SERVER['REQUEST_METHOD'] = 'GET';
ob_start();
require {$project_base}.'index.php';
echo ob_get_clean();
PHP;

		$response = $this->run_php_cli($script, array(), array(
			'error_reporting' => '-1',
			'display_errors' => 'stderr'
		));

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['output']."\n".$response['stderr']);
		$this->assertSame('', trim($response['stderr']), $response['stderr']);
		$this->assertStringContains('Welcome to CodeIgniter', $response['output']);
		$this->assertTrue(
			strpos($response['output'], 'A PHP Error was encountered') === FALSE,
			$response['output']
		);
	}

	// ------------------------------------------------------------------------

	/**
	 * Boot the shipped skeleton through a CLI request and ensure the requested
	 * controller renders without warnings, notices, or deprecations.
	 */
	public function test_application_skeleton_cli_request_boots_without_errors()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
chdir({$project_base});
\$_SERVER['argv'] = array('index.php', 'welcome');
\$_SERVER['argc'] = 2;
require {$project_base}.'index.php';
PHP;

		$response = $this->run_php_cli($script, array(), array(
			'error_reporting' => '-1',
			'display_errors' => 'stderr'
		));

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['output']."\n".$response['stderr']);
		$this->assertSame('', trim($response['stderr']), $response['stderr']);
		$this->assertStringContains('Welcome to CodeIgniter', $response['output']);
		$this->assertTrue(
			strpos($response['output'], 'A PHP Error was encountered') === FALSE,
			$response['output']
		);
	}

	// ------------------------------------------------------------------------

	/**
	 * An unknown CLI route must render the shipped CLI 404 page cleanly.
	 */
	public function test_application_skeleton_cli_unknown_route_error_page()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
chdir({$project_base});
\$_SERVER['argv'] = array('index.php', 'missing/controller');
\$_SERVER['argc'] = 2;
require {$project_base}.'index.php';
PHP;

		$response = $this->run_php_cli($script, array(), array(
			'error_reporting' => '-1',
			'display_errors' => 'stderr'
		));

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(4, $response['exit_code'], $response['output']."\n".$response['stderr']);
		$this->assertSame('', trim($response['stderr']), $response['stderr']);
		$this->assertStringContains('ERROR: Not Found', $response['output']);
		$this->assertStringContains('The controller/method pair you requested was not found.', $response['output']);
		$this->assertTrue(
			strpos($response['output'], 'A PHP Error was encountered') === FALSE,
			$response['output']
		);
	}

	// ------------------------------------------------------------------------

	/**
	 * An unknown HTTP route must return status 404 and render the HTML error
	 * template without leaking PHP warnings or notices.
	 */
	public function test_application_skeleton_http_unknown_route_error_page()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
chdir({$project_base});
require {$project_base}.'index.php';
PHP;

		$response = $this->run_php_cgi($script, array(
			'REQUEST_URI' => '/missing/controller',
			'REQUEST_METHOD' => 'GET'
		));

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(4, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame(404, $response['status']);
		$this->assertStringContains('404 Page Not Found', $response['body']);
		$this->assertStringContains('The page you requested was not found.', $response['body']);
		$this->assertTrue(
			strpos($response['body'], 'A PHP Error was encountered') === FALSE,
			$response['body']
		);
	}

	// ------------------------------------------------------------------------

	/**
	 * The default HTTP route must render the welcome page with status 200 and
	 * without leaking PHP warnings or notices.
	 */
	public function test_application_skeleton_http_default_route_renders_welcome()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
chdir({$project_base});
require {$project_base}.'index.php';
PHP;

		$response = $this->run_php_cgi($script, array(
			'REQUEST_URI' => '/',
			'REQUEST_METHOD' => 'GET',
			'CI_ENV' => 'development'
		));

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame(200, $response['status']);
		$this->assertStringContains('Welcome to CodeIgniter', $response['body']);
		$this->assertStringContains('application/views/welcome_message.php', $response['body']);
		$this->assertTrue(
			strpos($response['body'], 'A PHP Error was encountered') === FALSE,
			$response['body']
		);
	}

	// ------------------------------------------------------------------------

	/**
	 * Every shipped application config file must load cleanly under full error
	 * reporting and provide the expected defaults used by the skeleton.
	 */
	public function test_application_skeleton_config_files_load_without_errors()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
error_reporting(-1);
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('ENVIRONMENT', 'development');
\$files = glob({$project_base}.'application/config/*.php');
sort(\$files);
foreach (\$files as \$file)
{
    \$load = function () use (\$file) { require \$file; };
    \$load();
}
require {$project_base}.'application/config/config.php';
\$config_values = \$config;
require {$project_base}.'application/config/database.php';
require {$project_base}.'application/config/routes.php';
require {$project_base}.'application/config/autoload.php';
require {$project_base}.'application/config/migration.php';
echo json_encode(array(
    'count' => count(\$files),
    'base_url' => \$config_values['base_url'],
    'index_page' => \$config_values['index_page'],
    'uri_protocol' => \$config_values['uri_protocol'],
    'charset' => \$config_values['charset'],
    'dbdriver' => \$db['default']['dbdriver'],
    'default_controller' => \$route['default_controller'],
    'autoload_libraries' => \$autoload['libraries'],
    'migration_version' => \$config['migration_version']
));
PHP;

		$response = $this->run_php_cli($script, array(), array(
			'error_reporting' => '-1',
			'display_errors' => 'stderr'
		));

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['output']."\n".$response['stderr']);
		$this->assertSame('', trim($response['stderr']), $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output']);
		$this->assertSame(14, $data['count']);
		$this->assertSame('', $data['base_url']);
		$this->assertSame('index.php', $data['index_page']);
		$this->assertSame('REQUEST_URI', $data['uri_protocol']);
		$this->assertSame('UTF-8', $data['charset']);
		$this->assertSame('mysqli', $data['dbdriver']);
		$this->assertSame('welcome', $data['default_controller']);
		$this->assertSame(array(), $data['autoload_libraries']);
		$this->assertTrue(is_int($data['migration_version']));
	}

	// ------------------------------------------------------------------------

	/**
	 * @return	array
	 */
	private function application_php_files()
	{
		$files = array(PROJECT_BASE.'index.php');
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator(PROJECT_BASE.'application', FilesystemIterator::SKIP_DOTS)
		);

		foreach ($iterator as $file)
		{
			if ($file->isFile() && substr($file->getFilename(), -4) === '.php')
			{
				$files[] = $file->getPathname();
			}
		}

		sort($files);
		return $files;
	}

	// ------------------------------------------------------------------------

	/**
	 * @param	string	$binary
	 * @param	string	$file
	 * @return	array
	 */
	private function run_php_lint($binary, $file)
	{
		$command = escapeshellarg($binary).' -l '.escapeshellarg($file);
		$descriptors = array(
			0 => array('pipe', 'r'),
			1 => array('pipe', 'w'),
			2 => array('pipe', 'w')
		);

		$process = proc_open($command, $descriptors, $pipes);
		if ( ! is_resource($process))
		{
			$this->fail('Unable to start PHP CLI to lint '.$file);
		}

		fclose($pipes[0]);
		$stdout = stream_get_contents($pipes[1]);
		fclose($pipes[1]);
		$stderr = stream_get_contents($pipes[2]);
		fclose($pipes[2]);

		return array(
			'output' => trim($stdout."\n".$stderr),
			'exit_code' => proc_close($process)
		);
	}

}
