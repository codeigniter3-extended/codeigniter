<?php

class password_test extends CI_TestCase {

	public function test_bootstrap()
	{
		// defined as of HHVM 2.3.0, which is also when they introduce password_*() as well
		if (defined('HHVM_VERSION'))
		{
			$this->markTestSkipped('HHVM 2.3.0+ already has it');
		}
		elseif ( ! defined('CRYPT_BLOWFISH') OR CRYPT_BLOWFISH !== 1)
		{
			$this->markTestSkipped('CRYPT_BLOWFISH is not available');
		}

		$this->assertTrue(defined('PASSWORD_BCRYPT'));
		$this->assertTrue(defined('PASSWORD_DEFAULT'));
		if ( ! is_php('7.4'))
		{
			$this->assertEquals(1, PASSWORD_BCRYPT);
		}
		$this->assertEquals(PASSWORD_BCRYPT, PASSWORD_DEFAULT);
		$this->assertTrue(function_exists('password_get_info'));
		$this->assertTrue(function_exists('password_hash'));
		$this->assertTrue(function_exists('password_needs_rehash'));
		$this->assertTrue(function_exists('password_verify'));
	}

	// ------------------------------------------------------------------------

	/**
	 * password_get_info() test
	 *
	 * Borrowed from PHP's own tests
	 */
	public function test_password_get_info()
	{
		$expected = array(
			'algo' => PASSWORD_BCRYPT,
			'algoName' => 'bcrypt',
			'options' => array('cost' => 10)
		);

		// default
		$this->assertEquals($expected, password_get_info('$2y$10$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y'));

		$expected['options']['cost'] = 11;

		// cost
		$this->assertEquals($expected, password_get_info('$2y$11$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y'));

		$expected = array(
			'algo' => is_php('7.4') ? NULL : 0,
			'algoName' => 'unknown',
			'options' => array()
		);

		// invalid length
		$this->assertEquals($expected, password_get_info('$2y$11$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100'));

		// non-bcrypt
		$this->assertEquals($expected, password_get_info('$1$rasmusle$rISCgZzpwk3UhDidwXvin0'));
	}

	// ------------------------------------------------------------------------

	/**
	 * password_hash() test
	 *
	 * Borrowed from PHP's own tests
	 */
	public function test_password_hash()
	{
		// FALSE is returned if no CSPRNG source is available
		if ( ! function_exists('random_bytes') && ! defined('MCRYPT_DEV_URANDOM')
			&& ! function_exists('openssl_random_pseudo_bytes')
			&& (DIRECTORY_SEPARATOR !== '/' OR ( ! is_readable('/dev/arandom') && ! is_readable('/dev/urandom')))
			)
		{
			$this->assertFalse(password_hash('foo', PASSWORD_BCRYPT));
		}
		else
		{
			$this->assertEquals(60, strlen(password_hash('foo', PASSWORD_BCRYPT)));
			$this->assertTrue(($hash = password_hash('foo', PASSWORD_BCRYPT)) === crypt('foo', $hash));
		}

		// Custom salt handling is deprecated since PHP 7.0 and ignored
		// (with a warning) since PHP 8.0. The fallback implementation covers
		// these deterministic vectors in the subprocess test below.
		if ( ! is_php('7.0'))
		{
			$this->assertEquals(
				'$2y$07$usesomesillystringfore2uDLvp1Ii2e./U9C8sBjqp8I90dH6hi',
				password_hash('rasmuslerdorf', PASSWORD_BCRYPT, array('cost' => 7, 'salt' => 'usesomesillystringforsalt'))
			);

			$this->assertEquals(
				'$2y$10$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y',
				password_hash('test', PASSWORD_BCRYPT, array('salt' => '123456789012345678901'.chr(0)))
			);
		}
	}

	// ------------------------------------------------------------------------

	/**
	 * password_needs_rehash() test
	 *
	 * Borrowed from PHP's own tests
	 */
	public function test_password_needs_rehash()
	{
		// invalid hash: always rehash
		$this->assertTrue(password_needs_rehash('', PASSWORD_BCRYPT));

		// valid, because it's an unknown algorithm
		$this->assertSame(is_php('7.4'), password_needs_rehash('', 0));

		// valid with same cost
		$this->assertFalse(password_needs_rehash('$2y$10$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y', PASSWORD_BCRYPT, array('cost' => 10)));

		// valid with same cost and additional parameters
		$this->assertFalse(password_needs_rehash('$2y$10$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y', PASSWORD_BCRYPT, array('cost' => 10, 'foo' => 3)));

		// invalid: different (lower) cost
		$this->assertTrue(password_needs_rehash('$2y$10$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y', PASSWORD_BCRYPT, array('cost' => 9)));

		// invalid: different (higher) cost
		$this->assertTrue(password_needs_rehash('$2y$10$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y', PASSWORD_BCRYPT, array('cost' => 11)));

		// valid with default cost (PHP 8.4 raised the bcrypt default from 10 to 12)
		$default_cost = is_php('8.4') ? 12 : 10;
		$this->assertFalse(password_needs_rehash('$2y$'.str_pad($default_cost, 2, '0', STR_PAD_LEFT).'$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y', PASSWORD_BCRYPT));

		// invalid: 'foo' is cast to 0
		$this->assertTrue(password_needs_rehash('$2y$10$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y', PASSWORD_BCRYPT, array('cost' => 'foo')));
	}

	// ------------------------------------------------------------------------

	/**
	 * password_verify() test
	 *
	 * Borrowed from PHP's own tests
	 */
	public function test_password_verify()
	{
		$this->assertFalse(password_verify(123, 123));
		$this->assertFalse(password_verify('foo', '$2a$07$usesomesillystringforsalt$'));
		$this->assertFalse(password_verify('rasmusler', '$2a$07$usesomesillystringfore2uDLvp1Ii2e./U9C8sBjqp8I90dH6hi'));
		$this->assertTrue(password_verify('rasmuslerdorf', '$2a$07$usesomesillystringfore2uDLvp1Ii2e./U9C8sBjqp8I90dH6hi'));
	}

	// ------------------------------------------------------------------------

	/**
	 * Exercise the compatibility fallback on PHP 8.2 with native password_*()
	 * functions disabled, using the legacy integer bcrypt algorithm value.
	 */
	public function test_compat_fallbacks_with_native_functions_disabled()
	{
		if (is_php('5.5') && ! is_php('8.0'))
		{
			$this->markTestSkipped('PHP < 8.0 cannot hide native functions while redeclaring the compatibility fallbacks.');
		}

		$assertions = var_export(PROJECT_BASE.'tests/mocks/compat_assertions.php', TRUE);
		$baspath = var_export(PROJECT_BASE.'system/', TRUE);
		$compat = var_export(PROJECT_BASE.'system/core/compat/password.php', TRUE);

		$script = <<<PHP
require {$assertions};
define('BASEPATH', {$baspath});
function is_php(\$version) { return FALSE; }
function log_message(\$level, \$message) { return TRUE; }
require {$compat};

\$bcrypt = 1;

ci_test_assert_true(function_exists('password_get_info'));
ci_test_assert_true(function_exists('password_hash'));
ci_test_assert_true(function_exists('password_needs_rehash'));
ci_test_assert_true(function_exists('password_verify'));
ci_test_assert_true(defined('PASSWORD_BCRYPT'));
ci_test_assert_true(defined('PASSWORD_DEFAULT'));
ci_test_assert_equals(PASSWORD_BCRYPT, PASSWORD_DEFAULT);

\$expected = array(
	'algo' => \$bcrypt,
	'algoName' => 'bcrypt',
	'options' => array('cost' => 10)
);
ci_test_assert_equals(\$expected, password_get_info('\$2y\$10\$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y'));

\$expected['options']['cost'] = 11;
ci_test_assert_equals(\$expected, password_get_info('\$2y\$11\$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y'));

\$expected = array(
	'algo' => 0,
	'algoName' => 'unknown',
	'options' => array()
);
ci_test_assert_equals(\$expected, password_get_info('\$2y\$11\$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100'));
ci_test_assert_equals(\$expected, password_get_info('\$1\$rasmusle\$rISCgZzpwk3UhDidwXvin0'));

ci_test_assert_equals(60, strlen(password_hash('foo', \$bcrypt)));
ci_test_assert_true((\$hash = password_hash('foo', \$bcrypt)) === crypt('foo', \$hash));
ci_test_assert_equals(
	'\$2y\$07\$usesomesillystringfore2uDLvp1Ii2e./U9C8sBjqp8I90dH6hi',
	password_hash('rasmuslerdorf', \$bcrypt, array('cost' => 7, 'salt' => 'usesomesillystringforsalt'))
);
ci_test_assert_equals(
	'\$2y\$10\$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y',
	password_hash('test', \$bcrypt, array('salt' => '123456789012345678901'.chr(0)))
);

ci_test_assert_true(password_needs_rehash('', \$bcrypt));
ci_test_assert_false(password_needs_rehash('', 0));
ci_test_assert_false(password_needs_rehash('\$2y\$10\$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y', \$bcrypt, array('cost' => 10)));
ci_test_assert_false(password_needs_rehash('\$2y\$10\$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y', \$bcrypt, array('cost' => 10, 'foo' => 3)));
ci_test_assert_true(password_needs_rehash('\$2y\$10\$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y', \$bcrypt, array('cost' => 9)));
ci_test_assert_true(password_needs_rehash('\$2y\$10\$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y', \$bcrypt, array('cost' => 11)));
ci_test_assert_false(password_needs_rehash('\$2y\$'.str_pad(10, 2, '0', STR_PAD_LEFT).'\$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y', \$bcrypt));
ci_test_assert_true(password_needs_rehash('\$2y\$10\$MTIzNDU2Nzg5MDEyMzQ1Nej0NmcAWSLR.oP7XOR9HD/vjUuOj100y', \$bcrypt, array('cost' => 'foo')));

ci_test_assert_false(password_verify(123, 123));
ci_test_assert_false(password_verify('foo', '\$2a\$07\$usesomesillystringforsalt\$'));
ci_test_assert_false(password_verify('rasmusler', '\$2a\$07\$usesomesillystringfore2uDLvp1Ii2e./U9C8sBjqp8I90dH6hi'));
ci_test_assert_true(password_verify('rasmuslerdorf', '\$2a\$07\$usesomesillystringfore2uDLvp1Ii2e./U9C8sBjqp8I90dH6hi'));

ci_test_finish();
PHP;

		$result = $this->assert_php_cli_checks($script, array(
			'disable_functions' => 'password_get_info,password_hash,password_needs_rehash,password_verify'
		));

		$this->assertTrue($result['checks'] >= 27, 'Expected at least 27 checks, got '.$result['checks']);
	}

}
