<?php

class Controller_test extends CI_TestCase {

	public function set_up()
	{
		$this->ci_vfs_clone('system/core/Loader.php');
		$this->ci_set_config(array(
			'subclass_prefix' => 'MY_',
			'base_url' => 'http://example.com/'
		));
	}

	// --------------------------------------------------------------------

	public function test_constructor_sets_instance_and_initializes_loader()
	{
		$package_path = 'vfs://root/controller_test_package';
		$autoload = array(
			'packages' => array($package_path),
			'config' => array(),
			'helper' => array(),
			'language' => array(),
			'libraries' => array(),
			'drivers' => array(),
			'model' => array()
		);
		$this->ci_vfs_create(
			'autoload',
			'<?php $autoload = '.var_export($autoload, TRUE).';',
			$this->ci_app_root,
			'config'
		);

		$controller = new CI_Controller();

		$this->assertSame($controller, CI_Controller::get_instance());
		$this->assertInstanceOf('CI_Loader', $controller->load);

		$paths = $controller->load->get_package_paths(TRUE);
		$this->assertTrue(in_array(rtrim($package_path, '/').'/', $paths, TRUE), print_r($paths, TRUE));
	}

	// --------------------------------------------------------------------

	public function test_constructor_assigns_loaded_core_classes()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function &is_loaded()
{
    static \$loaded = array('cfg' => 'Config', 'bm' => 'Benchmark');
    return \$loaded;
}
function &load_class(\$class, \$directory = 'libraries', \$param = NULL)
{
    if ( ! isset(\$GLOBALS['controller_test_classes'][\$class]))
    {
        if (\$class === 'Loader')
        {
            \$GLOBALS['controller_test_classes'][\$class] = new Controller_test_stub_loader();
        }
        else
        {
            \$obj = new stdClass();
            \$obj->class_name = \$class;
            \$GLOBALS['controller_test_classes'][\$class] = \$obj;
        }
    }

    return \$GLOBALS['controller_test_classes'][\$class];
}
function log_message(\$level, \$message)
{
    \$GLOBALS['controller_test_logs'][] = \$level.': '.\$message;
    return TRUE;
}
class Controller_test_stub_loader
{
    public \$initialized = 0;

    public function initialize()
    {
        \$this->initialized++;
    }
}
require BASEPATH.'core/Controller.php';
\$controller = new CI_Controller();
\$instance = CI_Controller::get_instance();
echo json_encode(array(
    'same_instance' => (\$instance === \$controller),
    'cfg' => \$controller->cfg->class_name,
    'bm' => \$controller->bm->class_name,
    'loader_initialized' => \$controller->load->initialized,
    'log' => \$GLOBALS['controller_test_logs']
));
PHP;

		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertTrue($data['same_instance']);
		$this->assertSame('Config', $data['cfg']);
		$this->assertSame('Benchmark', $data['bm']);
		$this->assertSame(1, $data['loader_initialized']);
		$this->assertSame(array('info: Controller Class Initialized'), $data['log']);
	}

}
