<?php

if ( ! class_exists('CI_DB', FALSE))
{
	class_exists('Mock_Database_DB_Driver');
}

require_once SYSTEM_PATH.'database/drivers/sqlsrv/sqlsrv_driver.php';

class DB_sqlsrv_driver_test_Driver extends CI_DB_sqlsrv_driver {

	public $sqlsrv_version = '5.11.1';

	protected function _sqlsrv_version()
	{
		return $this->sqlsrv_version;
	}
}

class DB_sqlsrv_driver_test_Result {

	public function result_object()
	{
		return array();
	}
}

class DB_sqlsrv_driver_test_Metadata_Driver extends CI_DB_sqlsrv_driver {

	public $queries = array();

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
		return new DB_sqlsrv_driver_test_Result();
	}
}

if ( ! function_exists('sqlsrv_connect'))
{
	$GLOBALS['db_sqlsrv_driver_test_stub'] = TRUE;

	function sqlsrv_connect($hostname, $options = array())
	{
		$GLOBALS['db_sqlsrv_driver_test_options'] = $options;
		return FALSE;
	}
}
else
{
	$GLOBALS['db_sqlsrv_driver_test_stub'] = FALSE;
}

class DB_sqlsrv_driver_test extends CI_TestCase {

	protected function _connect_options($version, $char_set = 'utf8')
	{
		$driver = new DB_sqlsrv_driver_test_Driver(array(
			'hostname' => 'localhost',
			'username' => 'user',
			'password' => 'pass',
			'database' => 'database',
			'char_set' => $char_set,
			'db_debug' => FALSE
		));
		$driver->sqlsrv_version = $version;

		$GLOBALS['db_sqlsrv_driver_test_options'] = NULL;
		$driver->db_connect();

		return $GLOBALS['db_sqlsrv_driver_test_options'];
	}

	// --------------------------------------------------------------------

	public function test_db_connect_enables_format_decimals_for_sqlsrv_5_6_or_newer()
	{
		if ( ! $GLOBALS['db_sqlsrv_driver_test_stub'])
		{
			$this->markTestSkipped('The SQLSRV extension is loaded, so connection options cannot be intercepted.');
		}

		$options = $this->_connect_options('5.6.0');
		$this->assertArrayHasKey('FormatDecimals', $options);
		$this->assertSame(1, $options['FormatDecimals']);

		$options = $this->_connect_options('5.11.1');
		$this->assertArrayHasKey('FormatDecimals', $options);
		$this->assertSame(1, $options['FormatDecimals']);
	}

	// --------------------------------------------------------------------

	public function test_db_connect_omits_format_decimals_for_older_sqlsrv_and_unknown_version()
	{
		if ( ! $GLOBALS['db_sqlsrv_driver_test_stub'])
		{
			$this->markTestSkipped('The SQLSRV extension is loaded, so connection options cannot be intercepted.');
		}

		$options = $this->_connect_options('5.5.9');
		$this->assertArrayNotHasKey('FormatDecimals', $options);

		$options = $this->_connect_options(FALSE);
		$this->assertArrayNotHasKey('FormatDecimals', $options);
	}

	// --------------------------------------------------------------------

	public function test_db_connect_normalizes_null_char_set_without_deprecation()
	{
		if ( ! $GLOBALS['db_sqlsrv_driver_test_stub'])
		{
			$this->markTestSkipped('The SQLSRV extension is loaded, so connection options cannot be intercepted.');
		}

		if ( ! defined('SQLSRV_ENC_CHAR'))
		{
			define('SQLSRV_ENC_CHAR', 'system-default');
		}

		$options = $this->_connect_options('5.11.1', NULL);
		$this->assertSame(SQLSRV_ENC_CHAR, $options['CharacterSet']);
	}

	// --------------------------------------------------------------------

	public function test_list_tables_prefix_uses_like_escape_properties()
	{
		$driver = new DB_sqlsrv_driver_test_Metadata_Driver(array(
			'dbdriver' => 'sqlsrv',
			'dbprefix' => 'ci_',
			'db_debug' => FALSE
		));

		$sql = $this->ci_call_without_php_errors(function () use ($driver)
		{
			return $driver->list_tables_sql(TRUE);
		});

		$this->assertStringContains("LIKE 'ci!_%'", $sql);
		$this->assertStringContains("ESCAPE '!'", $sql);
	}

	// --------------------------------------------------------------------

	public function test_null_table_metadata_is_normalized_without_deprecation()
	{
		$driver = new DB_sqlsrv_driver_test_Metadata_Driver(array(
			'dbdriver' => 'sqlsrv',
			'db_debug' => FALSE
		));

		$results = $this->ci_call_without_php_errors(function () use ($driver)
		{
			return array(
				$driver->list_columns_sql(NULL),
				$driver->field_data(NULL)
			);
		});

		$this->assertStringContains("UPPER(TABLE_NAME) = ''", $results[0]);
		$this->assertSame(array(), $results[1]);
		$this->assertCount(1, $driver->queries);
		$this->assertStringContains("UPPER(TABLE_NAME) = ''", $driver->queries[0]);
	}
}
