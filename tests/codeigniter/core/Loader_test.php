<?php

class Loader_test extends CI_TestCase {

	private $ci_obj;
	private $load;
	private $prefix;

	public function set_up()
	{
		// Make the driver base class available to isolated test runs
		$this->ci_vfs_clone('system/libraries/Driver.php');

		// Instantiate a new loader
		$loader = $this->ci_core_class('loader');
		$this->load = new $loader();

		// Get CI instance
		$this->ci_obj = $this->ci_instance();

		// Set subclass prefix
		$this->prefix = 'MY_';
		$this->ci_set_config('subclass_prefix', $this->prefix);
	}

	// --------------------------------------------------------------------

	public function test_library()
	{
		// Test getting CI_Loader object
		$this->assertInstanceOf('CI_Loader', $this->load->library(NULL));

		// Create library in VFS
		$lib = 'unit_test_lib';
		$class = 'CI_'.ucfirst($lib);
		$this->ci_vfs_create(ucfirst($lib), '<?php class '.$class.' { }', $this->ci_base_root, 'libraries');

		// Test is_loaded fail
		$this->assertFalse($this->load->is_loaded(ucfirst($lib)));

		// Test loading as an array.
		$this->assertInstanceOf('CI_Loader', $this->load->library(array($lib)));
		$this->assertTrue(class_exists($class), $class.' does not exist');
		$this->ci_assert_object_has_attribute($lib, $this->ci_obj);
		$this->assertInstanceOf($class, $this->ci_obj->$lib);

		// Create library in VFS
		$lib = array('unit_test_lib' => 'unit_test_lib');

		// Test loading as an array (int).
		$this->assertInstanceOf('CI_Loader', $this->load->library($lib));
		$this->assertTrue(class_exists($class), $class.' does not exist');

		// Test a string given to params
		$this->assertInstanceOf('CI_Loader', $this->load->library($lib, ' '));

		// test non existent lib
		$lib = 'non_existent_test_lib';

		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Unable to load the requested class: '.ucfirst($lib)
		);
		$this->assertInstanceOf('CI_Loader', $this->load->library($lib));
	}

	// --------------------------------------------------------------------

	public function test_bad_library()
	{
		$lib = 'bad_test_lib';
		$this->ci_vfs_create(ucfirst($lib), '', $this->ci_app_root, 'libraries');
		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Non-existent class: '.ucfirst($lib)
		);
		$this->assertInstanceOf('CI_Loader', $this->load->library($lib));
	}

	// --------------------------------------------------------------------

	public function test_library_extension()
	{
		// Create library and extension in VFS
		$name = 'ext_test_lib';
		$lib = ucfirst($name);
		$class = 'CI_'.$lib;
		$ext = $this->prefix.$lib;
		$this->ci_vfs_create($lib, '<?php class '.$class.' { }', $this->ci_base_root, 'libraries');
		$this->ci_vfs_create($ext, '<?php class '.$ext.' extends '.$class.' { }', $this->ci_app_root, 'libraries');

		// Test loading with extension
		$this->assertInstanceOf('CI_Loader', $this->load->library($lib));
		$this->assertTrue(class_exists($class), $class.' does not exist');
		$this->assertTrue(class_exists($ext), $ext.' does not exist');
		$this->ci_assert_object_has_attribute($name, $this->ci_obj);
		$this->assertInstanceOf($class, $this->ci_obj->$name);
		$this->assertInstanceOf($ext, $this->ci_obj->$name);

		// Test reloading with object name
		$obj = 'exttest';
		$this->assertInstanceOf('CI_Loader', $this->load->library($lib, NULL, $obj));
		$this->ci_assert_object_has_attribute($obj, $this->ci_obj);
		$this->assertInstanceOf($class, $this->ci_obj->$obj);
		$this->assertInstanceOf($ext, $this->ci_obj->$obj);

		// Test reloading
		unset($this->ci_obj->$name);
		$this->assertInstanceOf('CI_Loader', $this->load->library($lib));
		$this->ci_assert_object_has_attribute($name, $this->ci_obj);

		// Create baseless library
		$name = 'ext_baseless_lib';
		$lib = ucfirst($name);
		$class = $this->prefix.$lib;
		$this->ci_vfs_create($class, '<?php class '.$class.' { }', $this->ci_app_root, 'libraries');

		// Test missing base class
		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Unable to load the requested class: '.$lib
		);
		$this->assertInstanceOf('CI_Loader', $this->load->library($lib));
	}

	// --------------------------------------------------------------------

	public function test_library_config()
	{
		// Create library in VFS
		$lib = 'unit_test_config_lib';
		$class = 'CI_'.ucfirst($lib);
		$content = '<?php class '.$class.' { public $config; public function __construct($params) { $this->config = $params; } }';
		$this->ci_vfs_create(ucfirst($lib), $content, $this->ci_base_root, 'libraries');

		// Create config file
		$cfg = array(
			'foo' => 'bar',
			'bar' => 'baz',
			'baz' => false
		);
		$this->ci_vfs_create($lib, '<?php $config = '.var_export($cfg, TRUE).';', $this->ci_app_root, 'config');

		// Test object name and config
		$obj = 'testy';
		$this->assertInstanceOf('CI_Loader', $this->load->library($lib, NULL, $obj));
		$this->assertTrue(class_exists($class), $class.' does not exist');
		$this->ci_assert_object_has_attribute($obj, $this->ci_obj);
		$this->assertInstanceOf($class, $this->ci_obj->$obj);
		$this->assertEquals($cfg, $this->ci_obj->$obj->config);

		// Test is_loaded
		$this->assertEquals($obj, $this->load->is_loaded(ucfirst($lib)));

		// Test to load another class with the same object name
		$lib = 'another_test_lib';
		$class = ucfirst($lib);
		$this->ci_vfs_create(ucfirst($lib), '<?php class '.$class.' { }', $this->ci_app_root, 'libraries');
		$this->setExpectedException(
			'RuntimeException',
			"CI Error: Resource '".$obj."' already exists and is not a ".$class." instance."
		);
		$this->load->library($lib, NULL, $obj);
	}

	// --------------------------------------------------------------------

	public function test_load_library_in_application_dir()
	{
		// Create library in VFS
		$lib = 'super_test_library';
		$class = ucfirst($lib);
		$this->ci_vfs_create(ucfirst($lib), '<?php class '.$class.' { }', $this->ci_app_root, 'libraries');

		// Load library
		$this->assertInstanceOf('CI_Loader', $this->load->library($lib));

		// Was the model class instantiated.
		$this->assertTrue(class_exists($class), $class.' does not exist');
		$this->ci_assert_object_has_attribute($lib, $this->ci_obj);
		$this->assertInstanceOf($class, $this->ci_obj->$lib);
	}

	// --------------------------------------------------------------------

	public function test_driver()
	{
		// Create driver in VFS
		$driver = 'unit_test_driver';
		$dir = ucfirst($driver);
		$class = 'CI_'.$dir;
		$content = '<?php class '.$class.' { } ';
		$this->ci_vfs_create(ucfirst($driver), $content, $this->ci_base_root, 'libraries/'.$dir);

		// Test loading as an array.
		$this->assertInstanceOf('CI_Loader', $this->load->driver(array($driver)));
		$this->assertTrue(class_exists($class), $class.' does not exist');
		$this->ci_assert_object_has_attribute($driver, $this->ci_obj);
		$this->assertInstanceOf($class, $this->ci_obj->$driver);

		// Test loading as a library with a name
		$obj = 'testdrive';
		$this->assertInstanceOf('CI_Loader', $this->load->library($driver, NULL, $obj));
		$this->ci_assert_object_has_attribute($obj, $this->ci_obj);
		$this->assertInstanceOf($class, $this->ci_obj->$obj);

		// Test a string given to params
		$this->assertInstanceOf('CI_Loader', $this->load->driver($driver, ' '));
	}

	// --------------------------------------------------------------------

	public function test_models()
	{
		$this->ci_set_core_class('model', 'CI_Model');

		// Create model in VFS
		$model = 'Unit_test_model';
		$content = '<?php class '.$model.' extends CI_Model {} ';
		$this->ci_vfs_create($model, $content, $this->ci_app_root, 'models');

		// Load model
		$this->assertInstanceOf('CI_Loader', $this->load->model($model));

		// Was the model class instantiated.
		$this->assertTrue(class_exists($model));
		$this->ci_assert_object_has_attribute($model, $this->ci_obj);

		// Test no model given
		$this->assertInstanceOf('CI_Loader', $this->load->model(''));
	}

	// --------------------------------------------------------------------

	public function test_model_subdir()
	{
		// Make sure base class is loaded - we'll test _ci_include later
		$this->ci_core_class('model');

		// Create modelin VFS
		$model = 'Test_sub_model';
		$base = 'CI_Model';
		$subdir = 'cars';
		$this->ci_vfs_create($model, '<?php class '.$model.' extends '.$base.' { }', $this->ci_app_root,
			array('models', $subdir));

		// Load model
		$name = 'testors';
		$this->assertInstanceOf('CI_Loader', $this->load->model($subdir.'/'.$model, $name));

		// Was the model class instantiated?
		$this->assertTrue(class_exists($model));
		$this->ci_assert_object_has_attribute($name, $this->ci_obj);
		$this->ci_assert_object_has_attribute($name, $this->ci_obj);
		$this->assertInstanceOf($base, $this->ci_obj->$name);
		$this->assertInstanceOf($model, $this->ci_obj->$name);

		// Test name conflict
		$obj = 'conflict';
		$this->ci_obj->$obj = new stdClass();
		$this->setExpectedException(
			'RuntimeException',
			'The model name you are loading is the name of a resource that is already being used: '.$obj
		);
		$this->load->model('not_real', $obj);
	}

	// --------------------------------------------------------------------

	public function test_non_existent_model()
	{
		$this->setExpectedException(
			'RuntimeException',
			'Unable to locate the model you have specified: Ci_test_nonexistent_model.php'
		);

		$this->load->model('ci_test_nonexistent_model.php');
	}

	// --------------------------------------------------------------------

	public function test_model_not_extending_ci_model()
	{
		// Make sure the CI_Model base class is already loaded.
		$this->ci_core_class('model');

		$model = 'Model_without_base';
		$this->ci_vfs_create($model, '<?php class '.$model.' { }', $this->ci_app_root, 'models');

		$this->setExpectedException(
			'RuntimeException',
			"Class Model_without_base doesn't extend CI_Model"
		);

		$this->load->model($model);
	}

	// --------------------------------------------------------------------

	public function test_existing_class_not_extending_ci_model()
	{
		$this->ci_core_class('model');

		$this->setExpectedException(
			'RuntimeException',
			"Class Loader_existing_plain_class doesn't extend CI_Model"
		);

		$this->load->model('Loader_existing_plain_class');
	}

	// --------------------------------------------------------------------

	public function test_model_array_and_duplicate_load()
	{
		$this->ci_core_class('model');

		$model = 'Loader_array_model';
		$content = '<?php class '.$model.' extends CI_Model {}';
		$this->ci_vfs_create($model, $content, $this->ci_app_root, 'models');

		$result = $this->load->model(array($model, $model => 'loader_model_alias'));
		$this->assertSame($this->load, $result);
		$this->assertTrue(class_exists($model));
		$this->ci_assert_object_has_attribute($model, $this->ci_obj);
		$this->ci_assert_object_has_attribute('loader_model_alias', $this->ci_obj);
		$this->assertInstanceOf($model, $this->ci_obj->$model);
		$this->assertInstanceOf($model, $this->ci_obj->loader_model_alias);

		$first = $this->ci_obj->$model;
		$this->assertSame($this->load, $this->load->model($model));
		$this->assertSame($first, $this->ci_obj->$model);
	}

	// --------------------------------------------------------------------

	public function test_preloaded_library_class()
	{
		$this->assertInstanceOf('CI_Loader', $this->load->library('loader_preloaded_lib'));
		$this->ci_assert_object_has_attribute('loader_preloaded_lib', $this->ci_obj);
		$this->assertInstanceOf('Loader_preloaded_lib', $this->ci_obj->loader_preloaded_lib);

		$instance = $this->ci_obj->loader_preloaded_lib;
		$this->assertInstanceOf('CI_Loader', $this->load->library('loader_preloaded_lib'));
		$this->assertSame($instance, $this->ci_obj->loader_preloaded_lib);
	}

	// --------------------------------------------------------------------

	public function test_driver_array_and_empty_driver()
	{
		$driver = 'loader_array_driver';
		$dir = ucfirst($driver);
		$class = 'CI_'.$dir;
		$this->ci_vfs_create($dir, '<?php class '.$class.' { }', $this->ci_base_root, 'libraries/'.$dir);

		$this->assertFalse($this->load->driver(''));
		$this->assertInstanceOf('CI_Loader', $this->load->driver(array($driver => 'loader_driver_alias')));
		$this->assertTrue(class_exists($class));
		$this->ci_assert_object_has_attribute('loader_driver_alias', $this->ci_obj);
		$this->assertInstanceOf($class, $this->ci_obj->loader_driver_alias);
	}

	// --------------------------------------------------------------------

	public function test_view_vars_filter_internal_names_and_non_array_input()
	{
		$view = 'loader_vars_view';
		$content = '<?php echo (isset($visible) ? $visible : "missing")."|".(isset($_ci_hidden) ? $_ci_hidden : "filtered");';
		$this->ci_vfs_create($view, $content, $this->ci_app_root, 'views');

		$from_array = $this->load->view($view, array('visible' => 'ok', '_ci_hidden' => 'secret'), TRUE);
		$this->assertSame('ok|filtered', $from_array);

		$vars = new stdClass();
		$vars->visible = 'object-ok';
		$vars->_ci_hidden = 'secret';
		$from_object = $this->load->view($view, $vars, TRUE);
		$this->assertSame('object-ok|filtered', $from_object);

		$this->load->clear_vars();
		$from_scalar = $this->load->view($view, 'ignored', TRUE);
		$this->assertSame('missing|filtered', $from_scalar);
	}

	// --------------------------------------------------------------------

	// public function testDatabase()
	// {
	// 	$this->assertInstanceOf('CI_Loader', $this->load->database());
	// 	$this->assertInstanceOf('CI_Loader', $this->load->dbutil());
	// }

	// --------------------------------------------------------------------

	public function test_load_view()
	{
		// Create view in VFS
		$view = 'unit_test_view';
		$var = 'hello';
		$value = 'World!';
		$content = 'This is my test page.  ';
		$this->ci_vfs_create($view, $content.'<?php echo $'.$var.';', $this->ci_app_root, 'views');

		// Test returning view
		$out = $this->load->view($view, array($var => $value), TRUE);
		$this->assertEquals($content.$value, $out);

		// Mock output class
		$output = $this->getMockBuilder('CI_Output')->setMethods(array('append_output'))->getMock();
		$output->expects($this->once())->method('append_output')->with($content.$value);
		$this->ci_instance_var('output', $output);

		// Test view output and $vars as an object
		$vars = new stdClass();
		$vars->$var = $value;
		$this->assertInstanceOf('CI_Loader', $this->load->view($view, $vars));
	}

	// --------------------------------------------------------------------

	public function test_non_existent_view()
	{
		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Unable to load the requested file: ci_test_nonexistent_view.php'
		);

		$this->load->view('ci_test_nonexistent_view', array('foo' => 'bar'));
	}

	// --------------------------------------------------------------------

	public function test_file()
	{
		// Create view in VFS
		$dir = 'views';
		$file = 'ci_test_mock_file';
		$content = 'Here is a test file, which we will load now.';
		$this->ci_vfs_create($file, $content, $this->ci_app_root, $dir);

		// Just like load->view(), take the output class out of the mix here.
		$out = $this->load->file(APPPATH.$dir.'/'.$file.'.php', TRUE);
		$this->assertEquals($content, $out);

		// Test non-existent file
		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Unable to load the requested file: ci_test_file_not_exists'
		);

		$this->load->file('ci_test_file_not_exists', TRUE);
	}

	// --------------------------------------------------------------------

	public function test_vars()
	{
		$key1 = 'foo';
		$val1 = 'bar';
		$key2 = 'boo';
		$val2 = 'hoo';
		$this->assertInstanceOf('CI_Loader', $this->load->vars(array($key1 => $val1)));
		$this->assertInstanceOf('CI_Loader', $this->load->vars($key2, $val2));
		$this->assertEquals($val1, $this->load->get_var($key1));
		$this->assertEquals(array($key1 => $val1, $key2 => $val2), $this->load->get_vars());
	}

	// --------------------------------------------------------------------

	public function test_clear_vars()
	{
		$key1 = 'foo';
		$val1 = 'bar';
		$key2 = 'boo';
		$val2 = 'hoo';
		$this->assertInstanceOf('CI_Loader', $this->load->vars(array($key1 => $val1)));
		$this->assertInstanceOf('CI_Loader', $this->load->vars($key2, $val2));
		$this->assertEquals($val1, $this->load->get_var($key1));
		$this->assertEquals(array($key1 => $val1, $key2 => $val2), $this->load->get_vars());

		$this->assertInstanceOf('CI_Loader', $this->load->clear_vars());
		$this->assertEquals('', $this->load->get_var($key1));
		$this->assertEquals('', $this->load->get_var($key2));
	}

	// --------------------------------------------------------------------

	public function test_helper()
	{
		// Create helper in VFS
		$helper = 'test';
		$func = '_my_helper_test_func';
		$content = '<?php function '.$func.'() { return TRUE; } ';
		$this->ci_vfs_create($helper.'_helper', $content, $this->ci_base_root, 'helpers');

		// Create helper extension
		$exfunc = '_my_extension_func';
		$content = '<?php function '.$exfunc.'() { return TRUE; } ';
		$this->ci_vfs_create($this->prefix.$helper.'_helper', $content, $this->ci_app_root, 'helpers');

		// Load helper
		$this->assertInstanceOf('CI_Loader', $this->load->helper($helper));
		$this->assertTrue(function_exists($func), $func.' does not exist');
		$this->assertTrue(function_exists($exfunc), $exfunc.' does not exist');

		// Create baseless extension
		$ext = 'bad_ext';
		$this->ci_vfs_create($this->prefix.$ext.'_helper', '', $this->ci_app_root, 'helpers');

		// Test bad extension
		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Unable to load the requested file: helpers/'.$ext.'_helper.php'
		);
		$this->load->helper($ext);
	}

	// --------------------------------------------------------------------

	public function test_non_existent_helper()
	{
		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Unable to load the requested file: helpers/bad_helper.php'
		);
		$this->load->helper('bad');
	}

	// --------------------------------------------------------------------

	public function test_loading_multiple_helpers()
	{
		// Create helpers in VFS
		$helpers = array();
		$funcs = array();
		$files = array();
		for ($i = 1; $i <= 3; ++$i) {
			$helper = 'test'.$i;
			$helpers[] = $helper;
			$func = '_my_helper_test_func'.$i;
			$funcs[] = $func;
			$files[$helper.'_helper'] = '<?php function '.$func.'() { return TRUE; } ';
		}
		$this->ci_vfs_create($files, NULL, $this->ci_base_root, 'helpers');

		// Load helpers
		$this->assertInstanceOf('CI_Loader', $this->load->helpers($helpers));

		// Verify helper existence
		foreach ($funcs as $func) {
			$this->assertTrue(function_exists($func), $func.' does not exist');
		}
	}

	// --------------------------------------------------------------------

	public function test_language()
	{
		// Mock lang class and test load call
		$file = 'test';
		$lang = $this->getMockBuilder('CI_Lang')->setMethods(array('load'))->getMock();
		$lang->expects($this->once())->method('load')->with($file);
		$this->ci_instance_var('lang', $lang);
		$this->assertInstanceOf('CI_Loader', $this->load->language($file));
	}

	// --------------------------------------------------------------------

	public function test_packages()
	{
		// Create model in VFS package path
		$dir = 'third-party';
		$lib = 'unit_test_package';
		$class = ucfirst($lib);
		$this->ci_vfs_create(ucfirst($lib), '<?php class '.$class.' { }', $this->ci_app_root, array($dir, 'libraries'));

		// Get paths
		$paths = $this->load->get_package_paths(TRUE);

		// Test failed load without path
		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Unable to load the requested class: '.ucfirst($lib)
		);
		$this->load->library($lib);

		// Add path and verify
		$path = APPPATH.$dir.'/';
		$this->assertInstanceOf('CI_Loader', $this->load->add_package_path($path));
		$this->assertContains($path, $this->load->get_package_paths(TRUE));

		// Test successful load
		$this->assertInstanceOf('CI_Loader', $this->load->library($lib));
		$this->assertTrue(class_exists($class), $class.' does not exist');

		// Add another path
		$path2 = APPPATH.'another/';
		$this->assertInstanceOf('CI_Loader', $this->load->add_package_path($path2));
		$this->assertContains($path2, $this->load->get_package_paths(TRUE));

		// Remove last path
		$this->assertInstanceOf('CI_Loader', $this->load->remove_package_path());
		$this->assertNotContains($path2, $this->load->get_package_paths(TRUE));

		// Remove path and verify restored paths
		$this->assertInstanceOf('CI_Loader', $this->load->remove_package_path($path));
		$this->assertEquals($paths, $this->load->get_package_paths(TRUE));
	}

	// --------------------------------------------------------------------

	public function test_remove_package_path()
	{
		$dir = 'third-party';
		$path = APPPATH.$dir.'/';
		$path2 = APPPATH.'another/';
		$paths = $this->load->get_package_paths(TRUE);

		$this->assertInstanceOf('CI_Loader', $this->load->add_package_path($path));
		$this->assertInstanceOf('CI_Loader', $this->load->remove_package_path($path));
		$this->assertEquals($paths, $this->load->get_package_paths(TRUE));

		$this->assertInstanceOf('CI_Loader', $this->load->add_package_path($path2));
		$this->assertInstanceOf('CI_Loader', $this->load->remove_package_path());
		$this->assertNotContains($path2, $this->load->get_package_paths(TRUE));
	}

	// --------------------------------------------------------------------

	public function test_load_config()
	{
		$cfg = 'someconfig';
		$this->assertTrue($this->load->config($cfg, FALSE));
		$this->assertContains($cfg, $this->ci_obj->config->loaded);
	}

	// --------------------------------------------------------------------

	public function test_initialize()
	{
		// Create helper in VFS
		$helper = 'autohelp';
		$hlp_func = '_autohelp_test_func';
		$content = '<?php function '.$hlp_func.'() { return TRUE; }';
		$this->ci_vfs_create($helper.'_helper', $content, $this->ci_app_root, 'helpers');

		// Create library in VFS
		$lib = 'autolib';
		$lib_class = 'CI_'.ucfirst($lib);
		$this->ci_vfs_create(ucfirst($lib), '<?php class '.$lib_class.' { }', $this->ci_base_root, 'libraries');

		// Create driver in VFS
		$drv = 'autodrv';
		$subdir = ucfirst($drv);
		$drv_class = 'CI_'.$subdir;
		$this->ci_vfs_create(ucfirst($drv), '<?php class '.$drv_class.' { }', $this->ci_base_root, array('libraries', $subdir));

		// Create model in VFS package path
		$dir = 'testdir';
		$path = APPPATH.$dir.'/';
		$model = 'Automod';
		$this->ci_vfs_create($model, '<?php class '.$model.' extends CI_Model { }', $this->ci_app_root, array($dir, 'models'));

		// Create autoloader config
		$cfg = array(
			'packages' => array($path),
			'helper' => array($helper),
			'libraries' => array($lib),
			'drivers' => array($drv),
			'model' => array($model),
			'config' => array('config1', 'config2')
		);
		$this->ci_vfs_create('autoload', '<?php $autoload = '.var_export($cfg, TRUE).';', $this->ci_app_root, 'config');

		$this->load->initialize();

		// Verify path
		$this->assertContains($path, $this->load->get_package_paths());

		// Verify helper
		$this->assertTrue(function_exists($hlp_func), $hlp_func.' does not exist');

		// Verify library
		$this->assertTrue(class_exists($lib_class), $lib_class.' does not exist');
		$this->ci_assert_object_has_attribute($lib, $this->ci_obj);
		$this->assertInstanceOf($lib_class, $this->ci_obj->$lib);

		// Verify driver
		$this->assertTrue(class_exists($drv_class), $drv_class.' does not exist');
		$this->ci_assert_object_has_attribute($drv, $this->ci_obj);
		$this->assertInstanceOf($drv_class, $this->ci_obj->$drv);

		// Verify model
		$this->assertTrue(class_exists($model), $model.' does not exist');
		$this->ci_assert_object_has_attribute($model, $this->ci_obj);
		$this->assertInstanceOf($model, $this->ci_obj->$model);

		// Verify config calls
		$this->assertEquals($cfg['config'], $this->ci_obj->config->loaded);
	}
	// --------------------------------------------------------------------

	public function test_helper_duplicate_and_subdirectory_helper()
	{
		$this->ci_vfs_create(
			'loader_dup_helper',
			'<?php function _loader_dup_helper_func() { return TRUE; }',
			$this->ci_app_root,
			'helpers'
		);
		$this->assertInstanceOf('CI_Loader', $this->load->helper('loader_dup'));
		$this->assertTrue(function_exists('_loader_dup_helper_func'));
		$this->assertInstanceOf('CI_Loader', $this->load->helper('loader_dup'));

		$this->ci_vfs_create(
			'ns_helper',
			'<?php function _loader_ns_helper_func() { return TRUE; }',
			$this->ci_app_root,
			array('helpers', 'sub')
		);
		$this->assertInstanceOf('CI_Loader', $this->load->helper('sub/ns_helper.php'));
		$this->assertTrue(function_exists('_loader_ns_helper_func'));
	}

	// --------------------------------------------------------------------

	public function test_model_file_without_declared_class_reports_error()
	{
		$this->ci_vfs_create(
			'Loader_no_class_model',
			'<?php // no model class here',
			$this->ci_app_root,
			'models'
		);

		$this->setExpectedException(
			'RuntimeException',
			APPPATH.'models/Loader_no_class_model.php exists, but doesn\'t declare class Loader_no_class_model'
		);
		$this->load->model('Loader_no_class_model');
	}

	// --------------------------------------------------------------------

	public function test_view_non_cascading_package_path_and_nested_view_output()
	{
		$this->ci_vfs_create(
			'loader_nested_inner',
			'Inner view',
			$this->ci_app_root,
			'views'
		);
		$this->ci_vfs_create(
			'loader_nested_outer',
			'<?php echo "["; $this->view(\'loader_nested_inner\'); echo "]";',
			$this->ci_app_root,
			'views'
		);

		$nested = $this->load->view('loader_nested_outer', array(), TRUE);
		$this->assertSame('[Inner view]', $nested);

		$this->ci_vfs_create(
			'loader_cascade_view',
			'Fallback view',
			$this->ci_app_root,
			'views'
		);
		$this->load->add_package_path(APPPATH.'loader_package/', FALSE);

		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Unable to load the requested file: loader_cascade_view.php'
		);
		$this->load->view('loader_cascade_view', array(), TRUE);
	}

	// --------------------------------------------------------------------

	public function test_stock_library_override_and_subclass_without_declared_class()
	{
		$this->ci_vfs_create(
			'Loader_stock_override',
			'<?php class CI_Loader_stock_override { public $source = "base"; }',
			$this->ci_base_root,
			'libraries'
		);
		$this->ci_vfs_create(
			'Loader_stock_override',
			'<?php // override does not declare the class',
			$this->ci_app_root,
			'libraries'
		);

		$this->assertInstanceOf('CI_Loader', $this->load->library('loader_stock_override'));
		$this->assertTrue(class_exists('CI_Loader_stock_override'));
		$this->ci_assert_object_has_attribute('loader_stock_override', $this->ci_obj);
		$this->assertSame('base', $this->ci_obj->loader_stock_override->source);

		$this->ci_vfs_create(
			'Loader_stock_app',
			'<?php class Loader_stock_app { public $source = "app"; }',
			$this->ci_app_root,
			'libraries'
		);
		$this->assertInstanceOf('CI_Loader', $this->load->library('loader_stock_app'));
		$this->assertTrue(class_exists('Loader_stock_app'));
		$this->assertSame('app', $this->ci_obj->loader_stock_app->source);

		$this->ci_vfs_create(
			'Loader_stock_sub',
			'<?php class CI_Loader_stock_sub { public $source = "base-sub"; }',
			$this->ci_base_root,
			'libraries'
		);
		$this->ci_vfs_create(
			'MY_Loader_stock_sub',
			'<?php // subclass file does not declare MY_Loader_stock_sub',
			$this->ci_app_root,
			'libraries'
		);

		$this->assertInstanceOf('CI_Loader', $this->load->library('loader_stock_sub'));
		$this->assertInstanceOf('CI_Loader_stock_sub', $this->ci_obj->loader_stock_sub);
		$this->assertSame('base-sub', $this->ci_obj->loader_stock_sub->source);
	}

	// --------------------------------------------------------------------

	public function test_library_config_uppercase_and_environment_variants()
	{
		$this->ci_vfs_create(
			'Config_case_lib',
			'<?php class Config_case_lib { public $config; public function __construct($config = array()) { $this->config = $config; } }',
			$this->ci_app_root,
			'libraries'
		);
		$this->ci_vfs_create(
			'Config_case_lib',
			'<?php $config = array("base" => "yes");',
			$this->ci_app_root,
			'config'
		);
		$this->ci_vfs_create(
			'config_case_lib',
			'<?php $config["env"] = "dev";',
			$this->ci_app_root,
			array('config', 'development')
		);

		$this->assertInstanceOf('CI_Loader', $this->load->library('config_case_lib'));
		$this->assertSame(
			array('base' => 'yes', 'env' => 'dev'),
			$this->ci_obj->config_case_lib->config
		);

		$this->ci_vfs_create(
			'Config_env_upper_lib',
			'<?php class Config_env_upper_lib { public $config; public function __construct($config = array()) { $this->config = $config; } }',
			$this->ci_app_root,
			'libraries'
		);
		$this->ci_vfs_create(
			'Config_env_upper_lib',
			'<?php $config = array("env" => "upper");',
			$this->ci_app_root,
			array('config', 'development')
		);

		$this->assertInstanceOf('CI_Loader', $this->load->library('config_env_upper_lib'));
		$this->assertSame(
			array('env' => 'upper'),
			$this->ci_obj->config_env_upper_lib->config
		);
	}

	// --------------------------------------------------------------------

	public function test_library_varmap_alias()
	{
		$this->ci_vfs_create(
			'Test_alias_lib',
			'<?php class CI_Test_alias_lib { public $loaded = TRUE; }',
			$this->ci_base_root,
			'libraries'
		);

		$loader = new Loader_varmap_loader();
		$this->assertInstanceOf('CI_Loader', $loader->library('test_alias_lib'));
		$this->ci_assert_object_has_attribute('aliased_state', $this->ci_obj);
		$this->assertInstanceOf('CI_Test_alias_lib', $this->ci_obj->aliased_state);
	}

	// --------------------------------------------------------------------

	public function test_autoloader_no_config_and_environment_override()
	{
		$this->assertNull($this->load->initialize());

		$this->ci_vfs_create(
			'envauto_helper',
			'<?php function _loader_env_autoload_func() { return TRUE; }',
			$this->ci_app_root,
			'helpers'
		);
		$this->ci_vfs_create(
			'autoload',
			'<?php $autoload = array("packages" => array(), "config" => array(), "helper" => array(), "language" => array(), "libraries" => array(), "drivers" => array(), "model" => array());',
			$this->ci_app_root,
			'config'
		);
		$this->ci_vfs_create(
			'autoload',
			'<?php $autoload["helper"] = array("envauto");',
			$this->ci_app_root,
			array('config', 'development')
		);

		$this->assertNull($this->load->initialize());
		$this->assertTrue(function_exists('_loader_env_autoload_func'));
	}

	// --------------------------------------------------------------------

	public function test_null_loader_arguments_are_normalized()
	{
		$load = $this->load;

		$loaded = $this->ci_call_without_php_errors(function () use ($load)
		{
			return $load->is_loaded(NULL);
		});
		$this->assertFalse($loaded);

		$this->ci_vfs_create(
			'_helper',
			'<?php function _loader_null_helper_func() { return TRUE; }',
			$this->ci_app_root,
			'helpers'
		);
		$this->ci_call_without_php_errors(function () use ($load)
		{
			$load->helper(array(NULL));
		});
		$this->assertTrue(function_exists('_loader_null_helper_func'));

		$this->ci_call_without_php_errors(function () use ($load)
		{
			$load->add_package_path(NULL);
		});
		$paths = $load->get_package_paths(TRUE);
		$this->assertContains('/', $paths);

		$this->ci_call_without_php_errors(function () use ($load)
		{
			$load->remove_package_path(NULL);
		});
		$this->assertNotContains('/', $load->get_package_paths(TRUE));
	}

	// --------------------------------------------------------------------

	public function test_scalar_loader_arguments_are_normalized()
	{
		$load = $this->load;

		$result = $this->ci_call_without_php_errors(function () use ($load)
		{
			$load->add_package_path(123);
			$int_paths = $load->get_package_paths(TRUE);
			$load->remove_package_path(123);
			$after_int = $load->get_package_paths(TRUE);

			$load->add_package_path(FALSE);
			$false_paths = $load->get_package_paths(TRUE);
			$load->remove_package_path(FALSE);

			return array(
				'loaded_int' => $load->is_loaded(123),
				'loaded_false' => $load->is_loaded(FALSE),
				'int_paths' => $int_paths,
				'after_int' => $after_int,
				'false_paths' => $false_paths
			);
		});

		$this->assertFalse($result['loaded_int']);
		$this->assertFalse($result['loaded_false']);
		$this->assertContains('123/', $result['int_paths']);
		$this->assertNotContains('123/', $result['after_int']);
		$this->assertContains('/', $result['false_paths']);
	}

}

class Loader_existing_plain_class {
}

class Loader_preloaded_lib {
}

class Loader_varmap_loader extends CI_Loader {

	public function __construct()
	{
		parent::__construct();
		$this->_ci_varmap['test_alias_lib'] = 'aliased_state';
	}
}
