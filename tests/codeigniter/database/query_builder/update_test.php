<?php

class Update_test extends CI_TestCase {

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
	public function test_update()
	{
		// Check initial record
		$job1 = $this->db->where('id', 1)->get('job')->row();
		$this->assertEquals('Developer', $job1->name);

		// Do the update
		$this->db->where('id', 1)->update('job', array('name' => 'Programmer'));

		// Check updated record
		$job1 = $this->db->where('id', 1)->get('job')->row();
		$this->assertEquals('Programmer', $job1->name);
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_update_with_set()
	{
		// Check initial record
		$job1 = $this->db->where('id', 4)->get('job')->row();
		$this->assertEquals('Musician', $job1->name);

		// Do the update
		$this->db->set('name', 'Vocalist');
		$this->db->update('job', NULL, 'id = 4');

		// Check updated record
		$job1 = $this->db->where('id', 4)->get('job')->row();
		$this->assertEquals('Vocalist', $job1->name);
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_update_batch()
	{
		$data = array(
			array('id' => 1, 'name' => 'Senior Developer'),
			array('id' => 2, 'name' => 'Community Organizer')
		);

		$affected = $this->db->update_batch('job', $data, 'id');
		$this->assertEquals(2, $affected);

		$job1 = $this->db->where('id', 1)->get('job')->row();
		$job2 = $this->db->where('id', 2)->get('job')->row();
		$this->assertEquals('Senior Developer', $job1->name);
		$this->assertEquals('Community Organizer', $job2->name);
	}

	// ------------------------------------------------------------------------

	public function test_update_batch_skips_rows_without_update_fields()
	{
		$data = array(
			array('id' => 1, 'name' => 'Updated Developer'),
			array('id' => 2)
		);

		$this->assertEquals(1, $this->db->update_batch('job', $data, 'id'));
		$this->assertEquals('Updated Developer', $this->db->where('id', 1)->get('job')->row()->name);
		$this->assertEquals('Politician', $this->db->where('id', 2)->get('job')->row()->name);
	}

	// ------------------------------------------------------------------------

	public function test_update_batch_rejects_rows_with_only_the_index()
	{
		$data = array(
			array('id' => 1),
			array('id' => 2)
		);

		$this->assertFalse($this->db->update_batch('job', $data, 'id'));
		$this->assertFalse($this->db->update_batch('job', array(array('id' => 1)), 'id'));
		$this->assertFalse($this->db->update_batch('job', 'not-an-array', 'id'));
		$this->assertFalse($this->db->update_batch('job', array('not-a-row'), 'id'));
		$this->assertEquals('Developer', $this->db->where('id', 1)->get('job')->row()->name);
		$this->assertEquals('Politician', $this->db->where('id', 2)->get('job')->row()->name);
	}

	// ------------------------------------------------------------------------

	public function test_get_compiled_update_resets_write_state()
	{
		$this->db->where('id', 1)->set('name', 'Compiled Update');
		$sql = $this->db->get_compiled_update('job');

		$this->assertStringContains('UPDATE', $sql);
		$this->assertStringContains('Compiled Update', $sql);
		$this->assertTrue($this->db->query($sql));

		$row = $this->db->where('id', 1)->get('job')->row();
		$this->assertEquals('Compiled Update', $row->name);
		$this->assertFalse($this->db->get_compiled_update('job'));
	}

	// ------------------------------------------------------------------------

	public function test_get_compiled_update_can_preserve_write_state()
	{
		$this->db->set('name', 'Preserved Update')->where('id', 2);

		$sql = $this->db->get_compiled_update('job', FALSE);
		$this->assertStringContains('UPDATE', $sql);
		$this->assertStringContains('Preserved Update', $sql);

		$preserved_sql = $this->db->get_compiled_update('job');
		$this->assertSame($sql, $preserved_sql);
		$this->assertTrue($this->db->query($preserved_sql));

		$row = $this->db->where('id', 2)->get('job')->row();
		$this->assertEquals('Preserved Update', $row->name);
	}

	// ------------------------------------------------------------------------

	public function test_update_validation_failures()
	{
		$this->assertFalse($this->db->get_compiled_update('job'));

		$this->db->set('name', 'Missing Table');
		$this->assertFalse($this->db->get_compiled_update());

		$this->db->reset_query();
		$this->assertFalse($this->db->update('job', array()));
		$this->assertFalse($this->db->update_batch('job', array(
			array('id' => 1, 'name' => 'Missing Index')
		), NULL));
		$this->assertFalse($this->db->update_batch('job', array(), 'id'));
		$this->assertFalse($this->db->update_batch('job', NULL, 'id'));
	}

	// ------------------------------------------------------------------------

	public function test_set_update_batch_is_consumed_by_update_batch()
	{
		$data = array(
			array('id' => 1, 'name' => 'Batch Developer'),
			array('id' => 2, 'name' => 'Batch Organizer')
		);

		$this->db->set_update_batch($data, 'id');
		$affected = $this->db->update_batch('job', NULL, 'id');

		$this->assertEquals(2, $affected);
		$this->assertEquals('Batch Developer', $this->db->where('id', 1)->get('job')->row()->name);
		$this->assertEquals('Batch Organizer', $this->db->where('id', 2)->get('job')->row()->name);
	}

}
