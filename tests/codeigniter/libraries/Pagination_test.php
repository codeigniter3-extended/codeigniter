<?php

class Pagination_Test_Loader extends CI_Loader {
	public function __construct() {}
	public function language($files, $lang = '') { return $this; }
}

class Pagination_Test_Lang extends CI_Lang {
	public function __construct() {}
	public function line($line, $log_errors = TRUE) { return FALSE; }
}

class Pagination_Test_Input extends CI_Input {
	public $get_value = '1';
	public function __construct($value = '1') { $this->get_value = $value; }
	public function get($index = NULL, $xss_clean = NULL) { return $this->get_value; }
}

class Pagination_test extends CI_TestCase {

	public function set_up()
	{
		$this->ci_set_config(array(
			'enable_query_strings' => FALSE,
			'url_suffix' => ''
		));

		$load = new Pagination_Test_Loader();
		$lang = new Pagination_Test_Lang();
		$input = new Pagination_Test_Input('1');

		$uri = new Mock_Core_URI();
		$uri->segments = array(1 => 'controller', 2 => 'method', 3 => '2');

		$this->ci_instance_var('load', $load);
		$this->ci_instance_var('lang', $lang);
		$this->ci_instance_var('input', $input);
		$this->ci_instance_var('uri', $uri);
	}

	// --------------------------------------------------------------------

	protected function _new_pagination($params)
	{
		return new CI_Pagination($params);
	}

	// --------------------------------------------------------------------

	public function test_create_links_with_numeric_string_cur_page()
	{
		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/index.php/controller/method',
			'total_rows' => 30,
			'per_page' => 10,
			'cur_page' => '10',
			'uri_segment' => 3
		));

		$links = $pagination->create_links();

		$this->assertNotEmpty($links);
		$this->assertStringContainsString('<strong>2</strong>', $links);
		$this->assertStringContainsString('/20', $links);
	}

	// --------------------------------------------------------------------

	public function test_create_links_query_string_integer_cur_page()
	{
		$this->ci_set_config(array(
			'enable_query_strings' => TRUE,
			'url_suffix' => ''
		));

		$input = new Pagination_Test_Input(2);
		$this->ci_instance_var('input', $input);

		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/index.php',
			'total_rows' => 30,
			'per_page' => 10,
			'use_page_numbers' => TRUE,
			'query_string_segment' => 'per_page'
		));

		$errors = array();
		set_error_handler(function ($severity, $message, $file, $line) use (&$errors)
		{
			$errors[] = array($severity, $message, $file, $line);
			return TRUE;
		});

		$links = $pagination->create_links();

		restore_error_handler();

		$this->assertSame(array(), $errors);
		$this->assertNotEmpty($links);
		$this->assertSame(2, $pagination->cur_page);
		$this->assertStringContainsString('<strong>2</strong>', $links);
	}

	// --------------------------------------------------------------------

	public function test_create_links_query_string_invalid_cur_page()
	{
		$this->ci_set_config(array(
			'enable_query_strings' => TRUE,
			'url_suffix' => ''
		));

		$input = new Pagination_Test_Input('abc');
		$this->ci_instance_var('input', $input);

		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/index.php',
			'total_rows' => 30,
			'per_page' => 10,
			'query_string_segment' => 'per_page'
		));

		$links = $pagination->create_links();

		$this->assertNotEmpty($links);
		$this->assertSame(1, $pagination->cur_page);
	}

	// --------------------------------------------------------------------

	public function test_create_links_use_page_numbers_zero_cur_page()
	{
		$input = new Pagination_Test_Input('0');
		$this->ci_instance_var('input', $input);

		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/index.php/controller/method',
			'total_rows' => 30,
			'per_page' => 10,
			'use_page_numbers' => TRUE,
			'page_query_string' => TRUE,
			'query_string_segment' => 'page'
		));

		$links = $pagination->create_links();

		$this->assertNotEmpty($links);
		$this->assertSame(1, $pagination->cur_page);
		$this->assertStringContainsString('<strong>1</strong>', $links);
	}

	// --------------------------------------------------------------------

	public function test_create_links_page_numbers_from_uri_segment()
	{
		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/index.php/controller/method',
			'total_rows' => 30,
			'per_page' => 10,
			'use_page_numbers' => TRUE,
			'uri_segment' => 3
		));

		$links = $pagination->create_links();

		$this->assertNotEmpty($links);
		$this->assertSame(2, $pagination->cur_page);
		$this->assertStringContainsString('href="http://example.com/index.php/controller/method"', $links);
		$this->assertStringContainsString('href="http://example.com/index.php/controller/method/3"', $links);
	}
}
