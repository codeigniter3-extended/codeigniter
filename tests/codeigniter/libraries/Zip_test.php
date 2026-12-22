<?php

class Zip_test extends CI_TestCase {

	protected $_dir;
	protected $zip;

	public function set_up()
	{
		if ( ! function_exists('gzcompress'))
		{
			$this->markTestSkipped('The Zip library requires the zlib extension.');
		}

		$this->zip = new CI_Zip();
		$this->_dir = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_zip_'.uniqid('', TRUE);
		mkdir($this->_dir.DIRECTORY_SEPARATOR.'sub', 0777, TRUE);
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		if ($this->_dir === NULL OR ! is_dir($this->_dir))
		{
			return;
		}

		$items = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator($this->_dir, FilesystemIterator::SKIP_DOTS),
			RecursiveIteratorIterator::CHILD_FIRST
		);

		foreach ($items as $item)
		{
			if ($item->isDir())
			{
				@rmdir($item->getPathname());
			}
			else
			{
				@unlink($item->getPathname());
			}
		}

		@rmdir($this->_dir);
	}

	// --------------------------------------------------------------------

	public function test_read_dir_includes_dotfiles()
	{
		file_put_contents($this->_dir.DIRECTORY_SEPARATOR.'.htaccess', 'Deny from all');
		file_put_contents($this->_dir.DIRECTORY_SEPARATOR.'visible.txt', 'visible');
		file_put_contents($this->_dir.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'.hidden', 'hidden');
		file_put_contents($this->_dir.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'file.txt', 'nested');

		$this->assertTrue($this->zip->read_dir($this->_dir));
		$this->assertSame(4, $this->zip->entries);
		$this->assertSame(4, $this->zip->file_num);
		$this->assertTrue(strpos($this->zip->zipdata, '.htaccess') !== FALSE);
		$this->assertTrue(strpos($this->zip->zipdata, '.hidden') !== FALSE);
		$this->assertTrue(strpos($this->zip->zipdata, 'visible.txt') !== FALSE);
		$this->assertTrue(strpos($this->zip->zipdata, 'file.txt') !== FALSE);
		$this->assertFalse(strpos($this->zip->zipdata, '../'));
	}

	// --------------------------------------------------------------------

	public function test_read_dir_non_existent_path()
	{
		$this->assertFalse($this->zip->read_dir($this->_dir.DIRECTORY_SEPARATOR.'missing'));
	}

	// --------------------------------------------------------------------

	public function test_add_dir()
	{
		$this->zip->add_dir('folder');

		$this->assertSame(1, $this->zip->entries);
		$this->assertSame(0, $this->zip->file_num);
		$this->assertStringContains('folder/', $this->zip->zipdata);
		$this->assertStringContains('folder/', $this->zip->directory);

		$this->zip->add_dir(array('one', 'two/'));

		$this->assertSame(3, $this->zip->entries);
		$this->assertStringContains('one/', $this->zip->zipdata);
		$this->assertStringContains('two/', $this->zip->zipdata);
	}

	// --------------------------------------------------------------------

	public function test_add_data_single_and_array()
	{
		$this->zip->add_data('hello.txt', 'Hello');

		$this->assertSame(1, $this->zip->entries);
		$this->assertSame(1, $this->zip->file_num);
		$this->assertStringContains('hello.txt', $this->zip->zipdata);
		$this->assertStringContains('hello.txt', $this->zip->directory);

		$this->zip->add_data(array(
			'sub/one.txt' => 'One',
			'sub/two.txt' => 'Two'
		));

		$this->assertSame(3, $this->zip->entries);
		$this->assertSame(3, $this->zip->file_num);
		$this->assertStringContains('sub/one.txt', $this->zip->zipdata);
		$this->assertStringContains('sub/two.txt', $this->zip->zipdata);
	}

	// --------------------------------------------------------------------

	public function test_read_file()
	{
		$path = $this->_dir.DIRECTORY_SEPARATOR.'source.txt';
		file_put_contents($path, 'file contents');

		$this->assertFalse($this->zip->read_file($this->_dir.DIRECTORY_SEPARATOR.'missing.txt'));
		$this->assertTrue($this->zip->read_file($path));

		$this->assertSame(1, $this->zip->entries);
		$this->assertSame(1, $this->zip->file_num);
		$this->assertStringContains('source.txt', $this->zip->directory);
		$this->assertFalse(strpos($this->zip->directory, $this->_dir));

		$this->zip->clear_data();
		$this->assertTrue($this->zip->read_file($path, 'custom/archive.txt'));
		$this->assertStringContains('custom/archive.txt', $this->zip->directory);

		$this->zip->clear_data();
		$this->assertTrue($this->zip->read_file($path, TRUE));
		$normalized = str_replace('\\', '/', $path);
		$this->assertStringContains($normalized, $this->zip->directory);
	}

	// --------------------------------------------------------------------

	public function test_get_zip()
	{
		$this->assertFalse($this->zip->get_zip());

		$this->zip->add_data('hello.txt', 'Hello');
		$zip = $this->zip->get_zip();

		$this->assertTrue(is_string($zip));
		$this->assertSame(0, strncmp($zip, "PK\x03\x04", 4));
		$this->assertTrue(substr($zip, -22, 4) === "PK\x05\x06");
	}

	// --------------------------------------------------------------------

	public function test_archive()
	{
		$this->zip->add_data('hello.txt', 'Hello');
		$target = $this->_dir.DIRECTORY_SEPARATOR.'archive.zip';

		$this->assertTrue($this->zip->archive($target));
		$this->assertTrue(is_file($target));
		$data = file_get_contents($target);
		$this->assertSame(0, strncmp($data, "PK\x03\x04", 4));
		$this->assertSame($this->zip->get_zip(), $data);

		$this->assertFalse($this->zip->archive($this->_dir.DIRECTORY_SEPARATOR.'missing'.DIRECTORY_SEPARATOR.'out.zip'));
	}

	// --------------------------------------------------------------------

	public function test_clear_data()
	{
		$this->zip->add_dir('folder');
		$this->zip->add_data('hello.txt', 'Hello');

		$result = $this->zip->clear_data();

		$this->assertSame($this->zip, $result);
		$this->assertSame('', $this->zip->zipdata);
		$this->assertSame('', $this->zip->directory);
		$this->assertSame(0, $this->zip->entries);
		$this->assertSame(0, $this->zip->file_num);
		$this->assertSame(0, $this->zip->offset);
		$this->assertFalse($this->zip->get_zip());
	}
}
