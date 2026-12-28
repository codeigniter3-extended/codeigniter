<?php

class Encrypt_test extends CI_TestCase {

	protected $encrypt;
	protected $msg;
	protected $use_mcrypt_subprocess = FALSE;

	public function set_up()
	{
		if ( ! extension_loaded('mcrypt') OR version_compare(PHP_VERSION, '7.1.0-alpha', '>='))
		{
			$this->use_mcrypt_subprocess = TRUE;
			return;
		}

		$this->encrypt = new Mock_Libraries_Encrypt();
		$this->ci_instance_var('encrypt', $this->encrypt);

		$this->ci_set_config('encryption_key', "Encryptin'glike@boss!");
		$this->msg = 'My secret message';
	}

	// --------------------------------------------------------------------

	public function test_encode()
	{
		if ($this->use_mcrypt_subprocess)
		{
			$this->run_mcrypt_case(__FUNCTION__);
			return;
		}

		$this->assertNotEquals($this->msg, $this->encrypt->encode($this->msg));
	}

	// --------------------------------------------------------------------

	public function test_decode()
	{
		if ($this->use_mcrypt_subprocess)
		{
			$this->run_mcrypt_case(__FUNCTION__);
			return;
		}

		$encoded_msg = $this->encrypt->encode($this->msg);
		$this->assertEquals($this->msg, $this->encrypt->decode($encoded_msg));
	}

	// --------------------------------------------------------------------

	public function test_optional_key()
	{
		if ($this->use_mcrypt_subprocess)
		{
			$this->run_mcrypt_case(__FUNCTION__);
			return;
		}

		$key = 'Ohai!ù0129°03182%HD1892P0';
		$encoded_msg = $this->encrypt->encode($this->msg, $key);
		$this->assertEquals($this->msg, $this->encrypt->decode($encoded_msg, $key));
	}

	// --------------------------------------------------------------------

	public function test_default_cipher()
	{
		if ($this->use_mcrypt_subprocess)
		{
			$this->run_mcrypt_case(__FUNCTION__);
			return;
		}

		$this->assertEquals('rijndael-256', $this->encrypt->get_cipher());
	}

	// --------------------------------------------------------------------

	public function test_set_cipher()
	{
		if ($this->use_mcrypt_subprocess)
		{
			$this->run_mcrypt_case(__FUNCTION__);
			return;
		}

		$this->encrypt->set_cipher(MCRYPT_BLOWFISH);
		$this->assertEquals('blowfish', $this->encrypt->get_cipher());
	}

	// --------------------------------------------------------------------

	public function test_default_mode()
	{
		if ($this->use_mcrypt_subprocess)
		{
			$this->run_mcrypt_case(__FUNCTION__);
			return;
		}

		$this->assertEquals('cbc', $this->encrypt->get_mode());
	}

	// --------------------------------------------------------------------

	public function test_set_mode()
	{
		if ($this->use_mcrypt_subprocess)
		{
			$this->run_mcrypt_case(__FUNCTION__);
			return;
		}

		$this->encrypt->set_mode(MCRYPT_MODE_CFB);
		$this->assertEquals('cfb', $this->encrypt->get_mode());
	}


	// --------------------------------------------------------------------

	public function test_set_key()
	{
		if ($this->use_mcrypt_subprocess)
		{
			$this->run_mcrypt_case(__FUNCTION__);
			return;
		}

		$key = str_repeat('k', 32);
		$this->assertSame($this->encrypt, $this->encrypt->set_key($key));
		$this->assertSame($key, $this->encrypt->encryption_key);

		$encoded = $this->encrypt->encode($this->msg);
		$this->assertSame($this->msg, $this->encrypt->decode($encoded));
	}

	// --------------------------------------------------------------------

	public function test_set_hash()
	{
		if ($this->use_mcrypt_subprocess)
		{
			$this->run_mcrypt_case(__FUNCTION__);
			return;
		}

		$this->assertSame(hash('sha1', 'test'), $this->encrypt->hash('test'));

		$this->encrypt->set_hash('sha256');
		$this->assertSame(hash('sha256', 'test'), $this->encrypt->hash('test'));

		// Invalid hash types fall back to sha1.
		$this->encrypt->set_hash('not-a-valid-algo');
		$this->assertSame(hash('sha1', 'test'), $this->encrypt->hash('test'));
	}

	// --------------------------------------------------------------------

	public function test_mcrypt_encode_decode_roundtrip()
	{
		if ($this->use_mcrypt_subprocess)
		{
			$this->run_mcrypt_case(__FUNCTION__);
			return;
		}

		$key = $this->encrypt->get_key('another key');
		$encoded = $this->encrypt->mcrypt_encode($this->msg, $key);

		$this->assertNotEquals($this->msg, $encoded);
		$this->assertSame($this->msg, $this->encrypt->mcrypt_decode($encoded, $key));
		$this->assertFalse($this->encrypt->mcrypt_decode('short', $key));
	}

	// --------------------------------------------------------------------

	public function test_encode_from_legacy_rejects_invalid_characters()
	{
		if ($this->use_mcrypt_subprocess)
		{
			$this->run_mcrypt_case(__FUNCTION__);
			return;
		}

		$this->assertFalse($this->encrypt->encode_from_legacy('invalid!base64'));
	}

	// --------------------------------------------------------------------

	/**
	 * Run a CI_Encrypt test case in an isolated PHP CLI process with a
	 * minimal reversible Mcrypt shim when ext/mcrypt is unavailable or
	 * deprecated.
	 *
	 * @param	string	$case
	 * @return	void
	 */
	private function run_mcrypt_case($case)
	{
		$assertions = var_export(PROJECT_BASE.'tests/mocks/compat_assertions.php', TRUE);
		$project_base = var_export(PROJECT_BASE, TRUE);
		$baspath = var_export(PROJECT_BASE.'system/', TRUE);
		$fixture = var_export(PROJECT_BASE.'tests/mocks/compat/encrypt_mcrypt_fallback.php', TRUE);
		$case = var_export($case, TRUE);

		$script = <<<PHP
require {$assertions};
define('PROJECT_BASE', {$project_base});
define('BASEPATH', {$baspath});
require {$fixture};
ci_encrypt_mcrypt_case({$case});
ci_test_finish();
PHP;

		$this->assert_php_cli_checks($script);
	}

}
