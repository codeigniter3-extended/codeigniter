<?php

class Output_test extends CI_TestCase {

	public $output;
	protected $_output_data = '';

	public function set_up()
	{
		$this->_output_data =<<<HTML
		<html>
			<head>
				<title>Basic HTML</title>
			</head>
			<body>
				Test
			</body>
		</html>
HTML;
		$this->ci_set_config('charset', 'UTF-8');
		$this->ci_vfs_clone(array('system/core/Benchmark.php', 'system/core/Config.php'));
		$output = $this->ci_core_class('output');
		$this->output = new $output();
	}

	// --------------------------------------------------------------------

	public function test_set_get_append_output()
	{
		$append = "<!-- comment /-->\n";

		$this->assertEquals(
			$this->_output_data.$append,
			$this->output
				->set_output($this->_output_data)
				->append_output("<!-- comment /-->\n")
				->get_output()
		);
	}

	// --------------------------------------------------------------------

	public function test_get_content_type()
	{
		$this->assertEquals('text/html', $this->output->get_content_type());
	}

	// --------------------------------------------------------------------

	// --------------------------------------------------------------------

	public function test_display_empty_string_overrides_final_output()
	{
		$this->output->final_output = 'Default output';

		ob_start();
		$this->output->_display('');
		$displayed = ob_get_clean();

		$this->assertSame('', $displayed);
	}

	// --------------------------------------------------------------------

	public function test_display_null_uses_final_output()
	{
		$this->output->final_output = 'Default output';

		ob_start();
		$this->output->_display();
		$displayed = ob_get_clean();

		$this->assertSame('Default output', $displayed);
	}

	// --------------------------------------------------------------------

	public function test_get_header()
	{
		$this->assertNull($this->output->get_header('Non-Existent-Header'));

		// TODO: Find a way to test header() values as well. Currently,
		//	 PHPUnit prevents this by not using output buffering.

		$this->output->set_content_type('text/plain', 'WINDOWS-1251');
		$this->assertEquals(
			'text/plain; charset=WINDOWS-1251',
			$this->output->get_header('content-type')
		);
	}


	// --------------------------------------------------------------------

	public function test_enable_profiler()
	{
		$this->assertFalse($this->output->enable_profiler);
		$this->assertSame($this->output, $this->output->enable_profiler());
		$this->assertTrue($this->output->enable_profiler);

		$this->output->enable_profiler('not-bool');
		$this->assertTrue($this->output->enable_profiler);

		$this->output->enable_profiler(FALSE);
		$this->assertFalse($this->output->enable_profiler);
	}

	// --------------------------------------------------------------------

	public function test_set_profiler_sections()
	{
		$result = $this->output->set_profiler_sections(array(
			'queries' => 1,
			'sections' => FALSE,
			'query_toggle_count' => '25'
		));

		$this->assertSame($this->output, $result);

		$property = new ReflectionProperty('CI_Output', '_profiler_sections');
		$property->setAccessible(TRUE);
		$sections = $property->getValue($this->output);

		$this->assertTrue($sections['queries']);
		$this->assertFalse($sections['sections']);
		$this->assertSame(25, $sections['query_toggle_count']);
	}

	// --------------------------------------------------------------------

	public function test_cache()
	{
		$this->assertSame($this->output, $this->output->cache(15));
		$this->assertSame(15, $this->output->cache_expiration);

		$this->output->cache('invalid');
		$this->assertSame(0, $this->output->cache_expiration);

		$this->output->cache('30');
		$this->assertSame('30', $this->output->cache_expiration);
	}

	// --------------------------------------------------------------------

	public function test_set_header()
	{
		$this->assertSame($this->output, $this->output->set_header('X-Test: value'));
		$this->assertSame(
			array(array('X-Test: value', TRUE)),
			$this->output->headers
		);

		$this->output->set_header('X-Test: other', FALSE);
		$this->assertSame(
			array(
				array('X-Test: value', TRUE),
				array('X-Test: other', FALSE)
			),
			$this->output->headers
		);

		// When zlib.output_compression is enabled, Content-Length is skipped.
		$zlib = new ReflectionProperty('CI_Output', '_zlib_oc');
		$zlib->setAccessible(TRUE);
		$zlib->setValue($this->output, TRUE);

		$this->output->headers = array();
		$this->output->set_header('Content-Length: 100');
		$this->assertSame(array(), $this->output->headers);

		$this->output->set_header('Content-Type: text/plain');
		$this->assertSame(
			array(array('Content-Type: text/plain', TRUE)),
			$this->output->headers
		);
	}

	// --------------------------------------------------------------------

	public function test_set_content_type_extension_lookup()
	{
		$this->assertSame($this->output, $this->output->set_content_type('json'));

		$this->assertSame('application/json', $this->output->get_content_type());
		$this->assertSame(
			'application/json; charset=UTF-8',
			$this->output->get_header('content-type')
		);

		$this->output->headers = array();
		$this->output->set_content_type('.png');
		$this->assertSame('image/png', $this->output->get_content_type());
		$this->assertSame(
			'image/png; charset=UTF-8',
			$this->output->get_header('content-type')
		);
	}

	// --------------------------------------------------------------------

	public function test_delete_cache()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_output_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);
		$prefix = 'http://example.com/index.php';

		$uri = new Mock_Core_URI();
		$uri->uri_string = 'articles/view';
		$this->ci_set_config(array(
			'cache_path' => $dir,
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => FALSE,
			'charset' => 'UTF-8'
		));
		$this->ci_instance_var('uri', $uri);

		$cache_file = $dir.md5($prefix.'articles/view');
		file_put_contents($cache_file, 'cached');

		$deleted = $this->output->delete_cache();
		$deleted_exists = file_exists($cache_file);
		$missing_result = $this->output->delete_cache();

		$explicit_file = $dir.md5($prefix.'explicit/path');
		file_put_contents($explicit_file, 'cached');
		$explicit_result = $this->output->delete_cache('/explicit/path');
		$explicit_exists = file_exists($explicit_file);

		$this->ci_set_config('cache_path', $dir.'missing/');
		$bad_path_result = $this->output->delete_cache();

		@rmdir($dir);

		$this->assertTrue($deleted);
		$this->assertFalse($deleted_exists);
		$this->assertFalse($missing_result);
		$this->assertTrue($explicit_result);
		$this->assertFalse($explicit_exists);
		$this->assertFalse($bad_path_result);
	}

	// --------------------------------------------------------------------

	public function test_delete_cache_appends_query_string()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_output_qs_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);
		$prefix = 'http://example.com/index.php';

		$uri = new Mock_Core_URI();
		$uri->uri_string = 'search/results';
		$this->ci_set_config(array(
			'cache_path' => $dir,
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'cache_query_string' => TRUE,
			'charset' => 'UTF-8'
		));
		$this->ci_instance_var('uri', $uri);

		$_SERVER['QUERY_STRING'] = 'q=cats&page=2';
		$cache_file = $dir.md5($prefix.'search/results?q=cats&page=2');
		file_put_contents($cache_file, 'cached');

		$deleted = $this->output->delete_cache();
		$deleted_exists = file_exists($cache_file);

		// Also exercise the allowed query-string array branch.
		$_GET = array('q' => 'cats', 'page' => '2', 'ignored' => 'yes');
		$uri->uri_string = 'search/filtered';
		$this->ci_set_config('cache_query_string', array('q'));
		$array_file = $dir.md5($prefix.'search/filtered?q=cats');
		file_put_contents($array_file, 'cached');

		$array_deleted = $this->output->delete_cache();
		$array_exists = file_exists($array_file);

		unset($_SERVER['QUERY_STRING']);
		$_GET = array();
		@unlink($cache_file);
		@unlink($array_file);
		@rmdir($dir);

		$this->assertTrue($deleted);
		$this->assertFalse($deleted_exists);
		$this->assertTrue($array_deleted);
		$this->assertFalse($array_exists);
	}
}
