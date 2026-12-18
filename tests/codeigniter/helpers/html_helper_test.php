<?php

class Html_helper_test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('html');
	}

	// ------------------------------------------------------------------------

	public function test_br()
	{
		$this->assertEquals('<br /><br />', br(2));
	}

	// ------------------------------------------------------------------------

	public function test_heading()
	{
		$this->assertEquals('<h1>foobar</h1>', heading('foobar'));
		$this->assertEquals('<h2 class="bar">foobar</h2>', heading('foobar', 2, 'class="bar"'));
	}

	public function test_heading_array_attributes()
	{
		// Test array of attributes
		$this->assertEquals('<h2 class="bar" id="foo">foobar</h2>', heading('foobar', 2, array('class' => 'bar', 'id' => 'foo')));
	}

	public function test_heading_object_attributes()
	{
		// Test array of attributes
		$this->assertEquals('<h2 class="bar" id="foo">foobar</h2>', heading('foobar', 2, array('class' => 'bar', 'id' => 'foo')));
		$test = new stdClass;
		$test->class = "bar";
		$test->id = "foo";
		$this->assertEquals('<h2 class="bar" id="foo">foobar</h2>', heading('foobar', 2, $test));
	}

	// ------------------------------------------------------------------------

	public function test_img()
	{
		$this->ci_set_config('base_url', 'http://localhost/');
		$this->assertEquals('<img src="http://localhost/test" alt="" />', img("test"));
		$this->assertEquals('<img src="data:foo/bar,baz" alt="" />', img("data:foo/bar,baz"));
		$this->assertEquals('<img src="http://localhost/data://foo" alt="" />', img("data://foo"));
		$this->assertEquals('<img src="//foo.bar/baz" alt="" />', img("//foo.bar/baz"));
		$this->assertEquals('<img src="http://foo.bar/baz" alt="" />', img("http://foo.bar/baz"));
		$this->assertEquals('<img src="https://foo.bar/baz" alt="" />', img("https://foo.bar/baz"));
		$this->assertEquals('<img src="ftp://foo.bar/baz" alt="" />', img("ftp://foo.bar/baz"));
	}

	// ------------------------------------------------------------------------

	public function test_Ul()
	{
		$expect = <<<EOH
<ul>
  <li>foo</li>
  <li>bar</li>
</ul>

EOH;

		$expect = ltrim($expect);
		$list = array('foo', 'bar');

		$this->assertEquals(ltrim($expect), ul($list));

		$expect = <<<EOH
<ul class="test">
  <li>foo</li>
  <li>bar</li>
</ul>

EOH;

		$expect = ltrim($expect);

		$this->assertEquals($expect, ul($list, 'class="test"'));

		$this->assertEquals($expect, ul($list, array('class' => 'test')));
	}

	// ------------------------------------------------------------------------

	public function test_NBS()
	{
		$this->assertEquals('&nbsp;&nbsp;&nbsp;', nbs(3));
	}

	// ------------------------------------------------------------------------

	public function test_meta()
	{
		$this->assertEquals("<meta name=\"test\" content=\"foo\" />\n", meta('test', 'foo'));

		$expect = "<meta name=\"foo\" content=\"\" />\n";

		$this->assertEquals($expect, meta(array('name' => 'foo')));

	}

	// ------------------------------------------------------------------------

	public function test_meta_types()
	{
		// Charset meta tags don't have a content attribute
		$this->assertSame(
			"<meta charset=\"utf-8\" />\n",
			meta(array('type' => 'charset', 'name' => 'utf-8'))
		);
		$this->assertSame(
			"<meta charset=\"utf-8\" />\n",
			meta(array('type' => 'charset', 'name' => 'utf-8', 'content' => 'ignored'))
		);

		// Property meta tags
		$this->assertSame(
			"<meta property=\"og:title\" content=\"Example\" />\n",
			meta(array('type' => 'property', 'name' => 'og:title', 'content' => 'Example'))
		);

		// "equiv" is an alias for "http-equiv"
		$this->assertSame(
			"<meta http-equiv=\"X-UA-Compatible\" content=\"IE=edge\" />\n",
			meta(array('type' => 'equiv', 'name' => 'X-UA-Compatible', 'content' => 'IE=edge'))
		);

		// Explicit http-equiv
		$this->assertSame(
			"<meta http-equiv=\"refresh\" content=\"5\" />\n",
			meta(array('type' => 'http-equiv', 'name' => 'refresh', 'content' => '5'))
		);

		// Unknown types fall back to "name"
		$this->assertSame(
			"<meta name=\"author\" content=\"CodeIgniter\" />\n",
			meta(array('type' => 'invalid', 'name' => 'author', 'content' => 'CodeIgniter'))
		);

		// Missing type defaults to "name"
		$this->assertSame(
			"<meta name=\"description\" content=\"Test\" />\n",
			meta(array('name' => 'description', 'content' => 'Test'))
		);

		// Multiple meta tags with custom newlines
		$this->assertSame(
			'<meta charset="utf-8" /><meta property="og:type" content="article" />'."\n",
			meta(array(
				array('type' => 'charset', 'name' => 'utf-8', 'newline' => ''),
				array('type' => 'property', 'name' => 'og:type', 'content' => 'article')
			))
		);
	}

}
