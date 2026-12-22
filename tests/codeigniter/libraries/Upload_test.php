<?php

class Upload_test extends CI_TestCase {

	public function set_up()
	{
		$ci = $this->ci_instance();
		$ci->upload = new CI_Upload();
		$ci->security = new Mock_Core_Security();
		$ci->lang = $this->getMockBuilder('CI_Lang')->setMethods(array('load', 'line'))->getMock();
		$ci->lang->expects($this->any())->method('line')->will($this->returnValue(FALSE));
		$this->upload = $ci->upload;
	}

	// --------------------------------------------------------------------

	public function test___construct_initialize()
	{
		// via __construct

		$upload = new CI_Upload(
			array(
				'file_name' => 'foo',
				'file_ext_tolower' => TRUE
			)
		);

		$reflection = new ReflectionClass($upload);
		$reflection = $reflection->getProperty('_file_name_override');
		$reflection->setAccessible(TRUE);
		$this->assertEquals('foo', $reflection->getValue($upload));

		$this->assertTrue($upload->file_ext_tolower);

		// reset (defaults to true)

		$upload->initialize(array('file_name' => 'bar'));
		$this->assertEquals('bar', $upload->file_name);
		$this->assertFalse($upload->file_ext_tolower);

		// no reset

		$upload->initialize(array('file_ext_tolower' => TRUE), FALSE);
		$this->assertTrue($upload->file_ext_tolower);
		$this->assertEquals('bar', $upload->file_name);
	}

	// --------------------------------------------------------------------

	public function test_do_upload()
	{
		// No file was selected.
		unset($_FILES['userfile']);
		$this->upload->error_msg = array();
		$this->assertFalse($this->upload->do_upload('userfile'));
		$this->assertSame(array('upload_no_file_selected'), $this->upload->error_msg);

		// The file was not actually uploaded via HTTP.
		$tmp_file = tempnam(sys_get_temp_dir(), 'ci_upload_');
		file_put_contents($tmp_file, 'fake');
		$upload_dir = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_upload_'.uniqid('', TRUE);
		mkdir($upload_dir, 0777, TRUE);
		$_FILES['userfile'] = array(
			'name' => 'hello.txt',
			'type' => 'text/plain',
			'tmp_name' => $tmp_file,
			'error' => UPLOAD_ERR_OK,
			'size' => 4
		);
		$this->upload->error_msg = array();
		$this->upload->set_upload_path($upload_dir);
		$this->assertFalse($this->upload->do_upload('userfile'));
		$this->assertSame(array('upload_no_file_selected'), $this->upload->error_msg);
		unset($_FILES['userfile']);
		@unlink($tmp_file);
		@rmdir($upload_dir);

		// Test a real multipart upload through php-cgi when available.
		$script = <<<'PHP'
error_reporting(E_ALL & ~E_DEPRECATED);
define('BASEPATH', '__PROJECT_BASE__system/');
define('APPPATH', '__PROJECT_BASE__application/');
define('SYSTEM_PATH', BASEPATH);
define('VIEWPATH', APPPATH.'views/');
define('ENVIRONMENT', 'development');
defined('MB_ENABLED') OR define('MB_ENABLED', FALSE);
defined('ICONV_ENABLED') OR define('ICONV_ENABLED', FALSE);
defined('UTF8_ENABLED') OR define('UTF8_ENABLED', FALSE);
function &get_config()
{
	static $config = array('csrf_protection' => FALSE, 'charset' => 'UTF-8');
	return $config;
}
function log_message($level, $message)
{
}
$GLOBALS['CI'] = new stdClass();
function &get_instance()
{
	return $GLOBALS['CI'];
}
class CI_Upload_Test_Lang
{
	public function load($file)
	{
	}

	public function line($line)
	{
		return FALSE;
	}
}
require BASEPATH.'core/Common.php';
require BASEPATH.'core/Security.php';
require BASEPATH.'libraries/Upload.php';
$GLOBALS['CI']->lang = new CI_Upload_Test_Lang();
$GLOBALS['CI']->security = new CI_Security();
$dir = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_upload_cgi_'.uniqid('', TRUE);
mkdir($dir, 0777, TRUE);
$upload = new CI_Upload(array(
	'upload_path' => $dir.'/',
	'allowed_types' => 'txt',
	'max_size' => 1024
));
$ok = $upload->do_upload('userfile');
echo json_encode(array(
	'ok' => $ok,
	'error' => $upload->error_msg,
	'file_name' => $upload->file_name,
	'file_type' => $upload->file_type,
	'file_size' => $upload->file_size,
	'content' => $ok ? file_get_contents($upload->upload_path.$upload->file_name) : NULL
));
if ($ok)
{
	@unlink($upload->upload_path.$upload->file_name);
}
@rmdir($dir);
PHP;
		$script = str_replace('__PROJECT_BASE__', PROJECT_BASE, $script);

		$boundary = '----CodeIgniterTest'.uniqid();
		$content = 'uploaded file content';
		$body = '--'.$boundary."\r\n"
			.'Content-Disposition: form-data; name="userfile"; filename="hello.txt"'."\r\n"
			."Content-Type: text/plain\r\n\r\n"
			.$content."\r\n"
			.'--'.$boundary."--\r\n";

		$response = $this->run_php_cgi($script, array(
			'REQUEST_METHOD' => 'POST',
			'CONTENT_TYPE' => 'multipart/form-data; boundary='.$boundary,
			'CONTENT_LENGTH' => (string) strlen($body)
		), $body);

		if ($response === FALSE)
		{
			return;
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$result = json_decode($response['body'], TRUE);
		$this->assertTrue(is_array($result), $response['body']);
		$this->assertTrue($result['ok'], implode(', ', $result['error']));
		$this->assertSame(array(), $result['error']);
		$this->assertSame('hello.txt', $result['file_name']);
		$this->assertSame('text/plain', $result['file_type']);
		$this->assertSame(round(strlen($content) / 1024, 2), $result['file_size']);
		$this->assertSame($content, $result['content']);
	}

	// --------------------------------------------------------------------

	function test_data()
	{
		$data = array(
				'file_name'		=> 'hello.txt',
				'file_type'		=> 'text/plain',
				'file_path'		=> '/tmp/',
				'full_path'		=> '/tmp/hello.txt',
				'raw_name'		=> 'hello',
				'orig_name'		=> 'hello.txt',
				'client_name'		=> '',
				'file_ext'		=> '.txt',
				'file_size'		=> 100,
				'is_image'		=> FALSE,
				'image_width'		=> '',
				'image_height'		=> '',
				'image_type'		=> '',
				'image_size_str'	=> ''
			);

		$this->upload->set_upload_path('/tmp/');

		foreach ($data as $k => $v)
		{
			$this->upload->{$k}	= $v;
		}

		$this->assertEquals('hello.txt', $this->upload->data('file_name'));
		$this->assertEquals($data, $this->upload->data());
	}

	function test_set_upload_path()
	{
		$this->upload->set_upload_path('/tmp/');
		$this->assertEquals('/tmp/', $this->upload->upload_path);

		$this->upload->set_upload_path('/tmp');
		$this->assertEquals('/tmp/', $this->upload->upload_path);
	}

	function test_set_filename()
	{
		$dir = 'uploads';
		$isnew = 'helloworld.txt';
		$exists = 'hello-world.txt';
		$this->ci_vfs_create($exists, 'Hello world.', $this->ci_app_root, $dir);
		$path = $this->ci_vfs_path($dir.'/', APPPATH);
		$this->upload->file_ext = '.txt';

		$this->assertEquals($isnew, $this->upload->set_filename($path, $isnew));
		$this->assertEquals('hello-world1.txt', $this->upload->set_filename($path, $exists));
	}

	function test_set_max_filesize()
	{
		$this->upload->set_max_filesize(100);
		$this->assertEquals(100, $this->upload->max_size);
	}

	function test_set_max_filename()
	{
		$this->upload->set_max_filename(100);
		$this->assertEquals(100, $this->upload->max_filename);
	}

	function test_set_max_width()
	{
		$this->upload->set_max_width(100);
		$this->assertEquals(100, $this->upload->max_width);
	}

	function test_set_max_height()
	{
		$this->upload->set_max_height(100);
		$this->assertEquals(100, $this->upload->max_height);
	}

	function test_set_allowed_types()
	{
		$this->upload->set_allowed_types('*');
		$this->assertEquals('*', $this->upload->allowed_types);

		$this->upload->set_allowed_types('foo|bar');
		$this->assertEquals(array('foo', 'bar'), $this->upload->allowed_types);
	}

	function test_set_image_properties()
	{
		$this->upload->file_type = 'image/gif';
		$this->upload->file_temp = realpath(PROJECT_BASE.'tests/mocks/uploads/ci_logo.gif');

		$props = array(
			'image_width'	=>	170,
			'image_height'	=>	73,
			'image_type'	=>	'gif',
			'image_size_str'	=>	'width="170" height="73"'
		);

		$this->upload->set_image_properties($this->upload->file_temp);

		$this->assertEquals($props['image_width'], $this->upload->image_width);
		$this->assertEquals($props['image_height'], $this->upload->image_height);
		$this->assertEquals($props['image_type'], $this->upload->image_type);
		$this->assertEquals($props['image_size_str'], $this->upload->image_size_str);
	}

	function test_set_xss_clean()
	{
		$this->upload->set_xss_clean(TRUE);
		$this->assertTrue($this->upload->xss_clean);

		$this->upload->set_xss_clean(FALSE);
		$this->assertFalse($this->upload->xss_clean);
	}

	function test_is_image()
	{
		$this->upload->file_type = 'image/x-png';
		$this->assertTrue($this->upload->is_image());

		$this->upload->file_type = 'text/plain';
		$this->assertFalse($this->upload->is_image());
	}

	function test_is_allowed_filetype()
	{
		$this->upload->allowed_types = array('html', 'gif');

		$this->upload->file_ext = '.txt';
		$this->upload->file_type = 'text/plain';
		$this->assertFalse($this->upload->is_allowed_filetype(FALSE));
		$this->assertFalse($this->upload->is_allowed_filetype(TRUE));

		$this->upload->file_ext = '.html';
		$this->upload->file_type = 'text/html';
		$this->assertTrue($this->upload->is_allowed_filetype(FALSE));
		$this->assertTrue($this->upload->is_allowed_filetype(TRUE));

		$this->upload->file_temp = realpath(PROJECT_BASE.'tests/mocks/uploads/ci_logo.gif');
		$this->upload->file_ext = '.gif';
		$this->upload->file_type = 'image/gif';
		$this->assertTrue($this->upload->is_allowed_filetype());
	}

	function test_is_allowed_filesize()
	{
		$this->upload->max_size = 100;
		$this->upload->file_size = 99;

		$this->assertTrue($this->upload->is_allowed_filesize());

		$this->upload->file_size = 101;
		$this->assertFalse($this->upload->is_allowed_filesize());
	}

	function test_is_allowed_dimensions()
	{
		$this->upload->file_type = 'text/plain';
		$this->assertTrue($this->upload->is_allowed_dimensions());

		$this->upload->file_type = 'image/gif';
		$this->upload->file_temp = realpath(PROJECT_BASE.'tests/mocks/uploads/ci_logo.gif');

		$this->upload->max_width = 10;
		$this->assertFalse($this->upload->is_allowed_dimensions());

		$this->upload->max_width = 170;
		$this->upload->max_height = 10;
		$this->assertFalse($this->upload->is_allowed_dimensions());

		$this->upload->max_height = 73;
		$this->assertTrue($this->upload->is_allowed_dimensions());
	}

	function test_validate_upload_path()
	{
		$this->upload->upload_path = '';
		$this->assertFalse($this->upload->validate_upload_path());

		$dir = 'uploads';
		$this->ci_vfs_mkdir($dir);
		$this->upload->upload_path = $this->ci_vfs_path($dir);
		$this->assertTrue($this->upload->validate_upload_path());
	}

	function test_get_extension()
	{
		$this->assertEquals('.txt', $this->upload->get_extension('hello.txt'));
		$this->assertEquals('.htaccess', $this->upload->get_extension('.htaccess'));
		$this->assertEquals('', $this->upload->get_extension('hello'));
	}

	function test_limit_filename_length()
	{
		$this->assertEquals('hello.txt', $this->upload->limit_filename_length('hello.txt', 10));
		$this->assertEquals('hello.txt', $this->upload->limit_filename_length('hello-world.txt', 9));
	}

	function test_do_xss_clean()
	{
		$dir = 'uploads';
		$file1 = 'file1.txt';
		$file2 = 'file2.txt';
		$file3 = 'file3.txt';
		$this->ci_vfs_create($file1, 'The billy goat was waiting for them.', $this->ci_vfs_root, $dir);
		$this->ci_vfs_create($file2, '', $this->ci_vfs_root, $dir);
		$this->ci_vfs_create($file3, '<script type="text/javascript">alert("Boo! said the billy goat")</script>', $this->ci_vfs_root, $dir);

		$this->upload->file_temp = $this->ci_vfs_path($file1, $dir);
		$this->assertTrue($this->upload->do_xss_clean());

		$this->upload->file_temp = $this->ci_vfs_path($file2, $dir);
		$this->assertFalse($this->upload->do_xss_clean());

		$this->upload->file_temp = $this->ci_vfs_path($file3, $dir);
		$this->assertFalse($this->upload->do_xss_clean());

		$this->upload->file_temp = realpath(PROJECT_BASE.'tests/mocks/uploads/ci_logo.gif');
		$this->assertTrue($this->upload->do_xss_clean());
	}

	function test_set_error()
	{
		$errors = array(
			'An error!'
		);

		$another = 'Another error!';

		$this->upload->set_error($errors);
		$this->assertEquals($errors, $this->upload->error_msg);

		$errors[] = $another;
		$this->upload->set_error($another);
		$this->assertEquals($errors, $this->upload->error_msg);
	}

	function test_display_errors()
	{
		$this->upload->error_msg[] = 'Error test';
		$this->assertEquals('<p>Error test</p>', $this->upload->display_errors());
	}


	function test_set_min_width()
	{
		$this->assertSame($this->upload, $this->upload->set_min_width(100));
		$this->assertSame(100, $this->upload->min_width);

		$this->upload->set_min_width(-10);
		$this->assertSame(0, $this->upload->min_width);

		$this->upload->set_min_width('42');
		$this->assertSame(42, $this->upload->min_width);
	}

	function test_set_min_height()
	{
		$this->assertSame($this->upload, $this->upload->set_min_height(80));
		$this->assertSame(80, $this->upload->min_height);

		$this->upload->set_min_height(-5);
		$this->assertSame(0, $this->upload->min_height);

		$this->upload->set_min_height('12.9');
		$this->assertSame(12, $this->upload->min_height);
	}

}
