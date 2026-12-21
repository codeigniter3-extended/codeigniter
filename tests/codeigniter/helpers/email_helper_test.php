<?php

class Email_helper_test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('email');
	}

	public function test_valid_email()
	{
		$this->assertEquals(FALSE, valid_email('test'));
		$this->assertEquals(FALSE, valid_email('test@test@test.com'));
		$this->assertEquals(TRUE, valid_email('test@test.com'));
		$this->assertEquals(TRUE, valid_email('my.test@test.com'));
		$this->assertEquals(TRUE, valid_email('my.test@subdomain.test.com'));
	}

	public function test_send_mail()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$dir = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_mail_'.uniqid('', TRUE);
		mkdir($dir, 0777, TRUE);
		$body_file = $dir.DIRECTORY_SEPARATOR.'body';
		$sendmail = $dir.DIRECTORY_SEPARATOR.'sendmail';

		file_put_contents(
			$sendmail,
			"#!/bin/sh\ncat > ".escapeshellarg($body_file)."\n"
		);
		chmod($sendmail, 0755);

		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
require BASEPATH.'helpers/email_helper.php';
echo send_email('recipient@example.com', 'Test Subject', 'Hello Body') ? 'true' : 'false';
PHP;

		$response = $this->run_php_cli($script, array(), array('sendmail_path' => $sendmail));

		if ($response === FALSE)
		{
			@unlink($sendmail);
			@unlink($body_file);
			@rmdir($dir);
			$this->fail('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('true', $response['output']);
		$this->assertFileExists($body_file);

		$body = str_replace("\r\n", "\n", file_get_contents($body_file));
		$this->assertStringContains("To: recipient@example.com\n", $body);
		$this->assertStringContains("Subject: Test Subject\n", $body);
		$this->assertStringContains("\n\nHello Body\n", $body);

		@unlink($sendmail);
		@unlink($body_file);
		@rmdir($dir);

		$response = $this->run_php_cli($script, array(), array('sendmail_path' => '/bin/false'));
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('false', $response['output']);
	}

}
