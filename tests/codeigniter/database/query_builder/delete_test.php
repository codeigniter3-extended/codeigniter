<?php

class Delete_test extends CI_TestCase {

	/**
	 * @var object Database/Query Builder holder
	 */
	protected $db;

	public function set_up()
	{
		$this->db = Mock_Database_Schema_Skeleton::init(DB_DRIVER);

		Mock_Database_Schema_Skeleton::create_tables();
		Mock_Database_Schema_Skeleton::create_data();

		$this->db->reset_query();
		$this->db->flush_cache();
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_delete()
	{
		// Check initial record
		$job1 = $this->db->where('id', 1)->get('job')->row();

		$this->assertEquals('Developer', $job1->name);

		// Do the delete
		$this->db->delete('job', array('id' => 1));

		// Check the record
		$job1 = $this->db->where('id', 1)->get('job');

		$this->assertEmpty($job1->result_array());
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_delete_several_tables()
	{
		// Check initial record
		$user4 = $this->db->where('id', 4)->get('user')->row();
		$job4 = $this->db->where('id', 4)->get('job')->row();

		$this->assertEquals('Musician', $job4->name);
		$this->assertEquals('Chris Martin', $user4->name);

		// Do the delete
		$this->db->delete(array('job', 'user'), array('id' => 4));

		// Check the record
		$job4 = $this->db->where('id', 4)->get('job');
		$user4 = $this->db->where('id', 4)->get('user');

		$this->assertEmpty($job4->result_array());
		$this->assertEmpty($user4->result_array());
	}

	// ------------------------------------------------------------------------

	public function test_get_compiled_delete_resets_write_state()
	{
		$this->db->where('id', 4);
		$sql = $this->db->get_compiled_delete('job');

		$this->assertStringContains('DELETE FROM', $sql);
		$this->assertStringContains('WHERE', $sql);
		$this->assertTrue($this->db->query($sql));
		$this->assertNull($this->db->where('id', 4)->get('job')->row());
		$this->assertFalse($this->db->get_compiled_delete('job'));
	}

	// ------------------------------------------------------------------------

	public function test_get_compiled_delete_can_preserve_write_state()
	{
		$this->db->where('id', 3);

		$sql = $this->db->get_compiled_delete('job', FALSE);
		$preserved_sql = $this->db->get_compiled_delete('job');

		$this->assertSame($sql, $preserved_sql);
		$this->assertTrue($this->db->query($preserved_sql));
		$this->assertNull($this->db->where('id', 3)->get('job')->row());
	}

	// ------------------------------------------------------------------------

	public function test_delete_requires_where_and_table()
	{
		$this->assertFalse($this->db->delete('job'));
		$this->assertFalse($this->db->get_compiled_delete('job'));
		$this->assertFalse($this->db->delete());
	}

	// ------------------------------------------------------------------------

	public function test_delete_with_where_argument()
	{
		$this->assertTrue($this->db->delete('job', array('id >' => 2)));
		$jobs = $this->db->order_by('id', 'asc')->get('job')->result_array();

		$this->assertCount(2, $jobs);
		$this->assertEquals('1', $jobs[0]['id']);
		$this->assertEquals('2', $jobs[1]['id']);
	}

}
