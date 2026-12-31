<?php

class Email_test_Lang {

	public $loaded = array();
	public $lines = array(
		'email_no_from' => 'No From header',
		'email_no_recipients' => 'No recipients',
		'email_must_be_array' => 'Email must be array',
		'email_invalid_address' => 'Invalid address: %s',
		'email_attachment_missing' => 'Missing attachment: %s',
		'email_attachment_unreadable' => 'Unreadable attachment: %s',
		'email_no_hostname' => 'No SMTP hostname',
		'email_smtp_error' => 'SMTP error: %s',
		'email_no_smtp_unpw' => 'No SMTP username/password',
		'email_failed_smtp_login' => 'Failed login: %s',
		'email_smtp_auth_un' => 'Auth username failed: %s',
		'email_smtp_auth_pw' => 'Auth password failed: %s',
		'email_send_failure_smtp' => 'SMTP send failed',
		'email_send_failure_phpmail' => 'PHP mail failed',
		'email_sent' => 'Message sent via %s',
		'email_exit_status' => 'Exit status %s',
		'email_no_socket' => 'No socket'
	);

	public function load($file)
	{
		$this->loaded[] = $file;
		return $this;
	}

	public function line($line)
	{
		return isset($this->lines[$line]) ? $this->lines[$line] : FALSE;
	}
}

class Email_test_Failing_Stream {

	public $context;

	public function stream_open($path, $mode, $options, &$opened_path)
	{
		return TRUE;
	}

	public function stream_write($data)
	{
		return FALSE;
	}

	public function stream_eof()
	{
		return TRUE;
	}
}

class Email_test_Zero_Stream {

	public $context;

	public function stream_open($path, $mode, $options, &$opened_path)
	{
		return TRUE;
	}

	public function stream_write($data)
	{
		return 0;
	}

	public function stream_eof()
	{
		return TRUE;
	}
}

class Email_test_Email extends CI_Email {

	public function get_protected($key)
	{
		return $this->$key;
	}

	public function set_protected($key, $value)
	{
		$this->$key = $value;
		return $this;
	}

	public function str_to_array($email)
	{
		return $this->_str_to_array($email);
	}

	public function get_message_id()
	{
		return $this->_get_message_id();
	}

	public function get_protocol()
	{
		return $this->_get_protocol();
	}

	public function get_encoding()
	{
		return $this->_get_encoding();
	}

	public function get_content_type()
	{
		return $this->_get_content_type();
	}

	public function set_date()
	{
		return $this->_set_date();
	}

	public function get_mime_message()
	{
		return $this->_get_mime_message();
	}

	public function get_alt_message()
	{
		return $this->_get_alt_message();
	}

	public function build_headers()
	{
		$this->_build_headers();
	}

	public function write_headers()
	{
		$this->_write_headers();
	}

	public function build_message()
	{
		return $this->_build_message();
	}

	public function attachments_have_multipart($type)
	{
		return $this->_attachments_have_multipart($type);
	}

	public function append_attachments(&$body, $boundary, $multipart = NULL)
	{
		$this->_append_attachments($body, $boundary, $multipart);
	}

	public function prep_quoted_printable($str)
	{
		return $this->_prep_quoted_printable($str);
	}

	public function prep_q_encoding($str)
	{
		return $this->_prep_q_encoding($str);
	}

	public function validate_email_for_shell(&$email)
	{
		return $this->_validate_email_for_shell($email);
	}

	public function unwrap_specials()
	{
		$this->_unwrap_specials();
	}

	public function remove_nl_callback($matches)
	{
		return $this->_remove_nl_callback($matches);
	}

	public function set_error_message($msg, $val = '')
	{
		$this->_set_error_message($msg, $val);
	}

	public function mime_types($ext = '')
	{
		return $this->_mime_types($ext);
	}

	public function get_hostname()
	{
		return $this->_get_hostname();
	}

	public function send_data($data)
	{
		return $this->_send_data($data);
	}

	public function get_raw_smtp_data()
	{
		return $this->_get_smtp_data();
	}

	public function connect_smtp()
	{
		return $this->_smtp_connect();
	}

	public function send_with_sendmail()
	{
		$this->_build_headers();
		$this->_build_message();
		return $this->_send_with_sendmail();
	}

	public function send_with_sendmail_raw()
	{
		return $this->_send_with_sendmail();
	}

	public function unset_protected($key)
	{
		unset($this->$key);
	}

	public static function byte_strlen($str)
	{
		return self::strlen($str);
	}

	public static function byte_substr($str, $start, $length = NULL)
	{
		return self::substr($str, $start, $length);
	}
}

class Email_test_SMTP_Email extends Email_test_Email {

	public $sent_data = array();
	public $smtp_replies = array();
	public $connect_result = TRUE;

	public function _smtp_connect()
	{
		if ($this->connect_result)
		{
			$this->_smtp_connect = fopen('php://memory', 'r+');
		}
		return $this->connect_result;
	}

	public function _send_data($data)
	{
		$this->sent_data[] = $data;
		return TRUE;
	}

	public function _get_smtp_data()
	{
		return empty($this->smtp_replies)
			? "250 OK\r\n"
			: array_shift($this->smtp_replies);
	}

	public function queue_replies($replies)
	{
		$this->smtp_replies = $replies;
	}

	public function send_command($cmd, $data = '')
	{
		return $this->_send_command($cmd, $data);
	}

	public function authenticate()
	{
		return $this->_smtp_authenticate();
	}

	public function send_with_smtp()
	{
		return $this->_send_with_smtp();
	}
}

class Email_test_Hostname_Email extends Email_test_Email {

	public $system_hostname = FALSE;

	public function _get_system_hostname()
	{
		return $this->system_hostname;
	}
}

class Email_test_Spool_Email extends Email_test_Email {

	public $mail_result = TRUE;

	public function _send_with_mail()
	{
		return $this->mail_result;
	}

	public function spool()
	{
		return $this->_spool_email();
	}
}

class Email_test_Batch_Email extends Email_test_Email {

	public $spool_calls = 0;

	public $spool_result = TRUE;

	public function _spool_email()
	{
		$this->spool_calls++;
		return $this->spool_result;
	}
}

class Email_test_BuildFail_Email extends Email_test_Batch_Email {

	public function _build_message()
	{
		return FALSE;
	}
}

class Email_test extends CI_TestCase {

	protected $ci;
	protected $email;
	protected $lang;
	protected $dir;
	protected $attachment;

	public function set_up()
	{
		$this->ci = $this->ci_instance();
		$this->lang = new Email_test_Lang();
		$this->ci->lang = $this->lang;

		$this->ci_set_config('charset', 'utf-8');

		$this->dir = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_email_'.uniqid('', TRUE);
		mkdir($this->dir, 0777, TRUE);
		$this->attachment = $this->dir.'/sample.txt';
		file_put_contents($this->attachment, 'hello attachment');

		$this->email = new Email_test_Email();
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		if (is_dir($this->dir))
		{
			foreach (glob($this->dir.'/*') as $file)
			{
				@unlink($file);
			}

			@rmdir($this->dir);
		}
	}

	// --------------------------------------------------------------------

	public function test_constructor_defaults()
	{
		$email = $this->email;

		$this->assertSame('CodeIgniter', $email->useragent);
		$this->assertSame('/usr/sbin/sendmail', $email->mailpath);
		$this->assertSame('mail', $email->protocol);
		$this->assertSame('', $email->smtp_host);
		$this->assertSame('', $email->smtp_user);
		$this->assertSame('', $email->smtp_pass);
		$this->assertSame(25, $email->smtp_port);
		$this->assertSame(5, $email->smtp_timeout);
		$this->assertFalse($email->smtp_keepalive);
		$this->assertSame('', $email->smtp_crypto);
		$this->assertTrue($email->wordwrap);
		$this->assertSame(76, $email->wrapchars);
		$this->assertSame('text', $email->mailtype);
		$this->assertSame('UTF-8', $email->charset);
		$this->assertSame('', $email->alt_message);
		$this->assertFalse($email->validate);
		$this->assertSame(3, $email->priority);
		$this->assertSame("\n", $email->newline);
		$this->assertSame("\n", $email->crlf);
		$this->assertFalse($email->dsn);
		$this->assertTrue($email->send_multipart);
		$this->assertFalse($email->bcc_batch_mode);
		$this->assertSame(200, $email->bcc_batch_size);

		$headers = $email->get_protected('_headers');
		$this->assertArrayHasKey('Date', $headers);
		$this->assertSame('', $email->get_protected('_subject'));
		$this->assertSame('', $email->get_protected('_body'));
		$this->assertSame('', $email->get_protected('_finalbody'));
		$this->assertSame('', $email->get_protected('_header_str'));
		$this->assertSame(array(), $email->get_protected('_attachments'));
		$this->assertSame(array(), $email->get_protected('_debug_msg'));
		$this->assertTrue($email->get_protected('_smtp_auth') === FALSE);
	}

	// --------------------------------------------------------------------

	public function test_initialize_applies_config_and_setters()
	{
		$email = new Email_test_Email(array(
			'protocol' => 'smtp',
			'mailtype' => 'html',
			'priority' => 1,
			'wordwrap' => FALSE,
			'newline' => "\r\n",
			'crlf' => "\r\n",
			'validate' => TRUE,
			'charset' => 'iso-8859-1',
			'smtp_user' => 'user',
			'smtp_pass' => 'secret',
			'unknown_property' => 'ignored'
		));

		$this->assertSame('smtp', $email->protocol);
		$this->assertSame('html', $email->mailtype);
		$this->assertSame(1, $email->priority);
		$this->assertFalse($email->wordwrap);
		$this->assertSame("\r\n", $email->newline);
		$this->assertSame("\r\n", $email->crlf);
		$this->assertTrue($email->validate);
		$this->assertSame('ISO-8859-1', $email->charset);
		$this->assertSame('user', $email->smtp_user);
		$this->assertSame('secret', $email->smtp_pass);
		$this->assertTrue($email->get_protected('_smtp_auth'));
		$this->assertFalse(property_exists($email, 'unknown_property'));
	}

	// --------------------------------------------------------------------

	public function test_clear_resets_message_and_optionally_attachments()
	{
		$email = $this->email;
		$email->from('sender@example.com')->subject('Subject')->message('Body');
		$email->attach('data', 'inline', 'sample.txt', 'text/plain');
		$email->set_error_message('notice');

		$this->assertCount(1, $email->get_protected('_attachments'));

		$result = $email->clear();
		$this->assertSame($email, $result);
		$this->assertSame('', $email->get_protected('_subject'));
		$this->assertSame('', $email->get_protected('_body'));
		$this->assertSame('', $email->get_protected('_finalbody'));
		$this->assertSame('', $email->get_protected('_header_str'));
		$this->assertSame(array(), $email->get_protected('_recipients'));
		$this->assertSame(array(), $email->get_protected('_debug_msg'));
		$this->assertFalse($email->get_protected('_replyto_flag'));
		$this->assertCount(1, $email->get_protected('_attachments'));

		$headers = $email->get_protected('_headers');
		$this->assertSame(array('Date'), array_keys($headers));

		$email->clear(TRUE);
		$this->assertSame(array(), $email->get_protected('_attachments'));
	}

	// --------------------------------------------------------------------

	public function test_from_and_reply_to_build_headers()
	{
		$email = $this->email;

		$email->from('Sender <sender@example.com>', 'Support Team');
		$headers = $email->get_protected('_headers');
		$this->assertSame('"Support Team" <sender@example.com>', $headers['From']);
		$this->assertSame('<sender@example.com>', $headers['Return-Path']);

		$email->from('other@example.com', 'Other', 'bounce@example.com');
		$headers = $email->get_protected('_headers');
		$this->assertStringContains('<other@example.com>', $headers['From']);
		$this->assertSame('<bounce@example.com>', $headers['Return-Path']);

		$email->reply_to('Reply Box <reply@example.com>', 'Support Team');
		$headers = $email->get_protected('_headers');
		$this->assertSame('"Support Team" <reply@example.com>', $headers['Reply-To']);
		$this->assertTrue($email->get_protected('_replyto_flag'));

		$email->reply_to('plain@example.com');
		$headers = $email->get_protected('_headers');
		$this->assertSame(' <plain@example.com>', $headers['Reply-To']);
	}

	// --------------------------------------------------------------------

	public function test_recipient_methods_for_mail_protocol()
	{
		$email = $this->email;

		$email->to('one@example.com, two@example.com');
		$this->assertSame(
			array('one@example.com', 'two@example.com'),
			$email->get_protected('_recipients')
		);
		$headers = $email->get_protected('_headers');
		$this->assertFalse(isset($headers['To']));

		$email->cc('copy@example.com, cc@example.com');
		$headers = $email->get_protected('_headers');
		$this->assertSame('copy@example.com, cc@example.com', $headers['Cc']);
		$this->assertSame(array(), $email->get_protected('_cc_array'));

		$email->bcc('blind@example.com');
		$headers = $email->get_protected('_headers');
		$this->assertSame('blind@example.com', $headers['Bcc']);
		$this->assertSame(array(), $email->get_protected('_bcc_array'));

		$batch = new Email_test_Email();
		$batch->bcc('a@example.com,b@example.com,c@example.com', 2);
		$this->assertTrue($batch->bcc_batch_mode);
		$this->assertSame(2, $batch->bcc_batch_size);
		$headers = $batch->get_protected('_headers');
		$this->assertFalse(isset($headers['Bcc']));
		$this->assertSame(
			array('a@example.com', 'b@example.com', 'c@example.com'),
			$batch->get_protected('_bcc_array')
		);
	}

	// --------------------------------------------------------------------

	public function test_recipient_methods_for_smtp_protocol()
	{
		$email = new Email_test_Email(array('protocol' => 'smtp'));

		$email->to('One <one@example.com>');
		$headers = $email->get_protected('_headers');
		$this->assertSame('one@example.com', $headers['To']);

		$email->cc('copy@example.com');
		$headers = $email->get_protected('_headers');
		$this->assertSame('copy@example.com', $headers['Cc']);
		$this->assertSame(array('copy@example.com'), $email->get_protected('_cc_array'));

		$email->bcc('b1@example.com, b2@example.com');
		$headers = $email->get_protected('_headers');
		$this->assertFalse(isset($headers['Bcc']));
		$this->assertSame(
			array('b1@example.com', 'b2@example.com'),
			$email->get_protected('_bcc_array')
		);
	}

	// --------------------------------------------------------------------

	public function test_subject_message_and_headers_sanitize_input()
	{
		$email = $this->email;

		$email->message("line1\r\nline2\r\n");
		$this->assertSame("line1\nline2", $email->get_protected('_body'));

		$email->set_header('X-Test', "one\r\ntwo\nthree");
		$headers = $email->get_protected('_headers');
		$this->assertSame('onetwothree', $headers['X-Test']);

		$email->subject("Hello\nWorld");
		$headers = $email->get_protected('_headers');
		$this->assertStringContains('=?UTF-8?Q?', $headers['Subject']);
		$this->assertSame('?=', substr($headers['Subject'], -2));
		$this->assertFalse(strpos($headers['Subject'], "\n") !== FALSE);
	}

	// --------------------------------------------------------------------

	public function test_setter_validation_and_fallbacks()
	{
		$email = $this->email;

		$email->set_mailtype('html');
		$this->assertSame('html', $email->mailtype);
		$email->set_mailtype('markdown');
		$this->assertSame('text', $email->mailtype);

		$email->set_wordwrap(0);
		$this->assertFalse($email->wordwrap);
		$email->set_wordwrap('1');
		$this->assertTrue($email->wordwrap);

		$email->set_protocol('sendmail');
		$this->assertSame('sendmail', $email->protocol);
		$email->set_protocol('invalid');
		$this->assertSame('mail', $email->protocol);

		$email->set_priority('5');
		$this->assertSame(5, $email->priority);
		$email->set_priority(6);
		$this->assertSame(3, $email->priority);

		$email->set_newline("\r\n");
		$this->assertSame("\r\n", $email->newline);
		$email->set_newline('bad');
		$this->assertSame("\n", $email->newline);

		$email->set_crlf("\r");
		$this->assertSame("\r", $email->crlf);
		$email->set_crlf('bad');
		$this->assertSame("\n", $email->crlf);

		$email->set_alt_message(12345);
		$this->assertSame('12345', $email->alt_message);
	}

	// --------------------------------------------------------------------

	public function test_string_conversion_and_email_cleaning()
	{
		$email = $this->email;

		$this->assertSame(
			array('a@example.com', 'b@example.com'),
			$email->str_to_array('a@example.com, b@example.com')
		);
		$this->assertSame(
			array('single@example.com'),
			$email->str_to_array('  single@example.com  ')
		);
		$this->assertSame(
			array('x@example.com', 'y@example.com'),
			$email->str_to_array(array('x@example.com', 'y@example.com'))
		);

		$this->assertSame(
			'plain@example.com',
			$email->clean_email('Name <plain@example.com>')
		);
		$this->assertSame(
			'same@example.com',
			$email->clean_email('same@example.com')
		);
		$this->assertSame(
			array('one@example.com', 'two@example.com'),
			$email->clean_email(array(
				'One <one@example.com>',
				'two@example.com'
			))
		);
	}

	// --------------------------------------------------------------------

	public function test_email_validation_and_error_messages()
	{
		$email = $this->email;

		$this->assertTrue($email->validate_email(array('user@example.com', 'two+tag@example.co.uk')));
		$this->assertFalse($email->validate_email('user@example.com'));
		$this->assertStringContains('Email must be array', $email->print_debugger());

		$email->set_protected('_debug_msg', array());
		$this->assertFalse($email->validate_email(array('not-an-email')));
		$debug = $email->print_debugger();
		$this->assertStringContains('Invalid address: not-an-email', $debug);

		$email->set_protected('_debug_msg', array());
		$this->assertFalse($email->validate_email(array('user@')));
		$debug = $email->print_debugger();
		$this->assertStringContains('Invalid address: user@', $debug);

		$email->set_protected('_debug_msg', array());
		$email->set_error_message('lang:unmapped_error', 'ignored');
		$email->set_error_message('Custom message for %s', 'value');
		$debug = $email->print_debugger(array('body'));
		$this->assertStringContains('lang:unmapped_error', $debug);
		$this->assertStringContains('Custom message for value', $debug);
		$this->assertTrue(in_array('email', $this->lang->loaded, TRUE));
	}

	// --------------------------------------------------------------------

	public function test_valid_email_and_shell_validation()
	{
		$email = $this->email;

		$this->assertTrue($email->valid_email('user@example.com'));
		$this->assertTrue($email->valid_email('user.name+tag@example.co.uk'));
		$this->assertFalse($email->valid_email('invalid-email'));
		$this->assertFalse($email->valid_email('user@'));
		$this->assertFalse($email->valid_email('@'));
		$this->assertFalse($email->valid_email('@example.com'));

		$valid = 'user@example.com';
		$this->assertTrue($email->validate_email_for_shell($valid));
		$this->assertSame('user@example.com', $valid);

		$valid = 'user+tag@example.co.uk';
		$this->assertTrue($email->validate_email_for_shell($valid));

		$bad = 'user@example.com ';
		$this->assertFalse($email->validate_email_for_shell($bad));
		$bad = "user@example.com\n";
		$this->assertFalse($email->validate_email_for_shell($bad));
		$bad = 'user.@example.com';
		$this->assertFalse($email->validate_email_for_shell($bad));
		$bad = 'user@';
		$this->assertFalse($email->validate_email_for_shell($bad));
		$this->assertSame('user@', $bad);
		$bad = '@';
		$this->assertFalse($email->validate_email_for_shell($bad));
		$this->assertSame('@', $bad);
		$bad = '@example.com';
		$this->assertFalse($email->validate_email_for_shell($bad));
	}

	// --------------------------------------------------------------------

	public function test_protocol_encoding_content_type_and_date_helpers()
	{
		$email = $this->email;

		$this->assertSame('mail', $email->get_protocol());
		$email->protocol = 'SMTP';
		$this->assertSame('smtp', $email->get_protocol());
		$this->assertSame('smtp', $email->protocol);
		$email->protocol = 'bogus';
		$this->assertSame('mail', $email->get_protocol());

		$this->assertSame('8bit', $email->get_encoding());
		$email->charset = 'us-ascii';
		$this->assertSame('7bit', $email->get_encoding());
		$email->set_protected('_encoding', 'invalid');
		$email->charset = 'UTF-8';
		$this->assertSame('8bit', $email->get_encoding());

		$this->assertSame('plain', $email->get_content_type());
		$email->mailtype = 'html';
		$this->assertSame('html', $email->get_content_type());
		$email->attach('data', 'inline', 'file.txt', 'text/plain');
		$this->assertSame('html-attach', $email->get_content_type());
		$email->mailtype = 'text';
		$this->assertSame('plain-attach', $email->get_content_type());

		$this->assertSame(
			'This is a multi-part message in MIME format.'."\n".'Your email application may not support this format.',
			$email->get_mime_message()
		);

		$this->assertTrue(
			(bool) preg_match(
				'/^[A-Z][a-z]{2}, \d{1,2} [A-Z][a-z]{2} \d{4} \d{2}:\d{2}:\d{2} [+-]\d{4}$/',
				$email->set_date()
			)
		);
	}

	// --------------------------------------------------------------------

	public function test_message_id()	{
		$email = $this->email;
		$email->set_header('Return-Path', '<sender@example.com>');

		$id = $email->get_message_id();
		$this->assertTrue((bool) preg_match('/^<[0-9a-f]+@example\.com>$/', $id));
		$this->assertNotSame($id, $email->get_message_id());
	}

	// --------------------------------------------------------------------

	public function test_attachments_and_content_id()
	{
		$email = $this->email;

		$this->assertSame($email, $email->attach($this->attachment));
		$attachments = $email->get_protected('_attachments');
		$this->assertCount(1, $attachments);
		$this->assertSame(array($this->attachment, NULL), $attachments[0]['name']);
		$this->assertSame('attachment', $attachments[0]['disposition']);
		$this->assertSame('text/plain', $attachments[0]['type']);
		$this->assertSame(chunk_split(base64_encode('hello attachment')), $attachments[0]['content']);
		$this->assertSame('mixed', $attachments[0]['multipart']);

		$email->attach('raw-bytes', 'inline', 'picture.png', 'image/png');
		$attachments = $email->get_protected('_attachments');
		$this->assertSame(array('raw-bytes', 'picture.png'), $attachments[1]['name']);
		$this->assertSame('inline', $attachments[1]['disposition']);
		$this->assertSame('image/png', $attachments[1]['type']);
		$this->assertSame(chunk_split(base64_encode('raw-bytes')), $attachments[1]['content']);

		$cid = $email->attachment_cid($this->attachment);
		$this->assertTrue((bool) preg_match('/^sample\.txt@.+$/', $cid));
		$attachments = $email->get_protected('_attachments');
		$this->assertSame('related', $attachments[0]['multipart']);
		$this->assertSame($cid, $attachments[0]['cid']);
		$this->assertFalse($email->attachment_cid('missing.txt'));
		$this->assertTrue($email->attachments_have_multipart('related'));
		$this->assertTrue($email->attachments_have_multipart('mixed'));
	}

	// --------------------------------------------------------------------

	public function test_attach_missing_file_reports_error()
	{
		$missing = $this->dir.'/missing.txt';

		$this->assertFalse($this->email->attach($missing));
		$this->assertSame(array(), $this->email->get_protected('_attachments'));
		$this->assertStringContains(
			'Missing attachment: '.$missing,
			$this->email->print_debugger()
		);
	}

	// --------------------------------------------------------------------

	public function test_mime_types_lookup()
	{
		$email = $this->email;

		$this->assertSame('text/plain', $email->mime_types('txt'));
		$this->assertSame('text/plain', $email->mime_types('TXT'));
		$this->assertSame('image/png', $email->mime_types('png'));
		$this->assertSame(
			'application/x-unknown-content-type',
			$email->mime_types('definitely-unknown-extension')
		);
	}

	// --------------------------------------------------------------------

	public function test_word_wrap_short_long_and_unwrap_text()
	{
		$email = $this->email;
		$email->newline = "\n";

		$this->assertSame("Hello\n", $email->word_wrap('Hello'));

		$email->wrapchars = 10;
		$this->assertSame("abcdefghi\njklmno\n", $email->word_wrap('abcdefghijklmno'));

		$url = 'http://example.com/abcdefghij';
		$this->assertSame($url."\n", $email->word_wrap($url));

		$email->wrapchars = 20;
		$this->assertSame(
			"keep this\nunchanged\n",
			$email->word_wrap('{unwrap}keep this'."\n".'unchanged{/unwrap}')
		);

		$email->wrapchars = 10;
		$wrapped = $email->word_wrap('one two three four five six');
		$this->assertSame("one two\nthree four\nfive six\n", $wrapped);
	}

	// --------------------------------------------------------------------

	public function test_alternative_message_explicit_and_generated()
	{
		$email = $this->email;
		$email->set_wordwrap(FALSE);

		$email->set_alt_message('Plain version');
		$this->assertSame('Plain version', $email->get_alt_message());

		$email->alt_message = '';
		$email->mailtype = 'html';
		$email->message(
			'<html><body><p>Hello <b>World</b></p> <p>Second</p>'
			.'<!-- comment --></body></html>'
		);
		$this->assertSame('Hello World Second', $email->get_alt_message());
	}

	// --------------------------------------------------------------------

	public function test_quoted_printable_and_q_encoding()
	{
		$email = $this->email;

		$this->assertSame('a=3Db', $email->prep_quoted_printable('a=b'));
		$this->assertSame('a=20', $email->prep_quoted_printable('a   '));
		$this->assertSame("a b\nc", $email->prep_quoted_printable("a  \x00b\rc"));
		$this->assertSame('Hello', $email->prep_quoted_printable('{unwrap}Hello{/unwrap}'));

		$email->set_crlf("\r\n");
		$str = "a=b \r\nline two";
		$this->assertSame(quoted_printable_encode($str), $email->prep_quoted_printable($str));

		$encoded = $email->prep_q_encoding("Caf\xC3\xA9");
		$this->assertSame('=?UTF-8?Q?', substr($encoded, 0, 10));
		$this->assertSame('?=', substr($encoded, -2));
		$this->assertStringContains('Caf', $encoded);
		$this->assertStringContains('=C3=A9', $encoded);

		$email->set_crlf("\n");
		$long = $email->prep_q_encoding(str_repeat('word ', 30));
		$this->assertStringContains("\n =?UTF-8?Q?", $long);
	}

	// --------------------------------------------------------------------

	public function test_unwrap_specials_and_remove_newline_callback()
	{
		$email = $this->email;
		$email->set_protected(
			'_finalbody',
			"start {unwrap}line1\r\nline2\nline3{/unwrap} end {unwrap}last\rline{/unwrap}"
		);

		$email->unwrap_specials();
		$this->assertSame(
			'start line1line2line3 end lastline',
			$email->get_protected('_finalbody')
		);
		$this->assertSame(
			'no newlines',
			$email->remove_nl_callback(array('whole', "no\r\n new\nlines"))
		);
		$this->assertSame(
			'plain',
			$email->remove_nl_callback(array('whole', 'plain'))
		);
	}

	// --------------------------------------------------------------------

	public function test_build_headers_populates_standard_headers()
	{
		$email = $this->email;
		$email->from('sender@example.com')->to('recipient@example.com');
		$email->build_headers();

		$headers = $email->get_protected('_headers');
		$this->assertSame('CodeIgniter', $headers['User-Agent']);
		$this->assertSame('sender@example.com', $headers['X-Sender']);
		$this->assertSame('CodeIgniter', $headers['X-Mailer']);
		$this->assertSame('3 (Normal)', $headers['X-Priority']);
		$this->assertSame('1.0', $headers['Mime-Version']);
		$this->assertTrue((bool) preg_match('/^<[0-9a-f]+@example\.com>$/', $headers['Message-ID']));
	}

	// --------------------------------------------------------------------

	public function test_write_headers_for_mail_and_smtp()
	{
		$email = new Email_test_Email(array('protocol' => 'mail'));
		$email->set_protected('_headers', array());
		$email->set_header('From', 'sender@example.com');
		$email->set_header('Subject', 'Plain Subject');
		$email->write_headers();

		$headers = $email->get_protected('_headers');
		$this->assertFalse(isset($headers['Subject']));
		$this->assertSame('Plain Subject', $email->get_protected('_subject'));
		$this->assertSame(
			'From: sender@example.com',
			$email->get_protected('_header_str')
		);

		$smtp = new Email_test_Email(array('protocol' => 'smtp'));
		$smtp->set_protected('_headers', array());
		$smtp->set_header('From', 'sender@example.com');
		$smtp->set_header('Subject', 'Plain Subject');
		$smtp->write_headers();

		$headers = $smtp->get_protected('_headers');
		$this->assertTrue(isset($headers['Subject']));
		$this->assertSame('', $smtp->get_protected('_subject'));
		$this->assertSame(
			"From: sender@example.com\nSubject: Plain Subject\n",
			$smtp->get_protected('_header_str')
		);
	}

	// --------------------------------------------------------------------

	public function test_build_message_plain_and_html()
	{
		$email = new Email_test_Email();
		$email->from('sender@example.com')->to('recipient@example.com');
		$email->set_wordwrap(FALSE)->set_mailtype('text')->message('Hello world');
		$email->build_headers();
		$this->assertNull($email->build_message());

		$header = $email->get_protected('_header_str');
		$this->assertStringContains('Content-Type: text/plain; charset=UTF-8', $header);
		$this->assertStringContains('Content-Transfer-Encoding: 8bit', $header);
		$this->assertSame('Hello world', $email->get_protected('_finalbody'));

		$html = new Email_test_Email(array('mailtype' => 'html', 'wordwrap' => FALSE));
		$html->from('sender@example.com')->to('recipient@example.com');
		$html->message('<p>Hello</p>');
		$html->build_headers();
		$this->assertNull($html->build_message());

		$header = $html->get_protected('_header_str');
		$body = $html->get_protected('_finalbody');
		$this->assertStringContains('Content-Type: multipart/alternative; boundary=', $header);
		$this->assertStringContains('Content-Type: text/plain; charset=UTF-8', $body);
		$this->assertStringContains('Content-Type: text/html; charset=UTF-8', $body);
		$this->assertStringContains('=3Cp=3EHello=3C/p=3E', $body);

		$single = new Email_test_Email(array('mailtype' => 'html', 'wordwrap' => FALSE));
		$single->send_multipart = FALSE;
		$single->from('sender@example.com')->to('recipient@example.com');
		$single->message('<p>Hello</p>');
		$single->build_headers();
		$this->assertNull($single->build_message());
		$header = $single->get_protected('_header_str');
		$body = $single->get_protected('_finalbody');
		$this->assertStringContains('Content-Type: text/html; charset=UTF-8', $header);
		$this->assertFalse(strpos($header, 'multipart/alternative') !== FALSE);
		$this->assertStringContains('=3Cp=3EHello=3C/p=3E', $body);
	}

	// --------------------------------------------------------------------

	public function test_build_message_with_plain_attachment()
	{
		$email = $this->email;
		$email->from('sender@example.com')->to('recipient@example.com');
		$email->set_wordwrap(FALSE)->set_mailtype('text')->message('See attached');
		$email->attach($this->attachment);
		$email->build_headers();
		$this->assertTrue($email->build_message());

		$header = $email->get_protected('_header_str');
		$body = $email->get_protected('_finalbody');
		$this->assertStringContains('Content-Type: multipart/mixed; boundary=', $header);
		$this->assertStringContains('Content-Type: text/plain; charset=UTF-8', $body);
		$this->assertStringContains('Content-Disposition: attachment;', $body);
		$this->assertStringContains('name="sample.txt"', $body);
		$this->assertStringContains('name*=UTF-8\'\''.rawurlencode('sample.txt'), $body);
		$this->assertStringContains(chunk_split(base64_encode('hello attachment')), $body);
		$this->assertStringContains('See attached', $body);
	}

	// --------------------------------------------------------------------

	public function test_build_message_attachment_name_uses_rfc2231_for_non_ascii()
	{
		$email = new Email_test_Email(array('mailtype' => 'text', 'wordwrap' => FALSE));
		$name = "r\xC3\xA9sum\xC3\xA9.pdf";
		$email->from('sender@example.com')->to('recipient@example.com');
		$email->message('See attached');
		$email->attach('attachment-data', 'attachment', $name, 'application/pdf');
		$email->build_headers();
		$this->assertTrue($email->build_message());

		$body = $email->get_protected('_finalbody');
		$this->assertStringContains(
			'Content-Type: application/pdf; name="'.$name.'"; name*=UTF-8\'\''.rawurlencode($name),
			$body
		);
		$this->assertStringContains('Content-Disposition: attachment;', $body);
	}

	// --------------------------------------------------------------------

	public function test_build_message_with_related_html_attachment_and_append_helpers()
	{
		$email = new Email_test_Email(array('mailtype' => 'html', 'wordwrap' => FALSE));
		$email->from('sender@example.com')->to('recipient@example.com');
		$email->message('<p>Inline</p>');
		$email->attach('image-data', 'inline', 'inline.png', 'image/png');
		$cid = $email->attachment_cid('image-data');
		$this->assertNotFalse($cid);
		$this->assertTrue($email->attachments_have_multipart('related'));
		$email->build_headers();
		$this->assertTrue($email->build_message());

		$header = $email->get_protected('_header_str');
		$body = $email->get_protected('_finalbody');
		$this->assertStringContains('Content-Type: multipart/related; boundary=', $header);
		$this->assertStringContains('Content-ID: <'.$cid.'>', $body);
		$this->assertStringContains('Content-Disposition: inline;', $body);
		$this->assertStringContains('name="inline.png"', $body);
		$this->assertStringContains(chunk_split(base64_encode('image-data')), $body);

		$email2 = $this->email;
		$email2->attach('one', 'attachment', 'one.txt', 'text/plain');
		$email2->attach('two', 'inline', 'two.txt', 'text/plain');
		$email2->attachment_cid('two');
		$body = '';
		$email2->append_attachments($body, 'BOUNDARY', 'mixed');
		$this->assertStringContains('one.txt', $body);
		$this->assertFalse(strpos($body, 'two.txt') !== FALSE);
		$this->assertStringContains('--BOUNDARY--', $body);

		$body = '';
		$email2->append_attachments($body, 'BOUNDARY', 'related');
		$this->assertStringContains('two.txt', $body);
		$this->assertFalse(strpos($body, 'one.txt') !== FALSE);
	}

	// --------------------------------------------------------------------

	public function test_send_requires_from_and_reports_smtp_failure()
	{
		$email = $this->email;
		$this->assertFalse($email->send());
		$this->assertStringContains('No From header', $email->print_debugger());

		$smtp = new Email_test_Email(array('protocol' => 'smtp'));
		$smtp->from('sender@example.com')->to('recipient@example.com');
		$smtp->set_wordwrap(FALSE)->subject('Hi')->message('Body');

		$this->assertFalse($smtp->send());
		$debug = $smtp->print_debugger();
		$this->assertStringContains('No SMTP hostname', $debug);
		$this->assertStringContains('SMTP send failed', $debug);
	}

	// --------------------------------------------------------------------

	public function test_smtp_send_fails_early_without_hostname()
	{
		$email = new Email_test_SMTP_Email();

		$this->assertFalse($email->send_with_smtp());
		$this->assertSame(array(), $email->sent_data);
		$this->assertStringContains('No SMTP hostname', $email->print_debugger());
	}

	// --------------------------------------------------------------------

	public function test_smtp_commands_and_reply_handling()
	{
		$email = new Email_test_SMTP_Email();
		$email->smtp_host = 'smtp.example.com';
		$email->dsn = TRUE;

		$this->assertTrue($email->send_command('hello'));
		$this->assertStringContains('EHLO ', $email->sent_data[0]);

		$this->assertTrue($email->send_command('from', 'sender@example.com'));
		$this->assertSame('MAIL FROM:<sender@example.com>', $email->sent_data[1]);

		$this->assertTrue($email->send_command('to', 'recipient@example.com'));
		$this->assertStringContains('RCPT TO:<recipient@example.com>', $email->sent_data[2]);
		$this->assertStringContains('NOTIFY=SUCCESS,DELAY,FAILURE', $email->sent_data[2]);
		$this->assertStringContains('ORCPT=rfc822;recipient@example.com', $email->sent_data[2]);

		$email->dsn = FALSE;
		$this->assertTrue($email->send_command('to', 'plain@example.com'));
		$this->assertSame('RCPT TO:<plain@example.com>', $email->sent_data[3]);

		$email->queue_replies(array("354 End data\r\n"));
		$this->assertTrue($email->send_command('data'));
		$this->assertSame('DATA', $email->sent_data[4]);

		$this->assertTrue($email->send_command('reset'));
		$this->assertSame('RSET', $email->sent_data[5]);

		$email->queue_replies(array("500 Bad command\r\n"));
		$this->assertFalse($email->send_command('from', 'sender@example.com'));
		$this->assertStringContains('SMTP error: 500 Bad command', $email->print_debugger());

		$email->sent_data = array();
		$email->set_protected('_debug_msg', array());
		$email->queue_replies(array("221 Untouched\r\n"));
		$unknown = $this->ci_call_without_php_errors(function () use ($email)
		{
			return array($email->send_command('bogus'), $email->send_command(''));
		});
		$this->assertSame(array(FALSE, FALSE), $unknown);
		$this->assertSame(array(), $email->sent_data);
		$this->assertSame(array(), $email->get_protected('_debug_msg'));
		$this->assertSame("221 Untouched\r\n", $email->get_raw_smtp_data());
	}

	// --------------------------------------------------------------------

	public function test_smtp_authentication_flows()
	{
		$email = new Email_test_SMTP_Email();

		$this->assertTrue($email->authenticate());
		$this->assertSame(array(), $email->sent_data);

		$email->set_protected('_smtp_auth', TRUE);
		$this->assertFalse($email->authenticate());
		$this->assertStringContains('No SMTP username/password', $email->print_debugger());

		$email->set_protected('_debug_msg', array());
		$email->smtp_user = 'user';
		$email->smtp_pass = 'pass';
		$email->queue_replies(array(
			"334 VXNlcm5hbWU6\r\n",
			"334 UGFzc3dvcmQ6\r\n",
			"235 Auth OK\r\n"
		));
		$this->assertTrue($email->authenticate());
		$this->assertSame('AUTH LOGIN', $email->sent_data[0]);
		$this->assertSame(base64_encode('user'), $email->sent_data[1]);
		$this->assertSame(base64_encode('pass'), $email->sent_data[2]);

		$email->sent_data = array();
		$email->queue_replies(array("503 Already authenticated\r\n"));
		$this->assertTrue($email->authenticate());
		$this->assertSame(array('AUTH LOGIN'), $email->sent_data);

		$email->sent_data = array();
		$email->queue_replies(array(
			"334 VXNlcm5hbWU6\r\n",
			"535 Bad credentials\r\n"
		));
		$this->assertFalse($email->authenticate());
		$this->assertStringContains('Auth username failed: 535 Bad credentials', $email->print_debugger());
	}

	// --------------------------------------------------------------------

	public function test_spool_email_handles_unwrap_success_and_failure()
	{
		$email = new Email_test_Spool_Email();
		$email->set_protected('_finalbody', 'before {unwrap}one'."\n".'two{/unwrap} after');

		$this->assertTrue($email->spool());
		$this->assertSame('before onetwo after', $email->get_protected('_finalbody'));
		$this->assertStringContains('Message sent via mail', $email->print_debugger());

		$email = new Email_test_Spool_Email();
		$email->mail_result = FALSE;
		$email->set_protected('_finalbody', 'body');
		$this->assertFalse($email->spool());
		$this->assertStringContains('PHP mail failed', $email->print_debugger());
	}

	// --------------------------------------------------------------------

	public function test_batch_bcc_send_chunks_recipients()
	{
		$email = new Email_test_Batch_Email();
		$email->bcc_batch_mode = TRUE;
		$email->bcc_batch_size = 2;
		$email->set_protected('_bcc_array', array(
			'a@example.com',
			'b@example.com',
			'c@example.com'
		));

		$this->assertTrue($email->batch_bcc_send());

		$this->assertSame(2, $email->spool_calls);
		$this->assertSame(array(
			'a@example.com',
			'b@example.com',
			'c@example.com'
		), $email->get_protected('_bcc_array'));
		$headers = $email->get_protected('_headers');
		$this->assertSame('c@example.com', $headers['Bcc']);
	}

	// --------------------------------------------------------------------

	public function test_batch_bcc_send_exact_batch_multiple_has_no_empty_batch()
	{
		$email = new Email_test_Batch_Email();
		$email->bcc_batch_mode = TRUE;
		$email->bcc_batch_size = 2;
		$email->set_protected('_bcc_array', array(
			'a@example.com',
			'b@example.com',
			'c@example.com',
			'd@example.com'
		));

		$this->assertTrue($email->batch_bcc_send());
		$this->assertSame(2, $email->spool_calls);
		$headers = $email->get_protected('_headers');
		$this->assertSame('c@example.com, d@example.com', $headers['Bcc']);
	}

	// --------------------------------------------------------------------

	public function test_batch_bcc_send_returns_false_when_spool_fails()
	{
		$email = new Email_test_Batch_Email();
		$email->bcc_batch_mode = TRUE;
		$email->bcc_batch_size = 2;
		$email->spool_result = FALSE;
		$email->set_protected('_bcc_array', array(
			'a@example.com',
			'b@example.com',
			'c@example.com'
		));

		$this->assertFalse($email->batch_bcc_send());
		$this->assertSame(2, $email->spool_calls);
	}

	// --------------------------------------------------------------------

	public function test_print_debugger_selects_sections_and_escapes_output()
	{
		$email = $this->email;
		$email->set_protected('_header_str', "X-Test: a & b\n");
		$email->set_protected('_subject', 'Subject <tag>');
		$email->set_protected('_finalbody', 'Body & <tag>');
		$email->set_protected('_debug_msg', array('<pre>debug info</pre>'));

		$all = $email->print_debugger();
		$this->assertStringContains('<pre>debug info</pre>', $all);
		$this->assertStringContains('X-Test: a &amp; b', $all);
		$this->assertStringContains('Subject &lt;tag&gt;', $all);
		$this->assertStringContains('Body &amp; &lt;tag&gt;', $all);

		$subject_only = $email->print_debugger(array('subject'));
		$this->assertStringContains('<pre>debug info</pre>', $subject_only);
		$this->assertStringContains('Subject &lt;tag&gt;', $subject_only);
		$this->assertFalse(strpos($subject_only, 'X-Test') !== FALSE);
		$this->assertFalse(strpos($subject_only, 'Body') !== FALSE);

		$body_only = $email->print_debugger('body');
		$this->assertStringContains('Body &amp; &lt;tag&gt;', $body_only);
		$this->assertFalse(strpos($body_only, 'Subject') !== FALSE);

		$email->set_protected('_debug_msg', array());
		$email->set_protected('_header_str', '');
		$email->set_protected('_subject', '');
		$email->set_protected('_finalbody', '');
		$empty = $email->print_debugger();
		$this->assertFalse(strpos($empty, 'debug info') !== FALSE);
		$this->assertStringContains('<pre>', $empty);
	}
	// --------------------------------------------------------------------

	public function test_validated_address_setters_and_encoded_names()
	{
		$email = new Email_test_Email(array('validate' => TRUE));
		$email->from('Sender <sender@example.com>', "S\xC3\xA9nd\xC3\xA9r", 'bounce@example.com');
		$email->reply_to('Reply <reply@example.com>', "R\xC3\xA9ply");
		$email->to('one@example.com, two@example.com');
		$email->cc('cc@example.com');
		$email->bcc('bcc@example.com');

		$debug = $email->print_debugger();
		$headers = $email->get_protected('_headers');

		$this->assertFalse(strpos($debug, 'Invalid address') !== FALSE);
		$this->assertStringContains('=?UTF-8?Q?', $headers['From']);
		$this->assertStringContains('=?UTF-8?Q?', $headers['Reply-To']);
		$this->assertSame(
			array('one@example.com', 'two@example.com'),
			$email->get_protected('_recipients')
		);
		$this->assertSame('cc@example.com', $headers['Cc']);
		$this->assertSame('bcc@example.com', $headers['Bcc']);
	}

	// --------------------------------------------------------------------

	public function test_validated_address_setters_report_invalid_addresses()
	{
		$email = new Email_test_Email(array('validate' => TRUE));
		$email->from('bad sender', '', 'bad bounce');
		$email->reply_to('bad reply');
		$email->to('bad to');
		$email->cc('bad cc');
		$email->bcc('bad bcc');

		$debug = $email->print_debugger();

		$this->assertStringContains('Invalid address: bad sender', $debug);
		$this->assertStringContains('Invalid address: bad bounce', $debug);
		$this->assertStringContains('Invalid address: bad reply', $debug);
		$this->assertStringContains('Invalid address: bad to', $debug);
		$this->assertStringContains('Invalid address: bad cc', $debug);
		$this->assertStringContains('Invalid address: bad bcc', $debug);
	}

	// --------------------------------------------------------------------

	public function test_alternative_message_wordwrap_variants()
	{
		$email = new Email_test_Email();

		$email->set_alt_message(str_repeat('alpha beta ', 15));
		$explicit = $email->get_alt_message();
		$this->assertStringContains("\n", $explicit);
		$this->assertStringContains('alpha beta', $explicit);

		$email->alt_message = '';
		$email->mailtype = 'html';
		$email->message('<p>'.str_repeat('word ', 30).'</p>');
		$generated = $email->get_alt_message();
		$this->assertStringContains("\n", $generated);
		$this->assertStringContains('word', $generated);
	}

	// --------------------------------------------------------------------

	public function test_quoted_printable_and_q_encoding_wrap_custom_lines()
	{
		$email = new Email_test_Email();

		$email->set_crlf("\n");
		$quoted = $email->prep_quoted_printable(str_repeat('a=', 45));
		$this->assertStringContains("=\n", $quoted);
		$this->assertStringContains('=3D', $quoted);

		$email->set_protected('charset', 'ISO-8859-1');
		$encoded = $email->prep_q_encoding("Caf\xE9 ".str_repeat('x', 40));
		$this->assertStringContains('=?ISO-8859-1?Q?', $encoded);
		$this->assertStringContains("?=\n =?ISO-8859-1?Q?", $encoded);
	}

	// --------------------------------------------------------------------

	public function test_word_wrap_normalizes_carriage_returns()
	{
		$email = new Email_test_Email();
		$email->wrapchars = 20;

		$this->assertSame(
			"one two\nthree\nfour\n",
			$email->word_wrap("one two\r\nthree\rfour")
		);
	}

	// --------------------------------------------------------------------

	public function test_word_wrap_does_not_split_multibyte_characters()
	{
		$email = $this->email;
		$email->newline = "\n";
		$email->wrapchars = 11;

		$text = str_repeat('你', 20);
		$wrapped = $email->word_wrap($text);

		$this->assertTrue(preg_match('//u', $wrapped) === 1);
		$this->assertSame(
			str_repeat('你', 18)."\n".str_repeat('你', 2)."\n",
			$wrapped
		);
	}

	// --------------------------------------------------------------------

	public function test_attach_unreadable_socket_reports_error()
	{
		if ( ! function_exists('stream_socket_server') OR DIRECTORY_SEPARATOR !== '/')
		{
			$this->markTestSkipped('Unix domain sockets are not available.');
		}

		$socket = rtrim(sys_get_temp_dir(), '/\\').'/ci_email_attach_'.uniqid('', TRUE).'.sock';
		$server = @stream_socket_server('unix://'.$socket, $errno, $errstr);

		if ( ! $server OR ! file_exists($socket))
		{
			if ($server)
			{
				fclose($server);
			}
			@unlink($socket);
			$this->markTestSkipped('Unix domain sockets are not available.');
		}

		$result = $this->email->attach($socket);
		$attachments = $this->email->get_protected('_attachments');
		$debug = $this->email->print_debugger();

		fclose($server);
		@unlink($socket);

		$this->assertFalse($result);
		$this->assertSame(array(), $attachments);
		$this->assertStringContains('Unreadable attachment: '.$socket, $debug);
	}

	// --------------------------------------------------------------------

	public function test_build_message_non_mail_protocol_variants()
	{
		$plain = new Email_test_Email(array('protocol' => 'smtp', 'wordwrap' => FALSE));
		$plain->from('sender@example.com')->to('recipient@example.com')->message('Plain body');
		$plain->build_headers();
		$this->assertNull($plain->build_message());

		$header = $plain->get_protected('_header_str');
		$final = $plain->get_protected('_finalbody');
		$this->assertFalse(strpos($header, 'Content-Type') !== FALSE);
		$this->assertStringContains('Content-Type: text/plain; charset=UTF-8', $final);
		$this->assertStringContains('Plain body', $final);

		$html = new Email_test_Email(array(
			'protocol' => 'smtp',
			'mailtype' => 'html',
			'wordwrap' => FALSE
		));
		$html->from('sender@example.com')->to('recipient@example.com')->message('<p>Hello</p>');
		$html->build_headers();
		$this->assertNull($html->build_message());
		$final = $html->get_protected('_finalbody');
		$this->assertStringContains('Content-Type: multipart/alternative; boundary=', $final);
		$this->assertStringContains('Content-Type: text/html; charset=UTF-8', $final);

		$single = new Email_test_Email(array(
			'protocol' => 'smtp',
			'mailtype' => 'html',
			'wordwrap' => FALSE
		));
		$single->send_multipart = FALSE;
		$single->from('sender@example.com')->to('recipient@example.com')->message('<p>Single</p>');
		$single->build_headers();
		$this->assertNull($single->build_message());
		$final = $single->get_protected('_finalbody');
		$this->assertStringContains('Content-Type: text/html; charset=UTF-8', $final);
		$this->assertStringContains('Content-Transfer-Encoding: quoted-printable', $final);

		$attached = new Email_test_Email(array('protocol' => 'smtp', 'wordwrap' => FALSE));
		$attached->from('sender@example.com')->to('recipient@example.com')->message('See attached');
		$attached->attach('attachment-data', 'attachment', 'attached.txt', 'text/plain');
		$attached->build_headers();
		$this->assertTrue($attached->build_message());
		$final = $attached->get_protected('_finalbody');
		$this->assertStringContains('Content-Type: multipart/mixed; boundary=', $final);
		$this->assertStringContains('attached.txt', $final);
	}

	// --------------------------------------------------------------------

	public function test_build_message_html_with_mixed_and_related_attachments()
	{
		$email = new Email_test_Email(array('mailtype' => 'html', 'wordwrap' => FALSE));
		$email->from('sender@example.com')->to('recipient@example.com');
		$email->message('<p>Inline image</p>');
		$email->attach('mixed-data', 'attachment', 'mixed.txt', 'text/plain');
		$email->attach('related-data', 'inline', 'related.png', 'image/png');
		$cid = $email->attachment_cid('related-data');

		$email->build_headers();
		$this->assertTrue($email->build_message());

		$header = $email->get_protected('_header_str');
		$body = $email->get_protected('_finalbody');
		$this->assertStringContains('Content-Type: multipart/mixed; boundary=', $header);
		$this->assertStringContains('Content-Type: multipart/related; boundary=', $body);
		$this->assertStringContains('Content-ID: <'.$cid.'>', $body);
		$this->assertStringContains('mixed.txt', $body);
		$this->assertStringContains('related.png', $body);
	}

	// --------------------------------------------------------------------

	public function test_send_without_recipients_and_success_auto_clear()
	{
		$empty = new Email_test_Email();
		$empty->from('sender@example.com');
		$this->assertFalse($empty->send());
		$this->assertStringContains('No recipients', $empty->print_debugger());

		foreach (array('To', 'Cc', 'Bcc') as $header)
		{
			$header_recipient = new Email_test_Spool_Email();
			$header_recipient->from('sender@example.com')
				->set_header($header, 'recipient@example.com')
				->subject('Header recipient')
				->message('Body');
			$this->assertTrue($header_recipient->send(FALSE));
		}

		$email = new Email_test_Spool_Email();
		$email->from('sender@example.com')->to('recipient@example.com');
		$email->subject('Subject')->message('Body');
		$this->assertTrue($email->send());
		$this->assertSame('', $email->get_protected('_subject'));
		$this->assertSame('', $email->get_protected('_body'));
		$this->assertSame(array(), $email->get_protected('_recipients'));

		$keep = new Email_test_Spool_Email();
		$keep->from('sender@example.com')->to('recipient@example.com');
		$keep->subject('Keep subject')->message('Keep body');
		$this->assertTrue($keep->send(FALSE));
		$this->assertTrue($keep->get_protected('_subject') !== '');
		$this->assertStringContains('Keep body', $keep->get_protected('_body'));
	}

	// --------------------------------------------------------------------

	public function test_send_batch_bcc_mode()
	{
		$email = new Email_test_Batch_Email();
		$email->from('sender@example.com')->subject('Batch')->message('Batch body');
		$email->bcc_batch_mode = TRUE;
		$email->bcc_batch_size = 2;
		$email->set_protected('_bcc_array', array(
			'a@example.com',
			'b@example.com',
			'c@example.com'
		));

		$this->assertTrue($email->send());
		$this->assertSame(2, $email->spool_calls);
		$this->assertSame('', $email->get_protected('_subject'));
		$this->assertSame(array(), $email->get_protected('_bcc_array'));

		$keep = new Email_test_Batch_Email();
		$keep->from('sender@example.com')->subject('Batch')->message('Batch body');
		$keep->bcc_batch_mode = TRUE;
		$keep->bcc_batch_size = 2;
		$keep->set_protected('_bcc_array', array(
			'a@example.com',
			'b@example.com',
			'c@example.com'
		));

		$this->assertTrue($keep->send(FALSE));
		$this->assertSame(2, $keep->spool_calls);
		$this->assertTrue($keep->get_protected('_subject') !== '');
		$this->assertSame(array(
			'a@example.com',
			'b@example.com',
			'c@example.com'
		), $keep->get_protected('_bcc_array'));

		$failed = new Email_test_Batch_Email();
		$failed->from('sender@example.com')->subject('Batch')->message('Batch body');
		$failed->bcc_batch_mode = TRUE;
		$failed->bcc_batch_size = 2;
		$failed->spool_result = FALSE;
		$failed->set_protected('_bcc_array', array(
			'a@example.com',
			'b@example.com',
			'c@example.com'
		));

		$this->assertFalse($failed->send());
		$this->assertSame(2, $failed->spool_calls);
		$this->assertTrue($failed->get_protected('_subject') !== '');
		$this->assertSame(array(
			'a@example.com',
			'b@example.com',
			'c@example.com'
		), $failed->get_protected('_bcc_array'));
	}

	// --------------------------------------------------------------------

	public function test_batch_bcc_send_smtp_protocol_updates_bcc_array()
	{
		$email = new Email_test_Batch_Email(array('protocol' => 'smtp'));
		$email->bcc_batch_mode = TRUE;
		$email->bcc_batch_size = 2;
		$email->set_protected('_bcc_array', array(
			'a@example.com',
			'b@example.com',
			'c@example.com'
		));

		$this->assertTrue($email->batch_bcc_send());

		$this->assertSame(2, $email->spool_calls);
		$this->assertSame(array('c@example.com'), $email->get_protected('_bcc_array'));
	}

	// --------------------------------------------------------------------

	private function _php_cli_binary()
	{
		if (defined('PHP_BINARY') && PHP_BINARY !== '' && @is_executable(PHP_BINARY))
		{
			return PHP_BINARY;
		}

		if (defined('PHP_BINDIR'))
		{
			$candidate = PHP_BINDIR.DIRECTORY_SEPARATOR.'php';
			if (@is_executable($candidate))
			{
				return $candidate;
			}
		}

		foreach (array('/usr/local/bin/php', '/usr/bin/php') as $candidate)
		{
			if (@is_executable($candidate))
			{
				return $candidate;
			}
		}

		return FALSE;
	}

	// --------------------------------------------------------------------

	private function _start_smtp_server($handler, &$process, &$pipes, &$log_file)
	{
		$php = $this->_php_cli_binary();
		if ($php === FALSE)
		{
			return FALSE;
		}

		$probe = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
		if ( ! $probe)
		{
			return FALSE;
		}
		$name = stream_socket_get_name($probe, FALSE);
		fclose($probe);
		$port = (int) substr($name, strrpos($name, ':') + 1);

		$unique = uniqid('', TRUE);
		$ready = $this->dir.'/smtp_ready_'.$unique;
		$log_file = $this->dir.'/smtp_log_'.$unique;
		$script_file = $this->dir.'/smtp_server_'.$unique.'.php';
		$script = "<?php\n"
			.'$port = (int) $argv[1];'."\n"
			.'$ready = $argv[2];'."\n"
			.'$log_file = $argv[3];'."\n"
			.'$server = @stream_socket_server("tcp://127.0.0.1:".$port, $errno, $errstr);'."\n"
			.'if ( ! $server) { file_put_contents($ready, "ERR"); exit(1); }'."\n"
			.'file_put_contents($ready, "OK");'."\n"
			.'$client = @stream_socket_accept($server, 10);'."\n"
			.'if ($client) {'."\n"
			.$handler."\n"
			.'}'."\n"
			.'@fclose($client); @fclose($server);'."\n";
		file_put_contents($script_file, $script);

		$descriptors = array(
			0 => array('pipe', 'r'),
			1 => array('pipe', 'w'),
			2 => array('pipe', 'w')
		);
		$command = escapeshellarg($php).' '.escapeshellarg($script_file).' '.$port
			.' '.escapeshellarg($ready).' '.escapeshellarg($log_file);
		$process = proc_open($command, $descriptors, $pipes);
		if ( ! is_resource($process))
		{
			return FALSE;
		}
		fclose($pipes[0]);
		$pipes[0] = NULL;

		for ($i = 0; $i < 150; $i++)
		{
			if (file_exists($ready))
			{
				break;
			}
			usleep(20000);
		}

		if ( ! file_exists($ready) OR trim(file_get_contents($ready)) !== 'OK')
		{
			$this->_stop_smtp_server($process, $pipes);
			return FALSE;
		}

		return $port;
	}

	// --------------------------------------------------------------------

	private function _stop_smtp_server($process, &$pipes)
	{
		$stdout = isset($pipes[1]) ? stream_get_contents($pipes[1]) : '';
		isset($pipes[1]) && fclose($pipes[1]);
		$stderr = isset($pipes[2]) ? stream_get_contents($pipes[2]) : '';
		isset($pipes[2]) && fclose($pipes[2]);
		$code = proc_close($process);

		return array('stdout' => $stdout, 'stderr' => $stderr, 'exit_code' => $code);
	}

	// --------------------------------------------------------------------

	private function _new_smtp_email_for_send()
	{
		$email = new Email_test_SMTP_Email(array('protocol' => 'smtp', 'smtp_host' => 'smtp.example.com'));
		$email->from('sender@example.com')->to('recipient@example.com');
		$email->subject('Hi')->message('Body');
		return $email;
	}

	// --------------------------------------------------------------------

	public function test_smtp_send_success_with_cc_bcc_and_empty_entries()
	{
		$email = $this->_new_smtp_email_for_send();
		$email->set_protected('_cc_array', array('', 'cc@example.com'));
		$email->set_protected('_bcc_array', array('', 'bcc@example.com'));
		$email->queue_replies(array(
			"250 OK\r\n",
			"250 OK\r\n",
			"250 OK\r\n",
			"250 OK\r\n",
			"354 Go\r\n",
			"250 Queued\r\n",
			"221 Bye\r\n"
		));

		$this->assertTrue($email->send(FALSE));

		$sent = $email->sent_data;
		$this->assertCount(8, $sent);
		$this->assertSame('MAIL FROM:<sender@example.com>', $sent[0]);
		$this->assertSame('RCPT TO:<recipient@example.com>', $sent[1]);
		$this->assertSame('RCPT TO:<cc@example.com>', $sent[2]);
		$this->assertSame('RCPT TO:<bcc@example.com>', $sent[3]);
		$this->assertSame('DATA', $sent[4]);
		$this->assertSame('.', $sent[6]);
		$this->assertSame('QUIT', $sent[7]);
	}

	// --------------------------------------------------------------------

	public function test_smtp_send_failure_paths()
	{
		$email = $this->_new_smtp_email_for_send();
		$email->queue_replies(array("500 Bad from\r\n", "221 Bye\r\n"));
		$this->assertFalse($email->send(FALSE));
		$this->assertStringContains('SMTP error: 500 Bad from', $email->print_debugger());

		$email = $this->_new_smtp_email_for_send();
		$email->queue_replies(array("250 OK\r\n", "500 Bad recipient\r\n", "221 Bye\r\n"));
		$this->assertFalse($email->send(FALSE));
		$this->assertStringContains('SMTP error: 500 Bad recipient', $email->print_debugger());

		$email = new Email_test_SMTP_Email(array('protocol' => 'smtp', 'smtp_host' => 'smtp.example.com'));
		$email->from('sender@example.com')->to('recipient@example.com')->cc('cc@example.com');
		$email->subject('Hi')->message('Body');
		$email->queue_replies(array(
			"250 OK\r\n",
			"250 OK\r\n",
			"500 Bad cc\r\n",
			"221 Bye\r\n"
		));
		$this->assertFalse($email->send(FALSE));
		$this->assertStringContains('SMTP error: 500 Bad cc', $email->print_debugger());

		$email = new Email_test_SMTP_Email(array('protocol' => 'smtp', 'smtp_host' => 'smtp.example.com'));
		$email->from('sender@example.com')->to('recipient@example.com')->bcc('bcc@example.com');
		$email->subject('Hi')->message('Body');
		$email->queue_replies(array(
			"250 OK\r\n",
			"250 OK\r\n",
			"500 Bad bcc\r\n",
			"221 Bye\r\n"
		));
		$this->assertFalse($email->send(FALSE));
		$this->assertStringContains('SMTP error: 500 Bad bcc', $email->print_debugger());

		$email = $this->_new_smtp_email_for_send();
		$email->queue_replies(array(
			"250 OK\r\n",
			"250 OK\r\n",
			"500 Bad data\r\n",
			"221 Bye\r\n"
		));
		$this->assertFalse($email->send(FALSE));
		$this->assertStringContains('SMTP error: 500 Bad data', $email->print_debugger());

		$email = $this->_new_smtp_email_for_send();
		$email->queue_replies(array(
			"250 OK\r\n",
			"250 OK\r\n",
			"354 Go\r\n",
			"500 Final failure\r\n",
			"221 Bye\r\n"
		));
		$this->assertFalse($email->send(FALSE));
		$this->assertStringContains('SMTP error: 500 Final failure', $email->print_debugger());
	}

	// --------------------------------------------------------------------

	public function test_smtp_helo_starttls_quit_and_hostname_variants()
	{
		$backup = $_SERVER;
		$_SERVER['SERVER_NAME'] = 'mail.example.com';
		unset($_SERVER['SERVER_ADDR']);

		$email = new Email_test_SMTP_Email();
		$email->charset = 'us-ascii';
		$email->set_protected('_smtp_auth', FALSE);
		$this->assertTrue($email->send_command('hello'));
		$this->assertSame('HELO mail.example.com', $email->sent_data[0]);

		$email->sent_data = array();
		$_SERVER['SERVER_NAME'] = '';
		$_SERVER['SERVER_ADDR'] = '10.0.0.2';
		$this->assertTrue($email->send_command('hello'));
		$this->assertSame('HELO [10.0.0.2]', $email->sent_data[0]);

		$email->sent_data = array();
		$email->queue_replies(array("220 Ready\r\n"));
		$this->assertTrue($email->send_command('starttls'));
		$this->assertSame('STARTTLS', $email->sent_data[0]);

		$stream = fopen('php://memory', 'r+');
		$email->sent_data = array();
		$email->set_protected('_smtp_connect', $stream);
		$email->queue_replies(array("221 Bye\r\n"));
		$this->assertTrue($email->send_command('quit'));
		$this->assertSame('QUIT', $email->sent_data[0]);
		$closed = ! is_resource($stream);
		$email->set_protected('_smtp_connect', NULL);
		if ( ! $closed)
		{
			fclose($stream);
		}

		$plain = new Email_test_Email();
		$_SERVER['SERVER_NAME'] = 'mail.example.com';
		unset($_SERVER['SERVER_ADDR']);
		$host_with_name = $plain->get_hostname();

		$_SERVER['SERVER_NAME'] = '';
		$_SERVER['SERVER_ADDR'] = '10.0.0.1';
		$host_with_empty_name = $plain->get_hostname();

		unset($_SERVER['SERVER_NAME']);
		$host_with_addr = $plain->get_hostname();

		$_SERVER['SERVER_ADDR'] = '';
		$host_with_empty_values = $plain->get_hostname();

		unset($_SERVER['SERVER_ADDR']);
		$host_fallback = $plain->get_hostname();

		$system_hostname = gethostname();
		$expected_fallback = ($system_hostname !== FALSE && $system_hostname !== '')
			? $system_hostname
			: '[127.0.0.1]';

		$_SERVER['SERVER_NAME'] = '';
		$_SERVER['SERVER_ADDR'] = '';
		$deterministic = new Email_test_Hostname_Email();
		$deterministic->system_hostname = FALSE;
		$host_failed_system_hostname = $deterministic->get_hostname();
		$deterministic->system_hostname = '';
		$host_empty_system_hostname = $deterministic->get_hostname();
		$deterministic->system_hostname = 'ci-system-host';
		$host_custom_system_hostname = $deterministic->get_hostname();

		$_SERVER = $backup;

		$this->assertTrue($closed);
		$this->assertSame('mail.example.com', $host_with_name);
		$this->assertSame('[10.0.0.1]', $host_with_empty_name);
		$this->assertSame('[10.0.0.1]', $host_with_addr);
		$this->assertSame($expected_fallback, $host_with_empty_values);
		$this->assertSame($expected_fallback, $host_fallback);
		$this->assertNotSame('', $host_fallback);
		$this->assertNotSame('[]', $host_fallback);
		$this->assertSame('[127.0.0.1]', $host_failed_system_hostname);
		$this->assertSame('[127.0.0.1]', $host_empty_system_hostname);
		$this->assertSame('ci-system-host', $host_custom_system_hostname);
	}

	// --------------------------------------------------------------------

	public function test_smtp_connect_reuses_resource_and_reports_failure()
	{
		$email = new Email_test_Email();
		$stream = fopen('php://memory', 'r+');
		$email->set_protected('_smtp_connect', $stream);
		$reused = $email->connect_smtp();
		$email->set_protected('_smtp_connect', NULL);
		fclose($stream);

		$server = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
		if ( ! $server)
		{
			$this->markTestSkipped('Unable to allocate a local TCP port.');
		}
		$name = stream_socket_get_name($server, FALSE);
		fclose($server);
		$port = (int) substr($name, strrpos($name, ':') + 1);

		$failed = new Email_test_Email(array(
			'protocol' => 'smtp',
			'smtp_host' => '127.0.0.1',
			'smtp_port' => $port,
			'smtp_timeout' => 1
		));
		$result = @$failed->connect_smtp();
		$debug = $failed->print_debugger();

		$this->assertTrue($reused);
		$this->assertFalse($result);
		$this->assertStringContains('SMTP error:', $debug);
	}

	// --------------------------------------------------------------------

	public function test_send_data_success_and_failure()
	{
		$email = new Email_test_Email();
		$stream = fopen('php://memory', 'r+');
		$email->set_protected('_smtp_connect', $stream);
		$result = $email->send_data('hello');
		rewind($stream);
		$written = stream_get_contents($stream);
		$email->set_protected('_smtp_connect', NULL);
		fclose($stream);

		$this->assertTrue($result);
		$this->assertSame("hello\n", $written);

		$empty = new Email_test_Email();
		$empty->newline = '';
		$empty_result = $this->ci_call_without_php_errors(function () use ($empty)
		{
			return $empty->send_data('');
		});
		$this->assertTrue($empty_result);

		if (version_compare(PHP_VERSION, '7.0.0', '<'))
		{
			return;
		}

		if ( ! in_array('email-test-fail', stream_get_wrappers(), TRUE))
		{
			stream_wrapper_register('email-test-fail', 'Email_test_Failing_Stream');
		}
		$failed = new Email_test_Email();
		$failed->smtp_timeout = 1;
		$stream = fopen('email-test-fail://write', 'wb');
		$failed->set_protected('_smtp_connect', $stream);
		$failed_result = $failed->send_data('cannot write');
		$failed->set_protected('_smtp_connect', NULL);
		fclose($stream);

		$this->assertFalse($failed_result);
		$this->assertStringContains('email_smtp_data_failure', $failed->print_debugger());
	}

	// --------------------------------------------------------------------

	public function test_get_raw_smtp_data_reads_until_space_line_and_empty()
	{
		$email = new Email_test_Email();
		$stream = fopen('php://memory', 'r+');
		fwrite($stream, "250-first\r\n250 second\r\n");
		rewind($stream);
		$email->set_protected('_smtp_connect', $stream);
		$data = $email->get_raw_smtp_data();
		$email->set_protected('_smtp_connect', NULL);
		fclose($stream);

		$stream = fopen('php://memory', 'r+');
		rewind($stream);
		$email->set_protected('_smtp_connect', $stream);
		$empty = $email->get_raw_smtp_data();
		$email->set_protected('_smtp_connect', NULL);
		fclose($stream);

		$this->assertSame("250-first\r\n250 second\r\n", $data);
		$this->assertSame('', $empty);
	}

	// --------------------------------------------------------------------

	public function test_byte_safe_helpers_with_func_overload()
	{
		$property = new ReflectionProperty('CI_Email', 'func_overload');
		if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
		$previous = $property->getValue();

		$property->setValue(NULL, FALSE);
		$plain_len = Email_test_Email::byte_strlen("Caf\xC3\xA9");
		$plain_full = Email_test_Email::byte_substr('abcdef', 1);
		$plain_part = Email_test_Email::byte_substr('abcdef', 1, 3);
		$plain_neg = Email_test_Email::byte_substr('abcdef', -2);

		$mb = extension_loaded('mbstring') && function_exists('mb_strlen');
		if ($mb)
		{
			$property->setValue(NULL, TRUE);
			$over_len = Email_test_Email::byte_strlen("Caf\xC3\xA9");
			$over_full = Email_test_Email::byte_substr('abcdef', 2);
			$over_part = Email_test_Email::byte_substr('abcdef', 1, 3);
			$over_neg = Email_test_Email::byte_substr('abcdef', -2);
		}

		$property->setValue(NULL, $previous);

		$this->assertSame(5, $plain_len);
		$this->assertSame('bcdef', $plain_full);
		$this->assertSame('bcd', $plain_part);
		$this->assertSame('ef', $plain_neg);

		if ($mb)
		{
			$this->assertSame(5, $over_len);
			$this->assertSame('cdef', $over_full);
			$this->assertSame('bcd', $over_part);
			$this->assertSame('ef', $over_neg);
		}
	}

	// --------------------------------------------------------------------

	public function test_q_encoding_invalid_utf8_and_mbstring_fallback()
	{
		if (ICONV_ENABLED === TRUE)
		{
			$email = new Email_test_Email();
			$encoded = $this->ci_call_without_php_errors(function () use ($email)
			{
				return array(
					$email->prep_q_encoding("\xFF\xFE"),
					$email->prep_q_encoding("Caf\xC3\xA9\xFF")
				);
			});

			$this->assertSame(array('=?UTF-8?Q??=', '=?UTF-8?Q??='), $encoded);
		}

		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<'PHP'
date_default_timezone_set('UTC');
if ( ! extension_loaded('mbstring'))
{
	echo 'SKIP';
	exit(0);
}
define('MB_ENABLED', TRUE);
define('ICONV_ENABLED', FALSE);
function config_item($item) { return $item === 'charset' ? 'utf-8' : NULL; }
function log_message($level, $message) { return TRUE; }
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
define('BASEPATH', __PROJECT_BASE__.'system/');
require BASEPATH.'libraries/Email.php';
class Q_Encoding_Email extends CI_Email {
	public function encode($str) { return $this->_prep_q_encoding($str); }
}
$email = new Q_Encoding_Email();
echo $email->encode("Caf\xC3\xA9");
PHP;
		$script = str_replace('__PROJECT_BASE__', $project_base, $script);
		$response = $this->run_php_cli($script);
		$this->assertNotFalse($response);
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		if (trim($response['output']) === 'SKIP')
		{
			$this->markTestSkipped('mbstring is not available.');
		}
		$this->assertSame('=?UTF-8?Q?=43=61=66=C3?=', $response['output']);
	}

	// --------------------------------------------------------------------

	public function test_idn_validation_branches_via_subprocess()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<'PHP'
date_default_timezone_set('UTC');
if (function_exists('idn_to_ascii'))
{
	echo 'SKIP';
	exit(0);
}
if ( ! function_exists('idn_to_ascii'))
{
	function idn_to_ascii($domain, $options = 0, $variant = 0)
	{
		if ($domain === '')
		{
			throw new Exception('idn_to_ascii() must not be called with an empty domain.');
		}
		if (strpos($domain, 'fail') !== FALSE)
		{
			return FALSE;
		}
		if (defined('MOCK_INTL_UTS46') && MOCK_INTL_UTS46 === 1)
		{
			return 'xn--variant.de';
		}
		return 'xn--plain.de';
	}
}
if (isset($argv[1]) && $argv[1] === 'variant')
{
	define('MOCK_INTL_UTS46', 1);
	defined('INTL_IDNA_VARIANT_UTS46') OR define('INTL_IDNA_VARIANT_UTS46', 1);
}
function config_item($item) { return $item === 'charset' ? 'utf-8' : NULL; }
function log_message($level, $message) { return TRUE; }
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
define('BASEPATH', __PROJECT_BASE__.'system/');
require BASEPATH.'libraries/Email.php';
class Idn_Email extends CI_Email {
	public function shell(&$email) { return $this->_validate_email_for_shell($email); }
}
$email = new Idn_Email();
$good = "user@b\xC3\xBCcher.de";
$shell_good = $good;
$shell_result = $email->shell($shell_good);
$valid_result = $email->valid_email($good);
$bad = "user@fail\xC3\xBC.de";
$shell_bad = $bad;
$shell_bad_result = $email->shell($shell_bad);
$valid_bad_result = $email->valid_email($bad);
$empty = 'user@';
$shell_empty = $empty;
$shell_empty_result = $email->shell($shell_empty);
$valid_empty_result = $email->valid_email($empty);
echo json_encode(array(
	$shell_result,
	$shell_good,
	$valid_result,
	$shell_bad_result,
	$shell_bad,
	$valid_bad_result,
	$shell_empty_result,
	$shell_empty,
	$valid_empty_result
));
PHP;
		$script = str_replace('__PROJECT_BASE__', $project_base, $script);
		$flags = (function_exists('idn_to_ascii') && is_php('8.0'))
			? array('-d', 'disable_functions=idn_to_ascii')
			: array();

		foreach (array('variant' => 'user@xn--variant.de', 'plain' => 'user@xn--plain.de') as $mode => $expected_email)
		{
			$response = $this->run_php_cli($script, array($mode), array(), $flags);
			$this->assertNotFalse($response);
			if (trim($response['output']) === 'SKIP')
			{
				$this->markTestSkipped('idn_to_ascii is already provided by the intl extension.');
			}
			$this->assertSame(0, $response['exit_code'], $response['stderr']);
			$data = json_decode($response['output'], TRUE);
			$this->assertSame(TRUE, $data[0]);
			$this->assertSame($expected_email, $data[1]);
			$this->assertSame(TRUE, $data[2]);
			$this->assertSame(FALSE, $data[3]);
			$this->assertSame("user@fail\xC3\xBC.de", $data[4]);
			$this->assertSame(FALSE, $data[5]);
			$this->assertSame(FALSE, $data[6]);
			$this->assertSame('user@', $data[7]);
			$this->assertSame(FALSE, $data[8]);
		}
	}

	// --------------------------------------------------------------------

	public function test_send_with_mail_paths_via_subprocess()
	{
		$sendmail = $this->dir.'/sendmail';
		$args_log = $this->dir.'/sendmail_args';
		$body_log = $this->dir.'/sendmail_body';
		file_put_contents(
			$sendmail,
			"#!/bin/sh\nprintf '%s\\n' \"\$*\" >> ".escapeshellarg($args_log)."\ncat >> ".escapeshellarg($body_log)."\n"
		);
		chmod($sendmail, 0755);

		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<'PHP'
date_default_timezone_set('UTC');
define('MB_ENABLED', extension_loaded('mbstring'));
define('ICONV_ENABLED', extension_loaded('iconv'));
function config_item($item) { return $item === 'charset' ? 'utf-8' : NULL; }
function log_message($level, $message) { return TRUE; }
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
define('BASEPATH', __PROJECT_BASE__.'system/');
require BASEPATH.'libraries/Email.php';
class Mail_Path_Email extends CI_Email {
	public function run_mail($from, $safe_mode = FALSE)
	{
		$this->_safe_mode = $safe_mode;
		$this->from($from)->to('recipient@example.com')->subject('Hi')->message('Body');
		$this->_build_headers();
		$this->_build_message();
		return $this->_send_with_mail();
	}
}
$email = new Mail_Path_Email();
$valid = $email->run_mail('sender@example.com');
$email->clear();
$invalid = $email->run_mail('not an email');
$email->clear();
$safe = $email->run_mail('sender@example.com', TRUE);
echo json_encode(array($valid, $invalid, $safe));
PHP;
		$script = str_replace('__PROJECT_BASE__', $project_base, $script);

		$response = $this->run_php_cli($script, array(), array('sendmail_path' => $sendmail));
		$this->assertNotFalse($response);
		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('[true,true,true]', $response['output']);
		$args = file($args_log, FILE_IGNORE_NEW_LINES);
		$this->assertCount(3, $args);
		$this->assertStringContains('-f sender@example.com', $args[0]);
		$this->assertFalse(strpos($args[1], '-f ') !== FALSE);
		$this->assertFalse(strpos($args[2], '-f ') !== FALSE);
		$this->assertStringContains('Body', file_get_contents($body_log));

		if (@is_executable('/bin/false'))
		{
			$failed = $this->run_php_cli($script, array(), array('sendmail_path' => '/bin/false'));
			$this->assertNotFalse($failed);
			$this->assertSame(0, $failed['exit_code'], $failed['stderr']);
			$this->assertSame('[false,false,false]', $failed['output']);
		}
	}

	// --------------------------------------------------------------------

	public function test_sendmail_protocol_success_args_and_failure_paths()
	{
		$args_log = $this->dir.'/sendmail_script_args';
		$body_log = $this->dir.'/sendmail_script_body';
		$success = $this->dir.'/sendmail_script_success';
		file_put_contents(
			$success,
			"#!/bin/sh\nprintf '%s\\n' \"\$*\" > ".escapeshellarg($args_log)."\ncat > ".escapeshellarg($body_log)."\n"
		);
		chmod($success, 0755);

		$email = new Email_test_Email(array('protocol' => 'sendmail'));
		$email->mailpath = $success;
		$email->from('sender@example.com')->to('recipient@example.com')->subject('Hi')->message('Body');
		$this->assertTrue($email->send_with_sendmail());
		$this->assertStringContains('-oi -f sender@example.com -t', file_get_contents($args_log));
		$body = file_get_contents($body_log);
		$this->assertStringContains('To: recipient@example.com', $body);
		$this->assertStringContains('Body', $body);

		$invalid = new Email_test_Email(array('protocol' => 'sendmail'));
		$invalid->mailpath = $success;
		$invalid->from('bad sender')->to('recipient@example.com')->subject('Hi')->message('Body');
		$this->assertTrue($invalid->send_with_sendmail());
		$args = file_get_contents($args_log);
		$this->assertStringContains('-oi -t', $args);
		$this->assertFalse(strpos($args, '-f ') !== FALSE);

		$failure = $this->dir.'/sendmail_script_failure';
		file_put_contents($failure, "#!/bin/sh\ncat >/dev/null\nexit 2\n");
		chmod($failure, 0755);
		$failed = new Email_test_Email(array('protocol' => 'sendmail'));
		$failed->mailpath = $failure;
		$failed->set_protected('_headers', array('From' => '<sender@example.com>'));
		$failed->set_protected('_header_str', "From: sender@example.com\n");
		$failed->set_protected('_finalbody', 'Body');
		$this->assertFalse($failed->send_with_sendmail_raw());
		$debug = $failed->print_debugger();
		$this->assertStringContains('Exit status', $debug);
		$this->assertStringContains('No socket', $debug);

		$missing = new Email_test_Email(array('protocol' => 'sendmail'));
		$missing->mailpath = $this->dir.'/missing-sendmail 2>/dev/null';
		$missing->set_protected('_headers', array('From' => '<sender@example.com>'));
		$missing->set_protected('_header_str', '');
		$missing->set_protected('_finalbody', '');
		$this->assertFalse($missing->send_with_sendmail_raw());
	}

	// --------------------------------------------------------------------

	public function test_send_and_batch_bcc_return_false_when_build_message_fails()
	{
		$email = new Email_test_BuildFail_Email();
		$email->from('sender@example.com')->to('recipient@example.com')
			->subject('Hi')->message('Body');
		$this->assertFalse($email->send(FALSE));
		$this->assertSame(0, $email->spool_calls);

		$batch = new Email_test_BuildFail_Email();
		$batch->from('sender@example.com')->subject('Hi')->message('Body');
		$batch->bcc_batch_mode = TRUE;
		$batch->bcc_batch_size = 1;
		$batch->set_protected('_bcc_array', array('a@example.com', 'b@example.com'));
		$this->assertFalse($batch->batch_bcc_send());
		$this->assertSame(0, $batch->spool_calls);
	}

	// --------------------------------------------------------------------

	public function test_smtp_send_failure_on_connect_and_auth()
	{
		$email = $this->_new_smtp_email_for_send();
		$email->connect_result = FALSE;
		$this->assertFalse($email->send_with_smtp());
		$this->assertSame(array(), $email->sent_data);

		$email = $this->_new_smtp_email_for_send();
		$email->set_protected('_smtp_auth', TRUE);
		$this->assertFalse($email->send_with_smtp());
		$this->assertStringContains('No SMTP username/password', $email->print_debugger());
		$stream = $email->get_protected('_smtp_connect');
		$email->set_protected('_smtp_connect', NULL);
		if (is_resource($stream))
		{
			fclose($stream);
		}
	}

	// --------------------------------------------------------------------

	public function test_smtp_auth_failure_branches_and_keepalive_reset_flag()
	{
		$email = new Email_test_SMTP_Email();
		$email->set_protected('_smtp_auth', TRUE);
		$email->smtp_user = 'user';
		$email->smtp_pass = 'pass';
		$email->queue_replies(array("535 Login failed\r\n"));
		$this->assertFalse($email->authenticate());
		$this->assertStringContains('Failed login: 535 Login failed', $email->print_debugger());

		$email = new Email_test_SMTP_Email();
		$email->set_protected('_smtp_auth', TRUE);
		$email->smtp_user = 'user';
		$email->smtp_pass = 'pass';
		$email->queue_replies(array(
			"334 VXNlcm5hbWU6\r\n",
			"334 UGFzc3dvcmQ6\r\n",
			"535 Bad password\r\n"
		));
		$this->assertFalse($email->authenticate());
		$this->assertStringContains('Auth password failed: 535 Bad password', $email->print_debugger());

		$email = new Email_test_SMTP_Email();
		$email->smtp_keepalive = TRUE;
		$email->set_protected('_smtp_auth', TRUE);
		$email->smtp_user = 'user';
		$email->smtp_pass = 'pass';
		$email->queue_replies(array(
			"334 VXNlcm5hbWU6\r\n",
			"334 UGFzc3dvcmQ6\r\n",
			"235 Auth OK\r\n"
		));
		$this->assertTrue($email->authenticate());
		$this->assertFalse($email->get_protected('_smtp_auth'));
	}

	// --------------------------------------------------------------------

	public function test_smtp_keepalive_send_uses_reset()
	{
		$email = $this->_new_smtp_email_for_send();
		$email->smtp_keepalive = TRUE;
		$email->set_protected('_smtp_auth', TRUE);
		$email->smtp_user = 'user';
		$email->smtp_pass = 'pass';
		$email->queue_replies(array(
			"334 VXNlcm5hbWU6\r\n",
			"334 UGFzc3dvcmQ6\r\n",
			"235 Auth OK\r\n",
			"250 OK\r\n",
			"250 OK\r\n",
			"354 Go\r\n",
			"250 Queued\r\n",
			"250 Reset OK\r\n"
		));

		$this->assertTrue($email->send(FALSE));
		$sent = $email->sent_data;
		$this->assertSame('AUTH LOGIN', $sent[0]);
		$this->assertSame('MAIL FROM:<sender@example.com>', $sent[3]);
		$this->assertSame('RCPT TO:<recipient@example.com>', $sent[4]);
		$this->assertSame('DATA', $sent[5]);
		$this->assertSame('.', $sent[7]);
		$this->assertSame('RSET', $sent[8]);
		$this->assertFalse($email->get_protected('_smtp_auth'));

		$stream = $email->get_protected('_smtp_connect');
		$email->set_protected('_smtp_connect', NULL);
		if (is_resource($stream))
		{
			fclose($stream);
		}
	}

	// --------------------------------------------------------------------

	public function test_smtp_connect_success_and_tls_failure_with_local_server()
	{
		$handler = <<<'PHP'
fwrite($client, "220 smtp.test ready\r\n");
while (($line = fgets($client, 512)) !== FALSE)
{
	file_put_contents($log_file, $line, FILE_APPEND);
	$upper = strtoupper(trim($line));
	if (strpos($upper, 'EHLO') === 0 OR strpos($upper, 'HELO') === 0)
	{
		fwrite($client, "250-smtp.test\r\n250 OK\r\n");
	}
	elseif (strpos($upper, 'STARTTLS') === 0)
	{
		fwrite($client, "220 Ready TLS\r\n");
	}
	elseif (strpos($upper, 'QUIT') === 0)
	{
		fwrite($client, "221 Bye\r\n");
		break;
	}
	else
	{
		fwrite($client, "250 OK\r\n");
	}
}
PHP;
		$process = NULL;
		$pipes = array();
		$log_file = '';
		$port = $this->_start_smtp_server($handler, $process, $pipes, $log_file);
		if ($port === FALSE)
		{
			$this->markTestSkipped('Unable to start a local SMTP test server.');
		}

		$email = new Email_test_Email(array(
			'protocol' => 'smtp',
			'smtp_host' => '127.0.0.1',
			'smtp_port' => $port,
			'smtp_timeout' => 3
		));
		$result = @$email->connect_smtp();
		$stream = $email->get_protected('_smtp_connect');
		$email->set_protected('_smtp_connect', NULL);
		if (is_resource($stream))
		{
			fclose($stream);
		}
		$server = $this->_stop_smtp_server($process, $pipes);
		$debug = $email->print_debugger();
		$log = file_exists($log_file) ? file_get_contents($log_file) : '';

		$this->assertTrue($result, 'SMTP server stderr: '.$server['stderr']);
		$this->assertStringContains('220 smtp.test ready', $debug);
		$this->assertStringContains('EHLO ', $log);

		$tls_handler = <<<'PHP'
fwrite($client, "220 smtp.test ready\r\n");
$line = fgets($client, 512);
file_put_contents($log_file, $line, FILE_APPEND);
fwrite($client, "250 OK\r\n");
$line = fgets($client, 512);
file_put_contents($log_file, $line, FILE_APPEND);
fwrite($client, "220 Ready TLS\r\n");
fflush($client);
usleep(50000);
@fclose($client);
PHP;
		$process = NULL;
		$pipes = array();
		$log_file = '';
		$port = $this->_start_smtp_server($tls_handler, $process, $pipes, $log_file);
		if ($port === FALSE)
		{
			$this->markTestSkipped('Unable to start a local SMTP test server.');
		}

		$tls = new Email_test_Email(array(
			'protocol' => 'smtp',
			'smtp_host' => '127.0.0.1',
			'smtp_port' => $port,
			'smtp_timeout' => 3,
			'smtp_crypto' => 'tls'
		));
		$result = @$tls->connect_smtp();
		$stream = $tls->get_protected('_smtp_connect');
		$tls->set_protected('_smtp_connect', NULL);
		if (is_resource($stream))
		{
			fclose($stream);
		}
		$server = $this->_stop_smtp_server($process, $pipes);
		$debug = $tls->print_debugger();
		$log = file_exists($log_file) ? file_get_contents($log_file) : '';

		$this->assertFalse($result);
		$this->assertStringContains('SMTP error:', $debug);
		$this->assertStringContains('STARTTLS', $log);
	}

	// --------------------------------------------------------------------

	public function test_send_data_zero_write_retries_and_times_out()
	{
		if ( ! in_array('email-test-zero', stream_get_wrappers(), TRUE))
		{
			stream_wrapper_register('email-test-zero', 'Email_test_Zero_Stream');
		}

		$email = new Email_test_Email();
		$email->smtp_timeout = -1;
		$stream = fopen('email-test-zero://write', 'wb');
		if ( ! $stream)
		{
			$this->markTestSkipped('Unable to open the zero-write test stream.');
		}
		$email->set_protected('_smtp_connect', $stream);
		$result = $email->send_data('blocked');
		$email->set_protected('_smtp_connect', NULL);
		fclose($stream);

		$this->assertFalse($result);
		$this->assertStringContains('email_smtp_data_failure', $email->print_debugger());
	}

	// --------------------------------------------------------------------

	public function test_null_and_non_string_inputs_are_handled_without_php_errors()
	{
		$email = new Email_test_Email();
		$empty_wrap = $email->word_wrap('');
		$empty_q = $email->prep_q_encoding('');

		$result = $this->ci_call_without_php_errors(function () use ($email, $empty_wrap, $empty_q)
		{
			$email->from(NULL, NULL);
			$headers = $email->get_protected('_headers');
			$from = array($headers['From'], $headers['Return-Path']);

			$email->reply_to(NULL, NULL);
			$headers = $email->get_protected('_headers');
			$reply_to = $headers['Reply-To'];

			$email->subject(NULL);
			$headers = $email->get_protected('_headers');
			$subject = $headers['Subject'];

			$email->message(NULL);
			$email->set_header('X-Null', NULL);
			$headers = $email->get_protected('_headers');

			$email->set_priority(5);
			$email->set_priority(NULL);

			$attach = $email->attach(NULL);
			$debug = $email->print_debugger();

			$null_charset = new Email_test_Email(array('charset' => NULL));

			return array(
				'from' => $from,
				'reply_to' => $reply_to,
				'subject' => $subject,
				'body' => $email->get_protected('_body'),
				'header' => $headers['X-Null'],
				'str_to_array_null' => $email->str_to_array(NULL),
				'str_to_array_int' => $email->str_to_array(123),
				'priority' => $email->priority,
				'valid_null' => $email->valid_email(NULL),
				'clean_null' => $email->clean_email(NULL),
				'clean_array' => $email->clean_email(array(NULL, 'Name <ok@example.com>')),
				'word_wrap_same' => $email->word_wrap(NULL) === $empty_wrap,
				'prep_q_same' => $email->prep_q_encoding(NULL) === $empty_q,
				'attach' => $attach,
				'debug_has_attachment' => strpos($debug, 'Missing attachment:') !== FALSE,
				'charset' => $null_charset->charset
			);
		});

		$this->assertSame(array(' <>', '<>'), $result['from']);
		$this->assertSame(' <>', $result['reply_to']);
		$this->assertSame('=?UTF-8?Q??=', $result['subject']);
		$this->assertSame('', $result['body']);
		$this->assertSame('', $result['header']);
		$this->assertSame(array(''), $result['str_to_array_null']);
		$this->assertSame(array('123'), $result['str_to_array_int']);
		$this->assertSame(3, $result['priority']);
		$this->assertFalse($result['valid_null']);
		$this->assertSame('', $result['clean_null']);
		$this->assertSame(array('', 'ok@example.com'), $result['clean_array']);
		$this->assertTrue($result['word_wrap_same']);
		$this->assertTrue($result['prep_q_same']);
		$this->assertFalse($result['attach']);
		$this->assertTrue($result['debug_has_attachment']);
		$this->assertSame('', $result['charset']);
	}

	// --------------------------------------------------------------------

	public function test_numeric_and_scalar_inputs_are_handled_without_php_errors()
	{
		$email = new Email_test_Email();
		$expected_subject = $email->prep_q_encoding('123');
		$expected_wrap = $email->word_wrap('123');
		$expected_q = $email->prep_q_encoding('123');

		$result = $this->ci_call_without_php_errors(function () use ($email)
		{
			$email->from(123, 456);
			$headers = $email->get_protected('_headers');
			$from = array($headers['From'], $headers['Return-Path']);

			$email->reply_to(789, 0);
			$headers = $email->get_protected('_headers');
			$reply_to = $headers['Reply-To'];

			$email->subject(123);
			$headers = $email->get_protected('_headers');
			$subject = $headers['Subject'];

			$email->message(456);
			$email->set_header('X-Int', 789);
			$headers = $email->get_protected('_headers');

			$priorities = array();
			foreach (array('1', '5', '3', 0, 6, TRUE, 2.0, NULL) as $priority)
			{
				$email->set_priority($priority);
				$priorities[] = $email->priority;
			}

			$attach = $email->attach(123);
			$debug = $email->print_debugger();

			return array(
				'from' => $from,
				'reply_to' => $reply_to,
				'subject' => $subject,
				'body' => $email->get_protected('_body'),
				'header' => $headers['X-Int'],
				'priorities' => $priorities,
				'valid_int' => $email->valid_email(123),
				'clean_int' => $email->clean_email(123),
				'word_wrap_same' => $email->word_wrap(123) === $email->word_wrap('123'),
				'prep_q_same' => $email->prep_q_encoding(123) === $email->prep_q_encoding('123'),
				'attach' => $attach,
				'debug_has_attachment' => strpos($debug, 'Missing attachment: 123') !== FALSE
			);
		});

		$this->assertSame(array('"456" <123>', '<123>'), $result['from']);
		$this->assertSame('"0" <789>', $result['reply_to']);
		$this->assertSame($expected_subject, $result['subject']);
		$this->assertSame('456', $result['body']);
		$this->assertSame('789', $result['header']);
		$this->assertSame(array(1, 5, 3, 3, 3, 1, 2, 3), $result['priorities']);
		$this->assertFalse($result['valid_int']);
		$this->assertSame('123', $result['clean_int']);
		$this->assertTrue($result['word_wrap_same']);
		$this->assertTrue($result['prep_q_same']);
		$this->assertFalse($result['attach']);
		$this->assertTrue($result['debug_has_attachment']);
		$this->assertSame($expected_wrap, $email->word_wrap('123'));
		$this->assertSame($expected_q, $email->prep_q_encoding('123'));
	}

}
