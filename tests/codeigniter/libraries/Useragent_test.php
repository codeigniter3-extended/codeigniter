<?php

class UserAgent_test extends CI_TestCase {

	protected $agent;

	protected $_user_agent = 'Mozilla/5.0 (Macintosh; U; Intel Mac OS X 10_6_7; en-us) AppleWebKit/533.20.25 (KHTML, like Gecko) Version/5.0.4 Safari/533.20.27';
	protected $_mobile_ua = 'Mozilla/5.0 (iPhone; U; CPU iPhone OS 4_1 like Mac OS X; en-us) AppleWebKit/532.9 (KHTML, like Gecko) Version/4.0.5 Mobile/8B117 Safari/6531.22.7';

	public function set_up()
	{
		// set a baseline user agent
		$_SERVER['HTTP_USER_AGENT'] = $this->_user_agent;

		$this->ci_vfs_clone('application/config/user_agents.php');
		$this->agent = new CI_User_agent();
		$this->ci_instance_var('agent', $this->agent);
	}

	// --------------------------------------------------------------------

	public function test_accept_lang()
	{
		$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'en';
		$this->assertTrue($this->agent->accept_lang());
		unset($_SERVER['HTTP_ACCEPT_LANGUAGE']);
		$this->assertTrue($this->agent->accept_lang('en'));
		$this->assertFalse($this->agent->accept_lang('fr'));
	}

	// --------------------------------------------------------------------

	public function test_mobile()
	{
		// Mobile Not Set
		$_SERVER['HTTP_USER_AGENT'] = $this->_mobile_ua;
		$this->assertEquals('', $this->agent->mobile());
		unset($_SERVER['HTTP_USER_AGENT']);
	}

	// --------------------------------------------------------------------

	public function test_is_functions()
	{
		$this->assertTrue($this->agent->is_browser());
		$this->assertTrue($this->agent->is_browser('Safari'));
		$this->assertFalse($this->agent->is_browser('Firefox'));
		$this->assertFalse($this->agent->is_robot());
		$this->assertFalse($this->agent->is_mobile());
	}

	// --------------------------------------------------------------------

	public function test_referrer()
	{
		$_SERVER['HTTP_REFERER'] = 'http://codeigniter.com/userguide3/';
		$this->assertTrue($this->agent->is_referral());
		$this->assertEquals('http://codeigniter.com/userguide3/', $this->agent->referrer());

		$this->agent->referer = NULL;
		unset($_SERVER['HTTP_REFERER']);
		$this->assertFalse($this->agent->is_referral());
		$this->assertEquals('', $this->agent->referrer());
	}

	// --------------------------------------------------------------------

	public function test_agent_string()
	{
		$this->assertEquals($this->_user_agent, $this->agent->agent_string());
	}

	// --------------------------------------------------------------------

	public function test_browser_info()
	{
		$this->assertEquals('Mac OS X', $this->agent->platform());
		$this->assertEquals('Safari', $this->agent->browser());
		$this->assertEquals('533.20.27', $this->agent->version());
		$this->assertEquals('', $this->agent->robot());
	}

	// --------------------------------------------------------------------

	public function test_charsets()
	{
		$_SERVER['HTTP_ACCEPT_CHARSET'] = 'utf8';
		$this->agent->charsets = array();
		$this->agent->charsets();
		$this->assertTrue($this->agent->accept_charset('utf8'));
		$this->assertFalse($this->agent->accept_charset('foo'));
		$this->assertEquals('utf8', $this->agent->charsets[0]);

		$_SERVER['HTTP_ACCEPT_CHARSET'] = '';
		$this->agent->charsets = array();
		$this->assertFalse($this->agent->accept_charset());
		$this->assertEquals('Undefined', $this->agent->charsets[0]);

		$_SERVER['HTTP_ACCEPT_CHARSET'] = 'iso-8859-5, unicode-1-1; q=0.8';
		$this->agent->charsets = array();
		$this->assertTrue($this->agent->accept_charset('iso-8859-5'));
		$this->assertTrue($this->agent->accept_charset('unicode-1-1'));
		$this->assertFalse($this->agent->accept_charset('foo'));
		$this->assertEquals('iso-8859-5', $this->agent->charsets[0]);
		$this->assertEquals('unicode-1-1', $this->agent->charsets[1]);

		unset($_SERVER['HTTP_ACCEPT_CHARSET']);
	}

	public function test_parse()
	{
		$new_agent = 'Mozilla/5.0 (Android; Mobile; rv:13.0) Gecko/13.0 Firefox/13.0';
		$this->agent->parse($new_agent);

		$this->assertEquals('Android', $this->agent->platform());
		$this->assertEquals('Firefox', $this->agent->browser());
		$this->assertEquals('13.0', $this->agent->version());
		$this->assertEquals('', $this->agent->robot());
		$this->assertEquals('Android', $this->agent->mobile());
		$this->assertEquals($new_agent, $this->agent->agent_string());
		$this->assertTrue($this->agent->is_browser());
		$this->assertFalse($this->agent->is_robot());
		$this->assertTrue($this->agent->is_mobile());
		$this->assertTrue($this->agent->is_mobile('android'));
	}

	public function test_parse_vivaldi()
	{
		$vivaldi_agent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Vivaldi/6.5.3206.48';
		$this->agent->parse($vivaldi_agent);

		$this->assertEquals('Windows 10', $this->agent->platform());
		$this->assertEquals('Vivaldi', $this->agent->browser());
		$this->assertEquals('6.5.3206.48', $this->agent->version());
		$this->assertEquals('', $this->agent->robot());
		$this->assertTrue($this->agent->is_browser());
		$this->assertFalse($this->agent->is_robot());

		$chrome_agent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';
		$this->agent->parse($chrome_agent);

		$this->assertEquals('Chrome', $this->agent->browser());
		$this->assertEquals('120.0.0.0', $this->agent->version());
	}

	public function test_parse_edge()
	{
		// Chromium-based Edge (desktop) - must not be reported as Chrome.
		$this->agent->parse('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36 Edg/91.0.864.59');
		$this->assertEquals('Edge', $this->agent->browser());
		$this->assertEquals('91.0.864.59', $this->agent->version());
		$this->assertTrue($this->agent->is_browser('Edg'));
		$this->assertFalse($this->agent->is_browser('Chrome'));
		$this->assertFalse($this->agent->is_browser('Edge'));

		// Legacy EdgeHTML (Spartan) - the Edge rule must take precedence over Edg.
		$this->agent->parse('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/70.0.3538.102 Safari/537.36 Edge/18.18363');
		$this->assertEquals('Edge Legacy', $this->agent->browser());
		$this->assertEquals('18.18363', $this->agent->version());
		$this->assertTrue($this->agent->is_browser('Edge'));
		$this->assertFalse($this->agent->is_browser('Edg'));

		// Mobile Chromium-based Edge tokens (EdgA and EdgiOS) omit the trailing "e".
		$this->agent->parse('Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36 EdgA/120.0.0.0');
		$this->assertEquals('Edge', $this->agent->browser());
		$this->assertEquals('120.0.0.0', $this->agent->version());

		$this->agent->parse('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 EdgiOS/120.0.2210.126 Mobile/15E148 Safari/605.1.15');
		$this->assertEquals('Edge', $this->agent->browser());
		$this->assertEquals('120.0.2210.126', $this->agent->version());
	}

	public function test_parse_robot()
	{
		$robot_agent = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';
		$this->agent->parse($robot_agent);

		$this->assertSame('Unknown Platform', $this->agent->platform());
		$this->assertSame('Googlebot', $this->agent->robot());
		$this->assertSame('', $this->agent->browser());
		$this->assertSame('', $this->agent->version());
		$this->assertSame('', $this->agent->mobile());
		$this->assertTrue($this->agent->is_robot());
		$this->assertTrue($this->agent->is_robot('googlebot'));
		$this->assertFalse($this->agent->is_robot('bingbot'));
		$this->assertFalse($this->agent->is_browser());
		$this->assertFalse($this->agent->is_mobile());
		$this->assertSame($robot_agent, $this->agent->agent_string());
	}

	public function test_parse_unknown_and_empty_agent()
	{
		$this->agent->parse('Custom Agent');

		$this->assertSame('Unknown Platform', $this->agent->platform());
		$this->assertSame('', $this->agent->browser());
		$this->assertSame('', $this->agent->robot());
		$this->assertSame('', $this->agent->mobile());
		$this->assertSame('Custom Agent', $this->agent->agent_string());
		$this->assertFalse($this->agent->is_browser());
		$this->assertFalse($this->agent->is_robot());
		$this->assertFalse($this->agent->is_mobile());

		$this->agent->parse('');

		$this->assertSame('', $this->agent->agent_string());
		$this->assertFalse($this->agent->is_browser());
		$this->assertFalse($this->agent->is_robot());
		$this->assertFalse($this->agent->is_mobile());
	}

	// --------------------------------------------------------------------

	public function test_languages()
	{
		$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'en-US,en;q=0.8,fr;q=0.5';
		$this->agent->languages = array();

		$this->assertSame(
			array('en-us', 'en', 'fr'),
			$this->agent->languages()
		);
		$this->assertTrue($this->agent->accept_lang('en-US'));
		$this->assertTrue($this->agent->accept_lang('fr'));
		$this->assertFalse($this->agent->accept_lang('de'));

		$_SERVER['HTTP_ACCEPT_LANGUAGE'] = '';
		$this->agent->languages = array();
		$this->assertSame(array('Undefined'), $this->agent->languages());
		$this->assertFalse($this->agent->accept_lang());

		// Cached values are returned without re-reading the server variable.
		$this->agent->languages = array('de');
		$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'en';
		$this->assertSame(array('de'), $this->agent->languages());

		unset($_SERVER['HTTP_ACCEPT_LANGUAGE']);
	}


	// --------------------------------------------------------------------

	public function test_environment_user_agents_config_is_loaded()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_ua_env_'.uniqid('', TRUE);
		mkdir($dir.'/config/development', 0777, TRUE);
		$config = <<<'PHP'
<?php
$platforms = array('EnvAgent' => 'EnvPlatform');
$browsers = array('EnvAgent' => 'EnvBrowser');
$mobiles = array();
$robots = array();
PHP;
		file_put_contents($dir.'/config/development/user_agents.php', $config);

		$project_base = var_export(PROJECT_BASE, TRUE);
		$app_path = var_export($dir.'/', TRUE);
		$script = "define('BASEPATH', {$project_base}.'system/');"
			."define('APPPATH', {$app_path});"
			."define('ENVIRONMENT', 'development');"
			."function log_message(\$level, \$message) { return TRUE; }"
			."\$_SERVER['HTTP_USER_AGENT'] = 'EnvAgent/1.0';"
			."require BASEPATH.'libraries/User_agent.php';"
			."\$agent = new CI_User_agent();"
			."echo \$agent->platform().'|'.\$agent->browser().'|'.\$agent->version();";
		$response = $this->run_php_cli($script);
		@unlink($dir.'/config/development/user_agents.php');
		@rmdir($dir.'/config/development');
		@rmdir($dir.'/config');
		@rmdir($dir);

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('EnvPlatform|EnvBrowser|1.0', $response['output']);
	}

	// --------------------------------------------------------------------

	public function test_null_inputs_to_accept_helpers_are_handled_without_php_errors()
	{
		$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'en-US,en;q=0.8';
		$_SERVER['HTTP_ACCEPT_CHARSET'] = 'utf-8, iso-8859-5';
		$this->agent->languages = array();
		$this->agent->charsets = array();

		$agent = $this->agent;
		$result = $this->ci_call_without_php_errors(function () use ($agent)
		{
			return array(
				'lang_null' => $agent->accept_lang(NULL),
				'lang_int' => $agent->accept_lang(123),
				'lang_match' => $agent->accept_lang('en-US'),
				'lang_default' => $agent->accept_lang(),
				'charset_null' => $agent->accept_charset(NULL),
				'charset_int' => $agent->accept_charset(123),
				'charset_match' => $agent->accept_charset('UTF-8'),
				'charset_default' => $agent->accept_charset()
			);
		});

		unset($_SERVER['HTTP_ACCEPT_LANGUAGE'], $_SERVER['HTTP_ACCEPT_CHARSET']);

		$this->assertFalse($result['lang_null']);
		$this->assertFalse($result['lang_int']);
		$this->assertTrue($result['lang_match']);
		$this->assertTrue($result['lang_default']);
		$this->assertFalse($result['charset_null']);
		$this->assertFalse($result['charset_int']);
		$this->assertTrue($result['charset_match']);
		$this->assertTrue($result['charset_default']);
	}

}
