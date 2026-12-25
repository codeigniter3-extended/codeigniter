<?php

class URI_test_URI extends Mock_Core_URI {

	public function parse_request_uri()
	{
		return $this->_parse_request_uri();
	}

	public function parse_query_string()
	{
		return $this->_parse_query_string();
	}

	public function parse_argv()
	{
		return $this->_parse_argv();
	}

	public function remove_relative_directory($uri)
	{
		return $this->_remove_relative_directory($uri);
	}

}

class URI_test extends CI_TestCase {

	protected $server_backup = array();
	protected $get_backup = array();
	protected $uri;

	public function set_up()
	{
		if ( ! defined('UTF8_ENABLED'))
		{
			$this->ci_set_config('charset', 'UTF-8');
			new Mock_Core_Utf8();
		}

		$this->server_backup = $_SERVER;
		$this->get_backup = $_GET;
		$this->uri = new URI_test_URI();
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		$_SERVER = $this->server_backup;
		$_GET = $this->get_backup;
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
ini_set('display_errors', '1');
error_reporting(E_ALL);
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
ini_set('display_errors', '1');
error_reporting(E_ALL);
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

	// --------------------------------------------------------------------

	public function test_ruri_string_handles_null_directory_without_deprecation()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('SYSTEM_PATH', BASEPATH);
define('ENVIRONMENT', 'testing');
\$GLOBALS['router_directory'] = NULL;
function load_class(\$class, \$directory = 'libraries', \$param = NULL)
{
	\$router = new stdClass();
	\$router->directory = \$GLOBALS['router_directory'];
	return \$router;
}
require BASEPATH.'core/URI.php';
class URI_test_RURI_NULL extends CI_URI {
	public function __construct() {}
}
\$uri = new URI_test_RURI_NULL();
\$uri->rsegments = array('users', 'edit');
\$deprecations = array();
set_error_handler(function (\$severity, \$message) use (&\$deprecations)
{
	if (\$severity === E_DEPRECATED OR \$severity === E_USER_DEPRECATED)
	{
		\$deprecations[] = \$message;
	}
	return FALSE;
});
\$value = \$uri->ruri_string();
restore_error_handler();
echo json_encode(array('value' => \$value, 'deprecations' => \$deprecations));
PHP;

		$response = $this->run_php_cli($script);

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame(
			array('value' => 'users/edit', 'deprecations' => array()),
			json_decode($response['output'], TRUE)
		);
	}

	// --------------------------------------------------------------------

	public function test_parse_request_uri_requires_server_vars()
	{
		unset($_SERVER['REQUEST_URI'], $_SERVER['SCRIPT_NAME']);
		$this->assertSame('', $this->uri->parse_request_uri());

		$_SERVER['REQUEST_URI'] = '/index.php/foo';
		$this->assertSame('', $this->uri->parse_request_uri());
	}

	// --------------------------------------------------------------------

	public function test_parse_request_uri_strips_script_name_and_parses_query()
	{
		$_SERVER['SCRIPT_NAME'] = '/index.php';
		$_SERVER['REQUEST_URI'] = '/index.php/controller/method?foo=bar&baz=1';

		$result = $this->uri->parse_request_uri();

		$this->assertSame('controller/method', $result);
		$this->assertSame('foo=bar&baz=1', $_SERVER['QUERY_STRING']);
		$this->assertSame(array('foo' => 'bar', 'baz' => '1'), $_GET);
	}

	// --------------------------------------------------------------------

	public function test_parse_request_uri_extracts_nginx_style_query_uri()
	{
		$_SERVER['SCRIPT_NAME'] = '/index.php';
		$_SERVER['REQUEST_URI'] = '/index.php?/controller/method/?var=foo';

		$result = $this->uri->parse_request_uri();

		$this->assertSame('controller/method', $result);
		$this->assertSame('var=foo', $_SERVER['QUERY_STRING']);
		$this->assertSame(array('var' => 'foo'), $_GET);
	}

	// --------------------------------------------------------------------

	public function test_parse_request_uri_uses_script_directory_and_cleans_dot_segments()
	{
		$_SERVER['SCRIPT_NAME'] = '/subfolder/index.php';
		$_SERVER['REQUEST_URI'] = '/subfolder/foo/../bar//baz/0/qux?x=1';

		$result = $this->uri->parse_request_uri();

		$this->assertSame('foo/bar/baz/0/qux', $result);
		$this->assertSame('x=1', $_SERVER['QUERY_STRING']);
		$this->assertSame(array('x' => '1'), $_GET);
	}

	// --------------------------------------------------------------------

	public function test_parse_request_uri_strips_encoded_script_directory()
	{
		$_SERVER['SCRIPT_NAME'] = '/Folder 1/Folder2/Folder3/index.php';
		$_SERVER['REQUEST_URI'] = '/Folder%201/Folder2/Folder3/index.php/controller/method?foo=bar';

		$result = $this->uri->parse_request_uri();

		$this->assertSame('controller/method', $result);
		$this->assertSame('foo=bar', $_SERVER['QUERY_STRING']);
		$this->assertSame(array('foo' => 'bar'), $_GET);
	}

	// --------------------------------------------------------------------

	public function test_parse_request_uri_strips_encoded_script_directory_preserving_segment_encoding()
	{
		$_SERVER['SCRIPT_NAME'] = '/Folder 1/Folder2/Folder3/index.php';
		$_SERVER['REQUEST_URI'] = '/Folder%201/Folder2/Folder3/controller/foo%20bar';

		$this->assertSame('controller/foo%20bar', $this->uri->parse_request_uri());
	}

	// --------------------------------------------------------------------

	public function test_parse_request_uri_returns_root_for_empty_or_slash_path()
	{
		$_SERVER['SCRIPT_NAME'] = '/index.php';
		$_SERVER['REQUEST_URI'] = '/';
		$this->assertSame('/', $this->uri->parse_request_uri());

		$_SERVER['REQUEST_URI'] = '/index.php';
		$this->assertSame('/', $this->uri->parse_request_uri());

		$_SERVER['REQUEST_URI'] = '';
		$this->assertSame('/', $this->uri->parse_request_uri());
	}

	// --------------------------------------------------------------------

	public function test_parse_query_string_protocol_variants()
	{
		$_SERVER['QUERY_STRING'] = '';
		$this->assertSame('', $this->uri->parse_query_string());

		$_SERVER['QUERY_STRING'] = '/controller/method/?var=foo';
		$this->assertSame('controller/method', $this->uri->parse_query_string());
		$this->assertSame('var=foo', $_SERVER['QUERY_STRING']);
		$this->assertSame(array('var' => 'foo'), $_GET);

		$_SERVER['QUERY_STRING'] = 'controller/method';
		$this->assertSame('controller/method', $this->uri->parse_query_string());
	}

	// --------------------------------------------------------------------

	public function test_parse_argv_joins_arguments()
	{
		$_SERVER['argv'] = array('index.php', 'foo', 'bar.html');
		$this->assertSame('foo/bar.html', $this->uri->parse_argv());

		$_SERVER['argv'] = array('index.php');
		$this->assertSame('', $this->uri->parse_argv());
	}

	// --------------------------------------------------------------------

	public function test_remove_relative_directory_filters_empty_and_parent_segments()
	{
		$this->assertSame('a/b/./0/c', $this->uri->remove_relative_directory('/a/../b//./0/c/'));
		$this->assertSame('', $this->uri->remove_relative_directory('///../'));
		$this->assertSame('', $this->uri->remove_relative_directory(''));
		$this->assertSame('', $this->uri->remove_relative_directory(NULL));

		$uri = $this->uri;
		$result = $this->ci_call_without_php_errors(function () use ($uri)
		{
			return array(
				'int' => $uri->remove_relative_directory(123),
				'zero' => $uri->remove_relative_directory(0),
				'false' => $uri->remove_relative_directory(FALSE),
				'true' => $uri->remove_relative_directory(TRUE)
			);
		});

		$this->assertSame(array('int' => '123', 'zero' => '0', 'false' => '', 'true' => '1'), $result);
	}

	// --------------------------------------------------------------------

	public function test_set_uri_string_web_empty_and_repeated_slashes()
	{
		$this->uri->config->set_item('url_suffix', '');
		$this->uri->config->set_item('enable_query_strings', FALSE);
		$this->uri->segments = array(1 => 'old');
		$this->uri->_set_uri_string('///');
		$this->assertSame('', $this->uri->uri_string);
		$this->assertSame(array(1 => 'old'), $this->uri->segments);

		$this->uri->segments = array();
		$this->uri->_set_uri_string('/foo//bar/');
		$this->assertSame('foo//bar', $this->uri->uri_string);
		$this->assertSame(array(1 => 'foo', 2 => 'bar'), $this->uri->segments);
	}

	// --------------------------------------------------------------------

	public function test_uri_to_assoc_non_numeric_defaults_and_cache()
	{
		$this->assertSame(
			array('a', 'b'),
			$this->uri->uri_to_assoc('invalid', array('a', 'b'))
		);

		$this->uri->segments = array();
		$this->assertSame(array(), $this->uri->uri_to_assoc(1));
		$this->assertSame(
			array('x' => NULL, 'y' => NULL),
			$this->uri->uri_to_assoc(1, array('x', 'y'))
		);

		$this->uri->keyval = array();
		$this->uri->segments = array(1 => 'a', 2 => '1');
		$first = $this->uri->uri_to_assoc(1);
		$this->assertSame(array('a' => '1'), $first);
		$this->assertSame(array(1 => $first), $this->uri->keyval['segment']);

		$this->uri->segments = array(1 => 'changed', 2 => '2');
		$this->assertSame($first, $this->uri->uri_to_assoc(1));
	}

	// --------------------------------------------------------------------

	public function test_constructor_uri_protocol_branches()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', {$project_base}.'system/');
define('UTF8_ENABLED', FALSE);
class URI_test_Config {
	public \$items = array();
	public function item(\$key) { return isset(\$this->items[\$key]) ? \$this->items[\$key] : FALSE; }
}
\$GLOBALS['cfg'] = new URI_test_Config();
\$GLOBALS['cfg']->items = array(
	'enable_query_strings' => FALSE,
	'permitted_uri_chars' => 'a-z 0-9~%.:_\\\\-',
	'url_suffix' => ''
);
function &load_class(\$class, \$directory = 'libraries', \$param = NULL) { return \$GLOBALS['cfg']; }
function is_cli() { return FALSE; }
function log_message(\$level, \$message) { return TRUE; }
function remove_invisible_characters(\$str, \$url_encoded = TRUE) { return preg_replace('/[\\x00-\\x08\\x0B\\x0C\\x0E-\\x1F\\x7F]+/', '', \$str); }
function show_error(\$message, \$status_code = 500, \$heading = 'An Error Was Encountered') { throw new RuntimeException(\$message); }
require BASEPATH.'core/URI.php';

\$results = array();
\$_SERVER['SCRIPT_NAME'] = '/index.php';
\$_SERVER['REQUEST_URI'] = '/index.php/from/request?x=1';
\$_SERVER['PATH_INFO'] = '/from/path';
\$_SERVER['CUSTOM_URI'] = '/from/custom';
\$_SERVER['QUERY_STRING'] = '/from/query?y=2';

\$GLOBALS['cfg']->items['uri_protocol'] = 'REQUEST_URI';
\$uri = new CI_URI();
\$results['request'] = \$uri->uri_string;

\$_SERVER['QUERY_STRING'] = '/from/query?y=2';
\$GLOBALS['cfg']->items['uri_protocol'] = 'QUERY_STRING';
\$uri = new CI_URI();
\$results['query'] = \$uri->uri_string;

\$GLOBALS['cfg']->items['uri_protocol'] = 'PATH_INFO';
\$uri = new CI_URI();
\$results['path_info'] = \$uri->uri_string;

\$GLOBALS['cfg']->items['uri_protocol'] = 'CUSTOM_URI';
\$uri = new CI_URI();
\$results['custom'] = \$uri->uri_string;

\$GLOBALS['cfg']->items['uri_protocol'] = 'MISSING_URI';
\$uri = new CI_URI();
\$results['fallback'] = \$uri->uri_string;

\$GLOBALS['cfg']->items['uri_protocol'] = '';
\$uri = new CI_URI();
\$results['empty_protocol'] = \$uri->uri_string;

\$GLOBALS['cfg']->items['enable_query_strings'] = TRUE;
\$uri = new CI_URI();
\$results['query_enabled'] = \$uri->uri_string;

echo json_encode(\$results);
PHP;

		$response = $this->run_php_cli($script);

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['output']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertSame('from/request', $data['request']);
		$this->assertSame('from/query', $data['query']);
		$this->assertSame('from/path', $data['path_info']);
		$this->assertSame('from/custom', $data['custom']);
		$this->assertSame('from/request', $data['fallback']);
		$this->assertSame('from/request', $data['empty_protocol']);
		$this->assertSame('', $data['query_enabled']);
	}

}
