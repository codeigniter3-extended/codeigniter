<?php

class Utf8_null_inputs_test extends CI_TestCase {

	public function test_null_inputs_do_not_emit_php_errors()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function log_message(\$level, \$message) { return TRUE; }
function config_item(\$item) { return NULL; }
define('MB_ENABLED', TRUE);
define('ICONV_ENABLED', TRUE);
\$errors = array();
set_error_handler(function (\$severity, \$message) use (&\$errors)
{
	\$errors[] = \$severity.': '.\$message;
	return TRUE;
});
require BASEPATH.'core/Utf8.php';
\$utf8 = new CI_Utf8();
\$result = array(
	'enabled' => UTF8_ENABLED,
	'is_ascii' => \$utf8->is_ascii(NULL),
	'cleaned' => \$utf8->clean_string(NULL),
	'converted' => \$utf8->convert_to_utf8(NULL, 'UTF-8'),
	'errors' => \$errors
);
echo json_encode(\$result);
PHP;

		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertFalse($data['enabled']);
		$this->assertTrue($data['is_ascii']);
		$this->assertNull($data['cleaned']);
		$this->assertSame('', $data['converted']);
		$this->assertSame(array(), $data['errors']);
	}

	// --------------------------------------------------------------------

	public function test_null_inputs_with_iconv_only_no_php_errors()
	{
		if ( ! extension_loaded('iconv'))
		{
			$this->markTestSkipped('The iconv extension is not available.');
		}

		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function log_message(\$level, \$message) { return TRUE; }
function config_item(\$item) { return \$item === 'charset' ? 'UTF-8' : NULL; }
define('MB_ENABLED', FALSE);
define('ICONV_ENABLED', TRUE);
\$errors = array();
set_error_handler(function (\$severity, \$message) use (&\$errors)
{
	\$errors[] = \$severity.': '.\$message;
	return TRUE;
});
require BASEPATH.'core/Utf8.php';
\$utf8 = new CI_Utf8();
\$result = array(
	'enabled' => UTF8_ENABLED,
	'is_ascii' => \$utf8->is_ascii(NULL),
	'cleaned' => \$utf8->clean_string(NULL),
	'converted' => \$utf8->convert_to_utf8(NULL, 'UTF-8'),
	'errors' => \$errors
);
echo json_encode(\$result);
PHP;

		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertTrue($data['enabled']);
		$this->assertTrue($data['is_ascii']);
		$this->assertNull($data['cleaned']);
		$this->assertSame('', $data['converted']);
		$this->assertSame(array(), $data['errors']);
	}

}
