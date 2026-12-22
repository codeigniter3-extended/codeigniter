<?php

class Unit_test_test_Loader {

	public $language_calls = array();

	public function language($file)
	{
		$this->language_calls[] = $file;
		return $this;
	}
}

class Unit_test_test_Lang {

	protected $lines = array(
		'ut_test_name' => 'Test Name',
		'ut_test_datatype' => 'Test Datatype',
		'ut_res_datatype' => 'Expected Datatype',
		'ut_result' => 'Result',
		'ut_undefined' => 'Undefined Test Name',
		'ut_file' => 'File Name',
		'ut_line' => 'Line Number',
		'ut_passed' => 'Passed',
		'ut_failed' => 'Failed',
		'ut_boolean' => 'Boolean',
		'ut_integer' => 'Integer',
		'ut_float' => 'Float',
		'ut_double' => 'Float',
		'ut_string' => 'String',
		'ut_array' => 'Array',
		'ut_object' => 'Object',
		'ut_resource' => 'Resource',
		'ut_null' => 'Null',
		'ut_notes' => 'Notes'
	);

	public function line($line, $log_errors = TRUE)
	{
		return isset($this->lines[$line]) ? $this->lines[$line] : FALSE;
	}
}

class Unit_test_test extends CI_TestCase {

	protected $loader;
	protected $lang;
	protected $unit;

	public function set_up()
	{
		$ci = $this->ci_instance();
		$this->loader = new Unit_test_test_Loader();
		$this->lang = new Unit_test_test_Lang();
		$ci->load = $this->loader;
		$ci->lang = $this->lang;

		$this->unit = new CI_Unit_test();
	}

	// --------------------------------------------------------------------

	public function test_run_passes_and_records_report()
	{
		$output = $this->unit->run('hello', 'is_string', 'string test', 'some notes');

		$this->assertCount(1, $this->unit->results);
		$report = $this->unit->results[0];

		$this->assertSame('string test', $report['test_name']);
		$this->assertSame('string', $report['test_datatype']);
		$this->assertSame('string', $report['res_datatype']);
		$this->assertSame('passed', $report['result']);
		$this->assertSame('some notes', $report['notes']);
		$this->assertStringContains('string test', $output);
		$this->assertStringContains('<span style="color: #0C0;">Passed</span>', $output);
		$this->assertStringContains('some notes', $output);
		$calls = $this->loader->language_calls;
		$this->assertSame('unit_test', end($calls));
	}

	// --------------------------------------------------------------------

	public function test_run_failed_and_type_checks()
	{
		$output = $this->unit->run(TRUE, 'is_false', 'not false');

		$this->assertSame('failed', $this->unit->results[0]['result']);
		$this->assertSame('bool', $this->unit->results[0]['res_datatype']);
		$this->assertStringContains('<span style="color: #C00;">Failed</span>', $output);

		$this->unit->run(1, 'is_int');
		$this->assertSame('passed', $this->unit->results[1]['result']);
		$this->assertSame('int', $this->unit->results[1]['res_datatype']);

		$this->unit->run(FALSE, 'is_false');
		$this->assertSame('passed', $this->unit->results[2]['result']);

		$this->unit->run(TRUE, 'is_true');
		$this->assertSame('passed', $this->unit->results[3]['result']);

		$this->assertTrue(is_true(TRUE));
		$this->assertFalse(is_true(1));
		$this->assertTrue(is_false(FALSE));
		$this->assertFalse(is_false(0));
	}

	// --------------------------------------------------------------------

	public function test_strict_comparison()
	{
		$this->unit->run(1, '1', 'loose');
		$this->assertSame('passed', $this->unit->results[0]['result']);

		$this->unit->use_strict();
		$this->assertTrue($this->unit->strict);
		$this->unit->run(1, '1', 'strict');
		$this->assertSame('failed', $this->unit->results[1]['result']);

		$this->unit->use_strict(FALSE);
		$this->assertFalse($this->unit->strict);
	}

	// --------------------------------------------------------------------

	public function test_active_toggle()
	{
		$this->unit->active(FALSE);
		$this->assertFalse($this->unit->active);
		$this->assertFalse($this->unit->run('foo', 'foo'));
		$this->assertCount(0, $this->unit->results);

		$this->unit->active(TRUE);
		$this->assertNotFalse($this->unit->run('foo', 'foo'));
		$this->assertCount(1, $this->unit->results);
	}

	// --------------------------------------------------------------------

	public function test_result_filters_and_localizes_items()
	{
		$report = array(
			'test_name' => 'undefined',
			'test_datatype' => 'string',
			'res_datatype' => 'boolean',
			'result' => 'passed',
			'file' => 'example.php',
			'line' => 42,
			'notes' => 'note',
			'hidden' => 'secret'
		);

		$result = $this->unit->result(array($report));

		$this->assertSame(array(
			'Test Name' => 'Undefined Test Name',
			'Test Datatype' => 'String',
			'Expected Datatype' => 'Boolean',
			'Result' => 'Passed',
			'File Name' => 'example.php',
			'Line Number' => 42,
			'Notes' => 'note'
		), $result[0]);

		$this->unit->set_test_items(array('test_name', 'result'));
		$filtered = $this->unit->result(array($report));
		$this->assertSame(array(
			'Test Name' => 'Undefined Test Name',
			'Result' => 'Passed'
		), $filtered[0]);

		// Invalid values do not reset the selection.
		$this->unit->set_test_items(array());
		$this->unit->set_test_items('invalid');
		$still_filtered = $this->unit->result(array($report));
		$this->assertSame(array(
			'Test Name' => 'Undefined Test Name',
			'Result' => 'Passed'
		), $still_filtered[0]);
	}

	// --------------------------------------------------------------------

	public function test_report_uses_default_template_and_all_results()
	{
		$this->unit->run('value', 'value', 'default report');
		$output = $this->unit->report();

		$this->assertStringContains('<table style="width:100%; font-size:small;', $output);
		$this->assertStringContains('default report', $output);
		$this->assertStringContains('Test Datatype', $output);
		$this->assertStringContains('<span style="color: #0C0;">Passed</span>', $output);
	}

	// --------------------------------------------------------------------

	public function test_report_uses_custom_template()
	{
		$unit = new CI_Unit_test();
		$unit->set_template('<div>{rows}[{item}:{result}]{/rows}</div>');

		$report = array(
			'test_name' => 'custom',
			'test_datatype' => 'string',
			'res_datatype' => 'string',
			'result' => 'failed',
			'file' => 'example.php',
			'line' => 10,
			'notes' => ''
		);

		$output = $unit->report($unit->result(array($report)));

		$this->assertStringContains('<div>', $output);
		$this->assertStringContains('[Test Name:custom]', $output);
		$this->assertStringContains(
			'[Result:<span style="color: #C00;">Failed</span>]',
			$output
		);
		$this->assertTrue(strpos($output, '<table') === FALSE);
	}
}
