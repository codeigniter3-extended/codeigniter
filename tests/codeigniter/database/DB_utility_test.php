<?php

require_once SYSTEM_PATH.'database/DB_utility.php';

class DB_utility_test_BackupUtility extends CI_DB_utility {

	public $last_params = array();

	protected function _backup($params = array())
	{
		$this->last_params = $params;
		return 'backup-body';
	}
}

class DB_utility_test_Zip {

	public $data = array();

	public function add_data($filename, $data)
	{
		$this->data[$filename] = $data;
	}

	public function get_zip()
	{
		return $this->data;
	}
}

class DB_utility_test_Loader {

	public function library($name)
	{
		$ci =& get_instance();
		$ci->zip = new DB_utility_test_Zip();
		return $this;
	}
}

class DB_utility_test_StubDb {

	public function display_error($error = '')
	{
		return 'display_error:'.$error;
	}
}

class DB_utility_test_Query {

	public $rows = array();

	public function __construct($rows)
	{
		$this->rows = $rows;
	}

	public function result_array()
	{
		return $this->rows;
	}
}

class DB_utility_test_FieldlessQuery {

	public function list_fields()
	{
		return FALSE;
	}

	public function unbuffered_row($type = 'object')
	{
		return FALSE;
	}
}

class DB_utility_test_LiveDb {

	public $data_cache = array();
	public $db_debug = FALSE;
	public $database = 'test_db';
	public $queries = array();
	public $query_result = FALSE;
	public $query_results = array();
	public $tables = array();
	public $display_errors = array();

	public function query($sql)
	{
		$this->queries[] = $sql;
		if (count($this->query_results) > 0)
		{
			return array_shift($this->query_results);
		}

		return $this->query_result;
	}

	public function escape_identifiers($item)
	{
		return '"'.$item.'"';
	}

	public function list_tables()
	{
		return $this->tables;
	}

	public function display_error($error = '')
	{
		$this->display_errors[] = $error;
		return 'display_error:'.$error;
	}
}

class DB_utility_test_LiveUtility extends DB_utility_test_BackupUtility {

	public function set_property($name, $value)
	{
		$this->$name = $value;
	}
}

class DB_utility_test extends CI_TestCase {

	/**
	 * @var object Database/Query Builder holder
	 */
	protected $db;

	/**
	 * @var object Driver utility holder
	 */
	protected $utility;

	public function set_up()
	{
		$this->db = Mock_Database_Schema_Skeleton::init(DB_DRIVER);

		Mock_Database_Schema_Skeleton::create_tables();
		Mock_Database_Schema_Skeleton::create_data();

		require_once SYSTEM_PATH.'database/DB_utility.php';
		$class = 'CI_DB_'.$this->db->dbdriver.'_utility';
		$this->utility = new $class($this->db);
	}

	// ------------------------------------------------------------------------

	public function tear_down()
	{
		if (Mock_Database_Schema_Skeleton::$db)
		{
			Mock_Database_Schema_Skeleton::$db->close();
		}
		Mock_Database_Schema_Skeleton::$db = NULL;
		Mock_Database_Schema_Skeleton::$forge = NULL;
		Mock_Database_Schema_Skeleton::$driver = NULL;
	}

	// ------------------------------------------------------------------------

	public function test_csv_from_result()
	{
		$query = $this->db->select('id, name')->from('job')->order_by('id', 'asc')->get();

		$expected = "\"id\",\"name\"\n"
			."\"1\",\"Developer\"\n"
			."\"2\",\"Politician\"\n"
			."\"3\",\"Accountant\"\n"
			."\"4\",\"Musician\"\n";

		$this->assertSame($expected, $this->utility->csv_from_result($query));
	}

	// ------------------------------------------------------------------------

	public function test_csv_from_result_custom_format()
	{
		$query = $this->db->select('id')->where('id', 1)->get('job');

		$this->assertSame(
			"'id'\r\n'1'\r\n",
			$this->utility->csv_from_result($query, ';', "\r\n", "'")
		);
	}

	// ------------------------------------------------------------------------

	public function test_csv_from_result_rejects_invalid_result()
	{
		$this->setExpectedException('RuntimeException', 'CI Error: You must submit a valid result object');

		$this->utility->csv_from_result('not a result object');
	}

	// ------------------------------------------------------------------------

	public function test_csv_from_result_handles_non_array_list_fields()
	{
		$utility = new DB_utility_test_BackupUtility($this->db);
		$result = $this->ci_call_without_php_errors(function () use ($utility)
		{
			return $utility->csv_from_result(new DB_utility_test_FieldlessQuery());
		});

		$this->assertSame("\n", $result);
	}

	// ------------------------------------------------------------------------

	public function test_xml_from_result_default_and_custom_params()
	{
		$query = $this->db->select('id, name')->from('job')->where('id', 1)->get();

		$this->ci_instance_var('load', $this);

		$xml = $this->utility->xml_from_result($query, array(
			'root' => 'jobs',
			'element' => 'job',
			'tab' => '  ',
			'newline' => "\r\n"
		));

		$this->assertSame(
			"<jobs>\r\n"
			."  <job>\r\n"
			."    <id>1</id>\r\n"
			."    <name>Developer</name>\r\n"
			."  </job>\r\n"
			."</jobs>\r\n",
			$xml
		);

		$query = $this->db->select('id')->from('job')->where('id', 2)->get();
		$default_xml = $this->utility->xml_from_result($query);
		$this->assertSame(
			"<root>\n"
			."\t<element>\n"
			."\t\t<id>2</id>\n"
			."\t</element>\n"
			."</root>\n",
			$default_xml
		);

		$this->ci_instance()->load = NULL;
	}

	// ------------------------------------------------------------------------

	public function test_xml_from_result_rejects_invalid_result()
	{
		$this->setExpectedException('RuntimeException', 'CI Error: You must submit a valid result object');

		$this->utility->xml_from_result('not a result object');
	}

	// ------------------------------------------------------------------------

	public function test_list_databases_cache_and_database_exists()
	{
		$this->db->data_cache['db_names'] = array('alpha_db', 'beta_db');

		$this->assertSame(array('alpha_db', 'beta_db'), $this->utility->list_databases());
		$this->assertTrue($this->utility->database_exists('alpha_db'));
		$this->assertTrue($this->utility->database_exists('beta_db'));
		$this->assertFalse($this->utility->database_exists('missing_db'));
	}

	// ------------------------------------------------------------------------

	public function test_list_databases_live_and_unsupported()
	{
		if (in_array(DB_DRIVER, array('mysql', 'mysqli', 'pgsql'), TRUE))
		{
			$databases = $this->utility->list_databases();
			$this->assertTrue(is_array($databases));
			$this->assertTrue(in_array($this->db->database, $databases, TRUE));
			$this->assertSame($databases, $this->db->data_cache['db_names']);
			$this->assertTrue($this->utility->database_exists($this->db->database));
		}
		else
		{
			$this->assertFalse($this->utility->list_databases());
			$this->assertFalse($this->utility->database_exists($this->db->database));
		}
	}

	// ------------------------------------------------------------------------

	public function test_optimize_and_repair_table_paths()
	{
		if (DB_DRIVER === 'mysql' OR DB_DRIVER === 'mysqli')
		{
			$optimized = $this->utility->optimize_table('job');
			$this->assertTrue(is_array($optimized));

			$repaired = $this->utility->repair_table('job');
			$this->assertTrue(is_array($repaired));

			$database = $this->utility->optimize_database();
			$this->assertTrue(is_array($database));
			$this->assertArrayHasKey('job', $database);
		}
		elseif (DB_DRIVER === 'pgsql')
		{
			// REINDEX is classified as a write statement, so optimize_database()
			// propagates the boolean query() result.
			$this->assertTrue($this->utility->optimize_database());
			$this->assertFalse($this->utility->repair_table('job'));
		}
		else
		{
			$this->assertFalse($this->utility->optimize_table('job'));
			$this->assertFalse($this->utility->optimize_database());
			$this->assertFalse($this->utility->repair_table('job'));
		}
	}

	// ------------------------------------------------------------------------

	public function test_backup_text_defaults_and_invalid_format()
	{
		$utility = new DB_utility_test_BackupUtility($this->db);

		$result = $utility->backup(array(
			'tables' => array('job'),
			'format' => 'txt'
		));

		$this->assertSame('backup-body', $result);
		$this->assertSame(array(
			'tables' => array('job'),
			'ignore' => array(),
			'filename' => '',
			'format' => 'txt',
			'add_drop' => TRUE,
			'add_insert' => TRUE,
			'newline' => "\n",
			'foreign_key_checks' => TRUE
		), $utility->last_params);

		$result = $utility->backup(array(
			'tables' => array('job'),
			'format' => 'unsupported'
		));

		$this->assertSame('backup-body', $result);
		$this->assertSame('txt', $utility->last_params['format']);

		$result = $utility->backup(array(
			'tables' => array('job'),
			'ignore' => array('user'),
			'filename' => 'custom.sql',
			'format' => 'txt',
			'add_drop' => FALSE,
			'add_insert' => FALSE,
			'newline' => "\r\n",
			'foreign_key_checks' => FALSE
		));

		$this->assertSame('backup-body', $result);
		$this->assertSame(array(
			'tables' => array('job'),
			'ignore' => array('user'),
			'filename' => 'custom.sql',
			'format' => 'txt',
			'add_drop' => FALSE,
			'add_insert' => FALSE,
			'newline' => "\r\n",
			'foreign_key_checks' => FALSE
		), $utility->last_params);
	}

	// ------------------------------------------------------------------------

	public function test_backup_with_string_table_shortcut()
	{
		$utility = new DB_utility_test_BackupUtility($this->db);

		$result = $utility->backup('job');

		$this->assertSame(array('job'), $utility->last_params['tables']);
		if (function_exists('gzencode'))
		{
			$this->assertSame('gzip', $utility->last_params['format']);
			$this->assertSame(gzencode('backup-body'), $result);
		}
		else
		{
			$this->assertSame('txt', $utility->last_params['format']);
			$this->assertSame('backup-body', $result);
		}

		$result = $utility->backup(array('tables' => 'job', 'format' => 'txt'));
		$this->assertSame(array('job'), $utility->last_params['tables']);
		$this->assertSame('backup-body', $result);

		$result = $utility->backup(array('tables' => '', 'format' => 'txt'));
		$this->assertTrue(in_array('job', $utility->last_params['tables'], TRUE));
		$this->assertSame('backup-body', $result);
	}

	// ------------------------------------------------------------------------

	public function test_backup_null_params_and_null_tables_no_type_error()
	{
		$utility = new DB_utility_test_BackupUtility($this->db);

		$results = $this->ci_call_without_php_errors(function () use ($utility)
		{
			$null_result = $utility->backup(NULL);
			$null_params = $utility->last_params;
			$table_result = $utility->backup(array('tables' => NULL, 'format' => 'txt'));
			$table_params = $utility->last_params;
			return array($null_result, $null_params, $table_result, $table_params);
		});

		if (function_exists('gzencode'))
		{
			$this->assertSame(gzencode('backup-body'), $results[0]);
			$this->assertSame('gzip', $results[1]['format']);
		}
		else
		{
			$this->assertSame('backup-body', $results[0]);
			$this->assertSame('txt', $results[1]['format']);
		}
		$this->assertTrue(in_array('job', $results[1]['tables'], TRUE));
		$this->assertSame('backup-body', $results[2]);
		$this->assertSame('txt', $results[3]['format']);
		$this->assertTrue(in_array('job', $results[3]['tables'], TRUE));
	}

	// ------------------------------------------------------------------------

	public function test_backup_uses_list_tables_when_no_tables_given()
	{
		$utility = new DB_utility_test_BackupUtility($this->db);
		$result = $utility->backup(array('format' => 'txt'));

		$this->assertSame('backup-body', $result);
		$this->assertTrue(is_array($utility->last_params['tables']));
		$this->assertTrue(in_array('job', $utility->last_params['tables'], TRUE));
	}

	// ------------------------------------------------------------------------

	public function test_backup_handles_failed_list_tables_and_non_array_tables()
	{
		$db = new DB_utility_test_LiveDb();
		$db->tables = FALSE;
		$utility = new DB_utility_test_BackupUtility($db);

		$results = $this->ci_call_without_php_errors(function () use ($utility)
		{
			$result = $utility->backup(array('format' => 'txt'));
			$params = $utility->last_params;
			$scalar_result = $utility->backup(array('tables' => 123, 'format' => 'txt'));
			$scalar_params = $utility->last_params;
			return array($result, $params, $scalar_result, $scalar_params);
		});

		$this->assertSame('backup-body', $results[0]);
		$this->assertSame(array(), $results[1]['tables']);
		$this->assertSame('backup-body', $results[2]);
		$this->assertSame(array(), $results[3]['tables']);
	}

	// ------------------------------------------------------------------------

	public function test_backup_gzip_format()
	{
		$utility = new DB_utility_test_BackupUtility($this->db);
		$result = $utility->backup(array(
			'tables' => array('job'),
			'format' => 'gzip'
		));

		if (function_exists('gzencode'))
		{
			$this->assertSame('gzip', $utility->last_params['format']);
			$this->assertSame(gzencode('backup-body'), $result);
		}
		else
		{
			$this->assertSame('txt', $utility->last_params['format']);
			$this->assertSame('backup-body', $result);
		}
	}

	// ------------------------------------------------------------------------

	public function test_backup_zip_format_and_filename_normalization()
	{
		if ( ! function_exists('gzcompress'))
		{
			$this->markTestSkipped('zlib extension is required to test zip backups.');
		}

		$this->ci_instance_var('load', new DB_utility_test_Loader());
		$utility = new DB_utility_test_BackupUtility($this->db);

		$result = $utility->backup(array(
			'tables' => array('job'),
			'format' => 'zip',
			'filename' => 'backup'
		));
		$this->assertSame(array('backup.sql' => 'backup-body'), $result);

		$result = $utility->backup(array(
			'tables' => array('job'),
			'format' => 'zip',
			'filename' => 'backup.zip'
		));
		$this->assertSame(array('backup.sql' => 'backup-body'), $result);

		$result = $utility->backup(array(
			'tables' => array('job'),
			'format' => 'zip'
		));
		$keys = array_keys($result);
		$this->assertCount(1, $keys);
		$this->assertTrue(strpos($keys[0], 'job') === 0);
		$this->assertTrue(substr($keys[0], -4) === '.sql');

		$result = $utility->backup(array(
			'tables' => array('job', 'user'),
			'format' => 'zip'
		));
		$keys = array_keys($result);
		$this->assertCount(1, $keys);
		$this->assertTrue(strpos($keys[0], $this->db->database) === 0);
		$this->assertTrue(substr($keys[0], -4) === '.sql');
	}

	// ------------------------------------------------------------------------

	public function test_driver_backup_unsupported_and_empty_params()
	{
		if (DB_DRIVER === 'mysql' OR DB_DRIVER === 'mysqli')
		{
			$method = new ReflectionMethod($this->utility, '_backup');
			if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }
			$this->assertFalse($method->invoke($this->utility, array()));
		}
		else
		{
			$stub = new DB_utility_test_StubDb();
			$class = get_class($this->utility);
			$utility = new $class($stub);

			$this->assertSame(
				'display_error:db_unsupported_feature',
				$utility->backup(array('format' => 'txt', 'tables' => array('job')))
			);
		}
	}
	// ------------------------------------------------------------------------

	public function test_live_list_optimize_and_repair_branches_with_stub()
	{
		$db = new DB_utility_test_LiveDb();
		$db->query_result = new DB_utility_test_Query(array(
			array('Database' => 'test_db'),
			array('Database' => 'other_db')
		));
		$utility = new DB_utility_test_LiveUtility($db);
		$utility->set_property('_list_databases', 'SHOW DATABASES');
		$this->assertSame(array('test_db', 'other_db'), $utility->list_databases());
		$this->assertSame(array('test_db', 'other_db'), $db->data_cache['db_names']);
		$this->assertTrue($utility->database_exists('other_db'));

		$db = new DB_utility_test_LiveDb();
		$db->query_result = FALSE;
		$utility = new DB_utility_test_LiveUtility($db);
		$utility->set_property('_list_databases', 'SHOW DATABASES');
		$this->assertSame(array(), $utility->list_databases());
		$this->assertSame(array(), $db->data_cache['db_names']);

		$db = new DB_utility_test_LiveDb();
		$utility = new DB_utility_test_LiveUtility($db);
		$utility->set_property('_optimize_table', 'OPTIMIZE TABLE %s');
		$table_result = array(array('Table' => 'test_db.job', 'Msg_type' => 'status', 'Msg_text' => 'OK'));
		$db->query_result = new DB_utility_test_Query($table_result);
		$this->assertSame($table_result[0], $utility->optimize_table('job'));

		$db->query_result = FALSE;
		$this->assertFalse($utility->optimize_table('job'));

		$db->query_results = array(
			new DB_utility_test_Query(array(array('Table' => 'test_db.job', 'Op' => 'optimize', 'Msg_type' => 'status', 'Msg_text' => 'OK'))),
			new DB_utility_test_Query(array(array('Table' => 'other.job', 'Op' => 'optimize', 'Msg_type' => 'status', 'Msg_text' => 'OK')))
		);
		$db->tables = array('job', 'user');
		$this->assertSame(
			array(
				'job' => array('Op' => 'optimize', 'Msg_type' => 'status', 'Msg_text' => 'OK'),
				'other.job' => array('Op' => 'optimize', 'Msg_type' => 'status', 'Msg_text' => 'OK')
			),
			$utility->optimize_database()
		);

		$db->query_result = FALSE;
		$db->tables = array('job');
		$this->assertFalse($utility->optimize_database());

		$db->tables = FALSE;
		$this->assertFalse($utility->optimize_database());

		$db->tables = array('job');
		$db->query_results = array(
			new DB_utility_test_Query(array()),
			new DB_utility_test_Query(array(array()))
		);
		$db->tables = array('job', 'user');
		$this->assertSame(array(), $this->ci_call_without_php_errors(function () use ($utility)
		{
			return $utility->optimize_database();
		}));
		$db->query_result = FALSE;

		$utility->set_property('_repair_table', 'REPAIR TABLE %s');
		$repair_result = array(array('Table' => 'test_db.job', 'Msg_type' => 'status', 'Msg_text' => 'OK'));
		$db->query_result = new DB_utility_test_Query($repair_result);
		$this->assertSame($repair_result[0], $utility->repair_table('job'));

		$db->query_result = FALSE;
		$this->assertFalse($utility->repair_table('job'));

		$db->db_debug = TRUE;
		$disabled = new DB_utility_test_LiveUtility($db);
		$this->assertSame('display_error:db_unsupported_feature', $disabled->list_databases());
		$this->assertSame('display_error:db_unsupported_feature', $disabled->optimize_table('job'));
		$this->assertSame('display_error:db_unsupported_feature', $disabled->optimize_database());
		$this->assertSame('display_error:db_unsupported_feature', $disabled->repair_table('job'));
	}

	// ------------------------------------------------------------------------

	public function test_backup_unsupported_compression_branches_via_subprocess()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<'PHP'
define('BASEPATH', __PROJECT_BASE__.'system/');
define('APPPATH', __PROJECT_BASE__.'application/');
function log_message($level, $message) { return TRUE; }
require BASEPATH.'database/DB_utility.php';
class DB_utility_cli_Db {
	public $db_debug = FALSE;
	public function __construct($debug) { $this->db_debug = $debug; }
	public function display_error($error = '') { return 'display_error:'.$error; }
}
class DB_utility_cli_Utility extends CI_DB_utility {
	protected function _backup($params = array()) { return 'backup-body'; }
}
$db = new DB_utility_cli_Db($argv[1] === 'debug');
$utility = new DB_utility_cli_Utility($db);
echo $utility->backup(array('tables' => array('job'), 'format' => 'gzip'));
PHP;
		$script = str_replace('__PROJECT_BASE__', $project_base, $script);
		$ini = array('disable_functions' => 'gzencode,gzcompress');

		$debug = $this->run_php_cli($script, array('debug'), $ini);
		$this->assertNotFalse($debug);
		$this->assertSame(0, $debug['exit_code']);
		$this->assertSame('display_error:db_unsupported_compression', $debug['output']);

		$fallback = $this->run_php_cli($script, array('plain'), $ini);
		$this->assertNotFalse($fallback);
		$this->assertSame(0, $fallback['exit_code']);
		$this->assertSame('backup-body', $fallback['output']);
	}

	// ------------------------------------------------------------------------

	public function test_postgre_utility_backup_is_unsupported()
	{
		require_once SYSTEM_PATH.'database/drivers/postgre/postgre_utility.php';

		$db = new DB_utility_test_LiveDb();
		$db->db_debug = TRUE;
		$utility = new CI_DB_postgre_utility($db);

		$this->assertSame(
			'display_error:db_unsupported_feature',
			$utility->backup(array(
				'tables' => array('job'),
				'format' => 'txt'
			))
		);
	}

}
