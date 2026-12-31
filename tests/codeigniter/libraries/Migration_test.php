<?php

class Migration_test_Recorder {

	public static $calls = array();
}

class Migration_test_Lang {

	public $loaded = array();
	public $lines = array(
		'migration_not_found' => 'Migration %s not found',
		'migration_sequence_gap' => 'Gap at %s',
		'migration_class_doesnt_exist' => 'Class %s does not exist',
		'migration_missing_up_method' => 'Missing up method in %s',
		'migration_missing_down_method' => 'Missing down method in %s',
		'migration_multiple_version' => 'Multiple migrations %s',
		'migration_none_found' => 'None found'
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

class Migration_test_Loader {

	public $CI;
	public $dbforge_calls = 0;

	public function __construct($ci)
	{
		$this->CI = $ci;
	}

	public function dbforge()
	{
		$this->dbforge_calls++;

		if ( ! isset($this->CI->dbforge))
		{
			$this->CI->dbforge = new Migration_test_Dbforge();
		}

		return $this->CI->dbforge;
	}
}

class Migration_test_Dbforge {

	public $add_field_data = array();
	public $create_table_calls = array();

	public function add_field($fields)
	{
		$this->add_field_data = $fields;
		return $this;
	}

	public function create_table($table, $if_not_exists = FALSE)
	{
		$this->create_table_calls[] = array($table, $if_not_exists);
		return TRUE;
	}
}

class Migration_test_DB {

	public $version = 0;
	public $exists = FALSE;
	public $table_checked = '';
	public $select_calls = array();
	public $get_calls = array();
	public $inserts = array();
	public $updates = array();

	public function table_exists($table)
	{
		$this->table_checked = $table;
		return $this->exists;
	}

	public function select($column)
	{
		$this->select_calls[] = $column;
		return $this;
	}

	public function get($table)
	{
		$this->get_calls[] = $table;
		return $this;
	}

	public function row()
	{
		return (object) array('version' => $this->version);
	}

	public function insert($table, $data)
	{
		$this->inserts[] = array($table, $data);
		return TRUE;
	}

	public function update($table, $data)
	{
		$this->updates[] = array($table, $data);
		$this->version = $data['version'];
		return TRUE;
	}
}

class Migration_test_Migration extends CI_Migration {

}

class Migration_test_Tools extends CI_Migration {

	public function number($migration)
	{
		return $this->_get_migration_number($migration);
	}

	public function name($migration)
	{
		return $this->_get_migration_name($migration);
	}
}

class Migration_test extends CI_TestCase {

	protected $ci;
	protected $db;
	protected $dbforge;
	protected $loader;
	protected $lang;
	protected $dir;
	protected $token;

	public function set_up()
	{
		Migration_test_Recorder::$calls = array();

		$this->ci = $this->ci_instance();
		$this->db = new Migration_test_DB();
		$this->dbforge = new Migration_test_Dbforge();
		$this->loader = new Migration_test_Loader($this->ci);
		$this->lang = new Migration_test_Lang();

		$this->ci->db = $this->db;
		$this->ci->dbforge = $this->dbforge;
		$this->ci->load = $this->loader;
		$this->ci->lang = $this->lang;

		$this->token = substr(md5(uniqid('', TRUE)), 0, 8);
		$this->dir = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_migration_'.uniqid('', TRUE);
		mkdir($this->dir, 0777, TRUE);
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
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

	protected function _config($overrides = array())
	{
		return array_merge(array(
			'migration_enabled' => TRUE,
			'migration_path' => $this->dir,
			'migration_table' => 'migrations',
			'migration_type' => 'sequential'
		), $overrides);
	}

	// --------------------------------------------------------------------

	protected function _write_migration($filename, $kind = 'normal')
	{
		$name = preg_replace('/^\d+_/', '', basename($filename, '.php'));
		$class = 'Migration_'.ucfirst(strtolower($name));

		if ($kind === 'missing_class')
		{
			$content = "<?php\n// Intentionally no migration class.\n";
		}
		else
		{
			$content = "<?php\nclass ".$class." {\n";
			if ($kind !== 'missing_up')
			{
				$content .= "\tpublic function up()\n\t{\n\t\tMigration_test_Recorder::\$calls[] = ".var_export($class.':up', TRUE).";\n\t}\n";
			}
			if ($kind !== 'missing_down')
			{
				$content .= "\tpublic function down()\n\t{\n\t\tMigration_test_Recorder::\$calls[] = ".var_export($class.':down', TRUE).";\n\t}\n";
			}
			$content .= "}\n";
		}

		file_put_contents($this->dir.'/'.$filename, $content);
		return array($this->dir.'/'.$filename, $class);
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

	public function test_constructor_initializes_table_when_missing()
	{
		$migration = new CI_Migration($this->_config());

		$this->assertSame(array('migration'), $this->lang->loaded);
		$this->assertSame(1, $this->loader->dbforge_calls);
		$this->assertSame('migrations', $this->db->table_checked);
		$this->assertSame(array(
			'version' => array('type' => 'BIGINT', 'constraint' => 20)
		), $this->dbforge->add_field_data);
		$this->assertSame(array(array('migrations', TRUE)), $this->dbforge->create_table_calls);
		$this->assertSame(array(array('migrations', array('version' => 0))), $this->db->inserts);
		$this->assertSame($this->dir.'/', $this->_get_property($migration, '_migration_path'));
		$this->assertSame('/^\d{3}_(\w+)$/', $this->_get_property($migration, '_migration_regex'));
	}

	// --------------------------------------------------------------------

	public function test_constructor_skips_table_creation_when_table_exists()
	{
		$this->db->exists = TRUE;

		new CI_Migration($this->_config());

		$this->assertSame(array(), $this->dbforge->create_table_calls);
		$this->assertSame(array(), $this->db->inserts);
	}

	// --------------------------------------------------------------------

	public function test_constructor_disabled_migration_throws()
	{
		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Migrations has been loaded but is disabled or set up incorrectly.'
		);

		new CI_Migration($this->_config(array('migration_enabled' => FALSE)));
	}

	// --------------------------------------------------------------------

	public function test_constructor_requires_migration_table()
	{
		$this->setExpectedException(
			'RuntimeException',
			'CI Error: Migrations configuration file (migration.php) must have "migration_table" set.'
		);

		new CI_Migration($this->_config(array('migration_table' => '')));
	}

	// --------------------------------------------------------------------

	public function test_constructor_rejects_invalid_migration_type()
	{
		$this->setExpectedException(
			'RuntimeException',
			'CI Error: An invalid migration numbering type was specified: weird'
		);

		new CI_Migration($this->_config(array('migration_type' => 'weird')));
	}

	// --------------------------------------------------------------------

	public function test_constructor_auto_latest_returns_error_when_no_migrations()
	{
		$this->setExpectedException('RuntimeException', 'CI Error: None found');

		new CI_Migration($this->_config(array('migration_auto_latest' => TRUE)));
	}

	// --------------------------------------------------------------------

	public function test_subclass_constructor_returns_early_and_get_magic()
	{
		$this->ci->some_ci_value = 'available';
		$migration = new Migration_test_Migration();

		$this->assertSame(array(), $this->lang->loaded);
		$this->assertSame(0, $this->loader->dbforge_calls);
		$this->assertSame('available', $migration->some_ci_value);
		$this->assertSame($this->db, $migration->db);
	}

	// --------------------------------------------------------------------

	public function test_find_migrations_filters_and_sorts()
	{
		list($two) = $this->_write_migration('002_add_'.$this->token.'.php');
		list($one) = $this->_write_migration('001_create_'.$this->token.'.php');
		file_put_contents($this->dir.'/readme.txt', 'ignored');
		file_put_contents($this->dir.'/abc_not_numbered.php', '<?php');
		file_put_contents($this->dir.'/001_with-dash.php', '<?php');
		file_put_contents($this->dir.'/0012_too_many_digits.php', '<?php');

		$migration = new CI_Migration($this->_config());
		$found = $migration->find_migrations();

		$this->assertSame(array('001', '002'), array_keys($found));
		$this->assertSame($one, $found['001']);
		$this->assertSame($two, $found['002']);
	}

	// --------------------------------------------------------------------

	public function test_find_migrations_handles_glob_failure()
	{
		$this->db->exists = TRUE;
		$migration = new CI_Migration($this->_config(array(
			'migration_path' => str_repeat('a', 4200)
		)));

		$found = $this->ci_call_without_php_errors(function () use ($migration)
		{
			return $migration->find_migrations();
		});

		$this->assertSame(array(), $found);
	}

	// --------------------------------------------------------------------

	public function test_find_migrations_rejects_duplicate_versions()
	{
		$this->_write_migration('001_one_'.$this->token.'.php');
		$this->_write_migration('001_two_'.$this->token.'.php');
		$migration = new CI_Migration($this->_config());

		$this->setExpectedException('RuntimeException', 'CI Error: Multiple migrations 001');
		$migration->find_migrations();
	}

	// --------------------------------------------------------------------

	public function test_version_up_down_and_same_version()
	{
		list($one, $class_one) = $this->_write_migration('001_create_'.$this->token.'.php');
		list($two, $class_two) = $this->_write_migration('002_add_'.$this->token.'.php');
		$this->_write_migration('003_finish_'.$this->token.'.php');

		$migration = new CI_Migration($this->_config());

		$this->assertSame('002', $migration->version('002'));
		$this->assertSame(array($class_one.':up', $class_two.':up'), Migration_test_Recorder::$calls);
		$this->assertSame('002', $this->db->version);
		$this->assertSame(array(
			array('migrations', array('version' => '001')),
			array('migrations', array('version' => '002'))
		), $this->db->updates);

		Migration_test_Recorder::$calls = array();
		$this->db->updates = array();

		$this->assertSame('001', $migration->version('001'));
		$this->assertSame(array($class_two.':down'), Migration_test_Recorder::$calls);
		$this->assertSame('001', $this->db->version);
		$this->assertSame(array(
			array('migrations', array('version' => '002')),
			array('migrations', array('version' => '001'))
		), $this->db->updates);

		Migration_test_Recorder::$calls = array();
		$this->db->updates = array();

		$this->assertTrue($migration->version('001'));
		$this->assertSame(array(), Migration_test_Recorder::$calls);
		$this->assertSame(array(), $this->db->updates);

		$this->assertSame('migrations', $this->db->get_calls[0]);
		$this->assertSame('version', $this->db->select_calls[0]);
	}

	// --------------------------------------------------------------------

	public function test_version_zero_returns_true_when_current_is_zero()
	{
		$this->_write_migration('001_create_'.$this->token.'.php');
		$migration = new CI_Migration($this->_config());

		$this->assertTrue($migration->version('0'));
		$this->assertSame(array(), Migration_test_Recorder::$calls);
	}

	// --------------------------------------------------------------------

	public function test_version_up_skips_migrations_at_or_below_current_version()
	{
		$this->_write_migration('001_create_'.$this->token.'.php');
		list(, $class_two) = $this->_write_migration('002_add_'.$this->token.'.php');
		list(, $class_three) = $this->_write_migration('003_finish_'.$this->token.'.php');
		$this->db->version = '001';

		$migration = new CI_Migration($this->_config());

		$this->assertSame('003', $migration->version('003'));
		$this->assertSame(array($class_two.':up', $class_three.':up'), Migration_test_Recorder::$calls);
	}

	// --------------------------------------------------------------------

	public function test_version_reports_missing_target()
	{
		$this->_write_migration('001_create_'.$this->token.'.php');
		$migration = new CI_Migration($this->_config());

		$this->assertFalse($migration->version('009'));
		$this->assertSame('Migration 009 not found', $migration->error_string());
		$this->assertSame(array(), Migration_test_Recorder::$calls);
	}

	// --------------------------------------------------------------------

	public function test_version_detects_sequence_gap_before_running_migrations()
	{
		$this->_write_migration('001_create_'.$this->token.'.php');
		$this->_write_migration('003_finish_'.$this->token.'.php');
		$migration = new CI_Migration($this->_config());

		$this->assertFalse($migration->version('003'));
		$this->assertSame('Gap at 003', $migration->error_string());
		$this->assertSame(array(), Migration_test_Recorder::$calls);
		$this->assertSame(array(), $this->db->updates);
		$this->assertSame(0, $this->db->version);
	}

	// --------------------------------------------------------------------

	public function test_latest_returns_false_when_no_migrations()
	{
		$migration = new CI_Migration($this->_config());
		$this->assertFalse($migration->latest());
		$this->assertSame('None found', $migration->error_string());
	}

	// --------------------------------------------------------------------

	public function test_latest_migrates_to_last_migration()
	{
		list(, $class_one) = $this->_write_migration('001_create_'.$this->token.'.php');
		list(, $class_two) = $this->_write_migration('002_add_'.$this->token.'.php');
		$migration = new CI_Migration($this->_config());

		$this->assertSame('002', $migration->latest());
		$this->assertSame(array($class_one.':up', $class_two.':up'), Migration_test_Recorder::$calls);
		$this->assertSame('002', $this->db->version);
	}

	// --------------------------------------------------------------------

	public function test_current_uses_configured_migration_version()
	{
		list(, $class_one) = $this->_write_migration('001_create_'.$this->token.'.php');
		$this->_write_migration('002_add_'.$this->token.'.php');
		$migration = new CI_Migration($this->_config(array('migration_version' => '001')));

		$this->assertSame('001', $migration->current());
		$this->assertSame(array($class_one.':up'), Migration_test_Recorder::$calls);
		$this->assertSame('001', $this->db->version);
	}

	// --------------------------------------------------------------------

	public function test_version_reports_missing_migration_class()
	{
		list($path) = $this->_write_migration('001_missing_'.$this->token.'.php', 'missing_class');
		$class = 'Migration_'.ucfirst(strtolower('missing_'.$this->token));
		$migration = new CI_Migration($this->_config());

		$this->assertFalse($migration->version('001'));
		$this->assertSame('Class '.$class.' does not exist', $migration->error_string());
		$this->assertSame(array(), Migration_test_Recorder::$calls);
		$this->assertTrue(file_exists($path));
	}

	// --------------------------------------------------------------------

	public function test_version_reports_missing_up_method()
	{
		list(, $class) = $this->_write_migration('001_broken_'.$this->token.'.php', 'missing_up');
		$migration = new CI_Migration($this->_config());

		$this->assertFalse($migration->version('001'));
		$this->assertSame('Missing up method in '.$class, $migration->error_string());
		$this->assertSame(array(), Migration_test_Recorder::$calls);
		$this->assertSame(0, $this->db->version);
	}

	// --------------------------------------------------------------------

	public function test_version_reports_missing_down_method()
	{
		$this->_write_migration('001_create_'.$this->token.'.php');
		list(, $class) = $this->_write_migration('002_broken_'.$this->token.'.php', 'missing_down');
		$this->db->version = '002';
		$migration = new CI_Migration($this->_config());

		$this->assertFalse($migration->version('001'));
		$this->assertSame('Missing down method in '.$class, $migration->error_string());
		$this->assertSame(array(), Migration_test_Recorder::$calls);
		$this->assertSame('002', $this->db->version);
	}

	// --------------------------------------------------------------------

	public function test_timestamp_migrations()
	{
		$timestamp = '20200101000000';
		list(, $class) = $this->_write_migration($timestamp.'_create_'.$this->token.'.php');
		$this->_write_migration('001_ignored_'.$this->token.'.php');

		$migration = new CI_Migration($this->_config(array('migration_type' => 'timestamp')));
		$found = $migration->find_migrations();

		$this->assertSame('/^\d{14}_(\w+)$/', $this->_get_property($migration, '_migration_regex'));
		$this->assertSame(array((int) $timestamp), array_keys($found));
		$this->assertSame((int) $timestamp, $migration->version($timestamp));
		$this->assertSame(array($class.':up'), Migration_test_Recorder::$calls);
		$this->assertSame((int) $timestamp, $this->db->version);
	}

	// --------------------------------------------------------------------

	public function test_migration_number_and_name_helpers()
	{
		$tools = new Migration_test_Tools();

		$this->assertSame('012', $tools->number('012_create_users'));
		$this->assertSame('0', $tools->number('no_number_here'));
		$this->assertSame('create_users', $tools->name('012_create_users'));
		$this->assertSame('foo_bar', $tools->name('123_foo_bar'));
		$this->assertSame('', $tools->name('single'));
	}

	// --------------------------------------------------------------------

	public function test_null_and_empty_migration_path_use_default()
	{
		$this->db->exists = TRUE;
		$default_path = rtrim(APPPATH.'migrations/', '/').'/';

		foreach (array(NULL, '') as $path)
		{
			$ci = $this->ci;
			$config = $this->_config(array('migration_path' => $path));
			$migration = $this->ci_call_without_php_errors(function () use ($config)
			{
				return new CI_Migration($config);
			});

			$this->assertSame($default_path, $this->_get_property($migration, '_migration_path'));
		}
	}

	// --------------------------------------------------------------------

	public function test_unknown_config_keys_become_dynamic_properties_without_deprecation()
	{
		$this->db->exists = TRUE;
		$config = $this->_config(array(
			'custom_option' => 'custom_value'
		));

		$migration = $this->ci_call_without_php_errors(function () use ($config)
		{
			return new CI_Migration($config);
		});

		$this->assertTrue(property_exists($migration, '_custom_option'));
		$this->assertSame('custom_value', $migration->_custom_option);
	}
}
