<?php

class Router_Test_Router extends CI_Router {
	public function __construct() {}
}

class Router_test extends CI_TestCase {

	protected $request_method;
	protected $request_method_set;

	public function set_up()
	{
		if ( ! defined('UTF8_ENABLED'))
		{
			$this->ci_set_config('charset', 'UTF-8');
			new Mock_Core_Utf8();
		}

		$this->request_method_set = array_key_exists('REQUEST_METHOD', $_SERVER);
		if ($this->request_method_set)
		{
			$this->request_method = $_SERVER['REQUEST_METHOD'];
		}
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		$_GET = array();

		if ($this->request_method_set)
		{
			$_SERVER['REQUEST_METHOD'] = $this->request_method;
		}
		else
		{
			unset($_SERVER['REQUEST_METHOD']);
		}
	}

	// --------------------------------------------------------------------

	protected function _router_without_constructor()
	{
		return new Router_Test_Router();
	}

	// --------------------------------------------------------------------

	protected function _invoke($router, $method, $args = array())
	{
		$reflection = new ReflectionMethod($router, $method);
		if (PHP_VERSION_ID < 80100) { $reflection->setAccessible(TRUE); }
		return $reflection->invokeArgs($router, $args);
	}

	// --------------------------------------------------------------------

	protected function _invoke_validate_request($router, $segments)
	{
		return $this->_invoke($router, '_validate_request', array($segments));
	}

	// --------------------------------------------------------------------

	protected function _routing_router($segments, $routes = array())
	{
		$router = $this->_router_without_constructor();
		$router->uri = new Mock_Core_URI();
		$router->uri->segments = $segments;
		$router->routes = $routes;
		return $router;
	}

	// --------------------------------------------------------------------

	public function test_directory_defaults_to_empty_string()
	{
		$router = $this->_router_without_constructor();
		$this->assertSame('', $router->directory);
	}

	// --------------------------------------------------------------------

	public function test_set_directory()
	{
		$router = $this->_router_without_constructor();

		$router->set_directory('admin');
		$this->assertSame('admin/', $router->directory);

		$router->set_directory('sub', TRUE);
		$this->assertSame('admin/sub/', $router->directory);
	}

	// --------------------------------------------------------------------

	public function test_validate_request_detects_directory()
	{
		$this->ci_vfs_create('Users', '<?php', NULL, 'application/controllers/admin');

		$router = $this->_router_without_constructor();
		$router->directory = '';
		$router->translate_uri_dashes = FALSE;

		$segments = $this->_invoke_validate_request($router, array('admin', 'users'));

		$this->assertSame('admin/', $router->directory);
		$this->assertSame(array('users'), $segments);
	}

	// --------------------------------------------------------------------

	public function test_validate_request_skips_directory_detection_when_override_set()
	{
		$this->ci_vfs_create('Sub', '<?php', NULL, 'application/controllers/admin/sub');

		$router = $this->_router_without_constructor();
		$router->directory = 'admin/';
		$router->translate_uri_dashes = FALSE;

		$segments = $this->_invoke_validate_request($router, array('sub'));

		$this->assertSame('admin/', $router->directory);
		$this->assertSame(array('sub'), $segments);
	}

	// --------------------------------------------------------------------

	public function test_validate_request_returns_segments_when_controller_exists()
	{
		$this->ci_vfs_create('Users', '<?php', NULL, 'application/controllers/admin');

		$router = $this->_router_without_constructor();
		$router->directory = 'admin/';
		$router->translate_uri_dashes = FALSE;

		$segments = $this->_invoke_validate_request($router, array('users', 'edit'));

		$this->assertSame('admin/', $router->directory);
		$this->assertSame(array('users', 'edit'), $segments);
	}

	// --------------------------------------------------------------------

	public function test_query_string_directory_trigger()
	{
		$router = $this->_router_without_constructor();

		$config = new CI_TestConfig();
		$config->config = array(
			'enable_query_strings' => TRUE,
			'directory_trigger' => 'd',
			'controller_trigger' => 'c',
			'function_trigger' => 'f',
			'subclass_prefix' => 'MY_'
		);

		$router->config = $config;
		$router->uri = new Mock_Core_URI();
		$router->enable_query_strings = TRUE;
		$router->default_controller = 'home';
		$router->routes = array();

		$_GET['d'] = '/admin/';
		$_GET['c'] = 'users';
		$_GET['f'] = 'list';

		$method = new ReflectionMethod($router, '_set_routing');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }
		$method->invoke($router);

		$this->assertSame('admin/', $router->directory);
		$this->assertSame('users', $router->class);
		$this->assertSame('list', $router->method);
		$this->assertSame(array(1 => 'users', 2 => 'list'), $router->uri->rsegments);
	}

	// --------------------------------------------------------------------

	public function test_query_string_directory_trigger_does_not_override_existing_directory()
	{
		$router = $this->_router_without_constructor();

		$config = new CI_TestConfig();
		$config->config = array(
			'enable_query_strings' => TRUE,
			'directory_trigger' => 'd',
			'controller_trigger' => 'c',
			'function_trigger' => 'f',
			'subclass_prefix' => 'MY_'
		);

		$router->config = $config;
		$router->uri = new Mock_Core_URI();
		$router->enable_query_strings = TRUE;
		$router->default_controller = 'home';
		$router->routes = array();
		$router->set_directory('custom');

		$_GET['d'] = 'ignored';
		$_GET['c'] = 'users';

		$method = new ReflectionMethod($router, '_set_routing');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }
		$method->invoke($router);

		$this->assertSame('custom/', $router->directory);
		$this->assertSame('users', $router->class);
		$this->assertSame('index', $router->method);
	}

	// --------------------------------------------------------------------

	public function test_set_class_and_fetch_class()
	{
		$router = $this->_router_without_constructor();

		$router->set_class('admin/users.profile');
		$this->assertSame('adminusersprofile', $router->class);
		$this->assertSame('adminusersprofile', $router->fetch_class());
	}

	// --------------------------------------------------------------------

	public function test_set_method_and_fetch_method()
	{
		$router = $this->_router_without_constructor();

		$this->assertSame('index', $router->fetch_method());
		$router->set_method('edit');
		$this->assertSame('edit', $router->method);
		$this->assertSame('edit', $router->fetch_method());
	}

	// --------------------------------------------------------------------

	public function test_fetch_directory()
	{
		$router = $this->_router_without_constructor();

		$this->assertSame('', $router->fetch_directory());
		$router->set_directory('/admin/sub/');
		$this->assertSame('admin/sub/', $router->fetch_directory());
	}

	// --------------------------------------------------------------------

	public function test_parse_routes_static_wildcard_and_backreference()
	{
		$router = $this->_routing_router(
			array('about'),
			array('about' => 'pages/about')
		);
		$this->_invoke($router, '_parse_routes');
		$this->assertSame('pages', $router->class);
		$this->assertSame('about', $router->method);
		$this->assertSame(array(1 => 'pages', 2 => 'about'), $router->uri->rsegments);

		$router = $this->_routing_router(
			array('product', '42'),
			array('product/(:num)' => 'catalog/product_lookup/$1')
		);
		$this->_invoke($router, '_parse_routes');
		$this->assertSame('catalog', $router->class);
		$this->assertSame('product_lookup', $router->method);
		$this->assertSame(
			array(1 => 'catalog', 2 => 'product_lookup', 3 => '42'),
			$router->uri->rsegments
		);

		$router = $this->_routing_router(
			array('blog', 'hello-world'),
			array('blog/(:any)' => 'blog/view/$1')
		);
		$this->_invoke($router, '_parse_routes');
		$this->assertSame('blog', $router->class);
		$this->assertSame('view', $router->method);
		$this->assertSame(
			array(1 => 'blog', 2 => 'view', 3 => 'hello-world'),
			$router->uri->rsegments
		);
	}

	// --------------------------------------------------------------------

	public function test_parse_routes_falls_back_to_uri_segments()
	{
		$router = $this->_routing_router(
			array('news', 'view', '123'),
			array('other' => 'x/y')
		);
		$this->_invoke($router, '_parse_routes');
		$this->assertSame('news', $router->class);
		$this->assertSame('view', $router->method);
		$this->assertSame(
			array(1 => 'news', 2 => 'view', 3 => '123'),
			$router->uri->rsegments
		);
	}

	// --------------------------------------------------------------------

	public function test_parse_routes_http_verbs()
	{
		$routes = array(
			'api/(:any)' => array(
				'POST' => 'api/create/$1',
				'get' => 'api/read/$1'
			)
		);

		$_SERVER['REQUEST_METHOD'] = 'POST';
		$router = $this->_routing_router(array('api', 'widget'), $routes);
		$this->_invoke($router, '_parse_routes');
		$this->assertSame('api', $router->class);
		$this->assertSame('create', $router->method);
		$this->assertSame(
			array(1 => 'api', 2 => 'create', 3 => 'widget'),
			$router->uri->rsegments
		);

		$_SERVER['REQUEST_METHOD'] = 'GET';
		$router = $this->_routing_router(array('api', 'widget'), $routes);
		$this->_invoke($router, '_parse_routes');
		$this->assertSame('api', $router->class);
		$this->assertSame('read', $router->method);

		$_SERVER['REQUEST_METHOD'] = 'DELETE';
		$router = $this->_routing_router(array('api', 'widget'), $routes);
		$this->_invoke($router, '_parse_routes');
		$this->assertSame('api', $router->class);
		$this->assertSame('widget', $router->method);
		$this->assertSame(array(1 => 'api', 2 => 'widget'), $router->uri->rsegments);
	}

	// --------------------------------------------------------------------

	public function test_parse_routes_callable()
	{
		$captured = NULL;
		$callback = function ($id) use (&$captured)
		{
			$captured = $id;
			return 'callback/target/'.$id;
		};

		$router = $this->_routing_router(
			array('cb', '7'),
			array('cb/(:num)' => $callback)
		);
		$this->_invoke($router, '_parse_routes');

		$this->assertSame('7', $captured);
		$this->assertSame('callback', $router->class);
		$this->assertSame('target', $router->method);
		$this->assertSame(
			array(1 => 'callback', 2 => 'target', 3 => '7'),
			$router->uri->rsegments
		);
	}

	// --------------------------------------------------------------------

	public function test_set_request_translates_dashes_and_defaults_method()
	{
		$router = $this->_routing_router(array());
		$router->translate_uri_dashes = TRUE;

		$this->_invoke($router, '_set_request', array(array('my-page', 'some-action')));
		$this->assertSame('my_page', $router->class);
		$this->assertSame('some_action', $router->method);
		$this->assertSame(
			array(1 => 'my_page', 2 => 'some_action'),
			$router->uri->rsegments
		);

		$router = $this->_routing_router(array());
		$this->_invoke($router, '_set_request', array(array('contact')));
		$this->assertSame('contact', $router->class);
		$this->assertSame('index', $router->method);
		$this->assertSame(array(1 => 'contact', 2 => 'index'), $router->uri->rsegments);
	}

	// --------------------------------------------------------------------

	public function test_set_request_uses_default_controller()
	{
		$this->ci_vfs_create('Home', '<?php', NULL, 'application/controllers');

		$router = $this->_routing_router(array());
		$router->default_controller = 'home';
		$this->_invoke($router, '_set_request', array(array()));
		$this->assertSame('home', $router->class);
		$this->assertSame('index', $router->method);
		$this->assertSame(array(1 => 'home', 2 => 'index'), $router->uri->rsegments);

		$this->ci_vfs_create('Dashboard', '<?php', NULL, 'application/controllers');
		$router = $this->_routing_router(array());
		$router->default_controller = 'dashboard/main';
		$this->_invoke($router, '_set_request', array(array()));
		$this->assertSame('dashboard', $router->class);
		$this->assertSame('main', $router->method);

		$router = $this->_routing_router(array());
		$router->default_controller = 'missing';
		$this->_invoke($router, '_set_request', array(array()));
		$this->assertSame('', $router->class);
		$this->assertSame('index', $router->method);
	}

	// --------------------------------------------------------------------

	public function test_set_default_controller_requires_configuration()
	{
		$router = $this->_routing_router(array());

		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Unable to determine what should be displayed. A default route has not been specified in the routing file.'
		);
		$this->_invoke($router, '_set_request', array(array()));
	}

	// --------------------------------------------------------------------

	public function test_validate_request_translates_dashes_and_directory_only_segments()
	{
		$this->ci_vfs_create('User_profile', '<?php', NULL, 'application/controllers/admin');

		$router = $this->_router_without_constructor();
		$router->directory = 'admin/';
		$router->translate_uri_dashes = TRUE;

		$segments = $this->_invoke_validate_request($router, array('user-profile', 'edit'));
		$this->assertSame('admin/', $router->directory);
		$this->assertSame(array('user-profile', 'edit'), $segments);

		$this->ci_vfs_mkdir('sub', $this->ci_app_root->getChild('controllers')->getChild('admin'));
		$router = $this->_router_without_constructor();
		$router->directory = '';
		$segments = $this->_invoke_validate_request($router, array('admin', 'sub'));
		$this->assertSame('admin/sub/', $router->directory);
		$this->assertSame(array(), $segments);
	}

	// --------------------------------------------------------------------

	public function test_set_routing_loads_route_config_and_environment_override()
	{
		$this->ci_vfs_create(
			'routes',
			'<?php $route = array('
				.'"default_controller" => "home",'
				.'"translate_uri_dashes" => TRUE,'
				.'"about" => "pages/about"'
			.');',
			NULL,
			'application/config'
		);
		$this->ci_vfs_create(
			'routes',
			'<?php $route["default_controller"] = "landing"; $route["about"] = "site/about";',
			NULL,
			'application/config/'.ENVIRONMENT
		);

		$router = $this->_routing_router(array('about'));
		$router->uri->uri_string = 'about';
		$config = new CI_TestConfig();
		$config->config = array(
			'enable_query_strings' => FALSE,
			'subclass_prefix' => 'MY_'
		);
		$router->config = $config;
		$router->enable_query_strings = FALSE;

		$this->_invoke($router, '_set_routing');

		$this->assertSame('landing', $router->default_controller);
		$this->assertTrue($router->translate_uri_dashes);
		$this->assertSame(array('about' => 'site/about'), $router->routes);
		$this->assertSame('site', $router->class);
		$this->assertSame('about', $router->method);
	}

	// --------------------------------------------------------------------

	public function test_query_string_mode_without_controller_uses_default()
	{
		$this->ci_vfs_create('Home', '<?php', NULL, 'application/controllers');

		$router = $this->_routing_router(array());
		$config = new CI_TestConfig();
		$config->config = array(
			'enable_query_strings' => TRUE,
			'directory_trigger' => 'd',
			'controller_trigger' => 'c',
			'function_trigger' => 'f',
			'subclass_prefix' => 'MY_'
		);
		$router->config = $config;
		$router->enable_query_strings = TRUE;
		$router->default_controller = 'home';

		$this->_invoke($router, '_set_routing');

		$this->assertSame('', $router->directory);
		$this->assertSame('home', $router->class);
		$this->assertSame('index', $router->method);
		$this->assertSame(array(1 => 'home', 2 => 'index'), $router->uri->rsegments);
	}

	// --------------------------------------------------------------------

	public function test_set_routing_empty_uri_uses_default_controller()
	{
		$this->ci_vfs_create('Home', '<?php', NULL, 'application/controllers');

		$router = $this->_routing_router(array());
		$router->uri->uri_string = '';
		$router->default_controller = 'home';
		$config = new CI_TestConfig();
		$config->config = array(
			'enable_query_strings' => FALSE,
			'subclass_prefix' => 'MY_'
		);
		$router->config = $config;
		$router->enable_query_strings = FALSE;

		$this->_invoke($router, '_set_routing');

		$this->assertSame('home', $router->class);
		$this->assertSame('index', $router->method);
		$this->assertSame(array(1 => 'home', 2 => 'index'), $router->uri->rsegments);
	}

	// --------------------------------------------------------------------

	public function test_constructor_routes_uri_and_applies_overrides()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', {$project_base}.'system/');
define('ENVIRONMENT', 'testing');
define('UTF8_ENABLED', FALSE);
\$app_path = rtrim(sys_get_temp_dir(), '/\\\\').'/ci_router_ctor_'.uniqid('', TRUE);
mkdir(\$app_path.'/config', 0777, TRUE);
mkdir(\$app_path.'/controllers', 0777, TRUE);
define('APPPATH', \$app_path.'/');
define('SELF', 'index.php');
file_put_contents(\$app_path.'/config/routes.php', '<?php \$route = array("default_controller" => "home", "about" => "pages/about");');
file_put_contents(\$app_path.'/controllers/Home.php', '<?php class Home {}');
class Router_test_Config {
	public \$items = array();
	public function item(\$key) { return isset(\$this->items[\$key]) ? \$this->items[\$key] : FALSE; }
}
class Router_test_URI_Stub {
	public \$uri_string = 'about';
	public \$segments = array(1 => 'about');
	public \$rsegments = array();
	public function filter_uri(&\$str) {}
}
function &load_class(\$class, \$directory = 'libraries', \$param = NULL)
{
	if (\$class === 'Config')
	{
		return \$GLOBALS['cfg'];
	}
	return \$GLOBALS['uri'];
}
function is_cli() { return FALSE; }
function log_message(\$level, \$message) { return TRUE; }
function show_error(\$message, \$status_code = 500, \$heading = 'An Error Was Encountered') { throw new RuntimeException(\$message); }
require BASEPATH.'core/Router.php';
\$GLOBALS['cfg'] = new Router_test_Config();
\$GLOBALS['cfg']->items = array(
	'enable_query_strings' => FALSE,
	'subclass_prefix' => 'MY_',
	'directory_trigger' => 'd',
	'controller_trigger' => 'c',
	'function_trigger' => 'f'
);
\$GLOBALS['uri'] = new Router_test_URI_Stub();
\$router = new CI_Router(array(
	'directory' => 'admin',
	'controller' => 'users',
	'function' => 'edit'
));
\$result = array(
	'directory' => \$router->directory,
	'class' => \$router->class,
	'method' => \$router->method,
	'default_controller' => \$router->default_controller,
	'routes' => \$router->routes,
	'rsegments' => \$router->uri->rsegments
);
foreach (array(\$app_path.'/config/routes.php', \$app_path.'/controllers/Home.php') as \$file) { @unlink(\$file); }
@rmdir(\$app_path.'/config');
@rmdir(\$app_path.'/controllers');
@rmdir(\$app_path);
echo json_encode(\$result);
PHP;

		$response = $this->run_php_cli($script);

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['output']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertSame('admin/', $data['directory']);
		$this->assertSame('users', $data['class']);
		$this->assertSame('edit', $data['method']);
		$this->assertSame('home', $data['default_controller']);
		$this->assertSame(array('about' => 'pages/about'), $data['routes']);
		$this->assertSame(array(1 => 'pages', 2 => 'about'), $data['rsegments']);
	}

	// --------------------------------------------------------------------

	public function test_query_string_null_triggers_fall_back_to_default_controller()
	{
		$this->ci_vfs_create('Home', '<?php', NULL, 'application/controllers');

		$router = $this->_routing_router(array());
		$config = new CI_TestConfig();
		$config->config = array(
			'enable_query_strings' => TRUE,
			'directory_trigger' => NULL,
			'controller_trigger' => NULL,
			'function_trigger' => NULL,
			'subclass_prefix' => 'MY_'
		);
		$router->config = $config;
		$router->enable_query_strings = TRUE;
		$router->default_controller = 'home';
		$router->routes = array();

		$method = new ReflectionMethod($router, '_set_routing');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }
		$this->ci_call_without_php_errors(function () use ($method, $router)
		{
			$method->invoke($router);
		});

		$this->assertSame('', $router->directory);
		$this->assertSame('home', $router->class);
		$this->assertSame('index', $router->method);
	}

	// --------------------------------------------------------------------

	public function test_query_string_individual_null_triggers_are_handled_without_php_errors()
	{
		$this->ci_vfs_create('Home', '<?php', NULL, 'application/controllers/admin');

		$cases = array(
			array(
				'config' => array(
					'enable_query_strings' => TRUE,
					'directory_trigger' => NULL,
					'controller_trigger' => 'c',
					'function_trigger' => 'f',
					'subclass_prefix' => 'MY_'
				),
				'get' => array('c' => 'users', 'f' => 'list'),
				'expected' => array('', 'users', 'list', array(1 => 'users', 2 => 'list'))
			),
			array(
				'config' => array(
					'enable_query_strings' => TRUE,
					'directory_trigger' => 'd',
					'controller_trigger' => NULL,
					'function_trigger' => 'f',
					'subclass_prefix' => 'MY_'
				),
				'get' => array('d' => 'admin'),
				'expected' => array('admin/', 'home', 'index', array(1 => 'home', 2 => 'index'))
			),
			array(
				'config' => array(
					'enable_query_strings' => TRUE,
					'directory_trigger' => 'd',
					'controller_trigger' => 'c',
					'function_trigger' => NULL,
					'subclass_prefix' => 'MY_'
				),
				'get' => array('c' => 'users'),
				'expected' => array('', 'users', 'index', array(1 => 'users', 2 => 'index'))
			)
		);

		$method = new ReflectionMethod('CI_Router', '_set_routing');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }

		foreach ($cases as $case)
		{
			$router = $this->_routing_router(array());
			$config = new CI_TestConfig();
			$config->config = $case['config'];
			$router->config = $config;
			$router->enable_query_strings = TRUE;
			$router->default_controller = 'home';
			$router->routes = array();
			$_GET = $case['get'];

			$this->ci_call_without_php_errors(function () use ($method, $router)
			{
				$method->invoke($router);
			});

			$this->assertSame($case['expected'][0], $router->directory);
			$this->assertSame($case['expected'][1], $router->class);
			$this->assertSame($case['expected'][2], $router->method);
			$this->assertSame($case['expected'][3], $router->uri->rsegments);
		}
	}

	// --------------------------------------------------------------------

	public function test_query_string_scalar_trigger_values_are_cast_to_strings()
	{
		$router = $this->_routing_router(array());
		$config = new CI_TestConfig();
		$config->config = array(
			'enable_query_strings' => TRUE,
			'directory_trigger' => 'd',
			'controller_trigger' => 'c',
			'function_trigger' => 'f',
			'subclass_prefix' => 'MY_'
		);
		$router->config = $config;
		$router->enable_query_strings = TRUE;
		$router->default_controller = 'home';
		$router->routes = array();
		$_GET = array('d' => 123, 'c' => 456, 'f' => 789);

		$method = new ReflectionMethod($router, '_set_routing');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }
		$this->ci_call_without_php_errors(function () use ($method, $router)
		{
			$method->invoke($router);
		});

		$this->assertSame('123/', $router->directory);
		$this->assertSame('456', $router->class);
		$this->assertSame('789', $router->method);
		$this->assertSame(array(1 => '456', 2 => '789'), $router->uri->rsegments);
	}

}
