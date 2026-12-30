<?php

if ( ! class_exists('CI_DB', FALSE))
{
	class_exists('Mock_Database_DB_Driver');
}

if ( ! defined('OCI_COMMIT_ON_SUCCESS'))
{
	define('OCI_COMMIT_ON_SUCCESS', 32);
}

require_once SYSTEM_PATH.'database/drivers/pdo/pdo_driver.php';
require_once SYSTEM_PATH.'database/drivers/mysqli/mysqli_driver.php';
require_once SYSTEM_PATH.'database/drivers/cubrid/cubrid_driver.php';
require_once SYSTEM_PATH.'database/drivers/mssql/mssql_driver.php';
require_once SYSTEM_PATH.'database/drivers/oci8/oci8_driver.php';
require_once SYSTEM_PATH.'database/drivers/postgre/postgre_driver.php';
require_once SYSTEM_PATH.'database/drivers/sqlite3/sqlite3_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_ibm_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_informix_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_oci_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_pgsql_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_sqlsrv_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_dblib_driver.php';

if ( ! function_exists('cubrid_connect'))
{
	$GLOBALS['db_null_test_cubrid_stub'] = TRUE;

	function cubrid_connect($hostname, $port, $database, $username = NULL, $password = NULL)
	{
		$GLOBALS['db_null_test_cubrid_args'] = array($hostname, $port, $database, $username, $password);
		return FALSE;
	}
}
else
{
	$GLOBALS['db_null_test_cubrid_stub'] = FALSE;
}

if ( ! function_exists('cubrid_connect_with_url'))
{
	function cubrid_connect_with_url($url, $username = NULL, $password = NULL)
	{
		$GLOBALS['db_null_test_cubrid_url_args'] = array($url, $username, $password);
		return FALSE;
	}
}

if ( ! function_exists('cubrid_pconnect_with_url'))
{
	function cubrid_pconnect_with_url($url, $username = NULL, $password = NULL)
	{
		$GLOBALS['db_null_test_cubrid_purl_args'] = array($url, $username, $password);
		return FALSE;
	}
}

class DB_null_test_Mysqli_Conn {

	public $selected;
	public $charset;
	public $queries = array();
	public $pings = 0;
	public $query_result = TRUE;
	public $ping_result = TRUE;
	public $query_exception = FALSE;

	public function select_db($database)
	{
		$this->selected = $database;
		return TRUE;
	}

	public function set_charset($charset)
	{
		$this->charset = $charset;
		return TRUE;
	}

	public function query($sql)
	{
		$this->queries[] = $sql;
		if ($this->query_exception)
		{
			throw new Exception('Connection lost');
		}
		return $this->query_result;
	}

	public function ping()
	{
		$this->pings++;
		return $this->ping_result;
	}
}

class DB_null_test_Mysqli_Driver extends CI_DB_mysqli_driver {

	public function set_db_charset($charset)
	{
		return $this->_db_set_charset($charset);
	}
}

class DB_null_test_Result {

	public function result_object()
	{
		return array();
	}

	public function result_array()
	{
		return array();
	}
}

class DB_null_test_Postgre_Driver extends CI_DB_postgre_driver {

	public $queries = array();

	protected function _escape_str($str)
	{
		return str_replace("'", "''", (string) $str);
	}

	public function escape($str)
	{
		if (is_string($str) OR (is_object($str) && method_exists($str, '__toString')))
		{
			return "'".$this->escape_str($str)."'";
		}
		elseif (is_bool($str))
		{
			return ($str === FALSE) ? 0 : 1;
		}
		elseif ($str === NULL)
		{
			return 'NULL';
		}

		return $str;
	}

	public function build_dsn()
	{
		$this->_build_dsn();
	}

	public function list_columns_sql($table = '')
	{
		return $this->_list_columns($table);
	}

	public function query($sql, $binds = FALSE, $return_object = NULL)
	{
		$this->queries[] = $sql;
		return new DB_null_test_Result();
	}
}

class DB_null_test_Mssql_Driver extends CI_DB_mssql_driver {

	public $queries = array();

	protected function _escape_str($str)
	{
		return str_replace("'", "''", (string) $str);
	}

	public function list_columns_sql($table = '')
	{
		return $this->_list_columns($table);
	}

	public function query($sql, $binds = FALSE, $return_object = NULL)
	{
		$this->queries[] = $sql;
		return new DB_null_test_Result();
	}
}

class DB_null_test_Oci8_Driver extends CI_DB_oci8_driver {

	public $queries = array();

	protected function _escape_str($str)
	{
		return str_replace("'", "''", (string) $str);
	}

	public function list_columns_sql($table = '')
	{
		return $this->_list_columns($table);
	}

	public function query($sql, $binds = FALSE, $return_object = NULL)
	{
		$this->queries[] = $sql;
		return new DB_null_test_Result();
	}
}

class DB_null_test_Pdo_Ibm_Driver extends CI_DB_pdo_ibm_driver {

	public $queries = array();

	protected function _escape_str($str)
	{
		return str_replace("'", "''", (string) $str);
	}

	public function list_tables_sql($prefix_limit = FALSE)
	{
		return $this->_list_tables($prefix_limit);
	}

	public function list_columns_sql($table = '')
	{
		return $this->_list_columns($table);
	}

	public function query($sql, $binds = FALSE, $return_object = NULL)
	{
		$this->queries[] = $sql;
		return new DB_null_test_Result();
	}
}

class DB_null_test_Pdo_Informix_Driver extends CI_DB_pdo_informix_driver {

	public $queries = array();

	protected function _escape_str($str)
	{
		return str_replace("'", "''", (string) $str);
	}

	public function list_tables_sql($prefix_limit = FALSE)
	{
		return $this->_list_tables($prefix_limit);
	}

	public function list_columns_sql($table = '')
	{
		return $this->_list_columns($table);
	}

	public function query($sql, $binds = FALSE, $return_object = NULL)
	{
		$this->queries[] = $sql;
		return new DB_null_test_Result();
	}
}

class DB_null_test_Pdo_Oci_Driver extends CI_DB_pdo_oci_driver {

	public $queries = array();

	protected function _escape_str($str)
	{
		return str_replace("'", "''", (string) $str);
	}

	public function list_columns_sql($table = '')
	{
		return $this->_list_columns($table);
	}

	public function query($sql, $binds = FALSE, $return_object = NULL)
	{
		$this->queries[] = $sql;
		return new DB_null_test_Result();
	}
}

class DB_null_test_Pdo_Pgsql_Driver extends CI_DB_pdo_pgsql_driver {

	public $queries = array();

	protected function _escape_str($str)
	{
		return str_replace("'", "''", (string) $str);
	}

	public function list_columns_sql($table = '')
	{
		return $this->_list_columns($table);
	}

	public function query($sql, $binds = FALSE, $return_object = NULL)
	{
		$this->queries[] = $sql;
		return new DB_null_test_Result();
	}
}

class DB_null_test_Pdo_Sqlsrv_Driver extends CI_DB_pdo_sqlsrv_driver {

	public $queries = array();

	protected function _escape_str($str)
	{
		return str_replace("'", "''", (string) $str);
	}

	public function list_columns_sql($table = '')
	{
		return $this->_list_columns($table);
	}

	public function query($sql, $binds = FALSE, $return_object = NULL)
	{
		$this->queries[] = $sql;
		return new DB_null_test_Result();
	}
}

class DB_null_test_Pdo_Dblib_Driver extends CI_DB_pdo_dblib_driver {

	public $queries = array();

	protected function _escape_str($str)
	{
		return str_replace("'", "''", (string) $str);
	}

	public function list_columns_sql($table = '')
	{
		return $this->_list_columns($table);
	}

	public function query($sql, $binds = FALSE, $return_object = NULL)
	{
		$this->queries[] = $sql;
		return new DB_null_test_Result();
	}
}

class DB_driver_null_metadata_test extends CI_TestCase {

	public function test_cubrid_null_dsn_constructor_no_deprecation()
	{
		$driver = $this->ci_call_without_php_errors(function ()
		{
			return new CI_DB_cubrid_driver(array(
				'dbdriver' => 'cubrid',
				'dsn' => NULL,
				'hostname' => NULL,
				'database' => NULL,
				'username' => '',
				'password' => '',
				'db_debug' => FALSE
			));
		});

		$this->assertSame(33000, $driver->port);
	}

	// --------------------------------------------------------------------

	public function test_cubrid_dsn_ports_and_autocommit()
	{
		$driver = new CI_DB_cubrid_driver(array(
			'dbdriver' => 'cubrid',
			'dsn' => 'CUBRID:localhost:33000:demodb:dba::',
			'hostname' => '',
			'database' => '',
			'username' => '',
			'password' => '',
			'db_debug' => FALSE
		));
		$this->assertNull($driver->port);
		$this->assertTrue($driver->auto_commit);

		$driver = new CI_DB_cubrid_driver(array(
			'dbdriver' => 'cubrid',
			'dsn' => 'CUBRID:localhost:demodb:dba::?autocommit=off',
			'hostname' => '',
			'database' => '',
			'username' => '',
			'password' => '',
			'db_debug' => FALSE
		));
		$this->assertNull($driver->port);
		$this->assertFalse($driver->auto_commit);

		$driver = new CI_DB_cubrid_driver(array(
			'dbdriver' => 'cubrid',
			'dsn' => 'CUBRID:localhost:33000:demodb:dba::?autocommit=off',
			'hostname' => '',
			'database' => '',
			'username' => '',
			'password' => '',
			'db_debug' => FALSE
		));
		$this->assertFalse($driver->auto_commit);

		$driver = new CI_DB_cubrid_driver(array(
			'dbdriver' => 'cubrid',
			'dsn' => '',
			'hostname' => 'localhost',
			'port' => 33001,
			'database' => 'demodb',
			'username' => '',
			'password' => '',
			'db_debug' => FALSE
		));
		$this->assertSame(33001, $driver->port);
		$this->assertTrue($driver->auto_commit);
	}

	// --------------------------------------------------------------------

	public function test_cubrid_dsn_db_connect_uses_url_and_credentials()
	{
		if ( ! $GLOBALS['db_null_test_cubrid_stub'])
		{
			$this->markTestSkipped('The CUBRID extension is loaded, so connection calls cannot be intercepted.');
		}

		$dsn = 'CUBRID:localhost:33000:demodb:::';
		$driver = new CI_DB_cubrid_driver(array(
			'dbdriver' => 'cubrid',
			'dsn' => $dsn,
			'hostname' => '',
			'database' => '',
			'username' => '',
			'password' => '',
			'db_debug' => FALSE
		));

		$GLOBALS['db_null_test_cubrid_url_args'] = NULL;
		$result = $this->ci_call_without_php_errors(function () use ($driver)
		{
			return $driver->db_connect();
		});

		$this->assertFalse($result);
		$this->assertSame(array($dsn, NULL, NULL), $GLOBALS['db_null_test_cubrid_url_args']);

		$driver = new CI_DB_cubrid_driver(array(
			'dbdriver' => 'cubrid',
			'dsn' => $dsn,
			'hostname' => '',
			'database' => '',
			'username' => 'dba',
			'password' => 'secret',
			'db_debug' => FALSE
		));

		$GLOBALS['db_null_test_cubrid_url_args'] = NULL;
		$this->assertFalse($driver->db_connect());
		$this->assertSame(array($dsn, 'dba', 'secret'), $GLOBALS['db_null_test_cubrid_url_args']);

		$GLOBALS['db_null_test_cubrid_purl_args'] = NULL;
		$this->assertFalse($driver->db_connect(TRUE));
		$this->assertSame(array($dsn, 'dba', 'secret'), $GLOBALS['db_null_test_cubrid_purl_args']);

		unset($GLOBALS['db_null_test_cubrid_url_args'], $GLOBALS['db_null_test_cubrid_purl_args']);
	}

	// --------------------------------------------------------------------

	public function test_cubrid_null_dsn_db_connect_no_deprecation()
	{
		if ( ! $GLOBALS['db_null_test_cubrid_stub'])
		{
			$this->markTestSkipped('The CUBRID extension is loaded, so connection calls cannot be intercepted.');
		}

		$driver = new CI_DB_cubrid_driver(array(
			'dbdriver' => 'cubrid',
			'dsn' => NULL,
			'hostname' => NULL,
			'database' => NULL,
			'username' => '',
			'password' => '',
			'db_debug' => FALSE
		));

		$GLOBALS['db_null_test_cubrid_args'] = NULL;
		$result = $this->ci_call_without_php_errors(function () use ($driver)
		{
			return $driver->db_connect();
		});

		$this->assertFalse($result);
		$this->assertSame(array(NULL, 33000, NULL, NULL, NULL), $GLOBALS['db_null_test_cubrid_args']);
	}

	// --------------------------------------------------------------------

	public function test_oci8_null_configuration_and_metadata_no_deprecation()
	{
		$results = $this->ci_call_without_php_errors(function ()
		{
			$driver = new DB_null_test_Oci8_Driver(array(
				'dbdriver' => 'oci8',
				'dsn' => NULL,
				'hostname' => NULL,
				'database' => NULL,
				'port' => NULL,
				'username' => NULL,
				'password' => NULL,
				'db_debug' => FALSE
			));

			return array(
				$driver->dsn,
				$driver->database,
				$driver->list_columns_sql(NULL),
				$driver->field_data(NULL),
				$driver->queries
			);
		});

		$this->assertSame('', $results[0]);
		$this->assertSame('', $results[1]);
		$this->assertStringContains("UPPER(OWNER) = ''", $results[2]);
		$this->assertStringContains("UPPER(TABLE_NAME) = ''", $results[2]);
		$this->assertSame(array(), $results[3]);
		$this->assertCount(1, $results[4]);
		$this->assertStringContains("UPPER(OWNER) = ''", $results[4][0]);
		$this->assertStringContains("UPPER(TABLE_NAME) = ''", $results[4][0]);
	}

	// --------------------------------------------------------------------

	public function test_sqlite3_null_database_connect_no_deprecation()
	{
		if ( ! class_exists('SQLite3'))
		{
			$this->markTestSkipped('The SQLite3 extension is not available.');
		}

		$result = $this->ci_call_without_php_errors(function ()
		{
			$driver = new CI_DB_sqlite3_driver(array(
				'dbdriver' => 'sqlite3',
				'database' => NULL,
				'password' => NULL,
				'db_debug' => FALSE
			));

			return $driver->db_connect();
		});

		if (is_object($result))
		{
			$this->assertInstanceOf('SQLite3', $result);
			$result->close();
		}
		else
		{
			$this->assertFalse($result);
		}
	}

	// --------------------------------------------------------------------

	public function test_pdo_null_dsn_and_hostname_constructor_no_deprecation()
	{
		$driver = $this->ci_call_without_php_errors(function ()
		{
			return new CI_DB_pdo_driver(array(
				'dbdriver' => 'pdo',
				'dsn' => NULL,
				'hostname' => NULL,
				'subdriver' => NULL,
				'username' => NULL,
				'password' => NULL,
				'db_debug' => FALSE
			));
		});

		$this->assertNull($driver->dsn);
		$this->assertNull($driver->subdriver);
	}

	// --------------------------------------------------------------------

	public function test_pdo_null_dsn_db_connect_no_deprecation()
	{
		if ( ! class_exists('PDO'))
		{
			$this->markTestSkipped('The PDO extension is not available.');
		}

		$result = $this->ci_call_without_php_errors(function ()
		{
			$driver = new CI_DB_pdo_driver(array(
				'dbdriver' => 'pdo',
				'dsn' => NULL,
				'hostname' => NULL,
				'subdriver' => NULL,
				'username' => NULL,
				'password' => NULL,
				'db_debug' => FALSE
			));

			return $driver->db_connect();
		});

		$this->assertFalse($result);
	}

	// --------------------------------------------------------------------

	public function test_postgre_null_hostname_and_table_metadata_no_deprecation()
	{
		$results = $this->ci_call_without_php_errors(function ()
		{
			$driver = new DB_null_test_Postgre_Driver(array(
				'dbdriver' => 'postgre',
				'dsn' => '',
				'hostname' => NULL,
				'port' => NULL,
				'username' => '',
				'password' => NULL,
				'database' => '',
				'schema' => 'public',
				'db_debug' => FALSE
			));
			$driver->build_dsn();

			return array(
				$driver->dsn,
				$driver->list_columns_sql(NULL),
				$driver->field_data(NULL),
				$driver->queries
			);
		});

		$this->assertSame('host=', $results[0]);
		$this->assertStringContains("LOWER(\"table_name\") = ''", $results[1]);
		$this->assertSame(array(), $results[2]);
		$this->assertCount(1, $results[3]);
		$this->assertStringContains("LOWER(\"table_name\") = ''", $results[3][0]);
	}

	// --------------------------------------------------------------------

	public function test_mssql_null_table_metadata_no_deprecation()
	{
		$results = $this->ci_call_without_php_errors(function ()
		{
			$driver = new DB_null_test_Mssql_Driver(array(
				'dbdriver' => 'mssql',
				'port' => NULL,
				'db_debug' => FALSE
			));

			return array(
				$driver->list_columns_sql(NULL),
				$driver->field_data(NULL),
				$driver->queries
			);
		});

		$this->assertStringContains("UPPER(TABLE_NAME) = ''", $results[0]);
		$this->assertSame(array(), $results[1]);
		$this->assertCount(1, $results[2]);
		$this->assertStringContains("UPPER(TABLE_NAME) = ''", $results[2][0]);
	}

	// --------------------------------------------------------------------

	public function test_pdo_ibm_null_metadata_no_deprecation()
	{
		$results = $this->ci_call_without_php_errors(function ()
		{
			$driver = new DB_null_test_Pdo_Ibm_Driver(array(
				'dbdriver' => 'pdo',
				'dsn' => 'ibm:DSN=test',
				'database' => NULL,
				'dbprefix' => 'ci_',
				'db_debug' => FALSE
			));

			return array(
				$driver->list_tables_sql(TRUE),
				$driver->list_columns_sql(NULL),
				$driver->field_data(NULL),
				$driver->queries
			);
		});

		$this->assertStringContains("LOWER(\"tabschema\") = ''", $results[0]);
		$this->assertStringContains("LIKE 'ci!_%'", $results[0]);
		$this->assertStringContains("ESCAPE '!'", $results[0]);
		$this->assertStringContains("LOWER(\"tabschema\") = ''", $results[1]);
		$this->assertStringContains("LOWER(\"tabname\") = ''", $results[1]);
		$this->assertSame(array(), $results[2]);
		$this->assertCount(1, $results[3]);
		$this->assertStringContains("LOWER(\"tabschema\") = ''", $results[3][0]);
		$this->assertStringContains("LOWER(\"tabname\") = ''", $results[3][0]);
	}

	// --------------------------------------------------------------------

	public function test_pdo_informix_null_metadata_no_deprecation()
	{
		$results = $this->ci_call_without_php_errors(function ()
		{
			$driver = new DB_null_test_Pdo_Informix_Driver(array(
				'dbdriver' => 'pdo',
				'dsn' => 'informix:host=localhost;dbname=test',
				'username' => NULL,
				'dbprefix' => 'ci_',
				'db_debug' => FALSE
			));

			return array(
				$driver->list_tables_sql(TRUE),
				$driver->list_columns_sql(NULL),
				$driver->field_data(NULL),
				$driver->queries
			);
		});

		$this->assertStringContains("LOWER(\"owner\") = ''", $results[0]);
		$this->assertStringContains("LIKE 'ci!_%'", $results[0]);
		$this->assertStringContains("ESCAPE '!'", $results[0]);
		$this->assertStringContains("LOWER(\"systables\".\"owner\") = ''", $results[1]);
		$this->assertStringContains("LOWER(\"systables\".\"tabname\") = ''", $results[1]);
		$this->assertSame(array(), $results[2]);
		$this->assertCount(1, $results[3]);
		$this->assertStringContains("LOWER(\"systables\".\"owner\") = ''", $results[3][0]);
		$this->assertStringContains("LOWER(\"systables\".\"tabname\") = ''", $results[3][0]);
	}

	// --------------------------------------------------------------------

	public function test_pdo_oci_null_metadata_no_deprecation()
	{
		$results = $this->ci_call_without_php_errors(function ()
		{
			$driver = new DB_null_test_Pdo_Oci_Driver(array(
				'dbdriver' => 'pdo',
				'dsn' => 'oci:dbname=test',
				'username' => NULL,
				'db_debug' => FALSE
			));

			return array(
				$driver->list_columns_sql(NULL),
				$driver->field_data(NULL),
				$driver->queries
			);
		});

		$this->assertStringContains("UPPER(OWNER) = ''", $results[0]);
		$this->assertStringContains("UPPER(TABLE_NAME) = ''", $results[0]);
		$this->assertSame(array(), $results[1]);
		$this->assertCount(1, $results[2]);
		$this->assertStringContains("UPPER(OWNER) = ''", $results[2][0]);
		$this->assertStringContains("UPPER(TABLE_NAME) = ''", $results[2][0]);
	}

	// --------------------------------------------------------------------

	public function test_pdo_pgsql_null_table_metadata_no_deprecation()
	{
		$results = $this->ci_call_without_php_errors(function ()
		{
			$driver = new DB_null_test_Pdo_Pgsql_Driver(array(
				'dbdriver' => 'pdo',
				'dsn' => 'pgsql:host=localhost;dbname=test',
				'schema' => 'public',
				'db_debug' => FALSE
			));

			return array(
				$driver->list_columns_sql(NULL),
				$driver->field_data(NULL),
				$driver->queries
			);
		});

		$this->assertStringContains("WHERE \"table_schema\" = 'public' AND LOWER(\"table_name\") = ''", $results[0]);
		$this->assertSame(array(), $results[1]);
		$this->assertCount(1, $results[2]);
		$this->assertStringContains("AND LOWER(\"table_name\") = ''", $results[2][0]);
	}

	// --------------------------------------------------------------------

	public function test_pdo_sqlsrv_null_table_metadata_no_deprecation()
	{
		$results = $this->ci_call_without_php_errors(function ()
		{
			$driver = new DB_null_test_Pdo_Sqlsrv_Driver(array(
				'dbdriver' => 'pdo',
				'dsn' => 'sqlsrv:Server=localhost;Database=test',
				'db_debug' => FALSE
			));

			return array(
				$driver->list_columns_sql(NULL),
				$driver->field_data(NULL),
				$driver->queries
			);
		});

		$this->assertStringContains("UPPER(TABLE_NAME) = ''", $results[0]);
		$this->assertSame(array(), $results[1]);
		$this->assertCount(1, $results[2]);
		$this->assertStringContains("UPPER(TABLE_NAME) = ''", $results[2][0]);
	}

	// --------------------------------------------------------------------

	public function test_pdo_dblib_null_table_metadata_no_deprecation()
	{
		$results = $this->ci_call_without_php_errors(function ()
		{
			$driver = new DB_null_test_Pdo_Dblib_Driver(array(
				'dbdriver' => 'pdo',
				'dsn' => 'dblib:host=localhost;dbname=test',
				'char_set' => '',
				'db_debug' => FALSE
			));

			return array(
				$driver->list_columns_sql(NULL),
				$driver->field_data(NULL),
				$driver->queries
			);
		});

		$this->assertStringContains("UPPER(TABLE_NAME) = ''", $results[0]);
		$this->assertSame(array(), $results[1]);
		$this->assertCount(1, $results[2]);
		$this->assertStringContains("UPPER(TABLE_NAME) = ''", $results[2][0]);
	}

	// --------------------------------------------------------------------

	public function test_mysqli_null_database_and_charset_no_deprecation()
	{
		if ( ! extension_loaded('mysqli'))
		{
			$this->markTestSkipped('The mysqli extension is not available.');
		}

		$results = $this->ci_call_without_php_errors(function ()
		{
			$driver = new DB_null_test_Mysqli_Driver(array(
				'dbdriver' => 'mysqli',
				'hostname' => NULL,
				'database' => NULL,
				'username' => NULL,
				'password' => NULL,
				'db_debug' => FALSE
			));
			$conn = new DB_null_test_Mysqli_Conn();
			$driver->conn_id = $conn;

			return array(
				$driver->db_select(),
				$conn->selected,
				$driver->set_db_charset(NULL),
				$conn->charset
			);
		});

		$this->assertTrue($results[0]);
		$this->assertSame('', $results[1]);
		$this->assertTrue($results[2]);
		$this->assertSame('', $results[3]);
	}

	// --------------------------------------------------------------------

	public function test_mysqli_null_hostname_no_deprecation()
	{
		if ( ! extension_loaded('mysqli'))
		{
			$this->markTestSkipped('The mysqli extension is not available.');
		}

		$driver = new DB_null_test_Mysqli_Driver(array(
			'dbdriver' => 'mysqli',
			'hostname' => NULL,
			'database' => NULL,
			'username' => NULL,
			'password' => NULL,
			'port' => 1,
			'db_debug' => FALSE
		));

		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			if ($severity === E_DEPRECATED
				OR stripos($message, 'Passing null to parameter') !== FALSE
				OR stripos($message, 'array offset') !== FALSE
				OR stripos($message, 'Undefined offset') !== FALSE)
			{
				$errors[] = $severity.': '.$message;
			}
			return TRUE;
		});

		$result = $driver->db_connect();
		restore_error_handler();

		if (is_object($result))
		{
			$result->close();
		}

		$this->assertSame(array(), $errors);
		$this->assertTrue($result === FALSE OR is_object($result));
	}

	// --------------------------------------------------------------------

	public function test_mysqli_reconnect_avoids_deprecated_ping_on_php_84()
	{
		if ( ! extension_loaded('mysqli'))
		{
			$this->markTestSkipped('The mysqli extension is not available.');
		}

		$driver = new DB_null_test_Mysqli_Driver(array(
			'dbdriver' => 'mysqli',
			'db_debug' => FALSE
		));
		$conn = new DB_null_test_Mysqli_Conn();
		$driver->conn_id = $conn;

		$this->ci_call_without_php_errors(function () use ($driver)
		{
			$driver->reconnect();
		});

		$this->assertSame($conn, $driver->conn_id);
		if (PHP_VERSION_ID >= 80400)
		{
			$this->assertSame(array('SELECT 1'), $conn->queries);
			$this->assertSame(0, $conn->pings);
		}
		else
		{
			$this->assertSame(array(), $conn->queries);
			$this->assertSame(1, $conn->pings);
		}

		$failed = new DB_null_test_Mysqli_Conn();
		if (PHP_VERSION_ID >= 80400)
		{
			$failed->query_result = FALSE;
		}
		else
		{
			$failed->ping_result = FALSE;
		}
		$driver->conn_id = $failed;
		$this->ci_call_without_php_errors(function () use ($driver)
		{
			$driver->reconnect();
		});
		$this->assertFalse($driver->conn_id);

		if (PHP_VERSION_ID >= 80400)
		{
			$thrown = new DB_null_test_Mysqli_Conn();
			$thrown->query_exception = TRUE;
			$driver->conn_id = $thrown;
			$this->ci_call_without_php_errors(function () use ($driver)
			{
				$driver->reconnect();
			});
			$this->assertFalse($driver->conn_id);
		}
	}
}
