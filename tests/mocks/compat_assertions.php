<?php
/**
 * Minimal standalone assertion helpers for PHP CLI subprocess tests.
 *
 * Some compatibility fallbacks cannot be loaded in the main PHPUnit process
 * because their native counterparts already exist. These helpers let fixture
 * scripts assert behavior in an isolated PHP CLI process and report failures
 * back as JSON.
 */

$GLOBALS['ci_test_checks'] = 0;
$GLOBALS['ci_test_failures'] = array();

function ci_test_record($passed, $message = '', $expected = NULL, $actual = NULL, $include_values = FALSE)
{
	$GLOBALS['ci_test_checks']++;
	if ($passed)
	{
		return;
	}

	$failure = array(
		'check'   => $GLOBALS['ci_test_checks'],
		'message' => (string) $message
	);

	if ($include_values)
	{
		$failure['expected'] = base64_encode(var_export($expected, TRUE));
		$failure['actual'] = base64_encode(var_export($actual, TRUE));
	}

	$GLOBALS['ci_test_failures'][] = $failure;
}

function ci_test_assert_true($condition, $message = '')
{
	ci_test_record($condition === TRUE, $message, TRUE, $condition, TRUE);
}

function ci_test_assert_false($condition, $message = '')
{
	ci_test_record($condition === FALSE, $message, FALSE, $condition, TRUE);
}

function ci_test_assert_equals($expected, $actual, $message = '')
{
	ci_test_record($expected == $actual, $message, $expected, $actual, TRUE);
}

function ci_test_assert_not_equals($expected, $actual, $message = '')
{
	ci_test_record($expected != $actual, $message, $expected, $actual, TRUE);
}

function ci_test_assert_same($expected, $actual, $message = '')
{
	ci_test_record($expected === $actual, $message, $expected, $actual, TRUE);
}

function ci_test_assert_not_same($expected, $actual, $message = '')
{
	ci_test_record($expected !== $actual, $message, $expected, $actual, TRUE);
}

function ci_test_assert_null($actual, $message = '')
{
	ci_test_record($actual === NULL, $message, NULL, $actual, TRUE);
}

function ci_test_assert_internal_type($type, $actual, $message = '')
{
	if ($type === 'resource')
	{
		$passed = is_resource($actual);
	}
	else
	{
		$passed = (gettype($actual) === $type);
	}

	ci_test_record($passed, $message, $type, gettype($actual), TRUE);
}

function ci_test_finish()
{
	echo json_encode(array(
		'checks'   => $GLOBALS['ci_test_checks'],
		'failures' => $GLOBALS['ci_test_failures']
	));

	exit(empty($GLOBALS['ci_test_failures']) ? 0 : 1);
}
