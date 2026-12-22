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
}

class Email_test_SMTP_Email extends Email_test_Email {

	public $sent_data = array();
	public $smtp_replies = array();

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

	public function _spool_email()
	{
		$this->spool_calls++;
		return TRUE;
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
		$this->assertStringContains(chunk_split(base64_encode('hello attachment')), $body);
		$this->assertStringContains('See attached', $body);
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

		$email->batch_bcc_send();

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
}
