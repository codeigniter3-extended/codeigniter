<?php

class standard_test extends CI_TestCase {

	public function test_bootstrap()
	{
		$this->skip_if_native_fallback_unavailable('5.5');
		$disabled = (is_php('5.4') && ! is_php('8.0'))
			? 'array_column'
			: 'array_column,hex2bin';
		$this->run_standard_fallback_case('ci_standard_bootstrap_tests', 2, $disabled);
	}

	// ------------------------------------------------------------------------

	/**
	 * array_column() test
	 *
	 * Borrowed from PHP's own tests
	 */
	public function test_array_column()
	{
		$this->skip_if_native_fallback_unavailable('5.5');
		$disabled = (is_php('5.4') && ! is_php('8.0'))
			? 'array_column'
			: 'array_column,hex2bin';
		$this->run_standard_fallback_case('ci_standard_array_column_tests', 26, $disabled);
	}

	// ------------------------------------------------------------------------

	/**
	 * hex2bin() tests
	 */
	public function test_hex2bin()
	{
		$this->skip_if_native_fallback_unavailable('5.4');
		$this->run_standard_fallback_case('ci_standard_hex2bin_tests', 3, 'array_column,hex2bin');
	}

	// ------------------------------------------------------------------------

	/**
	 * Native functions cannot be hidden from function_exists() on PHP < 8.0.
	 *
	 * @param	string	$native_version	Version that introduced the native functions
	 * @return	void
	 */
	private function skip_if_native_fallback_unavailable($native_version)
	{
		if (is_php($native_version) && ! is_php('8.0'))
		{
			$this->markTestSkipped('PHP < 8.0 cannot hide native functions while redeclaring the compatibility fallbacks.');
		}
	}

	// ------------------------------------------------------------------------

	/**
	 * Run the compatibility fallback in an isolated PHP CLI process, forcing
	 * is_php() to report an older version and disabling the native functions.
	 *
	 * @param	string	$function	Fixture assertion function
	 * @param	int	$min_checks	Minimum expected assertion count
	 * @param	string	$disabled	Comma-separated native functions to disable
	 * @return	void
	 */
	private function run_standard_fallback_case($function, $min_checks, $disabled)
	{
		$assertions = var_export(PROJECT_BASE.'tests/mocks/compat_assertions.php', TRUE);
		$baspath = var_export(PROJECT_BASE.'system/', TRUE);
		$compat = var_export(PROJECT_BASE.'system/core/compat/standard.php', TRUE);
		$fixture = var_export(PROJECT_BASE.'tests/mocks/compat/standard_fallback.php', TRUE);

		$script = <<<PHP
require {$assertions};
define('BASEPATH', {$baspath});
function is_php(\$version) { return FALSE; }
require {$compat};
require {$fixture};
{$function}();
ci_test_finish();
PHP;

		$result = $this->assert_php_cli_checks($script, array(
			'disable_functions' => $disabled
		));

		$this->assertTrue(
			$result['checks'] >= $min_checks,
			'Expected at least '.$min_checks.' checks, got '.$result['checks']
		);
	}

}
