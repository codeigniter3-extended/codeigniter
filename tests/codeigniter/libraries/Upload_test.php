<?php

class Upload_test extends CI_TestCase {

	protected $original_files;
	protected $upload;

	public function set_up()
	{
		$ci = $this->ci_instance();
		$ci->upload = new CI_Upload();
		$ci->security = new Mock_Core_Security();
		$ci->lang = $this->getMockBuilder('CI_Lang')->setMethods(array('load', 'line'))->getMock();
		$ci->lang->expects($this->any())->method('line')->will($this->returnValue(FALSE));
		$this->upload = $ci->upload;
		$this->original_files = $_FILES;
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		$_FILES = $this->original_files;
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
		if (PHP_VERSION_ID < 80100) { $reflection->setAccessible(TRUE); }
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
error_reporting(E_ALL);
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
$results = array(
	'ok' => $ok,
	'error' => $upload->error_msg,
	'file_name' => $upload->file_name,
	'file_type' => $upload->file_type,
	'file_size' => $upload->file_size,
	'content' => $ok ? file_get_contents($upload->upload_path.$upload->file_name) : NULL
);

$upload2 = new CI_Upload(array(
	'upload_path' => $dir.'/',
	'allowed_types' => 'txt',
	'max_size' => 1024
));
$results['second_ok'] = $upload2->do_upload('userfile');
$results['second_name'] = $upload2->file_name;

$upload3 = new CI_Upload(array(
	'upload_path' => $dir.'/',
	'allowed_types' => 'txt',
	'max_size' => 1024,
	'max_filename_increment' => 2
));
$results['third_ok'] = $upload3->do_upload('userfile');
$results['third_error'] = $upload3->error_msg;

$upload4 = new CI_Upload(array(
	'upload_path' => $dir.'/',
	'allowed_types' => 'txt',
	'max_size' => 1024,
	'file_name' => 'Custom Name.TXT',
	'file_ext_tolower' => TRUE,
	'remove_spaces' => TRUE,
	'max_filename' => 12,
	'xss_clean' => TRUE
));
$results['override_ok'] = $upload4->do_upload('userfile');
$results['override_name'] = $upload4->file_name;

$results['files'] = array_values(array_map('basename', glob($dir.'/*')));
foreach (glob($dir.'/*') as $file)
{
	@unlink($file);
}
echo json_encode($results);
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
		$this->assertTrue($result['second_ok']);
		$this->assertSame('hello1.txt', $result['second_name']);
		$this->assertFalse($result['third_ok']);
		$this->assertSame(array('upload_bad_filename'), $result['third_error']);
		$this->assertTrue($result['override_ok']);
		$this->assertSame('Custom_N.txt', $result['override_name']);
		sort($result['files']);
		$this->assertSame(array('Custom_N.txt', 'hello.txt', 'hello1.txt'), $result['files']);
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
			// file_path, full_path and raw_name are computed by data().
			if (in_array($k, array('file_path', 'full_path', 'raw_name'), TRUE))
			{
				continue;
			}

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

		if (defined('IMAGETYPE_WEBP'))
		{
			$this->upload->file_type = 'image/webp';
			$this->upload->file_temp = realpath(PROJECT_BASE.'tests/mocks/uploads/ci_logo.webp');
			$this->upload->set_image_properties($this->upload->file_temp);

			$this->assertSame(2, $this->upload->image_width);
			$this->assertSame(3, $this->upload->image_height);
			$this->assertSame('webp', $this->upload->image_type);
			$this->assertSame('width="2" height="3"', $this->upload->image_size_str);
		}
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


	// --------------------------------------------------------------------

	public function test_initialize_uses_setters_for_public_properties()
	{
		$upload = new CI_Upload(array(
			'upload_path' => '/tmp',
			'allowed_types' => 'txt|gif',
			'max_size' => '123',
			'max_filename' => '12',
			'max_width' => '200',
			'max_height' => '150',
			'min_width' => '10',
			'min_height' => '20',
			'remove_spaces' => FALSE,
			'file_ext_tolower' => TRUE,
			'_file_name_override' => 'ignored'
		));

		$this->assertSame('/tmp/', $upload->upload_path);
		$this->assertSame(array('txt', 'gif'), $upload->allowed_types);
		$this->assertSame(123, $upload->max_size);
		$this->assertSame(12, $upload->max_filename);
		$this->assertSame(200, $upload->max_width);
		$this->assertSame(150, $upload->max_height);
		$this->assertSame(10, $upload->min_width);
		$this->assertSame(20, $upload->min_height);
		$this->assertFalse($upload->remove_spaces);
		$this->assertTrue($upload->file_ext_tolower);

		$reflection = new ReflectionClass($upload);
		$property = $reflection->getProperty('_file_name_override');
		if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
		$this->assertSame('', $property->getValue($upload));

		$upload->initialize(array(
			'max_size' => '456',
			'allowed_types' => array('jpg'),
			'max_filename' => -5,
			'_file_name_override' => 'ignored',
			'not_a_property' => 'ignored'
		), FALSE);

		$this->assertSame(456, $upload->max_size);
		$this->assertSame(array('jpg'), $upload->allowed_types);
		$this->assertSame(0, $upload->max_filename);
		$this->assertFalse(property_exists($upload, 'not_a_property'));
	}

	// --------------------------------------------------------------------

	public function test_do_upload_reports_all_upload_error_codes()
	{
		$dir = 'uploads';
		$this->ci_vfs_mkdir($dir);
		$path = $this->ci_vfs_path($dir);

		$cases = array(
			UPLOAD_ERR_INI_SIZE => 'upload_file_exceeds_limit',
			UPLOAD_ERR_FORM_SIZE => 'upload_file_exceeds_form_limit',
			UPLOAD_ERR_PARTIAL => 'upload_file_partial',
			UPLOAD_ERR_NO_FILE => 'upload_no_file_selected',
			UPLOAD_ERR_NO_TMP_DIR => 'upload_no_temp_directory',
			UPLOAD_ERR_CANT_WRITE => 'upload_unable_to_write_file',
			UPLOAD_ERR_EXTENSION => 'upload_stopped_by_extension',
			99 => 'upload_no_file_selected'
		);

		foreach ($cases as $code => $expected)
		{
			$_FILES['userfile'] = array(
				'name' => 'hello.txt',
				'type' => 'text/plain',
				'tmp_name' => '/tmp/not-uploaded',
				'error' => $code,
				'size' => 1
			);
			$upload = new CI_Upload(array('upload_path' => $path));
			$upload->error_msg = array();

			$this->assertFalse($upload->do_upload('userfile'));
			$this->assertSame(array($expected), $upload->error_msg);
		}

		$_FILES['userfile'] = array(
			'name' => 'hello.txt',
			'type' => 'text/plain',
			'tmp_name' => '/tmp/not-uploaded',
			'size' => 1
		);
		$upload = new CI_Upload(array('upload_path' => $path));
		$upload->error_msg = array();
		$this->assertFalse($upload->do_upload('userfile'));
		$this->assertSame(array('upload_no_file_selected'), $upload->error_msg);

		$upload = new CI_Upload();
		$upload->upload_path = '';
		$upload->error_msg = array();
		$this->assertFalse($upload->do_upload('userfile'));
		$this->assertSame(array('upload_no_filepath'), $upload->error_msg);
	}

	// --------------------------------------------------------------------

	public function test_do_upload_supports_array_field_notation()
	{
		$dir = 'uploads';
		$this->ci_vfs_mkdir($dir);
		$path = $this->ci_vfs_path($dir);
		$_FILES = array(
			'form' => array(
				'name' => array('file' => 'hello.txt'),
				'type' => array('file' => 'text/plain'),
				'tmp_name' => array('file' => '/tmp/not-uploaded'),
				'error' => array('file' => UPLOAD_ERR_OK),
				'size' => array('file' => 1)
			)
		);

		$upload = new CI_Upload(array('upload_path' => $path));
		$upload->error_msg = array();
		$this->assertFalse($upload->do_upload('form[file]'));
		$this->assertSame(array('upload_no_file_selected'), $upload->error_msg);

		$upload = new CI_Upload(array('upload_path' => $path));
		$upload->error_msg = array();
		$this->assertFalse($upload->do_upload('form[missing]'));
		$this->assertSame(array('upload_no_file_selected'), $upload->error_msg);
	}

	// --------------------------------------------------------------------

	public function test_is_image_normalizes_jpeg_mime_types()
	{
		$mimes = array('image/jpg', 'image/jpe', 'image/pjpeg');
		foreach ($mimes as $mime)
		{
			$this->upload->file_type = $mime;
			$this->assertTrue($this->upload->is_image());
			$this->assertSame('image/jpeg', $this->upload->file_type);
		}

		$this->upload->file_type = 'image/webp';
		$this->assertTrue($this->upload->is_image());

		$this->upload->file_type = 'application/pdf';
		$this->assertFalse($this->upload->is_image());
	}

	// --------------------------------------------------------------------

	public function test_is_allowed_filetype_accepts_configured_webp_mime()
	{
		$mimes =& get_mimes();
		$this->assertArrayHasKey('webp', $mimes);
		$this->assertTrue(in_array('image/webp', (array) $mimes['webp'], TRUE));

		$this->upload->allowed_types = array('webp');
		$this->upload->file_ext = '.webp';
		$this->upload->file_type = 'image/webp';
		$this->upload->file_temp = realpath(PROJECT_BASE.'tests/mocks/uploads/ci_logo.gif');
		$this->assertTrue($this->upload->is_allowed_filetype());
	}

	// --------------------------------------------------------------------

	public function test_is_allowed_filetype_accepts_json_reported_as_text_plain()
	{
		$mimes =& get_mimes();
		$this->assertArrayHasKey('json', $mimes);
		$this->assertTrue(in_array('text/plain', (array) $mimes['json'], TRUE));

		$this->upload->allowed_types = array('json');
		$this->upload->file_ext = '.json';
		$this->upload->file_type = 'application/json';
		$this->assertTrue($this->upload->is_allowed_filetype(FALSE));

		$this->upload->file_type = 'text/plain';
		$this->assertTrue($this->upload->is_allowed_filetype(FALSE));
	}

	// --------------------------------------------------------------------

	public function test_is_allowed_filetype_handles_wildcard_missing_types_and_unknown_mimes()
	{
		$this->upload->allowed_types = '*';
		$this->upload->file_ext = '.anything';
		$this->upload->file_type = 'application/octet-stream';
		$this->assertTrue($this->upload->is_allowed_filetype());

		$this->upload->allowed_types = '';
		$this->upload->error_msg = array();
		$this->assertFalse($this->upload->is_allowed_filetype());
		$this->assertSame(array('upload_no_file_types'), $this->upload->error_msg);

		$this->upload->allowed_types = 'txt';
		$this->upload->error_msg = array();
		$this->assertFalse($this->upload->is_allowed_filetype());
		$this->assertSame(array('upload_no_file_types'), $this->upload->error_msg);

		$this->upload->allowed_types = array('foo');
		$this->upload->file_ext = '.foo';
		$this->upload->file_type = 'text/plain';
		$this->upload->error_msg = array();
		$this->assertFalse($this->upload->is_allowed_filetype());
		$this->assertSame(array(), $this->upload->error_msg);

		$this->ci_vfs_create('fake.jpg', 'not an image', $this->ci_vfs_root, 'uploads');
		$bad_image = $this->ci_vfs_path('fake.jpg', 'uploads');
		$this->upload->allowed_types = array('jpg');
		$this->upload->file_ext = '.jpg';
		$this->upload->file_type = 'image/jpeg';
		$this->upload->file_temp = $bad_image;
		$this->assertFalse($this->upload->is_allowed_filetype());
		$this->upload->allowed_types = array('gif');
		$this->upload->file_ext = '.gif';
		$this->upload->file_type = 'text/plain';
		$this->upload->file_temp = realpath(PROJECT_BASE.'tests/mocks/uploads/ci_logo.gif');
		$this->assertFalse($this->upload->is_allowed_filetype());
		$this->assertTrue($this->upload->is_allowed_filetype(TRUE));
	}

	// --------------------------------------------------------------------

	public function test_is_allowed_dimensions_checks_minimums()
	{
		$this->upload->file_type = 'image/gif';
		$this->upload->file_temp = realpath(PROJECT_BASE.'tests/mocks/uploads/ci_logo.gif');

		$this->upload->min_width = 171;
		$this->assertFalse($this->upload->is_allowed_dimensions());

		$this->upload->min_width = 170;
		$this->upload->min_height = 74;
		$this->assertFalse($this->upload->is_allowed_dimensions());

		$this->upload->min_height = 73;
		$this->assertTrue($this->upload->is_allowed_dimensions());
	}

	// --------------------------------------------------------------------

	public function test_is_allowed_dimensions_rejects_unreadable_image_data_without_php_errors()
	{
		$this->ci_vfs_create('corrupt.jpg', 'not an image', $this->ci_vfs_root, 'uploads');
		$this->upload->file_type = 'image/jpeg';
		$this->upload->file_ext = '.jpg';
		$this->upload->file_temp = $this->ci_vfs_path('corrupt.jpg', 'uploads');
		$this->upload->max_width = 100;
		$this->upload->max_height = 100;
		$this->upload->min_width = 10;
		$this->upload->min_height = 10;

		$this->assertFalse(
			$this->ci_call_without_php_errors(array($this->upload, 'is_allowed_dimensions'))
		);

		$this->upload->max_width = 0;
		$this->upload->max_height = 0;
		$this->upload->min_width = 0;
		$this->upload->min_height = 0;
		$this->assertFalse(
			$this->ci_call_without_php_errors(array($this->upload, 'is_allowed_dimensions'))
		);
	}

	// --------------------------------------------------------------------

	public function test_validate_upload_path_rejects_missing_and_unwritable_directories()
	{
		$missing = '/nonexistent/'.uniqid('ci_upload_', TRUE);
		$this->upload->upload_path = $missing;
		$this->upload->error_msg = array();
		$this->assertFalse($this->upload->validate_upload_path());
		$this->assertSame(array('upload_no_filepath'), $this->upload->error_msg);

		if (DIRECTORY_SEPARATOR === '/' && is_dir('/sys') && ! is_really_writable('/sys'))
		{
			$this->upload->upload_path = '/sys';
			$this->upload->error_msg = array();
			$this->assertFalse($this->upload->validate_upload_path());
			$this->assertSame(array('upload_not_writable'), $this->upload->error_msg);
		}
	}

	// --------------------------------------------------------------------

	public function test_set_filename_encrypt_overwrite_and_increment_limit()
	{
		$this->ci_vfs_create('exists.txt', 'x', $this->ci_vfs_root, 'uploads');
		$this->ci_vfs_create('exists1.txt', 'x', $this->ci_vfs_root, 'uploads');
		$path = $this->ci_vfs_path('uploads/');

		$upload = new CI_Upload();
		$upload->file_ext = '.txt';
		$upload->encrypt_name = TRUE;
		$encrypted = $upload->set_filename($path, 'exists.txt');
		$this->assertSame(1, preg_match('/^[a-f0-9]{32}\.txt$/', $encrypted), $encrypted);

		$upload = new CI_Upload();
		$upload->file_ext = '.txt';
		$upload->overwrite = TRUE;
		$this->assertSame('exists.txt', $upload->set_filename($path, 'exists.txt'));

		$upload = new CI_Upload();
		$upload->file_ext = '.txt';
		$upload->max_filename_increment = 2;
		$upload->error_msg = array();
		$this->assertFalse($upload->set_filename($path, 'exists.txt'));
		$this->assertSame(array('upload_bad_filename'), $upload->error_msg);
	}

	// --------------------------------------------------------------------

	public function test_limit_filename_length_without_extension()
	{
		$this->assertSame('abcde', $this->upload->limit_filename_length('abcdefghij', 5));
		$this->assertSame('abcd.txt', $this->upload->limit_filename_length('abcdefgh.txt', 8));
	}

	// --------------------------------------------------------------------

	public function test_do_xss_clean_handles_memory_units_and_unreadable_files()
	{
		$this->ci_vfs_create('clean.txt', 'Hello world', $this->ci_vfs_root, 'uploads');
		$path = $this->ci_vfs_path('clean.txt', 'uploads');
		$this->upload->file_temp = $path;

		$old_limit = ini_get('memory_limit');
		ini_set('memory_limit', '512M');
		$this->assertTrue($this->upload->do_xss_clean());
		ini_set('memory_limit', '1G');
		$this->assertTrue($this->upload->do_xss_clean());
		ini_set('memory_limit', $old_limit);

		if ( ! in_array('upload-test-unreadable', stream_get_wrappers(), TRUE))
		{
			stream_wrapper_register('upload-test-unreadable', 'Upload_test_Unreadable_Stream');
		}
		$this->upload->file_temp = 'upload-test-unreadable://file.txt';
		$this->assertFalse($this->upload->do_xss_clean());
	}

	// --------------------------------------------------------------------

	public function test_prep_filename_handles_mod_mime_fix_and_wildcards()
	{
		$method = new ReflectionMethod($this->upload, '_prep_filename');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }

		$this->upload->mod_mime_fix = TRUE;
		$this->upload->allowed_types = array('txt');
		$this->assertSame('foo_bar.txt', $method->invoke($this->upload, 'foo.bar.txt'));
		$this->assertSame('README', $method->invoke($this->upload, 'README'));

		$this->upload->mod_mime_fix = FALSE;
		$this->assertSame('foo.bar.txt', $method->invoke($this->upload, 'foo.bar.txt'));

		$this->upload->mod_mime_fix = TRUE;
		$this->upload->allowed_types = '*';
		$this->assertSame('foo.bar.php', $method->invoke($this->upload, 'foo.bar.php'));
	}

	// --------------------------------------------------------------------

	public function test_null_and_non_string_inputs_are_handled_without_php_errors()
	{
		$upload = $this->upload;
		$result = $this->ci_call_without_php_errors(function () use ($upload)
		{
			$upload->set_allowed_types(NULL);
			$null_types = $upload->allowed_types;
			$upload->set_allowed_types(123);
			$int_types = $upload->allowed_types;

			return array(
				'null_types' => $null_types,
				'int_types' => $int_types,
				'ext_null' => $upload->get_extension(NULL),
				'ext_empty' => $upload->get_extension(''),
				'ext_int' => $upload->get_extension(123),
				'limit_null' => $upload->limit_filename_length(NULL, 10),
				'limit_int' => $upload->limit_filename_length(12345, 3)
			);
		});

		$this->assertSame(array(''), $result['null_types']);
		$this->assertSame(array('123'), $result['int_types']);
		$this->assertSame('', $result['ext_null']);
		$this->assertSame('', $result['ext_empty']);
		$this->assertSame('', $result['ext_int']);
		$this->assertSame('', $result['limit_null']);
		$this->assertSame('123', $result['limit_int']);
	}

	// ------------------------------------------------------------------------

	public function test_file_mime_type_handles_empty_shell_output_and_failed_mime_fallback()
	{
		if (DIRECTORY_SEPARATOR === '\\' OR ! function_usable('shell_exec'))
		{
			$this->markTestSkipped('shell_exec() must be available on a Unix-like platform.');
		}

		$dir = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_upload_mime_'.uniqid('', TRUE);
		mkdir($dir, 0777, TRUE);
		$script = $dir.DIRECTORY_SEPARATOR.'file';
		file_put_contents($script, "#!/bin/sh\nexit 0\n");
		chmod($script, 0755);

		$old_path = getenv('PATH');
		putenv('PATH='.$dir.PATH_SEPARATOR.$old_path);

		$upload = $this->upload;
		$method = new ReflectionMethod($upload, '_file_mime_type');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }
		$tmp_file = $dir.DIRECTORY_SEPARATOR.'missing-upload.tmp';
		$exception = NULL;

		try
		{
			$file_type = $this->ci_call_without_php_errors(function () use ($upload, $method, $tmp_file)
			{
				$method->invoke($upload, array(
					'tmp_name' => $tmp_file,
					'type' => 'application/x-ci-upload-test'
				));
				return $upload->file_type;
			});
		}
		catch (Exception $e)
		{
			$exception = $e;
		}

		if ($old_path !== FALSE)
		{
			putenv('PATH='.$old_path);
		}
		else
		{
			putenv('PATH');
		}
		@unlink($script);
		@rmdir($dir);

		if ($exception !== NULL)
		{
			throw $exception;
		}

		$this->assertSame('application/x-ci-upload-test', $file_type);
	}

}

class Upload_test_Unreadable_Stream {

	public $context;

	public function stream_open($path, $mode, $options, &$opened_path)
	{
		return FALSE;
	}

	public function url_stat($path, $flags)
	{
		return array('size' => 4, 'mode' => 0100644);
	}
}
