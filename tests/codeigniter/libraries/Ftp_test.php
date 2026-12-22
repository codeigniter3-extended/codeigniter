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
}
