<?php

class Path_helper_test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('path');
	}

	public function test_set_realpath()
	{
		$this->assertEquals(getcwd().DIRECTORY_SEPARATOR, set_realpath(getcwd()));
	}

	public function test_set_realpath_nonexistent_directory()
	{
		$expected = '/path/to/nowhere';
		$this->assertEquals($expected, set_realpath('/path/to/nowhere', FALSE));
	}

	public function test_set_realpath_error_trigger()
	{
		$this->setExpectedException(
				'RuntimeException', 'CI Error: Not a valid path: /path/to/nowhere'
		);

		set_realpath('/path/to/nowhere', TRUE);
	}

	// --------------------------------------------------------------------

	public function test_set_realpath_rejects_urls()
	{
		$this->setExpectedException(
			'RuntimeException', 'CI Error: The path you submitted must be a local server path, not a URL'
		);

		set_realpath('http://example.com/path');
	}

	// --------------------------------------------------------------------

	public function test_set_realpath_rejects_url_schemes_and_stream_wrappers()
	{
		foreach (array(
			'http://example.com/path',
			'https://example.com/path',
			'ftp://example.com/file',
			'php://filter/resource=file',
			'file:///tmp/file',
			'phar:///tmp/archive.phar/file',
			'data://text/plain,hello',
			'data:text/plain,hello',
			'file:/tmp/file',
			'glob:/tmp/*',
			'php:filter/resource=file',
			'compress.zlib:///tmp/file.gz',
			'www.example.com/path'
		) as $path)
		{
			try
			{
				set_realpath($path);
				$this->fail('Expected URL rejection for '.$path);
			}
			catch (RuntimeException $e)
			{
				$this->assertSame('CI Error: The path you submitted must be a local server path, not a URL', $e->getMessage());
			}
		}
	}

	// --------------------------------------------------------------------

	public function test_set_realpath_allows_local_paths_starting_with_ftp()
	{
		$this->assertSame('ftp_dir', set_realpath('ftp_dir', FALSE));
		$this->assertSame('ftpserver/file.txt', set_realpath('ftpserver/file.txt', FALSE));
	}

	// --------------------------------------------------------------------

	public function test_set_realpath_null_and_empty_without_php_errors()
	{
		$null = $this->ci_call_without_php_errors(function ()
		{
			return set_realpath(NULL, FALSE);
		});
		$empty = $this->ci_call_without_php_errors(function ()
		{
			return set_realpath('', FALSE);
		});

		$this->assertSame($empty, $null);
		$this->assertTrue(is_string($null));
	}

	// --------------------------------------------------------------------

	public function test_set_realpath_scalar_values_without_php_errors()
	{
		$result = $this->ci_call_without_php_errors(function ()
		{
			return array(
				'int' => set_realpath(123, FALSE),
				'zero' => set_realpath(0, FALSE),
				'true' => set_realpath(TRUE, FALSE),
				'false' => set_realpath(FALSE, FALSE),
				'empty' => set_realpath('', FALSE)
			);
		});

		$this->assertSame('123', $result['int']);
		$this->assertSame('0', $result['zero']);
		$this->assertSame('1', $result['true']);
		$this->assertSame($result['empty'], $result['false']);
	}

}
