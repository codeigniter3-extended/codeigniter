<?php

class Lang_test extends CI_TestCase {

	protected $lang;

	public function set_up()
	{
		$loader_cls = $this->ci_core_class('load');
		$this->ci_instance_var('load', new $loader_cls);
		$cls = $this->ci_core_class('lang');
		$this->lang = new $cls;
	}

	// --------------------------------------------------------------------

	public function test_load()
	{
		// Regular usage
		$this->ci_vfs_clone('system/language/english/profiler_lang.php');
		$this->assertTrue($this->lang->load('profiler', 'english'));
		$this->assertEquals('URI STRING', $this->lang->language['profiler_uri_string']);

		// Already loaded file
		$this->assertNull($this->lang->load('profiler', 'english'));

		// Unspecified language (defaults to english)
		$this->ci_vfs_clone('system/language/english/date_lang.php');
		$this->assertTrue($this->lang->load('date'));
		$this->assertEquals('Year', $this->lang->language['date_year']);

		// A language other than english
		$this->ci_vfs_clone('system/language/english/email_lang.php', 'system/language/german/');
		$this->assertTrue($this->lang->load('email', 'german'));
		$this->assertEquals('german', $this->lang->is_loaded['email_lang.php']);

		// Non-existent file
		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Unable to load the requested language file: language/english/nonexistent_lang.php'
		);
		$this->lang->load('nonexistent');
	}

	// --------------------------------------------------------------------

	public function test_non_alpha_idiom()
	{
		// Non-alpha idiom (should act the same as unspecified language)
		// test with existing file
		$this->ci_vfs_clone('system/language/english/number_lang.php');
		$this->ci_vfs_clone('system/language/english/number_lang.php', 'system/language/123funny/');
		$this->assertTrue($this->lang->load('number', '123funny'));
		$this->assertEquals('Bytes', $this->lang->language['bytes']);

		// test without existing file
		$this->ci_vfs_clone('system/language/english/email_lang.php');
		$this->assertTrue($this->lang->load('email', '456funny'));
		$this->assertEquals('You did not specify a SMTP hostname.', $this->lang->language['email_no_hostname']);
	}

	// --------------------------------------------------------------------

	public function test_multiple_file_load()
	{
		// Multiple files
		$this->ci_vfs_clone('system/language/english/profiler_lang.php');
		$files = array(
			0 => 'profiler',
			1 => 'nonexistent'
		);
		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Unable to load the requested language file: language/english/nonexistent_lang.php'
		);
		$this->lang->load($files, 'english');
	}

	// --------------------------------------------------------------------

	public function test_alternative_path_load()
	{
		// Alternative Path
		$this->ci_vfs_clone('system/language/english/profiler_lang.php');
		$this->assertTrue($this->lang->load('profiler', 'english', FALSE, TRUE, 'vfs://system/'));
	}

	// --------------------------------------------------------------------

	public function test_load_return_array_and_empty_language_file()
	{
		$this->ci_vfs_clone('system/language/english/profiler_lang.php');
		$translations = $this->lang->load('profiler', 'english', TRUE);
		$this->assertTrue(is_array($translations));
		$this->assertSame('URI STRING', $translations['profiler_uri_string']);
		$this->assertFalse(isset($this->lang->is_loaded['profiler_lang.php']));

		$this->ci_vfs_create('empty_lang', '<?php // no data', NULL, 'system/language/english');
		$this->assertSame(array(), $this->lang->load('empty', 'english', TRUE));
		$this->assertFalse(isset($this->lang->is_loaded['empty_lang.php']));
	}

	// --------------------------------------------------------------------

	public function test_load_multiple_files_successfully()
	{
		$this->ci_vfs_clone(array(
			'system/language/english/profiler_lang.php',
			'system/language/english/date_lang.php'
		));

		$result = $this->lang->load(array('profiler', 'date'), 'english');

		$this->assertNull($result);
		$this->assertSame('URI STRING', $this->lang->language['profiler_uri_string']);
		$this->assertSame('Year', $this->lang->language['date_year']);
		$this->assertSame('english', $this->lang->is_loaded['profiler_lang.php']);
		$this->assertSame('english', $this->lang->is_loaded['date_lang.php']);
	}

	// --------------------------------------------------------------------

	public function test_load_package_override_language_file()
	{
		$this->ci_vfs_create(
			'date_lang',
			'<?php $lang = array("date_year" => "Package Year");',
			NULL,
			'package/language/english'
		);
		$package_path = rtrim($this->ci_vfs_path('package'), '/').'/';

		$this->ci_vfs_clone('system/language/english/date_lang.php');
		$loader = $this->getMockBuilder('CI_Loader')->setMethods(array('get_package_paths'))->getMock();
		$loader->expects($this->once())->method('get_package_paths')->with(TRUE)->will($this->returnValue(array(BASEPATH, $package_path)));
		$this->ci_instance_var('load', $loader);

		$this->assertTrue($this->lang->load('date', 'english'));
		$this->assertSame('Package Year', $this->lang->language['date_year']);
	}

	// --------------------------------------------------------------------

	public function test_load_empty_language_file_without_return()
	{
		$this->ci_vfs_create('empty_lang', '<?php // no data', NULL, 'system/language/english');

		$this->assertNull($this->lang->load('empty', 'english'));
		$this->assertFalse(isset($this->lang->is_loaded['empty_lang.php']));
	}

	// --------------------------------------------------------------------

	/**
	 * @depends	test_load
	 */
	public function test_line()
	{
		$this->ci_vfs_clone('system/language/english/profiler_lang.php');
		$this->lang->load('profiler', 'english');
		$this->assertEquals('URI STRING', $this->lang->line('profiler_uri_string'));
		$this->assertFalse($this->lang->line('nonexistent_string'));
		$this->assertFalse($this->lang->line(NULL));
	}

	// --------------------------------------------------------------------

	public function test_line_null_without_php_errors()
	{
		$lang = $this->lang;

		$result = $this->ci_call_without_php_errors(function () use ($lang)
		{
			return $lang->line(NULL);
		});

		$this->assertFalse($result);
	}

	// --------------------------------------------------------------------

	public function test_all_shipped_english_language_files_load()
	{
		$files = glob(PROJECT_BASE.'system/language/english/*_lang.php');
		$this->assertNotEmpty($files);

		foreach ($files as $file)
		{
			$name = basename($file, '_lang.php');
			$this->ci_vfs_clone('system/language/english/'.$name.'_lang.php');

			$translations = $this->lang->load($name, 'english', TRUE);
			$this->assertTrue(is_array($translations), $name);
			$this->assertNotEmpty($translations, $name);

			foreach ($translations as $key => $value)
			{
				$this->assertTrue(is_string($key), $name);
				$this->assertTrue(is_string($value), $name.':'.$key);
			}
		}
	}

	// --------------------------------------------------------------------

	public function test_line_scalar_values_without_php_errors()
	{
		$lang = $this->lang;

		$result = $this->ci_call_without_php_errors(function () use ($lang)
		{
			return array(
				$lang->line(0),
				$lang->line(123),
				$lang->line(FALSE),
				$lang->line(1.5),
				$lang->line('')
			);
		});

		$this->assertSame(array(FALSE, FALSE, FALSE, FALSE, FALSE), $result);
	}
}
