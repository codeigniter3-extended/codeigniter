<?php
/**
 * Isolated Mcrypt shim and CI_Encrypt test cases for PHP versions without
 * ext/mcrypt. The shim only provides a reversible transformation so the
 * CI_Encrypt key, encoding, legacy, and configuration code paths can be
 * exercised on PHP 8.2; it is not intended to emulate real cryptography.
 */

defined('BASEPATH') OR exit('No direct script access allowed');

defined('MCRYPT_RIJNDAEL_256') OR define('MCRYPT_RIJNDAEL_256', 'rijndael-256');
defined('MCRYPT_BLOWFISH') OR define('MCRYPT_BLOWFISH', 'blowfish');
defined('MCRYPT_MODE_CBC') OR define('MCRYPT_MODE_CBC', 'cbc');
defined('MCRYPT_MODE_CFB') OR define('MCRYPT_MODE_CFB', 'cfb');
defined('MCRYPT_MODE_ECB') OR define('MCRYPT_MODE_ECB', 'ecb');
defined('MCRYPT_DEV_URANDOM') OR define('MCRYPT_DEV_URANDOM', 0);

if ( ! function_exists('mcrypt_get_iv_size'))
{
	function mcrypt_get_iv_size($cipher, $mode)
	{
		return 16;
	}
}

if ( ! function_exists('mcrypt_create_iv'))
{
	function mcrypt_create_iv($size, $source = MCRYPT_DEV_URANDOM)
	{
		$size = (int) $size;
		$iv = '';

		if (function_exists('random_bytes'))
		{
			return random_bytes($size);
		}
		elseif (function_exists('openssl_random_pseudo_bytes'))
		{
			return openssl_random_pseudo_bytes($size);
		}

		while (strlen($iv) < $size)
		{
			$iv .= hash('sha256', uniqid(mt_rand(), TRUE), TRUE);
		}

		return substr($iv, 0, $size);
	}
}

function ci_encrypt_shim_stream($cipher, $key, $mode, $iv, $length)
{
	$stream = '';
	$counter = 0;

	while (strlen($stream) < $length)
	{
		$stream .= hash('sha256', $cipher."\0".$key."\0".$mode."\0".$iv."\0".pack('N', $counter++), TRUE);
	}

	return substr($stream, 0, $length);
}

if ( ! function_exists('mcrypt_encrypt'))
{
	function mcrypt_encrypt($cipher, $key, $data, $mode, $iv)
	{
		$data = (string) $data;
		$key = (string) $key;
		$iv = (string) $iv;
		$stream = ci_encrypt_shim_stream($cipher, $key, $mode, $iv, strlen($data));
		$result = '';

		for ($i = 0, $length = strlen($data); $i < $length; $i++)
		{
			$result .= $data[$i] ^ $stream[$i];
		}

		return $result;
	}
}

if ( ! function_exists('mcrypt_decrypt'))
{
	function mcrypt_decrypt($cipher, $key, $data, $mode, $iv)
	{
		return mcrypt_encrypt($cipher, $key, $data, $mode, $iv);
	}
}

function log_message($level, $message)
{
	return TRUE;
}

function config_item($item)
{
	return ($item === 'encryption_key' && isset($GLOBALS['ci_test_encryption_key']))
		? $GLOBALS['ci_test_encryption_key']
		: NULL;
}

function show_error($message, $status_code = 500, $heading = 'An Error Was Encountered')
{
	throw new RuntimeException('CI Error: '.$message);
}

require_once BASEPATH.'libraries/Encrypt.php';
require_once PROJECT_BASE.'tests/mocks/libraries/encrypt.php';

function ci_encrypt_mcrypt_case($case)
{
	$GLOBALS['ci_test_encryption_key'] = "Encryptin'glike@boss!";
	$encrypt = new Mock_Libraries_Encrypt();
	$msg = 'My secret message';

	switch ($case)
	{
		case 'test_encode':
			ci_test_assert_not_equals($msg, $encrypt->encode($msg));
			break;

		case 'test_decode':
			$encoded_msg = $encrypt->encode($msg);
			ci_test_assert_equals($msg, $encrypt->decode($encoded_msg));
			break;

		case 'test_optional_key':
			$key = 'Ohai!ù0129°03182%HD1892P0';
			$encoded_msg = $encrypt->encode($msg, $key);
			ci_test_assert_equals($msg, $encrypt->decode($encoded_msg, $key));
			break;

		case 'test_default_cipher':
			ci_test_assert_equals('rijndael-256', $encrypt->get_cipher());
			break;

		case 'test_set_cipher':
			$encrypt->set_cipher(MCRYPT_BLOWFISH);
			ci_test_assert_equals('blowfish', $encrypt->get_cipher());
			break;

		case 'test_default_mode':
			ci_test_assert_equals('cbc', $encrypt->get_mode());
			break;

		case 'test_set_mode':
			$encrypt->set_mode(MCRYPT_MODE_CFB);
			ci_test_assert_equals('cfb', $encrypt->get_mode());
			break;

		case 'test_set_key':
			$key = str_repeat('k', 32);
			ci_test_assert_same($encrypt, $encrypt->set_key($key));
			ci_test_assert_same($key, $encrypt->encryption_key);
			ci_test_assert_same($msg, $encrypt->decode($encrypt->encode($msg)));
			break;

		case 'test_set_hash':
			ci_test_assert_same(hash('sha1', 'test'), $encrypt->hash('test'));
			$encrypt->set_hash('sha256');
			ci_test_assert_same(hash('sha256', 'test'), $encrypt->hash('test'));
			$encrypt->set_hash('not-a-valid-algo');
			ci_test_assert_same(hash('sha1', 'test'), $encrypt->hash('test'));
			break;

		case 'test_mcrypt_encode_decode_roundtrip':
			$key = $encrypt->get_key('another key');
			$encoded = $encrypt->mcrypt_encode($msg, $key);
			ci_test_assert_not_equals($msg, $encoded);
			ci_test_assert_same($msg, $encrypt->mcrypt_decode($encoded, $key));
			ci_test_assert_false($encrypt->mcrypt_decode('short', $key));
			break;

		case 'test_encode_from_legacy_rejects_invalid_characters':
			ci_test_assert_false($encrypt->encode_from_legacy('invalid!base64'));
			break;

		default:
			throw new InvalidArgumentException('Unknown CI_Encrypt test case: '.$case);
	}
}
