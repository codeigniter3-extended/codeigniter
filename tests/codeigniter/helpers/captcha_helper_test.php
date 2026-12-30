<?php

class Captcha_helper_test_Unreadable_Stream {

	public $context;

	public function url_stat($path, $flags)
	{
		return array(
			'dev' => 0,
			'ino' => 0,
			'mode' => 0040777,
			'nlink' => 1,
			'uid' => 0,
			'gid' => 0,
			'rdev' => 0,
			'size' => 0,
			'atime' => time(),
			'mtime' => time(),
			'ctime' => time(),
			'blksize' => -1,
			'blocks' => -1
		);
	}

	public function dir_opendir($path, $options)
	{
		return FALSE;
	}

	public function stream_open($path, $mode, $options, &$opened_path)
	{
		return TRUE;
	}

	public function stream_write($data)
	{
		return strlen($data);
	}

	public function stream_flush()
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

	public function stream_stat()
	{
		return array('size' => 0, 'mode' => 0100777);
	}
}

class Captcha_helper_test extends CI_TestCase {

	protected $_captcha_dir;

	public function set_up()
	{
		$this->ci_instance_var('security', new Mock_Core_Security());
		$this->helper('captcha');

		$this->_captcha_dir = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_captcha_'.uniqid('', TRUE);
		mkdir($this->_captcha_dir, 0777, TRUE);
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		if (is_dir($this->_captcha_dir))
		{
			foreach (glob($this->_captcha_dir.DIRECTORY_SEPARATOR.'*') as $file)
			{
				@unlink($file);
			}
			@rmdir($this->_captcha_dir);
		}
	}

	// --------------------------------------------------------------------

	public function test_create_captcha()
	{
		$img_path = $this->_captcha_dir.DIRECTORY_SEPARATOR;

		if ( ! extension_loaded('gd'))
		{
			$this->assertFalse(create_captcha(array(
				'word' => 'ABCD',
				'img_path' => $img_path,
				'img_url' => 'http://example.com/captcha/'
			)));
			return;
		}

		// Invalid arguments
		$this->assertFalse(create_captcha(array('word' => 'ABCD')));
		$this->assertFalse(create_captcha(array('word' => 'ABCD', 'img_path' => $img_path)));
		$this->assertFalse(create_captcha(array('word' => 'ABCD', 'img_url' => 'http://example.com/captcha/')));
		$this->assertFalse(create_captcha(array(
			'word' => 'ABCD',
			'img_path' => $img_path.'does-not-exist'.DIRECTORY_SEPARATOR,
			'img_url' => 'http://example.com/captcha/'
		)));

		$errors = array();
		$previous = set_error_handler(function ($severity, $message, $file, $line) use (&$errors)
		{
			$errors[] = array($severity, $message, $file, $line);
			return TRUE;
		});

		$result = create_captcha(array(
			'word' => 'ABCD',
			'img_path' => $img_path,
			'img_url' => 'http://example.com/captcha',
			'img_id' => 'captcha-img',
			'font_path' => ''
		));

		restore_error_handler();

		$this->assertSame(array(), $errors);
		$this->assertTrue(is_array($result));
		$this->assertArrayHasKey('word', $result);
		$this->assertArrayHasKey('time', $result);
		$this->assertArrayHasKey('image', $result);
		$this->assertArrayHasKey('filename', $result);
		$this->assertSame('ABCD', $result['word']);
		$this->assertTrue(is_float($result['time']));

		$expected_ext = function_exists('imagejpeg') ? '.jpg' : '.png';
		$this->assertSame($result['time'].$expected_ext, $result['filename']);
		$this->assertFileExists($img_path.$result['filename']);
		$this->assertGreaterThan(0, filesize($img_path.$result['filename']));
		$this->assertSame(
			'<img id="captcha-img" src="http://example.com/captcha/'.$result['filename'].'" style="width: 150px; height: 30px; border: 0;" alt=" " />',
			$result['image']
		);

		@unlink($img_path.$result['filename']);
	}

	// --------------------------------------------------------------------

	public function test_create_captcha_with_ttf_font()
	{
		$font_path = SYSTEM_PATH.'fonts'.DIRECTORY_SEPARATOR.'texb.ttf';
		$img_path = $this->_captcha_dir.DIRECTORY_SEPARATOR;

		if ( ! extension_loaded('gd'))
		{
			$this->assertFalse(create_captcha(array(
				'word' => 'WXYZ',
				'img_path' => $img_path,
				'img_url' => 'http://example.com/captcha/',
				'font_path' => $font_path,
				'font_size' => 16,
				'word_length' => 4
			)));
			return;
		}

		$errors = array();

		set_error_handler(function ($severity, $message, $file, $line) use (&$errors)
		{
			$errors[] = array($severity, $message, $file, $line);
			return TRUE;
		});

		$result = create_captcha(array(
			'word' => 'WXYZ',
			'img_path' => $img_path,
			'img_url' => 'http://example.com/captcha/',
			'font_path' => $font_path,
			'font_size' => 16,
			'word_length' => 4
		));

		restore_error_handler();

		$this->assertSame(array(), $errors);
		$this->assertTrue(is_array($result));
		$this->assertSame('WXYZ', $result['word']);
		$this->assertArrayHasKey('filename', $result);
		$this->assertFileExists($img_path.$result['filename']);
		$this->assertGreaterThan(0, filesize($img_path.$result['filename']));

		@unlink($img_path.$result['filename']);
	}


	// --------------------------------------------------------------------

	public function test_create_captcha_validates_required_arguments()
	{
		$this->assertFalse(create_captcha('not-an-array'));

		$img_url = 'http://example.com/captcha/';
		$img_path = $this->_captcha_dir.DIRECTORY_SEPARATOR;

		$this->assertFalse(create_captcha(array('word' => 'ABCD')));
		$this->assertFalse(create_captcha(array('word' => 'ABCD', 'img_path' => $img_path)));
		$this->assertFalse(create_captcha(array('word' => 'ABCD', 'img_url' => $img_url)));

		if ( ! extension_loaded('gd'))
		{
			$this->assertFalse(create_captcha(array(
				'word' => 'ABCD',
				'img_path' => $img_path,
				'img_url' => $img_url
			)));
			return;
		}

		$this->assertFalse(create_captcha(array(
			'word' => 'ABCD',
			'img_path' => $img_path.'does-not-exist'.DIRECTORY_SEPARATOR,
			'img_url' => $img_url
		)));
	}

	// --------------------------------------------------------------------

	public function test_create_captcha_generates_word_cleans_expired_and_handles_colors()
	{
		$img_path = $this->_captcha_dir.DIRECTORY_SEPARATOR;

		if ( ! extension_loaded('gd'))
		{
			$this->assertFalse(create_captcha(array(
				'img_path' => $img_path,
				'img_url' => 'http://example.com/captcha/'
			)));
			return;
		}

		$expired = $this->_captcha_dir.DIRECTORY_SEPARATOR.(time() - 10000).'.jpg';
		$fresh = $this->_captcha_dir.DIRECTORY_SEPARATOR.(time() - 10).'.jpg';
		$other = $this->_captcha_dir.DIRECTORY_SEPARATOR.'keep.txt';
		$invalid = $this->_captcha_dir.DIRECTORY_SEPARATOR.'not-a-timestamp.jpg';
		file_put_contents($expired, 'old');
		file_put_contents($fresh, 'fresh');
		file_put_contents($other, 'keep');
		file_put_contents($invalid, 'invalid');

		$result = create_captcha(array(
			'img_path' => $img_path,
			'img_url' => 'http://example.com/captcha',
			'word' => '',
			'word_length' => 6,
			'pool' => 'ab',
			'expiration' => 7200,
			'colors' => array(
				'background' => array(0, 0, 0),
				'border' => array(1, 1, 1),
				'text' => array(2, 2, 2),
				'grid' => array(3, 3, 3)
			),
			'font_path' => '/missing/font.ttf',
			'font_size' => 20,
			'img_id' => ''
		));

		$this->assertTrue(is_array($result));
		$this->assertSame('string', gettype($result['word']));
		$this->assertSame(1, preg_match('/^[ab]{6}$/', $result['word']), $result['word']);
		$this->assertFalse(file_exists($expired));
		$this->assertTrue(file_exists($fresh));
		$this->assertTrue(file_exists($other));
		$this->assertTrue(file_exists($invalid));
		$this->assertStringContains(' src="http://example.com/captcha/'.$result['filename'].'"', $result['image']);
		$this->assertFalse(strpos($result['image'], 'id="'));
		@unlink($img_path.$result['filename']);

		$result = create_captcha(array(
			'img_path' => $img_path,
			'img_url' => 'http://example.com/captcha/',
			'word' => 1234,
			'colors' => 'invalid',
			'img_id' => 'cap',
			'font_size' => 4
		));

		$this->assertTrue(is_array($result));
		$this->assertSame('1234', $result['word']);
		$this->assertStringContains('id="cap"', $result['image']);
		$this->assertTrue(file_exists($img_path.$result['filename']));
		@unlink($img_path.$result['filename']);

		$this->assertFalse(create_captcha(array(
			'img_path' => $img_path,
			'img_url' => 'http://example.com/captcha/',
			'word' => '',
			'word_length' => 0,
			'pool' => str_repeat('a', 257)
		)));
	}

	// --------------------------------------------------------------------

	public function test_create_captcha_normalizes_dimensions_without_deprecation()
	{
		$img_path = $this->_captcha_dir.DIRECTORY_SEPARATOR;
		$data = array(
			'word' => 'ABCD',
			'img_path' => $img_path,
			'img_url' => 'http://example.com/captcha/',
			'img_width' => '150.5',
			'img_height' => '30.5',
			'font_path' => ''
		);

		if ( ! extension_loaded('gd'))
		{
			$this->assertFalse(create_captcha($data));
			return;
		}

		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $severity.': '.$message;
			return TRUE;
		});

		try
		{
			$result = create_captcha($data);
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertSame(array(), $errors);
		$this->assertTrue(is_array($result));
		$this->assertStringContains('style="width: 150px; height: 30px;', $result['image']);
		$this->assertFileExists($img_path.$result['filename']);

		@unlink($img_path.$result['filename']);
	}

	// --------------------------------------------------------------------

	public function test_create_captcha_cleans_only_expired_timestamp_images()
	{
		$img_path = $this->_captcha_dir.DIRECTORY_SEPARATOR;

		if ( ! extension_loaded('gd'))
		{
			$this->assertFalse(create_captcha(array(
				'word' => 'ABCD',
				'img_path' => $img_path,
				'img_url' => 'http://example.com/captcha/'
			)));
			return;
		}

		$old = time() - 10000;
		$fresh = time();
		$files = array(
			'expired_dot' => $old.'.123456.jpg',
			'expired_comma' => $old.',123456.png',
			'expired_whole' => $old.'.png',
			'fresh' => $fresh.'.5.jpg',
			'logo' => 'logo.png',
			'short' => '123.jpg',
			'other' => $old.'.txt'
		);

		foreach ($files as $name)
		{
			file_put_contents($img_path.$name, 'test');
		}

		$result = create_captcha(array(
			'img_path' => $img_path,
			'img_url' => 'http://example.com/captcha/',
			'word' => 'ABCD',
			'expiration' => 7200
		));

		$this->assertTrue(is_array($result));
		$this->assertFalse(file_exists($img_path.$files['expired_dot']));
		$this->assertFalse(file_exists($img_path.$files['expired_comma']));
		$this->assertFalse(file_exists($img_path.$files['expired_whole']));
		$this->assertTrue(file_exists($img_path.$files['fresh']));
		$this->assertTrue(file_exists($img_path.$files['logo']));
		$this->assertTrue(file_exists($img_path.$files['short']));
		$this->assertTrue(file_exists($img_path.$files['other']));

		@unlink($img_path.$result['filename']);
	}

	// --------------------------------------------------------------------

	public function test_create_captcha_handles_unreadable_directory_handle()
	{
		$wrapper = 'captcha-test-unreadable';
		if ( ! in_array($wrapper, stream_get_wrappers(), TRUE))
		{
			stream_wrapper_register($wrapper, 'Captcha_helper_test_Unreadable_Stream');
		}

		$data = array(
			'word' => '',
			'word_length' => 0,
			'pool' => str_repeat('a', 257),
			'img_path' => $wrapper.'://captcha/',
			'img_url' => 'http://example.com/captcha/',
			'font_path' => ''
		);

		if ( ! extension_loaded('gd'))
		{
			$this->assertFalse(create_captcha($data));
			return;
		}

		$result = $this->ci_call_without_php_errors(function () use ($data)
		{
			return create_captcha($data);
		});

		$this->assertFalse($result);
	}
}
