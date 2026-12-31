<?php

class Output_test_Output extends CI_Output {

	public $cache_header_calls = array();

	public function set_cache_header($last_modified, $expiration)
	{
		$this->cache_header_calls[] = array($last_modified, $expiration);
	}

	public static function byte_strlen($str)
	{
		return self::strlen($str);
	}

	public function cache_path($path)
	{
		return $this->_get_cache_path($path);
	}

	public static function byte_substr($str, $start, $length = NULL)
	{
		return self::substr($str, $start, $length);
	}
}

class Output_test_Failing_Stream {

	public $context;

	public function url_stat($path, $flags)
	{
		return array(
			'dev' => 0,
			'ino' => 0,
			'mode' => 0040777,
			'nlink' => 1,
			'uid' => 0,
			'gid' => 0,
			'rdev' => 0,
			'size' => 0,
			'atime' => time(),
			'mtime' => time(),
			'ctime' => time(),
			'blksize' => -1,
			'blocks' => -1
		);
	}

	public function stream_open($path, $mode, $options, &$opened_path)
	{
		return TRUE;
	}

	public function stream_write($data)
	{
		return FALSE;
	}

	public function stream_flush()
	{
		return TRUE;
	}

	public function stream_lock($operation)
	{
		return TRUE;
	}

	public function stream_close()
	{
	}

	public function stream_eof()
	{
		return TRUE;
	}

	public function unlink($path)
	{
		return TRUE;
	}
}

class Output_test_Profiler_Stub {

	public $sections;
	public $runs = 0;

	public function set_sections($sections)
	{
		$this->sections = $sections;
	}

	public function run()
	{
		$this->runs++;
		return '<div id="profiler">profile</div>';
	}
}

class Output_test_Load_Stub {

	public $libraries = array();
	public $owner;

	public function __construct($owner = NULL)
	{
		$this->owner = $owner;
	}

	public function library($name)
	{
		$this->libraries[] = $name;
		if ($this->owner !== NULL)
		{
			$this->owner->profiler = new Output_test_Profiler_Stub();
		}
	}
}

class Output_test_Controller_Stub {

	public $load;
	public $profiler;
	public $received;
	public $calls = 0;

	public function __construct()
	{
		$this->load = new Output_test_Load_Stub($this);
	}

	public function _output($output)
	{
		$this->received = $output;
		$this->calls++;
	}
}

class Output_test extends CI_TestCase {

	public $output;
	protected $_output_data = '';

	public function set_up()
	{
		$this->_output_data =<<<HTML
		<html>
			<head>
				<title>Basic HTML</title>
			</head>
			<body>
				Test
			</body>
		</html>
HTML;
		$this->ci_set_config('charset', 'UTF-8');
		$this->ci_vfs_clone(array('system/core/Benchmark.php', 'system/core/Config.php'));
		$this->ci_core_class('output');
		$this->output = new Output_test_Output();
	}

	// --------------------------------------------------------------------

	public function test_set_get_append_output()
	{
		$append = "<!-- comment /-->\n";

		$this->assertEquals(
			$this->_output_data.$append,
			$this->output
				->set_output($this->_output_data)
				->append_output("<!-- comment /-->\n")
				->get_output()
		);
	}

	// --------------------------------------------------------------------

	public function test_get_content_type()
	{
		$this->assertEquals('text/html', $this->output->get_content_type());
	}

	// --------------------------------------------------------------------

	// --------------------------------------------------------------------

	public function test_display_empty_string_overrides_final_output()
	{
		$this->output->final_output = 'Default output';

		ob_start();
		$this->output->_display('');
		$displayed = ob_get_clean();

		$this->assertSame('', $displayed);
	}

	// --------------------------------------------------------------------

	public function test_display_null_uses_final_output()
	{
		$this->output->final_output = 'Default output';

		ob_start();
		$this->output->_display();
		$displayed = ob_get_clean();

		$this->assertSame('Default output', $displayed);
	}

	// --------------------------------------------------------------------

	public function test_display_null_final_output_without_deprecation()
	{
		$this->output->final_output = NULL;
		$errors = array();

		set_error_handler(function ($severity, $message, $file, $line) use (&$errors)
		{
			$errors[] = array($severity, $message, $file, $line);
			return TRUE;
		});

		ob_start();
		$this->output->_display();
		$displayed = ob_get_clean();

		restore_error_handler();

		$this->assertSame('', $displayed);
		$this->assertSame(array(), $errors);
	}

	// --------------------------------------------------------------------

	public function test_get_header()
	{
		$this->assertNull($this->output->get_header('Non-Existent-Header'));

		// TODO: Find a way to test header() values as well. Currently,
		//	 PHPUnit prevents this by not using output buffering.

		$this->output->set_content_type('text/plain', 'WINDOWS-1251');
		$this->assertEquals(
			'text/plain; charset=WINDOWS-1251',
			$this->output->get_header('content-type')
		);
	}


	// --------------------------------------------------------------------

	public function test_enable_profiler()
	{
		$this->assertFalse($this->output->enable_profiler);
		$this->assertSame($this->output, $this->output->enable_profiler());
		$this->assertTrue($this->output->enable_profiler);

		$this->output->enable_profiler('not-bool');
		$this->assertTrue($this->output->enable_profiler);

		$this->output->enable_profiler(FALSE);
		$this->assertFalse($this->output->enable_profiler);
	}

	// --------------------------------------------------------------------

	public function test_set_profiler_sections()
	{
		$result = $this->output->set_profiler_sections(array(
			'queries' => 1,
			'sections' => FALSE,
			'query_toggle_count' => '25'
		));

		$this->assertSame($this->output, $result);

		$property = new ReflectionProperty('CI_Output', '_profiler_sections');
		if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
		$sections = $property->getValue($this->output);

		$this->assertTrue($sections['queries']);
		$this->assertFalse($sections['sections']);
		$this->assertSame(25, $sections['query_toggle_count']);
	}

	// --------------------------------------------------------------------

	public function test_cache()
	{
		$this->assertSame($this->output, $this->output->cache(15));
		$this->assertSame(15, $this->output->cache_expiration);

		$this->output->cache('invalid');
		$this->assertSame(0, $this->output->cache_expiration);

		$this->output->cache('30');
		$this->assertSame('30', $this->output->cache_expiration);
	}

	// --------------------------------------------------------------------

	public function test_set_header()
	{
		$this->assertSame($this->output, $this->output->set_header('X-Test: value'));
		$this->assertSame(
			array(array('X-Test: value', TRUE)),
			$this->output->headers
		);

		$this->output->set_header('X-Test: other', FALSE);
		$this->assertSame(
			array(
				array('X-Test: value', TRUE),
				array('X-Test: other', FALSE)
			),
			$this->output->headers
		);

		// When zlib.output_compression is enabled, Content-Length is skipped.
		$zlib = new ReflectionProperty('CI_Output', '_zlib_oc');
		if (PHP_VERSION_ID < 80100) { $zlib->setAccessible(TRUE); }
		$zlib->setValue($this->output, TRUE);

		$this->output->headers = array();
		$this->output->set_header('Content-Length: 100');
		$this->assertSame(array(), $this->output->headers);

		$this->output->set_header('Content-Type: text/plain');
		$this->assertSame(
			array(array('Content-Type: text/plain', TRUE)),
			$this->output->headers
		);
	}

	// --------------------------------------------------------------------

	public function test_set_status_header_delegates_to_common()
	{
		$this->assertSame($this->output, $this->output->set_status_header(204));

		$project_base = var_export(PROJECT_BASE, TRUE);
		$text = var_export("I'm a teapot", TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
function log_message(\$level, \$message) {}
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('SYSTEM_PATH', BASEPATH);
define('ENVIRONMENT', 'testing');
require BASEPATH.'core/Common.php';
require BASEPATH.'core/Output.php';
\$output = new CI_Output();
\$returned = \$output->set_status_header(418, {$text});
echo (\$returned === \$output ? 'same' : 'different');
PHP;

		$response = $this->run_php_cgi($script);

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame(418, $response['status']);
		$this->assertSame("418 I'm a teapot", $response['headers']['status'][0]);
		$this->assertSame('same', $response['body']);
	}

	// --------------------------------------------------------------------

	public function test_set_content_type_extension_lookup()
	{
		$mimes =& get_mimes();
		$this->assertTrue(is_array($mimes['json']));

		$this->assertSame($this->output, $this->output->set_content_type('json'));

		$this->assertTrue(is_array($mimes['json']));
		$this->assertSame('application/json', $this->output->get_content_type());
		$this->assertSame(
			'application/json; charset=UTF-8',
			$this->output->get_header('content-type')
		);

		$this->output->headers = array();
		$this->output->set_content_type('.png');
		$this->assertSame('image/png', $this->output->get_content_type());
		$this->assertSame(
			'image/png; charset=UTF-8',
			$this->output->get_header('content-type')
		);
	}

	// --------------------------------------------------------------------

	public function test_cache_path_normalization()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_output_path_'.uniqid('', TRUE);
		mkdir($dir, 0777, TRUE);

		$this->assertSame($dir.DIRECTORY_SEPARATOR, $this->output->cache_path($dir));
		$this->assertSame($dir.DIRECTORY_SEPARATOR, $this->output->cache_path($dir.'//'));
		$this->assertSame($dir.DIRECTORY_SEPARATOR, $this->output->cache_path($dir.'/\\'));
		$this->assertSame(APPPATH.'cache'.DIRECTORY_SEPARATOR, $this->output->cache_path(''));
		$this->assertSame(APPPATH.'cache'.DIRECTORY_SEPARATOR, $this->output->cache_path(NULL));

		$prefix = 'http://example.com/index.php';
		$uri = new Mock_Core_URI();
		$uri->uri_string = 'path/page';
		$this->ci_set_config(array(
			'cache_path' => $dir,
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => FALSE,
			'charset' => 'UTF-8'
		));
		$this->ci_instance_var('uri', $uri);

		$this->output->cache(10);
		$this->output->_write_cache('Cached body');
		$file = $dir.DIRECTORY_SEPARATOR.md5($prefix.'path/page');
		$this->assertTrue(file_exists($file));

		$deleted = $this->output->delete_cache();
		@rmdir($dir);

		$this->assertTrue($deleted);
		$this->assertFalse(file_exists($file));
	}

	// --------------------------------------------------------------------

	public function test_delete_cache()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_output_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);
		$prefix = 'http://example.com/index.php';

		$uri = new Mock_Core_URI();
		$uri->uri_string = 'articles/view';
		$this->ci_set_config(array(
			'cache_path' => $dir,
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => FALSE,
			'charset' => 'UTF-8'
		));
		$this->ci_instance_var('uri', $uri);

		$cache_file = $dir.md5($prefix.'articles/view');
		file_put_contents($cache_file, 'cached');

		$deleted = $this->output->delete_cache();
		$deleted_exists = file_exists($cache_file);
		$missing_result = $this->output->delete_cache();

		$explicit_file = $dir.md5($prefix.'explicit/path');
		file_put_contents($explicit_file, 'cached');
		$explicit_result = $this->output->delete_cache('/explicit/path');
		$explicit_exists = file_exists($explicit_file);

		$this->ci_set_config('cache_path', $dir.'missing/');
		$bad_path_result = $this->output->delete_cache();

		@rmdir($dir);

		$this->assertTrue($deleted);
		$this->assertFalse($deleted_exists);
		$this->assertFalse($missing_result);
		$this->assertTrue($explicit_result);
		$this->assertFalse($explicit_exists);
		$this->assertFalse($bad_path_result);
	}

	// --------------------------------------------------------------------

	public function test_delete_cache_appends_query_string()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_output_qs_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);
		$prefix = 'http://example.com/index.php';

		$uri = new Mock_Core_URI();
		$uri->uri_string = 'search/results';
		$this->ci_set_config(array(
			'cache_path' => $dir,
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => TRUE,
			'charset' => 'UTF-8'
		));
		$this->ci_instance_var('uri', $uri);

		$_SERVER['QUERY_STRING'] = 'q=cats&page=2';
		$cache_file = $dir.md5($prefix.'search/results?q=cats&page=2');
		file_put_contents($cache_file, 'cached');

		$deleted = $this->output->delete_cache();
		$deleted_exists = file_exists($cache_file);

		// Also exercise the allowed query-string array branch.
		$_GET = array('q' => 'cats', 'page' => '2', 'ignored' => 'yes');
		$uri->uri_string = 'search/filtered';
		$this->ci_set_config('cache_query_string', array('q'));
		$array_file = $dir.md5($prefix.'search/filtered?q=cats');
		file_put_contents($array_file, 'cached');

		$array_deleted = $this->output->delete_cache();
		$array_exists = file_exists($array_file);

		unset($_SERVER['QUERY_STRING']);
		$_GET = array();
		@unlink($cache_file);
		@unlink($array_file);
		@rmdir($dir);

		$this->assertTrue($deleted);
		$this->assertFalse($deleted_exists);
		$this->assertTrue($array_deleted);
		$this->assertFalse($array_exists);
	}

	// --------------------------------------------------------------------

	public function test_write_cache()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_output_write_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);
		$prefix = 'http://example.com/index.php';

		$uri = new Mock_Core_URI();
		$uri->uri_string = 'cached/page';
		$this->ci_set_config(array(
			'cache_path' => $dir,
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => FALSE,
			'charset' => 'UTF-8'
		));
		$this->ci_instance_var('uri', $uri);

		$this->output->cache(10);
		$this->output->set_header('X-Cached: yes');

		$before = time();
		$this->output->_write_cache('Cached body');
		$after = time();

		$file = $dir.md5($prefix.'cached/page');
		$exists = file_exists($file);
		$content = $exists ? file_get_contents($file) : '';
		$separator = strpos($content, 'ENDCI--->');
		$info = $separator === FALSE ? FALSE : unserialize(substr($content, 0, $separator));
		$payload = $separator === FALSE ? '' : substr($content, $separator + strlen('ENDCI--->'));
		$header_calls = $this->output->cache_header_calls;

		// Invalid cache directory should quietly fail.
		$this->output->cache_header_calls = array();
		$this->ci_set_config('cache_path', $dir.'missing/');
		$this->output->_write_cache('Ignored body');
		$invalid_calls = $this->output->cache_header_calls;

		@unlink($file);
		@rmdir($dir);

		$this->assertTrue($exists);
		$this->assertTrue(is_array($info));
		$this->assertSame('Cached body', $payload);
		$this->assertSame(array(array('X-Cached: yes', TRUE)), $info['headers']);
		$this->assertTrue($info['expire'] >= $before + 600);
		$this->assertTrue($info['expire'] <= $after + 600);
		$this->assertSame(array(array($_SERVER['REQUEST_TIME'], $info['expire'])), $header_calls);
		$this->assertSame(array(), $invalid_calls);
	}

	// --------------------------------------------------------------------

	public function test_write_cache_failure_does_not_send_cache_header()
	{
		if ( ! in_array('output-test-fail', stream_get_wrappers(), TRUE))
		{
			stream_wrapper_register('output-test-fail', 'Output_test_Failing_Stream');
		}

		$uri = new Mock_Core_URI();
		$uri->uri_string = 'failing/page';
		$this->ci_set_config(array(
			'cache_path' => 'output-test-fail://cache/',
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => FALSE,
			'charset' => 'UTF-8'
		));
		$this->ci_instance_var('uri', $uri);

		$this->output->cache(10);
		$this->output->cache_header_calls = array();
		$this->output->_write_cache('Cached body');

		$this->assertSame(array(), $this->output->cache_header_calls);
	}

	// --------------------------------------------------------------------

	public function test_display_cache()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_output_display_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);
		$prefix = 'http://example.com/index.php';

		$uri = new Mock_Core_URI();
		$uri->uri_string = 'cached/page';
		$this->ci_set_config(array(
			'cache_path' => $dir,
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => FALSE,
			'charset' => 'UTF-8'
		));
		$this->ci_instance_var('uri', $uri);

		$cfg = new CI_TestConfig();
		$cfg->config = array(
			'cache_path' => $dir,
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => FALSE
		);

		$this->output->cache(10);
		$this->output->set_header('X-Cached: yes');
		$this->output->_write_cache('Cached body');

		$file = $dir.md5($prefix.'cached/page');
		$expire = $this->output->cache_header_calls[0][1];
		$last_modified = filemtime($file);

		// Serving a cache file must not trigger another write in _display().
		$this->output->cache_expiration = 0;
		$this->output->cache_header_calls = array();
		$this->output->headers = array();

		ob_start();
		$displayed_result = $this->output->_display_cache($cfg, $uri);
		$displayed = ob_get_clean();

		$display_header_calls = $this->output->cache_header_calls;
		$cached_header = $this->output->get_header('X-Cached');

		// Missing cache file.
		$uri->uri_string = 'missing/page';
		$missing_result = $this->output->_display_cache($cfg, $uri);

		// Malformed cache file.
		$uri->uri_string = 'malformed/page';
		$malformed_file = $dir.md5($prefix.'malformed/page');
		file_put_contents($malformed_file, 'not a cache file');
		$malformed_result = $this->output->_display_cache($cfg, $uri);
		$malformed_exists = file_exists($malformed_file);

		// Expired cache file is deleted.
		$uri->uri_string = 'expired/page';
		$expired_file = $dir.md5($prefix.'expired/page');
		file_put_contents($expired_file, serialize(array('expire' => time() - 60, 'headers' => array())).'ENDCI--->stale');
		$expired_result = $this->output->_display_cache($cfg, $uri);
		$expired_exists = file_exists($expired_file);

		@unlink($file);
		@unlink($malformed_file);
		@unlink($expired_file);
		@rmdir($dir);

		$this->assertTrue($displayed_result);
		$this->assertSame('Cached body', $displayed);
		$this->assertSame('yes', $cached_header);
		$this->assertSame(array(array($last_modified, $expire)), $display_header_calls);
		$this->assertFalse($missing_result);
		$this->assertFalse($malformed_result);
		$this->assertTrue($malformed_exists);
		$this->assertFalse($expired_result);
		$this->assertFalse($expired_exists);
	}

	// --------------------------------------------------------------------

	public function test_display_cache_ignores_malformed_records()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_output_malformed_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);
		$prefix = 'http://example.com/index.php';

		$uri = new Mock_Core_URI();
		$cfg = new CI_TestConfig();
		$cfg->config = array(
			'cache_path' => $dir,
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => FALSE
		);

		$records = array(
			'unserialized' => 'not-serializedENDCI--->payload',
			'scalar' => serialize('not-an-array').'ENDCI--->payload',
			'missing-expire' => serialize(array('headers' => array())).'ENDCI--->payload',
			'missing-headers' => serialize(array('expire' => time() + 60)).'ENDCI--->payload',
			'non-integer-expire' => serialize(array('expire' => 'soon', 'headers' => array())).'ENDCI--->payload',
			'non-array-header' => serialize(array('expire' => time() + 60, 'headers' => array('bad'))).'ENDCI--->payload',
			'array-header-name' => serialize(array('expire' => time() + 60, 'headers' => array(array(array('X-Test'), TRUE)))).'ENDCI--->payload',
			'incomplete-header' => serialize(array('expire' => time() + 60, 'headers' => array(array('X-Test')))).'ENDCI--->payload',
			'null-header-replace' => serialize(array('expire' => time() + 60, 'headers' => array(array('X-Test', NULL)))).'ENDCI--->payload'
		);

		$output = $this->output;
		$output->cache_header_calls = array();
		$results = array();

		foreach ($records as $name => $contents)
		{
			$uri->uri_string = 'malformed-record/'.$name;
			$file = $dir.md5($prefix.$uri->uri_string);
			file_put_contents($file, $contents);
			$results[$name] = $this->ci_call_without_php_errors(function () use ($output, $cfg, $uri)
			{
				return $output->_display_cache($cfg, $uri);
			});
			@unlink($file);
		}

		@rmdir($dir);

		foreach ($results as $name => $result)
		{
			$this->assertFalse($result, $name);
		}
		$this->assertSame(array(), $output->cache_header_calls);
	}

	// --------------------------------------------------------------------

	public function test_get_header_returns_null_when_headers_exist_but_do_not_match()
	{
		$this->output->set_header('X-First: one');
		$this->assertNull($this->output->get_header('X-Missing'));
	}

	// --------------------------------------------------------------------

	public function test_cache_query_string_write_and_display()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_output_qs_write_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);
		$prefix = 'http://example.com/index.php';

		$uri = new Mock_Core_URI();
		$uri->uri_string = 'search/results';
		$this->ci_set_config(array(
			'cache_path' => $dir,
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => TRUE,
			'charset' => 'UTF-8'
		));
		$this->ci_instance_var('uri', $uri);
		$this->output->cache(10);

		$_SERVER['QUERY_STRING'] = 'q=cats&page=2';
		$this->output->_write_cache('Scalar query body');
		$scalar_file = $dir.md5($prefix.'search/results?q=cats&page=2');

		$cfg = new CI_TestConfig();
		$cfg->config = array(
			'cache_path' => $dir,
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => TRUE
		);
		$this->output->cache_expiration = 0;
		$this->output->cache_header_calls = array();
		ob_start();
		$scalar_result = $this->output->_display_cache($cfg, $uri);
		$scalar_displayed = ob_get_clean();

		$_GET = array('q' => 'cats', 'page' => '2', 'ignored' => 'yes');
		$uri->uri_string = 'search/filtered';
		$this->ci_set_config('cache_query_string', array('q'));
		$cfg->config['cache_query_string'] = array('q');
		$array_file = $dir.md5($prefix.'search/filtered?q=cats');
		$this->output->cache(10);
		$this->output->_write_cache('Array query body');
		$this->output->cache_expiration = 0;
		ob_start();
		$array_result = $this->output->_display_cache($cfg, $uri);
		$array_displayed = ob_get_clean();

		unset($_SERVER['QUERY_STRING']);
		$_GET = array();
		@unlink($scalar_file);
		@unlink($array_file);
		@rmdir($dir);

		$this->assertTrue($scalar_result);
		$this->assertSame('Scalar query body', $scalar_displayed);
		$this->assertTrue($array_result);
		$this->assertSame('Array query body', $array_displayed);
	}

	// --------------------------------------------------------------------

	public function test_write_cache_with_output_compression()
	{
		if ( ! extension_loaded('zlib'))
		{
			$this->markTestSkipped('zlib extension is not available.');
		}

		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_output_gzip_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);
		$prefix = 'http://example.com/index.php';

		$uri = new Mock_Core_URI();
		$uri->uri_string = 'compressed/page';
		$this->ci_set_config(array(
			'cache_path' => $dir,
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => FALSE,
			'charset' => 'UTF-8',
			'compress_output' => TRUE
		));
		$this->ci_instance_var('uri', $uri);

		$output = new Output_test_Output();
		$output->cache(10);
		$output->_write_cache('Compressed body');

		$file = $dir.md5($prefix.'compressed/page');
		$content = file_exists($file) ? file_get_contents($file) : '';
		$separator = strpos($content, 'ENDCI--->');
		$info = $separator === FALSE ? FALSE : unserialize(substr($content, 0, $separator));
		$payload = $separator === FALSE ? '' : substr($content, $separator + strlen('ENDCI--->'));

		@unlink($file);
		@rmdir($dir);

		$this->assertTrue(is_array($info));
		$this->assertSame("\x1f\x8b", substr($payload, 0, 2));
		$this->assertSame('Compressed body', gzinflate(substr($payload, 10, -8)));
		$this->assertSame('Content-Type: text/html; charset=UTF-8', $info['headers'][0][0]);
	}

	// --------------------------------------------------------------------

	public function test_display_decompresses_cached_output_without_controller()
	{
		if ( ! extension_loaded('zlib'))
		{
			$this->markTestSkipped('zlib extension is not available.');
		}

		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
function log_message(\$level, \$message) { return TRUE; }
function &get_mimes() { static \$mimes = array(); return \$mimes; }
function config_item(\$item) { return \$item === 'compress_output' ? TRUE : NULL; }
function is_php(\$version) { return version_compare(PHP_VERSION, \$version, '>='); }
class Output_test_Benchmark { public function elapsed_time(\$a, \$b) { return '0.001'; } }
function &load_class(\$class, \$directory = 'libraries', \$param = NULL)
{
	static \$objects = array();
	if ( ! isset(\$objects[\$class]))
	{
		\$objects[\$class] = (\$class === 'Benchmark') ? new Output_test_Benchmark() : new stdClass();
	}
	return \$objects[\$class];
}
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('ENVIRONMENT', 'testing');
require BASEPATH.'core/Output.php';
\$output = new CI_Output();
\$output->parse_exec_vars = FALSE;
\$output->_display(gzencode('Decompressed body'));
PHP;

		$response = $this->run_php_cgi($script, array('HTTP_ACCEPT_ENCODING' => ''));

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame('Decompressed body', $response['body']);
	}

	// --------------------------------------------------------------------

	protected function _run_cache_header_script($if_modified_since = NULL)
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
function log_message(\$level, \$message) {}
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('SYSTEM_PATH', BASEPATH);
define('ENVIRONMENT', 'testing');
require BASEPATH.'core/Common.php';
require BASEPATH.'core/Output.php';
\$_SERVER['REQUEST_TIME'] = 1000000000;
\$output = new CI_Output();
\$output->set_cache_header(999999000, 1000003600);
echo 'body';
PHP;

		$env = array();
		if ($if_modified_since !== NULL)
		{
			$env['HTTP_IF_MODIFIED_SINCE'] = $if_modified_since;
		}

		return $this->run_php_cgi($script, $env);
	}

	// --------------------------------------------------------------------

	public function test_set_cache_header()
	{
		$response = $this->_run_cache_header_script();

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame(200, $response['status']);
		$this->assertSame('body', $response['body']);
		$this->assertSame(array('public'), $response['headers']['pragma']);
		$this->assertSame(array('max-age=3600, public'), $response['headers']['cache-control']);
		$this->assertSame(
			array(gmdate('D, d M Y H:i:s', 1000003600).' GMT'),
			$response['headers']['expires']
		);
		$this->assertSame(
			array(gmdate('D, d M Y H:i:s', 999999000).' GMT'),
			$response['headers']['last-modified']
		);
	}

	// --------------------------------------------------------------------

	public function test_set_cache_header_not_modified()
	{
		$if_modified_since = gmdate('D, d M Y H:i:s', 999999000).' GMT';
		$response = $this->_run_cache_header_script($if_modified_since);

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame(304, $response['status']);
		$this->assertSame('', (string) $response['body']);
		$this->assertFalse(isset($response['headers']['cache-control']));
		$this->assertFalse(isset($response['headers']['pragma']));
	}

	// --------------------------------------------------------------------

	public function test_display_with_controller_runs_profiler_and_output_callback()
	{
		if ( ! class_exists('CI_Controller', FALSE))
		{
			require_once SYSTEM_PATH.'core/Controller.php';
		}

		$original = $this->ci_instance();
		$ci = new Output_test_Controller_Stub();
		$this->ci_instance($ci);

		$this->output->enable_profiler(TRUE);
		$this->output->set_profiler_sections(array(
			'queries' => TRUE,
			'query_toggle_count' => 12
		));
		$this->output->final_output = '<html><body>Hello</body></html>';

		$this->output->_display();

		$received = $ci->received;
		$calls = $ci->calls;
		$libraries = $ci->load->libraries;
		$sections = $ci->profiler->sections;
		$runs = $ci->profiler->runs;

		$this->ci_instance($original);

		$this->assertSame(1, $calls);
		$this->assertSame(array('profiler'), $libraries);
		$this->assertSame(TRUE, $sections['queries']);
		$this->assertSame(12, $sections['query_toggle_count']);
		$this->assertSame(1, $runs);
		$this->assertSame(
			'<html><body>Hello<div id="profiler">profile</div></body></html>',
			$received
		);
	}

	// --------------------------------------------------------------------

	public function test_display_with_controller_writes_cache_and_echoes_without_output_method()
	{
		if ( ! class_exists('CI_Controller', FALSE))
		{
			require_once SYSTEM_PATH.'core/Controller.php';
		}

		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_output_display_ci_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);
		$prefix = 'http://example.com/index.php';

		$uri = new Mock_Core_URI();
		$uri->uri_string = 'controller/page';
		$config = new CI_TestConfig();
		$config->config = array(
			'cache_path' => $dir,
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => FALSE,
			'charset' => 'UTF-8'
		);

		$original = $this->ci_instance();
		$ci = new stdClass();
		$ci->config = $config;
		$ci->uri = $uri;
		$ci->load = new Output_test_Load_Stub();
		$this->ci_instance($ci);

		$this->output->cache(10);
		$this->output->set_header('X-Display: cached');
		$this->output->final_output = 'Controller output';

		ob_start();
		$this->output->_display();
		$displayed = ob_get_clean();

		$this->ci_instance($original);

		$file = $dir.md5($prefix.'controller/page');
		$exists = file_exists($file);
		$content = $exists ? file_get_contents($file) : '';
		$separator = strpos($content, 'ENDCI--->');
		$payload = $separator === FALSE ? '' : substr($content, $separator + strlen('ENDCI--->'));

		@unlink($file);
		@rmdir($dir);

		$this->assertSame('Controller output', $displayed);
		$this->assertTrue($exists);
		$this->assertSame('Controller output', $payload);
	}

	// --------------------------------------------------------------------

	public function test_write_cache_reports_unwritable_target_path()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_output_blocked_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);
		$prefix = 'http://example.com/index.php';
		$target = $dir.md5($prefix.'blocked/page');
		mkdir($target, 0777, TRUE);

		$uri = new Mock_Core_URI();
		$uri->uri_string = 'blocked/page';
		$this->ci_set_config(array(
			'cache_path' => $dir,
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => FALSE,
			'charset' => 'UTF-8'
		));
		$this->ci_instance_var('uri', $uri);
		$this->output->cache(5);
		$this->output->cache_header_calls = array();

		$this->output->_write_cache('Ignored body');

		$calls = $this->output->cache_header_calls;
		$is_dir = is_dir($target);

		@rmdir($target);
		@rmdir($dir);

		$this->assertSame(array(), $calls);
		$this->assertTrue($is_dir);
	}

	// --------------------------------------------------------------------

	public function test_delete_cache_uses_default_application_cache_path()
	{
		$uri = new Mock_Core_URI();
		$uri->uri_string = 'default/path';
		$this->ci_set_config(array(
			'cache_path' => '',
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => FALSE,
			'charset' => 'UTF-8'
		));
		$this->ci_instance_var('uri', $uri);

		$filename = md5('http://example.com/index.phpdefault/path');
		$cache_dir = $this->ci_app_root->getChild('cache');
		if ( ! $cache_dir)
		{
			$cache_dir = $this->ci_vfs_mkdir('cache', $this->ci_app_root);
		}
		vfsStream::newFile($filename)->withContent('cached')->at($cache_dir);
		$file = APPPATH.'cache/'.$filename;

		$before = file_exists($file);
		$result = $this->output->delete_cache();
		$after = file_exists($file);

		$this->assertTrue($before);
		$this->assertTrue($result);
		$this->assertFalse($after);
	}

	// --------------------------------------------------------------------

	public function test_byte_safe_helpers_with_func_overload()
	{
		if ( ! extension_loaded('mbstring'))
		{
			$this->markTestSkipped('mbstring extension is not available.');
		}

		$property = new ReflectionProperty('CI_Output', 'func_overload');
		if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
		$previous = $property->getValue();
		$property->setValue(NULL, TRUE);

		$strlen = Output_test_Output::byte_strlen("\xC3\xA9");
		$substr_full = Output_test_Output::byte_substr('abc', 1);
		$substr_part = Output_test_Output::byte_substr('abc', 1, 1);

		$property->setValue(NULL, FALSE);
		$plain_strlen = Output_test_Output::byte_strlen("\xC3\xA9");
		$plain_substr = Output_test_Output::byte_substr('abc', 1, 1);

		$property->setValue(NULL, $previous);

		$this->assertSame(2, $strlen);
		$this->assertSame('bc', $substr_full);
		$this->assertSame('b', $substr_part);
		$this->assertSame(2, $plain_strlen);
		$this->assertSame('b', $plain_substr);
	}

	// --------------------------------------------------------------------

	public function test_display_serves_compressed_cache_with_gzip_headers()
	{
		if ( ! extension_loaded('zlib'))
		{
			$this->markTestSkipped('zlib extension is not available.');
		}

		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
function log_message(\$level, \$message) { return TRUE; }
function &get_mimes() { static \$mimes = array(); return \$mimes; }
function config_item(\$item) { return \$item === 'compress_output' ? TRUE : NULL; }
function is_php(\$version) { return version_compare(PHP_VERSION, \$version, '>='); }
class Output_test_Benchmark { public function elapsed_time(\$a, \$b) { return '0.001'; } }
function &load_class(\$class, \$directory = 'libraries', \$param = NULL)
{
	static \$objects = array();
	if ( ! isset(\$objects[\$class]))
	{
		\$objects[\$class] = (\$class === 'Benchmark') ? new Output_test_Benchmark() : new stdClass();
	}
	return \$objects[\$class];
}
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('ENVIRONMENT', 'testing');
require BASEPATH.'core/Output.php';
\$compressed = gzencode('Compressed body');
\$output = new CI_Output();
\$output->parse_exec_vars = FALSE;
\$output->_display(\$compressed);
PHP;

		$response = $this->run_php_cgi($script, array('HTTP_ACCEPT_ENCODING' => 'gzip'));

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame(array('gzip'), $response['headers']['content-encoding']);
		$this->assertSame(
			array((string) strlen(gzencode('Compressed body'))),
			$response['headers']['content-length']
		);
		$this->assertSame('Compressed body', gzinflate(substr($response['body'], 10, -8)));
	}

	// --------------------------------------------------------------------

	public function test_display_with_controller_uses_output_compression_handler()
	{
		if ( ! extension_loaded('zlib'))
		{
			$this->markTestSkipped('zlib extension is not available.');
		}

		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
function log_message(\$level, \$message) { return TRUE; }
function &get_mimes() { static \$mimes = array(); return \$mimes; }
function config_item(\$item) { return \$item === 'compress_output' ? TRUE : NULL; }
function is_php(\$version) { return version_compare(PHP_VERSION, \$version, '>='); }
class Output_test_Benchmark { public function elapsed_time(\$a, \$b) { return '0.001'; } }
function &load_class(\$class, \$directory = 'libraries', \$param = NULL)
{
	static \$objects = array();
	if ( ! isset(\$objects[\$class]))
	{
		\$objects[\$class] = (\$class === 'Benchmark') ? new Output_test_Benchmark() : new stdClass();
	}
	return \$objects[\$class];
}
class CI_Controller {}
function &get_instance() { return \$GLOBALS['ci']; }
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('ENVIRONMENT', 'testing');
require BASEPATH.'core/Output.php';
\$GLOBALS['ci'] = new stdClass();
\$output = new CI_Output();
\$output->parse_exec_vars = FALSE;
\$output->final_output = 'Controller compressed body';
\$output->_display();
PHP;

		$response = $this->run_php_cgi($script, array('HTTP_ACCEPT_ENCODING' => 'gzip'));

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame(array('gzip'), $response['headers']['content-encoding']);
		$this->assertSame('Controller compressed body', gzinflate(substr($response['body'], 10, -8)));
	}

	// --------------------------------------------------------------------

	public function test_set_content_type_and_profiler_sections_null_inputs()
	{
		$output = $this->output;

		$content_type = $this->ci_call_without_php_errors(function () use ($output)
		{
			return $output->set_content_type(NULL);
		});
		$sections_null = $this->ci_call_without_php_errors(function () use ($output)
		{
			return $output->set_profiler_sections(NULL);
		});
		$sections_string = $this->ci_call_without_php_errors(function () use ($output)
		{
			return $output->set_profiler_sections('invalid');
		});

		$reflection = new ReflectionClass($output);
		$mime_type = $reflection->getProperty('mime_type');
		if (PHP_VERSION_ID < 80100) { $mime_type->setAccessible(TRUE); }

		$this->assertSame($output, $content_type);
		$this->assertSame($output, $sections_null);
		$this->assertSame($output, $sections_string);
		$this->assertSame('', $mime_type->getValue($output));
		$this->assertSame('; charset=UTF-8', $output->get_header('content-type'));
	}

	// --------------------------------------------------------------------

	public function test_scalar_content_type_and_profiler_sections_are_normalized()
	{
		$output = $this->output;

		$result = $this->ci_call_without_php_errors(function () use ($output)
		{
			$output->set_content_type(123);
			$output->set_profiler_sections(array(
				'benchmarks' => FALSE,
				'get' => 0,
				'post' => 'enabled',
				'queries' => NULL,
				'query_toggle_count' => -5
			));

			$reflection = new ReflectionClass($output);
			$mime = $reflection->getProperty('mime_type');
			if (PHP_VERSION_ID < 80100) { $mime->setAccessible(TRUE); }
			$sections = $reflection->getProperty('_profiler_sections');
			if (PHP_VERSION_ID < 80100) { $sections->setAccessible(TRUE); }

			return array(
				'mime' => $mime->getValue($output),
				'header' => $output->get_header('content-type'),
				'sections' => $sections->getValue($output)
			);
		});

		$this->assertSame('123', $result['mime']);
		$this->assertSame('123; charset=UTF-8', $result['header']);
		$this->assertFalse($result['sections']['benchmarks']);
		$this->assertTrue($result['sections']['get']);
		$this->assertTrue($result['sections']['post']);
		$this->assertTrue($result['sections']['queries']);
		$this->assertSame(-5, $result['sections']['query_toggle_count']);
	}

}
