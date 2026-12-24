<?php
/**
 * @requires extension mcrypt
 */
class Encrypt_test extends CI_TestCase {

	protected $encrypt;
	protected $msg;

	public function set_up()
	{
		if ( ! extension_loaded('mcrypt'))
		{
			return;
		}
		elseif (version_compare(PHP_VERSION, '7.1.0-alpha', '>='))
		{
			return $this->markTestSkipped('ext/mcrypt is deprecated since PHP 7.1 and will generate notices here.');
		}

		$this->encrypt = new Mock_Libraries_Encrypt();
		$this->ci_instance_var('encrypt', $this->encrypt);

		$this->ci_set_config('encryption_key', "Encryptin'glike@boss!");
		$this->msg = 'My secret message';
	}

	// --------------------------------------------------------------------

	public function test_encode()
	{
		$this->assertNotEquals($this->msg, $this->encrypt->encode($this->msg));
	}

	// --------------------------------------------------------------------

	public function test_decode()
	{
		$encoded_msg = $this->encrypt->encode($this->msg);
		$this->assertEquals($this->msg, $this->encrypt->decode($encoded_msg));
	}

	// --------------------------------------------------------------------

	public function test_optional_key()
	{
		$key = 'Ohai!ù0129°03182%HD1892P0';
		$encoded_msg = $this->encrypt->encode($this->msg, $key);
		$this->assertEquals($this->msg, $this->encrypt->decode($encoded_msg, $key));
	}

	// --------------------------------------------------------------------

	public function test_default_cipher()
	{
		$this->assertEquals('rijndael-256', $this->encrypt->get_cipher());
	}

	// --------------------------------------------------------------------

	public function test_set_cipher()
	{
		$this->encrypt->set_cipher(MCRYPT_BLOWFISH);
		$this->assertEquals('blowfish', $this->encrypt->get_cipher());
	}

	// --------------------------------------------------------------------

	public function test_default_mode()
	{
		$this->assertEquals('cbc', $this->encrypt->get_mode());
	}

	// --------------------------------------------------------------------

	public function test_set_mode()
	{
		$this->encrypt->set_mode(MCRYPT_MODE_CFB);
		$this->assertEquals('cfb', $this->encrypt->get_mode());
	}


	// --------------------------------------------------------------------

	public function test_set_key()
	{
		$key = str_repeat('k', 32);
		$this->assertSame($this->encrypt, $this->encrypt->set_key($key));
		$this->assertSame($key, $this->encrypt->encryption_key);

		$encoded = $this->encrypt->encode($this->msg);
		$this->assertSame($this->msg, $this->encrypt->decode($encoded));
	}

	// --------------------------------------------------------------------

	public function test_set_hash()
	{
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
		$key = $this->encrypt->get_key('another key');
		$encoded = $this->encrypt->mcrypt_encode($this->msg, $key);

		$this->assertNotEquals($this->msg, $encoded);
		$this->assertSame($this->msg, $this->encrypt->mcrypt_decode($encoded, $key));
		$this->assertFalse($this->encrypt->mcrypt_decode('short', $key));
	}

	// --------------------------------------------------------------------

	public function test_encode_from_legacy_rejects_invalid_characters()
	{
		$this->assertFalse($this->encrypt->encode_from_legacy('invalid!base64'));
	}

}
