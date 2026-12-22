<?php

class Limit_test extends CI_TestCase {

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
	public function test_limit()
	{
		$jobs = $this->db->limit(2)
		                      ->get('job')
		                      ->result_array();

		$this->assertCount(2, $jobs);
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_limit_and_offset()
	{
		$jobs = $this->db->limit(2, 2)
		                      ->get('job')
		                      ->result_array();

		$this->assertCount(2, $jobs);
		$this->assertEquals('Accountant', $jobs[0]['name']);
		$this->assertEquals('Musician', $jobs[1]['name']);
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_offset_method()
	{
		$jobs = $this->db->order_by('id', 'asc')
		                      ->limit(1)
		                      ->offset(2)
		                      ->get('job')
		                      ->result_array();

		$this->assertCount(1, $jobs);
		$this->assertEquals('3', $jobs[0]['id']);
		$this->assertEquals('Accountant', $jobs[0]['name']);
	}

}
