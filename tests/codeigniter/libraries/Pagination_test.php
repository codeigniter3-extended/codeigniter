<?php

class Pagination_Test_Loader extends CI_Loader {
	public function __construct() {}
	public function language($files, $lang = '') { return $this; }
}

class Pagination_Test_Lang extends CI_Lang {
	public $lines = array();
	public function __construct() {}
	public function line($line, $log_errors = TRUE) { return isset($this->lines[$line]) ? $this->lines[$line] : FALSE; }
}

class Pagination_Test_Input extends CI_Input {
	public $get_value = '1';
	public function __construct($value = '1') { $this->get_value = $value; }
	public function get($index = NULL, $xss_clean = NULL) { return $this->get_value; }
}

class Pagination_Test_Input_Array extends CI_Input {
	public $data = array();
	public function __construct($data = array()) { $this->data = $data; }
	public function get($index = NULL, $xss_clean = NULL)
	{
		if ($index === NULL)
		{
			return $this->data;
		}

		return isset($this->data[$index]) ? $this->data[$index] : NULL;
	}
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
		$this->assertStringContains('<strong>2</strong>', $links);
		$this->assertStringContains('/20', $links);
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
		$this->assertStringContains('<strong>2</strong>', $links);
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
		$this->assertStringContains('<strong>1</strong>', $links);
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
		$this->assertStringContains('href="http://example.com/index.php/controller/method"', $links);
		$this->assertStringContains('href="http://example.com/index.php/controller/method/3"', $links);
	}

	// --------------------------------------------------------------------

	public function test_constructor_language_links_and_attributes()
	{
		$lang = $this->ci_instance_var('lang');
		$lang->lines = array(
			'pagination_first_link' => 'First',
			'pagination_prev_link' => 'Prev',
			'pagination_next_link' => 'Next',
			'pagination_last_link' => 'Last'
		);

		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/index.php/controller/method',
			'total_rows' => 100,
			'per_page' => 10,
			'cur_page' => 30,
			'uri_segment' => 3,
			'attributes' => array('data-test' => 'yes'),
			'anchor_class' => ''
		));

		$links = $pagination->create_links();
		$this->assertStringContains('>First</a>', $links);
		$this->assertStringContains('>Prev</a>', $links);
		$this->assertStringContains('>Next</a>', $links);
		$this->assertStringContains('>Last</a>', $links);
		$this->assertStringContains('data-test="yes"', $links);
		$this->assertStringContains('rel="next"', $links);

		$without_rel = $this->_new_pagination(array(
			'base_url' => 'http://example.com/index.php/controller/method',
			'total_rows' => 30,
			'per_page' => 10,
			'uri_segment' => 3,
			'attributes' => array('rel' => FALSE, 'data-x' => 'y')
		));
		$links = $without_rel->create_links();
		$this->assertStringContains('data-x="y"', $links);
		$this->assertFalse(strpos($links, ' rel=') !== FALSE);

		$legacy = $this->_new_pagination(array(
			'base_url' => 'http://example.com/index.php/controller/method',
			'total_rows' => 30,
			'per_page' => 10,
			'uri_segment' => 3,
			'attributes' => array('data-test' => 'yes'),
			'anchor_class' => 'pagination-link'
		));
		$links = $legacy->create_links();
		$this->assertStringContains('class="pagination-link"', $links);
		$this->assertStringContains('data-test="yes"', $links);
		$this->assertStringContains('rel="next"', $links);
	}

	// --------------------------------------------------------------------

	public function test_create_links_empty_and_single_page()
	{
		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/index.php',
			'total_rows' => 0,
			'per_page' => 10
		));
		$this->assertSame('', $pagination->create_links());

		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/index.php',
			'total_rows' => 10,
			'per_page' => 0
		));
		$this->assertSame('', $pagination->create_links());

		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/index.php',
			'total_rows' => 10,
			'per_page' => 10
		));
		$this->assertSame('', $pagination->create_links());
	}

	// --------------------------------------------------------------------

	public function test_create_links_clamps_out_of_range_pages()
	{
		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/index.php/controller/method',
			'total_rows' => 30,
			'per_page' => 10,
			'use_page_numbers' => TRUE,
			'cur_page' => 99,
			'uri_segment' => 3
		));
		$links = $pagination->create_links();
		$this->assertSame(3, $pagination->cur_page);
		$this->assertStringContains('<strong>3</strong>', $links);

		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/index.php/controller/method',
			'total_rows' => 30,
			'per_page' => 10,
			'cur_page' => 999,
			'uri_segment' => 3
		));
		$links = $pagination->create_links();
		$this->assertSame(3, $pagination->cur_page);
		$this->assertStringContains('<strong>3</strong>', $links);
	}

	// --------------------------------------------------------------------

	public function test_create_links_uri_segment_default_and_prefix_suffix()
	{
		$uri = $this->ci_instance_var('uri');
		$uri->segments = array(1 => 'controller', 2 => 'method', 3 => '10');

		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/list',
			'total_rows' => 50,
			'per_page' => 10,
			'uri_segment' => 0
		));
		$links = $pagination->create_links();
		$this->assertSame(2, $pagination->cur_page);
		$this->assertStringContains('<strong>2</strong>', $links);

		$uri->segments = array(1 => 'controller', 2 => 'method', 3 => 'page-10-end');
		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/list',
			'total_rows' => 50,
			'per_page' => 10,
			'uri_segment' => 3,
			'prefix' => 'page-',
			'suffix' => '-end'
		));
		$links = $pagination->create_links();
		$this->assertSame(2, $pagination->cur_page);
		$this->assertStringContains('page-20-end', $links);
	}

	// --------------------------------------------------------------------

	public function test_create_links_missing_uri_segment_with_prefix_suffix()
	{
		$uri = $this->ci_instance_var('uri');
		$uri->segments = array(1 => 'controller', 2 => 'method');

		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/list',
			'total_rows' => 50,
			'per_page' => 10,
			'uri_segment' => 3,
			'prefix' => 'page-',
			'suffix' => '-end'
		));

		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $severity.': '.$message;
			return TRUE;
		});

		try
		{
			$links = $pagination->create_links();
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertSame(array(), $errors);
		$this->assertSame(1, $pagination->cur_page);
		$this->assertNotEmpty($links);
	}

	// --------------------------------------------------------------------

	public function test_create_links_first_prev_and_last_links()
	{
		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/list',
			'total_rows' => 80,
			'per_page' => 10,
			'cur_page' => 30,
			'uri_segment' => 3
		));
		$links = $pagination->create_links();
		$this->assertSame(4, $pagination->cur_page);
		$this->assertStringContains('<strong>4</strong>', $links);
		$this->assertStringContains('href="http://example.com/list"', $links);
		$this->assertStringContains('/20', $links);
		$this->assertStringContains('/40', $links);
		$this->assertStringContains('/70', $links);
		$this->assertStringContains('First', $links);
		$this->assertStringContains('Last', $links);
	}

	// --------------------------------------------------------------------

	public function test_create_links_display_pages_disabled()
	{
		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/list',
			'total_rows' => 30,
			'per_page' => 10,
			'uri_segment' => 3,
			'display_pages' => FALSE
		));
		$links = $pagination->create_links();
		$this->assertFalse(strpos($links, '<strong>') !== FALSE);
		$this->assertStringContains('http://example.com/list/10', $links);
	}

	// --------------------------------------------------------------------

	public function test_create_links_query_string_reuse_query_and_first_url()
	{
		$this->ci_set_config(array(
			'enable_query_strings' => TRUE,
			'url_suffix' => ''
		));

		$input = new Pagination_Test_Input_Array(array(
			'c' => 'home',
			'm' => 'index',
			'per_page' => '2',
			'filter' => 'active'
		));
		$this->ci_instance_var('input', $input);

		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/index.php',
			'total_rows' => 50,
			'per_page' => 10,
			'use_page_numbers' => TRUE,
			'reuse_query_string' => TRUE,
			'query_string_segment' => 'per_page'
		));
		$links = $pagination->create_links();
		$this->assertSame(2, $pagination->cur_page);
		$this->assertStringContains('<strong>2</strong>', $links);
		$this->assertStringContains('http://example.com/index.php?filter=active', $links);
		$this->assertStringContains('per_page=3', $links);
		$this->assertFalse(strpos($links, 'c=home') !== FALSE);
		$this->assertFalse(strpos($links, 'm=index') !== FALSE);
	}

	// --------------------------------------------------------------------

	public function test_create_links_segment_reuse_query_and_global_suffix()
	{
		$this->ci_set_config(array(
			'enable_query_strings' => FALSE,
			'url_suffix' => ''
		));

		$input = new Pagination_Test_Input_Array(array(
			'filter' => 'active',
			'per_page' => '2'
		));
		$this->ci_instance_var('input', $input);

		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/list?old=1',
			'total_rows' => 30,
			'per_page' => 10,
			'uri_segment' => 3,
			'reuse_query_string' => TRUE
		));
		$links = $pagination->create_links();
		$this->assertSame(1, $pagination->cur_page);
		$this->assertFalse(strpos($links, 'old=1') !== FALSE);
		$this->assertStringContains('filter=active', $links);
		$this->assertStringContains('/10', $links);

		$this->ci_set_config(array(
			'enable_query_strings' => FALSE,
			'url_suffix' => '.html'
		));
		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/list',
			'total_rows' => 30,
			'per_page' => 10,
			'uri_segment' => 3,
			'use_global_url_suffix' => TRUE
		));
		$links = $pagination->create_links();
		$this->assertStringContains('/10.html', $links);
	}

	// --------------------------------------------------------------------

	public function test_create_links_is_idempotent_for_offset_pages()
	{
		$uri = $this->ci_instance_var('uri');
		$uri->segments = array(1 => 'controller', 2 => 'method', 3 => '10');

		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/list',
			'total_rows' => 40,
			'per_page' => 10,
			'uri_segment' => 3
		));

		$first = $pagination->create_links();
		$second = $pagination->create_links();

		$this->assertSame(2, $pagination->cur_page);
		$this->assertSame($first, $second);
		$this->assertStringContains('<strong>2</strong>', $second);
		$this->assertStringContains('rel="start"', $second);
		$this->assertStringContains('rel="prev"', $second);
		$this->assertFalse(strpos($second, '<strong>1</strong>') !== FALSE);
	}

	// --------------------------------------------------------------------

	public function test_create_links_is_idempotent_with_reused_query_string()
	{
		$this->ci_set_config(array(
			'enable_query_strings' => FALSE,
			'url_suffix' => ''
		));

		$input = new Pagination_Test_Input_Array(array(
			'filter' => 'active'
		));
		$this->ci_instance_var('input', $input);

		$uri = $this->ci_instance_var('uri');
		$uri->segments = array(1 => 'controller', 2 => 'method', 3 => '10');

		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/list',
			'total_rows' => 30,
			'per_page' => 10,
			'uri_segment' => 3,
			'reuse_query_string' => TRUE,
			'suffix' => '.html'
		));

		$first = $pagination->create_links();
		$second = $pagination->create_links();

		$this->assertSame(2, $pagination->cur_page);
		$this->assertSame($first, $second);
		$this->assertStringContains('.html?filter=active', $second);
		$this->assertFalse(strpos($second, 'filter=active?filter=active') !== FALSE);
		$suffix = new ReflectionProperty('CI_Pagination', 'suffix');
		if (PHP_VERSION_ID < 80100) { $suffix->setAccessible(TRUE); }
		$this->assertSame('.html', $suffix->getValue($pagination));
	}

	// --------------------------------------------------------------------

	public function test_create_links_null_url_config_without_deprecation()
	{
		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $severity.': '.$message;
			return TRUE;
		});

		try
		{
			$pagination = $this->_new_pagination(array(
				'base_url' => 'http://example.com/index.php/controller/method',
				'first_url' => NULL,
				'suffix' => NULL,
				'total_rows' => 30,
				'per_page' => 10,
				'cur_page' => 10,
				'uri_segment' => 3
			));
			$links = $pagination->create_links();

			$pagination = $this->_new_pagination(array(
				'base_url' => NULL,
				'first_url' => NULL,
				'suffix' => NULL,
				'total_rows' => 30,
				'per_page' => 10,
				'uri_segment' => 3
			));
			$null_base_links = $pagination->create_links();
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertSame(array(), $errors);
		$this->assertStringContains('href="http://example.com/index.php/controller/method"', $links);
		$this->assertNotEmpty($null_base_links);
	}

	// --------------------------------------------------------------------

	public function test_create_links_rejects_negative_num_links()
	{
		$pagination = $this->_new_pagination(array(
			'base_url' => 'http://example.com/index.php/controller/method',
			'total_rows' => 30,
			'per_page' => 10,
			'num_links' => -1
		));

		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Your number of links must be a non-negative number.'
		);
		$pagination->create_links();
	}
}
