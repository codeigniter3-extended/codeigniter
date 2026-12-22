<?php

class URI_test extends CI_TestCase {

	public function set_up()
	{
		$this->uri = new Mock_Core_URI();
	}

	// --------------------------------------------------------------------

	/* As of the following commit, _set_uri_string() is a protected method:

		https://github.com/bcit-ci/CodeIgniter/commit/d461934184d95b0cfb2feec93f27b621ef72a5c2

	public function test_set_uri_string()
	{
		// Slashes get killed
		$this->uri->_set_uri_string('/');
		$this->assertEquals('', $this->uri->uri_string);

		$this->uri->_set_uri_string('nice/uri');
		$this->assertEquals('nice/uri', $this->uri->uri_string);
	}
	*/

	// --------------------------------------------------------------------

	/*

		This has been moved to the constructor

	public function test_fetch_uri_string()
	{
		define('SELF', 'index.php');

		// uri_protocol: AUTO
		$this->uri->config->set_item('uri_protocol', 'AUTO');

		// Test a variety of request uris
		$requests = array(
			'/index.php/controller/method' => 'controller/method',
			'/index.php?/controller/method' => 'controller/method',
			'/index.php?/controller/method/?var=foo' => 'controller/method'
		);

		foreach ($requests as $request => $expected)
		{
			$_SERVER['SCRIPT_NAME'] = '/index.php';
			$_SERVER['REQUEST_URI'] = $request;

			$this->uri->_fetch_uri_string();
			$this->assertEquals($expected, $this->uri->uri_string);
		}

		// Test a subfolder
		$_SERVER['SCRIPT_NAME'] = '/subfolder/index.php';
		$_SERVER['REQUEST_URI'] = '/subfolder/index.php/controller/method';

		$this->uri->_fetch_uri_string();
		$this->assertEquals('controller/method', $this->uri->uri_string);

		// death to request uri
		unset($_SERVER['REQUEST_URI']);

		// life to path info
		$_SERVER['PATH_INFO'] = '/controller/method/';

		$this->uri->_fetch_uri_string();
		$this->assertEquals('controller/method', $this->uri->uri_string);

		// death to path info
		// At this point your server must be seriously drunk
		unset($_SERVER['PATH_INFO']);

		$_SERVER['QUERY_STRING'] = '/controller/method/';

		$this->uri->_fetch_uri_string();
		$this->assertEquals('controller/method', $this->uri->uri_string);

		// At this point your server is a labotomy victim
		unset($_SERVER['QUERY_STRING']);

		$_GET['/controller/method/'] = '';

		$this->uri->_fetch_uri_string();
		$this->assertEquals('controller/method', $this->uri->uri_string);

		// Test coverage implies that these will work
		// uri_protocol: REQUEST_URI
		// uri_protocol: CLI
	}
	*/

	// --------------------------------------------------------------------

	/*

		This has been moved into _set_uri_string()

	public function test_explode_segments()
	{
		// Let's test the function's ability to clean up this mess
		$uris = array(
			'test/uri' => array('test', 'uri'),
			'/test2/uri2' => array('test2', 'uri2'),
			'//test3/test3///' => array('test3', 'test3')
		);

		foreach ($uris as $uri => $a)
		{
			$this->uri->segments = array();
			$this->uri->uri_string = $uri;
			$this->uri->_explode_segments();

			$this->assertEquals($a, $this->uri->segments);
		}
	}
	*/
	// --------------------------------------------------------------------

	public function test_filter_uri_passing()
	{
		$this->uri->_set_permitted_uri_chars('a-z 0-9~%.:_\-');

		$str = 'abc01239~%.:_-';
		$this->uri->filter_uri($str);
	}

	// --------------------------------------------------------------------

	public function test_filter_uri_throws_error()
	{
		$this->setExpectedException('RuntimeException');

		$this->uri->config->set_item('enable_query_strings', FALSE);
		$this->uri->_set_permitted_uri_chars('a-z 0-9~%.:_\-');
		$segment = '$this()'; // filter_uri() accepts by reference
		$this->uri->filter_uri($segment);
	}

	// --------------------------------------------------------------------

	public function test_set_uri_string_web()
	{
		$this->uri->config->set_item('url_suffix', '.html');
		$this->uri->config->set_item('enable_query_strings', FALSE);

		$this->uri->_set_uri_string('/foo/bar.html/');

		$this->assertSame('foo/bar', $this->uri->uri_string);
		$this->assertSame('foo', $this->uri->segment(1));
		$this->assertSame('bar', $this->uri->segment(2));
		$this->assertNull($this->uri->segment(3));
	}

	// --------------------------------------------------------------------

	public function test_set_uri_string_web_filters_disallowed_chars()
	{
		$this->uri->segments = array();
		$this->uri->uri_string = '';
		$this->uri->_set_permitted_uri_chars('a-z 0-9~%.:_\-');

		$this->setExpectedException('RuntimeException');

		$this->uri->_set_uri_string('foo/$bar');
	}

	// --------------------------------------------------------------------

	public function test_set_uri_string_cli_ignores_suffix_and_filter()
	{
		$this->uri->segments = array();
		$this->uri->config->set_item('url_suffix', '.html');
		$this->uri->config->set_item('enable_query_strings', TRUE);

		$this->uri->_set_uri_string('/foo/ bar.html /bad$char/', TRUE);

		$this->assertSame('foo/ bar.html /bad$char', $this->uri->uri_string);
		$this->assertSame(array(1 => 'foo', 2 => 'bar.html', 3 => 'bad$char'), $this->uri->segments);
	}

	// --------------------------------------------------------------------

	public function test_set_uri_string_cli_empty()
	{
		$this->uri->segments = array(1 => 'old');
		$this->uri->_set_uri_string('///', TRUE);

		$this->assertSame('', $this->uri->uri_string);
		$this->assertSame(array(1 => 'old'), $this->uri->segments);
	}

	// --------------------------------------------------------------------

	public function test_cli_constructor_ignores_config()
	{
		$project_base = PROJECT_BASE;
		$script = <<<'PHP'
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED);
$project_base = %s;
$app_path = rtrim(sys_get_temp_dir(), '/\\').'/ci_cli_uri_'.uniqid('', TRUE);
mkdir($app_path.'/config', 0777, TRUE);
mkdir($app_path.'/logs', 0777, TRUE);
$config = "<?php\n\$config = array(\n"
	."    'enable_query_strings' => TRUE,\n"
	."    'url_suffix' => '.html',\n"
	."    'permitted_uri_chars' => 'a-z',\n"
	."    'index_page' => 'index.php',\n"
	."    'base_url' => 'http://example.com/',\n"
	."    'subclass_prefix' => 'MY_',\n"
	."    'log_path' => '".$app_path."/logs/',\n"
	."    'log_threshold' => 0\n"
	.");";
file_put_contents($app_path.'/config/config.php', $config);
define('BASEPATH', $project_base.'system/');
define('APPPATH', $app_path.'/');
define('SYSTEM_PATH', BASEPATH);
define('VIEWPATH', APPPATH.'views/');
define('ENVIRONMENT', 'development');
defined('MB_ENABLED') OR define('MB_ENABLED', FALSE);
defined('ICONV_ENABLED') OR define('ICONV_ENABLED', FALSE);
defined('UTF8_ENABLED') OR define('UTF8_ENABLED', FALSE);
require_once BASEPATH.'core/Common.php';
require_once BASEPATH.'core/URI.php';
$uri = new CI_URI();
$output = json_encode(array('uri_string' => $uri->uri_string, 'segments' => $uri->segments));
unlink($app_path.'/config/config.php');
rmdir($app_path.'/config');
rmdir($app_path.'/logs');
rmdir($app_path);
echo $output;
PHP;
		$script = sprintf($script, var_export($project_base, TRUE));
		$result = $this->run_php_cli($script, array('foo', 'bar.html', 'b$z'));

		if ($result === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $result['exit_code'], $result['stderr']);
		$data = json_decode($result['output'], TRUE);
		$this->assertTrue(is_array($data), $result['output'].$result['stderr']);
		$this->assertSame('foo/bar.html/b$z', $data['uri_string']);
		$this->assertSame(array(1 => 'foo', 2 => 'bar.html', 3 => 'b$z'), $data['segments']);
	}

	// --------------------------------------------------------------------

	public function test_segment()
	{
		$this->uri->segments = array(1 => 'controller');
		$this->assertEquals($this->uri->segment(1), 'controller');
		$this->assertEquals($this->uri->segment(2, 'default'), 'default');
	}

	// --------------------------------------------------------------------

	public function test_rsegment()
	{
		$this->uri->rsegments = array(1 => 'method');
		$this->assertEquals($this->uri->rsegment(1), 'method');
		$this->assertEquals($this->uri->rsegment(2, 'default'), 'default');
	}

	// --------------------------------------------------------------------

	public function test_uri_to_assoc()
	{
		$this->uri->segments = array('a', '1', 'b', '2', 'c', '3');

		$this->assertEquals(
			array('a' => '1', 'b' => '2', 'c' => '3'),
			$this->uri->uri_to_assoc(1)
		);

		$this->assertEquals(
			array('b' => '2', 'c' => '3'),
			$this->uri->uri_to_assoc(3)
		);

		$this->uri->keyval = array(); // reset cache
		$this->uri->segments = array('a', '1', 'b', '2', 'c');

		$this->assertEquals(
			array('a' => '1', 'b' => '2', 'c' => FALSE),
			$this->uri->uri_to_assoc(1)
		);

		$this->uri->keyval = array(); // reset cache
		$this->uri->segments = array('a', '1');

		// test default
		$this->assertEquals(
			array('a' => '1', 'b' => FALSE),
			$this->uri->uri_to_assoc(1, array('a', 'b'))
		);
	}

	// --------------------------------------------------------------------

	public function test_ruri_to_assoc()
	{
		$this->uri->rsegments = array('x', '1', 'y', '2', 'z', '3');

		$this->assertEquals(
			array('x' => '1', 'y' => '2', 'z' => '3'),
			$this->uri->ruri_to_assoc(1)
		);

		$this->assertEquals(
			array('y' => '2', 'z' => '3'),
			$this->uri->ruri_to_assoc(3)
		);

		$this->uri->keyval = array(); // reset cache
		$this->uri->rsegments = array('x', '1', 'y', '2', 'z');

		$this->assertEquals(
			array('x' => '1', 'y' => '2', 'z' => FALSE),
			$this->uri->ruri_to_assoc(1)
		);

		$this->uri->keyval = array(); // reset cache
		$this->uri->rsegments = array('x', '1');

		// test default
		$this->assertEquals(
			array('x' => '1', 'y' => FALSE),
			$this->uri->ruri_to_assoc(1, array('x', 'y'))
		);
	}

	// --------------------------------------------------------------------

	public function test_assoc_to_uri()
	{
		$this->uri->config->set_item('uri_string_slashes', 'none');
		$this->assertEquals('a/1/b/2', $this->uri->assoc_to_uri(array('a' => '1', 'b' => '2')));
	}

	// --------------------------------------------------------------------

	public function test_slash_segment()
	{
		$this->uri->segments[1] = 'segment';
		$this->uri->rsegments[1] = 'segment';

		$this->assertEquals('/segment/', $this->uri->slash_segment(1, 'both'));
		$this->assertEquals('/segment/', $this->uri->slash_rsegment(1, 'both'));

		$a = '/segment';
		$this->assertEquals('/segment', $this->uri->slash_segment(1, 'leading'));
		$this->assertEquals('/segment', $this->uri->slash_rsegment(1, 'leading'));

		$this->assertEquals('segment/', $this->uri->slash_segment(1, 'trailing'));
		$this->assertEquals('segment/', $this->uri->slash_rsegment(1, 'trailing'));
	}


	// --------------------------------------------------------------------

	public function test_segment_arrays_and_totals()
	{
		$this->uri->segments = array(1 => 'foo', 2 => 'bar');
		$this->uri->rsegments = array(1 => 'one', 2 => 'two', 3 => 'three');

		$this->assertSame(array(1 => 'foo', 2 => 'bar'), $this->uri->segment_array());
		$this->assertSame(2, $this->uri->total_segments());
		$this->assertSame(array(1 => 'one', 2 => 'two', 3 => 'three'), $this->uri->rsegment_array());
		$this->assertSame(3, $this->uri->total_rsegments());
	}

	// --------------------------------------------------------------------

	public function test_uri_string_getter()
	{
		$this->uri->uri_string = 'foo/bar/baz';

		$this->assertSame('foo/bar/baz', $this->uri->uri_string());
	}

	// --------------------------------------------------------------------

	public function test_ruri_string()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED);
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('SYSTEM_PATH', BASEPATH);
define('ENVIRONMENT', 'testing');
\$GLOBALS['router_directory'] = '';
function load_class(\$class, \$directory = 'libraries', \$param = NULL)
{
	\$router = new stdClass();
	\$router->directory = \$GLOBALS['router_directory'];
	return \$router;
}
require BASEPATH.'core/URI.php';
class URI_test_RURI extends CI_URI {
	public function __construct() {}
}
\$uri = new URI_test_RURI();
\$uri->rsegments = array('users', 'edit');
\$GLOBALS['router_directory'] = '/admin/';
echo \$uri->ruri_string()."\\n";
\$GLOBALS['router_directory'] = '';
echo \$uri->ruri_string();
PHP;

		$response = $this->run_php_cli($script);

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame("admin/users/edit\nusers/edit", $response['output']);
	}

}
