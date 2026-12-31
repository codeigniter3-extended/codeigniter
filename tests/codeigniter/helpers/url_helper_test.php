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
		$this->assertSame('', prep_url(''));
		$this->assertSame('', prep_url('http://'));
		$this->assertSame('https://example.com/path', prep_url('https://example.com/path'));
	}

	// --------------------------------------------------------------------

	public function test_safe_mailto_encodes_unicode_and_attributes()
	{
		$plain = safe_mailto('me@example.com');
		$this->assertStringContains('<script type="text/javascript">', $plain);
		$this->assertStringContains("|109", $plain);

		$array_attributes = safe_mailto('me@example.com', 'Tést', array('class' => 'mail'));
		$this->assertStringContains("|233", $array_attributes);
		$this->assertStringContains('|99', $array_attributes);

		$string_attributes = safe_mailto('me@example.com', 'Mail', 'class="x"');
		$this->assertStringContains('l[', $string_attributes);
		$this->assertStringContains('|77', $string_attributes);
	}

	// --------------------------------------------------------------------

	public function test_auto_link_email_and_popup()
	{
		$this->assertSame(
			'Visit <a href="http://www.example.com/path" target="_blank" rel="noopener">www.example.com/path</a>',
			auto_link('Visit www.example.com/path', 'url', TRUE)
		);
		$this->assertSame(
			'Contact '.safe_mailto('user@example.com').' today',
			auto_link('Contact user@example.com today', 'email')
		);
		$this->assertSame(
			'Contact '.safe_mailto('user@example.com').' today',
			auto_link('Contact user@example.com today')
		);
	}

	// --------------------------------------------------------------------

	public function test_anchor_popup_default_window_name_and_missing_attributes()
	{
		$site_url = 'http://example.com/index.php/news/local/123';
		$this->assertSame(
			'<a href="'.$site_url.'" onclick="window.open(\''.$site_url.'\', \'_blank\', \'width=800,height=600,scrollbars=yes,menubar=no,status=yes,resizable=yes,screenx=0,screeny=0\'); return false;" class="popup">My News</a>',
			anchor_popup('news/local/123', 'My News', array('class' => 'popup'))
		);
		$this->assertSame(
			'<a href="'.$site_url.'" onclick="window.open(\''.$site_url.'\', \'_blank\'); return false;">'.$site_url.'</a>',
			anchor_popup('news/local/123')
		);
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
		$this->assertSame('http://example.com/news/view', base_url('news/view'));
	}

	// --------------------------------------------------------------------

	public function test_anchor_popup_string_attributes_and_three_byte_safe_mailto()
	{
		$site_url = 'http://example.com/index.php/news/local/123';
		$popup = anchor_popup('news/local/123', 'My News', 'class="x"');

		$this->assertStringContains('<a href="'.$site_url.'" onclick="window.open(\''.$site_url.'\', \'_blank\', \'width=800,height=600', $popup);
		$this->assertStringContains('My News</a>', $popup);
		$this->assertStringContains('class="x"', $popup);

		$encoded = safe_mailto('me@example.com', "\xE2\x82\xAC");
		$this->assertStringContains('|8364', $encoded);
	}

	// --------------------------------------------------------------------

	public function test_safe_mailto_encodes_four_byte_utf8_and_preserves_invalid_bytes()
	{
		$result = $this->ci_call_without_php_errors(function ()
		{
			return array(
				'emoji' => safe_mailto('me@example.com', "Hi \xF0\x9F\x98\x80"),
				'two_byte' => safe_mailto('me@example.com', "\xC3\xA9"),
				'truncated' => safe_mailto('me@example.com', "\xF0\x9F"),
				'invalid' => safe_mailto('me@example.com', "A\x80B")
			);
		});

		$this->assertStringContains("'|128512'", $result['emoji']);
		$this->assertFalse(strpos($result['emoji'], "'|2008'") !== FALSE);
		$this->assertStringContains("'|233'", $result['two_byte']);
		$this->assertStringContains("'|240'", $result['truncated']);
		$this->assertStringContains("'|159'", $result['truncated']);
		$this->assertStringContains("'|128'", $result['invalid']);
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

	// --------------------------------------------------------------------

	public function test_null_and_empty_url_helper_inputs_without_php_errors()
	{
		$anchor = $this->ci_call_without_php_errors(function ()
		{
			return anchor(NULL);
		});
		$anchor_popup = $this->ci_call_without_php_errors(function ()
		{
			return anchor_popup(NULL);
		});
		$mailto = $this->ci_call_without_php_errors(function ()
		{
			return mailto(NULL);
		});
		$safe_mailto_null = $this->ci_call_without_php_errors(function ()
		{
			return safe_mailto(NULL, NULL, NULL);
		});
		$safe_mailto_array = $this->ci_call_without_php_errors(function ()
		{
			return safe_mailto('me@example.com', 'Mail', array('class' => NULL));
		});
		$safe_mailto_empty = $this->ci_call_without_php_errors(function ()
		{
			return safe_mailto('me@example.com', 'Mail', array('class' => ''));
		});
		$auto_link = $this->ci_call_without_php_errors(function ()
		{
			return auto_link(NULL);
		});
		$prep_url = $this->ci_call_without_php_errors(function ()
		{
			return prep_url(NULL);
		});
		$url_title_null = $this->ci_call_without_php_errors(function ()
		{
			return url_title(NULL, NULL);
		});
		$url_title_empty_separator = $this->ci_call_without_php_errors(function ()
		{
			return url_title('Hello World', NULL);
		});

		$this->assertSame(
			'<a href="http://example.com/index.php">http://example.com/index.php</a>',
			$anchor
		);
		$this->assertSame(
			'<a href="http://example.com/index.php" onclick="window.open(\'http://example.com/index.php\', \'_blank\'); return false;">http://example.com/index.php</a>',
			$anchor_popup
		);
		$this->assertSame('<a href="mailto:"></a>', $mailto);
		$this->assertTrue(is_string($safe_mailto_null));
		$this->assertSame($safe_mailto_empty, $safe_mailto_array);
		$this->assertSame('', $auto_link);
		$this->assertSame('', $prep_url);
		$this->assertSame('', $url_title_null);
		$this->assertSame('HelloWorld', $url_title_empty_separator);
	}

	// --------------------------------------------------------------------

	public function test_scalar_url_helper_inputs_without_php_errors()
	{
		$result = $this->ci_call_without_php_errors(function ()
		{
			return array(
				'anchor_int' => anchor(123, 456),
				'popup_int' => anchor_popup(123, 456),
				'mailto_int' => mailto(123, 456, 0),
				'safe_mailto_int' => safe_mailto(123, 456, array('class' => 0)),
				'auto_link_int' => auto_link(123),
				'prep_url_int' => prep_url(123),
				'url_title_int' => url_title('Hello World', 0),
				'url_title_scalar' => url_title(123)
			);
		});

		$this->assertSame('<a href="http://example.com/index.php/123">456</a>', $result['anchor_int']);
		$this->assertStringContains('window.open(\'http://example.com/index.php/123\'', $result['popup_int']);
		$this->assertSame('<a href="mailto:123">456</a>', $result['mailto_int']);
		$this->assertStringContains('<script', $result['safe_mailto_int']);
		$this->assertStringContains('class="', $result['safe_mailto_int']);
		$this->assertStringContains('|48', $result['safe_mailto_int']);
		$this->assertSame('123', $result['auto_link_int']);
		$this->assertSame('http://123', $result['prep_url_int']);
		$this->assertSame('Hello0World', $result['url_title_int']);
		$this->assertSame('123', $result['url_title_scalar']);
	}

	// --------------------------------------------------------------------

	public function test_url_title_invalid_utf8_and_multibyte_inputs()
	{
		$result = $this->ci_call_without_php_errors(function ()
		{
			return array(
				'invalid' => url_title("abc\xFFdef ghi", '-', TRUE),
				'mixed' => url_title("Caf\xC3\xA9\xFF au lait", '-', TRUE),
				'valid' => url_title("Caf\xC3\xA9 au lait", '-', TRUE)
			);
		});

		$this->assertSame('abcdef-ghi', $result['invalid']);
		$this->assertSame('caf-au-lait', $result['mixed']);
		$this->assertSame("caf\xC3\xA9-au-lait", $result['valid']);
	}

	// --------------------------------------------------------------------

	public function test_redirect_scalar_uri_without_php_errors()
	{
		$response = $this->_run_redirect_script(123);

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(307, $response['status'], $response['raw'].$response['stderr']);
		$this->assertSame(array('http://example.com/index.php/123'), $response['headers']['location']);
		$this->assertSame('', (string) $response['body']);
		$this->assertSame('', $response['stderr']);
	}

	// --------------------------------------------------------------------

	public function test_redirect_null_uri_without_php_errors()
	{
		$response = $this->_run_redirect_script(NULL);

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(307, $response['status'], $response['raw'].$response['stderr']);
		$this->assertSame(array('http://example.com/index.php/'), $response['headers']['location']);
		$this->assertSame('', (string) $response['body']);
		$this->assertSame('', $response['stderr']);
	}

	// --------------------------------------------------------------------

	protected function _run_redirect_script($uri, $method = 'auto', $code = NULL, $env = array())
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('SYSTEM_PATH', BASEPATH);
define('ENVIRONMENT', 'testing');
class Url_helper_test_Redirect_Config {
	public function site_url(\$uri = '')
	{
		return 'http://example.com/index.php/'.ltrim(\$uri, '/');
	}
}
class Url_helper_test_Redirect_CI {
	public \$config;
	public function __construct()
	{
		\$this->config = new Url_helper_test_Redirect_Config();
	}
}
function &get_instance()
{
	static \$CI;
	isset(\$CI) OR \$CI = new Url_helper_test_Redirect_CI();
	return \$CI;
}
require BASEPATH.'helpers/url_helper.php';
\$uri = %s;
\$method = %s;
\$code = %s;
redirect(\$uri, \$method, \$code);
PHP;

		$script = sprintf(
			$script,
			var_export($uri, TRUE),
			var_export($method, TRUE),
			var_export($code, TRUE)
		);

		return $this->run_php_cgi($script, $env);
	}

	// --------------------------------------------------------------------

	public function test_redirect_auto_status_codes()
	{
		$get = $this->_run_redirect_script('news/view');
		$post = $this->_run_redirect_script('news/view', 'auto', NULL, array('REQUEST_METHOD' => 'POST'));
		$http10 = $this->_run_redirect_script('news/view', 'auto', NULL, array('SERVER_PROTOCOL' => 'HTTP/1.0'));
		$custom = $this->_run_redirect_script('news/view', 'location', 301);

		if ($get === FALSE OR $post === FALSE OR $http10 === FALSE OR $custom === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(307, $get['status'], $get['raw'].$get['stderr']);
		$this->assertSame(array('http://example.com/index.php/news/view'), $get['headers']['location']);
		$this->assertSame(303, $post['status'], $post['raw'].$post['stderr']);
		$this->assertSame(302, $http10['status'], $http10['raw'].$http10['stderr']);
		$this->assertSame(301, $custom['status'], $custom['raw'].$custom['stderr']);
		$this->assertSame('', (string) $get['body']);
	}

	// --------------------------------------------------------------------

	public function test_redirect_external_and_refresh()
	{
		$external = $this->_run_redirect_script('https://external.test/path');
		$refresh = $this->_run_redirect_script('news/view', 'refresh');
		$iis = $this->_run_redirect_script('news/view', 'auto', NULL, array('SERVER_SOFTWARE' => 'Microsoft-IIS/10.0'));

		if ($external === FALSE OR $refresh === FALSE OR $iis === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(307, $external['status'], $external['raw'].$external['stderr']);
		$this->assertSame(array('https://external.test/path'), $external['headers']['location']);
		$this->assertSame(200, $refresh['status'], $refresh['raw'].$refresh['stderr']);
		$this->assertSame(array('0;url=http://example.com/index.php/news/view'), $refresh['headers']['refresh']);
		$this->assertFalse(isset($refresh['headers']['location']));
		$this->assertSame(200, $iis['status'], $iis['raw'].$iis['stderr']);
		$this->assertSame(array('0;url=http://example.com/index.php/news/view'), $iis['headers']['refresh']);
		$this->assertFalse(isset($iis['headers']['location']));
	}

}

class Url_helper_test_URI {

	public $uri_string = '';

	public function uri_string()
	{
		return $this->uri_string;
	}
}
