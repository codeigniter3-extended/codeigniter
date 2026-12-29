<?php

class_exists('CI_FTP', FALSE) OR require_once SYSTEM_PATH.'libraries/Ftp.php';

class Ftp_test_Lang {

	public $loaded = array();
	public $lines = array(
		'ftp_no_connection' => 'FTP no connection',
		'ftp_no_source_file' => 'FTP missing source file'
	);

	public function load($file)
	{
		$this->loaded[] = $file;
		return $this;
	}

	public function line($line)
	{
		return isset($this->lines[$line]) ? $this->lines[$line] : $line;
	}
}

class Ftp_test_Ftp extends CI_FTP {

	public function set_conn_id($conn_id)
	{
		$this->conn_id = $conn_id;
	}

	public function is_conn()
	{
		return $this->_is_conn();
	}

	public function getext($filename)
	{
		return $this->_getext($filename);
	}

	public function settype($ext)
	{
		return $this->_settype($ext);
	}

	public function error($line)
	{
		return $this->_error($line);
	}
}

class Ftp_test extends CI_TestCase {

	protected $ftp;
	protected $lang;

	public function set_up()
	{
		$this->lang = new Ftp_test_Lang();
		$this->ci_instance_var('lang', $this->lang);
		$this->ftp = new Ftp_test_Ftp();
		$this->ftp->set_conn_id(FALSE);
	}

	// --------------------------------------------------------------------

	public function test_constructor_defaults_and_initialize()
	{
		$ftp = new Ftp_test_Ftp();

		$this->assertSame('', $ftp->hostname);
		$this->assertSame('', $ftp->username);
		$this->assertSame('', $ftp->password);
		$this->assertSame(21, $ftp->port);
		$this->assertTrue($ftp->passive);
		$this->assertFalse($ftp->debug);

		$ftp = new Ftp_test_Ftp(array(
			'hostname' => 'ftp://ftp.example.com',
			'username' => 'user',
			'password' => 'secret',
			'port' => 2121,
			'passive' => FALSE,
			'debug' => TRUE,
			'unknown' => 'ignored'
		));

		$this->assertSame('ftp.example.com', $ftp->hostname);
		$this->assertSame('user', $ftp->username);
		$this->assertSame('secret', $ftp->password);
		$this->assertSame(2121, $ftp->port);
		$this->assertFalse($ftp->passive);
		$this->assertTrue($ftp->debug);
		$this->assertFalse(property_exists($ftp, 'unknown'));

		$ftp->initialize(array(
			'hostname' => 'sftp://sftp.example.com',
			'port' => 990,
			'unknown' => 'ignored'
		));

		$this->assertSame('sftp.example.com', $ftp->hostname);
		$this->assertSame(990, $ftp->port);
		$this->assertSame('user', $ftp->username);
		$this->assertFalse(property_exists($ftp, 'unknown'));
	}

	// --------------------------------------------------------------------

	public function test_non_array_initialize_and_null_hostname_are_handled_without_php_errors()
	{
		$ftp = new Ftp_test_Ftp(array('hostname' => 'ftp://ftp.example.com', 'username' => 'user'));

		$this->ci_call_without_php_errors(function () use ($ftp)
		{
			$ftp->initialize('not-an-array');
			$ftp->initialize(NULL);
		});

		$this->assertSame('ftp.example.com', $ftp->hostname);
		$this->assertSame('user', $ftp->username);

		$null_host = $this->ci_call_without_php_errors(function ()
		{
			return new Ftp_test_Ftp(array('hostname' => NULL));
		});
		$this->assertSame('', $null_host->hostname);

		$numeric_host = $this->ci_call_without_php_errors(function ()
		{
			return new Ftp_test_Ftp(array('hostname' => 123));
		});
		$this->assertSame('123', $numeric_host->hostname);
	}

	// --------------------------------------------------------------------

	public function test_getext()
	{
		$this->assertSame('txt', $this->ftp->getext('README'));
		$this->assertSame('txt', $this->ftp->getext('file.txt'));
		$this->assertSame('gz', $this->ftp->getext('archive.tar.gz'));
		$this->assertSame('htaccess', $this->ftp->getext('.htaccess'));
		$trailing = $this->ftp->getext('trailing.');
		$this->assertTrue($trailing === '' OR $trailing === FALSE);
	}

	// --------------------------------------------------------------------

	public function test_settype()
	{
		$ascii = array('txt', 'text', 'php', 'phps', 'php4', 'js', 'css', 'htm', 'html', 'phtml', 'shtml', 'log', 'xml');

		foreach ($ascii as $ext)
		{
			$this->assertSame('ascii', $this->ftp->settype($ext));
		}

		$this->assertSame('binary', $this->ftp->settype('jpg'));
		$this->assertSame('binary', $this->ftp->settype('zip'));
		$this->assertSame('binary', $this->ftp->settype('TXT'));
	}

	// --------------------------------------------------------------------

	public function test_fresh_instance_is_not_connected()
	{
		$ftp = new Ftp_test_Ftp();

		$this->assertFalse($ftp->is_conn());
		$this->assertFalse($ftp->changedir('/public_html'));
		$this->assertFalse($ftp->close());
		$this->assertSame(array(), $this->lang->loaded);

		$ftp->debug = TRUE;
		$this->setExpectedException('RuntimeException', 'FTP no connection');
		$ftp->is_conn();
	}

	// --------------------------------------------------------------------

	public function test_is_conn_calls_error_when_debugging()
	{
		$this->assertFalse($this->ftp->is_conn());
		$this->assertSame(array(), $this->lang->loaded);

		$this->ftp->set_conn_id(TRUE);
		$this->assertTrue($this->ftp->is_conn());

		$this->ftp->set_conn_id(FALSE);
		$this->ftp->debug = TRUE;

		$this->setExpectedException('RuntimeException', 'FTP no connection');
		$this->ftp->is_conn();
	}

	// --------------------------------------------------------------------

	public function test_disconnected_operations_return_false_without_calling_ftp()
	{
		$this->assertFalse($this->ftp->changedir('/public_html'));
		$this->assertFalse($this->ftp->mkdir('/public_html'));
		$this->assertFalse($this->ftp->mkdir(''));
		$this->assertFalse($this->ftp->upload('/tmp/source', '/public_html/source'));
		$this->assertFalse($this->ftp->download('/public_html/source', '/tmp/dest'));
		$this->assertFalse($this->ftp->rename('/old', '/new'));
		$this->assertFalse($this->ftp->move('/old', '/new'));
		$this->assertFalse($this->ftp->delete_file('/file'));
		$this->assertFalse($this->ftp->delete_dir('/dir'));
		$this->assertFalse($this->ftp->chmod('/file', 0644));
		$this->assertFalse($this->ftp->list_files('.'));
		$this->assertFalse($this->ftp->mirror('/tmp', '/remote'));
		$this->assertFalse($this->ftp->close());
		$this->assertSame(array(), $this->lang->loaded);
	}

	// --------------------------------------------------------------------

	public function test_upload_missing_local_file_errors_even_with_connection()
	{
		$this->ftp->set_conn_id(TRUE);
		$missing = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_ftp_missing_'.uniqid('', TRUE);

		$this->setExpectedException('RuntimeException', 'FTP missing source file');
		$this->ftp->upload($missing, '/remote/file.txt');
	}

	// --------------------------------------------------------------------

	public function test_mkdir_rejects_empty_path_with_connection()
	{
		$this->ftp->set_conn_id(TRUE);
		$this->assertFalse($this->ftp->mkdir(''));
	}

	// --------------------------------------------------------------------

	public function test_error_helper_loads_language()
	{
		$this->setExpectedException('RuntimeException', 'FTP no connection');
		$this->ftp->error('ftp_no_connection');
	}

	// --------------------------------------------------------------------

	public function test_fake_client_operations_and_errors()
	{
		if (extension_loaded('ftp'))
		{
			$this->markTestSkipped('FTP extension is loaded; cannot stub ftp_* functions.');
		}

		$script = str_replace('__PROJECT_BASE__', var_export(PROJECT_BASE, TRUE), <<<'PHP'
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', __PROJECT_BASE__.'system/');
function log_message($level, $message) { return TRUE; }
function show_error($message, $status_code = 500, $heading = 'An Error Was Encountered')
{
	throw new Exception($message);
}
class Ftp_cli_Lang {
	public $loaded = array();
	public function load($file) { $this->loaded[] = $file; return $this; }
	public function line($line) { return $line; }
}
function &get_instance()
{
	static $ci;
	if ( ! is_object($ci))
	{
		$ci = new stdClass();
		$ci->lang = new Ftp_cli_Lang();
	}
	return $ci;
}
if ( ! defined('FTP_ASCII')) define('FTP_ASCII', 1);
if ( ! defined('FTP_BINARY')) define('FTP_BINARY', 2);
$GLOBALS['ftp_calls'] = array();
$GLOBALS['ftp_beh'] = array();
function ftp_connect($host, $port)
{
	$GLOBALS['ftp_calls'][] = array('connect', $host, $port);
	return isset($GLOBALS['ftp_beh']['connect']) ? $GLOBALS['ftp_beh']['connect'] : 'CONN';
}
function ftp_login($conn, $user, $pass)
{
	$GLOBALS['ftp_calls'][] = array('login', $conn, $user, $pass);
	return isset($GLOBALS['ftp_beh']['login']) ? $GLOBALS['ftp_beh']['login'] : TRUE;
}
function ftp_pasv($conn, $passive)
{
	$GLOBALS['ftp_calls'][] = array('pasv', $conn, $passive);
	return TRUE;
}
function ftp_chdir($conn, $path)
{
	$GLOBALS['ftp_calls'][] = array('chdir', $path);
	if (isset($GLOBALS['ftp_beh']['chdir'][$path]))
	{
		if (is_array($GLOBALS['ftp_beh']['chdir'][$path]))
		{
			return array_shift($GLOBALS['ftp_beh']['chdir'][$path]);
		}
		return $GLOBALS['ftp_beh']['chdir'][$path];
	}
	return TRUE;
}
function ftp_mkdir($conn, $path)
{
	$GLOBALS['ftp_calls'][] = array('mkdir', $path);
	if (isset($GLOBALS['ftp_beh']['mkdir'][$path])) return $GLOBALS['ftp_beh']['mkdir'][$path];
	return TRUE;
}
function ftp_put($conn, $remote, $local, $mode)
{
	$GLOBALS['ftp_calls'][] = array('put', $remote, basename($local), $mode);
	if (isset($GLOBALS['ftp_beh']['put'][$remote])) return $GLOBALS['ftp_beh']['put'][$remote];
	return TRUE;
}
function ftp_get($conn, $local, $remote, $mode)
{
	$GLOBALS['ftp_calls'][] = array('get', basename($local), $remote, $mode);
	if (isset($GLOBALS['ftp_beh']['get'][$remote])) return $GLOBALS['ftp_beh']['get'][$remote];
	return TRUE;
}
function ftp_rename($conn, $old, $new)
{
	$GLOBALS['ftp_calls'][] = array('rename', $old, $new);
	if (isset($GLOBALS['ftp_beh']['rename'][$old])) return $GLOBALS['ftp_beh']['rename'][$old];
	return TRUE;
}
function ftp_delete($conn, $path)
{
	$GLOBALS['ftp_calls'][] = array('delete', $path);
	if (isset($GLOBALS['ftp_beh']['delete'][$path])) return $GLOBALS['ftp_beh']['delete'][$path];
	return TRUE;
}
function ftp_rmdir($conn, $path)
{
	$GLOBALS['ftp_calls'][] = array('rmdir', $path);
	if (isset($GLOBALS['ftp_beh']['rmdir'][$path])) return $GLOBALS['ftp_beh']['rmdir'][$path];
	return TRUE;
}
function ftp_chmod($conn, $perm, $path)
{
	$GLOBALS['ftp_calls'][] = array('chmod', $path, $perm);
	if (isset($GLOBALS['ftp_beh']['chmod'][$path])) return $GLOBALS['ftp_beh']['chmod'][$path];
	return TRUE;
}
function ftp_nlist($conn, $path)
{
	$GLOBALS['ftp_calls'][] = array('nlist', $path);
	if (isset($GLOBALS['ftp_beh']['nlist'][$path])) return $GLOBALS['ftp_beh']['nlist'][$path];
	return isset($GLOBALS['ftp_beh']['nlist']) ? $GLOBALS['ftp_beh']['nlist'] : array();
}
function ftp_close($conn)
{
	$GLOBALS['ftp_calls'][] = array('close', $conn);
	return isset($GLOBALS['ftp_beh']['close']) ? $GLOBALS['ftp_beh']['close'] : TRUE;
}
require BASEPATH.'libraries/Ftp.php';
$results = array();
function caught_error($callback) {
	// callbacks are not used; errors are caught inline below
	return '';
}

$GLOBALS['ftp_beh'] = array('connect' => FALSE);
$fail = new CI_FTP(array('hostname' => 'ftp.example.com', 'port' => 21, 'debug' => FALSE));
$results['connect_fail'] = $fail->connect();

$GLOBALS['ftp_beh'] = array('login' => FALSE);
$results['login_fail'] = $fail->connect();

$GLOBALS['ftp_beh'] = array('connect' => FALSE);
$err = new CI_FTP(array('hostname' => 'ftp.example.com', 'debug' => TRUE));
$results['connect_debug'] = '';
try { $err->connect(); } catch (Exception $e) { $results['connect_debug'] = $e->getMessage(); }
$GLOBALS['ftp_beh'] = array('login' => FALSE);
$results['login_debug'] = '';
try { $err->connect(); } catch (Exception $e) { $results['login_debug'] = $e->getMessage(); }

$GLOBALS['ftp_beh'] = array();
$GLOBALS['ftp_calls'] = array();
$ftp = new CI_FTP(array(
	'hostname' => 'ftp://ftp.example.com',
	'username' => 'user',
	'password' => 'pass',
	'port' => 2121,
	'passive' => TRUE,
	'debug' => FALSE
));
$results['connect_success'] = $ftp->connect(array('hostname' => 'sftp://newhost', 'port' => 2021));
$results['connect_success_calls'] = $GLOBALS['ftp_calls'];

$ftp->initialize('not-an-array');
$results['hostname_after_nonarray_initialize'] = $ftp->hostname;
$GLOBALS['ftp_calls'] = array();
$results['connect_nonarray'] = $ftp->connect('not-an-array');
$results['connect_nonarray_calls'] = $GLOBALS['ftp_calls'];
$GLOBALS['ftp_calls'] = array();
$results['connect_null'] = $ftp->connect(NULL);
$results['connect_null_calls'] = $GLOBALS['ftp_calls'];

$nil_host = new CI_FTP(array('hostname' => NULL, 'username' => 'u', 'password' => 'p', 'debug' => FALSE));
$GLOBALS['ftp_calls'] = array();
$results['connect_null_hostname'] = $nil_host->connect();
$results['connect_null_hostname_calls'] = $GLOBALS['ftp_calls'];

$GLOBALS['ftp_beh'] = array();
$GLOBALS['ftp_calls'] = array();
$passive_false = new CI_FTP(array('hostname' => 'host', 'passive' => FALSE));
$passive_false->connect();
$results['passive_false_calls'] = $GLOBALS['ftp_calls'];

$GLOBALS['ftp_beh'] = array('chdir' => array('/fail' => FALSE));
$results['changedir_ok'] = $ftp->changedir('/ok');
$results['changedir_fail'] = $ftp->changedir('/fail');
$results['changedir_suppressed'] = $ftp->changedir('/fail', TRUE);
$ftp_debug = new CI_FTP(array('hostname' => 'host', 'debug' => TRUE));
$ftp_debug->connect();
$results['changedir_debug'] = '';
try { $ftp_debug->changedir('/fail'); } catch (Exception $e) { $results['changedir_debug'] = $e->getMessage(); }

$GLOBALS['ftp_beh'] = array('mkdir' => array('/bad' => FALSE), 'chmod' => array('/badperm' => FALSE));
$GLOBALS['ftp_calls'] = array();
$results['mkdir_ok'] = $ftp->mkdir('/newdir', 0755);
$results['mkdir_calls'] = $GLOBALS['ftp_calls'];
$results['mkdir_fail'] = $ftp->mkdir('/bad');
$GLOBALS['ftp_beh']['chmod'] = array('/nochmod' => FALSE);
$results['chmod_fail'] = $ftp->chmod('/nochmod', 0644);
$results['chmod_ok'] = $ftp->chmod('/yes', 0644);
$GLOBALS['ftp_beh']['mkdir'] = array('/bad' => FALSE);
$results['mkdir_debug'] = '';
try { $ftp_debug->mkdir('/bad'); } catch (Exception $e) { $results['mkdir_debug'] = $e->getMessage(); }
$results['chmod_debug'] = '';
try { $ftp_debug->chmod('/nochmod', 0644); } catch (Exception $e) { $results['chmod_debug'] = $e->getMessage(); }

$base = tempnam(sys_get_temp_dir(), 'ci_ftp_src_');
$local_txt = $base.'.txt';
$local_jpg = $base.'.jpg';
rename($base, $local_txt);
file_put_contents($local_txt, 'text data');
file_put_contents($local_jpg, 'binary data');
$GLOBALS['ftp_beh'] = array();
$GLOBALS['ftp_calls'] = array();
$results['upload_txt'] = $ftp->upload($local_txt, '/remote/a.txt', 'auto', 0640);
$results['upload_txt_calls'] = $GLOBALS['ftp_calls'];
$GLOBALS['ftp_calls'] = array();
$results['upload_jpg'] = $ftp->upload($local_jpg, '/remote/a.jpg');
$results['upload_jpg_calls'] = $GLOBALS['ftp_calls'];
$GLOBALS['ftp_calls'] = array();
$results['upload_ascii'] = $ftp->upload($local_jpg, '/remote/b.txt', 'ascii');
$results['upload_binary'] = $ftp->upload($local_txt, '/remote/c.jpg', 'binary');
$results['upload_mode_calls'] = $GLOBALS['ftp_calls'];
$GLOBALS['ftp_beh'] = array('put' => array('/fail.txt' => FALSE));
$results['upload_fail'] = $ftp->upload($local_txt, '/fail.txt');
$results['upload_debug'] = '';
try { $ftp_debug->upload($local_txt, '/fail.txt'); } catch (Exception $e) { $results['upload_debug'] = $e->getMessage(); }
$results['upload_missing'] = '';
try { $ftp->upload($local_txt.'.missing', '/remote/x.txt'); } catch (Exception $e) { $results['upload_missing'] = $e->getMessage(); }

$GLOBALS['ftp_beh'] = array();
$GLOBALS['ftp_calls'] = array();
$results['download_txt'] = $ftp->download('/remote/a.txt', '/tmp/out');
$results['download_jpg'] = $ftp->download('/remote/a.jpg', '/tmp/out', 'binary');
$results['download_calls'] = $GLOBALS['ftp_calls'];
$GLOBALS['ftp_beh'] = array('get' => array('/fail.txt' => FALSE));
$results['download_fail'] = $ftp->download('/fail.txt', '/tmp/out');
$results['download_debug'] = '';
try { $ftp_debug->download('/fail.txt', '/tmp/out'); } catch (Exception $e) { $results['download_debug'] = $e->getMessage(); }

$GLOBALS['ftp_beh'] = array();
$results['rename_ok'] = $ftp->rename('/old', '/new');
$results['move_ok'] = $ftp->move('/old2', '/new2');
$GLOBALS['ftp_beh'] = array('rename' => array('/fail' => FALSE));
$results['rename_fail'] = $ftp->rename('/fail', '/new');
$results['move_fail'] = $ftp->move('/fail', '/new');
$results['rename_debug'] = '';
try { $ftp_debug->rename('/fail', '/new'); } catch (Exception $e) { $results['rename_debug'] = $e->getMessage(); }
$results['move_debug'] = '';
try { $ftp_debug->move('/fail', '/new'); } catch (Exception $e) { $results['move_debug'] = $e->getMessage(); }

$GLOBALS['ftp_beh'] = array();
$results['delete_file_ok'] = $ftp->delete_file('/file');
$GLOBALS['ftp_beh'] = array('delete' => array('/fail' => FALSE));
$results['delete_file_fail'] = $ftp->delete_file('/fail');
$results['delete_file_debug'] = '';
try { $ftp_debug->delete_file('/fail'); } catch (Exception $e) { $results['delete_file_debug'] = $e->getMessage(); }

$GLOBALS['ftp_beh'] = array(
	'nlist' => array(
		'/dir/' => array('/dir/.', '/dir/..', 'file.txt', 'subdir'),
		'/dir/subdir/' => array('/dir/subdir/.', '/dir/subdir/..', 'nested.txt')
	),
	'delete' => array('subdir' => FALSE)
);
$GLOBALS['ftp_calls'] = array();
$results['delete_dir_ok'] = $ftp->delete_dir('/dir');
$results['delete_dir_calls'] = $GLOBALS['ftp_calls'];
$GLOBALS['ftp_beh'] = array(
	'nlist' => array('/emptydir/' => array()),
	'rmdir' => array('/emptydir/' => FALSE)
);
$results['delete_dir_fail'] = $ftp->delete_dir('/emptydir');
$results['delete_dir_debug'] = '';
try { $ftp_debug->delete_dir('/emptydir'); } catch (Exception $e) { $results['delete_dir_debug'] = $e->getMessage(); }

$GLOBALS['ftp_beh'] = array('nlist' => array('.', '/pub' => array('one', 'two')));
$results['list_files'] = $ftp->list_files('/pub');

$mirror = tempnam(sys_get_temp_dir(), 'ci_ftp_mirror_');
unlink($mirror);
mkdir($mirror);
mkdir($mirror.'/sub');
file_put_contents($mirror.'/a.txt', 'A');
file_put_contents($mirror.'/sub/b.jpg', 'B');
file_put_contents($mirror.'/.hidden', 'H');
$GLOBALS['ftp_beh'] = array('chdir' => array('/remote/' => array(FALSE, TRUE), '/remote/sub/' => TRUE));
$GLOBALS['ftp_calls'] = array();
$results['mirror_ok'] = $ftp->mirror($mirror.'/', '/remote/');
$results['mirror_calls'] = $GLOBALS['ftp_calls'];
$results['mirror_missing'] = $ftp->mirror($mirror.'/nope/', '/remote/');
$GLOBALS['ftp_beh'] = array(
	'chdir' => array('/blocked/' => FALSE),
	'mkdir' => array('/blocked/' => FALSE)
);
$results['mirror_fail'] = $ftp->mirror($mirror.'/', '/blocked/');

$GLOBALS['ftp_beh'] = array();
$results['close_ok'] = $ftp->close();
$GLOBALS['ftp_beh'] = array('close' => FALSE);
$results['close_fail'] = $ftp->close();

$ci =& get_instance();
$results['lang_loaded'] = $ci->lang->loaded;

unlink($local_txt);
unlink($local_jpg);
unlink($mirror.'/.hidden');
unlink($mirror.'/a.txt');
unlink($mirror.'/sub/b.jpg');
rmdir($mirror.'/sub');
rmdir($mirror);

echo json_encode($results);
PHP
);

		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);

		$this->assertFalse($data['connect_fail']);
		$this->assertFalse($data['login_fail']);
		$this->assertSame('ftp_unable_to_connect', $data['connect_debug']);
		$this->assertSame('ftp_unable_to_login', $data['login_debug']);
		$this->assertTrue($data['connect_success']);
		$this->assertSame(array(
			array('connect', 'newhost', 2021),
			array('login', 'CONN', 'user', 'pass'),
			array('pasv', 'CONN', TRUE)
		), $data['connect_success_calls']);
		$this->assertSame('newhost', $data['hostname_after_nonarray_initialize']);
		$this->assertTrue($data['connect_nonarray']);
		$this->assertSame($data['connect_success_calls'], $data['connect_nonarray_calls']);
		$this->assertTrue($data['connect_null']);
		$this->assertSame($data['connect_success_calls'], $data['connect_null_calls']);
		$this->assertTrue($data['connect_null_hostname']);
		$this->assertSame(array(
			array('connect', '', 21),
			array('login', 'CONN', 'u', 'p'),
			array('pasv', 'CONN', TRUE)
		), $data['connect_null_hostname_calls']);
		$this->assertSame(array(
			array('connect', 'host', 21),
			array('login', 'CONN', '', '')
		), $data['passive_false_calls']);
		$this->assertTrue($data['changedir_ok']);
		$this->assertFalse($data['changedir_fail']);
		$this->assertFalse($data['changedir_suppressed']);
		$this->assertSame('ftp_unable_to_changedir', $data['changedir_debug']);
		$this->assertTrue($data['mkdir_ok']);
		$this->assertSame(array(array('mkdir', '/newdir'), array('chmod', '/newdir', 0755)), $data['mkdir_calls']);
		$this->assertFalse($data['mkdir_fail']);
		$this->assertFalse($data['chmod_fail']);
		$this->assertTrue($data['chmod_ok']);
		$this->assertSame('ftp_unable_to_mkdir', $data['mkdir_debug']);
		$this->assertSame('ftp_unable_to_chmod', $data['chmod_debug']);
		$this->assertTrue($data['upload_txt']);
		$this->assertSame(array(
			array('put', '/remote/a.txt', basename($data['upload_txt_calls'][0][2]), 1),
			array('chmod', '/remote/a.txt', 0640)
		), $data['upload_txt_calls']);
		$this->assertTrue($data['upload_jpg']);
		$this->assertSame(2, $data['upload_jpg_calls'][0][3]);
		$this->assertTrue($data['upload_ascii']);
		$this->assertTrue($data['upload_binary']);
		$this->assertSame(1, $data['upload_mode_calls'][0][3]);
		$this->assertSame(2, $data['upload_mode_calls'][1][3]);
		$this->assertFalse($data['upload_fail']);
		$this->assertSame('ftp_unable_to_upload', $data['upload_debug']);
		$this->assertSame('ftp_no_source_file', $data['upload_missing']);
		$this->assertTrue($data['download_txt']);
		$this->assertTrue($data['download_jpg']);
		$this->assertSame(1, $data['download_calls'][0][3]);
		$this->assertSame(2, $data['download_calls'][1][3]);
		$this->assertFalse($data['download_fail']);
		$this->assertSame('ftp_unable_to_download', $data['download_debug']);
		$this->assertTrue($data['rename_ok']);
		$this->assertTrue($data['move_ok']);
		$this->assertFalse($data['rename_fail']);
		$this->assertFalse($data['move_fail']);
		$this->assertSame('ftp_unable_to_rename', $data['rename_debug']);
		$this->assertSame('ftp_unable_to_move', $data['move_debug']);
		$this->assertTrue($data['delete_file_ok']);
		$this->assertFalse($data['delete_file_fail']);
		$this->assertSame('ftp_unable_to_delete', $data['delete_file_debug']);
		$this->assertTrue($data['delete_dir_ok']);
		$delete_calls = array();
		foreach ($data['delete_dir_calls'] as $call)
		{
			if ($call[0] === 'delete' OR $call[0] === 'rmdir')
			{
				$delete_calls[] = $call;
			}
		}
		$this->assertSame(array(
			array('delete', 'file.txt'),
			array('delete', 'subdir'),
			array('delete', 'nested.txt'),
			array('rmdir', '/dir/subdir/'),
			array('rmdir', '/dir/')
		), $delete_calls);
		$this->assertFalse($data['delete_dir_fail']);
		$this->assertSame('ftp_unable_to_delete', $data['delete_dir_debug']);
		$this->assertSame(array('one', 'two'), $data['list_files']);
		$this->assertTrue($data['mirror_ok']);
		$puts = array();
		$mkdirs = array();
		foreach ($data['mirror_calls'] as $call)
		{
			if ($call[0] === 'put')
			{
				$puts[] = $call;
			}
			elseif ($call[0] === 'mkdir')
			{
				$mkdirs[] = $call;
			}
		}
		$this->assertSame(array(array('mkdir', '/remote/')), $mkdirs);
		$this->assertCount(2, $puts);
		$upload_names = array();
		foreach ($puts as $put)
		{
			$upload_names[$put[1]] = $put[3];
		}
		ksort($upload_names);
		$this->assertSame(array('/remote/a.txt' => 1, '/remote/sub/b.jpg' => 2), $upload_names);
		$this->assertFalse($data['mirror_missing']);
		$this->assertFalse($data['mirror_fail']);
		$this->assertTrue($data['close_ok']);
		$this->assertFalse($data['close_fail']);
		$this->assertGreaterThan(0, count($data['lang_loaded']));
		foreach ($data['lang_loaded'] as $loaded)
		{
			$this->assertSame('ftp', $loaded);
		}
	}
}
