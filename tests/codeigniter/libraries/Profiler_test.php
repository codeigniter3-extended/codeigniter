<?php

require_once dirname(__FILE__).'/../../mocks/database/db/driver.php';

class Profiler_test_DB extends CI_DB {

	public $database = 'profiler_db';
	public $queries = array();
	public $query_times = array();

	public function __construct()
	{
	}
}

class Profiler_test_Model extends CI_Model {

	public $db;
}

class Profiler_test_Loader {

	public $language_calls = array();
	public $helper_calls = array();

	public function language($file)
	{
		$this->language_calls[] = $file;
		return $this;
	}

	public function helper($name)
	{
		$this->helper_calls[] = $name;
		require_once SYSTEM_PATH.'helpers/'.$name.'_helper.php';
	}
}

class Profiler_test_Lang {

	public function line($line)
	{
		return $line;
	}
}

class Profiler_test_Benchmark {

	public $marker = array();
	public $elapsed_calls = array();

	public function elapsed_time($start, $end)
	{
		$this->elapsed_calls[] = array($start, $end);
		return 0.25;
	}
}

class Profiler_test_URI {

	public $uri_string = '';
}

class Profiler_test_Router {

	public $class = 'Welcome';
	public $method = 'index';
}

class Profiler_test_Session {

	public $data = array();

	public function userdata()
	{
		return $this->data;
	}
}

class Profiler_test_Profiler extends CI_Profiler {

	public function compile($section)
	{
		$method = '_compile_'.$section;
		return $this->$method();
	}
}

class Profiler_test extends CI_TestCase {

	protected $loader;
	protected $lang;
	protected $benchmark;
	protected $uri;
	protected $router;
	protected $session;
	protected $original_get;
	protected $original_post;
	protected $original_files;
	protected $original_server;

	public function set_up()
	{
		$this->original_get = $_GET;
		$this->original_post = $_POST;
		$this->original_files = $_FILES;
		$this->original_server = $_SERVER;

		$this->ci_set_config(array(
			'charset' => 'UTF-8',
			'base_url' => 'http://example.com/'
		));

		$ci = $this->ci_instance();
		$this->loader = new Profiler_test_Loader();
		$this->lang = new Profiler_test_Lang();
		$this->benchmark = new Profiler_test_Benchmark();
		$this->uri = new Profiler_test_URI();
		$this->router = new Profiler_test_Router();
		$this->session = new Profiler_test_Session();

		$ci->load = $this->loader;
		$ci->lang = $this->lang;
		$ci->benchmark = $this->benchmark;
		$ci->uri = $this->uri;
		$ci->router = $this->router;
		$ci->session = $this->session;

		$_GET = array();
		$_POST = array();
		$_FILES = array();
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		$_GET = $this->original_get;
		$_POST = $this->original_post;
		$_FILES = $this->original_files;
		$_SERVER = $this->original_server;
	}

	// --------------------------------------------------------------------

	public function test_constructor_sets_all_sections_by_default()
	{
		$profiler = new CI_Profiler();
		$sections = array(
			'benchmarks', 'get', 'memory_usage', 'post', 'uri_string',
			'controller_info', 'queries', 'http_headers', 'session_data', 'config'
		);

		$this->assertSame('profiler', $this->loader->language_calls[0]);

		foreach ($sections as $section)
		{
			$this->assertTrue($profiler->{'_compile_'.$section});
		}
	}

	// --------------------------------------------------------------------

	public function test_constructor_and_set_sections_apply_config()
	{
		$profiler = new Profiler_test_Profiler(array(
			'queries' => FALSE,
			'post' => FALSE,
			'query_toggle_count' => 5
		));

		$this->assertFalse($profiler->_compile_queries);
		$this->assertFalse($profiler->_compile_post);
		$this->assertTrue($profiler->_compile_benchmarks);

		$reflection = new ReflectionClass($profiler);
		$property = $reflection->getProperty('_query_toggle_count');
		if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
		$this->assertSame(5, $property->getValue($profiler));

		$profiler->set_sections(array(
			'benchmarks' => FALSE,
			'get' => TRUE,
			'queries' => 0,
			'not_a_section' => FALSE,
			'query_toggle_count' => '12'
		));

		$this->assertFalse($profiler->_compile_benchmarks);
		$this->assertTrue($profiler->_compile_get);
		$this->assertTrue($profiler->_compile_queries);
		$this->assertSame(12, $property->getValue($profiler));
	}

	// --------------------------------------------------------------------

	public function test_constructor_and_set_sections_ignore_non_array_config()
	{
		$sections = array(
			'benchmarks', 'get', 'memory_usage', 'post', 'uri_string',
			'controller_info', 'queries', 'http_headers', 'session_data', 'config'
		);

		$profiler = $this->ci_call_without_php_errors(function ()
		{
			return new Profiler_test_Profiler(NULL);
		});
		$invalid = $this->ci_call_without_php_errors(function ()
		{
			return new Profiler_test_Profiler('invalid');
		});

		$reflection = new ReflectionClass($profiler);
		$property = $reflection->getProperty('_query_toggle_count');
		if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }

		foreach (array($profiler, $invalid) as $instance)
		{
			foreach ($sections as $section)
			{
				$this->assertTrue($instance->{'_compile_'.$section});
			}
			$this->assertSame(25, $property->getValue($instance));
		}

		$this->ci_call_without_php_errors(function () use ($profiler)
		{
			$profiler->set_sections(NULL);
			$profiler->set_sections('invalid');
			$profiler->set_sections(array());
		});

		foreach ($sections as $section)
		{
			$this->assertTrue($profiler->{'_compile_'.$section});
		}
		$this->assertSame(25, $property->getValue($profiler));
	}

	// --------------------------------------------------------------------

	public function test_compile_benchmarks()
	{
		$this->benchmark->marker = array(
			'alpha_start' => 0,
			'alpha_end' => 1,
			'beta_start' => 2,
			'beta_end' => 3,
			'gamma_end' => 4
		);

		$profiler = new Profiler_test_Profiler();
		$output = $profiler->compile('benchmarks');

		$this->assertSame(array(
			array('alpha_start', 'alpha_end'),
			array('beta_start', 'beta_end')
		), $this->benchmark->elapsed_calls);
		$this->assertStringContains('id="ci_profiler_benchmarks"', $output);
		$this->assertStringContains('Alpha', $output);
		$this->assertStringContains('Beta', $output);
		$this->assertStringContains('0.25', $output);
		$this->assertTrue(strpos($output, 'Gamma') === FALSE);
	}

	// --------------------------------------------------------------------

	public function test_compile_get()
	{
		$profiler = new Profiler_test_Profiler();

		$_GET = array();
		$this->assertStringContains('profiler_no_get', $profiler->compile('get'));

		$_GET = array(
			'foo' => 'bar & baz',
			'list' => array('a' => 1),
			0 => 'zero'
		);
		$output = $profiler->compile('get');

		$this->assertStringContains('id="ci_profiler_get"', $output);
		$this->assertStringContains("&#36;_GET['foo']", $output);
		$this->assertStringContains('bar &amp; baz', $output);
		$this->assertStringContains('&#36;_GET[0]', $output);
		$this->assertStringContains('<pre>', $output);
	}

	// --------------------------------------------------------------------

	public function test_compile_post()
	{
		$profiler = new Profiler_test_Profiler();

		$_POST = array();
		$_FILES = array();
		$this->assertStringContains('profiler_no_post', $profiler->compile('post'));

		$_POST = array(
			'name' => 'Alice <admin>',
			'nested' => array('x' => 1)
		);
		$_FILES = array(
			'upload' => array('name' => 'a.txt', 'size' => 12)
		);
		$output = $profiler->compile('post');

		$this->assertStringContains('id="ci_profiler_post"', $output);
		$this->assertStringContains("&#36;_POST['name']", $output);
		$this->assertStringContains('Alice &lt;admin&gt;', $output);
		$this->assertStringContains("&#36;_FILES['upload']", $output);
		$this->assertStringContains('a.txt', $output);
		$this->assertStringContains('<pre>', $output);

		$_POST = array();
		$_FILES = array('only' => 'file');
		$output = $profiler->compile('post');
		$this->assertStringContains("&#36;_FILES['only']", $output);
		$this->assertTrue(strpos($output, 'profiler_no_post') === FALSE);
	}

	// --------------------------------------------------------------------

	public function test_compile_uri_and_controller_info()
	{
		$profiler = new Profiler_test_Profiler();

		$this->uri->uri_string = '';
		$this->assertStringContains('profiler_no_uri', $profiler->compile('uri_string'));

		$this->uri->uri_string = 'blog/view/1';
		$output = $profiler->compile('uri_string');
		$this->assertStringContains('id="ci_profiler_uri_string"', $output);
		$this->assertStringContains('blog/view/1', $output);

		$this->router->class = 'Blog';
		$this->router->method = 'view';
		$output = $profiler->compile('controller_info');
		$this->assertStringContains('id="ci_profiler_controller_info"', $output);
		$this->assertStringContains('Blog/view', $output);
	}

	// --------------------------------------------------------------------

	public function test_compile_memory_usage()
	{
		$profiler = new Profiler_test_Profiler();
		$output = $profiler->compile('memory_usage');

		$this->assertStringContains('id="ci_profiler_memory_usage"', $output);
		$this->assertStringContains('profiler_memory_usage', $output);
		$this->assertTrue((bool) preg_match('/[0-9,]+ bytes/', $output));
	}

	// --------------------------------------------------------------------

	public function test_compile_http_headers()
	{
		$_SERVER['HTTP_USER_AGENT'] = 'Agent <1>';
		$_SERVER['HTTP_ACCEPT'] = 'text/html';
		$_SERVER['HTTP_HOST'] = 'example.test';

		$profiler = new Profiler_test_Profiler();
		$output = $profiler->compile('http_headers');

		$this->assertStringContains('id="ci_profiler_http_headers"', $output);
		$this->assertStringContains('HTTP_USER_AGENT', $output);
		$this->assertStringContains('Agent &lt;1&gt;', $output);
		$this->assertStringContains('text/html', $output);
		$this->assertStringContains('>HTTP_HOST&nbsp;&nbsp;', $output);
		$this->assertStringContains('>example.test</td>', $output);
		$this->assertFalse(strpos($output, '> HTTP_HOST') !== FALSE);
	}

	// --------------------------------------------------------------------

	public function test_compile_config()
	{
		$this->ci_set_config('array_cfg', array('a' => 1));
		$this->ci_set_config('scalar_cfg', 'plain');

		$profiler = new Profiler_test_Profiler();
		$output = $profiler->compile('config');

		$this->assertStringContains('id="ci_profiler_config"', $output);
		$this->assertStringContains('charset', $output);
		$this->assertStringContains('UTF-8', $output);
		$this->assertStringContains('array_cfg', $output);
		$this->assertStringContains('<pre>', $output);
		$this->assertStringContains('scalar_cfg', $output);
		$this->assertStringContains('plain', $output);
	}

	// --------------------------------------------------------------------

	public function test_compile_session_data()
	{
		$ci = $this->ci_instance();
		$profiler = new Profiler_test_Profiler();

		unset($ci->session);
		$this->assertNull($profiler->compile('session_data'));

		$session = new Profiler_test_Session();
		$session->data = array(
			'user_id' => 42,
			'prefs' => array('dark' => TRUE)
		);
		$ci->session = $session;

		$output = $profiler->compile('session_data');
		$this->assertStringContains('id="ci_profiler_csession"', $output);
		$this->assertStringContains('user_id', $output);
		$this->assertStringContains('42', $output);
		$this->assertStringContains('prefs', $output);
		$this->assertStringContains('<pre>', $output);
	}

	// --------------------------------------------------------------------

	public function test_compile_queries_without_database()
	{
		$profiler = new Profiler_test_Profiler();
		$output = $profiler->compile('queries');

		$this->assertStringContains('id="ci_profiler_queries"', $output);
		$this->assertStringContains('profiler_no_db', $output);
	}

	// --------------------------------------------------------------------

	public function test_compile_queries_with_database_and_toggle_count()
	{
		$ci = $this->ci_instance();
		$db = new Profiler_test_DB();
		$db->database = 'app_db';
		$db->queries = array(
			'SELECT * FROM users',
			'UPDATE users SET active = 1'
		);
		$db->query_times = array(0.1234, 0.5);
		$ci->db = $db;

		$profiler = new Profiler_test_Profiler();
		$output = $profiler->compile('queries');

		$this->assertSame(array('text'), $this->loader->helper_calls);
		$this->assertStringContains('id="ci_profiler_queries_db_0"', $output);
		$this->assertStringContains('app_db', $output);
		$this->assertStringContains('profiler_queries', $output);
		$this->assertStringContains('<strong>SELECT</strong>', $output);
		$this->assertStringContains('<strong>FROM</strong>', $output);
		$this->assertStringContains('0.1234', $output);
		$this->assertStringContains('0.6234', $output);
		$this->assertStringContains('profiler_seconds', $output);
		$this->assertTrue(strpos($output, 'display:none') === FALSE);

		$profiler->set_sections(array('query_toggle_count' => 1));
		$output = $profiler->compile('queries');
		$this->assertStringContains('display:none', $output);

		$db->queries = array();
		$db->query_times = array();
		$output = $profiler->compile('queries');
		$this->assertStringContains('profiler_no_queries', $output);
	}

	// --------------------------------------------------------------------

	public function test_compile_queries_finds_database_on_model()
	{
		$ci = $this->ci_instance();
		$db = new Profiler_test_DB();
		$db->database = 'model_db';
		$db->queries = array('SELECT 1');
		$db->query_times = array(0.01);

		$model = new Profiler_test_Model();
		$model->db = $db;
		$ci->model = $model;

		$profiler = new Profiler_test_Profiler();
		$output = $profiler->compile('queries');

		$this->assertStringContains('model_db', $output);
		$this->assertStringContains('Profiler_test_Model', $output);
	}

	// --------------------------------------------------------------------

	public function test_run_with_no_sections()
	{
		$profiler = new Profiler_test_Profiler(array(
			'benchmarks' => FALSE,
			'get' => FALSE,
			'memory_usage' => FALSE,
			'post' => FALSE,
			'uri_string' => FALSE,
			'controller_info' => FALSE,
			'queries' => FALSE,
			'http_headers' => FALSE,
			'session_data' => FALSE,
			'config' => FALSE
		));

		$output = $profiler->run();
		$this->assertStringContains('<div id="codeigniter_profiler"', $output);
		$this->assertStringContains('profiler_no_profiles', $output);
		$this->assertTrue(strpos($output, 'ci_profiler_') === FALSE);
	}

	// --------------------------------------------------------------------

	public function test_run_with_only_uri_string()
	{
		$this->uri->uri_string = 'only/this';
		$profiler = new Profiler_test_Profiler();
		$profiler->set_sections(array(
			'benchmarks' => FALSE,
			'get' => FALSE,
			'memory_usage' => FALSE,
			'post' => FALSE,
			'controller_info' => FALSE,
			'queries' => FALSE,
			'http_headers' => FALSE,
			'session_data' => FALSE,
			'config' => FALSE
		));

		$output = $profiler->run();
		$this->assertStringContains('id="ci_profiler_uri_string"', $output);
		$this->assertStringContains('only/this', $output);
		$this->assertTrue(strpos($output, 'ci_profiler_benchmarks') === FALSE);
		$this->assertTrue(strpos($output, 'ci_profiler_config') === FALSE);
	}

	// --------------------------------------------------------------------

	public function test_run_with_all_sections()
	{
		$this->benchmark->marker = array(
			'run_start' => 0,
			'run_end' => 1
		);
		$this->uri->uri_string = 'welcome/index';
		$this->session->data = array('logged_in' => TRUE);
		$_GET = array('q' => 'test');
		$_POST = array('p' => 'posted');
		$_FILES = array('f' => 'file');
		$_SERVER['HTTP_USER_AGENT'] = 'AllSectionsAgent';

		$profiler = new Profiler_test_Profiler();
		$output = $profiler->run();

		$fieldsets = array(
			'ci_profiler_benchmarks',
			'ci_profiler_get',
			'ci_profiler_memory_usage',
			'ci_profiler_post',
			'ci_profiler_uri_string',
			'ci_profiler_controller_info',
			'ci_profiler_queries',
			'ci_profiler_http_headers',
			'ci_profiler_csession',
			'ci_profiler_config'
		);

		foreach ($fieldsets as $fieldset)
		{
			$this->assertStringContains('id="'.$fieldset.'"', $output);
		}

		$this->assertStringContains('logged_in', $output);
		$this->assertTrue(strpos($output, 'profiler_no_profiles') === FALSE);
	}

	// --------------------------------------------------------------------

	public function test_compile_flags_are_declared_public_properties()
	{
		$sections = array(
			'benchmarks', 'get', 'memory_usage', 'post', 'uri_string',
			'controller_info', 'queries', 'http_headers', 'session_data', 'config'
		);
		$reflection = new ReflectionClass('CI_Profiler');

		foreach ($sections as $section)
		{
			$name = '_compile_'.$section;
			$this->assertTrue($reflection->hasProperty($name));
			$property = $reflection->getProperty($name);
			$this->assertTrue($property->isPublic());
		}

		$profiler = $this->ci_call_without_php_errors(function ()
		{
			return new Profiler_test_Profiler();
		});

		foreach ($sections as $section)
		{
			$this->assertTrue($profiler->{'_compile_'.$section});
		}

		$this->ci_call_without_php_errors(function () use ($profiler)
		{
			$profiler->set_sections(array(
				'benchmarks' => FALSE,
				'get' => FALSE,
				'memory_usage' => FALSE,
				'post' => FALSE,
				'uri_string' => FALSE,
				'controller_info' => FALSE,
				'queries' => FALSE,
				'http_headers' => FALSE,
				'session_data' => FALSE,
				'config' => FALSE
			));
		});

		foreach ($sections as $section)
		{
			$this->assertFalse($profiler->{'_compile_'.$section});
		}
	}
}
