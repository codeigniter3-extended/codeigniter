<?php

class Url_helper_test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('url');
		$this->ci_set_config(array(
			'charset' => 'UTF-8',
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'enable_query_strings' => FALSE,
			'url_suffix' => ''
		));
		$utf8 = new Mock_Core_Utf8();
		$this->ci_instance_var('utf8', $utf8);
		$uri = new Url_helper_test_URI();
		$this->ci_instance_var('uri', $uri);
	}

	public function test_url_title()
	{
		$words = array(
			'foo bar /' 	=> 'foo-bar',
			'\  testing 12' => 'testing-12'
		);

		foreach ($words as $in => $out)
		{
			$this->assertEquals($out, url_title($in, 'dash', TRUE));
		}
	}

	// --------------------------------------------------------------------

	public function test_url_title_extra_dashes()
	{
		$words = array(
			'_foo bar_' 	=> 'foo_bar',
			'_What\'s wrong with CSS?_' => 'Whats_wrong_with_CSS'
		);

		foreach ($words as $in => $out)
		{
			$this->assertEquals($out, url_title($in, 'underscore'));
		}
	}

	// --------------------------------------------------------------------

	public function test_prep_url()
	{
		$this->assertEquals('http://codeigniter.com', prep_url('codeigniter.com'));
		$this->assertEquals('http://www.codeigniter.com', prep_url('www.codeigniter.com'));
	}

	// --------------------------------------------------------------------

	public function test_auto_link_url()
	{
		$strings = array(
			'www.codeigniter.com test' => '<a href="http://www.codeigniter.com">www.codeigniter.com</a> test',
			'This is my noreply@codeigniter.com test' => 'This is my noreply@codeigniter.com test',
			'<br />www.google.com' => '<br /><a href="http://www.google.com">www.google.com</a>',
			'Download CodeIgniter at www.codeigniter.com. Period test.' => 'Download CodeIgniter at <a href="http://www.codeigniter.com">www.codeigniter.com</a>. Period test.',
			'Download CodeIgniter at www.codeigniter.com, comma test' => 'Download CodeIgniter at <a href="http://www.codeigniter.com">www.codeigniter.com</a>, comma test',
			'This one: ://codeigniter.com must not break this one: http://codeigniter.com' => 'This one: <a href="://codeigniter.com">://codeigniter.com</a> must not break this one: <a href="http://codeigniter.com">http://codeigniter.com</a>',
			'Trailing slash: https://codeigniter.com/ fubar' => 'Trailing slash: <a href="https://codeigniter.com/">https://codeigniter.com/</a> fubar'
		);

		foreach ($strings as $in => $out)
		{
			$this->assertEquals($out, auto_link($in, 'url'));
		}
	}

	// --------------------------------------------------------------------

	public function test_current_url_uri_string_and_index_page()
	{
		$uri = $this->ci_instance_var('uri');
		$uri->uri_string = 'news/view/123';

		$this->assertSame('http://example.com/index.php/news/view/123', current_url());
		$this->assertSame('news/view/123', uri_string());
		$this->assertSame('index.php', index_page());
	}

	// --------------------------------------------------------------------

	public function test_anchor()
	{
		$this->assertSame(
			'<a href="http://example.com/index.php/news/local/123">http://example.com/index.php/news/local/123</a>',
			anchor('news/local/123')
		);
		$this->assertSame(
			'<a href="http://example.com/index.php/news/local/123" class="link">My News</a>',
			anchor('news/local/123', 'My News', array('class' => 'link'))
		);
		$this->assertSame(
			'<a href="http://example.com/index.php/news/local/123" title="News">My News</a>',
			anchor('news/local/123', 'My News', 'title="News"')
		);
		$this->assertSame(
			'<a href="http://example.org/path">External</a>',
			anchor('http://example.org/path', 'External')
		);
		$this->assertSame(
			'<a href="http://example.com/index.php/news/view/1">View</a>',
			anchor(array('news', 'view', '1'), 'View')
		);
	}

	// --------------------------------------------------------------------

	public function test_anchor_popup()
	{
		$site_url = 'http://example.com/index.php/news/local/123';

		$this->assertSame(
			'<a href="'.$site_url.'" onclick="window.open(\''.$site_url.'\', \'_blank\'); return false;">My News</a>',
			anchor_popup('news/local/123', 'My News')
		);

		$this->assertSame(
			'<a href="'.$site_url.'" onclick="window.open(\''.$site_url.'\', \'newwin\', \'width=500,height=400,scrollbars=no,menubar=no,status=no,resizable=no,screenx=0,screeny=0\'); return false;" class="popup">My News</a>',
			anchor_popup('news/local/123', 'My News', array(
				'window_name' => 'newwin',
				'width' => '500',
				'height' => '400',
				'scrollbars' => 'no',
				'menubar' => 'no',
				'status' => 'no',
				'resizable' => 'no',
				'screenx' => '0',
				'screeny' => '0',
				'class' => 'popup'
			))
		);
	}

	// --------------------------------------------------------------------

	public function test_mailto()
	{
		$this->assertSame(
			'<a href="mailto:me@example.com">me@example.com</a>',
			mailto('me@example.com')
		);
		$this->assertSame(
			'<a href="mailto:me@example.com" class="mail">Contact</a>',
			mailto('me@example.com', 'Contact', array('class' => 'mail'))
		);
		$this->assertSame(
			'<a href="mailto:me@example.com" title="Mail">Contact</a>',
			mailto('me@example.com', 'Contact', 'title="Mail"')
		);
	}

	// --------------------------------------------------------------------

	public function test_pull_675()
	{
		$strings = array(
			'<br />www.google.com' => '<br /><a href="http://www.google.com">www.google.com</a>',
		);

		foreach ($strings as $in => $out)
		{
			$this->assertEquals($out, auto_link($in, 'url'));
		}
	}

	// --------------------------------------------------------------------

	public function test_issue_5331()
	{
		$this->assertEquals(
			'this is some text that includes '.safe_mailto('www.email@domain.com').' which is causing an issue',
			auto_link('this is some text that includes www.email@domain.com which is causing an issue')
		);
	}
}

class Url_helper_test_URI {

	public $uri_string = '';

	public function uri_string()
	{
		return $this->uri_string;
	}
}
