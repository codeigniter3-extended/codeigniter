<?php

class Security_helper_test extends CI_TestCase {

	function setUp()
	{
		$this->helper('security');
		$obj = new stdClass;
		$obj->security = new Mock_Core_Security();
		$this->ci_instance($obj);
	}

	function test_xss_clean()
	{
		$this->assertEquals('foo', xss_clean('foo'));

		$this->assertEquals("Hello, i try to [removed]alert&#40;'Hack'&#41;;[removed] your site", xss_clean("Hello, i try to <script>alert('Hack');</script> your site"));
	}

	function test_sanitize_filename()
	{
		$this->assertEquals('hello.doc', sanitize_filename('hello.doc'));

		$filename = './<!--foo-->';
		$this->assertEquals('foo', sanitize_filename($filename));
	}

	function test_do_hash()
	{
		$md5 = md5('foo');
		$sha1 = sha1('foo');

		$algos = hash_algos();
		$algo_results = array();
		foreach ($algos as $k => $v)
		{
			$algo_results[$v] = hash($v, 'foo');
		}

		$this->assertEquals($sha1, do_hash('foo'));
		$this->assertEquals($sha1, do_hash('foo', 'sha1'));
		$this->assertEquals($md5, do_hash('foo', 'md5'));
		$this->assertEquals($md5, do_hash('foo', 'foobar'));

		// Test each algorithm available to PHP
		foreach ($algo_results as $algo => $result)
		{
			$this->assertEquals($result, do_hash('foo', $algo));
		}
	}

	function test_strip_image_tags()
	{
		$this->assertEquals('http://example.com/spacer.gif', strip_image_tags('http://example.com/spacer.gif'));

		$this->assertEquals('http://example.com/spacer.gif', strip_image_tags('<img src="http://example.com/spacer.gif" alt="Who needs CSS when you have a spacer.gif?" />'));
	}

	function test_encode_php_tags()
	{
		$this->assertEquals('&lt;? echo $foo; ?&gt;', encode_php_tags('<? echo $foo; ?>'));
	}

	function test_null_security_helper_inputs_without_php_errors()
	{
		$hash = $this->ci_call_without_php_errors(function ()
		{
			return do_hash(NULL, NULL);
		});
		$encoded = $this->ci_call_without_php_errors(function ()
		{
			return encode_php_tags(NULL);
		});

		$this->assertSame(md5(''), $hash);
		$this->assertSame('', $encoded);
	}

	function test_scalar_security_helper_inputs_without_php_errors()
	{
		$result = $this->ci_call_without_php_errors(function ()
		{
			return array(
				'hash_int' => do_hash(123, 456),
				'hash_false' => do_hash(FALSE, 'SHA1'),
				'hash_type_int' => do_hash('foo', 123),
				'encoded_int' => encode_php_tags(123),
				'encoded_false' => encode_php_tags(FALSE),
				'stripped_int' => strip_image_tags(123),
				'stripped_false' => strip_image_tags(FALSE)
			);
		});

		$this->assertSame(md5('123'), $result['hash_int']);
		$this->assertSame(sha1(''), $result['hash_false']);
		$this->assertSame(md5('foo'), $result['hash_type_int']);
		$this->assertSame('123', $result['encoded_int']);
		$this->assertSame('', $result['encoded_false']);
		$this->assertSame('123', $result['stripped_int']);
		$this->assertSame('', $result['stripped_false']);
	}

}