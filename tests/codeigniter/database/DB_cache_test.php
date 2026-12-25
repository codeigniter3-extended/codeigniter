<?php

require_once SYSTEM_PATH.'database/DB_cache.php';

class DB_cache_test_Db {

	public $cachedir = '';
	public $cache_off_calls = 0;

	public function cache_off()
	{
		$this->cache_off_calls++;
		return FALSE;
	}
}

class DB_cache_test_Loader {

	public $helpers = array();

	public function helper($name)
	{
		$this->helpers[] = $name;
		require_once SYSTEM_PATH.'helpers/'.$name.'_helper.php';
	}
}

class DB_cache_test_URI {

	public $segments = array();

	public function segment($n)
	{
		return isset($this->segments[$n]) ? $this->segments[$n] : FALSE;
	}
}

class DB_cache_test extends CI_TestCase {

	protected $_base;

	public function set_up()
	{
		$this->helper('file');
		$this->ci_instance_var('load', new DB_cache_test_Loader());
		$this->ci_instance_var('uri', new DB_cache_test_URI());

		$base = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_db_cache_'.uniqid('', TRUE);
		mkdir($base, 0777, TRUE);
		$this->_base = realpath($base);
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		if ( ! empty($this->_base) && is_dir($this->_base))
		{
			delete_files($this->_base, TRUE, FALSE);
			@rmdir($this->_base);
		}
	}

	// --------------------------------------------------------------------

	protected function _new_cache($cachedir = '')
	{
		$db = new DB_cache_test_Db();
		$db->cachedir = $cachedir;
		$cache = new CI_DB_Cache($db);

		return array($cache, $db);
	}

	// --------------------------------------------------------------------

	public function test_constructor_loads_helper_and_normalizes_valid_path()
	{
		list($cache, $db) = $this->_new_cache($this->_base);

		$this->assertInstanceOf('CI_DB_Cache', $cache);
		$this->assertSame($db, $cache->db);
		$this->assertSame($this->ci_instance(), $cache->CI);
		$this->assertSame(array('file'), $this->ci_instance()->load->helpers);
		$this->assertSame(
			rtrim(realpath($this->_base), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR,
			$db->cachedir
		);
		$this->assertSame(0, $db->cache_off_calls);
	}

	// --------------------------------------------------------------------

	public function test_check_path_disabled_missing_file_and_valid_path()
	{
		list($cache, $db) = $this->_new_cache($this->_base);

		$db->cachedir = '';
		$this->assertFalse($cache->check_path());
		$this->assertSame(1, $db->cache_off_calls);

		$missing = $this->_base.DIRECTORY_SEPARATOR.'missing';
		$this->assertFalse($cache->check_path($missing));
		$this->assertSame(2, $db->cache_off_calls);

		$file = $this->_base.DIRECTORY_SEPARATOR.'not_a_dir';
		file_put_contents($file, 'not a directory');
		$this->assertFalse($cache->check_path($file));
		$this->assertSame(3, $db->cache_off_calls);

		$sub = $this->_base.DIRECTORY_SEPARATOR.'cache';
		mkdir($sub);
		$this->assertTrue($cache->check_path($sub));
		$this->assertSame(
			rtrim(realpath($sub), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR,
			$db->cachedir
		);
		$this->assertSame(3, $db->cache_off_calls);
	}

	// --------------------------------------------------------------------

	public function test_write_read_delete_default_segment_cache()
	{
		list($cache, $db) = $this->_new_cache($this->_base);
		$sql = 'SELECT id, name FROM job WHERE id = ?';

		$payload = new stdClass();
		$payload->id = 1;
		$payload->name = 'Developer';

		$this->assertFalse($cache->read($sql));
		$this->assertTrue($cache->write($sql, $payload));

		$file = $db->cachedir.'default+index/'.md5($sql);
		$this->assertTrue(is_file($file));

		$read = $cache->read($sql);
		$this->assertInstanceOf('stdClass', $read);
		$this->assertSame(1, $read->id);
		$this->assertSame('Developer', $read->name);

		$cache->delete();
		$this->assertFalse(is_file($file));
		$this->assertFalse($cache->read($sql));
	}

	// --------------------------------------------------------------------

	public function test_write_read_delete_with_uri_segments()
	{
		$this->ci_instance()->uri->segments = array(1 => 'jobs', 2 => 'view');
		list($cache, $db) = $this->_new_cache($this->_base);

		$first_sql = 'SELECT 1';
		$this->assertTrue($cache->write($first_sql, array('result' => 'view')));
		$view_file = $db->cachedir.'jobs+view/'.md5($first_sql);
		$this->assertTrue(is_file($view_file));
		$this->assertSame(array('result' => 'view'), $cache->read($first_sql));

		$this->ci_instance()->uri->segments = array(1 => 'jobs');
		$second_sql = 'SELECT 2';
		$this->assertTrue($cache->write($second_sql, array('result' => 'index')));
		$index_file = $db->cachedir.'jobs+index/'.md5($second_sql);
		$this->assertTrue(is_file($index_file));
		$this->assertSame(array('result' => 'index'), $cache->read($second_sql));

		$cache->delete('jobs', 'index');
		$this->assertFalse(is_file($index_file));
		$this->assertTrue(is_file($view_file));

		$cache->delete('jobs', 'view');
		$this->assertFalse(is_file($view_file));
	}

	// --------------------------------------------------------------------

	public function test_write_returns_false_when_cache_directory_cannot_be_created()
	{
		list($cache, $db) = $this->_new_cache($this->_base);

		$blocker = $this->_base.DIRECTORY_SEPARATOR.'blocker';
		file_put_contents($blocker, 'not a directory');
		$db->cachedir = $blocker.DIRECTORY_SEPARATOR;

		$this->assertFalse($cache->write('SELECT 1', array('ok' => TRUE)));
	}

	// --------------------------------------------------------------------

	public function test_write_returns_false_when_cache_file_target_is_directory()
	{
		list($cache, $db) = $this->_new_cache($this->_base);
		$sql = 'SELECT blocked';
		$file = $db->cachedir.'default+index/'.md5($sql);
		mkdir(dirname($file), 0777, TRUE);
		mkdir($file);

		$this->assertFalse($cache->write($sql, array('result' => 'blocked')));
	}

	// --------------------------------------------------------------------

	public function test_delete_all_preserves_protected_htdocs_files()
	{
		list($cache, $db) = $this->_new_cache($this->_base);

		$default_sql = 'SELECT default';
		$this->assertTrue($cache->write($default_sql, array('result' => 'default')));
		$default_file = $db->cachedir.'default+index/'.md5($default_sql);

		$this->ci_instance()->uri->segments = array(1 => 'jobs', 2 => 'view');
		$custom_sql = 'SELECT custom';
		$this->assertTrue($cache->write($custom_sql, array('result' => 'custom')));
		$custom_file = $db->cachedir.'jobs+view/'.md5($custom_sql);

		$protected = $db->cachedir.'index.html';
		file_put_contents($protected, '<html></html>');

		$cache->delete_all();

		$this->assertTrue(is_file($protected));
		$this->assertFalse(is_file($default_file));
		$this->assertFalse(is_file($custom_file));
	}

	// --------------------------------------------------------------------

	public function test_null_path_and_sql_inputs_no_deprecation()
	{
		list($cache, $db) = $this->_new_cache($this->_base);

		$results = $this->ci_call_without_php_errors(function () use ($cache, $db)
		{
			$read_before = $cache->read(NULL);
			$write = $cache->write(NULL, array('value' => 1));
			$read_after = $cache->read(NULL);
			$db->cachedir = NULL;
			$path_result = $cache->check_path(NULL);
			return array($read_before, $write, $read_after, $path_result);
		});

		$this->assertFalse($results[0]);
		$this->assertTrue($results[1]);
		$this->assertSame(array('value' => 1), $results[2]);
		$this->assertTrue(is_bool($results[3]));
	}
}
