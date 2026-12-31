<?php

if ( ! class_exists('CI_DB', FALSE))
{
	class_exists('Mock_Database_DB_Driver');
}

require_once SYSTEM_PATH.'database/drivers/pdo/pdo_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_mysql_driver.php';

class DB_pdo_mysql_driver_test_Driver extends CI_DB_pdo_mysql_driver {

	public function mysql_attr($name)
	{
		return $this->_mysql_attr($name);
	}
}

class DB_pdo_mysql_driver_test extends CI_TestCase {

	protected function _expected_attr($name)
	{
		if (class_exists('Pdo\\Mysql', FALSE))
		{
			$constant = 'Pdo\\Mysql::'.$name;
		}
		else
		{
			$constant = 'PDO::MYSQL_'.$name;
		}

		return defined($constant) ? constant($constant) : NULL;
	}

	protected function _driver()
	{
		return new DB_pdo_mysql_driver_test_Driver(array(
			'dsn' => 'mysql:unix_socket=/nonexistent/ci3_pdo_mysql_test.sock;dbname=ci_test',
			'stricton' => TRUE,
			'compress' => TRUE,
			'encrypt' => array(
				'ssl_key' => 'key',
				'ssl_cert' => 'cert',
				'ssl_ca' => 'ca',
				'ssl_capath' => 'capath',
				'ssl_cipher' => 'cipher',
				'ssl_verify' => TRUE
			),
			'db_debug' => FALSE
		));
	}

	public function test_mysql_attr_prefers_pdo_mysql_class_constants()
	{
		$driver = $this->_driver();
		$names = array(
			'ATTR_INIT_COMMAND',
			'ATTR_COMPRESS',
			'ATTR_SSL_KEY',
			'ATTR_SSL_CERT',
			'ATTR_SSL_CA',
			'ATTR_SSL_CAPATH',
			'ATTR_SSL_CIPHER',
			'ATTR_SSL_VERIFY_SERVER_CERT',
			'ATTR_UNKNOWN'
		);

		$actual = $this->ci_call_without_php_errors(function () use ($driver, $names)
		{
			$values = array();
			foreach ($names as $name)
			{
				$values[$name] = $driver->mysql_attr($name);
			}
			return $values;
		});

		foreach ($names as $name)
		{
			$this->assertSame($this->_expected_attr($name), $actual[$name], $name);
		}
	}

	public function test_db_connect_uses_mysql_attributes_without_deprecation()
	{
		$driver = $this->_driver();
		$connected = $this->ci_call_without_php_errors(function () use ($driver)
		{
			// PHP 5.x emits a warning when the PDO connection fails.
			return (PHP_VERSION_ID < 70000)
				? @$driver->db_connect()
				: $driver->db_connect();
		});

		$this->assertFalse($connected);
		$this->assertArrayHasKey(PDO::ATTR_ERRMODE, $driver->options);

		$attr_init_command = $this->_expected_attr('ATTR_INIT_COMMAND');
		if ($attr_init_command !== NULL)
		{
			$this->assertArrayHasKey($attr_init_command, $driver->options);
			$this->assertStringContains('SET SESSION sql_mode = ', $driver->options[$attr_init_command]);
		}

		$attr_compress = $this->_expected_attr('ATTR_COMPRESS');
		if ($attr_compress !== NULL)
		{
			$this->assertArrayHasKey($attr_compress, $driver->options);
			$this->assertEquals(TRUE, $driver->options[$attr_compress]);
		}

		$ssl_attrs = array(
			'ATTR_SSL_KEY' => 'key',
			'ATTR_SSL_CERT' => 'cert',
			'ATTR_SSL_CA' => 'ca',
			'ATTR_SSL_CAPATH' => 'capath',
			'ATTR_SSL_CIPHER' => 'cipher',
			'ATTR_SSL_VERIFY_SERVER_CERT' => TRUE
		);

		foreach ($ssl_attrs as $name => $expected)
		{
			$attr = $this->_expected_attr($name);
			if ($attr !== NULL)
			{
				$this->assertArrayHasKey($attr, $driver->options, $name);
				$this->assertSame($expected, $driver->options[$attr], $name);
			}
		}

		foreach ($driver->options as $key => $value)
		{
			$this->assertTrue(is_int($key));
		}
	}
}
