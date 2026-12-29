<?php

class Trackback_test_Lang {

	public $loaded = array();

	public function load($file)
	{
		$this->loaded[] = $file;
		return $this;
	}

	public function line($line)
	{
		return $line;
	}
}

class Trackback_test_Stringable {

	public function __toString()
	{
		return 'UTF-8';
	}
}

class Trackback_test_Trackback extends CI_Trackback {

	public $processed = array();
	public $process_result = TRUE;

	public function process($url, $data)
	{
		$this->processed[] = array($url, $data);
		return $this->process_result;
	}
}

class Trackback_test extends CI_TestCase {

	protected $trackback;
	protected $original_post;
	protected $original_get;

	public function set_up()
	{
		$this->ci_instance_var('lang', new Trackback_test_Lang());
		$this->trackback = new Trackback_test_Trackback();
		$this->original_post = $_POST;
		$this->original_get = $_GET;
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		$_POST = $this->original_post;
		$_GET = $this->original_get;
	}

	// --------------------------------------------------------------------

	public function test_constructor_defaults()
	{
		$this->assertSame('UTF-8', $this->trackback->charset);
		$this->assertTrue($this->trackback->convert_ascii);
		$this->assertSame('', $this->trackback->response);
		$this->assertSame(array(), $this->trackback->error_msg);
		$this->assertSame(array(
			'url' => '',
			'title' => '',
			'excerpt' => '',
			'blog_name' => '',
			'charset' => ''
		), $this->trackback->data);
	}

	// --------------------------------------------------------------------

	public function test_send_requires_array()
	{
		$this->assertFalse($this->trackback->send('not-an-array'));
		$this->assertSame(array('The send() method must be passed an array'), $this->trackback->error_msg);
	}

	// --------------------------------------------------------------------

	public function test_send_requires_all_items_and_reports_each_missing_one()
	{
		$base = array(
			'url' => 'http://example.com/post',
			'title' => 'Title',
			'excerpt' => 'Excerpt',
			'blog_name' => 'Blog',
			'ping_url' => 'http://trackback.example.com/1'
		);

		foreach (array_keys($base) as $missing)
		{
			$data = $base;
			unset($data[$missing]);

			$this->trackback->error_msg = array();
			$this->trackback->processed = array();

			$this->assertFalse($this->trackback->send($data));
			$this->assertSame(array('Required item missing: '.$missing), $this->trackback->error_msg);
			$this->assertSame(array(), $this->trackback->processed);
		}
	}

	// --------------------------------------------------------------------

	public function test_send_prepares_and_posts_trackback_data()
	{
		$this->trackback->processed = array();
		$this->trackback->process_result = TRUE;

		$result = $this->trackback->send(array(
			'url' => 'http://example.com/blog/post-1',
			'title' => 'Hello <b>World</b> & "Friends" - Today',
			'excerpt' => 'A short excerpt with <i>tags</i> & stuff',
			'blog_name' => 'My Blog',
			'charset' => 'UTF-8',
			'ping_url' => 'http://trackback.example.com/1 http://trackback.example.com/2'
		));

		$this->assertTrue($result);
		$this->assertCount(2, $this->trackback->processed);
		$this->assertSame('http://trackback.example.com/1', $this->trackback->processed[0][0]);
		$this->assertSame('http://trackback.example.com/2', $this->trackback->processed[1][0]);

		$expected = 'url='.rawurlencode('http://example.com/blog/post-1')
			.'&title='.rawurlencode('Hello World &amp; &quot;Friends&quot; &#45; Today')
			.'&blog_name='.rawurlencode('My Blog')
			.'&excerpt='.rawurlencode('A short excerpt with tags &amp; stuff')
			.'&charset='.rawurlencode('UTF-8');

		$this->assertSame($expected, $this->trackback->processed[0][1]);
		$this->assertSame($expected, $this->trackback->processed[1][1]);
	}

	// --------------------------------------------------------------------

	public function test_send_returns_false_if_any_process_fails()
	{
		$this->trackback->processed = array();
		$this->trackback->process_result = FALSE;

		$this->assertFalse($this->trackback->send(array(
			'url' => 'http://example.com/post',
			'title' => 'Title',
			'excerpt' => 'Excerpt',
			'blog_name' => 'Blog',
			'ping_url' => 'http://trackback.example.com/1'
		)));

		$this->assertCount(1, $this->trackback->processed);
	}

	// --------------------------------------------------------------------

	public function test_send_default_charset_and_ascii_conversion()
	{
		$this->trackback->processed = array();

		$this->assertTrue($this->trackback->send(array(
			'url' => 'http://example.com/post.htm',
			'title' => "Caf\xC3\xA9",
			'excerpt' => "Cr\xC3\xA8me",
			'blog_name' => 'Blog',
			'ping_url' => 'http://trackback.example.com/3'
		)));

		$processed = $this->trackback->processed;
		$this->assertCount(1, $processed);
		$this->assertStringContains('&charset='.rawurlencode($this->trackback->charset), $processed[0][1]);
		$this->assertStringContains('title='.rawurlencode('Caf&#233;'), $processed[0][1]);
		$this->assertStringContains('excerpt='.rawurlencode('Cr&#232;me'), $processed[0][1]);
	}

	// --------------------------------------------------------------------

	public function test_receive_reports_missing_post_fields()
	{
		$base = array(
			'url' => 'http://example.com/post',
			'title' => 'Title',
			'blog_name' => 'Blog',
			'excerpt' => 'Excerpt'
		);

		foreach (array_keys($base) as $missing)
		{
			$_POST = $base;
			unset($_POST[$missing]);
			$this->trackback->error_msg = array();
			$this->trackback->data = array();

			$this->assertFalse($this->trackback->receive());
			$this->assertSame(array('The following required POST variable is missing: '.$missing), $this->trackback->error_msg);
		}
	}

	// --------------------------------------------------------------------

	public function test_receive_collects_and_sanitizes_post_data()
	{
		$original_excerpt = str_repeat('word ', 150);
		$_POST = array(
			'url' => 'http://example.com/post?<b>x</b>',
			'title' => 'Hello <em>World</em> & Friends',
			'blog_name' => 'My Blog',
			'excerpt' => $original_excerpt,
			'charset' => ' utf-8 '
		);

		$this->assertTrue($this->trackback->receive());
		$this->assertSame('UTF-8', $this->trackback->data['charset']);
		$this->assertSame('http://example.com/post?x', $this->trackback->data['url']);
		$this->assertSame('Hello World &amp; Friends', $this->trackback->data['title']);
		$this->assertSame('My Blog', $this->trackback->data['blog_name']);
		$this->assertSame('&#8230;', substr($this->trackback->data['excerpt'], -7));
		$this->assertTrue(strlen($this->trackback->data['excerpt']) < strlen($original_excerpt));
		$this->assertSame($this->trackback->data['title'], $this->trackback->data('title'));
		$this->assertSame('', $this->trackback->data('missing'));
	}

	// --------------------------------------------------------------------

	public function test_receive_defaults_charset_to_auto()
	{
		$_POST = array(
			'url' => 'http://example.com/post',
			'title' => 'Title',
			'blog_name' => 'Blog',
			'excerpt' => 'Excerpt'
		);

		$this->assertTrue($this->trackback->receive());
		$this->assertSame('auto', $this->trackback->data['charset']);
		$this->assertSame('Title', $this->trackback->data['title']);
	}

	// --------------------------------------------------------------------

	public function test_receive_uses_iconv_when_mbstring_is_disabled()
	{
		if ( ! extension_loaded('iconv'))
		{
			$this->markTestSkipped('The iconv extension is not available.');
		}

		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', {$project_base}.'system/');
function log_message(\$level, \$message) { return TRUE; }
define('MB_ENABLED', FALSE);
define('ICONV_ENABLED', TRUE);
require BASEPATH.'libraries/Trackback.php';
\$_POST = array(
	'url' => 'http://example.com/post',
	'title' => 'Caf'.chr(233),
	'blog_name' => 'Blog',
	'excerpt' => 'Excerpt',
	'charset' => 'ISO-8859-1'
);
\$trackback = new CI_Trackback();
\$result = \$trackback->receive();
echo json_encode(array(
	'result' => \$result,
	'title' => bin2hex(\$trackback->data['title'])
));
PHP;

		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertTrue($data['result']);
		// iconv's //IGNORE behavior varies between implementations (it may return FALSE).
		$this->assertTrue(in_array($data['title'], array('', '436166c3a9'), TRUE), $data['title']);
	}

	// --------------------------------------------------------------------

	public function test_extract_urls()
	{
		$this->assertSame(
			array('http://example.com/tb/1', 'http://example.com/tb/2'),
			$this->trackback->extract_urls('example.com/tb/1  http://example.com/tb/2')
		);

		$this->assertSame(
			array('http://example.com/tb/1'),
			$this->trackback->extract_urls('http://example.com/tb/1, http://example.com/tb/1')
		);

		$this->assertSame(
			array('http://example.com/tb/1', 'http://example.com/tb/2'),
			$this->trackback->extract_urls('http://example.com/tb/1,http://example.com/tb/2')
		);
	}

	// --------------------------------------------------------------------

	public function test_validate_url()
	{
		$url = 'example.com/path';
		$this->trackback->validate_url($url);
		$this->assertSame('http://example.com/path', $url);

		$url = '  https://secure.example.com/path  ';
		$this->trackback->validate_url($url);
		$this->assertSame('https://secure.example.com/path', $url);
	}

	// --------------------------------------------------------------------

	public function test_get_id()
	{
		$this->assertSame('123', $this->trackback->get_id('http://example.com/trackback/123'));
		$this->assertSame('123', $this->trackback->get_id('http://example.com/trackback/123/'));
		$this->assertSame('123', $this->trackback->get_id('http://example.com/trackback/123/?foo=bar'));
		$this->assertFalse($this->trackback->get_id('http://example.com/trackback/'));
		$this->assertFalse($this->trackback->get_id('http://example.com/trackback/abc'));
		$this->assertFalse($this->trackback->get_id('http://example.com/tb.php?id=456'));
	}

	// --------------------------------------------------------------------

	public function test_convert_xml()
	{
		$input = 'a & b < c > d " e \' f - g &amp; &#45; &copy;';
		$expected = 'a &amp; b &lt; c &gt; d &quot; e &#39; f &#45; g &amp; &#45; &copy;';

		$this->assertSame($expected, $this->trackback->convert_xml($input));
	}

	// --------------------------------------------------------------------

	public function test_limit_characters()
	{
		$this->assertSame('short', $this->trackback->limit_characters('short', 10));
		$this->assertSame('one two three&#8230;', $this->trackback->limit_characters('one two three four', 12));
		$this->assertSame('one two three...', $this->trackback->limit_characters('one two three four', 12, '...'));

		$long = str_repeat("line\n", 200);
		$limited = $this->trackback->limit_characters($long, 50);
		$this->assertTrue(strlen($limited) <= 50 + strlen('&#8230;'));
		$this->assertSame('&#8230;', substr($limited, -7));

		$this->assertSame('a b c', $this->trackback->limit_characters("a\r\nb\r\nc", 5));
	}

	// --------------------------------------------------------------------

	public function test_convert_ascii()
	{
		$this->assertSame('plain text', $this->trackback->convert_ascii('plain text'));
		$this->assertSame('caf&#233;', $this->trackback->convert_ascii("caf\xC3\xA9"));
		$this->assertSame('&#8364;', $this->trackback->convert_ascii("\xE2\x82\xAC"));
	}

	// --------------------------------------------------------------------

	public function test_set_error_and_display_errors()
	{
		$this->assertSame('', $this->trackback->display_errors());

		$this->trackback->set_error('First error');
		$this->trackback->set_error('Second error');

		$this->assertSame(array('First error', 'Second error'), $this->trackback->error_msg);
		$this->assertSame(
			'<p>First error</p><p>Second error</p>',
			$this->trackback->display_errors()
		);
		$this->assertSame(
			'<div>First error</div><div>Second error</div>',
			$this->trackback->display_errors('<div>', '</div>')
		);
	}

	// --------------------------------------------------------------------

	public function test_send_success_and_send_error_output()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('SYSTEM_PATH', BASEPATH);
define('ENVIRONMENT', 'testing');
function log_message(\$level, \$message) {}
require BASEPATH.'libraries/Trackback.php';
\$trackback = new CI_Trackback();
if (isset(\$argv[1]) && \$argv[1] === 'success')
{
	\$trackback->send_success();
}
elseif (isset(\$argv[1]) && \$argv[1] === 'default')
{
	\$trackback->send_error();
}
else
{
	\$trackback->send_error('Bad <request>');
}
PHP;

		$success = $this->run_php_cli($script, array('success'));
		$error = $this->run_php_cli($script, array('error'));
		$default = $this->run_php_cli($script, array('default'));

		if ($success === FALSE OR $error === FALSE OR $default === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $success['exit_code'], $success['stderr']);
		$this->assertSame(
			'<?xml version="1.0" encoding="utf-8"?>'."\n"
			.'<response>'."\n"
			.'<error>0</error>'."\n"
			.'</response>',
			$success['output']
		);

		$this->assertSame(0, $error['exit_code'], $error['stderr']);
		$this->assertSame(
			'<?xml version="1.0" encoding="utf-8"?>'."\n"
			.'<response>'."\n"
			.'<error>1</error>'."\n"
			.'<message>Bad <request></message>'."\n"
			.'</response>',
			$error['output']
		);

		$this->assertSame(0, $default['exit_code'], $default['stderr']);
		$this->assertSame(
			'<?xml version="1.0" encoding="utf-8"?>'."\n"
			.'<response>'."\n"
			.'<error>1</error>'."\n"
			.'<message>Incomplete Information</message>'."\n"
			.'</response>',
			$default['output']
		);
	}

	// --------------------------------------------------------------------

	public function test_process_success_error_and_connection_failure()
	{
		if ( ! function_exists('proc_open') OR ! function_exists('stream_socket_server') OR ! function_exists('stream_socket_accept'))
		{
			$this->markTestSkipped('Local socket server helpers are not available.');
		}

		$responses = array(
			"HTTP/1.0 200 OK\r\nContent-Type: text/xml\r\n\r\n"
				.'<response><error>0</error></response>',
			"HTTP/1.0 200 OK\r\nContent-Type: text/xml\r\n\r\n"
				.'<response><error>1</error><message> Bad Request </message></response>',
			"HTTP/1.0 200 OK\r\nContent-Type: text/xml\r\n\r\n"
				.'<response><error>1</error></response>'
		);

		$state = array();
		if ( ! $this->_start_trackback_server($responses, $state))
		{
			$this->markTestSkipped('Unable to bind local Trackback test server on port 80.');
		}

		$trackback = new CI_Trackback();
		$data = 'url=http%3A%2F%2Fexample.com&title=Hi';
		$success = $trackback->process('http://127.0.0.1/trackback/123/?foo=bar', $data);
		$success_response = $trackback->response;

		$trackback->error_msg = array();
		$failure = $trackback->process('http://127.0.0.1/trackback/abc', 'data=1');
		$failure_errors = $trackback->error_msg;

		$trackback->error_msg = array();
		$unknown = $trackback->process('http://127.0.0.1/trackback/456', 'data=2');
		$unknown_errors = $trackback->error_msg;

		$server = $this->_stop_trackback_server($state);
		$requests = explode("\n===REQUEST===\n", $server['log']);

		$this->assertTrue($success, $server['stderr'].$server['stdout']);
		$this->assertStringContains('<error>0</error>', $success_response);
		$this->assertCount(3, $requests);
		$this->assertSame(0, strpos($requests[0], "POST /trackback/123/?foo=bar HTTP/1.0\r\n"));
		$this->assertStringContains('Host: 127.0.0.1', $requests[0]);
		$this->assertStringContains('Content-type: application/x-www-form-urlencoded', $requests[0]);
		$this->assertStringContains('Content-length: '.strlen('tb_id=123&'.$data), $requests[0]);
		$this->assertStringContains('tb_id=123&'.$data, $requests[0]);

		$this->assertFalse($failure);
		$this->assertSame(array('Bad Request'), $failure_errors);
		$this->assertSame(0, strpos($requests[1], "POST /trackback/abc HTTP/1.0\r\n"));
		$this->assertFalse(strpos($requests[1], 'tb_id='));

		$this->assertFalse($unknown);
		$this->assertSame(array('An unknown error was encountered'), $unknown_errors);
		$this->assertStringContains('tb_id=456&data=2', $requests[2]);

		$probe = @fsockopen('127.0.0.1', 80, $errno, $errstr, 0.1);
		if ( ! is_resource($probe))
		{
			$trackback->error_msg = array();
			$this->assertFalse($trackback->process('http://127.0.0.1/trackback/1', 'data=3'));
			$this->assertSame(array('Invalid Connection: http://127.0.0.1/trackback/1'), $trackback->error_msg);
		}
		else
		{
			fclose($probe);
		}
	}

	// --------------------------------------------------------------------

	protected function _start_trackback_server($responses, &$state)
	{
		$php = $this->_find_php_binary('php');
		if ($php === FALSE)
		{
			return FALSE;
		}

		$unique = uniqid('', TRUE);
		$base = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_trackback_server_'.$unique;
		$ready = $base.'_ready';
		$log = $base.'_log';
		$script_file = $base.'.php';
		$response_file = $base.'_response';
		file_put_contents($response_file, json_encode($responses));

		$script = <<<'PHP'
<?php
$ready = $argv[1];
$log = $argv[2];
$response_file = $argv[3];
$server = @stream_socket_server("tcp://127.0.0.1:80", $errno, $errstr);
if ( ! $server)
{
	file_put_contents($ready, "ERR");
	exit(1);
}
file_put_contents($ready, "OK");
$payloads = json_decode(file_get_contents($response_file), TRUE);
$log_content = "";
for ($i = 0; $i < count($payloads); $i++)
{
	$client = @stream_socket_accept($server, 10);
	if ( ! $client)
	{
		break;
	}
	stream_set_timeout($client, 5);
	$request = "";
	while (strpos($request, "\r\n\r\n") === FALSE && ! feof($client))
	{
		$chunk = fread($client, 4096);
		if ($chunk === FALSE OR $chunk === "")
		{
			if (feof($client)) break;
			continue;
		}
		$request .= $chunk;
	}
	$header_end = strpos($request, "\r\n\r\n");
	if ($header_end !== FALSE)
	{
		$headers = substr($request, 0, $header_end);
		$length = 0;
		if (preg_match('/Content-Length:\s*(\d+)/i', $headers, $matches))
		{
			$length = (int) $matches[1];
		}
		$body = substr($request, $header_end + 4);
		while (strlen($body) < $length && ! feof($client))
		{
			$chunk = fread($client, $length - strlen($body));
			if ($chunk === FALSE OR $chunk === "")
			{
				if (feof($client)) break;
				continue;
			}
			$body .= $chunk;
		}
		$request = $headers."\r\n\r\n".$body;
	}
	$log_content .= ($i > 0 ? "\n===REQUEST===\n" : "").$request;
	file_put_contents($log, $log_content);
	$payload = $payloads[$i];
	$written = 0;
	$payload_length = strlen($payload);
	while ($written < $payload_length)
	{
		$written_now = fwrite($client, substr($payload, $written));
		if ($written_now === FALSE OR $written_now === 0) break;
		$written += $written_now;
	}
	@fclose($client);
}
@fclose($server);
PHP;
		file_put_contents($script_file, $script);

		$descriptors = array(
			0 => array('pipe', 'r'),
			1 => array('pipe', 'w'),
			2 => array('pipe', 'w')
		);
		$command = escapeshellarg($php).' '.escapeshellarg($script_file)
			.' '.escapeshellarg($ready).' '.escapeshellarg($log).' '.escapeshellarg($response_file);
		$process = proc_open($command, $descriptors, $pipes);
		if ( ! is_resource($process))
		{
			@unlink($script_file);
			@unlink($response_file);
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
			$this->_stop_trackback_server(array(
				'process' => $process,
				'pipes' => $pipes,
				'ready' => $ready,
				'log' => $log,
				'script' => $script_file,
				'response' => $response_file
			));
			return FALSE;
		}

		$state = array(
			'process' => $process,
			'pipes' => $pipes,
			'ready' => $ready,
			'log' => $log,
			'script' => $script_file,
			'response' => $response_file
		);
		return TRUE;
	}

	// --------------------------------------------------------------------

	protected function _stop_trackback_server($state)
	{
		$stdout = isset($state['pipes'][1]) ? stream_get_contents($state['pipes'][1]) : '';
		isset($state['pipes'][1]) && fclose($state['pipes'][1]);
		$stderr = isset($state['pipes'][2]) ? stream_get_contents($state['pipes'][2]) : '';
		isset($state['pipes'][2]) && fclose($state['pipes'][2]);
		$code = proc_close($state['process']);
		$log = file_exists($state['log']) ? file_get_contents($state['log']) : '';
		@unlink($state['log']);
		@unlink($state['ready']);
		@unlink($state['script']);
		@unlink($state['response']);

		return array(
			'code' => $code,
			'log' => $log,
			'stdout' => $stdout,
			'stderr' => $stderr
		);
	}

	// --------------------------------------------------------------------

	public function test_null_and_non_string_inputs_are_handled_without_php_errors()
	{
		$trackback = new Trackback_test_Trackback();
		$result = $this->ci_call_without_php_errors(function () use ($trackback)
		{
			$url = NULL;
			$trackback->validate_url($url);
			$trackback->send(array(
				'url' => 123,
				'title' => 456,
				'excerpt' => 789,
				'blog_name' => 0,
				'ping_url' => 'http://tb.example/1',
				'charset' => FALSE
			));
			$trackback->set_error(NULL);

			return array(
				'extract_null' => $trackback->extract_urls(NULL),
				'extract_empty' => $trackback->extract_urls(''),
				'url' => $url,
				'xml' => $trackback->convert_xml(NULL),
				'limit_null' => $trackback->limit_characters(NULL),
				'limit_custom' => $trackback->limit_characters('one two', 1, NULL),
				'ascii' => $trackback->convert_ascii(NULL),
				'id_null' => $trackback->get_id(NULL),
				'id_empty' => $trackback->get_id(''),
				'processed' => $trackback->processed,
				'errors' => $trackback->error_msg
			);
		});

		$this->assertSame($result['extract_empty'], $result['extract_null']);
		$this->assertSame('http://', $result['url']);
		$this->assertSame('', $result['xml']);
		$this->assertSame('', $result['limit_null']);
		$this->assertSame('one', $result['limit_custom']);
		$this->assertSame('', $result['ascii']);
		$this->assertFalse($result['id_null']);
		$this->assertFalse($result['id_empty']);
		$this->assertSame(
			array(array(
				'http://tb.example/1',
				'url=123&title=456&blog_name=0&excerpt=789&charset='
			)),
			$result['processed']
		);
		$this->assertSame(array(''), $result['errors']);

		$_POST = array(
			'url' => 123,
			'title' => 456,
			'blog_name' => 789,
			'excerpt' => 321,
			'charset' => new Trackback_test_Stringable()
		);
		$receiver = new CI_Trackback();
		$received = $this->ci_call_without_php_errors(function () use ($receiver)
		{
			return array($receiver->receive(), $receiver->data);
		});
		$this->assertTrue($received[0]);
		$this->assertSame(array(
			'url' => '123',
			'title' => '456',
			'excerpt' => '321',
			'blog_name' => '789',
			'charset' => 'UTF-8'
		), $received[1]);

		$base = new CI_Trackback();
		$base->error_msg = array();
		$processed = $this->ci_call_without_php_errors(function () use ($base)
		{
			return $base->process(NULL, NULL);
		});
		$this->assertFalse($processed);
		$this->assertSame(array('Invalid Connection: '), $base->error_msg);
	}

	// --------------------------------------------------------------------

	public function test_malformed_trackback_urls_and_ids_are_rejected_without_php_errors()
	{
		$trackback = new CI_Trackback();
		$urls = array(
			'http://example.com/trackback/123' => '123',
			'http://example.com/trackback/123/?foo=bar' => '123',
			'123' => '123',
			'0' => '0',
			123 => '123',
			'abc' => FALSE,
			'abc?x=1' => FALSE,
			'?x=1' => FALSE,
			'/' => FALSE,
			'///' => FALSE,
			'http://example.com/trackback/' => FALSE,
			'http://example.com/trackback/abc' => FALSE
		);
		$invalid_process = array('', 'http://', '/path/only', 'example.com/trackback/123', 123, 0);

		$result = $this->ci_call_without_php_errors(function () use ($trackback, $urls, $invalid_process)
		{
			$ids = array();
			foreach ($urls as $url => $expected)
			{
				$ids[$url] = $trackback->get_id($url);
			}

			$processed = array();
			foreach ($invalid_process as $url)
			{
				$trackback->error_msg = array();
				$processed[] = array($trackback->process($url, 456), $trackback->error_msg);
			}

			return array('ids' => $ids, 'processed' => $processed);
		});

		foreach ($urls as $url => $expected)
		{
			$this->assertSame($expected, $result['ids'][$url], 'URL: '.$url);
		}

		$expected_processed = array(
			array(FALSE, array('Invalid Connection: ')),
			array(FALSE, array('Invalid Connection: http://')),
			array(FALSE, array('Invalid Connection: /path/only')),
			array(FALSE, array('Invalid Connection: example.com/trackback/123')),
			array(FALSE, array('Invalid Connection: 123')),
			array(FALSE, array('Invalid Connection: 0'))
		);
		$this->assertSame($expected_processed, $result['processed']);
	}

	// --------------------------------------------------------------------

	public function test_extract_urls_and_limit_characters_with_scalar_inputs()
	{
		$trackback = new CI_Trackback();
		$result = $this->ci_call_without_php_errors(function () use ($trackback)
		{
			return array(
				'extract_int' => $trackback->extract_urls(123),
				'limit_numeric_string' => $trackback->limit_characters('one two', '1', '.'),
				'limit_end_null' => $trackback->limit_characters('one two', 4, NULL)
			);
		});

		$this->assertSame(array('http://123'), $result['extract_int']);
		$this->assertSame('one.', $result['limit_numeric_string']);
		$this->assertSame('one', $result['limit_end_null']);
	}

}
