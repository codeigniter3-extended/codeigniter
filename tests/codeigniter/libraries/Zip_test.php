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

	public function test_archive_without_entries_fails_without_creating_file()
	{
		$target = $this->_dir.DIRECTORY_SEPARATOR.'empty.zip';
		$this->assertFalse($this->zip->archive($target));
		$this->assertFalse(file_exists($target));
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

	// --------------------------------------------------------------------

	public function test_read_dir_without_preserving_filepath()
	{
		file_put_contents($this->_dir.DIRECTORY_SEPARATOR.'visible.txt', 'visible');
		file_put_contents($this->_dir.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'file.txt', 'nested');

		$root = $this->_dir.DIRECTORY_SEPARATOR;
		$this->assertTrue($this->zip->read_dir($this->_dir, FALSE, $root));
		$this->assertSame(2, $this->zip->entries);
		$this->assertStringContains('visible.txt', $this->zip->directory);
		$this->assertStringContains('sub'.DIRECTORY_SEPARATOR.'file.txt', $this->zip->directory);
		$this->assertFalse(strpos($this->zip->directory, $this->_dir) !== FALSE);
	}

	// --------------------------------------------------------------------

	public function test_archive_write_failure()
	{
		if ( ! in_array('zip-test-fail', stream_get_wrappers(), TRUE))
		{
			stream_wrapper_register('zip-test-fail', 'Zip_test_Failing_Stream');
		}

		$this->zip->add_data('hello.txt', 'Hello');
		$this->assertFalse($this->zip->archive('zip-test-fail://archive.zip'));
	}

	// --------------------------------------------------------------------

	public function test_download_uses_download_helper_and_appends_extension()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
date_default_timezone_set('UTC');
error_reporting(E_ALL);
\$GLOBALS['errors'] = array();
set_error_handler(function (\$severity, \$message)
{
	if (error_reporting() & \$severity)
	{
		\$GLOBALS['errors'][] = \$severity.': '.\$message;
	}
	return TRUE;
});
function log_message(\$level, \$message)
{
	return TRUE;
}
function is_php(\$version)
{
	return version_compare(PHP_VERSION, \$version, '>=');
}
class Zip_test_Loader
{
	public \$helpers = array();

	public function helper(\$helper)
	{
		\$this->helpers[] = \$helper;
		return \$this;
	}
}
function &get_instance()
{
	static \$ci;
	if ( ! is_object(\$ci))
	{
		\$ci = new stdClass();
		\$ci->load = new Zip_test_Loader();
	}
	return \$ci;
}
\$GLOBALS['downloads'] = array();
function force_download(\$filename, \$data)
{
	\$GLOBALS['downloads'][] = array(
		'filename' => \$filename,
		'size' => strlen(\$data),
		'head' => bin2hex(substr(\$data, 0, 4))
	);
}
require BASEPATH.'libraries/Zip.php';
\$zip = new CI_Zip();
\$zip->add_data('hello.txt', 'Hello');
\$zip->download();
\$zip->download('custom.zip');
\$zip->download(NULL);
\$ci =& get_instance();
echo json_encode(array(
	'downloads' => \$GLOBALS['downloads'],
	'helpers' => \$ci->load->helpers,
	'errors' => \$GLOBALS['errors']
));
PHP;

		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertSame(array('download', 'download', 'download'), $data['helpers']);
		$this->assertSame(array(), $data['errors']);
		$this->assertCount(3, $data['downloads']);
		$this->assertSame('backup.zip', $data['downloads'][0]['filename']);
		$this->assertSame('custom.zip', $data['downloads'][1]['filename']);
		$this->assertSame('.zip', $data['downloads'][2]['filename']);
		$this->assertSame('504b0304', $data['downloads'][0]['head']);
		$this->assertSame('504b0304', $data['downloads'][2]['head']);
		$this->assertTrue($data['downloads'][0]['size'] > 0);
		$this->assertSame($data['downloads'][0]['size'], $data['downloads'][1]['size']);
		$this->assertSame($data['downloads'][0]['size'], $data['downloads'][2]['size']);
	}

	// --------------------------------------------------------------------

	public function test_null_and_empty_inputs_are_handled_without_php_errors()
	{
		$zip = $this->zip;
		$result = $this->ci_call_without_php_errors(function () use ($zip)
		{
			return array(
				$zip->read_dir(NULL),
				$zip->read_dir(''),
				$zip->read_file(NULL),
				$zip->archive(NULL),
				$zip->archive('')
			);
		});
		$this->assertSame(array(FALSE, FALSE, FALSE, FALSE, FALSE), $result);
		$this->assertSame(0, $zip->entries);
		$this->assertSame(0, $zip->file_num);

		$this->ci_call_without_php_errors(function () use ($zip)
		{
			$zip->add_dir(NULL);
		});
		$this->assertSame(0, $zip->entries);

		$this->ci_call_without_php_errors(function () use ($zip)
		{
			$zip->add_dir(array(NULL));
		});
		$this->assertSame(1, $zip->entries);
		$this->assertSame(0, $zip->file_num);

		$zip->clear_data();
		$this->ci_call_without_php_errors(function () use ($zip)
		{
			$zip->add_data(NULL, NULL);
		});
		$this->assertSame(1, $zip->entries);
		$this->assertSame(1, $zip->file_num);

		$zip->clear_data();
		$this->ci_call_without_php_errors(function () use ($zip)
		{
			$zip->add_data(array('' => NULL));
		});
		$this->assertSame(1, $zip->entries);
		$this->assertSame(1, $zip->file_num);
		$data = $zip->get_zip();
		$this->assertSame(0, strncmp($data, "PK\x03\x04", 4));

		$zip->clear_data();
		$this->ci_call_without_php_errors(function () use ($zip)
		{
			$zip->add_dir(123);
		});
		$this->assertSame(1, $zip->entries);
		$this->assertSame(0, $zip->file_num);

		$zip->clear_data();
		$this->ci_call_without_php_errors(function () use ($zip)
		{
			$zip->add_data(123, 456);
		});
		$this->assertSame(1, $zip->entries);
		$this->assertSame(1, $zip->file_num);
		$data = $zip->get_zip();
		$this->assertSame(0, strncmp($data, "PK\x03\x04", 4));
	}

	// --------------------------------------------------------------------

	public function test_byte_safe_helpers_with_func_overload()
	{
		if ( ! extension_loaded('mbstring') OR ! function_exists('mb_strlen') OR ! function_exists('mb_substr'))
		{
			$this->markTestSkipped('The mbstring extension is not available.');
		}

		$property = new ReflectionProperty('CI_Zip', 'func_overload');
		if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
		$previous = $property->getValue();
		$strlen = new ReflectionMethod('CI_Zip', 'strlen');
		if (PHP_VERSION_ID < 80100) { $strlen->setAccessible(TRUE); }
		$substr = new ReflectionMethod('CI_Zip', 'substr');
		if (PHP_VERSION_ID < 80100) { $substr->setAccessible(TRUE); }

		$property->setValue(NULL, TRUE);
		$byte_length = $strlen->invoke(NULL, "Caf\xC3\xA9");
		$full_substr = $substr->invoke(NULL, 'abcdef', 2);
		$partial_substr = $substr->invoke(NULL, 'abcdef', 1, 3);
		$negative_substr = $substr->invoke(NULL, 'abcdef', -2);
		$this->zip->add_data('hello.txt', 'Hello');
		$zip = $this->zip->get_zip();
		$property->setValue(NULL, $previous);

		$this->assertSame(5, $byte_length);
		$this->assertSame('cdef', $full_substr);
		$this->assertSame('bcd', $partial_substr);
		$this->assertSame('ef', $negative_substr);
		$this->assertTrue(is_string($zip));
		$this->assertSame(0, strncmp($zip, "PK\x03\x04", 4));
	}
}

class Zip_test_Failing_Stream {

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
