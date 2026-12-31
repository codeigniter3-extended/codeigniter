<?php

class Javascript_test_Loader {

	public $CI;
	public $libraries = array();
	public $vars_calls = array();

	public function __construct($ci)
	{
		$this->CI = $ci;
	}

	public function library($library, $params = NULL, $object_name = NULL)
	{
		$this->libraries[] = array($library, $params, $object_name);

		if ($library === 'Javascript/jquery')
		{
			require_once SYSTEM_PATH.'libraries/Javascript/Jquery.php';
			$this->CI->jquery = new CI_Jquery($params);
		}

		return $this;
	}

	public function vars($vars, $val = '')
	{
		$this->vars_calls[] = is_array($vars) ? $vars : array($vars => $val);
		return $this;
	}
}

class Javascript_test_Javascript extends CI_Javascript {

	public function open_script($src = '')
	{
		return $this->_open_script($src);
	}

	public function close_script($extra = "\n")
	{
		return $this->_close_script($extra);
	}

	public function is_associative_array($arr)
	{
		return $this->_is_associative_array($arr);
	}

	public function prep_args($result, $is_key = FALSE)
	{
		return $this->_prep_args($result, $is_key);
	}
}

class Javascript_test_Result {

	public function result_array()
	{
		return array('id' => 7, 'label' => 'item');
	}
}

class Javascript_test_Invalid_Result {

	public function result_array()
	{
		return NULL;
	}
}

class Javascript_test_Null_Config {

	public function item($key, $index = '')
	{
		return NULL;
	}
}

class Javascript_test extends CI_TestCase {

	protected $loader;
	protected $ci;

	public function set_up()
	{
		$this->ci_set_config(array(
			'charset' => 'UTF-8',
			'base_url' => 'http://example.com/',
			'javascript_location' => 'js/',
			'javascript_ajax_img' => '',
			'index_page' => 'index.php',
			'enable_query_strings' => FALSE
		));

		$this->ci = $this->ci_instance();
		$this->loader = new Javascript_test_Loader($this->ci);
		$this->ci->load = $this->loader;
	}

	// --------------------------------------------------------------------

	public function test_constructor_loads_driver_and_autoloads_script()
	{
		$js = new CI_Javascript();

		$this->assertSame('Javascript/jquery', $this->loader->libraries[0][0]);
		$this->assertSame(array('autoload' => TRUE), $this->loader->libraries[0][1]);
		$this->assertSame($js->js, $this->ci->jquery);
		$this->assertCount(1, $this->ci->jquery->jquery_code_for_load);
		$this->assertSame(
			'<script type="text/javascript" charset="utf-8" src="http://example.com/js/"></script>'."\n",
			$this->ci->jquery->jquery_code_for_load[0]
		);
	}

	// --------------------------------------------------------------------

	public function test_constructor_accepts_autoload_false_and_empty_driver()
	{
		$js = new CI_Javascript(array(
			'js_library_driver' => '',
			'autoload' => FALSE
		));

		$this->assertSame('Javascript/jquery', $this->loader->libraries[0][0]);
		$this->assertSame(array('autoload' => FALSE), $this->loader->libraries[0][1]);
		$this->assertCount(0, $js->js->jquery_code_for_load);
	}

	// --------------------------------------------------------------------

	public function test_event_wrappers()
	{
		$js = new CI_Javascript(array('autoload' => FALSE));
		$events = array('blur', 'change', 'click', 'dblclick', 'error', 'focus', 'keydown', 'keyup', 'load', 'mousedown', 'mouseout', 'mouseover', 'mouseup', 'resize', 'scroll', 'unload');

		foreach ($events as $event)
		{
			$before = count($this->ci->jquery->jquery_code_for_compile);
			$result = call_user_func(array($js, $event), '#field', 'doIt();');

			$this->assertStringContains('$("#field").'.$event.'(function(){', $result);
			$this->assertStringContains('doIt();', $result);
			$this->assertCount($before + 1, $this->ci->jquery->jquery_code_for_compile);
		}

		$click = $js->click('#field', 'doIt();');
		$this->assertStringContains('return false;', $click);

		$click = $js->click('#field', 'doIt();', FALSE);
		$this->assertTrue(strpos($click, 'return false;') === FALSE);

		$before = count($this->ci->jquery->jquery_code_for_compile);
		$hover = $js->hover('#field', 'over();', 'out();');
		$this->assertStringContains('$("#field").hover(', $hover);
		$this->assertStringContains('over();', $hover);
		$this->assertStringContains('out();', $hover);
		$this->assertCount($before + 1, $this->ci->jquery->jquery_code_for_compile);
	}

	// --------------------------------------------------------------------

	public function test_effect_wrappers()
	{
		$js = new CI_Javascript(array('autoload' => FALSE));

		$this->assertSame('$("#el").addClass("active");', $js->addClass('#el', 'active'));
		$this->assertSame('$("#el").removeClass("active");', $js->removeClass('#el', 'active'));
		$this->assertSame('$("#el").toggleClass("active");', $js->toggleClass('#el', 'active'));
		$this->assertSame('$("#el").toggle();', $js->toggle('#el'));

		$animate = $js->animate('#el', array('opacity' => 0.5, 'left' => '10px'), 'fast', 'complete();');
		$this->assertStringContains('$("#el").animate({', $animate);
		$this->assertStringContains("opacity: '0.5'", $animate);
		$this->assertStringContains("left: '10px'", $animate);
		$this->assertStringContains('}, "fast", complete(););', $animate);

		$fade_in = $js->fadeIn('#el', 'slow', 'cb();');
		$this->assertSame("\$(\"#el\").fadeIn(\"slow\", function(){\ncb();\n});", $fade_in);

		$fade_out = $js->fadeOut('#el', 'slow', 'cb();');
		$this->assertStringContains('$("#el").fadeOut("slow", function(){', $fade_out);

		$this->assertStringContains('$("#el").slideUp("slow", function(){', $js->slideUp('#el', 'slow', 'cb();'));
		$this->assertStringContains('$("#el").slideDown("slow", function(){', $js->slideDown('#el', 'slow', 'cb();'));
		$this->assertStringContains('$("#el").slideToggle("slow", function(){', $js->slideToggle('#el', 'slow', 'cb();'));
		$this->assertStringContains('$("#el").hide("slow", function(){', $js->hide('#el', 'slow', 'cb();'));
		$this->assertStringContains('$("#el").show("slow", function(){', $js->show('#el', 'slow', 'cb();'));

		// Invalid speeds are ignored by the driver.
		$this->assertSame('$("#el").fadeIn();', $js->fadeIn('#el', 'bogus'));
		$this->assertSame('$("#el").fadeIn(100);', $js->fadeIn('#el', '100'));
	}

	// --------------------------------------------------------------------

	public function test_output_and_ready_append_compile_code()
	{
		$js = new CI_Javascript(array('autoload' => FALSE));

		$js->output('var one = 1;');
		$js->output(array('var two = 2;', 'var three = 3;'));
		$js->ready('readyOne();');
		$js->ready(array('readyTwo();', 'readyThree();'));

		$this->assertSame(array(
			"\tvar one = 1;\n",
			"\tvar two = 2;\n",
			"\tvar three = 3;\n",
			'readyOne();',
			'readyTwo();',
			'readyThree();'
		), $this->ci->jquery->jquery_code_for_compile);
	}

	// --------------------------------------------------------------------

	public function test_compile_and_clear_compile()
	{
		$js = new CI_Javascript(array('autoload' => FALSE));
		$this->loader->vars_calls = array();

		// No executable code: only library_src is passed to the loader.
		$js->compile('script_foot', TRUE);
		$this->assertCount(1, $this->loader->vars_calls);
		$this->assertSame(array('library_src' => ''), $this->loader->vars_calls[0]);

		$js->click('#save', 'save();');
		$this->loader->vars_calls = array();
		$js->compile('script_foot', TRUE);

		$this->assertCount(2, $this->loader->vars_calls);
		$this->assertArrayHasKey('script_foot', $this->loader->vars_calls[1]);
		$output = $this->loader->vars_calls[1]['script_foot'];
		$this->assertStringContains('<script type="text/javascript" charset="utf-8">', $output);
		$this->assertStringContains("// <![CDATA[\n", $output);
		$this->assertStringContains('$(document).ready(function() {', $output);
		$this->assertStringContains('$("#save").click(function(){', $output);
		$this->assertStringContains("// ]]>\n</script>", $output);

		$this->loader->vars_calls = array();
		$js->compile('raw_script', FALSE);
		$this->assertCount(2, $this->loader->vars_calls);
		$this->assertStringContains('$(document).ready(function() {', $this->loader->vars_calls[1]['raw_script']);
		$this->assertTrue(strpos($this->loader->vars_calls[1]['raw_script'], '<script') === FALSE);

		$js->clear_compile();
		$this->assertSame(array(), $this->ci->jquery->jquery_code_for_compile);

		$this->loader->vars_calls = array();
		$js->compile('after_clear', TRUE);
		$this->assertCount(1, $this->loader->vars_calls);
		$this->assertSame(array('library_src' => ''), $this->loader->vars_calls[0]);
	}

	// --------------------------------------------------------------------

	public function test_external_inline_and_update()
	{
		$js = new CI_Javascript(array('autoload' => FALSE));

		$this->assertSame(
			'<script type="text/javascript" charset="utf-8" src="http://example.com/js/"></script>'."\n",
			$js->external()
		);
		$this->assertSame(
			'<script type="text/javascript" charset="utf-8" src="http://cdn.example.com/lib.js"></script>'."\n",
			$js->external('http://cdn.example.com/lib.js')
		);
		$this->assertSame(
			"<script type=\"text/javascript\" charset=\"utf-8\" src=\"relative.js\"></script>\n",
			$js->external('relative.js', TRUE)
		);

		$this->assertSame(
			"<script type=\"text/javascript\" charset=\"utf-8\">\n// <![CDATA[\nvar x = 1;\n// ]]>\n</script>\n",
			$js->inline('var x = 1;')
		);
		$this->assertSame(
			"<script type=\"text/javascript\" charset=\"utf-8\">\nvar x = 1;\n</script>\n",
			$js->inline('var x = 1;', FALSE)
		);

		$update = $js->update('#container', 'controller/index', 'param:value');
		$this->assertStringContains('$("#container").empty();', $update);
		$this->assertStringContains('$("#container").prepend("Loading...");', $update);
		$this->assertStringContains("\$(\"#container\").load('controller/index', {'param':'value'});", $update);

		$this->ci_set_config('javascript_location', 'http://cdn.example.com/');
		$cdn = new CI_Javascript(array('autoload' => FALSE));
		$this->assertSame(
			'<script type="text/javascript" charset="utf-8" src="http://cdn.example.com/"></script>'."\n",
			$cdn->external()
		);
	}

	// --------------------------------------------------------------------

	public function test_protected_script_helpers()
	{
		$js = new Javascript_test_Javascript(array('autoload' => FALSE));

		$this->assertSame(
			'<script type="text/javascript" charset="utf-8">',
			$js->open_script()
		);
		$this->assertSame(
			'<script type="text/javascript" charset="utf-8" src="app.js">',
			$js->open_script('app.js')
		);
		$this->assertSame("</script>\n", $js->close_script());
		$this->assertSame('</script>', $js->close_script(''));
	}

	// --------------------------------------------------------------------

	public function test_protected_json_helpers()
	{
		$js = new Javascript_test_Javascript(array('autoload' => FALSE));

		$this->assertTrue($js->is_associative_array(array('a' => 1)));
		$this->assertFalse($js->is_associative_array(array(0 => 'a', 1 => 'b')));
		$this->assertTrue($js->is_associative_array(array(1 => 'a')));
		$this->assertFalse($js->is_associative_array(array()));

		$this->assertSame('null', $js->prep_args(NULL));
		$this->assertSame('true', $js->prep_args(TRUE));
		$this->assertSame('false', $js->prep_args(FALSE));
		$this->assertSame('42', (string) $js->prep_args(42));
		$this->assertSame('"a\/b"', $js->prep_args('a/b'));
		$this->assertSame('"12"', $js->prep_args(12, TRUE));
		$this->assertSame('"a\\\\b\\tc\\nd\\re\"f\/g"', $js->prep_args("a\\b\tc\nd\re\"f/g"));
	}

	// --------------------------------------------------------------------

	public function test_generate_json()
	{
		$js = new CI_Javascript(array('autoload' => FALSE));

		$this->assertSame('null', $js->generate_json());
		$this->assertSame('true', $js->generate_json(TRUE));
		$this->assertSame('false', $js->generate_json(FALSE));
		$this->assertSame(42, $js->generate_json(42));
		$this->assertSame('"hello"', $js->generate_json('hello'));
		$this->assertSame('"a\"b\/c"', $js->generate_json('a"b/c'));

		$this->assertSame(
			'{"name":"Joe","age":30}',
			$js->generate_json(array('name' => 'Joe', 'age' => 30))
		);
		$this->assertSame(
			'{"0":"one","1":"two"}',
			$js->generate_json(array('one', 'two'))
		);
		$this->assertSame(
			'["one","two"]',
			$js->generate_json(array('one', 'two'), TRUE)
		);
		$this->assertSame(
			'{"user":{"name":"Joe","roles":["admin","user"]}}',
			$js->generate_json(array(
				'user' => array(
					'name' => 'Joe',
					'roles' => array('admin', 'user')
				)
			), TRUE)
		);
		$this->assertSame('{}', $js->generate_json(array()));
		$this->assertSame('[]', $js->generate_json(array(), TRUE));

		$result = new Javascript_test_Result();
		$this->assertSame('{"id":7,"label":"item"}', $js->generate_json($result));

		$object = new stdClass();
		$object->foo = 'bar';
		$this->assertSame('{"foo":"bar"}', $js->generate_json($object));
		$this->assertSame(
			'{"a":1,"2":"two"}',
			$js->generate_json(array('a' => 1, 2 => 'two'))
		);

		$invalid = new Javascript_test_Invalid_Result();
		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Generate JSON Failed - Illegal key, value pair.'
		);
		$js->generate_json($invalid);
	}

	// --------------------------------------------------------------------

	public function test_jquery_driver_helpers()
	{
		$js = new CI_Javascript(array('autoload' => FALSE));
		$jq = $this->ci->jquery;

		$this->assertSame('$("#el").corner("round");', $jq->corner('#el', 'round'));
		$this->assertSame('$("#el").corner();', $jq->corner('#el'));

		$sortable = $jq->sortable('#list', array('axis' => 'y', 'handle' => '.handle'));
		$this->assertStringContains('$("#list").sortable({', $sortable);
		$this->assertStringContains('axis: y', $sortable);
		$this->assertStringContains('handle: .handle', $sortable);

		$jq->tablesorter('#table', '{sortList: [[0,0]]}');
		$code = $jq->jquery_code_for_compile;
		$last = end($code);
		$this->assertSame("\t\$(\"#table\").tablesorter({sortList: [[0,0]]});\n", $last);

		$jq->jquery_code_for_load = array();
		$jq->modal('modal.js');
		$jq->effect('fx.js');
		$jq->plugin('plugin.js');
		$jq->ui('ui.js');
		$this->assertCount(4, $jq->jquery_code_for_load);
		$this->assertStringContains('modal.js', $jq->jquery_code_for_load[0]);
		$this->assertStringContains('fx.js', $jq->jquery_code_for_load[1]);
		$this->assertStringContains('plugin.js', $jq->jquery_code_for_load[2]);
		$this->assertStringContains('ui.js', $jq->jquery_code_for_load[3]);

		$jq->jquery_code_for_load = array();
		$script = $jq->script('jquery.js', TRUE);
		$this->assertCount(1, $jq->jquery_code_for_load);
		$this->assertSame($script, $jq->jquery_code_for_load[0]);
		$this->assertSame(
			'<script type="text/javascript" charset="utf-8" src="jquery.js"></script>'."\n",
			$script
		);
	}

	// --------------------------------------------------------------------

	public function test_open_script_handles_null_charset_without_php_errors()
	{
		$old_config = $this->ci->config;
		$this->ci_instance_var('config', new Javascript_test_Null_Config());

		$js = $this->ci_call_without_php_errors(function ()
		{
			return new Javascript_test_Javascript(array('autoload' => FALSE));
		});
		$output = $this->ci_call_without_php_errors(function () use ($js)
		{
			return array($js->open_script(), $js->open_script('app.js'));
		});

		$this->ci_instance_var('config', $old_config);

		$this->assertSame('<script type="text/javascript" charset="">', $output[0]);
		$this->assertSame('<script type="text/javascript" charset="" src="app.js">', $output[1]);
	}

	// --------------------------------------------------------------------

	public function test_jquery_handles_null_inputs_without_php_errors()
	{
		$errors = array();
		set_error_handler(function ($severity, $message, $file, $line) use (&$errors)
		{
			// PHP 5.3 warns for strpos() with an empty needle; unrelated to null handling.
			if ($severity === E_WARNING && strpos($message, 'strpos(): Empty needle') !== FALSE)
			{
				return TRUE;
			}

			$errors[] = $severity.': '.$message.' in '.$file.':'.$line;
			return TRUE;
		});

		$jq = new CI_Jquery(NULL);

		$speed_method = new ReflectionMethod($jq, '_validate_speed');
		if (PHP_VERSION_ID < 80100) { $speed_method->setAccessible(TRUE); }
		$speed = $speed_method->invoke($jq, NULL);

		$updater_method = new ReflectionMethod($jq, '_updater');
		if (PHP_VERSION_ID < 80100) { $updater_method->setAccessible(TRUE); }
		$updater = $updater_method->invoke($jq, NULL, NULL, NULL);

		restore_error_handler();

		$this->assertSame(array(), $errors);
		$this->assertInstanceOf('CI_Jquery', $jq);
		$this->assertNull($speed);
		$this->assertTrue(is_string($updater));
		$this->assertStringContains('Loading...', $updater);
	}
}
