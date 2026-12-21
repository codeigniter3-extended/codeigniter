<?php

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
}
