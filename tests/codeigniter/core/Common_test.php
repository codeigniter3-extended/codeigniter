<?php

class Common_test extends CI_TestCase {

	public function test_is_php()
	{
		$this->assertTrue(is_php('1.2.0'));
		$this->assertFalse(is_php('9999.9.9'));
	}

	// ------------------------------------------------------------------------

	public function test_stringify_attributes()
	{
		$this->assertEquals(' class="foo" id="bar"', _stringify_attributes(array('class' => 'foo', 'id' => 'bar')));

		$atts = new stdClass;
		$atts->class = 'foo';
		$atts->id = 'bar';
		$this->assertEquals(' class="foo" id="bar"', _stringify_attributes($atts));

		$atts = new stdClass;
		$this->assertEquals('', _stringify_attributes($atts));

		$this->assertEquals(' class="foo" id="bar"', _stringify_attributes('class="foo" id="bar"'));

		$this->assertEquals('', _stringify_attributes(array()));
	}

	// ------------------------------------------------------------------------

	public function test_stringify_js_attributes()
	{
		$this->assertEquals('width=800,height=600', _stringify_attributes(array('width' => '800', 'height' => '600'), TRUE));

		$atts = new stdClass;
		$atts->width = 800;
		$atts->height = 600;
		$this->assertEquals('width=800,height=600', _stringify_attributes($atts, TRUE));
	}

	// ------------------------------------------------------------------------

	public function test_html_escape()
	{
		$this->assertEquals(
			html_escape('Here is a string containing "quoted" text.'),
			'Here is a string containing &quot;quoted&quot; text.'
		);

		$this->assertEquals(
			html_escape(array('associative' => 'and', array('multi' => 'dimentional'))),
			array('associative' => 'and', array('multi' => 'dimentional'))
		);

		$this->assertSame('', html_escape(''));
		$this->assertSame(array(), html_escape(array()));
		$this->assertSame("bad\xEF\xBF\xBD", html_escape("bad\xFF"));
		$this->assertSame('&amp;lt;b&amp;gt;', html_escape('&lt;b&gt;'));
		$this->assertSame('&lt;b&gt;', html_escape('&lt;b&gt;', FALSE));
		$this->assertSame(
			array('a' => '&lt;b&gt;', 'nested' => array('c' => '&amp;lt;d&amp;gt;')),
			html_escape(array('a' => '<b>', 'nested' => array('c' => '&lt;d&gt;')))
		);
	}

	// ------------------------------------------------------------------------

	public function test_remove_invisible_characters()
	{
		$raw_string = 'Here is a string containing invisible'.chr(0x08).' text %0e.';
		$removed_string = 'Here is a string containing invisible text %0e.';
		$this->assertEquals($removed_string, remove_invisible_characters($raw_string, FALSE));

		$raw_string = 'Here is a string %0econtaining url_encoded invisible%1F text.';
		$removed_string = 'Here is a string containing url_encoded invisible text.';
		$this->assertEquals($removed_string, remove_invisible_characters($raw_string));
	}

	// --------------------------------------------------------------------

	public function test_remove_invisible_characters_handles_null()
	{
		$errors = array();

		set_error_handler(function ($severity, $message, $file, $line) use (&$errors)
		{
			$errors[] = array($severity, $message, $file, $line);
			return TRUE;
		});

		$result = remove_invisible_characters(NULL);

		restore_error_handler();

		$this->assertSame('', $result);
		$this->assertSame(array(), $errors);
	}

	// ------------------------------------------------------------------------

	public function test_set_status_header_additional_codes()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = "ini_set('display_errors', '1');"
			."error_reporting(E_ALL);"
			."define('BASEPATH', {$project_base}.'system/');"
			."define('APPPATH', {$project_base}.'application/');"
			."define('SYSTEM_PATH', BASEPATH);"
			."require BASEPATH.'core/Common.php';"
			."\$code = (int) getenv('CI_TEST_STATUS');"
			."set_status_header(\$code);"
			."echo 'ok';";

		$codes = array(
			103 => 'Early Hints',
			207 => 'Multi-Status',
			308 => 'Permanent Redirect',
			421 => 'Misdirected Request',
			451 => 'Unavailable For Legal Reasons'
		);

		foreach ($codes as $code => $text)
		{
			$response = $this->run_php_cgi($script, array('CI_TEST_STATUS' => (string) $code));
			if ($response === FALSE)
			{
				$this->markTestSkipped('php-cgi is not available.');
			}

			$this->assertSame($code, $response['status'], $response['raw'].$response['stderr']);
			$this->assertSame('ok', $response['body']);
			$this->assertArrayHasKey('status', $response['headers']);
			$this->assertSame($code.' '.$text, $response['headers']['status'][0]);
		}
	}

	// ------------------------------------------------------------------------

	public function test_is_https()
	{
		$keys = array('HTTPS', 'HTTP_X_FORWARDED_PROTO', 'HTTP_FRONT_END_HTTPS');
		$original = array();
		foreach ($keys as $key)
		{
			$original[$key] = isset($_SERVER[$key]) ? $_SERVER[$key] : NULL;
			unset($_SERVER[$key]);
		}

		$this->assertFalse(is_https());

		$_SERVER['HTTPS'] = 'on';
		$this->assertTrue(is_https());
		$_SERVER['HTTPS'] = '1';
		$this->assertTrue(is_https());
		$_SERVER['HTTPS'] = 'off';
		$this->assertFalse(is_https());
		unset($_SERVER['HTTPS']);

		$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
		$this->assertTrue(is_https());
		$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'HTTPS';
		$this->assertTrue(is_https());
		$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'http';
		$this->assertFalse(is_https());
		unset($_SERVER['HTTP_X_FORWARDED_PROTO']);

		$_SERVER['HTTP_FRONT_END_HTTPS'] = 'on';
		$this->assertTrue(is_https());
		$_SERVER['HTTP_FRONT_END_HTTPS'] = 'off';
		$this->assertFalse(is_https());
		unset($_SERVER['HTTP_FRONT_END_HTTPS']);

		foreach ($original as $key => $value)
		{
			if ($value !== NULL)
			{
				$_SERVER[$key] = $value;
			}
		}
	}

	// ------------------------------------------------------------------------

	public function test_is_really_writable()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_common_'.uniqid('', TRUE);
		mkdir($dir, 0777, TRUE);
		$file = $dir.'/writable.txt';
		file_put_contents($file, 'test');

		$dir_writable = is_really_writable($dir);
		$file_writable = is_really_writable($file);
		$missing_writable = is_really_writable($dir.'/missing.txt');

		@unlink($file);
		@rmdir($dir);

		$this->assertTrue($dir_writable);
		$this->assertTrue($file_writable);
		$this->assertFalse($missing_writable);
	}

	// ------------------------------------------------------------------------

	public function test_function_usable()
	{
		$this->assertTrue(function_usable('strlen'));
		$this->assertFalse(function_usable('ci_test_function_that_does_not_exist'));
	}

	// ------------------------------------------------------------------------

	public function test_load_class_and_is_loaded()
	{
		$files = array(
			'config/config.php' => '<?php $config = array("subclass_prefix" => "MY_", "charset" => "UTF-8");',
			'libraries/Sample.php' => '<?php class CI_Sample { public $param; public function __construct($param = "default") { $this->param = $param; } }',
			'libraries/SampleParam.php' => '<?php class CI_SampleParam { public $param; public function __construct($param = NULL) { $this->param = $param; } }',
			'libraries/Thing.php' => '<?php class CI_Thing { public $source = "base"; }',
			'libraries/MY_Thing.php' => '<?php class MY_Thing extends CI_Thing { public $source = "extension"; }'
		);

		$body = <<<'PHP'
$one = load_class('Sample');
$two = load_class('Sample', 'libraries', 'ignored');
$param = load_class('SampleParam', 'libraries', 'passed');
$ext = load_class('Thing');
$core = load_class('Benchmark', 'core');
is_loaded('Manual');
$loaded = is_loaded();
ksort($loaded);
echo json_encode(array(
	'same' => $one === $two,
	'param' => $one->param,
	'passed' => $param->param,
	'ext_source' => $ext->source,
	'ext_class' => get_class($ext),
	'core_class' => get_class($core),
	'loaded' => $loaded
));
PHP;

		$response = $this->_run_script($this->_common_script($body, $files));
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertTrue($data['same']);
		$this->assertSame('default', $data['param']);
		$this->assertSame('passed', $data['passed']);
		$this->assertSame('extension', $data['ext_source']);
		$this->assertSame('MY_Thing', $data['ext_class']);
		$this->assertSame('CI_Benchmark', $data['core_class']);
		$this->assertSame(
			array(
				'benchmark' => 'Benchmark',
				'manual' => 'Manual',
				'sample' => 'Sample',
				'sampleparam' => 'SampleParam',
				'thing' => 'Thing'
			),
			$data['loaded']
		);
	}

	// ------------------------------------------------------------------------

	public function test_load_class_missing_class_exits()
	{
		$files = array(
			'config/config.php' => '<?php $config = array("subclass_prefix" => "MY_");'
		);

		$response = $this->_run_cgi_script($this->_common_script("load_class('MissingClass');", $files));
		$this->assertSame(5, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame(503, $response['status'], $response['raw'].$response['stderr']);
		$this->assertSame('Unable to locate the specified class: MissingClass.php', $response['body']);
	}

	// ------------------------------------------------------------------------

	public function test_show_error()
	{
		$files = array(
			'config/config.php' => '<?php $config = array("subclass_prefix" => "MY_");'
		);

		$prepend = <<<'PHP'
class CI_Exceptions {
	public function show_error($heading, $message, $template = 'error_general', $status_code = 500)
	{
		return 'ERR|'.$heading.'|'.$message.'|'.$template.'|'.$status_code;
	}
}
PHP;

		$body = <<<'PHP'
$status = isset($GLOBALS['argv'][1]) ? (int) $GLOBALS['argv'][1] : 500;
$heading = isset($GLOBALS['argv'][2]) && $GLOBALS['argv'][2] !== '' ? $GLOBALS['argv'][2] : 'An Error Was Encountered';
show_error('Something went wrong', $status, $heading);
PHP;

		$script = $this->_common_script($body, $files, $prepend);
		$cases = array(
			array('0', '', 9, 'An Error Was Encountered', 500),
			array('403', 'Forbidden Heading', 1, 'Forbidden Heading', 403),
			array('-7', '', 16, 'An Error Was Encountered', 500)
		);

		foreach ($cases as $case)
		{
			$response = $this->_run_script($script, array($case[0], $case[1]));
			$this->assertSame($case[2], $response['exit_code'], $response['stderr']);
			$this->assertSame(
				'ERR|'.$case[3].'|Something went wrong|error_general|'.$case[4],
				$response['output']
			);
		}
	}

	// ------------------------------------------------------------------------

	public function test_show_404()
	{
		$files = array(
			'config/config.php' => '<?php $config = array("subclass_prefix" => "MY_");'
		);

		$prepend = <<<'PHP'
class CI_Exceptions {
	public function show_404($page = '', $log_error = TRUE)
	{
		echo '404|'.$page.'|'.($log_error ? '1' : '0');
	}
}
PHP;

		$body = <<<'PHP'
$page = isset($GLOBALS['argv'][1]) ? $GLOBALS['argv'][1] : '';
$log = ! isset($GLOBALS['argv'][2]) || $GLOBALS['argv'][2] !== '0';
show_404($page, $log);
PHP;

		$script = $this->_common_script($body, $files, $prepend);

		$response = $this->_run_script($script, array('/missing/page', '0'));
		$this->assertSame(4, $response['exit_code'], $response['stderr']);
		$this->assertSame('404|/missing/page|0', $response['output']);

		$response = $this->_run_script($script);
		$this->assertSame(4, $response['exit_code'], $response['stderr']);
		$this->assertSame('404||1', $response['output']);
	}

	// ------------------------------------------------------------------------

	public function test_log_message()
	{
		$files = array(
			'config/config.php' => '<?php $config = array("subclass_prefix" => "MY_");'
		);

		$prepend = <<<'PHP'
class CI_Log {
	public static $instances = 0;
	public static $calls = array();

	public function __construct()
	{
		self::$instances++;
	}

	public function write_log($level, $message)
	{
		self::$calls[] = $level.'|'.$message;
	}
}
PHP;

		$body = <<<'PHP'
log_message('error', 'first');
log_message('debug', 'second');
echo json_encode(array('instances' => CI_Log::$instances, 'calls' => CI_Log::$calls));
PHP;

		$response = $this->_run_script($this->_common_script($body, $files, $prepend));
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertSame(1, $data['instances']);
		$this->assertSame(array('error|first', 'debug|second'), $data['calls']);
	}

	// ------------------------------------------------------------------------

	public function test_get_config_and_config_item()
	{
		$files = array(
			'config/config.php' => '<?php $config = array("base_url" => "http://base/", "charset" => "UTF-8", "index_page" => "index.php");',
			'config/testing/config.php' => '<?php $config["charset"] = "ISO-8859-1"; $config["environment_only"] = "yes";'
		);

		$body = <<<'PHP'
$initial =& get_config();
$before = array(
	'base_url' => $initial['base_url'],
	'charset' => $initial['charset'],
	'env' => $initial['environment_only'],
	'item' => config_item('base_url'),
	'missing' => config_item('missing')
);
$replaced =& get_config(array('charset' => 'UTF-8-replaced', 'extra' => 'added'));
$after = array(
	'charset' => $replaced['charset'],
	'extra' => $replaced['extra'],
	'item_charset' => config_item('charset')
);
$cached =& get_config();
echo json_encode(array('before' => $before, 'after' => $after, 'cached_extra' => $cached['extra']));
PHP;

		$response = $this->_run_script($this->_common_script($body, $files, '', 'testing'));
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertSame('http://base/', $data['before']['base_url']);
		$this->assertSame('ISO-8859-1', $data['before']['charset']);
		$this->assertSame('yes', $data['before']['env']);
		$this->assertSame('http://base/', $data['before']['item']);
		$this->assertNull($data['before']['missing']);
		$this->assertSame('UTF-8-replaced', $data['after']['charset']);
		$this->assertSame('added', $data['after']['extra']);
		$this->assertSame('UTF-8-replaced', $data['after']['item_charset']);
		$this->assertSame('added', $data['cached_extra']);
	}

	// ------------------------------------------------------------------------

	public function test_get_config_missing_and_malformed_exit()
	{
		$response = $this->_run_cgi_script($this->_common_script('get_config();'));
		$this->assertSame(3, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame(503, $response['status'], $response['raw'].$response['stderr']);
		$this->assertSame('The configuration file does not exist.', $response['body']);

		$files = array(
			'config/config.php' => '<?php $config = "not an array";'
		);

		$response = $this->_run_cgi_script($this->_common_script('get_config();', $files));
		$this->assertSame(3, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame(503, $response['status'], $response['raw'].$response['stderr']);
		$this->assertSame('Your config file does not appear to be formatted correctly.', $response['body']);
	}

	// ------------------------------------------------------------------------

	public function test_get_config_environment_only()
	{
		$files = array(
			'config/testing/config.php' => '<?php $config = array("environment_only" => "yes");'
		);

		$body = "\$config =& get_config(); echo 'value='.\$config['environment_only'];";
		$response = $this->_run_script($this->_common_script($body, $files, '', 'testing'));
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('value=yes', $response['output']);
	}

	// ------------------------------------------------------------------------

	public function test_get_mimes_environment_merge()
	{
		$files = array(
			'config/mimes.php' => '<?php return array("txt" => "text/plain", "custom" => "base/custom");',
			'config/testing/mimes.php' => '<?php return array("custom" => "env/custom", "envonly" => "env/only");'
		);

		$body = <<<'PHP'
$first = get_mimes();
file_put_contents(APPPATH.'config/mimes.php', '<?php return array("txt" => "changed");');
$second = get_mimes();
echo json_encode(array('first' => $first, 'cached_txt' => $second['txt']));
PHP;

		$response = $this->_run_script($this->_common_script($body, $files, '', 'testing'));
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertSame(
			array('txt' => 'text/plain', 'custom' => 'env/custom', 'envonly' => 'env/only'),
			$data['first']
		);
		$this->assertSame('text/plain', $data['cached_txt']);
	}

	// ------------------------------------------------------------------------

	public function test_is_cli()
	{
		$script = $this->_common_script("echo is_cli() ? 'cli' : 'web';");

		$response = $this->_run_script($script);
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('cli', $response['output']);

		$response = $this->_run_cgi_script($script);
		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame('web', $response['body']);
	}

	// ------------------------------------------------------------------------

	public function test_error_handler()
	{
		$files = array(
			'config/config.php' => '<?php $config = array("subclass_prefix" => "MY_");'
		);

		$prepend = <<<'PHP'
$GLOBALS['status_codes'] = array();
function set_status_header($code = 200, $text = '')
{
	$GLOBALS['status_codes'][] = $code;
}
class CI_Exceptions {
	public static $logs = array();
	public static $shown = array();

	public function log_exception($severity, $message, $filepath, $line)
	{
		self::$logs[] = $severity.'|'.$message.'|'.$filepath.'|'.$line;
	}

	public function show_php_error($severity, $message, $filepath, $line)
	{
		self::$shown[] = $severity.'|'.$message.'|'.$filepath.'|'.$line;
	}
}
PHP;

		$body = <<<'PHP'
error_reporting(E_ALL);
ini_set('display_errors', '0');
_error_handler(E_WARNING, 'hidden warning', 'file.php', 10);
ini_set('display_errors', '1');
_error_handler(E_WARNING, 'shown warning', 'file.php', 11);
error_reporting(0);
_error_handler(E_WARNING, 'ignored warning', 'file.php', 12);
echo json_encode(array('status' => $GLOBALS['status_codes'], 'logs' => CI_Exceptions::$logs, 'shown' => CI_Exceptions::$shown));
PHP;

		$response = $this->_run_script($this->_common_script($body, $files, $prepend));
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertSame(array(), $data['status']);
		$this->assertSame(
			array(E_WARNING.'|hidden warning|file.php|10', E_WARNING.'|shown warning|file.php|11'),
			$data['logs']
		);
		$this->assertSame(array(E_WARNING.'|shown warning|file.php|11'), $data['shown']);
	}

	// ------------------------------------------------------------------------

	public function test_error_handler_fatal_error_exits()
	{
		$files = array(
			'config/config.php' => '<?php $config = array("subclass_prefix" => "MY_");'
		);

		$prepend = <<<'PHP'
$GLOBALS['status_codes'] = array();
function set_status_header($code = 200, $text = '')
{
	$GLOBALS['status_codes'][] = $code;
}
class CI_Exceptions {
	public static $logs = array();
	public static $shown = array();

	public function log_exception($severity, $message, $filepath, $line)
	{
		self::$logs[] = $severity.'|'.$message.'|'.$filepath.'|'.$line;
	}

	public function show_php_error($severity, $message, $filepath, $line)
	{
		self::$shown[] = $severity.'|'.$message.'|'.$filepath.'|'.$line;
	}
}
PHP;

		$body = <<<'PHP'
register_shutdown_function(function () {
	echo json_encode(array(
		'status' => $GLOBALS['status_codes'],
		'logs' => CI_Exceptions::$logs,
		'shown' => CI_Exceptions::$shown
	));
});
error_reporting(E_ALL);
ini_set('display_errors', '1');
_error_handler(E_USER_ERROR, 'fatal error', 'file.php', 20);
echo 'not reached';
PHP;

		$response = $this->_run_script($this->_common_script($body, $files, $prepend));
		$this->assertSame(1, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertSame(array(500), $data['status']);
		$this->assertSame(array(E_USER_ERROR.'|fatal error|file.php|20'), $data['logs']);
		$this->assertSame(array(E_USER_ERROR.'|fatal error|file.php|20'), $data['shown']);
	}

	// ------------------------------------------------------------------------

	public function test_exception_handler()
	{
		$files = array(
			'config/config.php' => '<?php $config = array("subclass_prefix" => "MY_");'
		);

		$prepend = <<<'PHP'
$GLOBALS['status_codes'] = array();
function set_status_header($code = 200, $text = '')
{
	$GLOBALS['status_codes'][] = $code;
}
class CI_Exceptions {
	public static $logs = array();

	public function log_exception($severity, $message, $filepath, $line)
	{
		self::$logs[] = $severity.'|'.$message;
	}

	public function show_exception($exception)
	{
		echo 'SHOW|'.$exception->getMessage();
	}
}
PHP;

		$body = <<<'PHP'
register_shutdown_function(function () {
	echo '|status='.implode(',', $GLOBALS['status_codes']).'|logs='.json_encode(CI_Exceptions::$logs);
});
ini_set('display_errors', '1');
_exception_handler(new Exception('Boom'));
PHP;

		$script = $this->_common_script($body, $files, $prepend);
		$expected_log = json_encode(array('error|Exception: Boom'));

		$response = $this->_run_script($script);
		$this->assertSame(1, $response['exit_code'], $response['stderr']);
		$this->assertSame('SHOW|Boom|status=|logs='.$expected_log, $response['output']);

		$response = $this->_run_cgi_script($script);
		$this->assertSame(1, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame('SHOW|Boom|status=500|logs='.$expected_log, $response['body']);

		$hidden_body = <<<'PHP'
register_shutdown_function(function () {
	echo '|status='.implode(',', $GLOBALS['status_codes']).'|logs='.json_encode(CI_Exceptions::$logs);
});
ini_set('display_errors', '0');
_exception_handler(new Exception('Hidden'));
PHP;

		$hidden_script = $this->_common_script($hidden_body, $files, $prepend);
		$response = $this->_run_script($hidden_script);
		$this->assertSame(1, $response['exit_code'], $response['stderr']);
		$this->assertSame('|status=|logs='.json_encode(array('error|Exception: Hidden')), $response['output']);
	}

	// ------------------------------------------------------------------------

	public function test_shutdown_handler()
	{
		$prepend = <<<'PHP'
function _error_handler($severity, $message, $filepath, $line)
{
	echo 'HANDLED|'.$severity.'|'.$message.'|'.basename($filepath).'|'.$line;
}
PHP;

		$non_fatal = <<<'PHP'
trigger_error('soft warning', E_USER_WARNING);
_shutdown_handler();
echo '|END';
PHP;

		$response = $this->_run_script($this->_common_script($non_fatal, array(), $prepend));
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertStringContains('soft warning', $response['output']);
		$this->assertStringContains('|END', $response['output']);
		$this->assertFalse(strpos($response['output'], 'HANDLED|'));

		$fatal = <<<'PHP'
register_shutdown_function('_shutdown_handler');
ci_common_missing_function();
PHP;

		$response = $this->_run_script($this->_common_script($fatal, array(), $prepend));
		$this->assertNotSame(0, $response['exit_code']);
		$this->assertStringContains('HANDLED|'.E_ERROR.'|', $response['output']);
		$this->assertStringContains('ci_common_missing_function', $response['output']);
	}

	// ------------------------------------------------------------------------

	public function test_get_mimes_without_config_files_returns_empty_array()
	{
		$body = "echo json_encode(get_mimes());";
		$response = $this->_run_script($this->_common_script($body));
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('[]', $response['output']);
	}

	// ------------------------------------------------------------------------

	public function test_set_status_header_invalid_values_and_custom_text()
	{
		$files = array(
			'config/config.php' => '<?php $config = array("subclass_prefix" => "MY_");'
		);

		$prepend = <<<'PHP'
class CI_Exceptions {
	public function show_error($heading, $message, $template = 'error_general', $status_code = 500)
	{
		return 'ERR|'.$heading.'|'.$message.'|'.$template.'|'.$status_code;
	}
}
PHP;

		$body = <<<'PHP'
$mode = getenv('CI_STATUS_MODE');
if ($mode === 'numeric')
{
	set_status_header('abc');
}
elseif ($mode === 'unknown')
{
	set_status_header(499);
}
else
{
	set_status_header(599, 'Custom Text');
	echo 'ok';
}
PHP;

		$script = $this->_common_script($body, $files, $prepend);

		$response = $this->_run_cgi_script($script, array('CI_STATUS_MODE' => 'numeric'));
		$this->assertSame(1, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame(
			'ERR|An Error Was Encountered|Status codes must be numeric|error_general|500',
			$response['body']
		);

		$response = $this->_run_cgi_script($script, array('CI_STATUS_MODE' => 'unknown'));
		$this->assertSame(1, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame(
			'ERR|An Error Was Encountered|No status text available. Please check your status code number or supply your own message text.|error_general|500',
			$response['body']
		);

		$response = $this->_run_cgi_script($script, array('CI_STATUS_MODE' => 'custom'));
		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame('ok', $response['body']);
		$this->assertArrayHasKey('status', $response['headers']);
		$this->assertSame('599 Custom Text', $response['headers']['status'][0]);
	}

	// ------------------------------------------------------------------------

	public function test_set_status_header_under_cgi_fcgi_updates_response_code()
	{
		$body = "set_status_header(599, 'Custom Text');"
			."echo function_exists('http_response_code') ? 'code='.http_response_code() : 'code=unavailable';";

		$response = $this->_run_cgi_script($this->_common_script($body));
		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertArrayHasKey('status', $response['headers']);
		$this->assertSame('599 Custom Text', $response['headers']['status'][0]);
		if (function_exists('http_response_code'))
		{
			$this->assertSame('code=599', $response['body'], $response['raw'].$response['stderr']);
		}
		else
		{
			$this->assertSame('code=unavailable', $response['body']);
		}
	}

	// ------------------------------------------------------------------------

	protected function _common_script($body, $files = array(), $prepend = '', $environment = 'development')
	{
		$create_files = '';
		foreach ($files as $path => $content)
		{
			$create_files .= 'if ( ! is_dir(dirname($app_path.'.var_export($path, TRUE).'))) { mkdir(dirname($app_path.'.var_export($path, TRUE).'), 0777, TRUE); }'."\n"
				.'file_put_contents($app_path.'.var_export($path, TRUE).', '.var_export($content, TRUE).');'."\n";
		}

		$script = <<<'PHP'
ini_set('display_errors', '1');
error_reporting(E_ALL);
$project_base = __PROJECT_BASE__;
$app_path = rtrim(sys_get_temp_dir(), '/\\').'/ci_common_'.uniqid('', TRUE);
mkdir($app_path, 0777, TRUE);
function ci_common_cleanup($path)
{
	$path = rtrim($path, '/\\');
	if ( ! is_dir($path))
	{
		return;
	}
	foreach (scandir($path) as $file)
	{
		if ($file === '.' OR $file === '..')
		{
			continue;
		}
		$file = $path.DIRECTORY_SEPARATOR.$file;
		if (is_dir($file))
		{
			ci_common_cleanup($file);
		}
		else
		{
			@unlink($file);
		}
	}
	@rmdir($path);
}
register_shutdown_function('ci_common_cleanup', $app_path);
$app_path .= '/';
__CREATE_FILES__
define('BASEPATH', $project_base.'system/');
define('APPPATH', $app_path);
define('SYSTEM_PATH', BASEPATH);
define('VIEWPATH', APPPATH.'views/');
define('ENVIRONMENT', __ENVIRONMENT__);
__PREPEND__
require_once BASEPATH.'core/Common.php';
__BODY__
PHP;

		return strtr($script, array(
			'__PROJECT_BASE__' => var_export(PROJECT_BASE, TRUE),
			'__CREATE_FILES__' => $create_files,
			'__ENVIRONMENT__' => var_export($environment, TRUE),
			'__PREPEND__' => $prepend,
			'__BODY__' => $body
		));
	}

	// ------------------------------------------------------------------------

	protected function _run_script($script, $args = array(), $ini = array())
	{
		$response = $this->run_php_cli($script, $args, $ini);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		return $response;
	}

	// ------------------------------------------------------------------------

	protected function _run_cgi_script($script, $env = array())
	{
		$response = $this->run_php_cgi($script, $env);
		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		return $response;
	}

}
