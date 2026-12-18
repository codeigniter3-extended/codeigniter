<?php

class DB_forge_test extends CI_TestCase {

	protected $forge;

	public function set_up()
	{
		Mock_Database_Schema_Skeleton::init(DB_DRIVER);
		$this->forge = Mock_Database_Schema_Skeleton::$forge;
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		Mock_Database_Schema_Skeleton::$db = NULL;
		Mock_Database_Schema_Skeleton::$forge = NULL;
		Mock_Database_Schema_Skeleton::$driver = NULL;
	}

	// --------------------------------------------------------------------

	protected function _invoke_attr_default(array $attributes, array $field = array())
	{
		$method = new ReflectionMethod($this->forge, '_attr_default');
		$method->setAccessible(TRUE);

		$args = array(&$attributes, &$field);
		$method->invokeArgs($this->forge, $args);

		return array($attributes, $field);
	}

	// --------------------------------------------------------------------

	public function test_attr_default_current_timestamp_whitelisted()
	{
		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'TIMESTAMP',
			'DEFAULT' => 'CURRENT_TIMESTAMP'
		));

		$this->assertSame(' DEFAULT CURRENT_TIMESTAMP', $field['default']);
		$this->assertArrayNotHasKey('NULL', $attributes);
	}

	// --------------------------------------------------------------------

	public function test_attr_default_date_time_synonyms_whitelisted()
	{
		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'DATETIME',
			'DEFAULT' => 'SYSTIMESTAMP'
		));
		$this->assertSame(' DEFAULT SYSTIMESTAMP', $field['default']);

		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'DATE',
			'DEFAULT' => 'CURRENT_DATE'
		));
		$this->assertSame(' DEFAULT CURRENT_DATE', $field['default']);

		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'TIME',
			'DEFAULT' => 'CURRENT_TIME'
		));
		$this->assertSame(' DEFAULT CURRENT_TIME', $field['default']);
	}

	// --------------------------------------------------------------------

	public function test_attr_default_non_date_field_is_escaped()
	{
		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'VARCHAR',
			'DEFAULT' => 'CURRENT_TIMESTAMP'
		));

		$this->assertSame(" DEFAULT 'CURRENT_TIMESTAMP'", $field['default']);
	}

	// --------------------------------------------------------------------

	public function test_attr_default_date_field_with_non_date_value_is_escaped()
	{
		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'TIMESTAMP',
			'DEFAULT' => 'plain value'
		));

		$this->assertSame(" DEFAULT 'plain value'", $field['default']);
	}

	// --------------------------------------------------------------------

	public function test_attr_default_null()
	{
		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'VARCHAR',
			'DEFAULT' => NULL
		));

		$this->assertSame(' DEFAULT NULL', $field['default']);
		$this->assertTrue($attributes['NULL']);
		$this->assertSame(' NULL', $field['null']);
	}

	// --------------------------------------------------------------------

	public function test_attr_default_without_default_key()
	{
		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'VARCHAR'
		), array('type' => 'VARCHAR'));

		$this->assertSame(array('type' => 'VARCHAR'), $field);
	}

	// --------------------------------------------------------------------

	public function test_attr_default_disabled()
	{
		$reflection = new ReflectionClass($this->forge);
		$default = $reflection->getProperty('_default');
		$default->setAccessible(TRUE);
		$original = $default->getValue($this->forge);

		try
		{
			$default->setValue($this->forge, FALSE);
			list($attributes, $field) = $this->_invoke_attr_default(array(
				'TYPE' => 'VARCHAR',
				'DEFAULT' => 'value'
			), array('type' => 'VARCHAR'));

			$this->assertSame(array('type' => 'VARCHAR'), $field);
		}
		catch (Exception $e)
		{
			$default->setValue($this->forge, $original);
			throw $e;
		}

		$default->setValue($this->forge, $original);
	}
}
