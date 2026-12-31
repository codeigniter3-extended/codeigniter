<?php

class Form_validation_test_DB {

	public $limit_calls = array();
	public $get_where_calls = array();
	public $row_count = 0;

	public function limit($limit)
	{
		$this->limit_calls[] = $limit;
		return $this;
	}

	public function get_where($table, $where)
	{
		$this->get_where_calls[] = array($table, $where);
		return new Form_validation_test_Result($this->row_count);
	}
}

class Form_validation_test_Result {

	protected $row_count;

	public function __construct($row_count)
	{
		$this->row_count = $row_count;
	}

	public function num_rows()
	{
		return $this->row_count;
	}
}

class Form_validation_test_Controller {

	public $config;
	public $load;
	public $lang;
	public $input;
	public $uri;
	public $router;

	public function valid_callback($str, $param)
	{
		return $param === FALSE ? ($str === 'ok') : ($str === $param);
	}
}

class Form_validation_test_Rule {

	public function check($str)
	{
		return $str === 'good';
	}

	public static function static_check($str)
	{
		return $str === 'static';
	}
}

class Form_validation_test_Callbacks {

	public function is_the_word_ok($str)
	{
		return $str === 'ok';
	}
}

class Form_validation_test_URI {

	public $ruri = '';

	public function ruri_string()
	{
		return $this->ruri;
	}
}

class Form_validation_test_Router {

	public $class = 'welcome';
	public $method = 'index';
}

class Form_validation_test extends CI_TestCase {

	protected $form_validation;

	public function set_up()
	{
		$_SERVER['REQUEST_METHOD'] = 'POST';

		// Create a mock loader since load->helper() looks in the wrong directories for unit tests,
		// We'll use CI_TestCase->helper() instead
		$loader = $this->getMockBuilder('CI_Loader')->setMethods(array('helper'))->getMock();

		// Same applies for lang
		$lang = $this->getMockBuilder('CI_Lang')->setMethods(array('load'))->getMock();

		$this->ci_set_config('charset', 'UTF-8');
		$utf8 = new Mock_Core_Utf8();
		$security = new Mock_Core_Security();
		$input = new Mock_Core_Input($security, $utf8);

		$this->ci_instance_var('lang', $lang);
		$this->ci_instance_var('load', $loader);
		$this->ci_instance_var('security', $security);
		$this->ci_instance_var('input', $input);

		$this->lang('form_validation');
		$this->helper('form');

		$this->form_validation = new CI_Form_validation();
	}

	public function test_empty_array_input()
	{
		$this->assertFalse(
			$this->run_rules(
				array(array('field' => 'foo', 'label' => 'Foo Label', 'rules' => 'required')),
				array('foo' => array())
			)
		);
	}

	public function test_rule_required()
	{
		$rules = array(array('field' => 'foo', 'label' => 'Foo', 'rules' => 'is_numeric'));

		// Empty, not required
		$this->assertTrue($this->run_rules($rules, array('foo' => '')));


		// Not required, but also not empty
		$this->assertTrue($this->run_rules($rules, array('foo' => '123')));
		$this->assertFalse($this->run_rules($rules, array('foo' => 'bar')));

		// Required variations
		$rules[0]['rules'] .= '|required';
		$this->assertTrue($this->run_rules($rules, array('foo' => '123')));
		$this->assertFalse($this->run_rules($rules, array('foo' => '')));
		$this->assertFalse($this->run_rules($rules, array('foo' => ' ')));
		$this->assertFalse($this->run_rules($rules, array('foo' => 'bar')));
	}

	public function test_rule_matches()
	{
		$rules = array(
			array('field' => 'foo', 'label' => 'label', 'rules' => 'required'),
			array('field' => 'bar', 'label' => 'label2', 'rules' => 'matches[foo]')
		);
		$values_base = array('foo' => 'sample');

		$this->assertTrue($this->run_rules($rules, array_merge($values_base, array('bar' => 'sample'))));

		$this->assertFalse($this->run_rules($rules, array_merge($values_base, array('bar' => ''))));
		$this->assertFalse($this->run_rules($rules, array_merge($values_base, array('bar' => 'Sample'))));
		$this->assertFalse($this->run_rules($rules, array_merge($values_base, array('bar' => ' sample'))));
	}

	public function test_rule_differs()
	{
		$rules = array(
			array('field' => 'foo', 'label' => 'label', 'rules' => 'required'),
			array('field' => 'bar', 'label' => 'label2', 'rules' => 'differs[foo]')
		);
		$values_base = array('foo' => 'sample');

		$this->assertTrue($this->run_rules($rules, array_merge($values_base, array('bar' => 'does_not_match'))));
		$this->assertTrue($this->run_rules($rules, array_merge($values_base, array('bar' => 'Sample'))));
		$this->assertTrue($this->run_rules($rules, array_merge($values_base, array('bar' => ' sample'))));

		$this->assertFalse($this->run_rules($rules, array_merge($values_base, array('bar' => 'sample'))));
	}

	public function test_rule_min_length()
	{
		$this->assertTrue($this->form_validation->min_length('12345', '5'));
		$this->assertTrue($this->form_validation->min_length('test', '0'));

		$this->assertFalse($this->form_validation->min_length('123', '4'));
		$this->assertFalse($this->form_validation->min_length('should_fail', 'A'));
		$this->assertFalse($this->form_validation->min_length('', '4'));
	}

	public function test_rule_max_length()
	{
		$this->assertTrue($this->form_validation->max_length('', '4'));
		$this->assertTrue($this->form_validation->max_length('1234', '4'));

		$this->assertFalse($this->form_validation->max_length('12345', '4'));
		$this->assertFalse($this->form_validation->max_length('should_fail', 'A'));
	}

	public function test_rule_exact_length()
	{
		$this->assertTrue($this->form_validation->exact_length('1234', '4'));

		$this->assertFalse($this->form_validation->exact_length('', '3'));
		$this->assertFalse($this->form_validation->exact_length('12345', '4'));
		$this->assertFalse($this->form_validation->exact_length('123', '4'));
		$this->assertFalse($this->form_validation->exact_length('should_fail', 'A'));
	}

	public function test_rule_greater_than()
	{
		$this->assertTrue($this->form_validation->greater_than('-10', '-11'));
		$this->assertTrue($this->form_validation->greater_than('10', '9'));

		$this->assertFalse($this->form_validation->greater_than('10', '10'));
		$this->assertFalse($this->form_validation->greater_than('10', 'a'));
		$this->assertFalse($this->form_validation->greater_than('10a', '10'));
	}

	public function test_rule_greater_than_equal_to()
	{
		$this->assertTrue($this->form_validation->greater_than_equal_to('0', '0'));
		$this->assertTrue($this->form_validation->greater_than_equal_to('1', '0'));

		$this->assertFalse($this->form_validation->greater_than_equal_to('-1', '0'));
		$this->assertFalse($this->form_validation->greater_than_equal_to('10a', '0'));
	}

	public function test_rule_less_than()
	{
		$this->assertTrue($this->form_validation->less_than('4', '5'));
		$this->assertTrue($this->form_validation->less_than('-1', '0'));

		$this->assertFalse($this->form_validation->less_than('4', '4'));
		$this->assertFalse($this->form_validation->less_than('10a', '5'));
	}

	public function test_rule_less_than_equal_to()
	{
		$this->assertTrue($this->form_validation->less_than_equal_to('-1', '0'));
		$this->assertTrue($this->form_validation->less_than_equal_to('-1', '-1'));
		$this->assertTrue($this->form_validation->less_than_equal_to('4', '4'));

		$this->assertFalse($this->form_validation->less_than_equal_to('0', '-1'));
		$this->assertFalse($this->form_validation->less_than_equal_to('10a', '0'));
	}

	public function test_rule_in_list()
	{
		$this->assertTrue($this->form_validation->in_list('red', 'red,Blue,123'));
		$this->assertTrue($this->form_validation->in_list('Blue', 'red,Blue,123'));
		$this->assertTrue($this->form_validation->in_list('123', 'red,Blue,123'));

		$this->assertFalse($this->form_validation->in_list('Red', 'red,Blue,123'));
		$this->assertFalse($this->form_validation->in_list(' red', 'red,Blue,123'));
		$this->assertFalse($this->form_validation->in_list('1234', 'red,Blue,123'));
	}

	public function test_rule_alpha()
	{
		$this->assertTrue($this->form_validation->alpha('abcdefghijklmnopqrstuvwxyzABCDEFGHLIJKLMNOPQRSTUVWXYZ'));

		$this->assertFalse($this->form_validation->alpha('abcdefghijklmnopqrstuvwxyzABCDEFGHLIJKLMNOPQRSTUVWXYZ '));
		$this->assertFalse($this->form_validation->alpha('abcdefghijklmnopqrstuvwxyzABCDEFGHLIJKLMNOPQRSTUVWXYZ1'));
		$this->assertFalse($this->form_validation->alpha('abcdefghijklmnopqrstuvwxyzABCDEFGHLIJKLMNOPQRSTUVWXYZ*'));
	}

	public function test_rule_alpha_non_string_without_deprecation()
	{
		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $severity.': '.$message;
			return TRUE;
		}, E_DEPRECATED);

		try
		{
			$integer = $this->form_validation->alpha(123);
			$null = $this->form_validation->alpha(NULL);
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertFalse($integer);
		$this->assertFalse($null);
		$this->assertSame(array(), $errors);
	}

	public function test_rule_alpha_numeric()
	{
		$this->assertTrue($this->form_validation->alpha_numeric('abcdefghijklmnopqrstuvwxyzABCDEFGHLIJKLMNOPQRSTUVWXYZ0123456789'));

		$this->assertFalse($this->form_validation->alpha_numeric('abcdefghijklmnopqrstuvwxyzABCDEFGHLIJKLMNOPQRSTUVWXYZ0123456789\ '));
		$this->assertFalse($this->form_validation->alpha_numeric('abcdefghijklmnopqrstuvwxyzABCDEFGHLIJKLMNOPQRSTUVWXYZ0123456789_'));
	}

	public function test_rule_alpha_numeric_spaces()
	{
		$this->assertTrue($this->form_validation->alpha_numeric_spaces(' abcdefghijklmnopqrstuvwxyzABCDEFGHLIJKLMNOPQRSTUVWXYZ0123456789'));

		$this->assertFalse($this->form_validation->alpha_numeric_spaces(' abcdefghijklmnopqrstuvwxyzABCDEFGHLIJKLMNOPQRSTUVWXYZ0123456789_'));
	}

	public function test_rule_alpha_dash()
	{
		$this->assertTrue($this->form_validation->alpha_dash('abcdefghijklmnopqrstuvwxyzABCDEFGHLIJKLMNOPQRSTUVWXYZ0123456789-_'));

		$this->assertFalse($this->form_validation->alpha_dash('abcdefghijklmnopqrstuvwxyzABCDEFGHLIJKLMNOPQRSTUVWXYZ0123456789-_\ '));
	}

	public function test_rule_numeric()
	{
		$this->assertTrue($this->form_validation->numeric('0'));
		$this->assertTrue($this->form_validation->numeric('12314'));
		$this->assertTrue($this->form_validation->numeric('-42'));

		$this->assertFalse($this->form_validation->numeric('123a'));
		$this->assertFalse($this->form_validation->numeric('--1'));
	}

	public function test_rule_integer()
	{
		$this->assertTrue($this->form_validation->integer('0'));
		$this->assertTrue($this->form_validation->integer('42'));
		$this->assertTrue($this->form_validation->integer('-1'));

		$this->assertFalse($this->form_validation->integer('124a'));
		$this->assertFalse($this->form_validation->integer('1.9'));
		$this->assertFalse($this->form_validation->integer('--1'));
	}

	public function test_rule_decimal()
	{
		$this->assertTrue($this->form_validation->decimal('1.0'));
		$this->assertTrue($this->form_validation->decimal('-0.98'));

		$this->assertFalse($this->form_validation->decimal('0'));
		$this->assertFalse($this->form_validation->decimal('1.0a'));
		$this->assertFalse($this->form_validation->decimal('-i'));
		$this->assertFalse($this->form_validation->decimal('--1'));
	}

	public function test_rule_is_natural()
	{
		$this->assertTrue($this->form_validation->is_natural('0'));
		$this->assertTrue($this->form_validation->is_natural('12'));

		$this->assertFalse($this->form_validation->is_natural('42a'));
		$this->assertFalse($this->form_validation->is_natural('-1'));
	}

	public function test_rule_is_natural_no_zero()
	{
		$this->assertTrue($this->form_validation->is_natural_no_zero('42'));

		$this->assertFalse($this->form_validation->is_natural_no_zero('0'));
		$this->assertFalse($this->form_validation->is_natural_no_zero('42a'));
		$this->assertFalse($this->form_validation->is_natural_no_zero('-1'));
	}

	public function test_rule_valid_url()
	{
		$this->assertTrue($this->form_validation->valid_url('www.codeigniter.com'));
		$this->assertTrue($this->form_validation->valid_url('http://codeigniter.com'));

		// https://bugs.php.net/bug.php?id=51192
		$this->assertTrue($this->form_validation->valid_url('http://accept-dashes.tld'));
		$this->assertFalse($this->form_validation->valid_url('http://reject_underscores.tld'));

		// https://github.com/bcit-ci/CodeIgniter/issues/4415
		$this->assertTrue($this->form_validation->valid_url('http://[::1]/ipv6'));

		// URI scheme case-sensitivity: https://github.com/bcit-ci/CodeIgniter/pull/4758
		$this->assertTrue($this->form_validation->valid_url('HtTp://127.0.0.1/'));

		// https://github.com/bcit-ci/CodeIgniter/issues/5755
		$this->assertFalse($this->form_validation->valid_url('1'));

		$this->assertFalse($this->form_validation->valid_url('htt://www.codeIgniter.com'));
		$this->assertFalse($this->form_validation->valid_url(''));
		$this->assertFalse($this->form_validation->valid_url('code igniter'));
	}

	public function test_rule_valid_url_integer_without_deprecation()
	{
		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $severity.': '.$message;
			return TRUE;
		}, E_DEPRECATED);

		try
		{
			$result = $this->form_validation->valid_url(123);
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertFalse($result);
		$this->assertSame(array(), $errors);
	}

	public function test_rule_valid_email()
	{
		$this->assertTrue($this->form_validation->valid_email('email@sample.com'));
		$this->assertFalse($this->form_validation->valid_email('email@sample.com foo bar'));
		$this->assertFalse($this->form_validation->valid_email('valid_email', '@sample.com'));
		$this->assertFalse($this->form_validation->valid_email('user@'));
		$this->assertFalse($this->form_validation->valid_email('@'));
	}

	public function test_rule_valid_emails()
	{
		$this->assertTrue($this->form_validation->valid_emails('1@sample.com,2@sample.com'));
		$this->assertTrue($this->form_validation->valid_emails('email@sample.com'));

		$this->assertFalse($this->form_validation->valid_emails('valid_email', '@sample.com'));
		$this->assertFalse($this->form_validation->valid_emails('@sample.com,2@sample.com,validemail@email.ca'));
		$this->assertFalse($this->form_validation->valid_emails('user@,good@example.com'));
	}

	public function test_rule_valid_ip()
	{
		$this->assertTrue($this->form_validation->valid_ip('127.0.0.1'));
		$this->assertTrue($this->form_validation->valid_ip('127.0.0.1', 'ipv4'));
		$this->assertTrue($this->form_validation->valid_ip('2001:0db8:85a3:0000:0000:8a2e:0370:7334'));
		$this->assertTrue($this->form_validation->valid_ip('2001:0db8:85a3:0000:0000:8a2e:0370:7334', 'ipv6'));

		$this->assertFalse($this->form_validation->valid_ip('2001:0db8:85a3:0000:0000:8a2e:0370:7334', 'ipv4'));
		$this->assertFalse($this->form_validation->valid_ip('127.0.0.1', 'ipv6'));
		$this->assertFalse($this->form_validation->valid_ip('H001:0db8:85a3:0000:0000:8a2e:0370:7334'));
		$this->assertFalse($this->form_validation->valid_ip('127.0.0.259'));
	}

	public function test_rule_valid_base64()
	{
		$this->assertTrue($this->form_validation->valid_base64(base64_encode('string')));

		$this->assertFalse($this->form_validation->valid_base64('FA08GG'));
	}

	public function test_rule_is_unique()
	{
		// Without a database connection, uniqueness cannot be verified.
		$this->assertFalse($this->form_validation->is_unique('alice', 'users.username'));

		$db = new Form_validation_test_DB();
		$this->ci_instance_var('db', $db);

		$this->assertTrue($this->form_validation->is_unique('alice', 'users.username'));
		$this->assertSame(array(1), $db->limit_calls);
		$this->assertSame(
			array(array('users', array('username' => 'alice'))),
			$db->get_where_calls
		);

		$db->row_count = 1;
		$this->assertFalse($this->form_validation->is_unique('alice', 'users.username'));
		$this->assertSame(array(1, 1), $db->limit_calls);
		$this->assertCount(2, $db->get_where_calls);

		// Exercise the rule through run() as well.
		$db->row_count = 0;
		$db->limit_calls = array();
		$db->get_where_calls = array();
		$rules = array(
			array('field' => 'email', 'label' => 'Email', 'rules' => 'is_unique[users.email]')
		);

		$this->assertTrue($this->run_rules($rules, array('email' => 'new@example.com')));
		$this->assertSame(array(1), $db->limit_calls);
		$this->assertSame(
			array(array('users', array('email' => 'new@example.com'))),
			$db->get_where_calls
		);

		$db->row_count = 1;
		$this->assertFalse($this->run_rules($rules, array('email' => 'existing@example.com')));
		$this->assertSame(
			array(
				array('users', array('email' => 'new@example.com')),
				array('users', array('email' => 'existing@example.com'))
			),
			$db->get_where_calls
		);
		$errors = $this->form_validation->error_array();
		$this->assertArrayHasKey('email', $errors);
		$this->assertNotSame('', $errors['email']);
	}

	public function test_set_data()
	{
		$data = array('field' => 'some_data');
		$this->form_validation->set_data($data);
		$this->form_validation->set_rules('field', 'label', 'required');
		$this->assertTrue($this->form_validation->run());

		// Test with empty array
		$_POST = array();
		$this->form_validation->reset_validation();
		$data = array('field' => 'some_data');
		$this->form_validation->set_data($data);
		// This should do nothing. Old data will still be used
		$this->form_validation->set_data(array());
		$this->form_validation->set_rules('field', 'label', 'required');
		$this->assertTrue($this->form_validation->run());
	}

	public function test_set_rules_null_label()
	{
		$this->form_validation->reset_validation();
		$this->form_validation->set_message('required', 'The {field} field is required.');

		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $severity.': '.$message;
			return TRUE;
		}, E_DEPRECATED);

		try
		{
			$this->form_validation->set_rules('foo', NULL, 'required');
			$this->form_validation->set_data(array('foo' => ''));
			$this->form_validation->run();
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertSame(array(), $errors);
		$this->assertSame('<p>The foo field is required.</p>', $this->form_validation->error('foo'));
	}

	// --------------------------------------------------------------------

	public function test_set_message()
	{
		$err_message = 'What a terrible error!';
		$rules = array(
			array(
				'field' => 'req_field',
				'label' => 'label',
				'rules' => 'required'
			)
		);
		$errorless_data = array('req_field' => 'some text');
		$erroneous_data = array('req_field' => '');

		$this->form_validation->set_message('required', $err_message);
		$this->form_validation->set_data($erroneous_data);
		$this->form_validation->set_rules($rules);
		$this->form_validation->run();
		$this->assertEquals('<p>'.$err_message.'</p>', $this->form_validation->error('req_field'));

		$this->form_validation->reset_validation();
		$this->form_validation->set_message('required', $err_message);
		$this->form_validation->set_data($errorless_data);
		$this->form_validation->set_rules($rules);
		$this->form_validation->run();
		$this->assertEquals('', $this->form_validation->error('req_field'));
	}

	public function test_set_error_delimiters()
	{
		$prefix = '<div class="error">';
		$suffix = '</div>';
		$this->form_validation->set_error_delimiters($prefix, $suffix);
		$this->form_validation->set_rules('foo', 'label', 'required');
		$_POST = array('foo' => '');
		$this->form_validation->run();
		$error_msg = $this->form_validation->error('foo');

		$this->assertStringStartsWith($prefix, $error_msg);
		$this->assertTrue(strrpos($error_msg, $suffix, -strlen($suffix)) === (strlen($error_msg) - strlen($suffix)));

		$_POST = array();
	}

	public function test_error_array()
	{
		$error_message = 'What a terrible error!';
		$this->form_validation->set_message('required', $error_message);
		$this->form_validation->set_rules('foo', 'label', 'required');
		$_POST = array('foo' => '');
		$this->form_validation->run();
		$error_array = $this->form_validation->error_array();
		$this->assertEquals($error_message, $error_array['foo']);

		$_POST = array();
	}

	public function test_error_string()
	{
		$error_message = 'What a terrible error!';
		$prefix_default = '<foo>';
		$suffix_default = '</foo>';
		$prefix_test = '<bar>';
		$suffix_test = '</bar>';
		$this->form_validation->set_error_delimiters($prefix_default, $suffix_default);
		$this->form_validation->set_message('required', $error_message);
		$this->form_validation->set_rules('foo', 'label', 'required');
		$_POST = array('foo' => '');
		$this->form_validation->run();

		$this->assertEquals($prefix_default.$error_message.$suffix_default."\n", $this->form_validation->error_string());
		$this->assertEquals($prefix_test.$error_message.$suffix_default."\n", $this->form_validation->error_string($prefix_test, ''));
		$this->assertEquals($prefix_default.$error_message.$suffix_test."\n", $this->form_validation->error_string('', $suffix_test));
		$this->assertEquals($prefix_test.$error_message.$suffix_test."\n", $this->form_validation->error_string($prefix_test, $suffix_test));

		$this->form_validation->reset_validation();
		$this->form_validation->set_rules('foo', 'label', 'required');
		$_POST = array('foo' => 'bar');
		$this->form_validation->run();
		$this->assertEquals('', $this->form_validation->error_string());

		$_POST = array();
	}

	public function test_run()
	{
		// form_validation->run() is tested in many of the other unit tests
		// This test will only test run(group='') when group is not empty
		$config = array(
			'pass' => array(
				array(
					'field' => 'username',
					'label' => 'user',
					'rules' => 'alpha_numeric'
				)
			),
			'fail' => array(
				array(
					'field' => 'username',
					'label' => 'user',
					'rules' => 'alpha'
				)
			)
		);
		$_POST = array('username' => 'foo42');
		$form_validation = new CI_Form_validation($config);
		$this->assertTrue($form_validation->run('pass'));

		$form_validation = new CI_Form_validation($config);
		$this->assertFalse($form_validation->run('fail'));

		$_POST = array();
	}

	public function test_has_rule()
	{
		$this->form_validation->set_rules('foo', 'label', 'required');

		$this->assertTrue($this->form_validation->has_rule('foo'));
		$this->assertFalse($this->form_validation->has_rule('bar'));
	}

	public function test_set_value()
	{
		$default = 'default';
		$this->form_validation->set_rules('foo', 'label', 'required');
		$this->form_validation->set_rules('bar[]', 'label', 'required');

		// No post data yet: should return the default value provided
		$this->assertEquals($default, $this->form_validation->set_value('foo', $default));
		$_POST = array('foo' => 'foo', 'bar' => array('bar1', 'bar2'));
		$this->form_validation->run();
		$this->assertEquals('foo', $this->form_validation->set_value('foo', $default));
		$this->assertEquals('bar1', $this->form_validation->set_value('bar[]', $default));
		$this->assertEquals('bar2', $this->form_validation->set_value('bar[]', $default));

		$_POST = array();
	}

	public function test_set_select()
	{
		// Test 1: No options selected
		$this->form_validation->run();

		$this->assertEquals('', $this->form_validation->set_select('select', 'foo'));
		$this->assertEquals(' selected="selected"', $this->form_validation->set_select('select', 'bar', TRUE));

		// Test 2: 1 option selected
		$this->form_validation->reset_validation();
		$this->form_validation->set_rules('select', 'label', 'alpha_numeric');
		$_POST = array('select' => 'foo');
		$this->form_validation->run();

		$this->assertEquals(' selected="selected"', $this->form_validation->set_select('select', 'foo'));
		$this->assertEquals(' selected="selected"', $this->form_validation->set_select('select', 'foo', TRUE));
		$this->assertEquals('', $this->form_validation->set_select('select', 'bar'));
		$this->assertEquals('', $this->form_validation->set_select('select', 'bar', TRUE));

		// Test 3: Multiple options selected
		$this->form_validation->reset_validation();
		$this->form_validation->set_rules('select[]', 'label', 'alpha_numeric');
		$_POST = array('select' => array('foo', 'bar'));
		$this->form_validation->run();

		$this->assertEquals(' selected="selected"', $this->form_validation->set_select('select[]', 'foo'));
		$this->assertEquals(' selected="selected"', $this->form_validation->set_select('select[]', 'foo', TRUE));
		$this->assertEquals(' selected="selected"', $this->form_validation->set_select('select[]', 'bar'));
		$this->assertEquals(' selected="selected"', $this->form_validation->set_select('select[]', 'bar', TRUE));
		$this->assertEquals('', $this->form_validation->set_select('select[]', 'foobar'));
		$this->assertEquals('', $this->form_validation->set_select('select[]', 'foobar', TRUE));

		$_POST = array();
	}

	public function test_set_radio()
	{
		// Test 1: No options selected
		$this->form_validation->run();

		$this->assertEquals('', $this->form_validation->set_radio('select', 'foo'));
		// Default should only work when no rules are set
		$this->assertEquals(' checked="checked"', $this->form_validation->set_radio('select', 'bar', TRUE));

		// Test 2: 1 option selected
		$this->form_validation->reset_validation();
		$this->form_validation->set_rules('select', 'label', 'alpha_numeric');
		$_POST = array('select' => 'foo');
		$this->form_validation->run();

		$this->assertEquals(' checked="checked"', $this->form_validation->set_radio('select', 'foo'));
		$this->assertEquals(' checked="checked"', $this->form_validation->set_radio('select', 'foo', TRUE));
		$this->assertEquals('', $this->form_validation->set_radio('select', 'bar'));
		$this->assertEquals('', $this->form_validation->set_radio('select', 'bar', TRUE));

		// Test 3: Multiple options checked
		$this->form_validation->reset_validation();
		$this->form_validation->set_rules('select[]', 'label', 'alpha_numeric');
		$_POST = array('select' => array('foo', 'bar'));
		$this->form_validation->run();

		$this->assertEquals(' checked="checked"', $this->form_validation->set_radio('select[]', 'foo'));
		$this->assertEquals(' checked="checked"', $this->form_validation->set_radio('select[]', 'foo', TRUE));
		$this->assertEquals(' checked="checked"', $this->form_validation->set_radio('select[]', 'bar'));
		$this->assertEquals(' checked="checked"', $this->form_validation->set_radio('select[]', 'bar', TRUE));
		$this->assertEquals('', $this->form_validation->set_radio('select[]', 'foobar'));
		$this->assertEquals('', $this->form_validation->set_radio('select[]', 'foobar', TRUE));

		$_POST = array();
	}

	public function test_set_checkbox()
	{
		// Test 1: No options selected
		$this->form_validation->run();

		$this->assertEquals('', $this->form_validation->set_checkbox('select', 'foo'));
		$this->assertEquals(' checked="checked"', $this->form_validation->set_checkbox('select', 'bar', TRUE));

		// Test 2: 1 option selected
		$this->form_validation->reset_validation();
		$this->form_validation->set_rules('select', 'label', 'alpha_numeric');
		$_POST = array('select' => 'foo');
		$this->form_validation->run();

		$this->assertEquals(' checked="checked"', $this->form_validation->set_checkbox('select', 'foo'));
		$this->assertEquals(' checked="checked"', $this->form_validation->set_checkbox('select', 'foo', TRUE));
		$this->assertEquals('', $this->form_validation->set_checkbox('select', 'bar'));
		$this->assertEquals('', $this->form_validation->set_checkbox('select', 'bar', TRUE));

		// Test 3: Multiple options selected
		$this->form_validation->reset_validation();
		$this->form_validation->set_rules('select[]', 'label', 'alpha_numeric');
		$_POST = array('select' => array('foo', 'bar'));
		$this->form_validation->run();

		$this->assertEquals(' checked="checked"', $this->form_validation->set_checkbox('select[]', 'foo'));
		$this->assertEquals(' checked="checked"', $this->form_validation->set_checkbox('select[]', 'foo', TRUE));
		$this->assertEquals(' checked="checked"', $this->form_validation->set_checkbox('select[]', 'bar'));
		$this->assertEquals(' checked="checked"', $this->form_validation->set_checkbox('select[]', 'bar', TRUE));
		$this->assertEquals('', $this->form_validation->set_checkbox('select[]', 'foobar'));
		$this->assertEquals('', $this->form_validation->set_checkbox('select[]', 'foobar', TRUE));

		$_POST = array();
	}

	public function test_regex_match()
	{
		$regex = '/f[a-zA-Z]+/';
		$this->assertTrue($this->form_validation->regex_match('foo', $regex));
		$this->assertFalse($this->form_validation->regex_match('bar', $regex));
	}

	public function test_prep_for_form()
	{
		$this->form_validation->reset_validation();
		$error_msg_unprepped = '<error =\'foobar\'">';
		$error_msg_prepped = '&lt;error =&#39;foobar&#39;&quot;&gt;';
		$this->form_validation->set_rules('foo', 'label', 'required', array('required' => $error_msg_unprepped));
		$_POST = array('foo' => '');
		$this->form_validation->run();
		$error_arr = $this->form_validation->error_array();

		$this->assertEquals('', $this->form_validation->prep_for_form(''));
		$this->assertEquals(array('foo' => $error_msg_prepped), $this->form_validation->prep_for_form($error_arr));
	}

	public function test_prep_url()
	{
		$this->assertEquals('', $this->form_validation->prep_url(''));
		$this->assertEquals('http://codeigniter.com', $this->form_validation->prep_url('codeigniter.com'));
		$this->assertEquals('https://codeigniter.com', $this->form_validation->prep_url('https://codeigniter.com'));
		$this->assertEquals('http://codeigniter.com', $this->form_validation->prep_url('http://codeigniter.com'));
		$this->assertEquals('http://www.codeigniter.com', $this->form_validation->prep_url('www.codeigniter.com'));
	}

	public function test_encode_php_tags()
	{
		$this->assertEquals("&lt;?php", $this->form_validation->encode_php_tags('<?php'));
		$this->assertEquals('?&gt;', $this->form_validation->encode_php_tags('?>'));
	}

	public function test_valid_mac()
	{
		$this->assertTrue($this->form_validation->valid_mac('00:1A:2B:3C:4D:5E'));
		$this->assertTrue($this->form_validation->valid_mac('00-1a-2b-3c-4d-5e'));
		$this->assertTrue($this->form_validation->valid_mac('0123.4567.89ab'));
		$this->assertTrue($this->form_validation->valid_mac('0123.4567.89AB'));

		$this->assertFalse($this->form_validation->valid_mac('00:1A:2B:3C:4D'));
		$this->assertFalse($this->form_validation->valid_mac('00:1A-2B:3C:4D:5E'));
		$this->assertFalse($this->form_validation->valid_mac('00:1G:2B:3C:4D:5E'));
		$this->assertFalse($this->form_validation->valid_mac('001A2B3C4D5E'));
		$this->assertFalse($this->form_validation->valid_mac('0123.4567.89'));
		$this->assertFalse($this->form_validation->valid_mac('0123-4567.89ab'));
		$this->assertFalse($this->form_validation->valid_mac(''));
	}

	// --------------------------------------------------------------------

	public function test_valid_mac_legacy_branch()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
function is_php(\$version) { return FALSE; }
define('BASEPATH', {$project_base}.'system/');
require BASEPATH.'libraries/Form_validation.php';
class Test_CI_Form_validation extends CI_Form_validation {
	public function __construct() {}
}
\$validator = new Test_CI_Form_validation();
\$cases = array(
	array('00:1A:2B:3C:4D:5E', TRUE),
	array('00-1a-2b-3c-4d-5e', TRUE),
	array('0123.4567.89ab', TRUE),
	array('00:1A:2B:3C:4D', FALSE),
	array('00:1A-2B:3C:4D:5E', FALSE),
	array('00:1G:2B:3C:4D:5E', FALSE),
	array('001A2B3C4D5E', FALSE),
	array('0123.4567.89', FALSE),
	array('', FALSE)
);
foreach (\$cases as \$case)
{
	echo (\$validator->valid_mac(\$case[0]) === \$case[1] ? '.' : 'F');
}
PHP;
		$result = $this->run_php_cli($script);

		if ($result === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $result['exit_code'], $result['stderr']);
		$this->assertSame('.........', $result['output']);
	}

	// --------------------------------------------------------------------

	public function test_valid_mac_lang_line()
	{
		$lang = $this->lang('form_validation');
		$this->assertArrayHasKey('form_validation_valid_mac', $lang);
		$this->assertSame('The {field} field must contain a valid MAC.', $lang['form_validation_valid_mac']);
	}

	// --------------------------------------------------------------------

	public function test_constructor_error_delimiters_and_config_rule_groups()
	{
		$lang = $this->ci_instance_var('lang');
		$lang->language = $this->lang('form_validation');

		$uri = new Form_validation_test_URI();
		$router = new Form_validation_test_Router();
		$this->ci_instance_var('uri', $uri);
		$this->ci_instance_var('router', $router);

		$config = array(
			'error_prefix' => '[',
			'error_suffix' => ']',
			'group' => array(
				array('field' => 'username', 'label' => 'Username', 'rules' => 'required')
			),
			'welcome/index' => array(
				array('field' => 'username', 'label' => 'Username', 'rules' => 'required')
			)
		);

		$validator = new CI_Form_validation($config);
		$validator->set_message('required', 'Required');
		$uri->ruri = 'group';
		$_POST = array('username' => '');
		$this->assertFalse($validator->run());
		$this->assertSame('[Required]', $validator->error('username'));

		// When the URI group does not exist, fall back to controller/method.
		$validator = new CI_Form_validation($config);
		$validator->set_message('required', 'Required');
		$uri->ruri = 'not/a/group';
		$_POST = array('username' => '');
		$this->assertFalse($validator->run());
		$this->assertSame('[Required]', $validator->error('username'));

		// An unmatched group with malformed rule rows logs and returns FALSE.
		$validator = new CI_Form_validation(array(
			'error_prefix' => '[',
			'error_suffix' => ']',
			'other' => array(
				array('field' => 'username', 'label' => 'Username', 'rules' => 'required')
			)
		));
		$uri->ruri = 'not/a/group';
		$_POST = array('username' => '');
		$this->assertFalse($validator->run());
		$_POST = array();
	}

	// --------------------------------------------------------------------

	public function test_set_rules_edge_cases_and_array_fields()
	{
		$this->form_validation->reset_validation();
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$this->form_validation->set_rules('foo', 'Foo', 'required');
		$this->assertFalse($this->form_validation->has_rule('foo'));
		$_SERVER['REQUEST_METHOD'] = 'POST';

		$this->form_validation->reset_validation();
		$this->form_validation->set_rules(array(
			array('field' => 'missing_rules'),
			array('rules' => 'required'),
			array('field' => 'valid', 'label' => 'Valid', 'rules' => 'required')
		));
		$this->assertFalse($this->form_validation->has_rule('missing_rules'));
		$this->assertTrue($this->form_validation->has_rule('valid'));

		$this->form_validation->reset_validation();
		$this->form_validation->set_rules('', 'Empty', 'required');
		$this->form_validation->set_rules('number_rule', 'Number', 42);
		$this->form_validation->set_rules('empty_rules', 'Empty', array());
		$this->assertFalse($this->form_validation->has_rule('number_rule'));
		$this->assertFalse($this->form_validation->has_rule('empty_rules'));

		$this->form_validation->reset_validation();
		$this->form_validation->set_rules(array(
			array('field' => 'user[profile][name]', 'label' => 'Name', 'rules' => 'required')
		));
		$_POST = array('user' => array('profile' => array('name' => 'Alice')));
		$this->assertTrue($this->form_validation->run());
		$this->assertSame('Alice', $_POST['user']['profile']['name']);
		$this->assertSame('Alice', $this->form_validation->set_value('user[profile][name]'));

		$this->form_validation->reset_validation();
		$this->form_validation->set_rules(array(
			array('field' => 'items[]', 'label' => 'Item', 'rules' => 'required')
		));
		$_POST = array('items' => array('one', 'two'));
		$this->assertTrue($this->form_validation->run());
		$this->assertSame('one', $this->form_validation->set_value('items[]'));
		$this->assertSame('two', $this->form_validation->set_value('items[]'));
		$_POST = array();
	}

	// --------------------------------------------------------------------

	public function test_array_field_empty_and_callable_transform()
	{
		$rules = array(
			array('field' => 'items[]', 'label' => 'Items', 'rules' => 'required')
		);
		$this->assertTrue($this->run_rules($rules, array('items' => array())));

		$validator = $this->form_validation;
		$validator->reset_validation();
		$validator->set_rules(array(
			array('field' => 'items[]', 'label' => 'Items', 'rules' => array(function ($value) {
				return strtoupper($value);
			}))
		));
		$_POST = array('items' => array('one', 'two'));
		$this->assertTrue($validator->run());
		$this->assertSame('ONE', $validator->set_value('items[]'));
		$this->assertSame('TWO', $validator->set_value('items[]'));
		$_POST = array();
	}

	// --------------------------------------------------------------------

	public function test_array_field_blank_value_repopulates_empty_string()
	{
		$this->form_validation->reset_validation();
		$this->form_validation->set_rules('address[city]', 'City', 'required');
		$_POST = array('address' => array('city' => ''));
		$this->assertFalse($this->form_validation->run());
		$this->assertSame('', $this->form_validation->set_value('address[city]', 'default value'));
		$this->assertSame('', $_POST['address']['city']);

		// Missing array keys still fall back to the default value.
		$this->form_validation->reset_validation();
		$this->form_validation->set_rules('address[city]', 'City', 'required');
		$_POST = array('address' => array('other' => 'value'));
		$this->assertFalse($this->form_validation->run());
		$this->assertSame('default value', $this->form_validation->set_value('address[city]', 'default value'));
		$_POST = array();
	}

	// --------------------------------------------------------------------

	public function test_array_field_scalar_parent_does_not_crash_repopulation()
	{
		$this->form_validation->reset_validation();
		$this->form_validation->set_rules('address[country]', 'Country', 'trim');
		$_POST = array('address' => '  scalar parent  ');
		$this->assertTrue($this->form_validation->run());
		$this->assertSame('  scalar parent  ', $_POST['address']);

		$this->form_validation->reset_validation();
		$this->form_validation->set_rules('address[country]', 'Country', 'is_numeric');
		$_POST = array('address' => 'scalar parent');
		$this->assertFalse($this->form_validation->run());
		$this->assertSame('scalar parent', $_POST['address']);
		$_POST = array();
	}

	// --------------------------------------------------------------------

	public function test_prepare_rules_isset_alias_and_run_skips_empty_rule_rows()
	{
		$prepare = new ReflectionMethod($this->form_validation, '_prepare_rules');
		if (PHP_VERSION_ID < 80100) { $prepare->setAccessible(TRUE); }
		$this->assertSame(array('isset'), $prepare->invoke($this->form_validation, array('isset')));
		$this->assertSame(array('required', 'isset'), $prepare->invoke($this->form_validation, array('isset', 'required')));

		$field_data = new ReflectionProperty($this->form_validation, '_field_data');
		if (PHP_VERSION_ID < 80100) { $field_data->setAccessible(TRUE); }
		$field_data->setValue($this->form_validation, array(
			'empty' => array(
				'field' => 'empty',
				'label' => 'Empty',
				'rules' => array(),
				'errors' => array(),
				'is_array' => FALSE,
				'keys' => array(),
				'postdata' => NULL,
				'error' => ''
			)
		));
		$_POST = array();
		$this->assertTrue($this->form_validation->run());
	}

	// --------------------------------------------------------------------

	public function test_invalid_rule_elements_are_ignored_without_deprecation()
	{
		$rules = array(
			array(
				'field' => 'foo',
				'label' => 'Foo',
				'rules' => array('required', NULL, 42, array('not', 'callable'))
			)
		);

		$this->assertTrue($this->run_rules($rules, array('foo' => 'bar')));
		$this->assertFalse($this->run_rules($rules, array('foo' => '')));
	}

	// --------------------------------------------------------------------

	public function test_valid_url_ipv6_legacy_branch()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
function is_php(\$version) { return FALSE; }
define('BASEPATH', {$project_base}.'system/');
require BASEPATH.'libraries/Form_validation.php';
class Form_validation_test_legacy_url extends CI_Form_validation {
	public function __construct() {}
}
\$validator = new Form_validation_test_legacy_url();
echo \$validator->valid_url('http://[::1]/ipv6') ? 'true' : 'false';
PHP;
		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('true', $response['output']);
	}

	// --------------------------------------------------------------------

	public function test_callbacks_and_callable_rules()
	{
		$current = $this->ci_instance();
		$controller = new Form_validation_test_Controller();
		$controller->config = $current->config;
		$controller->load = $current->load;
		$controller->lang = $current->lang;
		$controller->input = $current->input;
		$controller->uri = new Form_validation_test_URI();
		$controller->router = new Form_validation_test_Router();
		$this->ci_instance($controller);

		$validator = new CI_Form_validation();
		$validator->set_message('missing_callback', 'Missing callback');

		$validator->set_rules(array(
			array('field' => 'cb', 'label' => 'CB', 'rules' => 'callback_valid_callback[ok]'),
			array('field' => 'missing', 'label' => 'Missing', 'rules' => 'callback_missing_callback')
		));
		$_POST = array('cb' => 'ok', 'missing' => 'value');
		$this->assertFalse($validator->run());
		$this->assertSame('', $validator->error('cb'));
		$this->assertSame('<p>Missing callback</p>', $validator->error('missing'));

		$validator->reset_validation();
		$validator->set_rules('cb', 'CB', 'callback_valid_callback[ok]');
		$_POST = array('cb' => 'ok');
		$this->assertTrue($validator->run());

		// Closure callable.
		$validator->reset_validation();
		$validator->set_rules(array(
			array('field' => 'foo', 'label' => 'Foo', 'rules' => array(function ($value) {
				return $value === 'ok';
			}))
		));
		$_POST = array('foo' => 'ok');
		$this->assertTrue($validator->run());

		$validator->reset_validation();
		$validator->set_rules(array(
			array('field' => 'foo', 'label' => 'Foo', 'rules' => array(function ($value) {
				return $value === 'ok';
			}))
		));
		$_POST = array('foo' => 'bad');
		$this->assertFalse($validator->run());
		$this->assertStringContains('(Anonymous function)', $validator->error('foo'));

		// Named closure callable.
		$named = array('named_rule', function ($value) {
			return $value === 'yes';
		});
		$validator->reset_validation();
		$validator->set_rules(array(
			array('field' => 'foo', 'label' => 'Foo', 'rules' => array($named))
		));
		$_POST = array('foo' => 'no');
		$this->assertFalse($validator->run());
		$this->assertStringContains('(named_rule)', $validator->error('foo'));

		// Object method callable.
		$rule_object = new Form_validation_test_Rule();
		$validator->reset_validation();
		$validator->set_rules(array(
			array('field' => 'foo', 'label' => 'Foo', 'rules' => array(array($rule_object, 'check')))
		));
		$_POST = array('foo' => 'good');
		$this->assertTrue($validator->run());

		// Static method callable.
		$validator->reset_validation();
		$validator->set_rules(array(
			array('field' => 'foo', 'label' => 'Foo', 'rules' => array(array('Form_validation_test_Rule', 'static_check')))
		));
		$_POST = array('foo' => 'static');
		$this->assertTrue($validator->run());

		$validator->reset_validation();
		$validator->set_rules(array(
			array('field' => 'foo', 'label' => 'Foo', 'rules' => array(array('Form_validation_test_Rule', 'static_check')))
		));
		$_POST = array('foo' => 'bad');
		$this->assertFalse($validator->run());

		// Named static method callable.
		$validator->reset_validation();
		$validator->set_rules(array(
			array(
				'field' => 'foo',
				'label' => 'Foo',
				'rules' => array(array('static_named_rule', array('Form_validation_test_Rule', 'static_check')))
			)
		));
		$_POST = array('foo' => 'bad');
		$this->assertFalse($validator->run());
		$this->assertStringContains('(static_named_rule)', $validator->error('foo'));

		// Native PHP function fallback and processing of array fields.
		$validator->reset_validation();
		$validator->set_rules(array(
			array('field' => 'name', 'label' => 'Name', 'rules' => 'strtoupper'),
			array('field' => 'items[]', 'label' => 'Items', 'rules' => 'strtoupper')
		));
		$_POST = array('name' => 'alice', 'items' => array('one', 'two'));
		$this->assertTrue($validator->run());
		$this->assertSame('ALICE', $validator->set_value('name'));
		$this->assertSame('ONE', $validator->set_value('items[]'));
		$this->assertSame('TWO', $validator->set_value('items[]'));

		// Native PHP function returning FALSE.
		$validator->reset_validation();
		$validator->set_rules(array(
			array('field' => 'number', 'label' => 'Number', 'rules' => 'is_numeric')
		));
		$_POST = array('number' => 'abc');
		$this->assertFalse($validator->run());

		// Missing rule.
		$validator->reset_validation();
		$validator->set_rules(array(
			array('field' => 'foo', 'label' => 'Foo', 'rules' => 'no_such_rule')
		));
		$_POST = array('foo' => 'bar');
		$this->assertFalse($validator->run());
		$this->assertStringContains('(no_such_rule)', $validator->error('foo'));

		// Built-in method rule on an array field.
		$validator->reset_validation();
		$validator->set_rules(array(
			array('field' => 'items[]', 'label' => 'Items', 'rules' => 'alpha_numeric')
		));
		$_POST = array('items' => array('one', 'two'));
		$this->assertTrue($validator->run());
		$_POST = array();
	}

	// --------------------------------------------------------------------

	public function test_callback_object_defaults_to_the_ci_instance()
	{
		$this->assertSame(
			$this->ci_instance(),
			$this->form_validation->callback_object()
		);
	}

	public function test_set_callback_object_redirects_callback_lookup()
	{
		$this->form_validation->set_callback_object(new Form_validation_test_Callbacks());

		$this->assertTrue($this->run_rules(
			array(array('field' => 'foo', 'label' => 'Foo', 'rules' => 'callback_is_the_word_ok')),
			array('foo' => 'ok')
		));

		$this->assertFalse($this->run_rules(
			array(array('field' => 'foo', 'label' => 'Foo', 'rules' => 'callback_is_the_word_ok')),
			array('foo' => 'nope')
		));
	}

	public function test_set_callback_object_leaves_the_ci_reference_alone()
	{
		$before = $this->ci_instance();

		$this->form_validation->set_callback_object(new Form_validation_test_Callbacks());

		$this->assertSame($before, $this->ci_instance());
		$this->assertNotSame($this->ci_instance(), $this->form_validation->callback_object());
	}

	public function test_set_callback_object_null_restores_the_ci_instance()
	{
		$this->form_validation->set_callback_object(new Form_validation_test_Callbacks());
		$this->form_validation->set_callback_object(NULL);

		$this->assertSame($this->ci_instance(), $this->form_validation->callback_object());
	}

	public function test_set_callback_object_ignores_a_non_object()
	{
		$this->form_validation->set_callback_object('not an object');

		$this->assertSame($this->ci_instance(), $this->form_validation->callback_object());
	}

	public function test_set_callback_object_is_chainable()
	{
		$this->assertSame(
			$this->form_validation,
			$this->form_validation->set_callback_object(new Form_validation_test_Callbacks())
		);
	}

	public function test_a_missing_callback_still_fails_rather_than_erroring()
	{
		$this->form_validation->set_callback_object(new Form_validation_test_Callbacks());

		$this->assertFalse($this->run_rules(
			array(array('field' => 'foo', 'label' => 'Foo', 'rules' => 'callback_no_such_method')),
			array('foo' => 'ok')
		));
	}

	// --------------------------------------------------------------------

	public function test_error_messages_language_and_validation_helpers()
	{
		$lang = $this->ci_instance_var('lang');
		$lang->language = array();

		$this->assertTrue($this->form_validation->required(array('x')));
		$this->assertFalse($this->form_validation->required(array()));
		$this->assertSame('foo.jpg', $this->form_validation->strip_image_tags('<img src="foo.jpg" alt="x">'));

		$lang->language = $this->lang('form_validation');
		$lang->language['translated_label'] = 'Translated Label';

		$validator = new CI_Form_validation();
		$validator->set_rules('foo', 'lang:translated_label', 'required');
		$_POST = array('foo' => '');
		$this->assertFalse($validator->run());
		$this->assertSame('<p>The Translated Label field is required.</p>', $validator->error('foo'));

		$validator->reset_validation();
		$validator->set_rules('foo', 'lang:missing_label', 'required');
		$_POST = array('foo' => '');
		$this->assertFalse($validator->run());
		$this->assertSame('<p>The missing_label field is required.</p>', $validator->error('foo'));

		// Deprecated non-prefixed language key.
		$lang->language = array('required' => 'Legacy {field} message');
		$validator->reset_validation();
		$validator->set_rules('foo', 'Foo', 'required');
		$_POST = array('foo' => '');
		$this->assertFalse($validator->run());
		$this->assertSame('<p>Legacy Foo message</p>', $validator->error('foo'));

		// Legacy %s placeholder message via set_message().
		$validator->reset_validation();
		$validator->set_message('required', 'Legacy %s is %s');
		$validator->set_rules('foo', 'Foo', 'required');
		$_POST = array('foo' => '');
		$this->assertFalse($validator->run());
		$this->assertSame('<p>Legacy Foo is </p>', $validator->error('foo'));

		// No message available at all.
		$lang->language = array();
		$validator->reset_validation();
		$validator->set_rules('foo', 'Foo', 'required');
		$_POST = array('foo' => '');
		$this->assertFalse($validator->run());
		$this->assertStringContains('(required)', $validator->error('foo'));

		// Rule parameter uses another field's translated label.
		$lang->language = array(
			'form_validation_matches' => 'The {field} field must match {param}.',
			'form_validation_required' => 'Required',
			'translated_label' => 'Password Label'
		);
		$validator->reset_validation();
		$validator->set_rules(array(
			array('field' => 'password', 'label' => 'lang:translated_label', 'rules' => 'required'),
			array('field' => 'confirm', 'label' => 'Confirm', 'rules' => 'matches[password]')
		));
		$_POST = array('password' => 'secret', 'confirm' => 'other');
		$this->assertFalse($validator->run());
		$this->assertSame('<p>The Confirm field must match Password Label.</p>', $validator->error('confirm'));
		$_POST = array();
	}

	// --------------------------------------------------------------------

	/**
	 * Run rules
	 *
	 * Helper method to set rules and run them at once, not
	 * an actual test case.
	 */
	public function run_rules($rules, $values)
	{
		$this->form_validation->reset_validation();
		$_POST = array();
		$this->form_validation->set_rules($rules);

		foreach ($values as $field => $value)
		{
			$_POST[$field] = $value;
		}

		$valid = $this->form_validation->run();
		$_POST = array();

		return $valid;
	}
}
