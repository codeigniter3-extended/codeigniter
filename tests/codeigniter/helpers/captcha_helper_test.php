<?php

class Captcha_helper_test extends CI_TestCase {

	protected $_captcha_dir;

	public function set_up()
	{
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

}
