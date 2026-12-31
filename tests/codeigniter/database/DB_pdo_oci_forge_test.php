<?php

if ( ! class_exists('CI_DB_forge', FALSE))
{
	require_once SYSTEM_PATH.'database/DB_forge.php';
}

require_once SYSTEM_PATH.'database/drivers/pdo/pdo_forge.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_oci_forge.php';

class DB_pdo_oci_forge_test_Fake_Db {

	public $db_debug = FALSE;
	public $dbprefix = '';
	public $dbcollat = '';
	public $database = '';
	public $version = '12.1.0';
	public $queries = array();
	public $query_result = TRUE;
	public $display_errors = array();

	public function version()
	{
		return $this->version;
	}

	public function query($sql)
	{
		$this->queries[] = $sql;
		return $this->query_result;
	}

	public function display_error($error = '')
	{
		$this->display_errors[] = $error;
		return 'display_error:'.$error;
	}

	public function escape($str)
	{
		if (is_array($str))
		{
			foreach ($str as $key => $value)
			{
				$str[$key] = $this->escape($value);
			}
			return $str;
		}

		if ($str === NULL)
		{
			return 'NULL';
		}

		return "'".str_replace("'", "''", (string) $str)."'";
	}

	public function escape_identifiers($item)
	{
		if (is_array($item))
		{
			foreach ($item as $key => $value)
			{
				$item[$key] = $this->escape_identifiers($value);
			}
			return $item;
		}

		return '"'.$item.'"';
	}
}

class DB_pdo_oci_forge_test_Forge extends CI_DB_pdo_oci_forge {

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}
}

class DB_pdo_oci_forge_test extends CI_TestCase {

	protected function _forge($version = '12.1.0')
	{
		$db = new DB_pdo_oci_forge_test_Fake_Db();
		$db->version = $version;
		return array(new DB_pdo_oci_forge_test_Forge($db), $db);
	}

	// --------------------------------------------------------------------

	public function test_add_column_emits_single_and_multiple_columns()
	{
		list($forge, $db) = $this->_forge();

		$this->assertTrue($forge->add_column('items', array(
			'note' => array('type' => 'VARCHAR2', 'constraint' => 50, 'null' => FALSE)
		)));
		$this->assertSame(
			array("ALTER TABLE \"items\" ADD \n\t\"note\" VARCHAR2(50) NOT NULL"),
			$db->queries
		);

		$db->queries = array();
		$this->assertTrue($forge->add_column('items', array(
			'title' => array('type' => 'VARCHAR2', 'constraint' => 20),
			'qty' => array('type' => 'NUMBER', 'constraint' => 5)
		)));
		$this->assertSame(
			array("ALTER TABLE \"items\" ADD (\n\t\"title\" VARCHAR2(20),\n\t\"qty\" NUMBER(5))"),
			$db->queries
		);
	}

	// --------------------------------------------------------------------

	public function test_modify_column_returns_all_statements_in_order()
	{
		list($forge, $db) = $this->_forge();

		$this->assertTrue($forge->modify_column('items', array(
			'title' => array(
				'name' => 'label',
				'type' => 'VARCHAR2',
				'constraint' => 80,
				'default' => 'untitled',
				'null' => FALSE,
				'comment' => 'hello'
			)
		)));

		$this->assertCount(3, $db->queries);
		$this->assertSame(
			"ALTER TABLE \"items\" MODIFY \n\t\"title\" VARCHAR2(80) DEFAULT 'untitled' NOT NULL",
			$db->queries[0]
		);
		$this->assertSame(
			'COMMENT ON COLUMN "items"."title" IS \'hello\'',
			$db->queries[1]
		);
		$this->assertSame(
			'ALTER TABLE "items" RENAME COLUMN "title" TO "label"',
			$db->queries[2]
		);
	}

	// --------------------------------------------------------------------

	public function test_modify_column_with_multiple_fields_has_no_conversion_warnings()
	{
		list($forge, $db) = $this->_forge();

		$result = $this->ci_call_without_php_errors(function () use ($forge)
		{
			return $forge->modify_column('items', array(
				'first' => array('type' => 'VARCHAR2', 'constraint' => 10),
				'second' => array('type' => 'NUMBER', 'constraint' => 5)
			));
		});

		$this->assertTrue($result);
		$this->assertCount(1, $db->queries);
		$this->assertStringContains(
			"ALTER TABLE \"items\" MODIFY (\n\t\"first\" VARCHAR2(10),\n\t\"second\" NUMBER(5))",
			$db->queries[0]
		);
	}

	// --------------------------------------------------------------------

	public function test_drop_column_uses_base_drop_sql()
	{
		list($forge, $db) = $this->_forge();

		$this->assertTrue($forge->drop_column('items', 'old_column'));
		$this->assertSame(
			array('ALTER TABLE "items" DROP COLUMN "old_column"'),
			$db->queries
		);
	}

	// --------------------------------------------------------------------

	public function test_type_mappings()
	{
		list($forge) = $this->_forge();
		$forge->add_field(array(
			'a' => array('type' => 'TINYINT'),
			'b' => array('type' => 'MEDIUMINT'),
			'c' => array('type' => 'INT'),
			'd' => array('type' => 'BIGINT'),
			'e' => array('type' => 'VARCHAR2', 'constraint' => 20)
		));

		$fields = $forge->process_fields(TRUE);
		$this->assertSame('"a" NUMBER NOT NULL', $forge->process_column($fields[0]));
		$this->assertSame('"b" NUMBER NOT NULL', $forge->process_column($fields[1]));
		$this->assertSame('"c" NUMBER NOT NULL', $forge->process_column($fields[2]));
		$this->assertSame('"d" NUMBER NOT NULL', $forge->process_column($fields[3]));
		$this->assertSame('"e" VARCHAR2(20) NOT NULL', $forge->process_column($fields[4]));
	}

	// --------------------------------------------------------------------

	public function test_auto_increment_identity_depends_on_oracle_version()
	{
		list($forge) = $this->_forge('12.1.0');
		$forge->add_field(array(
			'id' => array('type' => 'INT', 'auto_increment' => TRUE, 'null' => FALSE),
			'name' => array('type' => 'VARCHAR2', 'constraint' => 20)
		));
		$fields = $forge->process_fields(TRUE);
		$this->assertSame(
			'"id" NUMBER GENERATED ALWAYS AS IDENTITY NOT NULL',
			$forge->process_column($fields[0])
		);
		$this->assertSame('"name" VARCHAR2(20) NOT NULL', $forge->process_column($fields[1]));

		list($forge) = $this->_forge('11.2.0.4');
		$forge->add_field(array(
			'id' => array('type' => 'INT', 'auto_increment' => TRUE, 'null' => FALSE)
		));
		$fields = $forge->process_fields(TRUE);
		$this->assertSame('"id" NUMBER NOT NULL', $forge->process_column($fields[0]));
	}

	// --------------------------------------------------------------------

	public function test_create_and_drop_database_are_unsupported()
	{
		list($forge, $db) = $this->_forge();

		$this->assertFalse($forge->create_database('sample'));
		$this->assertFalse($forge->drop_database('sample'));
		$this->assertSame(array(), $db->queries);

		$db->db_debug = TRUE;
		$this->assertSame('display_error:db_unsupported_feature', $forge->create_database('sample'));
		$this->assertSame('display_error:db_unsupported_feature', $forge->drop_database('sample'));
		$this->assertSame(array('db_unsupported_feature', 'db_unsupported_feature'), $db->display_errors);
		$this->assertSame(array(), $db->queries);
	}

	// --------------------------------------------------------------------

	public function test_literal_add_and_modify_columns()
	{
		list($forge, $db) = $this->_forge();

		$this->assertTrue($forge->add_column('items', 'legacy TEXT'));
		$this->assertSame(
			array("ALTER TABLE \"items\" ADD \n\tlegacy TEXT"),
			$db->queries
		);

		$db->queries = array();
		$this->assertTrue($forge->modify_column('items', 'legacy TEXT'));
		$this->assertSame(
			array("ALTER TABLE \"items\" MODIFY \n\tlegacy TEXT"),
			$db->queries
		);
	}
}
