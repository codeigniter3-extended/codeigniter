<?php

class Escape_test extends CI_TestCase {

	/**
	 * @var object Database/Query Builder holder
	 */
	protected $db;

	public function set_up()
	{
		$this->db = Mock_Database_Schema_Skeleton::init(DB_DRIVER);

		Mock_Database_Schema_Skeleton::create_tables();
		Mock_Database_Schema_Skeleton::create_data();
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_escape_like_percent_sign()
	{
		// Escape the like string
		$string = $this->db->escape_like_str('\%foo');

		if (strpos(DB_DRIVER, 'mysql') !== FALSE)
		{
			$sql = "SELECT `value` FROM `misc` WHERE `key` LIKE '$string%' ESCAPE '!';";
		}
		else
		{
			$sql = 'SELECT "value" FROM "misc" WHERE "key" LIKE \''.$string.'%\' ESCAPE \'!\';';
		}

		$res = $this->db->query($sql)->result_array();

		// Check the result
		$this->assertCount(1, $res);
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_escape_like_backslash_sign()
	{
		// Escape the like string
		$string = $this->db->escape_like_str('\\');

		if (strpos(DB_DRIVER, 'mysql') !== FALSE)
		{
			$sql = "SELECT `value` FROM `misc` WHERE `key` LIKE '$string%' ESCAPE '!';";
		}
		else
		{
			$sql = 'SELECT "value" FROM "misc" WHERE "key" LIKE \''.$string.'%\' ESCAPE \'!\';';
		}

		$res = $this->db->query($sql)->result_array();

		// Check the result
		$this->assertCount(2, $res);
	}

	protected function _quote_identifier($value)
	{
		$prop = new ReflectionProperty($this->db, '_escape_char');
		if (PHP_VERSION_ID < 80100) { $prop->setAccessible(TRUE); }
		$escape = $prop->getValue($this->db);

		if (is_array($escape))
		{
			return $escape[0].$value.$escape[1];
		}

		return $escape.$value.$escape;
	}

	// --------------------------------------------------------------------

	public function test_escape_identifiers_split_argument()
	{
		$this->assertSame(
			$this->_quote_identifier('foo').'.'.$this->_quote_identifier('bar'),
			$this->db->escape_identifiers('foo.bar')
		);

		$this->assertSame(
			$this->_quote_identifier('foo').'.'.$this->_quote_identifier('bar'),
			$this->db->escape_identifiers('foo.bar', TRUE)
		);

		$this->assertSame(
			$this->_quote_identifier('foo.bar'),
			$this->db->escape_identifiers('foo.bar', FALSE)
		);

		$this->assertSame(
			$this->_quote_identifier('foo.bar.baz'),
			$this->db->escape_identifiers('foo.bar.baz', FALSE)
		);
	}

	// --------------------------------------------------------------------

	public function test_protect_identifiers_alias_with_dot()
	{
		$this->assertSame(
			$this->_quote_identifier('foo').' AS '.$this->_quote_identifier('bar.baz'),
			$this->db->protect_identifiers('foo AS bar.baz')
		);

		$this->assertSame(
			$this->_quote_identifier('foo').' '.$this->_quote_identifier('bar.baz'),
			$this->db->protect_identifiers('foo bar.baz')
		);
	}
}
