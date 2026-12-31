<?php

class Loader_extra_test extends CI_TestCase {

	private $ci_obj;
	private $load;
	private $prefix;

	public function set_up()
	{
		$loader = $this->ci_core_class('loader');
		$this->load = new $loader();
		$this->ci_obj = $this->ci_instance();
		$this->prefix = 'MY_';
		$this->ci_set_config('subclass_prefix', $this->prefix);
	}

	// --------------------------------------------------------------------

	public function test_model_loading_variants_and_errors()
	{
		$response = $this->_run_model_script('bad_core');
		$this->assertModelScriptFailure($response, 'Model.php exists, but doesn\'t declare class CI_Model');

		$response = $this->_run_model_script('bad_subclass');
		$this->assertModelScriptFailure($response, 'MY_Model.php exists, but doesn\'t declare class MY_Model');

		$response = $this->_run_model_script('default_core');
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertSame('Loader_extra_default_model', $data['class']);
		$this->assertTrue($data['is_ci_model']);

		$response = $this->_run_model_script('custom_core');
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertSame('Loader_extra_my_model', $data['class']);
		$this->assertSame('from-my-model', $data['marker']);

		$response = $this->_run_model_script('db_conn');
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertSame('Loader_extra_db_model', $data['class']);
		$this->assertSame(array('', FALSE, TRUE), $data['db_args']);
	}

	// --------------------------------------------------------------------

	protected function assertModelScriptFailure($response, $message)
	{
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertStringContains($message, $data['error']);
	}

	// --------------------------------------------------------------------

	protected function _run_model_script($mode)
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$mode_export = var_export($mode, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
\$project_base = {$project_base};
\$mode = {$mode_export};
\$app_path = rtrim(sys_get_temp_dir(), '/\\\\').'/ci_loader_model_'.uniqid('', TRUE);
mkdir(\$app_path.'/core', 0777, TRUE);
mkdir(\$app_path.'/models', 0777, TRUE);
function ci_loader_model_cleanup(\$path)
{
	foreach (glob(\$path.'/*/*') as \$file) { @unlink(\$file); }
	foreach (glob(\$path.'/*') as \$dir) { @rmdir(\$dir); }
	@rmdir(\$path);
}
register_shutdown_function('ci_loader_model_cleanup', \$app_path);
if (\$mode === 'bad_core')
{
	file_put_contents(\$app_path.'/core/Model.php', '<?php class Not_CI_Model {}');
}
elseif (\$mode === 'bad_subclass')
{
	file_put_contents(\$app_path.'/core/MY_Model.php', '<?php class Not_MY_Model {}');
}
elseif (\$mode === 'custom_core')
{
	file_put_contents(\$app_path.'/core/Model.php', file_get_contents(\$project_base.'system/core/Model.php'));
	file_put_contents(\$app_path.'/core/MY_Model.php', '<?php class MY_Model extends CI_Model { public \$marker = "from-my-model"; }');
	file_put_contents(\$app_path.'/models/Loader_extra_my_model.php', '<?php class Loader_extra_my_model extends MY_Model {}');
}
elseif (\$mode === 'db_conn')
{
	file_put_contents(\$app_path.'/models/Loader_extra_db_model.php', '<?php class Loader_extra_db_model extends CI_Model {}');
}
define('BASEPATH', \$project_base.'system/');
define('APPPATH', \$app_path.'/');
define('SYSTEM_PATH', BASEPATH);
define('VIEWPATH', APPPATH.'views/');
define('ENVIRONMENT', 'testing');
function config_item(\$item) { return \$item === 'subclass_prefix' ? 'MY_' : NULL; }
function log_message(\$level, \$message) { return TRUE; }
function &is_loaded() { static \$loaded = array(); return \$loaded; }
function &get_instance()
{
	static \$ci;
	\$ci OR \$ci = new stdClass();
	return \$ci;
}
function show_error(\$message, \$status_code = 500, \$heading = 'An Error Was Encountered')
{
	throw new RuntimeException(\$message);
}
require BASEPATH.'core/Loader.php';
if (\$mode === 'db_conn')
{
	class Loader_extra_script_loader extends CI_Loader {
		public \$db_args;
		public function database(\$params = '', \$return = FALSE, \$query_builder = NULL)
		{
			\$this->db_args = array(\$params, \$return, \$query_builder);
			return \$this;
		}
	}
	\$loader = new Loader_extra_script_loader();
}
else
{
	\$loader = new CI_Loader();
}
if (\$mode === 'default_core')
{
	file_put_contents(\$app_path.'/models/Loader_extra_default_model.php', '<?php class Loader_extra_default_model extends CI_Model {}');
}
try
{
	if (\$mode === 'db_conn')
	{
		\$loader->model('Loader_extra_db_model', '', TRUE);
		\$ci =& get_instance();
		echo json_encode(array(
			'class' => get_class(\$ci->Loader_extra_db_model),
			'db_args' => \$loader->db_args
		));
	}
	elseif (\$mode === 'custom_core')
	{
		\$loader->model('Loader_extra_my_model');
		\$ci =& get_instance();
		echo json_encode(array(
			'class' => get_class(\$ci->Loader_extra_my_model),
			'marker' => \$ci->Loader_extra_my_model->marker
		));
	}
	else
	{
		\$loader->model('Loader_extra_default_model');
		\$ci =& get_instance();
		echo json_encode(array(
			'class' => get_class(\$ci->Loader_extra_default_model),
			'is_ci_model' => (\$ci->Loader_extra_default_model instanceof CI_Model)
		));
	}
}
catch (Exception \$e)
{
	echo json_encode(array('error' => \$e->getMessage()));
}
PHP;

		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		return $response;
	}

	// --------------------------------------------------------------------

	public function test_database_return_modes_and_existing_connection_short_circuit()
	{
		$this->ci_vfs_create(
			'DB.php',
			'<?php require_once '.var_export(PROJECT_BASE.'system/database/DB.php', TRUE).';',
			$this->ci_base_root,
			'database'
		);

		$config = Mock_Database_DB::config(DB_DRIVER);
		$driver = $config[DB_DRIVER]['dbdriver'];
		$this->ci_vfs_create(
			array(
				'DB_driver.php' => '',
				'DB_result.php' => '',
				'DB_forge.php' => '',
				'DB_query_builder.php' => '',
				'DB_utility.php' => ''
			),
			'',
			$this->ci_base_root,
			'database'
		);
		$this->ci_vfs_create(
			array(
				$driver.'_driver.php' => '',
				$driver.'_result.php' => '',
				$driver.'_forge.php' => '',
				$driver.'_utility.php' => ''
			),
			'',
			$this->ci_base_root,
			'database/drivers/'.$driver
		);

		$connection = new Mock_Database_DB($config);
		$dsn = $connection->set_dsn(DB_DRIVER);

		$this->ci_obj->db = new stdClass();
		$this->ci_obj->db->conn_id = 'already-connected';
		$this->assertFalse($this->load->database());
		unset($this->ci_obj->db);

		$this->assertInstanceOf('CI_Loader', $this->load->database($dsn));
		$this->assertInstanceOf('CI_DB', $this->ci_obj->db);

		$db = $this->load->database($dsn, TRUE);
		$this->assertInstanceOf('CI_DB', $db);
		$this->assertFalse($this->load->database());
	}

	// --------------------------------------------------------------------

	public function test_dbutil_and_dbforge_loading_variants_and_subdriver()
	{
		$db = Mock_Database_Schema_Skeleton::init(DB_DRIVER);
		$this->ci_obj->db = $db;
		$driver = $db->dbdriver;

		$this->ci_vfs_create('DB_utility.php', '', $this->ci_base_root, 'database');
		$this->ci_vfs_create(
			array(
				$driver.'_utility.php' => '',
				$driver.'_forge.php' => ''
			),
			'',
			$this->ci_base_root,
			'database/drivers/'.$driver
		);

		$utility_class = 'CI_DB_'.$driver.'_utility';
		$forge_class = 'CI_DB_'.$driver.'_forge';

		$util = $this->load->dbutil($db, TRUE);
		$this->assertInstanceOf($utility_class, $util);
		$this->assertInstanceOf('CI_Loader', $this->load->dbutil($db));
		$this->assertInstanceOf($utility_class, $this->ci_obj->dbutil);
		$this->assertInstanceOf($utility_class, $this->load->dbutil(NULL, TRUE));

		$forge = $this->load->dbforge($db, TRUE);
		$this->assertInstanceOf($forge_class, $forge);
		$this->assertInstanceOf('CI_Loader', $this->load->dbforge($db));
		$this->assertInstanceOf($forge_class, $this->ci_obj->dbforge);
		$this->assertInstanceOf($forge_class, $this->load->dbforge(NULL, TRUE));

		$db->subdriver = 'extra';
		$this->ci_vfs_create(
			$driver.'_extra_forge.php',
			'<?php class CI_DB_'.$driver.'_extra_forge extends '.$forge_class.' {}',
			$this->ci_base_root,
			'database/drivers/'.$driver.'/subdrivers'
		);
		$extra = $this->load->dbforge($db, TRUE);
		$this->assertInstanceOf('CI_DB_'.$driver.'_extra_forge', $extra);

		$db->subdriver = 'missing';
		$loader = $this->load;
		$fallback = $this->ci_call_without_php_errors(function () use ($loader, $db)
		{
			return $loader->dbforge($db, TRUE);
		});
		$this->assertInstanceOf($forge_class, $fallback);
		$db->subdriver = '';
	}

	// --------------------------------------------------------------------

	public function test_library_override_declaring_ci_class_uses_application_path()
	{
		$this->ci_vfs_create(
			'Extra_stock_override',
			'<?php // base placeholder',
			$this->ci_base_root,
			'libraries'
		);
		$this->ci_vfs_create(
			'Extra_stock_override',
			'<?php class CI_Extra_stock_override { public $source = "app-override"; }',
			$this->ci_app_root,
			'libraries'
		);

		$this->assertInstanceOf('CI_Loader', $this->load->library('extra_stock_override'));
		$this->assertInstanceOf('CI_Extra_stock_override', $this->ci_obj->extra_stock_override);
		$this->assertSame('app-override', $this->ci_obj->extra_stock_override->source);
	}

	// --------------------------------------------------------------------

	public function test_init_library_duplicate_and_conflicting_resource_paths()
	{
		$existing = new Loader_extra_init_lib();
		$existing->marker = 'original';
		$this->ci_obj->loader_extra_init = $existing;

		$loader = new Loader_extra_init_loader();
		$loader->init_library('Loader_extra_init_lib', '', FALSE, 'loader_extra_init');
		$this->assertSame('original', $this->ci_obj->loader_extra_init->marker);

		$this->ci_obj->loader_extra_conflict = new stdClass();
		$this->setExpectedException(
			'RuntimeException',
			"CI Error: Resource 'loader_extra_conflict' already exists and is not a Loader_extra_conflict_lib instance."
		);
		$loader->init_library('Loader_extra_conflict_lib', '', FALSE, 'loader_extra_conflict');
	}

	// --------------------------------------------------------------------

	public function test_autoload_database_removes_it_from_library_list_and_uses_existing_connection()
	{
		$autoload = array(
			'packages' => array(),
			'config' => array(),
			'helper' => array(),
			'language' => array(),
			'libraries' => array('database'),
			'drivers' => array(),
			'model' => array()
		);
		$this->ci_vfs_create(
			'autoload',
			'<?php $autoload = '.var_export($autoload, TRUE).';',
			$this->ci_app_root,
			'config'
		);

		$this->ci_obj->db = new stdClass();
		$this->ci_obj->db->conn_id = 'existing';

		$this->load->initialize();
		$this->assertSame('existing', $this->ci_obj->db->conn_id);
	}

	// --------------------------------------------------------------------

	public function test_view_short_tag_rewrite_legacy_branch()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', sys_get_temp_dir().'/ci_loader_short_tag/');
define('VIEWPATH', APPPATH.'views/');
define('ENVIRONMENT', 'testing');
mkdir(VIEWPATH, 0777, TRUE);
register_shutdown_function(function () {
	@unlink(VIEWPATH.'short_tag_view.php');
	@rmdir(VIEWPATH);
	@rmdir(APPPATH);
});
file_put_contents(VIEWPATH.'short_tag_view.php', '<?= \$foo; ?>');
function is_php(\$version) { return FALSE; }
function &is_loaded() { static \$loaded = array(); return \$loaded; }
function log_message(\$level, \$message) { return TRUE; }
function config_item(\$item) { return \$item === 'rewrite_short_tags' ? TRUE : NULL; }
function &get_instance() { static \$ci; \$ci OR \$ci = new stdClass(); return \$ci; }
require BASEPATH.'core/Loader.php';
\$loader = new CI_Loader();
echo \$loader->view('short_tag_view', array('foo' => 'short-tag-ok'), TRUE);
PHP;

		$response = $this->run_php_cli($script, array(), array('short_open_tag' => '0'));
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('short-tag-ok', $response['output']);
	}

}

class Loader_extra_init_loader extends CI_Loader {

	public function init_library($class, $prefix, $config, $object_name)
	{
		return $this->_ci_init_library($class, $prefix, $config, $object_name);
	}
}

class Loader_extra_init_lib {

	public $marker;
}

class Loader_extra_conflict_lib {
}
