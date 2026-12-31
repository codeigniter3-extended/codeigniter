<?php

class Image_lib_test_Rotate_Image extends CI_Image_lib {

	public function image_rotate_gd()
	{
		return TRUE;
	}
}

class Image_lib_test_Watermark extends CI_Image_lib {

	public $fail_create_call = 0;
	public $create_calls = 0;
	public $fail_properties = FALSE;

	public function image_create_gd($path = '', $image_type = '')
	{
		$this->create_calls++;
		if ($this->fail_create_call === $this->create_calls)
		{
			$this->set_error('imglib_unsupported_imagecreate');
			return FALSE;
		}

		return parent::image_create_gd($path, $image_type);
	}

	public function get_image_properties($path = '', $return = FALSE)
	{
		if ($this->fail_properties === TRUE)
		{
			$this->set_error('imglib_invalid_image');
			return FALSE;
		}

		return parent::get_image_properties($path, $return);
	}
}

class Image_lib_test_Lang {

	public $loaded = array();
	public $lines = array();

	public function load($file)
	{
		$this->loaded[] = $file;
		return $this;
	}

	public function line($line)
	{
		return isset($this->lines[$line]) ? $this->lines[$line] : FALSE;
	}
}

class Image_lib_test extends CI_TestCase {

	protected $img;
	protected $lang;
	protected $ci;
	protected $dir;
	protected $gif;
	protected $gif_data = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
	protected $old_path;

	public function set_up()
	{
		$this->ci = $this->ci_instance();
		$this->lang = new Image_lib_test_Lang();
		$this->ci->lang = $this->lang;

		$this->dir = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_image_lib_'.uniqid('', TRUE);
		mkdir($this->dir, 0777, TRUE);
		$this->gif = $this->dir.'/sample.gif';
		file_put_contents($this->gif, base64_decode($this->gif_data));

		$this->img = new CI_Image_lib();
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		if ($this->old_path !== NULL)
		{
			putenv('PATH='.$this->old_path);
			$this->old_path = NULL;
		}

		if (is_dir($this->dir))
		{
			foreach (glob($this->dir.'/*') as $file)
			{
				@unlink($file);
			}

			@rmdir($this->dir);
		}
	}

	// --------------------------------------------------------------------

	protected function _get_property($object, $property)
	{
		$reflection = new ReflectionClass($object);
		$property = $reflection->getProperty($property);
		if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
		return $property->getValue($object);
	}

	// --------------------------------------------------------------------

	protected function _set_property($object, $property, $value)
	{
		$reflection = new ReflectionClass($object);
		$property = $reflection->getProperty($property);
		if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
		$property->setValue($object, $value);
	}

	// --------------------------------------------------------------------

	protected function _make_png($filename, $width, $height)
	{
		$im = imagecreatetruecolor($width, $height);
		$white = imagecolorallocate($im, 255, 255, 255);
		$red = imagecolorallocate($im, 255, 0, 0);
		imagefilledrectangle($im, 0, 0, $width - 1, $height - 1, $white);
		imagefilledrectangle($im, 0, 0, max(0, (int) ($width / 2) - 1), $height - 1, $red);
		imagepng($im, $filename);
		if (PHP_VERSION_ID < 80500) { imagedestroy($im); }
	}

	// --------------------------------------------------------------------

	protected function _make_vsplit_png($filename, $width, $height)
	{
		$im = imagecreatetruecolor($width, $height);
		$white = imagecolorallocate($im, 255, 255, 255);
		$red = imagecolorallocate($im, 255, 0, 0);
		imagefilledrectangle($im, 0, 0, $width - 1, $height - 1, $white);
		imagefilledrectangle($im, 0, 0, $width - 1, max(0, (int) ($height / 2) - 1), $red);
		imagepng($im, $filename);
		if (PHP_VERSION_ID < 80500) { imagedestroy($im); }
	}

	// --------------------------------------------------------------------

	protected function _make_overlay_png($filename, $with_alpha)
	{
		$im = imagecreatetruecolor(4, 4);

		if ($with_alpha)
		{
			imagealphablending($im, FALSE);
			imagesavealpha($im, TRUE);
			$background = imagecolorallocatealpha($im, 0, 0, 0, 127);
			imagefill($im, 0, 0, $background);
			$blue = imagecolorallocatealpha($im, 0, 0, 255, 0);
		}
		else
		{
			$background = imagecolorallocate($im, 255, 255, 255);
			imagefill($im, 0, 0, $background);
			$blue = imagecolorallocate($im, 0, 0, 255);
		}

		imagefilledrectangle($im, 1, 1, 2, 2, $blue);
		imagepng($im, $filename);
		if (PHP_VERSION_ID < 80500) { imagedestroy($im); }
	}

	// --------------------------------------------------------------------

	protected function _write_fake_convert($path, $log)
	{
		$script = "#!/bin/sh\n"
			."printf '%s\\n' \"\$@\" >> ".var_export($log, TRUE)."\n"
			."last=\n"
			."for arg in \"\$@\"; do\n"
			."  last=\"\$arg\"\n"
			."done\n"
			."printf converted > \"\$last\"\n"
			."exit 0\n";

		file_put_contents($path, $script);
		chmod($path, 0755);
	}

	// --------------------------------------------------------------------

	protected function _write_fake_netpbm_tools($log)
	{
		$script = "#!/bin/sh\n"
			."name=\${0##*/}\n"
			."line=\"\$name\"\n"
			."for arg in \"\$@\"; do\n"
			."  line=\"\$line \$arg\"\n"
			."done\n"
			."printf '%s\\n' \"\$line\" >> ".var_export($log, TRUE)."\n"
			."case \"\$name\" in\n"
			."  giftopnm|jpegtopnm|pngtopnm) cat \"\$1\" ;;\n"
			."  *) cat ;;\n"
			."esac\n";

		$tools = array(
			'giftopnm', 'jpegtopnm', 'pngtopnm',
			'pnmcut', 'pnmscale', 'pnmflip',
			'ppmtogif', 'ppmtojpeg', 'ppmtopng'
		);

		foreach ($tools as $tool)
		{
			$path = $this->dir.'/'.$tool;
			file_put_contents($path, $script);
			chmod($path, 0755);
		}
	}

	// --------------------------------------------------------------------

	protected function _read_command_log($log)
	{
		return file_exists($log)
			? file($log, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)
			: array();
	}

	// --------------------------------------------------------------------

	public function test_constructor_defaults_and_clear()
	{
		$img = new CI_Image_lib();

		$this->assertSame('gd2', $img->image_library);
		$this->assertSame('', $img->source_image);
		$this->assertSame(90, $img->quality);
		$this->assertFalse($img->create_thumb);
		$this->assertSame('_thumb', $img->thumb_marker);
		$this->assertTrue($img->maintain_ratio);
		$this->assertSame('auto', $img->master_dim);
		$this->assertSame('text', $img->wm_type);
		$this->assertSame(17, $img->wm_font_size);
		$this->assertSame('B', $img->wm_vrt_alignment);
		$this->assertSame('C', $img->wm_hor_alignment);
		$this->assertSame('#ffffff', $this->_get_property($img, 'wm_font_color'));
		$this->assertSame('', $this->_get_property($img, 'wm_shadow_color'));
		$this->assertSame(50, $img->wm_opacity);
		$this->assertSame(array(), $img->error_msg);

		$img->image_library = 'imagemagick';
		$img->source_image = 'source.jpg';
		$img->new_image = 'dest.jpg';
		$img->width = 100;
		$img->height = 50;
		$img->quality = 50;
		$img->create_thumb = TRUE;
		$img->thumb_marker = '_small';
		$img->maintain_ratio = FALSE;
		$img->master_dim = 'width';
		$img->dynamic_output = TRUE;
		$img->rotation_angle = 90;
		$img->x_axis = 5;
		$img->y_axis = 6;
		$img->wm_text = 'watermark';
		$img->wm_type = 'overlay';
		$img->wm_font_size = 10;
		$img->wm_vrt_alignment = 'T';
		$img->wm_hor_alignment = 'L';
		$this->_set_property($img, 'wm_font_color', '#000000');
		$this->_set_property($img, 'wm_shadow_color', '#333333');
		$img->wm_opacity = 10;
		$img->create_fnc = 'imagecreate';
		$img->copy_fnc = 'imagecopyresized';
		$img->set_error('old_error');

		$img->clear();

		$this->assertSame('gd2', $img->image_library);
		$this->assertSame('', $img->source_image);
		$this->assertSame('', $img->new_image);
		$this->assertSame('', $img->width);
		$this->assertSame('', $img->height);
		$this->assertSame(90, $img->quality);
		$this->assertFalse($img->create_thumb);
		$this->assertSame('_thumb', $img->thumb_marker);
		$this->assertTrue($img->maintain_ratio);
		$this->assertSame('auto', $img->master_dim);
		$this->assertFalse($img->dynamic_output);
		$this->assertSame('', $img->rotation_angle);
		$this->assertSame('', $img->x_axis);
		$this->assertSame('', $img->y_axis);
		$this->assertSame('', $img->wm_text);
		$this->assertSame('text', $img->wm_type);
		$this->assertSame(17, $img->wm_font_size);
		$this->assertSame('B', $img->wm_vrt_alignment);
		$this->assertSame('C', $img->wm_hor_alignment);
		$this->assertSame('#ffffff', $this->_get_property($img, 'wm_font_color'));
		$this->assertSame('', $this->_get_property($img, 'wm_shadow_color'));
		$this->assertSame(50, $img->wm_opacity);
		$this->assertSame('imagecreatetruecolor', $img->create_fnc);
		$this->assertSame('imagecopyresampled', $img->copy_fnc);
		$this->assertSame(array(), $img->error_msg);
		$this->assertFalse($this->_get_property($img, 'wm_use_drop_shadow'));
		$this->assertFalse($img->wm_use_truetype);
	}

	// --------------------------------------------------------------------

	public function test_initialize_requires_source_image()
	{
		$result = $this->img->initialize(array(
			'width' => 'not-a-number',
			'unknown_property' => 'ignored'
		));

		$this->assertFalse($result);
		$this->assertSame(array('imglib_source_image_required'), $this->img->error_msg);
		$this->assertSame('', $this->img->width);
		$this->assertFalse(property_exists($this->img, 'unknown_property'));
		$this->assertSame(array('imglib'), $this->lang->loaded);
	}

	// --------------------------------------------------------------------

	public function test_initialize_rejects_missing_source_file()
	{
		$result = $this->img->initialize(array(
			'source_image' => $this->dir.'/does-not-exist.gif'
		));

		$this->assertFalse($result);
		$this->assertSame(array('imglib_invalid_path'), $this->img->error_msg);
	}

	// --------------------------------------------------------------------

	public function test_initialize_sets_image_properties_and_destinations()
	{
		$img = new CI_Image_lib();
		$result = $img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => 'copy.gif',
			'width' => '1',
			'height' => '2',
			'quality' => '85%',
			'create_thumb' => TRUE,
			'thumb_marker' => '_thumb',
			'wm_font_color' => '#abc',
			'wm_shadow_color' => '#123456',
			'wm_text' => 'Hi',
			'x_axis' => 'not-numeric',
			'y_axis' => '5',
			'maintain_ratio' => FALSE
		));

		$this->assertTrue($result);
		$this->assertSame('sample.gif', $img->source_image);
		$this->assertSame(rtrim($this->dir, '/\\').DIRECTORY_SEPARATOR, $img->source_folder);
		$this->assertSame('copy.gif', $img->dest_image);
		$this->assertSame(rtrim($this->dir, '/\\').DIRECTORY_SEPARATOR, $img->dest_folder);
		$this->assertSame('copy_thumb.gif', basename($img->full_dst_path));
		$this->assertSame('1', $img->width);
		$this->assertSame('2', $img->height);
		$this->assertSame('85', $img->quality);
		$this->assertSame('_thumb', $img->thumb_marker);
		$this->assertSame('#aabbcc', $this->_get_property($img, 'wm_font_color'));
		$this->assertSame('#123456', $this->_get_property($img, 'wm_shadow_color'));
		$this->assertSame('Hi', $img->wm_text);
		$this->assertSame(0, $img->x_axis);
		$this->assertSame('5', $img->y_axis);
		$this->assertSame(1, $img->orig_width);
		$this->assertSame(1, $img->orig_height);
		$this->assertSame(1, $img->image_type);
		$this->assertSame('image/gif', $img->mime_type);
		$this->assertTrue($this->_get_property($img, 'wm_use_drop_shadow'));
		$this->assertFalse($img->wm_use_truetype);
	}

	// --------------------------------------------------------------------

	public function test_initialize_defaults_dimensions_quality_and_thumb_marker()
	{
		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array('source_image' => $this->gif)));

		$this->assertSame(1, $img->width);
		$this->assertSame(1, $img->height);
		$this->assertSame('90', $img->quality);
		$this->assertSame('', $img->thumb_marker);
		$this->assertSame(rtrim($this->dir, '/\\').DIRECTORY_SEPARATOR.'sample.gif', $img->full_dst_path);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'quality' => 'invalid'
		)));
		$this->assertSame(90, $img->quality);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'quality' => ''
		)));
		$this->assertSame(90, $img->quality);

		foreach (array(0, '0', '00') as $quality)
		{
			$img = new CI_Image_lib();
			$this->assertTrue($img->initialize(array(
				'source_image' => $this->gif,
				'quality' => $quality
			)));
			$this->assertSame(90, $img->quality);
		}

		$img = new CI_Image_lib();
		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $severity.': '.$message;
			return TRUE;
		});

		try
		{
			$result = $img->initialize(array(
				'source_image' => $this->gif,
				'quality' => 85
			));
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertTrue($result);
		$this->assertSame('85', $img->quality);
		$this->assertSame(array(), $errors);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'create_thumb' => TRUE,
			'thumb_marker' => ''
		)));
		$this->assertSame('', $img->thumb_marker);
	}

	// --------------------------------------------------------------------

	public function test_initialize_handles_destination_paths_and_watermark_paths()
	{
		$overlay = $this->dir.'/overlay.gif';
		copy($this->gif, $overlay);
		$font = $this->dir.'/font.ttf';
		file_put_contents($font, 'fake-font');

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => $this->dir.'/renamed.png',
			'wm_overlay_path' => $overlay,
			'wm_font_path' => $font,
			'maintain_ratio' => FALSE
		)));

		$this->assertSame('renamed.png', $img->dest_image);
		$this->assertSame(rtrim($this->dir, '/\\').DIRECTORY_SEPARATOR, $img->dest_folder);
		$this->assertSame(rtrim($this->dir, '/\\').DIRECTORY_SEPARATOR.'renamed.png', $img->full_dst_path);
		$this->assertSame(str_replace('\\', '/', realpath($overlay)), $img->wm_overlay_path);
		$this->assertSame(str_replace('\\', '/', realpath($font)), $img->wm_font_path);
		$this->assertTrue($img->wm_use_truetype);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => $this->dir.'/',
			'maintain_ratio' => FALSE
		)));
		$this->assertSame('sample.gif', $img->dest_image);
		$this->assertSame(rtrim($this->dir, '/\\').DIRECTORY_SEPARATOR.'sample.gif', $img->full_dst_path);
	}

	// --------------------------------------------------------------------

	public function test_initialize_resets_drop_shadow_when_color_is_empty()
	{
		$img = new CI_Image_lib();
		$property = new ReflectionProperty($img, 'wm_use_drop_shadow');
		if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
		$property->setValue($img, TRUE);

		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'wm_shadow_color' => ''
		)));
		$this->assertFalse($this->_get_property($img, 'wm_use_drop_shadow'));
	}

	// --------------------------------------------------------------------

	public function test_get_image_properties()
	{
		$img = new CI_Image_lib();
		$img->full_src_path = $this->gif;

		$this->assertTrue($img->get_image_properties());
		$this->assertSame(1, $img->orig_width);
		$this->assertSame(1, $img->orig_height);
		$this->assertSame(1, $img->image_type);
		$this->assertSame('image/gif', $img->mime_type);

		$result = $img->get_image_properties($this->gif, TRUE);
		$size = getimagesize($this->gif);
		$this->assertSame(array(
			'width' => 1,
			'height' => 1,
			'image_type' => 1,
			'size_str' => $size[3],
			'mime_type' => 'image/gif'
		), $result);

		$result = $img->get_image_properties($this->gif, TRUE);
		$img->error_msg = array();
		$this->assertFalse($img->get_image_properties($this->dir.'/missing.gif', TRUE));
		$this->assertSame(array('imglib_invalid_path'), $img->error_msg);
		$this->assertNotEmpty($result);
	}

	// --------------------------------------------------------------------

	public function test_explode_name()
	{
		$this->assertSame(
			array('ext' => '.jpg', 'name' => 'my.cool'),
			$this->img->explode_name('my.cool.jpg')
		);
		$this->assertSame(
			array('ext' => FALSE, 'name' => 'filename'),
			$this->img->explode_name('filename')
		);
		$this->assertSame(
			array('ext' => '.gz', 'name' => 'path/to/file.tar'),
			$this->img->explode_name('path/to/file.tar.gz')
		);
	}

	// --------------------------------------------------------------------

	public function test_size_calculator()
	{
		$this->assertNull($this->img->size_calculator('not-an-array'));

		$this->assertSame(
			array('width' => 100, 'height' => 50, 'new_width' => 50.0, 'new_height' => 25),
			$this->img->size_calculator(array(
				'width' => 100,
				'height' => 50,
				'new_width' => 0,
				'new_height' => 25
			))
		);

		$this->assertSame(
			array('width' => 100, 'height' => 50, 'new_width' => 50, 'new_height' => 25.0),
			$this->img->size_calculator(array(
				'width' => 100,
				'height' => 50,
				'new_width' => 50,
				'new_height' => 0
			))
		);

		$vals = $this->img->size_calculator(array(
			'width' => 100,
			'height' => 75,
			'new_width' => 0,
			'new_height' => 10
		));
		$this->assertSame(14.0, $vals['new_width']);

		$this->assertSame(
			array('height' => 50, 'new_width' => 0, 'new_height' => 0, 'width' => 0),
			$this->img->size_calculator(array('height' => 50))
		);
	}

	// --------------------------------------------------------------------

	public function test_image_reproportion()
	{
		$img = new CI_Image_lib();
		$img->orig_width = 100;
		$img->orig_height = 50;
		$img->width = 100;
		$img->height = 0;
		$img->maintain_ratio = TRUE;

		$img->image_reproportion();
		$this->assertSame('width', $img->master_dim);
		$this->assertSame(100, $img->width);
		$this->assertSame(50, $img->height);

		$img = new CI_Image_lib();
		$img->orig_width = 100;
		$img->orig_height = 50;
		$img->width = 0;
		$img->height = 25;
		$img->maintain_ratio = TRUE;

		$img->image_reproportion();
		$this->assertSame('height', $img->master_dim);
		$this->assertSame(50, $img->width);
		$this->assertSame(25, $img->height);

		$img = new CI_Image_lib();
		$img->orig_width = 100;
		$img->orig_height = 50;
		$img->width = 100;
		$img->height = 40;
		$img->maintain_ratio = TRUE;

		$img->image_reproportion();
		$this->assertSame('height', $img->master_dim);
		$this->assertSame(80, $img->width);
		$this->assertSame(40, $img->height);

		$img = new CI_Image_lib();
		$img->orig_width = 100;
		$img->orig_height = 50;
		$img->width = 0;
		$img->height = 30;
		$img->master_dim = 'width';
		$img->image_reproportion();
		$this->assertSame(0, $img->width);
		$this->assertSame(30, $img->height);

		$img = new CI_Image_lib();
		$img->orig_width = 0;
		$img->orig_height = 50;
		$img->width = 10;
		$img->height = 10;
		$img->image_reproportion();
		$this->assertSame(10, $img->width);
		$this->assertSame(10, $img->height);

		$img = new CI_Image_lib();
		$img->orig_width = 100;
		$img->orig_height = 50;
		$img->width = 'abc';
		$img->height = 'def';
		$img->image_reproportion();
		$this->assertSame('abc', $img->width);
		$this->assertSame('def', $img->height);
	}

	// --------------------------------------------------------------------

	public function test_gd_loaded_and_gd_version()
	{
		if (extension_loaded('gd'))
		{
			$this->assertTrue($this->img->gd_loaded());
		}

		if (function_exists('gd_info'))
		{
			$info = gd_info();
			$expected = preg_replace('/\D/', '', $info['GD Version']);
			$this->assertSame($expected, $this->img->gd_version());
		}
		else
		{
			$this->assertFalse($this->img->gd_version());
		}
	}

	// --------------------------------------------------------------------

	public function test_set_error_and_display_errors()
	{
		$this->assertSame('', $this->img->display_errors());

		$this->img->set_error('imglib_invalid_path');
		$this->img->set_error(array('imglib_gd_required', 'custom_error'));
		$this->assertSame(
			array('imglib_invalid_path', 'imglib_gd_required', 'custom_error'),
			$this->img->error_msg
		);
		$this->assertSame(
			'<p>imglib_invalid_path</p><p>imglib_gd_required</p><p>custom_error</p>',
			$this->img->display_errors()
		);

		$this->img->error_msg = array();
		$this->lang->lines['mapped_error'] = 'Mapped Error Message';
		$this->img->set_error('mapped_error');
		$this->assertSame(array('Mapped Error Message'), $this->img->error_msg);

		$this->img->error_msg = array();
		$this->img->set_error(array('mapped_error', 'unknown_error'));
		$this->assertSame(array('Mapped Error Message', 'unknown_error'), $this->img->error_msg);
		$this->assertSame(
			'<div>Mapped Error Message</div><div>unknown_error</div>',
			$this->img->display_errors('<div>', '</div>')
		);
	}

	// --------------------------------------------------------------------

	public function test_image_create_and_save_reject_unsupported_type()
	{
		$img = new CI_Image_lib();
		$img->image_type = 99;
		$img->full_src_path = $this->gif;

		$this->assertFalse($img->image_create_gd());
		$this->assertSame(array('imglib_unsupported_imagecreate'), $img->error_msg);

		if (function_exists('imagecreatetruecolor'))
		{
			$resource = imagecreatetruecolor(1, 1);
			$img->error_msg = array();
			$img->full_dst_path = $this->dir.'/unsupported.out';
			$this->assertFalse($img->image_save_gd($resource));
			$this->assertSame(array('imglib_unsupported_imagecreate'), $img->error_msg);
			if (PHP_VERSION_ID < 80500) { imagedestroy($resource); }
		}
	}

	// --------------------------------------------------------------------

	public function test_gd_resize_preserves_ratio_and_supports_explicit_dimensions()
	{
		if ( ! function_exists('imagecreatetruecolor') OR ! function_exists('imagepng'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$source = $this->dir.'/source.png';
		$this->_make_png($source, 4, 4);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/resized.png',
			'width' => 2,
			'maintain_ratio' => TRUE,
			'create_thumb' => FALSE
		)));
		$this->assertSame(2, $img->width);
		$this->assertSame(2, $img->height);
		$this->assertTrue($img->resize());

		$resized = $this->dir.'/resized.png';
		$this->assertTrue(file_exists($resized));
		$size = getimagesize($resized);
		$this->assertSame(2, $size[0]);
		$this->assertSame(2, $size[1]);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/wide.png',
			'width' => 2,
			'height' => 1,
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($img->resize());
		$size = getimagesize($this->dir.'/wide.png');
		$this->assertSame(2, $size[0]);
		$this->assertSame(1, $size[1]);
	}

	// --------------------------------------------------------------------

	public function test_gd_resize_copies_when_dimensions_are_unchanged()
	{
		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => $this->dir.'/copy.gif',
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($img->resize());
		$this->assertTrue(file_exists($this->dir.'/copy.gif'));
		$this->assertSame(file_get_contents($this->gif), file_get_contents($this->dir.'/copy.gif'));
	}

	// --------------------------------------------------------------------

	public function test_gd_resize_with_legacy_gd_library()
	{
		if ( ! function_exists('imagecreate') OR ! function_exists('imagepng'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$source = $this->dir.'/legacy_source.png';
		$this->_make_png($source, 4, 4);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/legacy_resized.png',
			'image_library' => 'gd',
			'width' => 2,
			'height' => 2,
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($img->resize());
		$this->assertTrue(file_exists($this->dir.'/legacy_resized.png'));
		$size = getimagesize($this->dir.'/legacy_resized.png');
		$this->assertSame(2, $size[0]);
		$this->assertSame(2, $size[1]);
	}

	// --------------------------------------------------------------------

	public function test_gd_dynamic_output()
	{
		if ( ! function_exists('imagecreatetruecolor') OR ! function_exists('imagepng'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$source = $this->dir.'/dynamic_source.png';
		$this->_make_png($source, 4, 4);
		$destination = $this->dir.'/dynamic.png';

		$project_base = var_export(PROJECT_BASE, TRUE);
		$source = var_export($source, TRUE);
		$destination = var_export($destination, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
function log_message(\$level, \$message) {}
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('SYSTEM_PATH', BASEPATH);
require BASEPATH.'libraries/Image_lib.php';
\$img = new CI_Image_lib();
if ( ! \$img->initialize(array(
	'source_image' => {$source},
	'new_image' => {$destination},
	'width' => 2,
	'height' => 2,
	'maintain_ratio' => FALSE,
	'dynamic_output' => TRUE
)))
{
	exit(2);
}
exit(\$img->resize() ? 0 : 3);
PHP;
		$response = $this->run_php_cli($script);

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame("\x89PNG\r\n\x1a\n", substr($response['output'], 0, 8));
		$this->assertFalse(file_exists($destination));
	}

	// --------------------------------------------------------------------

	public function test_image_display_gd_unsupported_type()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
function log_message(\$level, \$message) {}
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('SYSTEM_PATH', BASEPATH);
require BASEPATH.'libraries/Image_lib.php';
\$img = new CI_Image_lib();
\$img->image_type = 99;
\$img->image_display_gd(NULL);
PHP;
		$response = $this->run_php_cli($script);

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('Unable to display the image', $response['output']);
	}

	// --------------------------------------------------------------------

	public function test_gd_crop()
	{
		if ( ! function_exists('imagecreatetruecolor') OR ! function_exists('imagepng'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$source = $this->dir.'/crop_source.png';
		$this->_make_png($source, 4, 4);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/cropped.png',
			'width' => 2,
			'height' => 3,
			'x_axis' => 1,
			'y_axis' => 0,
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($img->crop());

		$cropped = $this->dir.'/cropped.png';
		$this->assertTrue(file_exists($cropped));
		$size = getimagesize($cropped);
		$this->assertSame(2, $size[0]);
		$this->assertSame(3, $size[1]);
	}

	// --------------------------------------------------------------------

	public function test_rotate_swaps_dimensions_for_numeric_string_angles()
	{
		$cases = array(
			array('90', 20, 40, 90),
			array('270', 20, 40, 270),
			array(90, 20, 40, 90),
			array(270, 20, 40, 270),
			array('180', 40, 20, 180),
			array(180, 40, 20, 180),
			array(' 90 ', 20, 40, 90),
			array('90 ', 20, 40, 90),
			array(90.0, 20, 40, 90)
		);

		foreach ($cases as $case)
		{
			$img = new Image_lib_test_Rotate_Image();
			$img->orig_width = 40;
			$img->orig_height = 20;
			$img->rotation_angle = $case[0];

			$this->assertTrue($img->rotate());
			$this->assertSame($case[3], $img->rotation_angle);
			$this->assertSame($case[1], $img->width);
			$this->assertSame($case[2], $img->height);
		}
	}

	// --------------------------------------------------------------------

	public function test_rotate_rejects_invalid_angles()
	{
		foreach (array('90;id', '180 && id', '270|id', TRUE, FALSE, 0, '-90', '0x5A', 1e20, '') as $angle)
		{
			$img = new Image_lib_test_Rotate_Image();
			$img->image_library = 'imagemagick';
			$img->rotation_angle = $angle;

			$this->assertFalse($img->rotate(), var_export($angle, TRUE));
			$this->assertSame(array('imglib_rotation_angle_required'), $img->error_msg, var_export($angle, TRUE));
		}
	}

	// --------------------------------------------------------------------

	public function test_gd_rotate_and_mirror()
	{
		if ( ! function_exists('imagecreatetruecolor') OR ! function_exists('imagepng') OR ! function_exists('imagerotate'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$source = $this->dir.'/rotate_source.png';
		$this->_make_png($source, 4, 2);

		$img = new CI_Image_lib();
		$this->assertFalse($img->rotate());
		$this->assertSame(array('imglib_rotation_angle_required'), $img->error_msg);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/rotated.png',
			'maintain_ratio' => FALSE
		)));
		$img->rotation_angle = '';
		$img->error_msg = array();
		$this->assertFalse($img->rotate());
		$this->assertSame(array('imglib_rotation_angle_required'), $img->error_msg);

		$img->rotation_angle = 90;
		$this->assertTrue($img->rotate());
		$rotated = $this->dir.'/rotated.png';
		$this->assertTrue(file_exists($rotated));
		$size = getimagesize($rotated);
		$this->assertSame(2, $size[0]);
		$this->assertSame(4, $size[1]);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/mirrored.png',
			'rotation_angle' => 'hor',
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($img->rotate());
		$mirrored = $this->dir.'/mirrored.png';
		$this->assertTrue(file_exists($mirrored));
		$size = getimagesize($mirrored);
		$this->assertSame(4, $size[0]);
		$this->assertSame(2, $size[1]);
	}

	// --------------------------------------------------------------------

	public function test_gd_vertical_mirror_swaps_pixels()
	{
		if ( ! function_exists('imagecreatetruecolor') OR ! function_exists('imagepng')
			OR ! function_exists('imagecreatefrompng') OR ! function_exists('imagecolorat'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$source = $this->dir.'/vsplit_source.png';
		$this->_make_vsplit_png($source, 2, 4);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/vertical.png',
			'rotation_angle' => 'vrt',
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($img->rotate());

		$result = imagecreatefrompng($this->dir.'/vertical.png');
		$top = imagecolorat($result, 0, 0) & 0xFFFFFF;
		$bottom = imagecolorat($result, 0, 3) & 0xFFFFFF;
		if (PHP_VERSION_ID < 80500) { imagedestroy($result); }

		$this->assertSame(0xFFFFFF, $top);
		$this->assertSame(0xFF0000, $bottom);
	}

	// --------------------------------------------------------------------

	public function test_gd_text_watermark()
	{
		if ( ! function_exists('imagecreatetruecolor') OR ! function_exists('imagepng') OR ! function_exists('imagestring'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$source = $this->dir.'/wm_source.png';
		$this->_make_png($source, 20, 20);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/watermarked.png',
			'wm_text' => 'Hi',
			'wm_font_size' => 1,
			'wm_type' => 'text',
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($img->watermark());
		$this->assertTrue(file_exists($this->dir.'/watermarked.png'));

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/watermarked-missing-font.png',
			'wm_text' => 'Hi',
			'wm_font_path' => $this->dir.'/missing-font.ttf',
			'maintain_ratio' => FALSE
		)));
		$img->error_msg = array();
		$img->wm_use_truetype = TRUE;
		$this->assertFalse($img->text_watermark());
		$this->assertSame(array('imglib_missing_font'), $img->error_msg);
	}

	// --------------------------------------------------------------------

	public function test_gd_text_watermark_with_shadow_and_alignment()
	{
		if ( ! function_exists('imagecreatetruecolor') OR ! function_exists('imagepng') OR ! function_exists('imagestring'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$source = $this->dir.'/shadow_wm_source.png';
		$this->_make_png($source, 20, 20);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/shadow_watermarked.png',
			'wm_text' => 'Hi',
			'wm_font_size' => 5,
			'wm_type' => 'text',
			'wm_font_color' => '#ff0000',
			'wm_shadow_color' => '#000000',
			'wm_vrt_alignment' => 'T',
			'wm_hor_alignment' => 'L',
			'wm_padding' => 1,
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($img->watermark());
		$this->assertTrue(file_exists($this->dir.'/shadow_watermarked.png'));
		$size = getimagesize($this->dir.'/shadow_watermarked.png');
		$this->assertSame(20, $size[0]);
		$this->assertSame(20, $size[1]);
	}

	// --------------------------------------------------------------------

	public function test_gd_overlay_watermark()
	{
		if ( ! function_exists('imagecreatetruecolor') OR ! function_exists('imagepng')
			OR ! function_exists('imagecreatefrompng') OR ! function_exists('imagecolorat')
			OR ! function_exists('imagecolortransparent'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$source = $this->dir.'/overlay_source.png';
		$this->_make_png($source, 10, 10);

		$alpha_overlay = $this->dir.'/alpha_overlay.png';
		$this->_make_overlay_png($alpha_overlay, TRUE);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/overlay_alpha.png',
			'wm_type' => 'overlay',
			'wm_overlay_path' => $alpha_overlay,
			'wm_x_transp' => 0,
			'wm_y_transp' => 0,
			'wm_vrt_alignment' => 'M',
			'wm_hor_alignment' => 'C',
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($img->watermark());
		$this->assertTrue(file_exists($this->dir.'/overlay_alpha.png'));

		$result = imagecreatefrompng($this->dir.'/overlay_alpha.png');
		$center = imagecolorat($result, 4, 4) & 0xFFFFFF;
		$untouched = imagecolorat($result, 3, 3) & 0xFFFFFF;
		if (PHP_VERSION_ID < 80500) { imagedestroy($result); }

		$this->assertSame(0x0000FF, $center);
		$this->assertSame(0xFF0000, $untouched);

		$opaque_overlay = $this->dir.'/opaque_overlay.png';
		$this->_make_overlay_png($opaque_overlay, FALSE);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/overlay_opaque.png',
			'wm_type' => 'overlay',
			'wm_overlay_path' => $opaque_overlay,
			'wm_x_transp' => 0,
			'wm_y_transp' => 0,
			'wm_opacity' => 50,
			'wm_vrt_alignment' => 'T',
			'wm_hor_alignment' => 'L',
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($img->overlay_watermark());
		$this->assertTrue(file_exists($this->dir.'/overlay_opaque.png'));
		$this->assertTrue(filesize($this->dir.'/overlay_opaque.png') > 0);
	}

	// --------------------------------------------------------------------

	public function test_image_process_imagemagick_commands_and_errors()
	{
		if ( ! function_usable('exec'))
		{
			$this->markTestSkipped('exec() is not available.');
		}

		$log = $this->dir.'/convert.log';
		$this->_write_fake_convert($this->dir.'/convert', $log);

		$img = new CI_Image_lib();
		$this->assertFalse($img->image_process_imagemagick());
		$this->assertSame(array('imglib_libpath_invalid'), $img->error_msg);

		file_put_contents($log, '');
		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => $this->dir.'/magick-resize.gif',
			'image_library' => 'imagemagick',
			'library_path' => $this->dir,
			'width' => 2,
			'height' => 3,
			'maintain_ratio' => FALSE,
			'quality' => 75
		)));
		$this->assertTrue($img->resize());
		$this->assertSame(
			array('-quality', '75', '-resize', '2x3!', $img->full_src_path, $img->full_dst_path),
			$this->_read_command_log($log)
		);
		$this->assertTrue(file_exists($img->full_dst_path));

		file_put_contents($log, '');
		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => $this->dir.'/magick-ratio.gif',
			'image_library' => 'imagemagick',
			'library_path' => $this->dir,
			'width' => 2,
			'height' => 2,
			'maintain_ratio' => TRUE
		)));
		$this->assertTrue($img->resize());
		$this->assertSame(
			array('-quality', '90', '-resize', '2x2', $img->full_src_path, $img->full_dst_path),
			$this->_read_command_log($log)
		);

		file_put_contents($log, '');
		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => $this->dir.'/magick-crop.gif',
			'image_library' => 'imagemagick',
			'library_path' => $this->dir,
			'width' => 1,
			'height' => 1,
			'x_axis' => 2,
			'y_axis' => 3,
			'maintain_ratio' => FALSE,
			'quality' => 80
		)));
		$this->assertTrue($img->crop());
		$this->assertSame(
			array('-quality', '80', '-crop', '1x1+2+3', $img->full_src_path, $img->full_dst_path),
			$this->_read_command_log($log)
		);

		file_put_contents($log, '');
		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => $this->dir.'/magick-rotate.gif',
			'image_library' => 'imagemagick',
			'library_path' => $this->dir,
			'rotation_angle' => 90,
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($img->rotate());
		$this->assertSame(
			array('-quality', '90', '-rotate', '90', $img->full_src_path, $img->full_dst_path),
			$this->_read_command_log($log)
		);

		file_put_contents($log, '');
		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => $this->dir.'/magick-flop.gif',
			'image_library' => 'imagemagick',
			'library_path' => $this->dir,
			'rotation_angle' => 'hor',
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($img->rotate());
		$this->assertSame(
			array('-quality', '90', '-flop', $img->full_src_path, $img->full_dst_path),
			$this->_read_command_log($log)
		);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => $this->dir.'/magick-fail.gif',
			'image_library' => 'imagemagick',
			'library_path' => $this->dir,
			'width' => 2,
			'height' => 2,
			'maintain_ratio' => FALSE
		)));
		$img->library_path = $this->dir.'/missing';
		$this->assertFalse($img->image_process_imagemagick());
		$this->assertSame(array('imglib_image_process_failed'), $img->error_msg);
	}

	// --------------------------------------------------------------------

	public function test_image_process_netpbm_commands()
	{
		if ( ! function_usable('exec'))
		{
			$this->markTestSkipped('exec() is not available.');
		}

		$log = $this->dir.'/netpbm.log';
		$this->_write_fake_netpbm_tools($log);
		$library_path = $this->dir.'/';
		$this->old_path = getenv('PATH');
		putenv('PATH='.$this->dir.PATH_SEPARATOR.$this->old_path);

		$img = new CI_Image_lib();
		$img->image_type = 1;
		$this->assertFalse($img->image_process_netpbm());
		$this->assertSame(array('imglib_libpath_invalid'), $img->error_msg);

		file_put_contents($log, '');
		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => $this->dir.'/netpbm-resize.gif',
			'image_library' => 'netpbm',
			'library_path' => $library_path,
			'width' => 2,
			'height' => 2,
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($img->resize());
		$lines = $this->_read_command_log($log);
		$this->assertCount(3, $lines);
		$this->assertContains('giftopnm '.$img->full_src_path, $lines);
		$this->assertContains('pnmscale -xysize 2 2', $lines);
		$this->assertContains('ppmtogif', $lines);
		$this->assertTrue(file_exists($img->full_dst_path));
		$this->assertSame(file_get_contents($this->gif), file_get_contents($img->full_dst_path));
		$this->assertFalse(file_exists($this->dir.'/netpbm.tmp'));

		file_put_contents($log, '');
		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => $this->dir.'/netpbm-crop.png',
			'image_library' => 'netpbm',
			'library_path' => $library_path,
			'width' => 3,
			'height' => 4,
			'x_axis' => 1,
			'y_axis' => 2,
			'maintain_ratio' => FALSE
		)));
		$img->image_type = 3;
		$this->assertTrue($img->crop());
		$lines = $this->_read_command_log($log);
		$this->assertCount(3, $lines);
		$this->assertContains('pngtopnm '.$img->full_src_path, $lines);
		$this->assertContains('pnmcut -left 1 -top 2 -width 3 -height 4', $lines);
		$this->assertContains('ppmtopng', $lines);

		$angles = array(
			90 => '-r270',
			180 => '-r180',
			270 => '-r90',
			'vrt' => '-tb',
			'hor' => '-lr'
		);
		$index = 0;
		foreach ($angles as $angle => $expected)
		{
			file_put_contents($log, '');
			$img = new CI_Image_lib();
			$this->assertTrue($img->initialize(array(
				'source_image' => $this->gif,
				'new_image' => $this->dir.'/netpbm-rotate-'.$index.'.jpg',
				'image_library' => 'netpbm',
				'library_path' => $library_path,
				'rotation_angle' => $angle,
				'maintain_ratio' => FALSE
			)));
			$img->image_type = 2;
			$this->assertTrue($img->rotate());
			$lines = $this->_read_command_log($log);
			$this->assertCount(3, $lines);
			$this->assertContains('jpegtopnm '.$img->full_src_path, $lines);
			$this->assertContains('pnmflip '.$expected, $lines);
			$this->assertContains('ppmtojpeg', $lines);
			$this->assertTrue(file_exists($img->full_dst_path));
			$index++;
		}
	}

	// --------------------------------------------------------------------

	public function test_image_process_netpbm_rejects_unsupported_types_and_angles()
	{
		$img = new CI_Image_lib();
		$img->library_path = $this->dir.'/';
		$img->image_type = 18;
		$result = $this->ci_call_without_php_errors(function () use ($img)
		{
			return $img->image_process_netpbm();
		});

		$this->assertFalse($result);
		$this->assertSame(array('imglib_image_process_failed'), $img->error_msg);

		$img = new CI_Image_lib();
		$img->library_path = $this->dir.'/';
		$img->image_type = 1;
		$img->rotation_angle = 'invalid';
		$result = $this->ci_call_without_php_errors(function () use ($img)
		{
			return $img->image_process_netpbm('rotate');
		});

		$this->assertFalse($result);
		$this->assertSame(array('imglib_rotation_angle_required'), $img->error_msg);
	}

	// --------------------------------------------------------------------

	public function test_constructor_with_props_initializes_library()
	{
		$img = new CI_Image_lib(array('source_image' => $this->gif));

		$this->assertSame('sample.gif', $img->source_image);
		$this->assertSame($this->gif, $img->full_src_path);
		$this->assertSame(1, $img->orig_width);
		$this->assertSame(1, $img->orig_height);
	}

	// --------------------------------------------------------------------

	public function test_image_create_and_save_supported_types()
	{
		if ( ! function_exists('imagecreatetruecolor'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$img = new CI_Image_lib();

		if (function_exists('imagecreatefromgif'))
		{
			$resource = $img->image_create_gd($this->gif, 1);
			$this->assertTrue(is_resource($resource) OR is_object($resource));
			if (PHP_VERSION_ID < 80500) { imagedestroy($resource); }
		}

		if (function_exists('imagecreatefrompng') && function_exists('imagepng'))
		{
			$png = $this->dir.'/create_source.png';
			$this->_make_png($png, 2, 2);

			$resource = $img->image_create_gd($png, 3);
			$this->assertTrue(is_resource($resource) OR is_object($resource));
			if (PHP_VERSION_ID < 80500) { imagedestroy($resource); }
		}

		if (function_exists('imagecreatefromjpeg') && function_exists('imagejpeg'))
		{
			$jpeg = $this->dir.'/create_source.jpg';
			$source = imagecreatetruecolor(2, 2);
			imagejpeg($source, $jpeg);
			if (PHP_VERSION_ID < 80500) { imagedestroy($source); }

			$resource = $img->image_create_gd($jpeg, 2);
			$this->assertTrue(is_resource($resource) OR is_object($resource));
			if (PHP_VERSION_ID < 80500) { imagedestroy($resource); }
		}

		$resource = imagecreatetruecolor(2, 2);
		$save_cases = array(
			1 => array('function' => 'imagegif', 'file' => 'save.gif'),
			2 => array('function' => 'imagejpeg', 'file' => 'save.jpg'),
			3 => array('function' => 'imagepng', 'file' => 'save.png')
		);

		foreach ($save_cases as $type => $case)
		{
			if ( ! function_exists($case['function']))
			{
				continue;
			}

			$img = new CI_Image_lib();
			$img->image_type = $type;
			$img->quality = 90;
			$img->full_dst_path = $this->dir.'/'.$case['file'];
			$this->assertTrue($img->image_save_gd($resource));
			$this->assertTrue(file_exists($img->full_dst_path));
			$this->assertTrue(filesize($img->full_dst_path) > 0);

			$img->error_msg = array();
			$img->full_dst_path = $this->dir.'/missing/'.$case['file'];
			$this->assertFalse($img->image_save_gd($resource));
			$this->assertSame(array('imglib_save_failed'), $img->error_msg);
		}

		if (PHP_VERSION_ID < 80500) { imagedestroy($resource); }
	}

	// --------------------------------------------------------------------

	public function test_image_display_gd_outputs_supported_types_and_default()
	{
		if ( ! function_exists('imagecreatetruecolor'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$resource = imagecreatetruecolor(2, 2);
		$img = new CI_Image_lib();
		$img->source_image = 'sample.gif';

		$cases = array(
			array(1, 'imagegif', 'image/gif', 'GIF8'),
			array(2, 'imagejpeg', 'image/jpeg', "\xFF\xD8"),
			array(3, 'imagepng', 'image/png', "\x89PNG\r\n\x1a\n")
		);

		foreach ($cases as $case)
		{
			if ( ! function_exists($case[1]))
			{
				continue;
			}

			$img->image_type = $case[0];
			$img->mime_type = $case[2];

			ob_start();
			@$img->image_display_gd($resource);
			$output = ob_get_clean();

			$this->assertSame(0, strncmp($output, $case[3], strlen($case[3])));
		}

		$img->image_type = 99;
		ob_start();
		@$img->image_display_gd($resource);
		$output = ob_get_clean();
		if (PHP_VERSION_ID < 80500) { imagedestroy($resource); }

		$this->assertSame('Unable to display the image', $output);
	}

	// --------------------------------------------------------------------

	public function test_gd_processing_failure_paths()
	{
		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => $this->dir.'/fail-resize.gif',
			'width' => 2,
			'height' => 2,
			'maintain_ratio' => FALSE
		)));
		$img->image_type = 99;
		$img->error_msg = array();
		$this->assertFalse($img->image_process_gd('resize'));
		$this->assertSame(array('imglib_unsupported_imagecreate'), $img->error_msg);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => $this->dir.'/fail-rotate.gif',
			'maintain_ratio' => FALSE
		)));
		$img->image_type = 99;
		$img->rotation_angle = 90;
		$img->error_msg = array();
		$this->assertFalse($img->image_rotate_gd());
		$this->assertSame(array('imglib_unsupported_imagecreate'), $img->error_msg);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => $this->dir.'/fail-mirror.gif',
			'maintain_ratio' => FALSE
		)));
		$img->image_type = 99;
		$img->rotation_angle = 'hor';
		$img->error_msg = array();
		$this->assertFalse($img->image_mirror_gd());
		$this->assertSame(array('imglib_unsupported_imagecreate'), $img->error_msg);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $this->gif,
			'new_image' => $this->dir.'/fail-text-watermark.gif',
			'maintain_ratio' => FALSE
		)));
		$img->image_type = 99;
		$img->error_msg = array();
		$this->assertFalse($img->text_watermark());
		$this->assertSame(array('imglib_unsupported_imagecreate'), $img->error_msg);

		if ( ! function_exists('imagecreatetruecolor') OR ! function_exists('imagecreatefrompng') OR ! function_exists('imagepng'))
		{
			return;
		}

		$source = $this->dir.'/failure_source.png';
		$this->_make_png($source, 4, 4);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/unwritable-resize.png',
			'width' => 2,
			'height' => 2,
			'maintain_ratio' => FALSE
		)));
		$img->full_dst_path = $this->dir.'/missing/unwritable-resize.png';
		$img->error_msg = array();
		$this->assertFalse($img->image_process_gd('resize'));
		$this->assertSame(array('imglib_save_failed'), $img->error_msg);

		if (function_exists('imagerotate'))
		{
			$img = new CI_Image_lib();
			$this->assertTrue($img->initialize(array(
				'source_image' => $source,
				'new_image' => $this->dir.'/unwritable-rotate.png',
				'maintain_ratio' => FALSE
			)));
			$img->rotation_angle = 90;
			$img->full_dst_path = $this->dir.'/missing/unwritable-rotate.png';
			$img->error_msg = array();
			$this->assertFalse($img->image_rotate_gd());
			$this->assertSame(array('imglib_save_failed'), $img->error_msg);
		}

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/unwritable-mirror.png',
			'maintain_ratio' => FALSE
		)));
		$img->rotation_angle = 'hor';
		$img->full_dst_path = $this->dir.'/missing/unwritable-mirror.png';
		$img->error_msg = array();
		$this->assertFalse($img->image_mirror_gd());
		$this->assertSame(array('imglib_save_failed'), $img->error_msg);
	}

	// --------------------------------------------------------------------

	public function test_gd_dynamic_output_for_processing_actions()
	{
		if ( ! function_exists('imagecreatetruecolor') OR ! function_exists('imagepng')
			OR ! function_exists('imagecreatefrompng') OR ! function_exists('imagecolortransparent'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$source = $this->dir.'/dynamic_actions_source.png';
		$this->_make_png($source, 20, 20);
		$overlay = $this->dir.'/dynamic_actions_overlay.png';
		$this->_make_png($overlay, 4, 4);

		$cases = array(
			array('resize', array('width' => 2, 'height' => 2, 'maintain_ratio' => FALSE)),
			array('rotate', array('rotation_angle' => 90, 'maintain_ratio' => FALSE)),
			array('mirror', array('rotation_angle' => 'hor', 'maintain_ratio' => FALSE)),
			array('watermark', array('wm_text' => 'Hi', 'wm_font_size' => 1, 'wm_type' => 'text', 'maintain_ratio' => FALSE)),
			array('overlay', array(
				'wm_type' => 'overlay',
				'wm_overlay_path' => $overlay,
				'wm_x_transp' => 0,
				'wm_y_transp' => 0,
				'wm_vrt_alignment' => 'T',
				'wm_hor_alignment' => 'L',
				'maintain_ratio' => FALSE
			))
		);

		foreach ($cases as $case)
		{
			if ($case[0] === 'rotate' && ! function_exists('imagerotate'))
			{
				continue;
			}
			if ($case[0] === 'watermark' && ! function_exists('imagestring'))
			{
				continue;
			}

			$props = $case[1];
			$props['source_image'] = $source;
			$props['new_image'] = $this->dir.'/dynamic-'.$case[0].'.png';
			$props['dynamic_output'] = TRUE;

			$img = new CI_Image_lib();
			$this->assertTrue($img->initialize($props));

			ob_start();
			if ($case[0] === 'resize')
			{
				$result = @$img->resize();
			}
			elseif ($case[0] === 'watermark' OR $case[0] === 'overlay')
			{
				$result = @$img->watermark();
			}
			else
			{
				$result = @$img->rotate();
			}
			$output = ob_get_clean();

			$this->assertTrue($result, $case[0]);
			$this->assertSame(0, strncmp($output, "\x89PNG\r\n\x1a\n", 8), $case[0]);
			$this->assertFalse(file_exists($props['new_image']), $case[0]);
		}
	}

	// --------------------------------------------------------------------

	public function test_gd_overlay_watermark_bottom_right_and_save_failure()
	{
		if ( ! function_exists('imagecreatetruecolor') OR ! function_exists('imagepng')
			OR ! function_exists('imagecreatefrompng') OR ! function_exists('imagecolortransparent'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$source = $this->dir.'/overlay_alignment_source.png';
		$this->_make_png($source, 10, 10);
		$overlay = $this->dir.'/overlay_alignment_mark.png';
		$this->_make_png($overlay, 4, 4);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/overlay_bottom_right.png',
			'wm_type' => 'overlay',
			'wm_overlay_path' => $overlay,
			'wm_x_transp' => 0,
			'wm_y_transp' => 0,
			'wm_vrt_alignment' => 'B',
			'wm_hor_alignment' => 'R',
			'wm_vrt_offset' => 1,
			'wm_hor_offset' => 1,
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($img->overlay_watermark());
		$this->assertTrue(file_exists($this->dir.'/overlay_bottom_right.png'));

		$img->full_dst_path = $this->dir.'/missing/overlay_bottom_right.png';
		$img->error_msg = array();
		$this->assertFalse($img->overlay_watermark());
		$this->assertSame(array('imglib_save_failed'), $img->error_msg);
	}

	// --------------------------------------------------------------------

	public function test_gd_text_watermark_alignment_variants()
	{
		if ( ! function_exists('imagecreatetruecolor') OR ! function_exists('imagepng') OR ! function_exists('imagestring'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$source = $this->dir.'/wm_align_source.png';
		$this->_make_png($source, 20, 20);

		$alignments = array(
			array('M', 'C'),
			array('B', 'R')
		);

		foreach ($alignments as $index => $alignment)
		{
			$img = new CI_Image_lib();
			$this->assertTrue($img->initialize(array(
				'source_image' => $source,
				'new_image' => $this->dir.'/wm_align_'.$index.'.png',
				'wm_text' => 'Hi',
				'wm_font_size' => 1,
				'wm_type' => 'text',
				'wm_vrt_alignment' => $alignment[0],
				'wm_hor_alignment' => $alignment[1],
				'wm_shadow_color' => '#000000',
				'maintain_ratio' => FALSE
			)));
			$this->assertTrue($img->watermark());
			$this->assertTrue(file_exists($this->dir.'/wm_align_'.$index.'.png'));
		}
	}

	// --------------------------------------------------------------------

	public function test_overlay_watermark_rejects_missing_or_invalid_overlay_and_failed_resources()
	{
		if ( ! function_exists('imagecreatetruecolor') OR ! function_exists('imagepng')
			OR ! function_exists('imagecreatefrompng') OR ! function_exists('imagecolortransparent'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$source = $this->dir.'/wm_guard_source.png';
		$this->_make_png($source, 10, 10);
		$overlay = $this->dir.'/wm_guard_overlay.png';
		$this->_make_png($overlay, 4, 4);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/wm_guard_missing.png',
			'wm_type' => 'overlay',
			'wm_overlay_path' => $overlay,
			'maintain_ratio' => FALSE
		)));
		unlink($overlay);
		$img->error_msg = array();
		$this->assertFalse($this->ci_call_without_php_errors(array($img, 'overlay_watermark')));
		$this->assertSame(array('imglib_invalid_path'), $img->error_msg);

		file_put_contents($overlay, 'not an image');
		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/wm_guard_corrupt.png',
			'wm_type' => 'overlay',
			'wm_overlay_path' => $overlay,
			'maintain_ratio' => FALSE
		)));
		$img->error_msg = array();
		$this->assertFalse($this->ci_call_without_php_errors(array($img, 'overlay_watermark')));
		$this->assertSame(array('imglib_invalid_image'), $img->error_msg);

		$this->_make_png($overlay, 4, 4);
		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/wm_guard_null_alignment.png',
			'wm_type' => 'overlay',
			'wm_overlay_path' => $overlay,
			'wm_x_transp' => 0,
			'wm_y_transp' => 0,
			'wm_vrt_alignment' => NULL,
			'wm_hor_alignment' => NULL,
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($this->ci_call_without_php_errors(array($img, 'overlay_watermark')));

		foreach (array(1, 2) as $fail_call)
		{
			$img = new Image_lib_test_Watermark();
			$this->assertTrue($img->initialize(array(
				'source_image' => $source,
				'new_image' => $this->dir.'/wm_guard_create_'.$fail_call.'.png',
				'wm_type' => 'overlay',
				'wm_overlay_path' => $overlay,
				'maintain_ratio' => FALSE
			)));
			$img->fail_create_call = $fail_call;
			$img->error_msg = array();
			$this->assertFalse($this->ci_call_without_php_errors(array($img, 'overlay_watermark')));
			$this->assertSame($fail_call, $img->create_calls);
			$this->assertSame(array('imglib_unsupported_imagecreate'), $img->error_msg);
			$this->assertFalse(file_exists($this->dir.'/wm_guard_create_'.$fail_call.'.png'));
		}
	}

	// --------------------------------------------------------------------

	public function test_text_watermark_handles_invalid_font_missing_properties_and_save_failure()
	{
		if ( ! function_exists('imagecreatetruecolor') OR ! function_exists('imagepng')
			OR ! function_exists('imagecreatefrompng') OR ! function_exists('imagestring'))
		{
			$this->markTestSkipped('GD extension is required for image processing tests.');
		}

		$source = $this->dir.'/wm_text_guard_source.png';
		$this->_make_png($source, 20, 20);

		$font = $this->dir.'/invalid-font.ttf';
		file_put_contents($font, 'not a font');
		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/wm_invalid_font.png',
			'wm_text' => 'Hi',
			'wm_font_path' => $font,
			'maintain_ratio' => FALSE
		)));
		$img->error_msg = array();
		$this->assertFalse($this->ci_call_without_php_errors(array($img, 'text_watermark')));
		$this->assertSame(array('imglib_missing_font'), $img->error_msg);
		$this->assertFalse(file_exists($this->dir.'/wm_invalid_font.png'));

		$img = new Image_lib_test_Watermark();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/wm_missing_props.png',
			'wm_text' => 'Hi',
			'wm_font_size' => 1,
			'maintain_ratio' => FALSE
		)));
		$img->fail_properties = TRUE;
		$img->error_msg = array();
		$this->assertFalse($this->ci_call_without_php_errors(array($img, 'text_watermark')));
		$this->assertSame(array('imglib_invalid_image'), $img->error_msg);
		$this->assertFalse(file_exists($this->dir.'/wm_missing_props.png'));

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/wm_save_failure.png',
			'wm_text' => 'Hi',
			'wm_font_size' => 1,
			'maintain_ratio' => FALSE
		)));
		$img->full_dst_path = $this->dir.'/missing/wm_save_failure.png';
		$img->error_msg = array();
		$this->assertFalse($this->ci_call_without_php_errors(array($img, 'text_watermark')));
		$this->assertSame(array('imglib_save_failed'), $img->error_msg);

		$img = new CI_Image_lib();
		$this->assertTrue($img->initialize(array(
			'source_image' => $source,
			'new_image' => $this->dir.'/wm_null_inputs.png',
			'wm_text' => NULL,
			'wm_font_size' => 1,
			'wm_vrt_alignment' => NULL,
			'wm_hor_alignment' => NULL,
			'maintain_ratio' => FALSE
		)));
		$this->assertTrue($this->ci_call_without_php_errors(array($img, 'text_watermark')));
		$this->assertTrue(file_exists($this->dir.'/wm_null_inputs.png'));
	}

	// --------------------------------------------------------------------

	public function test_get_image_properties_invalid_image()
	{
		$path = $this->dir.'/not-an-image.png';
		file_put_contents($path, 'not an image');

		$img = new CI_Image_lib();
		$result = @$img->get_image_properties($path);

		$this->assertFalse($result);
		$this->assertSame(array('imglib_invalid_image'), $img->error_msg);
	}

	// --------------------------------------------------------------------

	public function test_initialize_requires_getimagesize()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function log_message(\$level, \$message)
{
	return TRUE;
}
class Image_lib_test_lang
{
	public function load(\$file)
	{
		return \$this;
	}

	public function line(\$line)
	{
		return FALSE;
	}
}
function &get_instance()
{
	static \$ci;
	if ( ! is_object(\$ci))
	{
		\$ci = new stdClass();
		\$ci->lang = new Image_lib_test_lang();
	}
	return \$ci;
}
require BASEPATH.'libraries/Image_lib.php';
\$img = new CI_Image_lib();
\$result = \$img->initialize(array('source_image' => 'sample.gif'));
echo json_encode(array('result' => \$result, 'errors' => \$img->error_msg));
PHP;

		$response = $this->run_php_cli($script, array(), array('disable_functions' => 'getimagesize'));
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertFalse($data['result']);
		$this->assertSame(array('imglib_gd_required_for_props'), $data['errors']);
	}

	// --------------------------------------------------------------------

	public function test_null_and_non_string_inputs_are_handled_without_php_errors()
	{
		$gif = $this->gif;

		$missing = new CI_Image_lib();
		$result = $this->ci_call_without_php_errors(function () use ($missing)
		{
			return $missing->initialize(array(
				'source_image' => NULL,
				'wm_font_color' => NULL,
				'wm_shadow_color' => NULL
			));
		});
		$this->assertFalse($result);
		$this->assertSame(array('imglib_source_image_required'), $missing->error_msg);

		$color_img = new CI_Image_lib();
		$color_ok = $this->ci_call_without_php_errors(function () use ($color_img, $gif)
		{
			return $color_img->initialize(array(
				'source_image' => $gif,
				'wm_font_color' => NULL,
				'wm_shadow_color' => NULL
			));
		});
		$this->assertTrue($color_ok);
		$this->assertSame('#ffffff', $this->_get_property($color_img, 'wm_font_color'));
		$this->assertSame('', $this->_get_property($color_img, 'wm_shadow_color'));

		$library_img = new CI_Image_lib();
		$library_ok = $this->ci_call_without_php_errors(function () use ($library_img, $gif)
		{
			return $library_img->initialize(array(
				'source_image' => $gif,
				'image_library' => NULL
			));
		});
		$this->assertTrue($library_ok);
		$this->assertSame('', $library_img->image_library);

		$props_img = new CI_Image_lib();
		$props_img->full_src_path = NULL;
		$props_img->error_msg = array();
		$invalid = $this->ci_call_without_php_errors(function () use ($props_img)
		{
			return $props_img->get_image_properties(NULL);
		});
		$this->assertFalse($invalid);
		$this->assertSame(array('imglib_invalid_path'), $props_img->error_msg);

		$props_img->full_src_path = $gif;
		$props_img->error_msg = array();
		$valid = $this->ci_call_without_php_errors(function () use ($props_img)
		{
			return $props_img->get_image_properties(NULL);
		});
		$this->assertTrue($valid);
		$this->assertSame(1, $props_img->orig_width);

		$img = new CI_Image_lib();
		$exploded = $this->ci_call_without_php_errors(function () use ($img)
		{
			return array($img->explode_name(NULL), $img->explode_name(123));
		});
		$this->assertSame(array('ext' => FALSE, 'name' => ''), $exploded[0]);
		$this->assertSame(array('ext' => FALSE, 'name' => '123'), $exploded[1]);
	}
}
