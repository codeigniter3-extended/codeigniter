<?php

class Group_test extends CI_TestCase {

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
	public function test_group_by()
	{
		$jobs = $this->db->select('name')
					->from('job')
					->group_by('name')
					->get()
					->result_array();

		$this->assertCount(4, $jobs);
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_having_by()
	{
		$jobs = $this->db->select('name')
					->from('job')
					->group_by('name')
					->having('SUM(id) > 2')
					->get()
					->result_array();

		$this->assertCount(2, $jobs);
	}

	// ------------------------------------------------------------------------

	public function test_or_having_by()
	{
		$jobs = $this->db->select('name')
					->from('job')
					->group_by('name')
					->having('SUM(id) > 6')
					->or_having('SUM(id) < 2')
					->get()
					->result_array();

		$this->assertCount(1, $jobs);
		$this->assertSame('Developer', $jobs[0]['name']);

		$escaped = $this->db->select('name')
					->from('job')
					->group_by('name')
					->having('name', 'Developer')
					->or_having('name', 'Musician')
					->order_by('name', 'asc')
					->get()
					->result_array();

		$this->assertCount(2, $escaped);
		$this->assertSame('Developer', $escaped[0]['name']);
		$this->assertSame('Musician', $escaped[1]['name']);
	}
}
