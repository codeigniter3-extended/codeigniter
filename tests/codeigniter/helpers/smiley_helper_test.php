<?php

class Smiley_helper_test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('smiley');
		$this->ci_vfs_clone('application/config/smileys.php');
	}

	// --------------------------------------------------------------------

	public function test_smiley_js_initial_setup_and_updates()
	{
		$output = smiley_js(array('message' => 'msg_field', 'other' => 'other_field'), '', TRUE);

		$this->assertStringContains('<script type="text/javascript" charset="utf-8">/*<![CDATA[ */', $output);
		$this->assertStringContains('var smiley_map = {"message" : "msg_field","other" : "other_field"};', $output);
		$this->assertStringContains('function insert_smiley(smiley, field_id)', $output);
		$this->assertStringContains('// ]]></script>', $output);

		$update = smiley_js(array('third' => 'third_field'), '', FALSE);
		$this->assertSame('smiley_map["third"] = "third_field";'."\n", $update);

		$string_alias_update = smiley_js('single', 'single_field', FALSE);
		$this->assertSame('smiley_map["single"] = "single_field";'."\n", $string_alias_update);

		$this->assertSame('', smiley_js('', '', FALSE));
		$this->assertSame(
			'<script type="text/javascript" charset="utf-8">/*<![CDATA[ */// ]]></script>',
			smiley_js('', '', TRUE)
		);
	}

	// --------------------------------------------------------------------

	public function test_get_clickable_smileys()
	{
		$links = get_clickable_smileys('http://example.com/images', 'message');

		$this->assertTrue(is_array($links));

		$smileys = _get_smiley_array();
		$unique_images = array();
		foreach ($smileys as $smiley)
		{
			$unique_images[$smiley[0]] = TRUE;
		}

		$this->assertCount(count($unique_images), $links);
		$this->assertSame(
			'<a href="javascript:void(0);" onclick="insert_smiley(\':-)\', \'message\')"><img src="http://example.com/images/grin.gif" alt="grin" style="width: 19; height: 19; border: 0;" /></a>',
			$links[0]
		);

		$wink_count = 0;
		$mad_count = 0;
		$angry_count = 0;
		foreach ($links as $link)
		{
			$this->assertStringContains('src="http://example.com/images/', $link);
			strpos($link, 'src="http://example.com/images/wink.gif"') !== FALSE && $wink_count++;
			strpos($link, 'src="http://example.com/images/mad.gif"') !== FALSE && $mad_count++;
			strpos($link, 'src="http://example.com/images/angry.gif"') !== FALSE && $angry_count++;
		}

		$this->assertSame(1, $wink_count);
		$this->assertSame(1, $mad_count);
		$this->assertSame(1, $angry_count);

		$trailing_slash_links = get_clickable_smileys('http://example.com/images/', 'message');
		$this->assertSame($links, $trailing_slash_links);

		$custom = array(':-)' => array('happy.png', '10', '20', 'happy'));
		$custom_links = $this->ci_call_without_php_errors(function () use ($custom)
		{
			return get_clickable_smileys('http://example.com/images', $custom);
		});
		$this->assertCount(1, $custom_links);
		$this->assertStringContains('src="http://example.com/images/happy.png"', $custom_links[0]);
		$this->assertStringContains('onclick="insert_smiley(\':-)\', \'\')"', $custom_links[0]);

		$empty_links = $this->ci_call_without_php_errors(function ()
		{
			return get_clickable_smileys('http://example.com/images', array());
		});
		$this->assertSame(array(), $empty_links);
	}

	// --------------------------------------------------------------------

	public function test_parse_smileys()
	{
		$smile = '<img src="http://example.com/smileys/smile.gif" alt="smile" style="width: 19; height: 19; border: 0;" />';
		$lol = '<img src="http://example.com/smileys/lol.gif" alt="LOL" style="width: 19; height: 19; border: 0;" />';

		$this->assertSame(
			'Hello '.$smile.' and '.$lol.' and '.$smile.' again',
			parse_smileys('Hello :) and :lol: and :) again', 'http://example.com/smileys')
		);

		$this->assertSame(
			'Hello '.$smile.' and '.$lol.' and '.$smile.' again',
			parse_smileys('Hello :) and :lol: and :) again', 'http://example.com/smileys/')
		);

		$custom = array(':-)' => array('happy.png', '10', '20', 'happy'));
		$this->assertSame(
			'Hi <img src="http://cdn.example/img/happy.png" alt="happy" style="width: 10; height: 20; border: 0;" /> there',
			parse_smileys('Hi :-) there', 'http://cdn.example/img', $custom)
		);

		$this->assertSame('Hi :-) there', parse_smileys('Hi :-) there', '', $custom));
		$this->assertSame('plain text', parse_smileys('plain text', 'http://example.com/smileys'));
	}

	// --------------------------------------------------------------------

	public function test_get_smiley_array()
	{
		$smileys = _get_smiley_array();

		$this->assertTrue(is_array($smileys));
		$this->assertArrayHasKey(':-)', $smileys);
		$this->assertSame(array('grin.gif', '19', '19', 'grin'), $smileys[':-)']);
	}

	// --------------------------------------------------------------------

	public function test_get_smiley_array_without_config_returns_false()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_smiley_'.uniqid('', TRUE);
		mkdir($dir, 0777, TRUE);

		$project_base = var_export(PROJECT_BASE, TRUE);
		$app_path = var_export($dir.'/', TRUE);
		$script = "define('BASEPATH', {$project_base}.'system/');"
			."define('APPPATH', {$app_path});"
			."define('ENVIRONMENT', 'development');"
			."require BASEPATH.'helpers/smiley_helper.php';"
			."var_export(_get_smiley_array());";

		$response = $this->run_php_cli($script);
		@rmdir($dir);

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('false', $response['output']);
	}

	// --------------------------------------------------------------------

	public function test_get_smiley_array_environment_override()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_smiley_env_'.uniqid('', TRUE);
		mkdir($dir.'/config/development', 0777, TRUE);
		file_put_contents($dir.'/config/smileys.php', '<?php $smileys = array(\':-)\' => array(\'base.gif\', \'1\', \'1\', \'base\'));');
		file_put_contents($dir.'/config/development/smileys.php', '<?php $smileys = array(\':-)\' => array(\'env.gif\', \'2\', \'2\', \'env\'));');

		$project_base = var_export(PROJECT_BASE, TRUE);
		$app_path = var_export($dir.'/', TRUE);
		$script = "define('BASEPATH', {$project_base}.'system/');"
			."define('APPPATH', {$app_path});"
			."define('ENVIRONMENT', 'development');"
			."require BASEPATH.'helpers/smiley_helper.php';"
			."\$s = _get_smiley_array(); echo \$s[':-)'][0];";
		$response = $this->run_php_cli($script);
		@unlink($dir.'/config/development/smileys.php');
		@unlink($dir.'/config/smileys.php');
		@rmdir($dir.'/config/development');
		@rmdir($dir.'/config');
		@rmdir($dir);

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('env.gif', $response['output']);
	}

	// --------------------------------------------------------------------

	public function test_null_smiley_inputs_without_php_errors()
	{
		$links = $this->ci_call_without_php_errors(function ()
		{
			return get_clickable_smileys(NULL, 'message');
		});
		$parsed_null = $this->ci_call_without_php_errors(function ()
		{
			return parse_smileys(NULL, 'http://example.com/smileys');
		});
		$parsed_null_url = $this->ci_call_without_php_errors(function ()
		{
			return parse_smileys(
				'Hi :-) there',
				NULL,
				array(':-)' => array('happy.png', '10', '20', 'happy'))
			);
		});

		$this->assertTrue(is_array($links));
		$this->assertStringContains('src="/grin.gif"', $links[0]);
		$this->assertStringContains("insert_smiley(':-)', 'message')", $links[0]);
		$this->assertSame('', $parsed_null);
		$this->assertStringContains('src="/happy.png"', $parsed_null_url);
	}

	// --------------------------------------------------------------------

	public function test_scalar_smiley_inputs_without_php_errors()
	{
		$result = $this->ci_call_without_php_errors(function ()
		{
			$links = get_clickable_smileys(123, 'message');
			return array(
				'links' => $links,
				'parsed_int' => parse_smileys(123, 'image'),
				'parsed_url_int' => parse_smileys(
					'Hi :-) there',
					456,
					array(':-)' => array('happy.png', '10', '20', 'happy'))
				),
				'parsed_empty_url' => parse_smileys(123, '')
			);
		});

		$this->assertTrue(is_array($result['links']));
		$this->assertStringContains('src="123/grin.gif"', $result['links'][0]);
		$this->assertSame('123', $result['parsed_int']);
		$this->assertStringContains('src="456/happy.png"', $result['parsed_url_int']);
		$this->assertSame(123, $result['parsed_empty_url']);
	}

}
