<?php

class CI_TestCase extends \PHPUnit\Framework\TestCase {

	public $ci_vfs_root;
	public $ci_app_root;
	public $ci_base_root;
	public $ci_view_root;
	protected $ci_instance;
	protected static $ci_test_instance;

	private $global_map = array(
		'benchmark'	=> 'bm',
		'config'	=> 'cfg',
		'hooks'		=> 'ext',
		'utf8'		=> 'uni',
		'router'	=> 'rtr',
		'output'	=> 'out',
		'security'	=> 'sec',
		'input'		=> 'in',
		'lang'		=> 'lang',
		'loader'	=> 'load',
		'model'		=> 'model'
	);

	// --------------------------------------------------------------------

	public function __construct($name = null, array $data = array(), $dataName = '')
	{
		parent::__construct($name, $data, $dataName);
		$this->ci_instance = new stdClass();
	}

	// --------------------------------------------------------------------

	public function setUp()
	{
		// Setup VFS with base directories
		$this->ci_vfs_root = vfsStream::setup('');
		$this->ci_app_root = vfsStream::newDirectory('application')->at($this->ci_vfs_root);
		$this->ci_base_root = vfsStream::newDirectory('system')->at($this->ci_vfs_root);
		$this->ci_view_root = vfsStream::newDirectory('views')->at($this->ci_app_root);

		if (method_exists($this, 'set_up'))
		{
			$this->set_up();
		}
	}

	// --------------------------------------------------------------------

	public function tearDown()
	{
		if (method_exists($this, 'tear_down'))
		{
			$this->tear_down();
		}
	}

	// --------------------------------------------------------------------

	public static function instance()
	{
		return self::$ci_test_instance;
	}

	// --------------------------------------------------------------------

	public function ci_set_config($key = '', $val = '')
	{
		// Add test config
		if ( ! isset($this->ci_instance->config))
		{
			$this->ci_instance->config = new CI_TestConfig();
		}

		// Empty key means just do setup above
		if ($key === '')
		{
			return;
		}

		if (is_array($key))
		{
			$this->ci_instance->config->config = $key;
		}
		else
		{
			$this->ci_instance->config->config[$key] = $val;
		}
	}

	// --------------------------------------------------------------------

	public function ci_get_config()
	{
		return isset($this->ci_instance->config) ? $this->ci_instance->config->config : array();
	}

	// --------------------------------------------------------------------

	public function ci_instance($obj = FALSE)
	{
		if ( ! is_object($obj))
		{
			return $this->ci_instance;
		}

		$this->ci_instance = $obj;
	}

	// --------------------------------------------------------------------

	public function ci_instance_var($name, $obj = FALSE)
	{
		if ( ! is_object($obj))
		{
			return $this->ci_instance->$name;
		}

		$this->ci_instance->$name =& $obj;
	}

	// --------------------------------------------------------------------

	/**
	 * Grab a core class
	 *
	 * Loads the correct core class without extensions
	 * and returns a reference to the class name in the
	 * globals array with the correct key. This way the
	 * test can modify the variable it assigns to and
	 * still maintain the global.
	 */
	public function &ci_core_class($name)
	{
		$name = strtolower($name);

		if (isset($this->global_map[$name]))
		{
			$class_name = ucfirst($name);
			$global_name = $this->global_map[$name];
		}
		elseif (in_array($name, $this->global_map))
		{
			$class_name = ucfirst(array_search($name, $this->global_map));
			$global_name = $name;
		}
		else
		{
			throw new Exception('Not a valid core class.');
		}

		if ( ! class_exists('CI_'.$class_name))
		{
			require_once SYSTEM_PATH.'core/'.$class_name.'.php';
		}

		$GLOBALS[strtoupper($global_name)] = 'CI_'.$class_name;
		return $GLOBALS[strtoupper($global_name)];
	}

	// --------------------------------------------------------------------

	// convenience function for global mocks
	public function ci_set_core_class($name, $obj)
	{
		$orig =& $this->ci_core_class($name);
		$orig = $obj;
	}

	/**
	 * Create VFS directory
	 *
	 * @param	string	Directory name
	 * @param	object	Optional root to create in
	 * @return	object	New directory object
	 */
	public function ci_vfs_mkdir($name, $root = NULL)
	{
		// Check for root
		if ( ! $root)
		{
			$root = $this->ci_vfs_root;
		}

		// Return new directory object
		return vfsStream::newDirectory($name)->at($root);
	}

	// --------------------------------------------------------------------

	/**
	 * Create VFS content
	 *
	 * @param	string	File name
	 * @param	string	File content
	 * @param	object	VFS directory object
	 * @param	mixed	Optional subdirectory path or array of subs
	 * @return	void
	 */
	public function ci_vfs_create($file, $content = '', $root = NULL, $path = NULL)
	{
		// Check for array
		if (is_array($file))
		{
			foreach ($file as $name => $content)
			{
				$this->ci_vfs_create($name, $content, $root, $path);
			}
			return;
		}

		// Assert .php extension if none given
		if (pathinfo($file, PATHINFO_EXTENSION) == '')
		{
			$file .= '.php';
		}

		// Build content
		$tree = array($file => $content);

		// Check for path
		$subs = array();
		if ($path)
		{
			// Explode if not array
			$subs = is_array($path) ? $path : explode('/', trim($path, '/'));
		}

		// Check for root
		if ( ! $root)
		{
			// Use base VFS root
			$root = $this->ci_vfs_root;
		}

		// Handle subdirectories
		while (($dir = array_shift($subs)))
		{
			// See if subdir exists under current root
			$dir_root = $root->getChild($dir);
			if ($dir_root)
			{
				// Yes - recurse into subdir
				$root = $dir_root;
			}
			else
			{
				// No - put subdirectory back and quit
				array_unshift($subs, $dir);
				break;
			}
		}

		// Create any remaining subdirectories
		if ($subs)
		{
			foreach (array_reverse($subs) as $dir)
			{
				// Wrap content in subdirectory for creation
				$tree = array($dir => $tree);
			}
		}

		// Create tree
		vfsStream::create($tree, $root);
	}

	// --------------------------------------------------------------------

	/**
	 * Clone a real file into VFS
	 *
	 * @param	string	Path from base directory
	 * @return	bool	TRUE on success, otherwise FALSE
	 */
	public function ci_vfs_clone($path, $dest='')
	{
		// Check for array
		if (is_array($path))
		{
			foreach ($path as $file)
			{
				$this->ci_vfs_clone($file, $dest);
			}
			return;
		}

		// Get real file contents
		$content = file_get_contents(PROJECT_BASE.$path);
		if ($content === FALSE)
		{
			// Couldn't find file to clone
			return FALSE;
		}

		if (empty($dest))
		{
			$dest = dirname($path);
		}

		$this->ci_vfs_create(basename($path), $content, NULL, $dest);
		return TRUE;
	}

	// --------------------------------------------------------------------

	/**
	 * Helper to get a VFS URL path
	 *
	 * @param	string	Path
	 * @param	string	Optional base path
	 * @return	string	Path URL
	 */
	public function ci_vfs_path($path, $base = '')
	{
		// Check for base path
		if ($base)
		{
			// Prepend to path
			$path = rtrim($base, '/').'/'.ltrim($path, '/');

			// Is it already in URL form?
			if (strpos($path, '://') !== FALSE)
			{
				// Done - return path
				return $path;
			}
		}

		// Trim leading slash and return URL
		return vfsStream::url(ltrim($path, '/'));
	}

	// --------------------------------------------------------------------
	// Internals
	// --------------------------------------------------------------------

	/**
	 * Overwrite runBare
	 *
	 * PHPUnit instantiates the test classes before
	 * running them individually. So right before a test
	 * runs we set our instance. Normally this step would
	 * happen in setUp, but someone is bound to forget to
	 * call the parent method and debugging this is no fun.
	 */
	public function runBare()
	{
		self::$ci_test_instance = $this;
		parent::runBare();
	}

	// --------------------------------------------------------------------

	/**
	 * Invoke a callback and assert that it did not emit PHP errors.
	 *
	 * @param	callable	$callback
	 * @param	string		$message
	 * @return	mixed
	 */
	public function ci_call_without_php_errors($callback, $message = '')
	{
		$errors = array();
		set_error_handler(function ($severity, $error_message, $file, $line) use (&$errors)
		{
			if (error_reporting() & $severity)
			{
				$errors[] = $severity.': '.$error_message.' in '.$file.':'.$line;
			}
			return TRUE;
		});

		try
		{
			$result = call_user_func($callback);
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();
		$this->assertSame(array(), $errors, $message);
		return $result;
	}

	// --------------------------------------------------------------------

	/**
	 * PHPUnit 4/5 compatibility for assertStringContainsString().
	 *
	 * @param	string	$needle
	 * @param	string	$haystack
	 * @param	string	$message
	 * @return	void
	 */
	public function assertStringContains($needle, $haystack, $message = '')
	{
		$this->assertTrue(strpos($haystack, $needle) !== FALSE, $message);
	}

	// --------------------------------------------------------------------

	/**
	 * PHPUnit 9 compatibility for assertObjectHasAttribute().
	 *
	 * PHPUnit 9 deprecates assertObjectHasAttribute() in favour of
	 * assertObjectHasProperty(), while PHPUnit 4/5 only provide the former.
	 *
	 * @param	string	$attributeName
	 * @param	object	$object
	 * @param	string	$message
	 * @return	void
	 */
	public function ci_assert_object_has_attribute($attributeName, $object, $message = '')
	{
		if (method_exists($this, 'assertObjectHasProperty'))
		{
			$this->assertObjectHasProperty($attributeName, $object, $message);
			return;
		}

		$this->assertObjectHasAttribute($attributeName, $object, $message);
	}

	// --------------------------------------------------------------------

	/**
	 * Run a PHP CLI script that reports checks/failures as JSON using
	 * tests/mocks/compat_assertions.php.
	 *
	 * @param	string	$script		PHP source code (without opening tag)
	 * @param	array	$ini		PHP INI settings (key => value)
	 * @param	array	$args		Arguments passed to the script
	 * @param	string	$message	Assertion failure message prefix
	 * @return	array			Decoded result with 'checks' and 'failures'
	 */
	public function assert_php_cli_checks($script, $ini = array(), $args = array(), $message = '')
	{
		$response = $this->run_php_cli($script, $args, $ini);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$output = trim($response['output']);
		$data = json_decode($output, TRUE);
		$details = is_array($data)
			? 'checks='.$data['checks'].' failures='.json_encode($data['failures'])
			: $output."\n".$response['stderr'];

		$this->assertSame(0, $response['exit_code'], $message."\n".$details);
		$this->assertTrue(is_array($data), $message."\n".$details);
		$this->assertSame(array(), $data['failures'], $message);
		$this->assertGreaterThan(0, $data['checks'], $message);
		$this->assertSame('', trim($response['stderr']), $message);

		return $data;
	}

	// --------------------------------------------------------------------

	/**
	 * Locate a PHP binary (CLI or CGI) next to the current PHP binary.
	 *
	 * @param	string	$name
	 * @return	string|bool
	 */
	protected function _find_php_binary($name)
	{
		$candidates = array();

		if (defined('PHP_BINARY') && PHP_BINARY !== '')
		{
			$candidates[] = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.$name;
		}

		if (defined('PHP_BINDIR'))
		{
			$candidates[] = PHP_BINDIR.DIRECTORY_SEPARATOR.$name;
		}

		$candidates[] = '/usr/local/bin/'.$name;
		$candidates[] = '/usr/bin/'.$name;

		foreach ($candidates as $candidate)
		{
			if (@is_file($candidate) && @is_executable($candidate))
			{
				return $candidate;
			}
		}

		return FALSE;
	}

	// --------------------------------------------------------------------

	/**
	 * Parse raw CGI response output.
	 *
	 * @param	string	$stdout
	 * @param	string	$stderr
	 * @param	int	$exit_code
	 * @return	array
	 */
	protected function _parse_cgi_response($stdout, $stderr = '', $exit_code = 0)
	{
		$raw_headers = '';
		$body = $stdout;
		$position = strpos($stdout, "\r\n\r\n");

		if ($position !== FALSE)
		{
			$raw_headers = substr($stdout, 0, $position);
			$body = substr($stdout, $position + 4);
		}
		elseif (($position = strpos($stdout, "\n\n")) !== FALSE)
		{
			$raw_headers = substr($stdout, 0, $position);
			$body = substr($stdout, $position + 2);
		}

		$headers = array();
		$header_lines = array();
		$status = 200;

		foreach (preg_split('/\r?\n/', $raw_headers) as $line)
		{
			$line = trim($line);
			if ($line === '')
			{
				continue;
			}

			$header_lines[] = $line;
			if (strpos($line, ':') === FALSE)
			{
				continue;
			}

			list($name, $value) = explode(':', $line, 2);
			$name = trim($name);
			$value = trim($value);
			$headers[strtolower($name)][] = $value;

			if (strtolower($name) === 'status' && preg_match('/^(\d{3})/', $value, $match))
			{
				$status = (int) $match[1];
			}
		}

		return array(
			'status'       => $status,
			'headers'      => $headers,
			'header_lines' => $header_lines,
			'body'         => $body,
			'raw'          => $stdout,
			'stderr'       => $stderr,
			'exit_code'    => $exit_code
		);
	}

	// --------------------------------------------------------------------

	/**
	 * Execute a PHP script through php-cgi and return the parsed response.
	 *
	 * @param	string	$script	PHP source code (without opening tag)
	 * @param	array	$env	Extra CGI environment variables
	 * @param	string	$stdin	Optional request body
	 * @return	array|bool	FALSE if php-cgi is not available
	 */
	public function run_php_cgi($script, $env = array(), $stdin = '')
	{
		$binary = $this->_find_php_binary('php-cgi');
		if ($binary === FALSE)
		{
			return FALSE;
		}

		$script_path = tempnam(sys_get_temp_dir(), 'ci_cgi_');
		if ($script_path === FALSE)
		{
			return FALSE;
		}

		$script = strncmp($script, '<?php', 5) === 0
			? $script
			: '<?php '.$script;
		file_put_contents($script_path, $script);

		$defaults = array(
			'REDIRECT_STATUS'  => '1',
			'REQUEST_METHOD'   => 'GET',
			'SERVER_PROTOCOL'  => 'HTTP/1.1',
			'GATEWAY_INTERFACE'=> 'CGI/1.1',
			'SCRIPT_FILENAME'  => $script_path,
			'SCRIPT_NAME'      => '/index.php',
			'REQUEST_URI'      => '/',
			'QUERY_STRING'     => '',
			'PHP_SELF'         => '/index.php',
			'SERVER_NAME'      => 'localhost',
			'SERVER_PORT'      => '80',
			'REMOTE_ADDR'      => '127.0.0.1',
			'HTTP_HOST'        => 'localhost',
			'PATH'             => getenv('PATH') ?: '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin'
		);

		$environment = array_merge($defaults, $env);
		$descriptors = array(
			0 => array('pipe', 'r'),
			1 => array('pipe', 'w'),
			2 => array('pipe', 'w')
		);

		$process = proc_open(escapeshellarg($binary).' -d date.timezone=UTC '.escapeshellarg($script_path), $descriptors, $pipes, NULL, $environment);
		if ( ! is_resource($process))
		{
			@unlink($script_path);
			return FALSE;
		}

		if ($stdin !== '')
		{
			fwrite($pipes[0], $stdin);
		}
		fclose($pipes[0]);
		$stdout = stream_get_contents($pipes[1]);
		fclose($pipes[1]);
		$stderr = stream_get_contents($pipes[2]);
		fclose($pipes[2]);
		$exit_code = proc_close($process);

		@unlink($script_path);

		return $this->_parse_cgi_response($stdout, $stderr, $exit_code);
	}

	// --------------------------------------------------------------------

	/**
	 * Execute a PHP script through the CLI binary.
	 *
	 * @param	string	$script	PHP source code (without opening tag)
	 * @param	array	$args	Arguments passed to the script
	 * @param	array	$ini	PHP INI settings (key => value)
	 * @param	array	$flags	Additional PHP CLI flags
	 * @return	array|bool	FALSE if the PHP CLI binary is not available
	 */
	public function run_php_cli($script, $args = array(), $ini = array(), $flags = array())
	{
		$binary = $this->_find_php_binary('php');
		if ($binary === FALSE)
		{
			return FALSE;
		}

		$script_path = tempnam(sys_get_temp_dir(), 'ci_cli_');
		if ($script_path === FALSE)
		{
			return FALSE;
		}

		$script = strncmp($script, '<?php', 5) === 0
			? $script
			: '<?php '.$script;
		file_put_contents($script_path, $script);

		$command = escapeshellarg($binary);
		foreach ($flags as $flag)
		{
			$command .= ' '.escapeshellarg($flag);
		}
		$command .= ' -d display_errors=1 -d date.timezone=UTC';
		foreach ($ini as $key => $value)
		{
			$command .= ' -d '.escapeshellarg($key.'='.$value);
		}
		$command .= ' '.escapeshellarg($script_path);
		foreach ($args as $arg)
		{
			$command .= ' '.escapeshellarg($arg);
		}

		$descriptors = array(
			0 => array('pipe', 'r'),
			1 => array('pipe', 'w'),
			2 => array('pipe', 'w')
		);

		$process = proc_open($command, $descriptors, $pipes);
		if ( ! is_resource($process))
		{
			@unlink($script_path);
			return FALSE;
		}

		fclose($pipes[0]);
		$stdout = stream_get_contents($pipes[1]);
		fclose($pipes[1]);
		$stderr = stream_get_contents($pipes[2]);
		fclose($pipes[2]);
		$exit_code = proc_close($process);

		@unlink($script_path);

		return array(
			'output'    => $stdout,
			'body'      => $stdout,
			'stderr'    => $stderr,
			'exit_code' => $exit_code
		);
	}

	// --------------------------------------------------------------------

	public function helper($name)
	{
		require_once(SYSTEM_PATH.'helpers/'.$name.'_helper.php');
	}

	// --------------------------------------------------------------------

	public function lang($name)
	{
		require(SYSTEM_PATH.'language/english/'.$name.'_lang.php');
		return $lang;
	}

	// --------------------------------------------------------------------

	/**
	 * This overload is useful to create a stub, that need to have a specific method.
	 */
	public function __call($method, $args)
	{
		if ($this->{$method} instanceof Closure)
		{
			return call_user_func_array($this->{$method},$args);
		}

		return parent::__call($method, $args);
	}

	public function setExpectedException($exception_class, $exception_message = '', $exception_code = null)
	{
		$use_expect_exception = method_exists($this, 'expectException');

		if ($use_expect_exception)
		{
			$this->expectException($exception_class);
			$exception_message !== '' && $this->expectExceptionMessage($exception_message);
		}
		else
		{
			parent::setExpectedException($exception_class, $exception_message, $exception_code);
		}
	}
}
