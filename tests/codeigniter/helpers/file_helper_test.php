<?php

class File_helper_Test extends CI_TestCase {

	protected $_test_dir;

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

	public function test_write_file_failure_and_append()
	{
		$this->assertFalse(write_file(vfsStream::url('missing/write.txt'), 'data'));

		$file = vfsStream::newFile('append.txt', 0666)
			->withContent('first')
			->at($this->_test_dir);

		$this->assertTrue(write_file(vfsStream::url('append.txt'), 'second', 'ab'));
		$this->assertSame('firstsecond', file_get_contents(vfsStream::url('append.txt')));

		$empty = vfsStream::newFile('empty.txt', 0666)->at($this->_test_dir);
		$this->assertTrue(write_file(vfsStream::url('empty.txt'), ''));
		$this->assertSame('', file_get_contents(vfsStream::url('empty.txt')));
	}

	// --------------------------------------------------------------------

	public function test_get_file_info_defaults()
	{
		$content = 'Jack and Jill went up the mountain to fight a billy goat.';
		$last_modified = time() - 86400;
		$url = vfsStream::url('default.txt');

		vfsStream::newFile('default.txt', 0644)
			->withContent($content)
			->lastModified($last_modified)
			->at($this->_test_dir);

		$info = get_file_info($url);

		$this->assertSame(array('name', 'server_path', 'size', 'date'), array_keys($info));
		$this->assertSame('default.txt', $info['name']);
		$this->assertSame($url, $info['server_path']);
		$this->assertSame(strlen($content), $info['size']);
		$this->assertSame($last_modified, $info['date']);
	}

	// --------------------------------------------------------------------

	public function test_get_file_info_with_empty_returned_values()
	{
		vfsStream::newFile('empty_info.txt')->withContent('')->at($this->_test_dir);

		$info = $this->ci_call_without_php_errors(function ()
		{
			return get_file_info(vfsStream::url('empty_info.txt'), array());
		});

		$this->assertSame(array(), $info);
	}

	// --------------------------------------------------------------------

	public function test_symbolic_permissions_variants()
	{
		$cases = array(
			array(0xC000 | 0777, 'srwxrwxrwx'),
			array(0xA000 | 0777, 'lrwxrwxrwx'),
			array(0x8000 | 0644, '-rw-r--r--'),
			array(0x6000 | 0600, 'brw-------'),
			array(0x4000 | 0755, 'drwxr-xr-x'),
			array(0x2000 | 0640, 'crw-r-----'),
			array(0x1000 | 0666, 'prw-rw-rw-'),
			array(0x0000, 'u---------'),
			array(0x8000 | 04755, '-rwsr-xr-x'),
			array(0x8000 | 04644, '-rwSr--r--'),
			array(0x8000 | 02755, '-rwxr-sr-x'),
			array(0x8000 | 02644, '-rw-r-Sr--'),
			array(0x8000 | 01755, '-rwxr-xr-t'),
			array(0x8000 | 01644, '-rw-r--r-T')
		);

		foreach ($cases as $case)
		{
			$this->assertSame($case[1], symbolic_permissions($case[0]));
		}
	}

	// --------------------------------------------------------------------

	public function test_delete_files_recursively_keeps_directories()
	{
		$base = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_delete_files_'.uniqid('', TRUE);
		mkdir($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'nested', 0777, TRUE);
		file_put_contents($base.DIRECTORY_SEPARATOR.'root.txt', 'root');
		file_put_contents($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'child.txt', 'child');
		file_put_contents($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'nested'.DIRECTORY_SEPARATOR.'deep.txt', 'deep');

		$this->assertTrue(delete_files($base.DIRECTORY_SEPARATOR));
		$this->assertFalse(file_exists($base.DIRECTORY_SEPARATOR.'root.txt'));
		$this->assertFalse(file_exists($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'child.txt'));
		$this->assertFalse(file_exists($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'nested'.DIRECTORY_SEPARATOR.'deep.txt'));
		$this->assertTrue(is_dir($base));
		$this->assertTrue(is_dir($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'nested'));
		$this->assertFalse(delete_files($base.DIRECTORY_SEPARATOR.'missing'));

		$this->_remove_real_dir($base);
	}

	// --------------------------------------------------------------------

	public function test_delete_files_del_dir_removes_nested_directories()
	{
		$base = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_delete_dirs_'.uniqid('', TRUE);
		mkdir($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'nested', 0777, TRUE);
		mkdir($base.DIRECTORY_SEPARATOR.'.hidden', 0777, TRUE);
		file_put_contents($base.DIRECTORY_SEPARATOR.'root.txt', 'root');
		file_put_contents($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'child.txt', 'child');
		file_put_contents($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'nested'.DIRECTORY_SEPARATOR.'deep.txt', 'deep');
		file_put_contents($base.DIRECTORY_SEPARATOR.'.hidden'.DIRECTORY_SEPARATOR.'keep.txt', 'keep');

		$this->assertTrue(delete_files($base, TRUE));
		$this->assertFalse(file_exists($base.DIRECTORY_SEPARATOR.'root.txt'));
		$this->assertFalse(is_dir($base.DIRECTORY_SEPARATOR.'sub'));
		$this->assertTrue(is_dir($base));
		$this->assertTrue(is_dir($base.DIRECTORY_SEPARATOR.'.hidden'));
		$this->assertSame('keep', file_get_contents($base.DIRECTORY_SEPARATOR.'.hidden'.DIRECTORY_SEPARATOR.'keep.txt'));

		$this->_remove_real_dir($base);
	}

	// --------------------------------------------------------------------

	public function test_delete_files_htdocs_skips_protected_files()
	{
		$base = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_delete_htdocs_'.uniqid('', TRUE);
		mkdir($base.DIRECTORY_SEPARATOR.'sub', 0777, TRUE);

		$protected = array('.htaccess', 'index.html', 'INDEX.PHP', 'web.config');
		foreach ($protected as $name)
		{
			file_put_contents($base.DIRECTORY_SEPARATOR.$name, 'protected');
		}
		file_put_contents($base.DIRECTORY_SEPARATOR.'keep.txt', 'remove');
		file_put_contents($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'index.php', 'protected');
		file_put_contents($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'delete.txt', 'remove');

		$this->assertTrue(delete_files($base, FALSE, TRUE));
		foreach ($protected as $name)
		{
			$this->assertTrue(file_exists($base.DIRECTORY_SEPARATOR.$name), $name.' should be preserved');
		}
		$this->assertTrue(file_exists($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'index.php'));
		$this->assertFalse(file_exists($base.DIRECTORY_SEPARATOR.'keep.txt'));
		$this->assertFalse(file_exists($base.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'delete.txt'));

		$this->_remove_real_dir($base);
	}

	// --------------------------------------------------------------------

	public function test_get_dir_file_info_missing_directory()
	{
		$this->assertFalse(get_dir_file_info(vfsStream::url('missing')));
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

	public function test_get_dir_file_info_skips_broken_symlinks()
	{
		$base = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_file_helper_links_'.uniqid('', TRUE);
		if ( ! mkdir($base, 0777, TRUE))
		{
			$this->markTestSkipped('Unable to create temporary directory for symlink test.');
			return;
		}

		file_put_contents($base.DIRECTORY_SEPARATOR.'good.txt', 'root');
		$link = $base.DIRECTORY_SEPARATOR.'broken.txt';
		if ( ! @symlink($base.DIRECTORY_SEPARATOR.'missing-target', $link))
		{
			@unlink($base.DIRECTORY_SEPARATOR.'good.txt');
			@rmdir($base);
			$this->markTestSkipped('symlink() is not available.');
			return;
		}

		$info = get_dir_file_info($base, TRUE);
		$this->assertCount(1, $info);
		$this->assertArrayHasKey('server_path', $info[0]);
		$this->assertSame('good.txt', $info[0]['name']);
		$this->assertSame($base, $info[0]['relative_path']);

		@unlink($link);
		@unlink($base.DIRECTORY_SEPARATOR.'good.txt');
		@rmdir($base);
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

	// --------------------------------------------------------------------

	public function test_write_file_returns_false_on_write_failure()
	{
		if ( ! in_array('file-test-fail', stream_get_wrappers(), TRUE))
		{
			stream_wrapper_register('file-test-fail', 'File_helper_test_Failing_Stream');
		}

		$this->assertFalse(write_file('file-test-fail://test.txt', 'data'));
	}

	// --------------------------------------------------------------------

	public function test_get_mime_by_extension_with_empty_mimes()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function get_mimes()
{
	return array();
}
require BASEPATH.'helpers/file_helper.php';
echo get_mime_by_extension('example.txt') === FALSE ? 'false' : 'other';
PHP;

		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('false', $response['output']);
	}

	// --------------------------------------------------------------------

	public function test_null_file_helper_inputs_without_php_errors()
	{
		$read_null = $this->ci_call_without_php_errors(function ()
		{
			return read_file(NULL);
		});
		$read_empty = $this->ci_call_without_php_errors(function ()
		{
			return read_file('');
		});
		$info_null = $this->ci_call_without_php_errors(function ()
		{
			return get_file_info(NULL);
		});
		$info_empty = $this->ci_call_without_php_errors(function ()
		{
			return get_file_info('');
		});
		$mime_null = $this->ci_call_without_php_errors(function ()
		{
			return get_mime_by_extension(NULL);
		});
		$mime_empty = $this->ci_call_without_php_errors(function ()
		{
			return get_mime_by_extension('');
		});

		$this->assertFalse($read_null);
		$this->assertFalse($read_empty);
		$this->assertFalse($info_null);
		$this->assertFalse($info_empty);
		$this->assertFalse($mime_null);
		$this->assertFalse($mime_empty);
	}

	// --------------------------------------------------------------------

	public function test_scalar_file_helper_inputs_without_php_errors()
	{
		$result = $this->ci_call_without_php_errors(function ()
		{
			return array(
				'read_int' => read_file(123),
				'read_false' => read_file(FALSE),
				'info_int' => get_file_info(123),
				'info_false' => get_file_info(FALSE),
				'mime_int' => get_mime_by_extension(123),
				'mime_false' => get_mime_by_extension(FALSE)
			);
		});

		$this->assertFalse($result['read_int']);
		$this->assertFalse($result['read_false']);
		$this->assertFalse($result['info_int']);
		$this->assertFalse($result['info_false']);
		$this->assertFalse($result['mime_int']);
		$this->assertFalse($result['mime_false']);
	}
}

class File_helper_test_Failing_Stream {

	public $context;

	public function stream_open($path, $mode, $options, &$opened_path)
	{
		return TRUE;
	}

	public function stream_write($data)
	{
		return FALSE;
	}

	public function stream_flush()
	{
		return TRUE;
	}

	public function stream_lock($operation)
	{
		return TRUE;
	}

	public function stream_close()
	{
	}

	public function stream_eof()
	{
		return TRUE;
	}
}
