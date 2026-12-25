<?php

class Html_helper_test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('html');
		$this->ci_set_config(array(
			'base_url' => 'http://localhost/',
			'index_page' => 'index.php',
			'enable_query_strings' => FALSE,
			'url_suffix' => ''
		));
		$this->ci_vfs_clone('application/config/doctypes.php');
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
		$this->assertEquals('<img src="http://localhost/index.php/images/logo.png" alt="" />', img('images/logo.png', TRUE));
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

	public function test_ol_and_nested_list()
	{
		$expect = <<<EOH
<ol>
  <li>foo</li>
  <li>bar</li>
</ol>

EOH;
		$this->assertSame($expect, ol(array('foo', 'bar')));

		$expect = <<<EOH
<ul class="menu">
  <li>Home</li>
  <li>Products
    <ul>
      <li>One</li>
      <li>Two</li>
    </ul>
  </li>
</ul>

EOH;
		$nested = array(
			'Home',
			'Products' => array('One', 'Two')
		);
		$this->assertSame($expect, ul($nested, array('class' => 'menu')));
		$this->assertSame('plain', _list('ul', 'plain'));
	}

	// ------------------------------------------------------------------------

	public function test_doctype()
	{
		$this->assertSame('<!DOCTYPE html>', doctype('html5'));
		$this->assertSame(
			'<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">',
			doctype()
		);
		$this->assertFalse(doctype('does-not-exist'));
	}

	// ------------------------------------------------------------------------

	public function test_link_tag()
	{
		$this->assertSame(
			'<link href="http://localhost/css/style.css" rel="stylesheet" type="text/css" />'."\n",
			link_tag('css/style.css')
		);

		$this->assertSame(
			'<link href="http://example.com/style.css" rel="alternate" type="application/rss+xml" media="screen" title="RSS" />'."\n",
			link_tag('http://example.com/style.css', 'alternate', 'application/rss+xml', 'RSS', 'screen')
		);

		$this->assertSame(
			'<link href="http://localhost/index.php/css/style.css" rel="stylesheet" type="text/css" />'."\n",
			link_tag('css/style.css', 'stylesheet', 'text/css', '', '', TRUE)
		);

		$this->assertSame(
			'<link href="http://localhost/css/print.css" media="print" />'."\n",
			link_tag(array('href' => 'css/print.css', 'media' => 'print'))
		);

		$this->assertSame(
			'<link href="http://localhost/index.php/css/style.css" rel="stylesheet" type="text/css" />'."\n",
			link_tag(array('href' => 'css/style.css', 'rel' => 'stylesheet', 'type' => 'text/css'), 'stylesheet', 'text/css', '', '', TRUE)
		);
	}

	// ------------------------------------------------------------------------

	public function test_doctype_environment_and_missing_config()
	{
		$app = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_html_doctype_'.uniqid('', TRUE);
		$config = $app.DIRECTORY_SEPARATOR.'config';
		$development = $config.DIRECTORY_SEPARATOR.'development';
		$empty = $app.DIRECTORY_SEPARATOR.'empty';
		mkdir($development, 0777, TRUE);
		mkdir($empty, 0777, TRUE);
		file_put_contents($config.DIRECTORY_SEPARATOR.'doctypes.php', '<?php $_doctypes = array(\'env\' => \'BASE\');');
		file_put_contents($development.DIRECTORY_SEPARATOR.'doctypes.php', '<?php $_doctypes = array(\'env\' => \'ENV\');');

		$project_base = var_export(PROJECT_BASE, TRUE);
		$app_export = var_export($app, TRUE);
		$empty_export = var_export($empty, TRUE);
		$script = <<<PHP
function &get_instance() { static \$ci; \$ci OR \$ci = new stdClass(); return \$ci; }
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$app_export}.'/');
define('ENVIRONMENT', 'development');
require BASEPATH.'helpers/html_helper.php';
echo doctype('env');
PHP;
		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			foreach (array($config.DIRECTORY_SEPARATOR.'doctypes.php', $development.DIRECTORY_SEPARATOR.'doctypes.php') as $f) { @unlink($f); }
			@rmdir($development); @rmdir($config); @rmdir($empty); @rmdir($app);
			$this->markTestSkipped('PHP CLI binary is not available.');
		}
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('ENV', $response['output']);

		$empty_script = <<<PHP
function &get_instance() { static \$ci; \$ci OR \$ci = new stdClass(); return \$ci; }
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$empty_export}.'/');
define('ENVIRONMENT', 'production');
require BASEPATH.'helpers/html_helper.php';
var_export(doctype('html5'));
PHP;
		$response = $this->run_php_cli($empty_script);
		foreach (array($config.DIRECTORY_SEPARATOR.'doctypes.php', $development.DIRECTORY_SEPARATOR.'doctypes.php') as $f) { @unlink($f); }
		@rmdir($development); @rmdir($config); @rmdir($empty); @rmdir($app);
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('false', $response['output']);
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

	// ------------------------------------------------------------------------

	public function test_null_html_helper_inputs_without_php_errors()
	{
		$img_null = $this->ci_call_without_php_errors(function ()
		{
			return img(NULL);
		});
		$img_array_null = $this->ci_call_without_php_errors(function ()
		{
			return img(array('src' => 'data:image/png;base64,abc', 'title' => NULL));
		});
		$link_null = $this->ci_call_without_php_errors(function ()
		{
			return link_tag(NULL);
		});
		$link_array_null = $this->ci_call_without_php_errors(function ()
		{
			return link_tag(array('href' => 'http://example.com/a.css', 'media' => NULL));
		});
		$br_null = $this->ci_call_without_php_errors(function ()
		{
			return br(NULL);
		});
		$nbs_null = $this->ci_call_without_php_errors(function ()
		{
			return nbs(NULL);
		});

		$this->assertSame('<img src="http://localhost/" alt="" />', $img_null);
		$this->assertSame('<img src="data:image/png;base64,abc" title="" alt="" />', $img_array_null);
		$this->assertSame('<link href="http://localhost/" rel="stylesheet" type="text/css" />'."\n", $link_null);
		$this->assertSame('<link href="http://example.com/a.css" media="" />'."\n", $link_array_null);
		$this->assertSame('', $br_null);
		$this->assertSame('', $nbs_null);
	}

	// ------------------------------------------------------------------------

	public function test_br_nbs_and_link_helpers_with_scalar_and_non_positive_inputs()
	{
		$result = $this->ci_call_without_php_errors(function ()
		{
			return array(
				'br_zero' => br(0),
				'br_negative' => br(-1),
				'br_string' => br('3'),
				'br_float' => br(2.9),
				'nbs_zero' => nbs(0),
				'nbs_negative' => nbs(-2),
				'nbs_string' => nbs('2'),
				'nbs_float' => nbs(1.8),
				'img_attributes' => img(array(
					'src' => 'http://example.com/a.png',
					'title' => 0,
					'width' => NULL
				)),
				'link_attributes' => link_tag(array(
					'href' => 'http://example.com/a.css',
					'media' => 0,
					'title' => NULL
				)),
				'link_scalar' => link_tag(123)
			);
		});

		$this->assertSame('', $result['br_zero']);
		$this->assertSame('', $result['br_negative']);
		$this->assertSame('<br /><br /><br />', $result['br_string']);
		$this->assertSame('<br /><br />', $result['br_float']);
		$this->assertSame('', $result['nbs_zero']);
		$this->assertSame('', $result['nbs_negative']);
		$this->assertSame('&nbsp;&nbsp;', $result['nbs_string']);
		$this->assertSame('&nbsp;', $result['nbs_float']);
		$this->assertSame(
			'<img src="http://example.com/a.png" title="0" width="" alt="" />',
			$result['img_attributes']
		);
		$this->assertSame(
			'<link href="http://example.com/a.css" media="0" title="" />'."\n",
			$result['link_attributes']
		);
		$this->assertSame(
			'<link href="http://localhost/123" rel="stylesheet" type="text/css" />'."\n",
			$result['link_scalar']
		);
	}

}
