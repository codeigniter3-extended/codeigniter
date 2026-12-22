<?php

class Text_helper_test extends CI_TestCase {

	private $_long_string;

	public function set_up()
	{
		defined('UTF8_ENABLED') OR define('UTF8_ENABLED', FALSE);
		$this->helper('text');

		$this->_long_string = 'Once upon a time, a framework had no tests.  It sad.  So some nice people began to write tests.  The more time that went on, the happier it became.  Everyone was happy.';
	}

	// ------------------------------------------------------------------------

	public function test_word_limiter()
	{
		$this->assertEquals('Once upon a time,&#8230;', word_limiter($this->_long_string, 4));
		$this->assertEquals('Once upon a time,&hellip;', word_limiter($this->_long_string, 4, '&hellip;'));
		$this->assertEquals('', word_limiter('', 4));
	}

	// ------------------------------------------------------------------------

	public function test_character_limiter()
	{
		$this->assertEquals('Once upon a time, a&#8230;', character_limiter($this->_long_string, 20));
		$this->assertEquals('Once upon a time, a&hellip;', character_limiter($this->_long_string, 20, '&hellip;'));
		$this->assertEquals('Short', character_limiter('Short', 20));
		$this->assertEquals('Short', character_limiter('Short', 5));
	}

	// ------------------------------------------------------------------------

	public function test_ascii_to_entities()
	{
		$strs = array(
			'“‘ “test”'			=> '&#8220;&#8216; &#8220;test&#8221;',
			'†¥¨ˆøåß∂ƒ©˙∆˚¬'	=> '&#8224;&#165;&#168;&#710;&#248;&#229;&#223;&#8706;&#402;&#169;&#729;&#8710;&#730;&#172;'
		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, ascii_to_entities($str));
		}
	}

	// ------------------------------------------------------------------------

	public function test_entities_to_ascii()
	{
		$strs = array(
			'&#8220;&#8216; &#8220;test&#8221;' => '“‘ “test”',
			'&#8224;&#165;&#168;&#710;&#248;&#229;&#223;&#8706;&#402;&#169;&#729;&#8710;&#730;&#172;' => '†¥¨ˆøåß∂ƒ©˙∆˚¬'
		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, entities_to_ascii($str));
		}
	}

	// ------------------------------------------------------------------------

	public function test_convert_accented_characters()
	{
		$this->ci_vfs_clone('application/config/foreign_chars.php');
		$this->assertEquals('AAAeEEEIIOOEUUUeY', convert_accented_characters('ÀÂÄÈÊËÎÏÔŒÙÛÜŸ'));
		$this->assertEquals('a e i o u n ue', convert_accented_characters('á é í ó ú ñ ü'));
	}

	// ------------------------------------------------------------------------

	public function test_censored_words()
	{
		$censored = array('boob', 'nerd', 'ass', 'fart');

		$strs = array(
			'Ted bobbled the ball' 			=> 'Ted bobbled the ball',
			'Jake is a nerdo'				=> 'Jake is a nerdo',
			'The borg will assimilate you'	=> 'The borg will assimilate you',
			'Did Mary Fart?'				=> 'Did Mary $*#?',
			'Jake is really a boob'			=> 'Jake is really a $*#'
		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, word_censor($str, $censored, '$*#'));
		}

		// test censored words being sent as a string
		$this->assertEquals('test', word_censor('test', 'test'));
	}

	// ------------------------------------------------------------------------

	public function test_highlight_code()
	{
		$expect = "<code><span style=\"color: #000000\">\n<span style=\"color: #0000BB\">&lt;?php&nbsp;var_dump</span><span style=\"color: #007700\">(</span><span style=\"color: #0000BB\">\$this</span><span style=\"color: #007700\">);&nbsp;</span><span style=\"color: #0000BB\">?&gt;&nbsp;</span>\n</span>\n</code>";

		$this->assertEquals($expect, highlight_code('<?php var_dump($this); ?>'));
	}

	// ------------------------------------------------------------------------

	public function test_highlight_phrase()
	{
		$strs = array(
			'this is a phrase'          => '<mark>this is</mark> a phrase',
			'this is another'           => '<mark>this is</mark> another',
			'Gimme a test, Sally'       => 'Gimme a test, Sally',
			'Or tell me what this is'   => 'Or tell me what <mark>this is</mark>',
			''                          => ''
		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, highlight_phrase($str, 'this is'));
		}

		$this->assertEquals('<strong>this is</strong> a strong test', highlight_phrase('this is a strong test', 'this is', '<strong>', '</strong>'));
	}

	// ------------------------------------------------------------------------

	public function test_ellipsize()
	{
		$strs = array(
			'0'		=> array(
				'this is my string'				=> '&hellip; my string',
				"here's another one"			=> '&hellip;nother one',
				'this one is just a bit longer'	=> '&hellip;bit longer',
				'short'							=> 'short'
			),
			'.5'	=> array(
				'this is my string'				=> 'this &hellip;tring',
				"here's another one"			=> "here'&hellip;r one",
				'this one is just a bit longer'	=> 'this &hellip;onger',
				'short'							=> 'short'
			),
			'1'	=> array(
				'this is my string'				=> 'this is my&hellip;',
				"here's another one"			=> "here's ano&hellip;",
				'this one is just a bit longer'	=> 'this one i&hellip;',
				'short'							=> 'short'
			),
		);

		foreach ($strs as $pos => $s)
		{
			foreach ($s as $str => $expect)
			{
				$this->assertEquals($expect, ellipsize($str, 10, $pos));
			}
		}
	}

	// ------------------------------------------------------------------------

	public function test_word_wrap()
	{
		$string = 'Here is a simple string of text that will help us demonstrate this function.';
		$this->assertEquals(substr_count(word_wrap($string, 25), "\n"), 4);
	}

	// ------------------------------------------------------------------------

	public function test_default_word_wrap_charlim()
	{
		$string = "Here is a longer string of text that will help us demonstrate the default charlim of this function.";
		$this->assertEquals(strpos(word_wrap($string), "\n"), 73);
	}

	// ------------------------------------------------------------------------

	public function test_word_limiter_exact_length()
	{
		$this->assertSame('One two', word_limiter('One two', 2));
		$this->assertSame('One two&#8230;', word_limiter('One two three', 2));
	}

	// ------------------------------------------------------------------------

	public function test_character_limiter_whitespace_and_long_word()
	{
		$this->assertSame('Hello world', character_limiter("Hello   world", 11));
		$this->assertSame('Hello world&#8230;', character_limiter("Hello   world\nagain", 12));
		$this->assertSame('abcdefghij', character_limiter('abcdefghij', 5, '...'));
	}

	// ------------------------------------------------------------------------

	public function test_ascii_to_entities_partial_sequences()
	{
		$this->assertSame('&#195;A', ascii_to_entities("\xC3A"));
		$this->assertSame('A&#195;', ascii_to_entities("A\xC3"));
	}

	// ------------------------------------------------------------------------

	public function test_entities_to_ascii_low_digits_and_all_flag()
	{
		$this->assertSame('A—', entities_to_ascii('&#65;&#8212;'));
		$this->assertSame('A&lt;—', entities_to_ascii('&#65;&lt;&#8212;', FALSE));
	}

	// ------------------------------------------------------------------------

	public function test_word_censor_default_replacement()
	{
		$this->assertSame('Jake is really a ####', word_censor('Jake is really a boob', array('boob')));
		$this->assertSame('The borg will assimilate you', word_censor('The borg will assimilate you', array('boob')));
	}

	// ------------------------------------------------------------------------

	public function test_word_wrap_unwrap_url_and_long_words()
	{
		$this->assertSame(
			"This is\na very long unwrapped phrase here\nnow\n",
			word_wrap('This is {unwrap}a very long unwrapped phrase{/unwrap} here now', 20)
		);

		$this->assertSame(
			"Visit\nhttp://example.com/a-very-long-url-here\nnow\n",
			word_wrap('Visit http://example.com/a-very-long-url-here now', 20)
		);

		$this->assertSame(
			"abcdefghijklmnopqr\nstuvwxyz\n",
			word_wrap('abcdefghijklmnopqrstuvwxyz', 10)
		);

		$this->assertSame(
			"One\ntwo\nthree\n",
			word_wrap("One\r\ntwo three", 5)
		);

		$this->assertSame("One two three\n", word_wrap('One two three', 'invalid'));
	}

}
