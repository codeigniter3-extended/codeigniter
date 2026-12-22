<?php

class File_helper_Test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('file');

		$this->_test_dir = vfsStream::setup('');
	}

	// --------------------------------------------------------------------

	public function test_read_file()
	{
		$this->assertFalse(read_file('does_not_exist'));

		$content = 'Jack and Jill went up the mountain to fight a billy goat.';

		$file = vfsStream::newFile('my_file.txt')->withContent($content)->at($this->_test_dir);

		$this->assertEquals($content, read_file(vfsStream::url('my_file.txt')));
	}

	// --------------------------------------------------------------------

	public function test_octal_permissions()
	{
		$content = 'Jack and Jill went up the mountain to fight a billy goat.';

		$file = vfsStream::newFile('my_file.txt', 0777)
			->withContent($content)
			->lastModified(time() - 86400)
			->at($this->_test_dir);

		$this->assertEquals('777', octal_permissions($file->getPermissions()));
	}

	// --------------------------------------------------------------------

	/**
	 * More tests should happen here, since I'm not hitting the whole function.
	 */
	public function test_symbolic_permissions()
	{
		$content = 'Jack and Jill went up the mountain to fight a billy goat.';

		$file = vfsStream::newFile('my_file.txt', 0777)
			->withContent($content)
			->lastModified(time() - 86400)
			->at($this->_test_dir);

		$this->assertEquals('urwxrwxrwx', symbolic_permissions($file->getPermissions()));
	}

	// --------------------------------------------------------------------

	public function test_get_mime_by_extension()
	{
		$content = 'Jack and Jill went up the mountain to fight a billy goat.';

		$file = vfsStream::newFile('my_file.txt', 0777)
			->withContent($content)
			->lastModified(time() - 86400)
			->at($this->_test_dir);

		$this->assertEquals('text/plain', get_mime_by_extension(vfsStream::url('my_file.txt')));

		// Test a mime with an array, such as png
		$file = vfsStream::newFile('foo.png')->at($this->_test_dir);

		$this->assertEquals('image/png', get_mime_by_extension(vfsStream::url('foo.png')));

		// Test a file not in the mimes array
		$file = vfsStream::newFile('foo.blarfengar')->at($this->_test_dir);

		$this->assertFalse(get_mime_by_extension(vfsStream::url('foo.blarfengar')));
	}

	// --------------------------------------------------------------------

	public function test_get_file_info()
	{
		// Test Bad File
		$this->assertFalse(get_file_info('i_am_bad_boo'));

		// Test the rest

		// First pass in an array
		$vals = array(
			'name', 'server_path', 'size', 'date',
			'readable', 'writable', 'executable', 'fileperms'
		);

		$this->_test_get_file_info($vals);

		// Test passing in vals as a string.
		$this->_test_get_file_info(implode(', ', $vals));
	}

	private function _test_get_file_info($vals)
	{
		$content = 'Jack and Jill went up the mountain to fight a billy goat.';
		$last_modified = time() - 86400;

		$file = vfsStream::newFile('my_file.txt', 0777)
			->withContent($content)
			->lastModified($last_modified)
			->at($this->_test_dir);

		$ret_values = array(
			'name'        => 'my_file.txt',
			'server_path' => 'vfs://my_file.txt',
			'size'        => 57,
			'date'        => $last_modified,
			'readable'    => TRUE,
			'writable'    => TRUE,
			'executable'  => TRUE,
			'fileperms'   => 33279
		);

		$info = get_file_info(vfsStream::url('my_file.txt'), $vals);

		foreach ($info as $k => $v)
		{
			$this->assertEquals($ret_values[$k], $v);
		}
	}

	// --------------------------------------------------------------------

	public function test_write_file()
	{
		$content = 'Jack and Jill went up the mountain to fight a billy goat.';

		$file = vfsStream::newFile('write.txt', 0777)
			->withContent('')
			->lastModified(time() - 86400)
			->at($this->_test_dir);

		$this->assertTrue(write_file(vfsStream::url('write.txt'), $content));
	}

	// --------------------------------------------------------------------

	public function test_get_dir_file_info()
	{
		// get_dir_file_info() calls realpath(), so it needs a real filesystem.
		$base = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_file_helper_'.uniqid('', TRUE);
		mkdir($base.DIRECTORY_SEPARATOR.'sub', 0777, TRUE);
		file_put_contents($base.DIRECTORY_SEPARATOR.'same.txt', 'root');
		file_put_contents($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'same.txt', 'sub');
		file_put_contents($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'child.txt', 'child');

		$real_base = rtrim(realpath($base), DIRECTORY_SEPARATOR);

		$info = get_dir_file_info($base, FALSE);

		$this->assertCount(3, $info);

		$by_path = array();
		foreach ($info as $key => $file)
		{
			$this->assertTrue(is_int($key));
			$this->assertArrayHasKey('name', $file);
			$this->assertArrayHasKey('server_path', $file);
			$this->assertArrayHasKey('relative_path', $file);
			$by_path[$file['server_path']] = $file;
		}

		$this->assertArrayHasKey($real_base.DIRECTORY_SEPARATOR.'same.txt', $by_path);
		$this->assertArrayHasKey($real_base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'same.txt', $by_path);
		$this->assertArrayHasKey($real_base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'child.txt', $by_path);

		$this->assertSame('root', file_get_contents($by_path[$real_base.DIRECTORY_SEPARATOR.'same.txt']['server_path']));
		$this->assertSame('sub', file_get_contents($by_path[$real_base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'same.txt']['server_path']));
		$this->assertSame($base, $by_path[$real_base.DIRECTORY_SEPARATOR.'same.txt']['relative_path']);
		$this->assertSame($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR, $by_path[$real_base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'child.txt']['relative_path']);

		$top_level = get_dir_file_info($base, TRUE);
		$top_names = array();
		foreach ($top_level as $file)
		{
			$top_names[] = $file['name'];
		}
		sort($top_names);
		$this->assertSame(array('same.txt', 'sub'), $top_names);

		$this->_remove_real_dir($base);
	}

	// --------------------------------------------------------------------

	public function test_get_filenames()
	{
		$base = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_get_filenames_'.uniqid('', TRUE);
		mkdir($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'nested', 0777, TRUE);
		file_put_contents($base.DIRECTORY_SEPARATOR.'root.txt', 'root');
		file_put_contents($base.DIRECTORY_SEPARATOR.'.hidden', 'hidden');
		file_put_contents($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'child.txt', 'child');
		file_put_contents($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'.secret', 'secret');
		file_put_contents($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'nested'.DIRECTORY_SEPARATOR.'deep.txt', 'deep');

		$names = get_filenames($base);
		sort($names);
		$this->assertSame(array('child.txt', 'deep.txt', 'root.txt'), $names);

		$real_base = rtrim(realpath($base), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
		$with_path = get_filenames($base, TRUE);
		sort($with_path);
		$this->assertSame(array(
			$real_base.'root.txt',
			$real_base.'sub'.DIRECTORY_SEPARATOR.'child.txt',
			$real_base.'sub'.DIRECTORY_SEPARATOR.'nested'.DIRECTORY_SEPARATOR.'deep.txt'
		), $with_path);

		$this->assertFalse(get_filenames($base.DIRECTORY_SEPARATOR.'missing'));

		$this->_remove_real_dir($base);
	}

	// --------------------------------------------------------------------

	private function _remove_real_dir($dir)
	{
		if ( ! is_dir($dir))
		{
			return;
		}

		foreach (scandir($dir) as $file)
		{
			if ($file === '.' OR $file === '..')
			{
				continue;
			}

			$path = $dir.DIRECTORY_SEPARATOR.$file;
			if (is_dir($path))
			{
				$this->_remove_real_dir($path);
			}
			else
			{
				@unlink($path);
			}
		}

		@rmdir($dir);
	}

}