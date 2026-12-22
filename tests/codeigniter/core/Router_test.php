<?php

class Router_Test_Router extends CI_Router {
	public function __construct() {}
}

class Router_test extends CI_TestCase {

	public function tear_down()
	{
		$_GET = array();
	}

	// --------------------------------------------------------------------

	protected function _router_without_constructor()
	{
		return new Router_Test_Router();
	}

	// --------------------------------------------------------------------

	protected function _invoke_validate_request($router, $segments)
	{
		$method = new ReflectionMethod($router, '_validate_request');
		$method->setAccessible(TRUE);
		$args = array($segments);
		return $method->invokeArgs($router, $args);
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
		$method->setAccessible(TRUE);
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
		$method->setAccessible(TRUE);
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

}
