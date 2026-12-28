<?php

class Encrypt_non_mcrypt_test_Encrypt extends CI_Encrypt {

	/**
	 * Skip mcrypt requirement check so hash/key helpers can be tested everywhere
	 */
	public function __construct()
	{
	}

	/**
	 * Expose protected helper methods for tests
	 */
	public function __call($method, $params)
	{
		if (is_callable(array($this, '_'.$method)))
		{
			return call_user_func_array(array($this, '_'.$method), $params);
		}

		throw new BadMethodCallException('Method '.$method.' was not found');
	}

}

class Encrypt_non_mcrypt_test extends CI_TestCase {

	protected $encrypt;

	public function set_up()
	{
		$this->encrypt = new Encrypt_non_mcrypt_test_Encrypt();
	}

	// --------------------------------------------------------------------

	public function test_key_handling_without_mcrypt()
	{
		$this->assertSame('', $this->encrypt->encryption_key);
		$this->assertSame(md5('explicit-key'), $this->encrypt->get_key('explicit-key'));

		$this->assertSame($this->encrypt, $this->encrypt->set_key('raw-key'));
		$this->assertSame('raw-key', $this->encrypt->encryption_key);
		$this->assertSame('raw-key', $this->encrypt->get_key());

		$this->encrypt->set_key('');
		$this->ci_set_config('encryption_key', 'configured-key');
		$this->assertSame(md5('configured-key'), $this->encrypt->get_key());
	}

	// --------------------------------------------------------------------

	public function test_hash_helpers_without_mcrypt()
	{
		$this->assertSame(hash('sha1', 'test'), $this->encrypt->hash('test'));

		$this->encrypt->set_hash('sha256');
		$this->assertSame(hash('sha256', 'test'), $this->encrypt->hash('test'));

		$this->encrypt->set_hash('not-a-real-algorithm');
		$this->assertSame(hash('sha1', 'test'), $this->encrypt->hash('test'));
	}

	// --------------------------------------------------------------------

	public function test_cipher_and_mode_setters_without_mcrypt()
	{
		$this->assertSame($this->encrypt, $this->encrypt->set_cipher('custom-cipher'));
		$this->assertSame('custom-cipher', $this->encrypt->get_cipher());

		$this->assertSame($this->encrypt, $this->encrypt->set_mode('custom-mode'));
		$this->assertSame('custom-mode', $this->encrypt->get_mode());
	}

	// --------------------------------------------------------------------

	public function test_decode_and_legacy_encoding_reject_invalid_input()
	{
		$this->assertFalse($this->encrypt->decode('not valid base64!'));
		$this->assertFalse($this->encrypt->decode('***'));

		// Pass an explicit mode so MCRYPT_MODE_ECB is not required on PHP 8.2.
		$this->assertFalse($this->encrypt->encode_from_legacy('invalid!base64', 'ecb'));
	}

	// --------------------------------------------------------------------

	public function test_cipher_noise_helpers_are_reversible_without_mcrypt()
	{
		$data = 'binary-ish payload';
		$key = 'noise-key';

		$encoded = $this->encrypt->add_cipher_noise($data, $key);
		$this->assertNotSame($data, $encoded);
		$this->assertSame($data, $this->encrypt->remove_cipher_noise($encoded, $key));
	}

	// --------------------------------------------------------------------

	public function test_xor_merge_uses_configured_hash_algorithm()
	{
		$input = 'abc';
		$expected = '';
		$hash = hash('sha1', 'xor-key');
		for ($i = 0, $length = strlen($input); $i < $length; $i++)
		{
			$expected .= $input[$i] ^ $hash[$i % strlen($hash)];
		}

		$this->assertSame($expected, $this->encrypt->xor_merge($input, 'xor-key'));

		$this->encrypt->set_hash('sha256');
		$hash = hash('sha256', 'xor-key');
		$expected = '';
		for ($i = 0, $length = strlen($input); $i < $length; $i++)
		{
			$expected .= $input[$i] ^ $hash[$i % strlen($hash)];
		}

		$this->assertSame($expected, $this->encrypt->xor_merge($input, 'xor-key'));
	}

	// --------------------------------------------------------------------

	public function test_null_inputs_do_not_emit_php_errors()
	{
		$this->ci_set_config('encryption_key', 'configured-key');

		$output = $this->ci_call_without_php_errors(function ()
		{
			$encrypt = new Encrypt_null_input_Encrypt();
			$set = $encrypt->set_key(NULL);
			$noise = $encrypt->add_cipher_noise(NULL, NULL);
			$denoised = $encrypt->remove_cipher_noise(NULL, NULL);
			$encrypt->set_mode('cbc');
			$legacy = $encrypt->encode_from_legacy(NULL, 'ecb');

			return array(
				$set === $encrypt,
				$encrypt->encryption_key,
				$encrypt->get_key(),
				$encrypt->get_key(NULL),
				$encrypt->hash(NULL),
				$encrypt->decode(NULL),
				$noise,
				$denoised,
				$legacy,
				$encrypt->call_strlen(NULL),
				$encrypt->call_substr(NULL, 0, 2),
				$encrypt->call_substr(NULL, 0)
			);
		});

		$this->assertTrue($output[0]);
		$this->assertSame('', $output[1]);
		$this->assertSame(md5('configured-key'), $output[2]);
		$this->assertSame(md5(''), $output[3]);
		$this->assertSame(hash('sha1', ''), $output[4]);
		$this->assertFalse($output[5]);
		$this->assertSame('', $output[6]);
		$this->assertSame('', $output[7]);
		$this->assertFalse($output[8]);
		$this->assertSame(0, $output[9]);
		$this->assertSame('', $output[10]);
		$this->assertSame('', $output[11]);
	}

	// --------------------------------------------------------------------

	public function test_get_key_rejects_null_configured_key_without_php_errors()
	{
		$this->ci_set_config('encryption_key', NULL);
		$encrypt = new Encrypt_null_input_Encrypt();

		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			if (error_reporting() & $severity)
			{
				$errors[] = $severity.': '.$message;
			}
			return TRUE;
		});

		$message = NULL;
		try
		{
			$encrypt->get_key();
		}
		catch (RuntimeException $e)
		{
			$message = $e->getMessage();
		}

		restore_error_handler();

		$this->assertSame(
			'CI Error: In order to use the encryption class requires that you set an encryption key in your config file.',
			$message
		);
		$this->assertSame(array(), $errors);
	}

}

class Encrypt_null_input_Encrypt extends Encrypt_non_mcrypt_test_Encrypt {

	public function mcrypt_decode($data, $key)
	{
		return FALSE;
	}

	public function call_strlen($str)
	{
		return self::strlen($str);
	}

	public function call_substr($str, $start, $length = NULL)
	{
		return self::substr($str, $start, $length);
	}
}
