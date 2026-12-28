<?php

function ci_standard_bootstrap_tests()
{
	ci_test_assert_true(function_exists('array_column'));
	ci_test_assert_true(function_exists('hex2bin'));
}

// ------------------------------------------------------------------------

function ci_standard_array_column_tests()
{
	// Basic tests

	$input = array(
		array(
			'id' => 1,
			'first_name' => 'John',
			'last_name' => 'Doe'
		),
		array(
			'id' => 2,
			'first_name' => 'Sally',
			'last_name' => 'Smith'
		),
		array(
			'id' => 3,
			'first_name' => 'Jane',
			'last_name' => 'Jones'
		)
	);

	// Ensure internal array position doesn't break it
	next($input);

	ci_test_assert_equals(
		array('John', 'Sally', 'Jane'),
		array_column($input, 'first_name')
	);

	ci_test_assert_equals(
		array(1, 2, 3),
		array_column($input, 'id')
	);

	ci_test_assert_equals(
		array(
			1 => 'Doe',
			2 => 'Smith',
			3 => 'Jones'
		),
		array_column($input, 'last_name', 'id')
	);

	ci_test_assert_equals(
		array(
			'John' => 'Doe',
			'Sally' => 'Smith',
			'Jane' => 'Jones'
		),
		array_column($input, 'last_name', 'first_name')
	);

	// Object key search

	$f = new Foo();
	$b = new Bar();

	ci_test_assert_equals(
		array('Doe', 'Smith', 'Jones'),
		array_column($input, $f)
	);

	ci_test_assert_equals(
		array(
			'John' => 'Doe',
			'Sally' => 'Smith',
			'Jane' => 'Jones'
		),
		array_column($input, $f, $b)
	);

	// NULL parameters

	$input = array(
		456 => array(
			'id' => '3',
			'title' => 'Foo',
			'date' => '2013-03-25'
		),
		457 => array(
			'id' => '5',
			'title' => 'Bar',
			'date' => '2012-05-20'
		)
	);

	ci_test_assert_equals(
		array(
			3 => array(
				'id' => '3',
				'title' => 'Foo',
				'date' => '2013-03-25'
			),
			5 => array(
				'id' => '5',
				'title' => 'Bar',
				'date' => '2012-05-20'
			)
		),
		array_column($input, NULL, 'id')
	);

	ci_test_assert_equals(
		array(
			array(
				'id' => '3',
				'title' => 'Foo',
				'date' => '2013-03-25'
			),
			array(
				'id' => '5',
				'title' => 'Bar',
				'date' => '2012-05-20'
			)
		),
		array_column($input, NULL, 'foo')
	);

	ci_test_assert_equals(
		array(
			array(
				'id' => '3',
				'title' => 'Foo',
				'date' => '2013-03-25'
			),
			array(
				'id' => '5',
				'title' => 'Bar',
				'date' => '2012-05-20'
			)
		),
		array_column($input, NULL)
	);

	// Data types

	$fh = fopen(__FILE__, 'r', TRUE);
	$stdClass = new stdClass();
	$input = array(
		array(
			'id' => 1,
			'value' => $stdClass
		),
		array(
			'id' => 2,
			'value' => 34.2345
		),
		array(
			'id' => 3,
			'value' => TRUE
		),
		array(
			'id' => 4,
			'value' => FALSE
		),
		array(
			'id' => 5,
			'value' => NULL
		),
		array(
			'id' => 6,
			'value' => 1234
		),
		array(
			'id' => 7,
			'value' => 'Foo'
		),
		array(
			'id' => 8,
			'value' => $fh
		)
	);

	ci_test_assert_equals(
		array(
			$stdClass,
			34.2345,
			TRUE,
			FALSE,
			NULL,
			1234,
			'Foo',
			$fh
		),
		array_column($input, 'value')
	);

	ci_test_assert_equals(
		array(
			1 => $stdClass,
			2 => 34.2345,
			3 => TRUE,
			4 => FALSE,
			5 => NULL,
			6 => 1234,
			7 => 'Foo',
			8 => $fh
		),
		array_column($input, 'value', 'id')
	);

	// Numeric column keys

	$input = array(
		array('aaa', '111'),
		array('bbb', '222'),
		array('ccc', '333', -1 => 'ddd')
	);

	ci_test_assert_equals(
		array('111', '222', '333'),
		array_column($input, 1)
	);

	ci_test_assert_equals(
		array(
			'aaa' => '111',
			'bbb' => '222',
			'ccc' => '333'
		),
		array_column($input, 1, 0)
	);

	ci_test_assert_equals(
		array(
			'aaa' => '111',
			'bbb' => '222',
			'ccc' => '333'
		),
		array_column($input, 1, 0.123)
	);

	ci_test_assert_equals(
		array(
			0 => '111',
			1 => '222',
			'ddd' => '333'
		),
		array_column($input, 1, -1)
	);

	// Non-existing columns

	ci_test_assert_equals(array(), array_column($input, 2));
	ci_test_assert_equals(array(), array_column($input, 'foo'));
	ci_test_assert_equals(
		array('aaa', 'bbb', 'ccc'),
		array_column($input, 0, 'foo')
	);
	ci_test_assert_equals(array(), array_column($input, 3.14));

	// One-dimensional array
	ci_test_assert_equals(array(), array_column(array('foo', 'bar', 'baz'), 1));

	// Columns not present in all rows

	$input = array(
		array('a' => 'foo', 'b' => 'bar', 'e' => 'bbb'),
		array('a' => 'baz', 'c' => 'qux', 'd' => 'aaa'),
		array('a' => 'eee', 'b' => 'fff', 'e' => 'ggg')
	);

	ci_test_assert_equals(
		array('qux'),
		array_column($input, 'c')
	);

	ci_test_assert_equals(
		array('baz' => 'qux'),
		array_column($input, 'c', 'a')
	);

	ci_test_assert_equals(
		array(
			0 => 'foo',
			'aaa' => 'baz',
			1 => 'eee'
		),
		array_column($input, 'a', 'd')
	);

	ci_test_assert_equals(
		array(
			'bbb' => 'foo',
			0 => 'baz',
			'ggg' => 'eee'
		),
		array_column($input, 'a', 'e')
	);

	ci_test_assert_equals(
		array('bar', 'fff'),
		array_column($input, 'b')
	);

	ci_test_assert_equals(
		array(
			'foo' => 'bar',
			'eee' => 'fff'
		),
		array_column($input, 'b', 'a')
	);
}

// ------------------------------------------------------------------------

function ci_standard_hex2bin_tests()
{
	ci_test_assert_equals("\x03\x04", hex2bin("0304"));
	ci_test_assert_equals('', hex2bin(''));
	ci_test_assert_equals("\x01\x02\x03", hex2bin(new FooHex()));
}

class Foo {

	public function __toString()
	{
		return 'last_name';
	}
}

class Bar {

	public function __toString()
	{
		return 'first_name';
	}
}

class FooHex {

	public function __toString()
	{
		return '010203';
	}
}
