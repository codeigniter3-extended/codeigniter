<?php

class Inflector_helper_test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('inflector');
	}

	public function test_singular()
	{
		$strs = array(
			'tellies'      => 'telly',
			'smellies'     => 'smelly',
			'abjectnesses' => 'abjectness',
			'smells'       => 'smell',
			'equipment'    => 'equipment'
		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, singular($str));
		}
	}

	// --------------------------------------------------------------------

	public function test_plural()
	{
		$strs = array(
			'telly'      => 'tellies',
			'smelly'     => 'smellies',
			'abjectness' => 'abjectnesses', // ref : http://en.wiktionary.org/wiki/abjectnesses
			'smell'      => 'smells',
			'witch'      => 'witches',
			'equipment'  => 'equipment'
		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, plural($str));
		}
	}

	// --------------------------------------------------------------------

	public function test_camelize()
	{
		$strs = array(
			'this is the string'	=> 'thisIsTheString',
			'this is another one'   => 'thisIsAnotherOne',
			'i-am-playing-a-trick'  => 'i-am-playing-a-trick',
			'what_do_you_think-yo?' => 'whatDoYouThink-yo?',
		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, camelize($str));
		}
	}

	// --------------------------------------------------------------------

	public function test_underscore()
	{
		$strs = array(
			'this is the string'    => 'this_is_the_string',
			'this is another one'   => 'this_is_another_one',
			'i-am-playing-a-trick'  => 'i-am-playing-a-trick',
			'what_do_you_think-yo?' => 'what_do_you_think-yo?',
		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, underscore($str));
		}
	}

	// --------------------------------------------------------------------

	public function test_humanize()
	{
		$strs = array(
			'this_is_the_string'    => 'This Is The String',
			'this_is_another_one'   => 'This Is Another One',
			'i-am-playing-a-trick'  => 'I-am-playing-a-trick',
			'what_do_you_think-yo?' => 'What Do You Think-yo?',
		);

		foreach ($strs as $str => $expect)
		{
			$this->assertEquals($expect, humanize($str));
		}

		$slash = $this->ci_call_without_php_errors(function ()
		{
			return humanize('hello/world', '/');
		});
		$dot = $this->ci_call_without_php_errors(function ()
		{
			return humanize('hello.world', '.');
		});

		$this->assertSame('Hello World', $slash);
		$this->assertSame('Hello World', $dot);
	}

	// --------------------------------------------------------------------

	public function test_ordinal_format()
	{
		$expected = array(
			1 => '1st',
			2 => '2nd',
			3 => '3rd',
			4 => '4th',
			5 => '5th',
			10 => '10th',
			11 => '11th',
			12 => '12th',
			13 => '13th',
			14 => '14th',
			21 => '21st',
			22 => '22nd',
			23 => '23rd',
			24 => '24th',
			100 => '100th',
			101 => '101st',
			111 => '111th',
			112 => '112th',
			113 => '113th',
			121 => '121st',
			1001 => '1001st'
		);

		foreach ($expected as $number => $expect)
		{
			$this->assertSame($expect, ordinal_format($number));
		}

		// Strings containing only digits are formatted too
		$this->assertSame('1st', ordinal_format('1'));

		// Invalid values are returned unchanged
		$this->assertSame(0, ordinal_format(0));
		$this->assertSame(-1, ordinal_format(-1));
		$this->assertSame('abc', ordinal_format('abc'));
		$this->assertSame('', ordinal_format(''));
		$this->assertSame('12abc', ordinal_format('12abc'));
	}

	// --------------------------------------------------------------------

	public function test_word_is_countable()
	{
		$this->assertTrue(word_is_countable('cat'));
		$this->assertTrue(word_is_countable('Person'));
		$this->assertFalse(word_is_countable('equipment'));
		$this->assertFalse(word_is_countable('DATA'));
		$this->assertFalse(word_is_countable('fish'));
	}

	// --------------------------------------------------------------------

	public function test_deprecated_is_countable_alias()
	{
		if (version_compare(PHP_VERSION, '7.3.0', '>='))
		{
			if (is_php('7.3') && ! is_php('8.0'))
			{
				$this->markTestSkipped('PHP < 8.0 cannot hide native functions while redeclaring the compatibility alias.');
			}

			$assertions = var_export(PROJECT_BASE.'tests/mocks/compat_assertions.php', TRUE);
			$baspath = var_export(PROJECT_BASE.'system/', TRUE);
			$helper = var_export(PROJECT_BASE.'system/helpers/inflector_helper.php', TRUE);

			$script = <<<PHP
require {$assertions};
define('BASEPATH', {$baspath});
define('MB_ENABLED', FALSE);
require {$helper};

\$errors = array();
set_error_handler(function (\$severity, \$message, \$file, \$line) use (&\$errors)
{
	\$errors[] = array(\$severity, \$message);
	return TRUE;
});

\$countable = is_countable('cat');
\$uncountable = is_countable('equipment');

restore_error_handler();

ci_test_assert_true(\$countable);
ci_test_assert_false(\$uncountable);
ci_test_assert_same(2, count(\$errors));

\$expected = 'is_countable() is a native PHP function since version 7.3.0; use word_is_countable() instead';
foreach (\$errors as \$error)
{
	ci_test_assert_same(E_USER_WARNING, \$error[0]);
	ci_test_assert_same(\$expected, \$error[1]);
}

ci_test_finish();
PHP;

			$result = $this->assert_php_cli_checks($script, array(
				'disable_functions' => 'is_countable'
			));
			$this->assertTrue($result['checks'] >= 6, 'Expected at least 6 checks, got '.$result['checks']);
			return;
		}

		$errors = array();
		set_error_handler(function ($severity, $message, $file, $line) use (&$errors)
		{
			$errors[] = array($severity, $message);
			return TRUE;
		});

		$countable = is_countable('cat');
		$uncountable = is_countable('equipment');

		restore_error_handler();

		$this->assertTrue($countable);
		$this->assertFalse($uncountable);
		$this->assertSame(2, count($errors));

		$expected = 'is_countable() is a native PHP function since version 7.3.0; use word_is_countable() instead';
		foreach ($errors as $error)
		{
			$this->assertSame(E_USER_WARNING, $error[0]);
			$this->assertSame($expected, $error[1]);
		}
	}

	// --------------------------------------------------------------------

	public function test_null_and_empty_inflector_inputs_without_php_errors()
	{
		$camel_null = $this->ci_call_without_php_errors(function ()
		{
			return camelize(NULL);
		});
		$camel_empty = $this->ci_call_without_php_errors(function ()
		{
			return camelize('');
		});
		$underscore_null = $this->ci_call_without_php_errors(function ()
		{
			return underscore(NULL);
		});
		$underscore_empty = $this->ci_call_without_php_errors(function ()
		{
			return underscore('');
		});
		$human_null = $this->ci_call_without_php_errors(function ()
		{
			return humanize(NULL, NULL);
		});
		$human_empty_separator = $this->ci_call_without_php_errors(function ()
		{
			return humanize('hello_world', '');
		});
		$countable_null = $this->ci_call_without_php_errors(function ()
		{
			return word_is_countable(NULL);
		});

		$this->assertSame('', $camel_null);
		$this->assertSame('', $camel_empty);
		$this->assertSame('', $underscore_null);
		$this->assertSame('', $underscore_empty);
		$this->assertSame('', $human_null);
		$this->assertSame('Hello_world', $human_empty_separator);
		$this->assertTrue($countable_null);
	}

	// --------------------------------------------------------------------

	public function test_scalar_inflector_inputs_without_php_errors()
	{
		$result = $this->ci_call_without_php_errors(function ()
		{
			return array(
				'camel_int' => camelize(123),
				'camel_true' => camelize(TRUE),
				'underscore_int' => underscore(123),
				'underscore_false' => underscore(FALSE),
				'human_int' => humanize(123, 0),
				'human_zero_separator' => humanize('hello_world', 0),
				'human_false_separator' => humanize('hello_world', FALSE),
				'countable_zero' => word_is_countable(0),
				'countable_int' => word_is_countable(123)
			);
		});

		$this->assertSame('123', $result['camel_int']);
		$this->assertSame('1', $result['camel_true']);
		$this->assertSame('123', $result['underscore_int']);
		$this->assertSame('', $result['underscore_false']);
		$this->assertSame('123', $result['human_int']);
		$this->assertSame('Hello_world', $result['human_zero_separator']);
		$this->assertSame('Hello_world', $result['human_false_separator']);
		$this->assertTrue($result['countable_zero']);
		$this->assertTrue($result['countable_int']);
	}

}
