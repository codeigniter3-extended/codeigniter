<?php

class Cookie_helper_test extends CI_TestCase {

	public function set_up()
	{
		$_COOKIE = array();
		$this->helper('cookie');
		$this->ci_set_config('charset', 'UTF-8');
	}

	// ------------------------------------------------------------------------

	public function tear_down()
	{
		$_COOKIE = array();
	}

	// ------------------------------------------------------------------------

	function test_set_cookie()
	{
		$input = new Cookie_helper_Test_Input();
		$this->ci_instance_var('input', $input);

		set_cookie('my_cookie', 'foobar', 3600, 'example.com', '/path', 'pre_', TRUE, TRUE, 'Lax');

		$this->assertSame(
			array('my_cookie', 'foobar', 3600, 'example.com', '/path', 'pre_', TRUE, TRUE, 'Lax'),
			$input->args
		);

		set_cookie('my_cookie', 'foobar');

		$this->assertSame(
			array('my_cookie', 'foobar', '', '', '/', '', NULL, NULL, NULL),
			$input->args
		);
	}

	// ------------------------------------------------------------------------

	function test_get_cookie()
	{
		$_COOKIE['foo'] = 'bar';

		$security = new Mock_Core_Security();
		$utf8 = new Mock_Core_Utf8();
		$input_cls = $this->ci_core_class('input');
		$this->ci_instance_var('input', new Mock_Core_Input($security, $utf8));

		$this->assertEquals('bar', get_cookie('foo', FALSE));
		$this->assertEquals('bar', get_cookie('foo', TRUE));

		$_COOKIE['bar'] = "Hello, i try to <script>alert('Hack');</script> your site";

		$this->assertEquals("Hello, i try to [removed]alert&#40;'Hack'&#41;;[removed] your site", get_cookie('bar', TRUE));
		$this->assertEquals("Hello, i try to <script>alert('Hack');</script> your site", get_cookie('bar', FALSE));
	}

	// ------------------------------------------------------------------------

	function test_delete_cookie()
	{
		$input = new Cookie_helper_Test_Input();
		$this->ci_instance_var('input', $input);

		delete_cookie('my_cookie', '.example.com', '/path', 'pre_');

		$this->assertSame(
			array('my_cookie', '', '', '.example.com', '/path', 'pre_', NULL, NULL, NULL),
			$input->args
		);
	}

}

class Cookie_helper_Test_Input {

	public $args;

	public function set_cookie()
	{
		$this->args = func_get_args();
	}

}