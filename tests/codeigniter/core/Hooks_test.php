<?php

class Hooks_test extends CI_TestCase {

	protected $config;

	public function set_up()
	{
		$this->ci_vfs_clone('system/core/Config.php');
		$this->ci_set_config(array(
			'enable_hooks' => FALSE,
			'subclass_prefix' => 'MY_',
			'base_url' => 'http://example.com/'
		));

		$config =& load_class('Config', 'core');
		$this->config = $config;
		$this->config->config['enable_hooks'] = FALSE;
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		unset(
			$GLOBALS['ci_hooks_test_function_calls'],
			$GLOBALS['ci_hooks_test_class_calls'],
			$GLOBALS['ci_hooks_test_class_instances'],
			$GLOBALS['ci_hooks_test_loop_count'],
			$GLOBALS['ci_hooks_test_callable_calls']
		);
	}

	// --------------------------------------------------------------------

	public function test_constructor_disabled()
	{
		$this->config->config['enable_hooks'] = FALSE;

		$hooks = new CI_Hooks();

		$this->assertFalse($hooks->enabled);
		$this->assertSame(array(), $hooks->hooks);
	}

	// --------------------------------------------------------------------

	public function test_constructor_loads_hooks_and_environment_override()
	{
		$this->config->config['enable_hooks'] = TRUE;

		$this->ci_vfs_create(
			'hooks',
			'<?php $hook = array('
			.'"pre_system" => array("function" => "base_fn", "filepath" => "hooks", "filename" => "Base.php"),'
			.'"post_system" => array("function" => "base_post", "filepath" => "hooks", "filename" => "Base.php")'
			.');',
			$this->ci_app_root,
			'config'
		);

		$this->ci_vfs_create(
			'hooks',
			'<?php '
			.'$hook["pre_system"] = array("function" => "env_fn", "filepath" => "hooks", "filename" => "Env.php"); '
			.'$hook["env_only"] = array("function" => "env_only_fn", "filepath" => "hooks", "filename" => "Env.php");',
			$this->ci_app_root,
			array('config', ENVIRONMENT)
		);

		$hooks = new CI_Hooks();

		$this->assertTrue($hooks->enabled);
		$this->assertSame('env_fn', $hooks->hooks['pre_system']['function']);
		$this->assertSame('base_post', $hooks->hooks['post_system']['function']);
		$this->assertSame('env_only_fn', $hooks->hooks['env_only']['function']);
	}

	// --------------------------------------------------------------------

	public function test_constructor_ignores_missing_or_invalid_hooks_file()
	{
		$this->config->config['enable_hooks'] = TRUE;

		$hooks = new CI_Hooks();
		$this->assertFalse($hooks->enabled);
		$this->assertSame(array(), $hooks->hooks);

		$this->ci_vfs_create(
			'hooks',
			'<?php $hook = "not-an-array";',
			$this->ci_app_root,
			'config'
		);

		$hooks = new CI_Hooks();
		$this->assertFalse($hooks->enabled);
		$this->assertSame(array(), $hooks->hooks);
	}

	// --------------------------------------------------------------------

	public function test_call_hook_disabled_or_missing_returns_false()
	{
		$hooks = new CI_Hooks();

		$this->assertFalse($hooks->call_hook('pre_system'));

		$hooks->enabled = TRUE;
		$this->assertFalse($hooks->call_hook('pre_system'));
	}

	// --------------------------------------------------------------------

	public function test_call_hook_rejects_non_scalar_names()
	{
		$hooks = new CI_Hooks();
		$hooks->enabled = TRUE;
		$hooks->hooks = array('pre_system' => array());

		$this->assertFalse($hooks->call_hook(array('pre_system')));
		$this->assertFalse($hooks->call_hook(new stdClass()));
		$this->assertFalse($hooks->call_hook(NULL));
		$this->assertFalse($hooks->call_hook(123));
	}

	// --------------------------------------------------------------------

	public function test_call_hook_closures_and_multiple_hooks()
	{
		$hooks = new CI_Hooks();
		$hooks->enabled = TRUE;

		$count = 0;
		$first = function () use (&$count)
		{
			$count++;
		};
		$second = function () use (&$count)
		{
			$count += 10;
		};

		$hooks->hooks = array(
			'multi' => array($first, $second),
			'single' => $first,
			'not_callable' => 'no_such_function_for_hooks_test'
		);

		$this->assertTrue($hooks->call_hook('multi'));
		$this->assertSame(11, $count);

		$this->assertTrue($hooks->call_hook('single'));
		$this->assertSame(12, $count);

		$this->assertTrue($hooks->call_hook('not_callable'));
		$this->assertSame(12, $count);
	}

	// --------------------------------------------------------------------

	public function test_file_based_function_and_class_hooks()
	{
		$func = $this->_unique_name('ci_hooks_test_function');
		$class = $this->_unique_name('Hooks_test_handler');
		$GLOBALS['ci_hooks_test_function_calls'] = array();
		$GLOBALS['ci_hooks_test_class_calls'] = array();
		$GLOBALS['ci_hooks_test_class_instances'] = 0;

		$content = '<?php'."\n"
			.'function '.$func.'($params) { $GLOBALS[\'ci_hooks_test_function_calls\'][] = $params; }'."\n"
			.'class '.$class.' {'."\n"
			.'    public function __construct() { $GLOBALS[\'ci_hooks_test_class_instances\']++; }'."\n"
			.'    public function run($params) { $GLOBALS[\'ci_hooks_test_class_calls\'][] = $params; }'."\n"
			.'}';

		$this->ci_vfs_create('Handler', $content, $this->ci_app_root, 'hooks');

		$hooks = new CI_Hooks();
		$hooks->enabled = TRUE;
		$hooks->hooks = array(
			'function_hook' => array(
				'filepath' => 'hooks',
				'filename' => 'Handler.php',
				'function' => $func,
				'params' => 'function-param'
			),
			'class_hook' => array(
				'filepath' => 'hooks',
				'filename' => 'Handler.php',
				'class' => $class,
				'function' => 'run',
				'params' => 'first'
			)
		);

		$this->assertTrue($hooks->call_hook('function_hook'));
		$this->assertSame(array('function-param'), $GLOBALS['ci_hooks_test_function_calls']);

		$this->assertTrue($hooks->call_hook('class_hook'));
		$hooks->hooks['class_hook']['params'] = 'second';
		$this->assertTrue($hooks->call_hook('class_hook'));

		$this->assertSame(array('first', 'second'), $GLOBALS['ci_hooks_test_class_calls']);
		$this->assertSame(1, $GLOBALS['ci_hooks_test_class_instances']);

		$hooks->hooks['class_missing_method'] = array(
			'filepath' => 'hooks',
			'filename' => 'Handler.php',
			'class' => $class,
			'function' => 'missingMethod',
			'params' => 'ignored'
		);
		$this->assertTrue($hooks->call_hook('class_missing_method'));
		$this->assertSame(array('first', 'second'), $GLOBALS['ci_hooks_test_class_calls']);

		$in_progress = new ReflectionProperty('CI_Hooks', '_in_progress');
		if (PHP_VERSION_ID < 80100) { $in_progress->setAccessible(TRUE); }
		$this->assertFalse($in_progress->getValue($hooks));
	}

	// --------------------------------------------------------------------

	public function test_callable_array_hook()
	{
		$class = $this->_unique_name('Hooks_test_callable');
		$GLOBALS['ci_hooks_test_callable_calls'] = array();

		$content = '<?php'."\n"
			.'class '.$class.' {'."\n"
			.'    public function run($params = "default") { $GLOBALS[\'ci_hooks_test_callable_calls\'][] = $params; }'."\n"
			.'}';

		$this->ci_vfs_create('Callable', $content, $this->ci_app_root, 'hooks');
		require_once $this->ci_vfs_path('application/hooks/Callable.php');

		$object = new $class();
		$hooks = new CI_Hooks();
		$hooks->enabled = TRUE;
		$hooks->hooks = array('callable' => array(array($object, 'run')));

		$this->assertTrue($hooks->call_hook('callable'));
		$this->assertSame(array('default'), $GLOBALS['ci_hooks_test_callable_calls']);
	}

	// --------------------------------------------------------------------

	public function test_run_hook_error_paths()
	{
		$this->ci_vfs_create('Empty', '<?php // intentionally empty', $this->ci_app_root, 'hooks');

		$hooks = new CI_Hooks();
		$hooks->enabled = TRUE;

		$run_hook = new ReflectionMethod('CI_Hooks', '_run_hook');
		if (PHP_VERSION_ID < 80100) { $run_hook->setAccessible(TRUE); }

		$this->assertFalse($run_hook->invoke($hooks, 'not-an-array-or-callable'));
		$this->assertFalse($run_hook->invoke($hooks, array('filepath' => 'hooks')));
		$this->assertFalse($run_hook->invoke($hooks, array(
			'filepath' => 'hooks',
			'filename' => 'Missing.php',
			'function' => 'missing'
		)));
		$this->assertFalse($run_hook->invoke($hooks, array(
			'filepath' => 'hooks',
			'filename' => 'Empty.php',
			'function' => ''
		)));
		$this->assertFalse($run_hook->invoke($hooks, array(
			'filepath' => 'hooks',
			'filename' => 'Empty.php',
			'function' => $this->_unique_name('ci_hooks_missing_function')
		)));
		$this->assertFalse($run_hook->invoke($hooks, array(
			'filepath' => 'hooks',
			'filename' => 'Empty.php',
			'class' => $this->_unique_name('Hooks_test_missing_class'),
			'function' => 'run'
		)));

		$in_progress = new ReflectionProperty('CI_Hooks', '_in_progress');
		if (PHP_VERSION_ID < 80100) { $in_progress->setAccessible(TRUE); }
		$this->assertFalse($in_progress->getValue($hooks));
	}

	// --------------------------------------------------------------------

	public function test_run_hook_prevents_recursion()
	{
		$func = $this->_unique_name('ci_hooks_test_loop');
		$GLOBALS['ci_hooks_test_loop_count'] = 0;

		$content = '<?php'."\n"
			.'function '.$func.'($hooks) {'."\n"
			.'    $GLOBALS[\'ci_hooks_test_loop_count\']++;'."\n"
			.'    $hooks->call_hook(\'loop\');'."\n"
			.'}';

		$this->ci_vfs_create('Loop', $content, $this->ci_app_root, 'hooks');

		$hooks = new CI_Hooks();
		$hooks->enabled = TRUE;
		$hooks->hooks = array(
			'loop' => array(
				'filepath' => 'hooks',
				'filename' => 'Loop.php',
				'function' => $func,
				'params' => $hooks
			)
		);

		$this->assertTrue($hooks->call_hook('loop'));
		$this->assertSame(1, $GLOBALS['ci_hooks_test_loop_count']);

		$in_progress = new ReflectionProperty('CI_Hooks', '_in_progress');
		if (PHP_VERSION_ID < 80100) { $in_progress->setAccessible(TRUE); }
		$this->assertFalse($in_progress->getValue($hooks));
	}

	// --------------------------------------------------------------------

	protected function _unique_name($prefix)
	{
		return $prefix.'_'.substr(md5(uniqid('', TRUE)), 0, 12);
	}

}
