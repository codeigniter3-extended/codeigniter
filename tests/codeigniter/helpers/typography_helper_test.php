<?php

class Typography_helper_test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('typography');
		$this->ci_set_config('charset', 'UTF-8');
		$this->ci_set_config('csrf_protection', FALSE);

		$ci = $this->ci_instance();
		$ci->typography = new CI_Typography();

		$loader = $this->getMockBuilder('CI_Loader')
			->setMethods(array('library'))
			->getMock();
		$loader->expects($this->any())
			->method('library')
			->will($this->returnValue($loader));
		$ci->load = $loader;

		$ci->security = new Mock_Core_Security();
	}

	// --------------------------------------------------------------------

	public function test_nl2br_except_pre()
	{
		$this->assertSame("line1<br />\nline2", nl2br_except_pre("line1\nline2"));
		$this->assertSame(
			"<pre>line1\nline2</pre><br />\nline3",
			nl2br_except_pre("<pre>line1\nline2</pre>\nline3")
		);
	}

	// --------------------------------------------------------------------

	public function test_auto_typography()
	{
		$this->assertSame('', auto_typography(''));
		$this->assertSame('<p>This is a test.</p>', auto_typography('This is a test.'));
		$this->assertSame(
			"<p>This has way too many linebreaks.</p>\n\n<p>See?</p>",
			auto_typography("This has way too many linebreaks.\n\n\n\nSee?", TRUE)
		);
	}

	// --------------------------------------------------------------------

	public function test_entity_decode()
	{
		$this->assertSame('<div>Hello <b>World</b></div>', entity_decode('&lt;div&gt;Hello &lt;b&gt;World&lt;/b&gt;&lt;/div&gt;'));
		$this->assertSame('colon:', entity_decode('colon&colon;'));
		$this->assertSame("Tab\t", entity_decode('Tab&Tab;'));
		$this->assertSame('&foo should not include a semicolon', entity_decode('&foo should not include a semicolon'));
	}

	// --------------------------------------------------------------------

	public function test_typography_wrappers_load_typography_library()
	{
		$ci = $this->ci_instance();
		$loader = $this->getMockBuilder('CI_Loader')
			->setMethods(array('library'))
			->getMock();
		$loader->expects($this->exactly(2))
			->method('library')
			->with('typography')
			->will($this->returnValue($loader));
		$ci->load = $loader;

		$this->assertSame("a<br />\nb", nl2br_except_pre("a\nb"));
		$this->assertSame('<p>Hello</p>', auto_typography('Hello'));
	}

}
