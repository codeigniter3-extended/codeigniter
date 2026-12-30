<?php

class CI_DB_dbconfig_driver extends CI_DB_driver {

	public $params = array();
	public $subdriver = '';
	public $initialized = FALSE;

	public function __construct($params = array())
	{
		$this->params = $params;
		parent::__construct($params);
	}

	public function initialize()
	{
		$this->initialized = TRUE;
		return TRUE;
	}

	public function db_connect($persistent = FALSE)
	{
		return TRUE;
	}
}

class CI_DB_dbconfig_sub_driver extends CI_DB_dbconfig_driver {
}

class DB_test_Config_Loader {

	public $paths = array();

	public function get_package_paths()
	{
		return $this->paths;
	}
}

class DB_test extends CI_TestCase {

	public function set_up()
	{
		include_once SYSTEM_PATH.'database/DB.php';
		$loader = new DB_test_Config_Loader();
		$loader->paths = array(APPPATH);
		$this->ci_instance_var('load', $loader);
	}

	// ------------------------------------------------------------------------

	protected function _create_config_driver_files()
	{
		$this->ci_vfs_create(array(
			'DB_driver.php' => '',
			'DB_result.php' => '',
			'DB_forge.php' => '',
			'DB_query_builder.php' => ''
		), '', $this->ci_base_root, 'database');
		$this->ci_vfs_create(
			'dbconfig_driver.php',
			"<?php\n",
			$this->ci_base_root,
			'database/drivers/dbconfig'
		);
	}

	// ------------------------------------------------------------------------

	protected function _config_content($groups, $active_group = 'default', $active_record = NULL)
	{
		$content = "<?php\n";
		if ($active_group !== NULL)
		{
			$content .= '$active_group = '.var_export($active_group, TRUE).";\n";
		}
		if ($active_record !== NULL)
		{
			$content .= '$active_record = '.var_export($active_record, TRUE).";\n";
		}
		$content .= '$db = '.var_export($groups, TRUE).";\n";
		return $content;
	}

	// ------------------------------------------------------------------------

	protected function _assert_db_error($message, $params = '', $query_builder_override = FALSE)
	{
		try
		{
			DB($params, $query_builder_override);
			$this->fail('Expected RuntimeException was not thrown.');
		}
		catch (RuntimeException $e)
		{
			$this->assertSame('CI Error: '.$message, $e->getMessage());
		}
	}

	// ------------------------------------------------------------------------

	public function test_db_invalid()
	{
		$connection = new Mock_Database_DB(array(
			'undefined' => array(
				'dsn' => '',
				'hostname' => 'undefined',
				'username' => 'undefined',
				'password' => 'undefined',
				'database' => 'undefined',
				'dbdriver' => 'undefined',
			),
		));

		$this->setExpectedException('RuntimeException', 'CI Error: Invalid DB driver');

		Mock_Database_DB::DB($connection->set_dsn('undefined'), TRUE);
	}

	// ------------------------------------------------------------------------

	public function test_db_valid()
	{
		$config = Mock_Database_DB::config(DB_DRIVER);
		$connection = new Mock_Database_DB($config);

		// E_DEPRECATED notices thrown by mysql_connect(), mysql_pconnect()
		// on PHP 5.5+ cause the tests to fail
		if (DB_DRIVER === 'mysql' && version_compare(PHP_VERSION, '5.5', '>='))
		{
			error_reporting(E_ALL);
		}

		$db = Mock_Database_DB::DB($connection->set_dsn(DB_DRIVER), TRUE);

		$this->assertInstanceOf('CI_DB', $db);
		$this->assertInstanceOf('CI_DB_Driver', $db);
	}

	// ------------------------------------------------------------------------

/*
	This test is unusable, because whoever wrote it apparently thought that
	an E_WARNING should equal an Exception and based the whole test suite
	around that bogus assumption.

	public function test_db_failover()
	{
		$config = Mock_Database_DB::config(DB_DRIVER);
		$connection = new Mock_Database_DB($config);
		$db = Mock_Database_DB::DB($connection->set_dsn(DB_DRIVER.'_failover'), TRUE);

		$this->assertInstanceOf('CI_DB', $db);
		$this->assertInstanceOf('CI_DB_Driver', $db);
	}
*/

	// ------------------------------------------------------------------------

	public function test_db_config_file_environment_group_and_active_record()
	{
		$this->_create_config_driver_files();

		$env_content = $this->_config_content(array(
			'default' => array('dbdriver' => 'dbconfig', 'hostname' => 'env-default'),
			'alt' => array('dbdriver' => 'dbconfig', 'hostname' => 'env-alt')
		), 'default', FALSE);
		$this->ci_vfs_create(
			'database.php',
			$env_content,
			$this->ci_app_root,
			array('config', ENVIRONMENT)
		);

		$this->ci_vfs_create(
			'database.php',
			$this->_config_content(array(
				'default' => array('dbdriver' => 'dbconfig', 'hostname' => 'base-default'),
				'alt' => array('dbdriver' => 'dbconfig', 'hostname' => 'base-alt')
			)),
			$this->ci_app_root,
			'config'
		);

		$default = DB('', FALSE);
		$this->assertInstanceOf('CI_DB_dbconfig_driver', $default);
		$this->assertSame('env-default', $default->params['hostname']);
		$this->assertTrue($default->initialized);

		$alt = DB('alt', FALSE);
		$this->assertSame('env-alt', $alt->params['hostname']);

		$legacy = DB('', NULL);
		$this->assertInstanceOf('CI_DB_dbconfig_driver', $legacy);
		$this->assertSame('env-default', $legacy->params['hostname']);
	}

	// ------------------------------------------------------------------------

	public function test_db_config_file_base_fallback_and_package_paths()
	{
		$this->_create_config_driver_files();

		$this->ci_vfs_create(
			'database.php',
			$this->_config_content(array(
				'default' => array('dbdriver' => 'dbconfig', 'hostname' => 'base-default')
			)),
			$this->ci_app_root,
			'config'
		);

		$vfs_base = substr(APPPATH, 0, strpos(APPPATH, 'application/'));
		$package_env = $vfs_base.'package_env/';
		$package_plain = $vfs_base.'package_plain/';
		$this->ci_vfs_create(
			'database.php',
			"<?php\n\$db['pkg_env'] = array('dbdriver' => 'dbconfig', 'hostname' => 'pkg-env-host');\n",
			$this->ci_vfs_root,
			array('package_env', 'config', ENVIRONMENT)
		);
		$this->ci_vfs_create(
			'database.php',
			"<?php\n\$db['pkg_plain'] = array('dbdriver' => 'dbconfig', 'hostname' => 'pkg-plain-host');\n",
			$this->ci_vfs_root,
			array('package_plain', 'config')
		);

		class_exists('CI_Controller');
		$loader = new DB_test_Config_Loader();
		$loader->paths = array(APPPATH, $package_env, $package_plain);
		$this->ci_instance_var('load', $loader);

		$base = DB('', FALSE);
		$this->assertSame('base-default', $base->params['hostname']);

		$env = DB('pkg_env', FALSE);
		$this->assertSame('pkg-env-host', $env->params['hostname']);

		$plain = DB('pkg_plain', FALSE);
		$this->assertSame('pkg-plain-host', $plain->params['hostname']);

		$this->ci_instance()->load = NULL;
	}

	// ------------------------------------------------------------------------

	public function test_db_config_file_missing_and_empty_errors()
	{
		$this->_assert_db_error('The configuration file database.php does not exist.');

		$this->ci_vfs_create(
			'database.php',
			$this->_config_content(array(), 'default'),
			$this->ci_app_root,
			array('config', ENVIRONMENT)
		);
		$this->_assert_db_error('No database connection settings were found in the database config file.');
	}

	// ------------------------------------------------------------------------

	public function test_db_config_file_missing_active_group_and_invalid_group_errors()
	{
		$this->ci_vfs_create(
			'database.php',
			$this->_config_content(array(
				'default' => array('dbdriver' => 'dbconfig')
			), NULL),
			$this->ci_app_root,
			array('config', ENVIRONMENT)
		);
		$this->_assert_db_error('You have not specified a database connection group via $active_group in your config/database.php file.');

	}

	// ------------------------------------------------------------------------

	public function test_db_config_file_invalid_group_error()
	{
		$this->ci_vfs_create(
			'database.php',
			$this->_config_content(array(
				'default' => array('dbdriver' => 'dbconfig')
			), 'default'),
			$this->ci_app_root,
			array('config', ENVIRONMENT)
		);
		$this->_assert_db_error(
			'You have specified an invalid database connection group (missing) in your config/database.php file.',
			'missing'
		);
	}

	// ------------------------------------------------------------------------

	public function test_db_dsn_extra_params_invalid_dsn_and_missing_driver()
	{
		$this->_create_config_driver_files();

		$db = DB('dbconfig://user:p%40ss@db.example:3307/my%20db?flag=TRUE&mode=FALSE&other=NULL&lower=true&mixed=False&nil=null&charset=utf8', FALSE);
		$this->assertInstanceOf('CI_DB_dbconfig_driver', $db);
		$this->assertSame('dbconfig', $db->params['dbdriver']);
		$this->assertSame('db.example', $db->params['hostname']);
		$this->assertSame('3307', $db->params['port']);
		$this->assertSame('user', $db->params['username']);
		$this->assertSame('p@ss', $db->params['password']);
		$this->assertSame('my db', $db->params['database']);
		$this->assertTrue($db->params['flag']);
		$this->assertFalse($db->params['mode']);
		$this->assertNull($db->params['other']);
		$this->assertTrue($db->params['lower']);
		$this->assertFalse($db->params['mixed']);
		$this->assertNull($db->params['nil']);
		$this->assertSame('utf8', $db->params['charset']);

		$this->_assert_db_error('Invalid DB Connection String', 'http:///');
		$this->_assert_db_error('You have not selected a database type to connect to.', array(), FALSE);
	}

	// ------------------------------------------------------------------------

	public function test_db_dsn_missing_scheme_rejected_without_php_warning()
	{
		$this->_create_config_driver_files();

		$this->_assert_db_error('Invalid DB Connection String', '://host/db', FALSE);

		$db = DB('dbconfig://user@db.example:3307/dbname', FALSE);
		$this->assertSame('3307', $db->params['port']);
	}

	// ------------------------------------------------------------------------

	public function test_db_subdriver_reload()
	{
		$this->_create_config_driver_files();
		$this->ci_vfs_create(
			'dbconfig_sub_driver.php',
			"<?php\n",
			$this->ci_base_root,
			array('database', 'drivers', 'dbconfig', 'subdrivers')
		);

		$db = DB('dbconfig://user:pass@localhost/dbname?subdriver=sub', FALSE);
		$this->assertInstanceOf('CI_DB_dbconfig_sub_driver', $db);
		$this->assertTrue($db->initialized);
	}

	// ------------------------------------------------------------------------

	public function test_db_query_builder_disabled_alias_via_subprocess()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<'PHP'
$base = sys_get_temp_dir().'/ci_db_alias_'.uniqid();
$config_dir = $base.'/config/development';
mkdir($config_dir, 0777, TRUE);
$sqlite = $base.'/alias.sqlite';
$config = "<?php\n"
	."\$active_group = 'default';\n"
	."\$db = array('default' => array('dsn' => '', 'hostname' => 'localhost', 'username' => 'sqlite', "
	."'password' => 'sqlite', 'database' => ".var_export($sqlite, TRUE).", 'dbdriver' => 'sqlite3', "
	."'dbprefix' => '', 'pconnect' => FALSE, 'db_debug' => FALSE, 'cache_on' => FALSE, 'cachedir' => '', "
	."'char_set' => 'utf8', 'dbcollat' => '', 'swap_pre' => '', 'stricton' => FALSE));\n";
file_put_contents($config_dir.'/database.php', $config);
define('BASEPATH', __PROJECT_BASE__.'system/');
define('APPPATH', $base.'/');
define('ENVIRONMENT', 'development');
function log_message($level, $message) { return TRUE; }
require BASEPATH.'database/DB.php';
$db = DB('', FALSE);
echo get_parent_class('CI_DB').'|'.get_class($db).'|'.($db instanceof CI_DB ? 'yes' : 'no');
$db->close();
@unlink($sqlite);
@unlink($config_dir.'/database.php');
@rmdir($config_dir);
@rmdir($base.'/config');
@rmdir($base);
PHP;
		$script = str_replace('__PROJECT_BASE__', $project_base, $script);

		$result = $this->run_php_cli($script);
		$this->assertNotFalse($result);
		$this->assertSame(0, $result['exit_code']);
		$this->assertSame('CI_DB_driver|CI_DB_sqlite3_driver|yes', $result['output']);
	}

}
