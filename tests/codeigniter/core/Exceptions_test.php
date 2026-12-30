<?php

class Exceptions_test extends CI_TestCase {

	public function set_up()
	{
		foreach (array('error_general', 'error_404', 'error_exception', 'error_php') as $view)
		{
			$this->ci_vfs_clone('application/views/errors/html/'.$view.'.php');
		}

		$this->ci_set_config('error_views_path', '');
	}

	// --------------------------------------------------------------------

	public function test_show_error_html_output()
	{
		$exceptions = new CI_Exceptions();
		$this->assertSame(ob_get_level(), $exceptions->ob_level);

		$level = ob_get_level();
		$output = $exceptions->show_error('My Heading', 'My Message');

		$this->assertSame($level, ob_get_level());
		$this->assertStringContains('<h1>My Heading</h1>', $output);
		$this->assertStringContains('<p>My Message</p>', $output);

		$output = $exceptions->show_error('Array Heading', array('First', 'Second'), 'error_404', 404);
		$this->assertStringContains('<h1>Array Heading</h1>', $output);
		$this->assertStringContains('<p>First</p><p>Second</p>', $output);
	}

	// --------------------------------------------------------------------

	public function test_show_error_escapes_html_in_html_output()
	{
		$exceptions = new CI_Exceptions();
		$output = $exceptions->show_error(
			'<script>alert("heading")</script>',
			array('<b>First</b>', 'Second & "third"')
		);

		$this->assertStringContains('<h1>&lt;script&gt;alert(&quot;heading&quot;)&lt;/script&gt;</h1>', $output);
		$this->assertStringContains('<p>&lt;b&gt;First&lt;/b&gt;</p><p>Second &amp; &quot;third&quot;</p>', $output);
	}

	// --------------------------------------------------------------------

	public function test_show_error_uses_custom_views_path()
	{
		$dir = $this->ci_vfs_mkdir('custom_errors');
		$this->ci_vfs_create(
			'error_general',
			'<?php echo "CUSTOM|".$heading."|".$message;',
			$dir,
			'html'
		);
		$this->ci_set_config('error_views_path', $dir->url().'/');

		$exceptions = new CI_Exceptions();
		$output = $exceptions->show_error('Head', array('A', 'B'));

		$this->assertSame('CUSTOM|Head|<p>A</p><p>B</p>', $output);
	}

	// --------------------------------------------------------------------

	public function test_show_error_and_exception_preserve_invalid_utf8()
	{
		$exceptions = new CI_Exceptions();
		$replacement = "\xEF\xBF\xBD";

		$output = $exceptions->show_error("Bad \xFF", "Message \xFF<b>");
		$this->assertStringContains('<h1>Bad '.$replacement.'</h1>', $output);
		$this->assertStringContains('<p>Message '.$replacement.'&lt;b&gt;</p>', $output);

		ob_start();
		$exceptions->show_exception(new Exception("Boom \xFF<b>"));
		$output = ob_get_clean();
		$this->assertStringContains('<p>Message: Boom '.$replacement.'&lt;b&gt;</p>', $output);
	}

	// --------------------------------------------------------------------

	public function test_show_exception_html_output()
	{
		$exceptions = new CI_Exceptions();

		ob_start();
		$exceptions->show_exception(new Exception('Boom'));
		$output = ob_get_clean();

		$this->assertStringContains('An uncaught Exception was encountered', $output);
		$this->assertStringContains('<p>Type: Exception</p>', $output);
		$this->assertStringContains('<p>Message: Boom</p>', $output);

		ob_start();
		$exceptions->show_exception(new Exception(''));
		$output = ob_get_clean();

		$this->assertStringContains('<p>Message: (null)</p>', $output);
	}

	// --------------------------------------------------------------------

	public function test_show_exception_escapes_html_in_html_output()
	{
		$exceptions = new CI_Exceptions();

		ob_start();
		$exceptions->show_exception(new Exception('<script>alert("boom")</script> & more'));
		$output = ob_get_clean();

		$this->assertStringContains(
			'<p>Message: &lt;script&gt;alert(&quot;boom&quot;)&lt;/script&gt; &amp; more</p>',
			$output
		);
		$this->assertFalse(strpos($output, '<script>') !== FALSE);
	}

	// --------------------------------------------------------------------

	public function test_show_php_error_escapes_html_in_html_output()
	{
		$exceptions = new CI_Exceptions();

		ob_start();
		$exceptions->show_php_error(
			E_USER_WARNING,
			'<script>alert("bad")</script> & more',
			'/var/www/bad<b>.php',
			77
		);
		$output = ob_get_clean();

		$this->assertStringContains(
			'<p>Message:  &lt;script&gt;alert(&quot;bad&quot;)&lt;/script&gt; &amp; more</p>',
			$output
		);
		$this->assertStringContains(
			'<p>Filename: www/bad&lt;b&gt;.php</p>',
			$output
		);
		$this->assertFalse(strpos($output, '<script>') !== FALSE);
	}

	// --------------------------------------------------------------------

	public function test_show_php_error_preserves_invalid_utf8_and_entities()
	{
		$exceptions = new CI_Exceptions();
		$replacement = "\xEF\xBF\xBD";

		ob_start();
		$exceptions->show_php_error(
			E_USER_WARNING,
			"Undefined array key \"\xFF<b>\" &amp; &quot;x&quot;",
			'/var/www/app/Test.php',
			12
		);
		$output = ob_get_clean();

		$this->assertStringContains(
			'<p>Message:  Undefined array key &quot;'.$replacement.'&lt;b&gt;&quot; &amp; &quot;x&quot;</p>',
			$output
		);
		$this->assertFalse(strpos($output, '&amp;amp;') !== FALSE);
	}

	// --------------------------------------------------------------------

	public function test_show_php_error_html_output()
	{
		$exceptions = new CI_Exceptions();

		ob_start();
		$exceptions->show_php_error(E_USER_WARNING, 'Bad thing', '/var/www/app/file.php', 77);
		$output = ob_get_clean();

		$this->assertStringContains('<p>Severity: User Warning</p>', $output);
		$this->assertStringContains('Bad thing', $output);
		$this->assertStringContains('<p>Filename: app/file.php</p>', $output);
		$this->assertStringContains('<p>Line Number: 77</p>', $output);

		ob_start();
		$exceptions->show_php_error(777, 'Other thing', 'file.php', 5);
		$output = ob_get_clean();

		$this->assertStringContains('<p>Severity: 777</p>', $output);
		$this->assertStringContains('<p>Filename: file.php</p>', $output);
		$this->assertStringContains('<p>Line Number: 5</p>', $output);
	}

	// --------------------------------------------------------------------

	public function test_log_exception_and_cli_outputs()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('VIEWPATH', APPPATH.'views/');
define('ENVIRONMENT', 'development');
function is_cli()
{
    return isset(\$GLOBALS['argv'][1]) && \$GLOBALS['argv'][1] === 'cli';
}
function config_item(\$item)
{
    return NULL;
}
function log_message(\$level, \$message)
{
    fwrite(STDERR, \$level.': '.\$message."\\n");
    return TRUE;
}
function set_status_header(\$code = 200, \$text = '')
{
    fwrite(STDERR, 'STATUS: '.\$code."\\n");
    return TRUE;
}
require BASEPATH.'core/Common.php';
require BASEPATH.'core/Exceptions.php';
\$ex = new CI_Exceptions();
\$error = \$ex->show_error('Head', array('one', 'two'), 'error_general', 500);
ob_start();
\$ex->show_exception(new Exception('Boom'));
\$exception = ob_get_clean();
ob_start();
\$ex->show_php_error(E_WARNING, 'Warn', '/var/www/file.php', 9);
\$php_error = ob_get_clean();
\$ex->log_exception(E_USER_NOTICE, 'Notice msg', 'file.php', 10);
\$ex->log_exception(9999, 'Unknown', 'file2.php', 11);
echo json_encode(array(
    'error' => \$error,
    'exception' => \$exception,
    'php_error' => \$php_error
));
PHP;

		foreach (array('http', 'cli') as $mode)
		{
			$response = $this->_run_script($script, array($mode));
			$this->assertSame(0, $response['exit_code'], $response['stderr']);

			$data = json_decode($response['output'], TRUE);
			$this->assertTrue(is_array($data), $response['output'].$response['stderr']);

			$this->assertStringContains('error: Severity: User Notice --> Notice msg file.php 10', $response['stderr']);
			$this->assertStringContains('error: Severity: 9999 --> Unknown file2.php 11', $response['stderr']);
			$this->assertStringContains('Boom', $data['exception']);

			if ($mode === 'cli')
			{
				$this->assertSame("\nERROR: Head\n\n\tone\n\ttwo\n\n", $data['error']);
				$this->assertStringContains('Type:        Exception', $data['exception']);
				$this->assertStringContains('Message:     Boom', $data['exception']);
				$this->assertFalse(strpos($data['exception'], '<p>') !== FALSE);
				$this->assertStringContains('Severity:    Warning', $data['php_error']);
				$this->assertStringContains('Filename:    /var/www/file.php', $data['php_error']);
				$this->assertFalse(strpos($response['stderr'], 'STATUS:') !== FALSE);
			}
			else
			{
				$this->assertStringContains('<h1>Head</h1>', $data['error']);
				$this->assertStringContains('<p>one</p><p>two</p>', $data['error']);
				$this->assertStringContains('<p>Type: Exception</p>', $data['exception']);
				$this->assertStringContains('<p>Message: Boom</p>', $data['exception']);
				$this->assertStringContains('<p>Severity: Warning</p>', $data['php_error']);
				$this->assertStringContains('<p>Filename: www/file.php</p>', $data['php_error']);
				$this->assertStringContains('STATUS: 500', $response['stderr']);
			}
		}
	}

	// --------------------------------------------------------------------

	public function test_show_404_cli_and_http()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('VIEWPATH', APPPATH.'views/');
define('ENVIRONMENT', 'development');
function is_cli()
{
    return isset(\$GLOBALS['argv'][1]) && \$GLOBALS['argv'][1] === 'cli';
}
function config_item(\$item)
{
    return NULL;
}
function log_message(\$level, \$message)
{
    fwrite(STDERR, \$level.': '.\$message."\\n");
    return TRUE;
}
function set_status_header(\$code = 200, \$text = '')
{
    fwrite(STDERR, 'STATUS: '.\$code."\\n");
    return TRUE;
}
require BASEPATH.'core/Common.php';
require BASEPATH.'core/Exceptions.php';
\$ex = new CI_Exceptions();
\$ex->show_404('missing/page');
PHP;

		foreach (array('http', 'cli') as $mode)
		{
			$response = $this->_run_script($script, array($mode));
			$this->assertSame(4, $response['exit_code'], $response['stderr']);

			if ($mode === 'cli')
			{
				$this->assertStringContains('ERROR: Not Found', $response['output']);
				$this->assertStringContains('The controller/method pair you requested was not found.', $response['output']);
				$this->assertStringContains('error: Not Found: missing/page', $response['stderr']);
				$this->assertFalse(strpos($response['stderr'], 'STATUS:') !== FALSE);
			}
			else
			{
				$this->assertStringContains('<h1>404 Page Not Found</h1>', $response['output']);
				$this->assertStringContains('<p>The page you requested was not found.</p>', $response['output']);
				$this->assertStringContains('error: 404 Page Not Found: missing/page', $response['stderr']);
				$this->assertStringContains('STATUS: 404', $response['stderr']);
			}
		}
	}

	// --------------------------------------------------------------------

	public function test_show_php_error_and_exception_use_custom_views_path()
	{
		$dir = $this->ci_vfs_mkdir('custom_errors_php');
		$this->ci_vfs_create(
			'error_php',
			'<?php echo "PHP|".$severity."|".$message."|".$filepath."|".$line;',
			$dir,
			'html'
		);
		$this->ci_vfs_create(
			'error_exception',
			'<?php echo "EX|".$message."|".get_class($exception);',
			$dir,
			'html'
		);
		$this->ci_set_config('error_views_path', $dir->url().'/');

		$exceptions = new CI_Exceptions();

		ob_start();
		$exceptions->show_php_error(E_USER_WARNING, 'Bad', '/var/www/app/file.php', 42);
		$php_error = ob_get_clean();
		$this->assertSame('PHP|User Warning|Bad|app/file.php|42', $php_error);

		ob_start();
		$exceptions->show_exception(new RuntimeException('Custom boom'));
		$exception = ob_get_clean();
		$this->assertSame('EX|Custom boom|RuntimeException', $exception);
	}

	// --------------------------------------------------------------------

	public function test_nested_output_buffers_are_flushed()
	{
		$base_level = ob_get_level();
		$exceptions = new CI_Exceptions();
		$this->assertSame($base_level, $exceptions->ob_level);

		ob_start();
		ob_start();
		$error = $exceptions->show_error('Nested Heading', 'Nested Message');
		$after_error_level = ob_get_level();
		ob_end_clean();
		$this->assertSame($base_level, ob_get_level());
		$this->assertStringContains('<h1>Nested Heading</h1>', $error);
		$this->assertSame($base_level + 1, $after_error_level);

		ob_start();
		ob_start();
		$exceptions->show_exception(new Exception('Nested exception'));
		$exception = ob_get_clean();
		$this->assertSame($base_level, ob_get_level());
		$this->assertStringContains('Nested exception', $exception);

		ob_start();
		ob_start();
		$exceptions->show_php_error(E_WARNING, 'Nested warning', '/tmp/file.php', 8);
		$php_error = ob_get_clean();
		$this->assertSame($base_level, ob_get_level());
		$this->assertStringContains('Nested warning', $php_error);
	}

	// --------------------------------------------------------------------

	protected function _run_script($script, $args = array())
	{
		$response = $this->run_php_cli($script, $args);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		return $response;
	}

	// --------------------------------------------------------------------

	public function test_show_php_error_known_php_82_severities()
	{
		$exceptions = new CI_Exceptions();
		$severities = array(
			E_RECOVERABLE_ERROR => 'Recoverable Error',
			E_DEPRECATED => 'Deprecated',
			E_USER_DEPRECATED => 'User Deprecated'
		);

		foreach ($severities as $severity => $label)
		{
			ob_start();
			$exceptions->show_php_error($severity, 'Message', '/var/www/app/file.php', 10);
			$output = ob_get_clean();

			$this->assertStringContains('<p>Severity: '.$label.'</p>', $output);
		}
	}

	// --------------------------------------------------------------------

	public function test_error_levels_include_strict_only_before_php_84()
	{
		$exceptions = new CI_Exceptions();
		$strict = 2048; // E_STRICT, deprecated in PHP 8.4

		if (PHP_VERSION_ID < 80400)
		{
			$this->assertSame('Runtime Notice', $exceptions->levels[$strict]);
		}
		else
		{
			$this->assertFalse(array_key_exists($strict, $exceptions->levels));
		}
	}

}
