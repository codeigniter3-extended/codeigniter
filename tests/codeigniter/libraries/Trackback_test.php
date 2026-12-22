<?php

class Trackback_test_Lang {

	public $loaded = array();

	public function load($file)
	{
		$this->loaded[] = $file;
		return $this;
	}

	public function line($line)
	{
		return $line;
	}
}

class Trackback_test_Trackback extends CI_Trackback {

	public $processed = array();
	public $process_result = TRUE;

	public function process($url, $data)
	{
		$this->processed[] = array($url, $data);
		return $this->process_result;
	}
}

class Trackback_test extends CI_TestCase {

	protected $trackback;
	protected $original_post;
	protected $original_get;

	public function set_up()
	{
		$this->ci_instance_var('lang', new Trackback_test_Lang());
		$this->trackback = new Trackback_test_Trackback();
		$this->original_post = $_POST;
		$this->original_get = $_GET;
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		$_POST = $this->original_post;
		$_GET = $this->original_get;
	}

	// --------------------------------------------------------------------

	public function test_constructor_defaults()
	{
		$this->assertSame('UTF-8', $this->trackback->charset);
		$this->assertTrue($this->trackback->convert_ascii);
		$this->assertSame('', $this->trackback->response);
		$this->assertSame(array(), $this->trackback->error_msg);
		$this->assertSame(array(
			'url' => '',
			'title' => '',
			'excerpt' => '',
			'blog_name' => '',
			'charset' => ''
		), $this->trackback->data);
	}

	// --------------------------------------------------------------------

	public function test_send_requires_array()
	{
		$this->assertFalse($this->trackback->send('not-an-array'));
		$this->assertSame(array('The send() method must be passed an array'), $this->trackback->error_msg);
	}

	// --------------------------------------------------------------------

	public function test_send_requires_all_items_and_reports_each_missing_one()
	{
		$base = array(
			'url' => 'http://example.com/post',
			'title' => 'Title',
			'excerpt' => 'Excerpt',
			'blog_name' => 'Blog',
			'ping_url' => 'http://trackback.example.com/1'
		);

		foreach (array_keys($base) as $missing)
		{
			$data = $base;
			unset($data[$missing]);

			$this->trackback->error_msg = array();
			$this->trackback->processed = array();

			$this->assertFalse($this->trackback->send($data));
			$this->assertSame(array('Required item missing: '.$missing), $this->trackback->error_msg);
			$this->assertSame(array(), $this->trackback->processed);
		}
	}

	// --------------------------------------------------------------------

	public function test_send_prepares_and_posts_trackback_data()
	{
		$this->trackback->processed = array();
		$this->trackback->process_result = TRUE;

		$result = $this->trackback->send(array(
			'url' => 'http://example.com/blog/post-1',
			'title' => 'Hello <b>World</b> & "Friends" - Today',
			'excerpt' => 'A short excerpt with <i>tags</i> & stuff',
			'blog_name' => 'My Blog',
			'charset' => 'UTF-8',
			'ping_url' => 'http://trackback.example.com/1 http://trackback.example.com/2'
		));

		$this->assertTrue($result);
		$this->assertCount(2, $this->trackback->processed);
		$this->assertSame('http://trackback.example.com/1', $this->trackback->processed[0][0]);
		$this->assertSame('http://trackback.example.com/2', $this->trackback->processed[1][0]);

		$expected = 'url='.rawurlencode('http://example.com/blog/post-1')
			.'&title='.rawurlencode('Hello World &amp; &quot;Friends&quot; &#45; Today')
			.'&blog_name='.rawurlencode('My Blog')
			.'&excerpt='.rawurlencode('A short excerpt with tags &amp; stuff')
			.'&charset='.rawurlencode('UTF-8');

		$this->assertSame($expected, $this->trackback->processed[0][1]);
		$this->assertSame($expected, $this->trackback->processed[1][1]);
	}

	// --------------------------------------------------------------------

	public function test_send_returns_false_if_any_process_fails()
	{
		$this->trackback->processed = array();
		$this->trackback->process_result = FALSE;

		$this->assertFalse($this->trackback->send(array(
			'url' => 'http://example.com/post',
			'title' => 'Title',
			'excerpt' => 'Excerpt',
			'blog_name' => 'Blog',
			'ping_url' => 'http://trackback.example.com/1'
		)));

		$this->assertCount(1, $this->trackback->processed);
	}

	// --------------------------------------------------------------------

	public function test_send_default_charset_and_ascii_conversion()
	{
		$this->trackback->processed = array();

		$this->assertTrue($this->trackback->send(array(
			'url' => 'http://example.com/post.htm',
			'title' => "Caf\xC3\xA9",
			'excerpt' => "Cr\xC3\xA8me",
			'blog_name' => 'Blog',
			'ping_url' => 'http://trackback.example.com/3'
		)));

		$processed = $this->trackback->processed;
		$this->assertCount(1, $processed);
		$this->assertStringContains('&charset='.rawurlencode($this->trackback->charset), $processed[0][1]);
		$this->assertStringContains('title='.rawurlencode('Caf&#233;'), $processed[0][1]);
		$this->assertStringContains('excerpt='.rawurlencode('Cr&#232;me'), $processed[0][1]);
	}

	// --------------------------------------------------------------------

	public function test_receive_reports_missing_post_fields()
	{
		$base = array(
			'url' => 'http://example.com/post',
			'title' => 'Title',
			'blog_name' => 'Blog',
			'excerpt' => 'Excerpt'
		);

		foreach (array_keys($base) as $missing)
		{
			$_POST = $base;
			unset($_POST[$missing]);
			$this->trackback->error_msg = array();
			$this->trackback->data = array();

			$this->assertFalse($this->trackback->receive());
			$this->assertSame(array('The following required POST variable is missing: '.$missing), $this->trackback->error_msg);
		}
	}

	// --------------------------------------------------------------------

	public function test_receive_collects_and_sanitizes_post_data()
	{
		$original_excerpt = str_repeat('word ', 150);
		$_POST = array(
			'url' => 'http://example.com/post?<b>x</b>',
			'title' => 'Hello <em>World</em> & Friends',
			'blog_name' => 'My Blog',
			'excerpt' => $original_excerpt,
			'charset' => ' utf-8 '
		);

		$this->assertTrue($this->trackback->receive());
		$this->assertSame('UTF-8', $this->trackback->data['charset']);
		$this->assertSame('http://example.com/post?x', $this->trackback->data['url']);
		$this->assertSame('Hello World &amp; Friends', $this->trackback->data['title']);
		$this->assertSame('My Blog', $this->trackback->data['blog_name']);
		$this->assertSame('&#8230;', substr($this->trackback->data['excerpt'], -7));
		$this->assertTrue(strlen($this->trackback->data['excerpt']) < strlen($original_excerpt));
		$this->assertSame($this->trackback->data['title'], $this->trackback->data('title'));
		$this->assertSame('', $this->trackback->data('missing'));
	}

	// --------------------------------------------------------------------

	public function test_receive_defaults_charset_to_auto()
	{
		$_POST = array(
			'url' => 'http://example.com/post',
			'title' => 'Title',
			'blog_name' => 'Blog',
			'excerpt' => 'Excerpt'
		);

		$this->assertTrue($this->trackback->receive());
		$this->assertSame('auto', $this->trackback->data['charset']);
		$this->assertSame('Title', $this->trackback->data['title']);
	}

	// --------------------------------------------------------------------

	public function test_extract_urls()
	{
		$this->assertSame(
			array('http://example.com/tb/1', 'http://example.com/tb/2'),
			$this->trackback->extract_urls('example.com/tb/1  http://example.com/tb/2')
		);

		$this->assertSame(
			array('http://example.com/tb/1'),
			$this->trackback->extract_urls('http://example.com/tb/1, http://example.com/tb/1')
		);

		$this->assertSame(
			array('http://example.com/tb/1', 'http://example.com/tb/2'),
			$this->trackback->extract_urls('http://example.com/tb/1,http://example.com/tb/2')
		);
	}

	// --------------------------------------------------------------------

	public function test_validate_url()
	{
		$url = 'example.com/path';
		$this->trackback->validate_url($url);
		$this->assertSame('http://example.com/path', $url);

		$url = '  https://secure.example.com/path  ';
		$this->trackback->validate_url($url);
		$this->assertSame('https://secure.example.com/path', $url);
	}

	// --------------------------------------------------------------------

	public function test_get_id()
	{
		$this->assertSame('123', $this->trackback->get_id('http://example.com/trackback/123'));
		$this->assertSame('123', $this->trackback->get_id('http://example.com/trackback/123/'));
		$this->assertSame('123', $this->trackback->get_id('http://example.com/trackback/123/?foo=bar'));
		$this->assertFalse($this->trackback->get_id('http://example.com/trackback/'));
		$this->assertFalse($this->trackback->get_id('http://example.com/trackback/abc'));
		$this->assertFalse($this->trackback->get_id('http://example.com/tb.php?id=456'));
	}

	// --------------------------------------------------------------------

	public function test_convert_xml()
	{
		$input = 'a & b < c > d " e \' f - g &amp; &#45; &copy;';
		$expected = 'a &amp; b &lt; c &gt; d &quot; e &#39; f &#45; g &amp; &#45; &copy;';

		$this->assertSame($expected, $this->trackback->convert_xml($input));
	}

	// --------------------------------------------------------------------

	public function test_limit_characters()
	{
		$this->assertSame('short', $this->trackback->limit_characters('short', 10));
		$this->assertSame('one two three&#8230;', $this->trackback->limit_characters('one two three four', 12));
		$this->assertSame('one two three...', $this->trackback->limit_characters('one two three four', 12, '...'));

		$long = str_repeat("line\n", 200);
		$limited = $this->trackback->limit_characters($long, 50);
		$this->assertTrue(strlen($limited) <= 50 + strlen('&#8230;'));
		$this->assertSame('&#8230;', substr($limited, -7));
	}

	// --------------------------------------------------------------------

	public function test_convert_ascii()
	{
		$this->assertSame('plain text', $this->trackback->convert_ascii('plain text'));
		$this->assertSame('caf&#233;', $this->trackback->convert_ascii("caf\xC3\xA9"));
		$this->assertSame('&#8364;', $this->trackback->convert_ascii("\xE2\x82\xAC"));
	}

	// --------------------------------------------------------------------

	public function test_set_error_and_display_errors()
	{
		$this->assertSame('', $this->trackback->display_errors());

		$this->trackback->set_error('First error');
		$this->trackback->set_error('Second error');

		$this->assertSame(array('First error', 'Second error'), $this->trackback->error_msg);
		$this->assertSame(
			'<p>First error</p><p>Second error</p>',
			$this->trackback->display_errors()
		);
		$this->assertSame(
			'<div>First error</div><div>Second error</div>',
			$this->trackback->display_errors('<div>', '</div>')
		);
	}

	// --------------------------------------------------------------------

	public function test_send_success_and_send_error_output()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED);
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('SYSTEM_PATH', BASEPATH);
define('ENVIRONMENT', 'testing');
function log_message(\$level, \$message) {}
require BASEPATH.'libraries/Trackback.php';
\$trackback = new CI_Trackback();
if (isset(\$argv[1]) && \$argv[1] === 'success')
{
	\$trackback->send_success();
}
\$trackback->send_error('Bad <request>');
PHP;

		$success = $this->run_php_cli($script, array('success'));
		$error = $this->run_php_cli($script, array('error'));

		if ($success === FALSE OR $error === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $success['exit_code'], $success['stderr']);
		$this->assertSame(
			'<?xml version="1.0" encoding="utf-8"?>'."\n"
			.'<response>'."\n"
			.'<error>0</error>'."\n"
			.'</response>',
			$success['output']
		);

		$this->assertSame(0, $error['exit_code'], $error['stderr']);
		$this->assertSame(
			'<?xml version="1.0" encoding="utf-8"?>'."\n"
			.'<response>'."\n"
			.'<error>1</error>'."\n"
			.'<message>Bad <request></message>'."\n"
			.'</response>',
			$error['output']
		);
	}

}
