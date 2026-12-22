<?php

class String_helper_test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('string');
	}

	public function test_strip_slashes()
	{
		$expected = array(
			"Is your name O'reilly?",
			"No, my name is O'connor."
		);

		$str = array(
			"Is your name O\'reilly?",
			"No, my name is O\'connor."
		);

		$this->assertEquals($expected, strip_slashes($str));
	}

	public function test_trim_slashes()
	{
		$strs = array(
			'//Slashes//\/'	=> 'Slashes//\\',
			'/var/www/html/'	=> 'var/www/html'
		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, trim_slashes($str));
		}
	}

	// --------------------------------------------------------------------

	public function test_strip_quotes()
	{
		$strs = array(
			'"me oh my!"'		=> 'me oh my!',
			"it's a winner!"	=> 'its a winner!',
		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, strip_quotes($str));
		}
	}

	// --------------------------------------------------------------------

	public function test_quotes_to_entities()
	{
		$strs = array(
			'"me oh my!"'		=> '&quot;me oh my!&quot;',
			"it's a winner!"	=> 'it&#39;s a winner!',
		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, quotes_to_entities($str));
		}
	}

	// --------------------------------------------------------------------

	public function test_reduce_double_slashes()
	{
		$strs = array(
			'http://codeigniter.com'		=> 'http://codeigniter.com',
			'//var/www/html/example.com/'	=> '/var/www/html/example.com/',
			'/var/www/html//index.php'		=> '/var/www/html/index.php'
		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, reduce_double_slashes($str));
		}
	}

	// --------------------------------------------------------------------

	public function test_reduce_multiples()
	{
		$strs = array(
			'Fred, Bill,, Joe, Jimmy'	=> 'Fred, Bill, Joe, Jimmy',
			'Ringo, John, Paul,,'		=> 'Ringo, John, Paul,'
		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, reduce_multiples($str));
		}

		$strs = array(
			'Fred, Bill,, Joe, Jimmy'	=> 'Fred, Bill, Joe, Jimmy',
			'Ringo, John, Paul,,'		=> 'Ringo, John, Paul'
		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, reduce_multiples($str, ',', TRUE));
		}
	}

	// --------------------------------------------------------------------

	public function test_repeater()
	{
		$strs = array(
			'a'			=> 'aaaaaaaaaa',
			'&nbsp;'	=> '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'<br>'		=> '<br><br><br><br><br><br><br><br><br><br>'

		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, repeater($str, 10));
		}
	}

	// --------------------------------------------------------------------

	public function test_random_string()
	{
		$this->assertEquals(16, strlen(random_string('alnum', 16)));
		$this->assertEquals(32, strlen(random_string('unique', 16)));
		$this->assertEquals('string', gettype(random_string('numeric', 16)));
	}

	// --------------------------------------------------------------------

	public function test_random_string_types()
	{
		$this->assertTrue(is_numeric(random_string('basic')));

		$patterns = array(
			'alpha' => '/^[a-zA-Z]{12}$/',
			'alnum' => '/^[a-zA-Z0-9]{12}$/',
			'numeric' => '/^[0-9]{12}$/',
			'nozero' => '/^[1-9]{12}$/'
		);

		foreach ($patterns as $type => $pattern)
		{
			$value = random_string($type, 12);
			$this->assertSame(1, preg_match($pattern, $value), $value);
		}

		foreach (array('unique', 'md5') as $type)
		{
			$value = random_string($type);
			$this->assertSame(1, preg_match('/^[0-9a-f]{32}$/', $value), $value);
		}

		foreach (array('encrypt', 'sha1') as $type)
		{
			$value = random_string($type);
			$this->assertSame(1, preg_match('/^[0-9a-f]{40}$/', $value), $value);
		}

		$this->assertNull(random_string('not-a-type'));
	}

	// --------------------------------------------------------------------

	public function test_strip_slashes_string_and_repeater_edge_cases()
	{
		$this->assertSame("O'Reilly", strip_slashes("O\\'Reilly"));
		$this->assertSame('', repeater('a', 0));
		$this->assertSame('', repeater('a', -2));
		$this->assertSame('abab', repeater('ab', 2));
	}

	// --------------------------------------------------------------------

	public function test_reduce_multiples_custom_character_and_trim()
	{
		$this->assertSame('a.b.c', reduce_multiples('..a..b...c..', '.', TRUE));
		$this->assertSame('.a.b', reduce_multiples('..a..b', '.', FALSE));
		$this->assertSame('a|b', reduce_multiples('a||b', '|', TRUE));
	}

	// --------------------------------------------------------------------

	public function test_increment_string()
	{
		$this->assertEquals('my-test_1', increment_string('my-test'));
		$this->assertEquals('my-test-1', increment_string('my-test', '-'));
		$this->assertEquals('file_5', increment_string('file_4'));
		$this->assertEquals('file-5', increment_string('file-4', '-'));
		$this->assertEquals('file-5', increment_string('file-4', '-'));
		$this->assertEquals('file-1', increment_string('file', '-', '1'));
		$this->assertEquals(124, increment_string('123', ''));
	}

	// --------------------------------------------------------------------

	public function test_alternator()
	{
		alternator();
		$this->assertSame('a', alternator('a', 'b', 'c'));
		$this->assertSame('b', alternator('a', 'b', 'c'));
		$this->assertSame('c', alternator('a', 'b', 'c'));
		$this->assertSame('a', alternator('a', 'b', 'c'));
		alternator();
		$this->assertSame('a', alternator('a', 'b', 'c'));
		alternator();
	}

}