<?php

class Parser_test_Loader {

	public $template = '';

	public function view($template, $data, $return = FALSE)
	{
		return $this->template;
	}
}

class Parser_test_Output {

	public $appended = '';

	public function append_output($output)
	{
		$this->appended .= $output;
		return $this;
	}
}

class Parser_test extends CI_TestCase {

	protected $parser;

	public function set_up()
	{
		$this->parser = new CI_Parser();
		$this->ci_instance_var('parser', $this->parser);
	}

	// --------------------------------------------------------------------

	public function test_set_delimiters()
	{
		// Make sure default delimiters are there
		$this->assertEquals('{', $this->parser->l_delim);
		$this->assertEquals('}', $this->parser->r_delim);

		// Change them to square brackets
		$this->parser->set_delimiters('[', ']');

		// Make sure they changed
		$this->assertEquals('[', $this->parser->l_delim);
		$this->assertEquals(']', $this->parser->r_delim);

		// Reset them
		$this->parser->set_delimiters();

		// Make sure default delimiters are there
		$this->assertEquals('{', $this->parser->l_delim);
		$this->assertEquals('}', $this->parser->r_delim);
	}

	// --------------------------------------------------------------------

	public function test_parse_string()
	{
		$data = array(
			'title' => 'Page Title',
			'body' => 'Lorem ipsum dolor sit amet.'
		);

		$template = "{title}\n{body}";

		$result = implode("\n", $data);

		$this->assertEquals($result, $this->parser->parse_string($template, $data, TRUE));
	}

	// --------------------------------------------------------------------

	public function test_parse()
	{
		$this->_parse_no_template();
		$this->_parse_var_pair();
		$this->_mismatched_var_pair();
	}

	// --------------------------------------------------------------------

	public function test_parse_via_loader_and_append_output()
	{
		$loader = new Parser_test_Loader();
		$loader->template = 'Hello {name}';
		$output = new Parser_test_Output();

		$this->ci_instance_var('load', $loader);
		$this->ci_instance_var('output', $output);

		$this->assertSame('Hello World', $this->parser->parse('greeting', array('name' => 'World'), TRUE));
		$this->assertSame('', $output->appended);

		$this->assertSame('Hello World', $this->parser->parse('greeting', array('name' => 'World')));
		$this->assertSame('Hello World', $output->appended);

		$this->assertSame('Hi World', $this->parser->parse_string('Hi {name}', array('name' => 'World')));
		$this->assertSame('Hello WorldHi World', $output->appended);
	}

	// --------------------------------------------------------------------

	public function test_parse_string_scalar_cast_and_nested_pairs()
	{
		$data = array(
			'zero' => 0,
			'false' => FALSE,
			'items' => array(
				array(
					'name' => 'One',
					'tags' => array(
						array('tag' => 'a'),
						array('tag' => 'b')
					)
				),
				array(
					'name' => 'Two',
					'tags' => array(
						array('tag' => 'c')
					)
				)
			)
		);

		$template = '{zero}|{false}|{items}{name}:{tags}{tag},{/tags}{/items}';
		$expected = '0||One:a,b,Two:c,';

		$this->assertSame($expected, $this->parser->parse_string($template, $data, TRUE));
	}

	// --------------------------------------------------------------------

	private function _parse_no_template()
	{
		$this->assertFalse($this->parser->parse_string('', '', TRUE));
	}

	// --------------------------------------------------------------------

	private function _parse_var_pair()
	{
		$data = array(
			'title'		=> 'Super Heroes',
			'powers'	=> array(array('invisibility' => 'yes', 'flying' => 'no'))
		);

		$template = "{title}\n{powers}{invisibility}\n{flying}{/powers}\nsecond:{powers} {invisibility} {flying}{/powers}";

		$this->assertEquals("Super Heroes\nyes\nno\nsecond: yes no", $this->parser->parse_string($template, $data, TRUE));
	}

	// --------------------------------------------------------------------

	private function _mismatched_var_pair()
	{
		$data = array(
			'title'		=> 'Super Heroes',
			'powers'	=> array(array('invisibility' => 'yes', 'flying' => 'no'))
		);

		$template = "{title}\n{powers}{invisibility}\n{flying}";
		$result = "Super Heroes\n{powers}{invisibility}\n{flying}";

		$this->assertEquals($result, $this->parser->parse_string($template, $data, TRUE));
	}

	// --------------------------------------------------------------------

	public function test_null_and_non_array_inputs_are_handled_without_php_errors()
	{
		$parser = $this->parser;
		$result = $this->ci_call_without_php_errors(function () use ($parser)
		{
			$parser->set_delimiters(NULL, NULL);
			$delims = array($parser->l_delim, $parser->r_delim);
			$parser->set_delimiters('{', '}');

			return array(
				'null_template' => $parser->parse_string(NULL, array('x' => 'y'), TRUE),
				'null_data' => $parser->parse_string('Hello', NULL, TRUE),
				'scalar_data' => $parser->parse_string('{x}', 'notarray', TRUE),
				'delims' => $delims
			);
		});

		$this->assertFalse($result['null_template']);
		$this->assertSame('Hello', $result['null_data']);
		$this->assertSame('{x}', $result['scalar_data']);
		$this->assertSame(array('', ''), $result['delims']);
	}

}