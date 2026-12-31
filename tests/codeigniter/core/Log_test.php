<?php
class Log_test extends CI_TestCase {

	public function test_configuration()
	{
		$path       = new ReflectionProperty('CI_Log', '_log_path');
		if (PHP_VERSION_ID < 80100) { $path->setAccessible(TRUE); }
		$threshold  = new ReflectionProperty('CI_Log', '_threshold');
		if (PHP_VERSION_ID < 80100) { $threshold->setAccessible(TRUE); }
		$date_fmt   = new ReflectionProperty('CI_Log', '_date_fmt');
		if (PHP_VERSION_ID < 80100) { $date_fmt->setAccessible(TRUE); }
		$file_ext   = new ReflectionProperty('CI_Log', '_file_ext');
		if (PHP_VERSION_ID < 80100) { $file_ext->setAccessible(TRUE); }
		$file_perms = new ReflectionProperty('CI_Log', '_file_permissions');
		if (PHP_VERSION_ID < 80100) { $file_perms->setAccessible(TRUE); }
		$enabled    = new ReflectionProperty('CI_Log', '_enabled');
		if (PHP_VERSION_ID < 80100) { $enabled->setAccessible(TRUE); }

		$invalid_path = tempnam(sys_get_temp_dir(), 'ci_log_');
		$this->ci_set_config('log_path', $invalid_path);
		$this->ci_set_config('log_threshold', 'z');
		$this->ci_set_config('log_date_format', 'd.m.Y');
		$this->ci_set_config('log_file_extension', '');
		$this->ci_set_config('log_file_permissions', '');
		$instance = new CI_Log();

		$this->assertEquals($path->getValue($instance), $invalid_path);
		$this->assertEquals($threshold->getValue($instance), 1);
		$this->assertEquals($date_fmt->getValue($instance), 'd.m.Y');
		$this->assertEquals($file_ext->getValue($instance), 'php');
		$this->assertEquals($file_perms->getValue($instance), 0644);
		$this->assertFalse($enabled->getValue($instance));

		$this->ci_set_config('log_path', '');
		$this->ci_set_config('log_threshold', '0');
		$this->ci_set_config('log_date_format', '');
		$this->ci_set_config('log_file_extension', '.log');
		$this->ci_set_config('log_file_permissions', 0600);
		$instance = new CI_Log();

		$this->assertEquals($path->getValue($instance), APPPATH.'logs/');
		$this->assertEquals($threshold->getValue($instance), 0);
		$this->assertEquals($date_fmt->getValue($instance), 'Y-m-d H:i:s');
		$this->assertEquals($file_ext->getValue($instance), 'log');
		$this->assertEquals($file_perms->getValue($instance), 0600);
		$this->assertEquals($enabled->getValue($instance), TRUE);

		@unlink($invalid_path);
	}

	// --------------------------------------------------------------------

	public function test_format_line()
	{
		$this->ci_set_config('log_path', '');
		$this->ci_set_config('log_threshold', 0);
		$instance = new CI_Log();

		$format_line = new ReflectionMethod($instance, '_format_line');
		if (PHP_VERSION_ID < 80100) { $format_line->setAccessible(TRUE); }
		$this->assertEquals(
			$format_line->invoke($instance, 'LEVEL', 'Timestamp', 'Message'),
			"LEVEL - Timestamp --> Message".PHP_EOL
		);
	}

	// --------------------------------------------------------------------

	public function test_write_log()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_log_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);

		$this->ci_set_config(array(
			'log_path' => $dir,
			'log_threshold' => 4,
			'log_date_format' => 'Y-m-d H:i:s',
			'log_file_extension' => 'php',
			'log_file_permissions' => 0644
		));
		$log = new CI_Log();

		$first_result = $log->write_log('info', 'First message');
		$second_result = $log->write_log('error', 'Second message');

		$file = $dir.'log-'.date('Y-m-d').'.php';
		$contents = file_exists($file) ? file_get_contents($file) : '';

		$this->ci_set_config('log_threshold', 1);
		$filtered_log = new CI_Log();
		$threshold_result = $filtered_log->write_log('info', 'Should not be logged');
		$contents_after_threshold = file_exists($file) ? file_get_contents($file) : '';

		// Threshold array branch.
		$this->ci_set_config('log_threshold', array(1));
		$array_log = new CI_Log();
		$array_info_result = $array_log->write_log('info', 'Ignored info');
		$array_error_result = $array_log->write_log('error', 'Array error');
		$final_contents = file_exists($file) ? file_get_contents($file) : '';

		@unlink($file);
		@rmdir($dir);

		$this->assertTrue($first_result);
		$this->assertTrue($second_result);
		$this->assertSame(1, substr_count($contents, "<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>"));
		$this->assertSame(1, preg_match('/INFO - [0-9-]+ [0-9:]+ --> First message/', $contents));
		$this->assertSame(1, preg_match('/ERROR - [0-9-]+ [0-9:]+ --> Second message/', $contents));
		$this->assertFalse($threshold_result);
		$this->assertSame($contents, $contents_after_threshold);
		$this->assertFalse($array_info_result);
		$this->assertTrue($array_error_result);
		$this->assertSame(1, substr_count($final_contents, 'Array error'));
		$this->assertSame(0, substr_count($final_contents, 'Ignored info'));
	}

	// --------------------------------------------------------------------

	public function test_write_log_handles_unavailable_targets()
	{
		$path_file = tempnam(sys_get_temp_dir(), 'ci_log_file_');
		$this->ci_set_config(array(
			'log_path' => $path_file,
			'log_threshold' => 4,
			'log_date_format' => '',
			'log_file_extension' => 'php',
			'log_file_permissions' => 0644
		));
		$disabled = new CI_Log();
		$disabled_result = $disabled->write_log('error', 'Disabled message');
		@unlink($path_file);

		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_log_fail_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);
		$blocking_path = $dir.'log-'.date('Y-m-d').'.php';
		mkdir($blocking_path);
		$this->ci_set_config(array(
			'log_path' => $dir,
			'log_threshold' => 4,
			'log_date_format' => '',
			'log_file_extension' => 'php',
			'log_file_permissions' => 0644
		));
		$unwritable = new CI_Log();
		$fopen_result = $unwritable->write_log('error', 'Cannot open');

		@rmdir($blocking_path);
		@rmdir($dir);

		$this->assertFalse($disabled_result);
		$this->assertFalse($fopen_result);
	}

	// --------------------------------------------------------------------

	public function test_write_log_microsecond_date_format()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_log_micro_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);

		$this->ci_set_config(array(
			'log_path' => $dir,
			'log_threshold' => 4,
			'log_date_format' => 'Y-m-d H:i:s.u',
			'log_file_extension' => 'php',
			'log_file_permissions' => 0644
		));
		$log = new CI_Log();
		$errors = array();
		set_error_handler(function ($severity, $message, $file, $line) use (&$errors)
		{
			$errors[] = array($severity, $message, $file, $line);
			return TRUE;
		});
		$result = $log->write_log('info', 'Micro message');
		restore_error_handler();

		$file = $dir.'log-'.date('Y-m-d').'.php';
		$contents = file_exists($file) ? file_get_contents($file) : '';
		@unlink($file);
		@rmdir($dir);

		$this->assertTrue($result);
		$this->assertSame(array(), $errors);
		$this->assertSame(
			1,
			preg_match('/INFO - \d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\.\d{6} --> Micro message/', $contents)
		);
	}

	// --------------------------------------------------------------------

	public function test_byte_safe_string_helpers_with_mbstring_overload()
	{
		if ( ! extension_loaded('mbstring'))
		{
			$this->markTestSkipped('mbstring extension is not available.');
		}

		$property = new ReflectionProperty('CI_Log', 'func_overload');
		if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
		$old = $property->getValue(NULL);

		$strlen = new ReflectionMethod('CI_Log', 'strlen');
		if (PHP_VERSION_ID < 80100) { $strlen->setAccessible(TRUE); }
		$substr = new ReflectionMethod('CI_Log', 'substr');
		if (PHP_VERSION_ID < 80100) { $substr->setAccessible(TRUE); }

		$property->setValue(NULL, TRUE);
		$length = $strlen->invoke(NULL, 'abcdef');
		$full = $substr->invoke(NULL, 'abcdef', 2);
		$partial = $substr->invoke(NULL, 'abcdef', 0, 3);
		$property->setValue(NULL, $old);

		$this->assertSame(6, $length);
		$this->assertSame('cdef', $full);
		$this->assertSame('abc', $partial);
	}

	// --------------------------------------------------------------------

	public function test_write_log_returns_false_when_write_fails()
	{
		if ( ! file_exists('/dev/full'))
		{
			$this->markTestSkipped('/dev/full is not available.');
		}

		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_log_full_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);
		$file = $dir.'log-'.date('Y-m-d').'.php';

		if ( ! @symlink('/dev/full', $file))
		{
			@rmdir($dir);
			$this->markTestSkipped('Unable to create a symlink to /dev/full.');
		}

		$this->ci_set_config(array(
			'log_path' => $dir,
			'log_threshold' => 4,
			'log_date_format' => '',
			'log_file_extension' => 'php',
			'log_file_permissions' => 0644
		));
		$log = new CI_Log();
		$errors = array();

		set_error_handler(function ($severity, $message, $error_file, $line) use (&$errors)
		{
			if (($severity === E_WARNING OR $severity === E_NOTICE) && strpos($message, 'fwrite()') === 0)
			{
				return TRUE;
			}
			$errors[] = array($severity, $message, $error_file, $line);
			return TRUE;
		});

		$result = $log->write_log('error', 'Write failure');

		restore_error_handler();
		@unlink($file);
		@rmdir($dir);

		$this->assertFalse($result);
		$this->assertSame(array(), $errors);
	}

	// --------------------------------------------------------------------

	public function test_write_log_returns_false_when_wrapper_writes_zero_bytes()
	{
		$wrapper = 'ci-log-zero-write-'.uniqid();
		stream_wrapper_register($wrapper, 'Log_test_Zero_Write_Stream');

		$this->ci_set_config(array(
			'log_path' => $wrapper.'://logs/',
			'log_threshold' => 4,
			'log_date_format' => '',
			'log_file_extension' => 'php',
			'log_file_permissions' => 0644
		));

		$log = $this->ci_call_without_php_errors(function ()
		{
			return new CI_Log();
		});
		Log_test_Zero_Write_Stream::$writes = 0;
		$result = $this->ci_call_without_php_errors(function () use ($log)
		{
			return $log->write_log('error', 'Zero byte write');
		});
		stream_wrapper_unregister($wrapper);

		$this->assertFalse($result);
		$this->assertSame(1, Log_test_Zero_Write_Stream::$writes);
	}

	// --------------------------------------------------------------------

	public function test_write_log_returns_false_for_empty_content_without_errors()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_log_empty_'.uniqid('', TRUE).'/';
		mkdir($dir, 0777, TRUE);
		$file = $dir.'log-'.date('Y-m-d').'.php';
		file_put_contents($file, 'existing');

		$this->ci_set_config(array(
			'log_path' => $dir,
			'log_threshold' => 4,
			'log_date_format' => '',
			'log_file_extension' => 'php',
			'log_file_permissions' => 0644
		));
		$log = new Log_test_Empty_Format_Log();

		$result = $this->ci_call_without_php_errors(function () use ($log)
		{
			return $log->write_log('error', 'Empty formatted message');
		});
		$contents = file_get_contents($file);

		@unlink($file);
		@rmdir($dir);

		$this->assertFalse($result);
		$this->assertSame('existing', $contents);
	}

}

class Log_test_Empty_Format_Log extends CI_Log {

	protected function _format_line($level, $date, $message)
	{
		return '';
	}
}

class Log_test_Zero_Write_Stream {

	public static $writes = 0;
	public $context;

	public function stream_open($path, $mode, $options, &$opened_path)
	{
		return TRUE;
	}

	public function stream_write($data)
	{
		self::$writes++;
		return 0;
	}

	public function stream_lock($operation)
	{
		return TRUE;
	}

	public function stream_flush()
	{
		return TRUE;
	}

	public function stream_close()
	{
		return TRUE;
	}

	public function url_stat($path, $flags)
	{
		$is_dir = substr($path, -1) === '/';
		$mode = $is_dir ? 040777 : 0100777;
		$size = $is_dir ? 0 : 64;

		return array(
			0, 0, $mode, 1, 0, 0, 0, $size, 0, 0, 0, 0, 0,
			'dev' => 0, 'ino' => 0, 'mode' => $mode, 'nlink' => 1,
			'uid' => 0, 'gid' => 0, 'rdev' => 0, 'size' => $size,
			'atime' => 0, 'mtime' => 0, 'ctime' => 0, 'blksize' => -1, 'blocks' => -1
		);
	}

}
