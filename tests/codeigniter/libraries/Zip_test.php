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
}
