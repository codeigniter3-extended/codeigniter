<?php

class Xmlrpc_test extends CI_TestCase {

	protected $security;

	public function set_up()
	{
		require_once(SYSTEM_PATH.'libraries/Xmlrpc.php');
		require_once(SYSTEM_PATH.'libraries/Xmlrpcs.php');

		if ( ! class_exists('Xmlrpc_test_security', FALSE))
		{
			eval('class Xmlrpc_test_security {
				public $calls = array();
				public $prefix = "";

				public function xss_clean($value)
				{
					$this->calls[] = $value;
					if ($this->prefix === "" OR ! is_string($value))
					{
						return $value;
					}
					return $this->prefix.$value;
				}
			}');
		}

		$this->security = new Xmlrpc_test_security();
		$ci = $this->ci_instance();
		$ci->security = $this->security;
	}

	// --------------------------------------------------------------------

	public function test_add_scalar_non_scalar_type_output()
	{
		$values = new XML_RPC_Values();

		ob_start();
		$result = $values->addScalar('value', 'array');
		$output = ob_get_clean();

		$this->assertSame(0, $result);
		$this->assertSame('<strong>XML_RPC_Values</strong>: not a scalar type (2)<br />', $output);

		ob_start();
		$result = $values->addScalar('value', 'struct');
		$output = ob_get_clean();

		$this->assertSame(0, $result);
		$this->assertSame('<strong>XML_RPC_Values</strong>: not a scalar type (3)<br />', $output);
	}

	// --------------------------------------------------------------------

	public function test_add_scalar_valid_type()
	{
		$values = new XML_RPC_Values();

		ob_start();
		$result = $values->addScalar('42', 'int');
		$output = ob_get_clean();

		$this->assertSame(1, $result);
		$this->assertSame('', $output);
		$this->assertSame('42', $values->me['int']);
		$this->assertSame('scalar', $values->kindOf());
	}

	// --------------------------------------------------------------------

	public function test_multicall_error_string()
	{
		$server = new CI_Xmlrpcs();
		$server->xmlrpcerr['multicall_notstruct'] = '9';
		$server->xmlrpcstr['multicall_notstruct'] = 'Expected a struct';

		$result = $server->multicall_error('notstruct');

		$this->assertInstanceOf('XML_RPC_Values', $result);
		$this->assertSame('struct', $result->kindOf());
		$this->assertSame('9', $result->me['struct']['faultCode']->me['int']);
		$this->assertSame('Expected a struct', $result->me['struct']['faultString']->me['string']);
	}

	// --------------------------------------------------------------------

	public function test_multicall_error_object()
	{
		$server = new CI_Xmlrpcs();
		$error = new XML_RPC_Response(0, 77, 'boom & <x>');

		$result = $server->multicall_error($error);

		$this->assertInstanceOf('XML_RPC_Values', $result);
		$this->assertSame('struct', $result->kindOf());
		$this->assertSame(77, $result->me['struct']['faultCode']->me['int']);
		$this->assertSame('boom &amp; &lt;x&gt;', $result->me['struct']['faultString']->me['string']);
	}

	// --------------------------------------------------------------------

	public function test_xmlrpc_constructor_and_initialize()
	{
		$xmlrpc = new CI_Xmlrpc();

		$this->assertSame(chr(92).chr(92), $xmlrpc->xmlrpc_backslash);
		$this->assertFalse($xmlrpc->debug);
		$this->assertTrue($xmlrpc->xss_clean);
		$this->assertSame('UTF-8', $xmlrpc->xmlrpc_defencoding);
		$this->assertSame(array('VALUE'), $xmlrpc->valid_parents['ARRAY']);
		$this->assertSame('1', $xmlrpc->xmlrpcTypes['int']);
		$this->assertSame('1', $xmlrpc->xmlrpcerr['unknown_method']);
		$this->assertSame('This is not a known method for this XML-RPC Server', $xmlrpc->xmlrpcstr['unknown_method']);
		$this->assertNull($xmlrpc->client);

		$xmlrpc = new CI_Xmlrpc(array(
			'debug' => TRUE,
			'xss_clean' => FALSE,
			'xmlrpc_defencoding' => 'ISO-8859-1',
			'xmlrpcName' => 'Test Client',
			'xmlrpcerruser' => 900,
			'not_a_property' => 'ignored'
		));

		$this->assertTrue($xmlrpc->debug);
		$this->assertFalse($xmlrpc->xss_clean);
		$this->assertSame('ISO-8859-1', $xmlrpc->xmlrpc_defencoding);
		$this->assertSame('Test Client', $xmlrpc->xmlrpcName);
		$this->assertSame(900, $xmlrpc->xmlrpcerruser);
		$this->assertFalse(property_exists($xmlrpc, 'not_a_property'));

		$xmlrpc->initialize(array('debug' => FALSE, 'xss_clean' => TRUE));
		$this->assertFalse($xmlrpc->debug);
		$this->assertTrue($xmlrpc->xss_clean);
	}

	// --------------------------------------------------------------------

	public function test_constructor_initialize_and_server_normalize_non_array_and_scalar_values()
	{
		$xmlrpc = new CI_Xmlrpc('not-an-array');
		$this->assertFalse($xmlrpc->debug);

		$xmlrpc->initialize('not-an-array');
		$xmlrpc->initialize(NULL);
		$this->assertFalse($xmlrpc->debug);

		$xmlrpc->server(123);
		$this->assertInstanceOf('XML_RPC_Client', $xmlrpc->client);
		$this->assertSame('123', $xmlrpc->client->server);
		$this->assertSame('/', $xmlrpc->client->path);
		$this->assertSame(80, $xmlrpc->client->port);
	}

	// --------------------------------------------------------------------

	public function test_server_and_client_handle_malformed_urls_without_php_errors()
	{
		$xmlrpc = new CI_Xmlrpc();
		$this->ci_call_without_php_errors(function () use ($xmlrpc)
		{
			$xmlrpc->server('http://');
		});
		$this->assertInstanceOf('XML_RPC_Client', $xmlrpc->client);
		$this->assertSame('', $xmlrpc->client->server);
		$this->assertSame('/', $xmlrpc->client->path);
		$this->assertSame(80, $xmlrpc->client->port);

		$this->ci_call_without_php_errors(function () use ($xmlrpc)
		{
			$xmlrpc->server('http://:80/malformed?x=1');
		});
		$this->assertInstanceOf('XML_RPC_Client', $xmlrpc->client);
		$this->assertSame('', $xmlrpc->client->server);
		$this->assertSame('/', $xmlrpc->client->path);
		$this->assertNull($xmlrpc->client->username);

		$client = $this->ci_call_without_php_errors(function ()
		{
			return new XML_RPC_Client('/rpc', '');
		});
		$this->assertInstanceOf('XML_RPC_Client', $client);
		$this->assertSame('', $client->server);
		$this->assertSame('/rpc', $client->path);
		$this->assertSame(80, $client->port);
	}

	// --------------------------------------------------------------------

	public function test_server_timeout_and_method_helpers()
	{
		$xmlrpc = new CI_Xmlrpc();
		$xmlrpc->server('example.com/rpc?x=1', 8080, 'proxy.local', 3128);

		$this->assertInstanceOf('XML_RPC_Client', $xmlrpc->client);
		$this->assertSame('example.com', $xmlrpc->client->server);
		$this->assertSame('/rpc?x=1', $xmlrpc->client->path);
		$this->assertSame(8080, $xmlrpc->client->port);
		$this->assertSame('proxy.local', $xmlrpc->client->proxy);
		$this->assertSame(3128, $xmlrpc->client->proxy_port);
		$this->assertSame(5, $xmlrpc->client->timeout);

		$xmlrpc->timeout(12);
		$this->assertSame(12, $xmlrpc->client->timeout);

		$xmlrpc->timeout('20');
		$this->assertSame(12, $xmlrpc->client->timeout);

		$xmlrpc->timeout();
		$this->assertSame(5, $xmlrpc->client->timeout);

		$xmlrpc->method('demo.echo');
		$this->assertSame('demo.echo', $xmlrpc->method);

		$without_client = new CI_Xmlrpc();
		$without_client->timeout(30);
		$this->assertNull($without_client->client);

		$without_client->server('https://user:secret@example.com:8443/api');
		$this->assertInstanceOf('XML_RPC_Client', $without_client->client);
		$this->assertSame('user', $without_client->client->username);
		$this->assertSame('secret', $without_client->client->password);
		$this->assertSame('example.com', $without_client->client->server);
		$this->assertSame('/api', $without_client->client->path);

		$without_client->server('https://example.com');
		$this->assertSame('/', $without_client->client->path);
	}

	public function test_request_values_parsing_and_debug()
	{
		$xmlrpc = new CI_Xmlrpc();

		$scalar = $xmlrpc->values_parsing('plain');
		$this->assertInstanceOf('XML_RPC_Values', $scalar);
		$this->assertSame('scalar', $scalar->kindOf());
		$this->assertSame('plain', $scalar->scalarval());
		$this->assertSame(array('string' => 'plain'), $scalar->me);

		$int = $xmlrpc->values_parsing(array('42', 'int'));
		$this->assertSame('scalar', $int->kindOf());
		$this->assertSame('42', $int->scalarval());
		$this->assertSame('42', $int->me['int']);

		$boolean = $xmlrpc->values_parsing(array('true', 'boolean'));
		$this->assertSame('scalar', $boolean->kindOf());
		$this->assertSame(1, $boolean->scalarval());
		$this->assertSame(1, $boolean->me['boolean']);

		$unknown = $xmlrpc->values_parsing(array('hello', 'custom_type'));
		$this->assertSame('scalar', $unknown->kindOf());
		$this->assertSame('hello', $unknown->me['string']);

		$missing_type = $xmlrpc->values_parsing(array('hello'));
		$this->assertSame('scalar', $missing_type->kindOf());
		$this->assertSame('hello', $missing_type->me['string']);

		$array_value = $xmlrpc->values_parsing(array(array('first', array('7', 'int')), 'array'));
		$this->assertSame('array', $array_value->kindOf());
		$this->assertCount(2, $array_value->me['array']);
		$this->assertSame('first', $array_value->me['array'][0]->scalarval());
		$this->assertSame('7', $array_value->me['array'][1]->scalarval());
		$this->assertSame('int', key($array_value->me['array'][1]->me));

		$struct_value = $xmlrpc->values_parsing(array(
			array(
				'id' => array('9', 'int'),
				'name' => 'Joe'
			),
			'struct'
		));
		$this->assertSame('struct', $struct_value->kindOf());
		$this->assertSame('9', $struct_value->me['struct']['id']->scalarval());
		$this->assertSame('Joe', $struct_value->me['struct']['name']->scalarval());

		$xmlrpc->data = array('keep' => TRUE);
		$xmlrpc->request('not an array');
		$this->assertSame(array('keep' => TRUE), $xmlrpc->data);

		$xmlrpc->request(array(
			'title' => 'Hello',
			'count' => array('5', 'int'),
			'meta' => array(array('active' => array('true', 'boolean')), 'struct')
		));

		$this->assertInstanceOf('XML_RPC_Values', $xmlrpc->data['title']);
		$this->assertSame('Hello', $xmlrpc->data['title']->scalarval());
		$this->assertSame('5', $xmlrpc->data['count']->scalarval());
		$this->assertSame('struct', $xmlrpc->data['meta']->kindOf());
		$this->assertSame(1, $xmlrpc->data['meta']->me['struct']['active']->scalarval());

		$xmlrpc->set_debug();
		$this->assertTrue($xmlrpc->debug);
		$xmlrpc->set_debug(1);
		$this->assertFalse($xmlrpc->debug);
		$xmlrpc->set_debug(TRUE);
		$this->assertTrue($xmlrpc->debug);
		$xmlrpc->set_debug(FALSE);
		$this->assertFalse($xmlrpc->debug);
	}

	// --------------------------------------------------------------------

	public function test_send_request_display_helpers_and_responses()
	{
		if ( ! class_exists('Xmlrpc_test_result', FALSE))
		{
			eval('class Xmlrpc_test_result {
				public $val;
				public $errstr;
				public $decoded;

				public function __construct($val, $errstr = "", $decoded = NULL)
				{
					$this->val = $val;
					$this->errstr = $errstr;
					$this->decoded = $decoded;
				}

				public function decode()
				{
					return $this->decoded;
				}
			}');
		}

		if ( ! class_exists('Xmlrpc_test_client', FALSE))
		{
			eval('class Xmlrpc_test_client {
				public $sent = array();
				public $response;

				public function send($message)
				{
					$this->sent[] = $message;
					return $this->response;
				}
			}');
		}

		$xmlrpc = new CI_Xmlrpc();
		$fake_client = new Xmlrpc_test_client();
		$xmlrpc->client = $fake_client;
		$xmlrpc->method('demo.add');
		$xmlrpc->request(array(array('2', 'int'), array('3', 'int')));
		$xmlrpc->set_debug(TRUE);

		$decoded = array('sum' => 5);
		$fake_client->response = new Xmlrpc_test_result(new XML_RPC_Values('sum', 'string'), '', $decoded);

		$this->assertTrue($xmlrpc->send_request());
		$this->assertCount(1, $fake_client->sent);
		$this->assertInstanceOf('XML_RPC_Message', $fake_client->sent[0]);
		$this->assertSame('demo.add', $fake_client->sent[0]->method_name);
		$this->assertCount(2, $fake_client->sent[0]->params);
		$this->assertSame('2', $fake_client->sent[0]->params[0]->scalarval());
		$this->assertSame('3', $fake_client->sent[0]->params[1]->scalarval());
		$this->assertTrue($fake_client->sent[0]->debug);
		$this->assertSame($fake_client->response, $xmlrpc->result);
		$this->assertSame($decoded, $xmlrpc->response);
		$this->assertSame($decoded, $xmlrpc->display_response());
		$this->assertSame('', $xmlrpc->display_error());

		$fake_client->response = new Xmlrpc_test_result(NULL, 'remote failure');
		$this->assertFalse($xmlrpc->send_request());
		$this->assertSame('remote failure', $xmlrpc->error);
		$this->assertSame('remote failure', $xmlrpc->display_error());
		$this->assertSame($decoded, $xmlrpc->display_response());

		$error = $xmlrpc->send_error_message(77, 'Failure & <x>');
		$this->assertInstanceOf('XML_RPC_Response', $error);
		$this->assertSame(77, $error->faultCode());
		$this->assertSame('Failure &amp; &lt;x&gt;', $error->faultString());
		$this->assertSame(0, $error->value());

		$response = $xmlrpc->send_response(array('hello'));
		$this->assertInstanceOf('XML_RPC_Response', $response);
		$this->assertSame(0, $response->faultCode());
		$this->assertInstanceOf('XML_RPC_Values', $response->value());
		$this->assertSame('hello', $response->value()->scalarval());

		$struct_response = $xmlrpc->send_response(array(array('key' => 'value'), 'struct'));
		$this->assertSame(0, $struct_response->faultCode());
		$this->assertSame('struct', $struct_response->value()->kindOf());
		$this->assertSame('value', $struct_response->value()->me['struct']['key']->scalarval());
	}

	// --------------------------------------------------------------------

	public function test_xmlrpc_client_constructor_send_and_payload_failure()
	{
		$client = new XML_RPC_Client('/rpc', 'user:pass@example.com', 8080, 'proxy.local', 9000);
		$this->assertSame('user', $client->username);
		$this->assertSame('pass', $client->password);
		$this->assertSame('example.com', $client->server);
		$this->assertSame('/rpc', $client->path);
		$this->assertSame(8080, $client->port);
		$this->assertSame('proxy.local', $client->proxy);
		$this->assertSame(9000, $client->proxy_port);
		$this->assertSame(5, $client->timeout);
		$this->assertFalse($client->no_multicall);

		$defaults = new XML_RPC_Client('/plain', 'example.com');
		$this->assertSame(80, $defaults->port);
		$this->assertFalse($defaults->proxy);
		$this->assertSame(8080, $defaults->proxy_port);

		$client->xmlrpcerr['multicall_recursion'] = '88';
		$client->xmlrpcstr['multicall_recursion'] = 'Recursive multicall';
		$array_result = $client->send(array('call'));
		$this->assertInstanceOf('XML_RPC_Response', $array_result);
		$this->assertSame('88', $array_result->faultCode());
		$this->assertSame('Recursive multicall', $array_result->faultString());

		if ( ! class_exists('Xmlrpc_test_client_send_stub', FALSE))
		{
			eval('class Xmlrpc_test_client_send_stub extends XML_RPC_Client {
				public $calls = array();
				public $reply;

				public function sendPayload($msg)
				{
					$this->calls[] = $msg;
					return $this->reply;
				}
			}');
		}

		$stub = new Xmlrpc_test_client_send_stub('/stub', 'example.com');
		$message = new XML_RPC_Message('demo');
		$marker = new stdClass();
		$marker->ok = TRUE;
		$stub->reply = $marker;
		$this->assertSame($marker, $stub->send($message));
		$this->assertCount(1, $stub->calls);
		$this->assertSame($message, $stub->calls[0]);

		$failing = new XML_RPC_Client('/rpc', 'example.com');
		$failing->server = '';
		$failing->port = 0;
		$failing->timeout = 1;

		$log_state = $this->_start_error_log_capture();
		$payload_result = $failing->sendPayload(new XML_RPC_Message('demo'));
		$log = $this->_stop_error_log_capture($log_state);

		$this->assertInstanceOf('XML_RPC_Response', $payload_result);
		$this->assertEquals(5, $payload_result->faultCode());
		$this->assertStringContains('Did not receive', $payload_result->faultString());
		$this->assertStringContains('Did not receive', $log);

		$proxy_failing = new XML_RPC_Client('/rpc', 'example.com', 80, '', 0);
		$proxy_failing->timeout = 1;

		$log_state = $this->_start_error_log_capture();
		$proxy_result = $proxy_failing->sendPayload(new XML_RPC_Message('demo'));
		$proxy_log = $this->_stop_error_log_capture($log_state);

		$this->assertSame('', $proxy_failing->proxy);
		$this->assertSame(0, $proxy_failing->proxy_port);
		$this->assertInstanceOf('XML_RPC_Response', $proxy_result);
		$this->assertEquals(5, $proxy_result->faultCode());
		$this->assertStringContains('Did not receive', $proxy_result->faultString());
		$this->assertStringContains('Did not receive', $proxy_log);
	}

	public function test_xml_rpc_response_constructor_prepare_and_errors()
	{
		$val = new XML_RPC_Values('Hello', 'string');
		$response = new XML_RPC_Response($val);

		$this->assertSame(0, $response->faultCode());
		$this->assertSame('', $response->faultString());
		$this->assertSame($val, $response->value());
		$this->assertSame(array(), $response->headers);
		$this->assertTrue($response->xss_clean);
		$this->assertSame(
			"<methodResponse>\n<params>\n<param>\n<value>\n<string>Hello</string>\n</value>\n</param>\n</params>\n</methodResponse>",
			$response->prepare_response()
		);

		$fault = new XML_RPC_Response(0, 77, 'Boom & <tag>');
		$this->assertSame(77, $fault->faultCode());
		$this->assertSame('Boom &amp; &lt;tag&gt;', $fault->faultString());
		$this->assertSame(0, $fault->value());
		$fault_xml = $fault->prepare_response();
		$this->assertStringContains('<fault>', $fault_xml);
		$this->assertStringContains('<name>faultCode</name>', $fault_xml);
		$this->assertStringContains('<int>77</int>', $fault_xml);
		$this->assertStringContains('<name>faultString</name>', $fault_xml);
		$this->assertStringContains('<string>Boom &amp; &lt;tag&gt;</string>', $fault_xml);

		$log_state = $this->_start_error_log_capture();
		$invalid = new XML_RPC_Response('not-an-object');
		$log = $this->_stop_error_log_capture($log_state);

		$this->assertInstanceOf('XML_RPC_Values', $invalid->value());
		$this->assertSame('undef', $invalid->value()->kindOf());
		$this->assertStringContains("Invalid type 'string'", $log);
		$this->assertStringContains('Defaulting to empty value.', $log);
	}

	// --------------------------------------------------------------------

	public function test_xml_rpc_response_decode_and_xss_clean()
	{
		$struct = new XML_RPC_Values(array(
			'name' => new XML_RPC_Values('bad', 'string'),
			'items' => new XML_RPC_Values(array(
				new XML_RPC_Values('bad1', 'string'),
				new XML_RPC_Values('bad2', 'string')
			), 'array'),
			'nested' => new XML_RPC_Values(array(
				'x' => new XML_RPC_Values('bad3', 'string')
			), 'struct')
		), 'struct');

		$response = new XML_RPC_Response($struct);
		$this->security->prefix = 'clean:';
		$decoded = $response->decode();

		$this->assertSame(array(
			'name' => 'clean:bad',
			'items' => array('clean:bad1', 'clean:bad2'),
			'nested' => array('x' => 'clean:bad3')
		), $decoded);
		$this->assertTrue(in_array('bad', $this->security->calls, TRUE));

		$response->xss_clean = FALSE;
		$this->security->calls = array();
		$raw = $response->decode();
		$this->assertSame(array(
			'name' => 'bad',
			'items' => array('bad1', 'bad2'),
			'nested' => array('x' => 'bad3')
		), $raw);
		$this->assertSame(array(), $this->security->calls);

		$response->xss_clean = TRUE;
		$this->security->calls = array();
		$direct = $response->decode(array(
			'a' => 'bad-a',
			'nested' => array('b' => 'bad-b')
		));
		$this->assertSame(array(
			'a' => 'clean:bad-a',
			'nested' => array('b' => 'clean:bad-b')
		), $direct);
		$this->assertCount(2, $this->security->calls);

		$scalar_response = new XML_RPC_Response(new XML_RPC_Values('plain', 'string'));
		$this->assertSame('plain', $scalar_response->xmlrpc_decoder($scalar_response->value()));
	}

	// --------------------------------------------------------------------

	public function test_xml_rpc_response_decode_scalar_and_undefined_kind()
	{
		$this->security->prefix = 'clean:';
		$response = new XML_RPC_Response(new XML_RPC_Values('scalar', 'string'));

		$this->assertSame('clean:scalar', $response->decode());
		$this->assertSame(array('scalar'), $this->security->calls);

		$response->xss_clean = FALSE;
		$this->security->calls = array();
		$this->assertSame('scalar', $response->decode());
		$this->assertSame(array(), $this->security->calls);

		$undef_response = new XML_RPC_Response(new XML_RPC_Values());
		$this->assertSame('undef', $undef_response->value()->kindOf());
		$this->assertNull($response->xmlrpc_decoder($undef_response->value()));

		$undef_response->xss_clean = FALSE;
		$this->assertNull($undef_response->decode());
	}

	// --------------------------------------------------------------------

	public function test_iso8601_helpers()
	{
		$response = new XML_RPC_Response(new XML_RPC_Values());
		$timestamp = gmmktime(3, 4, 5, 1, 2, 2024);

		$this->assertSame($timestamp, $response->iso8601_decode('20240102T03:04:05', TRUE));
		$this->assertSame(mktime(3, 4, 5, 1, 2, 2024), $response->iso8601_decode('20240102T03:04:05'));
		$this->assertSame(0, $response->iso8601_decode('not-a-date', TRUE));

		$values = new XML_RPC_Values();
		$this->assertSame('20240102T03:04:05', $values->iso8601_encode($timestamp, TRUE));
		$this->assertSame(gmdate('Ymd\TH:i:s', $timestamp), $values->iso8601_encode($timestamp));
		$this->assertSame(gmdate('Ymd\TH:i:s', $timestamp), $values->iso8601_encode($timestamp, FALSE));
	}

	// --------------------------------------------------------------------

	public function test_xml_rpc_values_collections_and_outputs()
	{
		$empty = new XML_RPC_Values();
		$this->assertSame('undef', $empty->kindOf());

		$string = new XML_RPC_Values('hello');
		$this->assertSame('scalar', $string->kindOf());
		$this->assertSame('hello', $string->scalarval());

		$int = new XML_RPC_Values(7, 'int');
		$this->assertSame(7, $int->scalarval());

		$true = new XML_RPC_Values('true', 'boolean');
		$this->assertSame(1, $true->scalarval());
		$false = new XML_RPC_Values('false', 'boolean');
		$this->assertSame(0, $false->scalarval());

		$array = new XML_RPC_Values(array($string), 'array');
		$this->assertSame('array', $array->kindOf());
		$struct = new XML_RPC_Values(array('key' => $string), 'struct');
		$this->assertSame('struct', $struct->kindOf());

		$fresh_array = new XML_RPC_Values();
		$this->assertSame(1, $fresh_array->addArray(array('a')));
		$this->assertSame(array('a'), $fresh_array->me['array']);
		$fresh_struct = new XML_RPC_Values();
		$this->assertSame(1, $fresh_struct->addStruct(array('a' => 'b')));
		$this->assertSame(array('a' => 'b'), $fresh_struct->me['struct']);

		$string->mytype = 1;
		ob_start();
		$result = $string->addScalar('second', 'string');
		$output = ob_get_clean();
		$this->assertSame(0, $result);
		$this->assertSame('<strong>XML_RPC_Values</strong>: scalar can have only one value<br />', $output);
		$this->assertSame('hello', $string->scalarval());

		ob_start();
		$result = $string->addArray(array());
		$output = ob_get_clean();
		$this->assertSame(0, $result);
		$this->assertSame('<strong>XML_RPC_Values</strong>: already initialized as a [scalar]<br />', $output);

		ob_start();
		$result = $array->addStruct(array());
		$output = ob_get_clean();
		$this->assertSame(0, $result);
		$this->assertSame('<strong>XML_RPC_Values</strong>: already initialized as a [array]<br />', $output);

		$array->mytype = 2;
		$returned = $array->addScalar('second', 'string');
		$this->assertSame(1, $returned);
		$this->assertSame('array', $array->kindOf());
		$this->assertCount(2, $array->me['array']);
		$this->assertSame('second', $array->me['array'][1]->scalarval());
	}

	// --------------------------------------------------------------------

	public function test_xml_rpc_values_serialization()
	{
		$values = new XML_RPC_Values();
		$raw = 'a & <b> "c"';
		$expected_string = "<value>\n<string>".htmlspecialchars($raw)."</string>\n</value>\n";

		$string = new XML_RPC_Values($raw, 'string');
		$this->assertSame($expected_string, $string->serialize_class());
		$this->assertSame($expected_string, $values->serializeval($string));
		$this->assertSame($raw, $string->scalarval());

		$int = new XML_RPC_Values(42, 'int');
		$this->assertSame(
			"<value>\n<int>42</int>\n</value>\n",
			$int->serialize_class()
		);
		$true = new XML_RPC_Values(TRUE, 'boolean');
		$this->assertSame(
			"<value>\n<boolean>1</boolean>\n</value>\n",
			$true->serialize_class()
		);
		$false = new XML_RPC_Values('0', 'boolean');
		$this->assertSame(
			"<value>\n<boolean>0</boolean>\n</value>\n",
			$false->serialize_class()
		);
		$base64 = new XML_RPC_Values('hello', 'base64');
		$this->assertSame(
			"<value>\n<base64>aGVsbG8=</base64>\n</value>\n",
			$base64->serialize_class()
		);
		$double = new XML_RPC_Values('3.5', 'double');
		$this->assertSame(
			"<value>\n<double>3.5</double>\n</value>\n",
			$double->serialize_class()
		);
		$datetime = new XML_RPC_Values('20240102T030405', 'dateTime.iso8601');
		$this->assertSame(
			"<value>\n<dateTime.iso8601>20240102T030405</dateTime.iso8601>\n</value>\n",
			$datetime->serialize_class()
		);

		$array = new XML_RPC_Values(array(
			new XML_RPC_Values('one', 'string'),
			new XML_RPC_Values(2, 'int')
		), 'array');
		$array_xml = $array->serialize_class();
		$this->assertStringContains("<array>\n<data>\n", $array_xml);
		$this->assertStringContains("<value>\n<string>one</string>\n</value>\n", $array_xml);
		$this->assertStringContains("<value>\n<int>2</int>\n</value>\n", $array_xml);
		$this->assertStringContains("</data>\n</array>\n</value>\n", $array_xml);

		$struct = new XML_RPC_Values(array(
			'name' => new XML_RPC_Values('Bob', 'string'),
			'age' => new XML_RPC_Values(30, 'int')
		), 'struct');
		$struct_xml = $struct->serialize_class();
		$this->assertStringContains("<struct>\n", $struct_xml);
		$this->assertStringContains("<member>\n<name>name</name>\n<value>\n<string>Bob</string>\n</value>\n</member>\n", $struct_xml);
		$this->assertStringContains("<member>\n<name>age</name>\n<value>\n<int>30</int>\n</value>\n</member>\n</struct></value>\n", $struct_xml);
	}

	public function test_message_constructor_payload_and_decode_message()
	{
		$message = new XML_RPC_Message('demo.echo');
		$this->assertSame('demo.echo', $message->method_name);
		$this->assertSame(array(), $message->params);

		$ignored = new XML_RPC_Message('demo.ignored', 'not-an-array');
		$this->assertSame(array(), $ignored->params);

		$p1 = new XML_RPC_Values('hello', 'string');
		$p2 = new XML_RPC_Values(5, 'int');
		$message = new XML_RPC_Message('demo.echo', array($p1, $p2));
		$this->assertCount(2, $message->params);
		$this->assertSame($p1, $message->params[0]);
		$this->assertSame($p2, $message->params[1]);

		$p3 = new XML_RPC_Values('third', 'string');
		$message->addParam($p3);
		$this->assertCount(3, $message->params);
		$this->assertSame($p3, $message->params[2]);

		$message->createPayload();
		$expected_payload = '<?xml version="1.0"?>'."\r\n<methodCall>\r\n"
			.'<methodName>demo.echo</methodName>'."\r\n<params>\r\n"
			."<param>\r\n".$p1->serialize_class()."</param>\r\n"
			."<param>\r\n".$p2->serialize_class()."</param>\r\n"
			."<param>\r\n".$p3->serialize_class()."</param>\r\n"
			."</params>\r\n</methodCall>\r\n";
		$this->assertSame($expected_payload, $message->payload);

		$empty = new XML_RPC_Message('ping');
		$empty->createPayload();
		$this->assertSame(
			'<?xml version="1.0"?>'."\r\n<methodCall>\r\n"
			.'<methodName>ping</methodName>'."\r\n<params>\r\n"
			."</params>\r\n</methodCall>\r\n",
			$empty->payload
		);

		$scalar = new XML_RPC_Values('value', 'string');
		$this->assertSame('value', $message->decode_message($scalar));

		$array = new XML_RPC_Values(array(
			new XML_RPC_Values('a', 'string'),
			new XML_RPC_Values(2, 'int')
		), 'array');
		$this->assertSame(array('a', 2), $message->decode_message($array));

		$struct = new XML_RPC_Values(array(
			'key' => new XML_RPC_Values('v', 'string')
		), 'struct');
		$this->assertSame(array('key' => 'v'), $message->decode_message($struct));
	}

	// --------------------------------------------------------------------

	public function test_message_output_parameters_with_xss_clean()
	{
		$this->security->prefix = 'X:';
		$message = new XML_RPC_Message('demo.output', array(
			new XML_RPC_Values('scalar', 'string'),
			new XML_RPC_Values(array(
				new XML_RPC_Values('inner', 'string'),
				new XML_RPC_Values(9, 'int')
			), 'array'),
			new XML_RPC_Values(array(
				'key' => new XML_RPC_Values('value', 'string'),
				'bits' => new XML_RPC_Values('raw-bits', 'string')
			), 'struct')
		));

		$output = $message->output_parameters();
		$this->assertSame(array(
			'X:scalar',
			array('X:inner', 9),
			array('key' => 'X:value', 'bits' => 'raw-bits')
		), $output);

		$message->xss_clean = FALSE;
		$this->security->calls = array();
		$raw = $message->output_parameters();
		$this->assertSame(array(
			'scalar',
			array('inner', 9),
			array('key' => 'value', 'bits' => 'raw-bits')
		), $raw);
		$this->assertSame(array(), $this->security->calls);

		$message->xss_clean = TRUE;
		$direct = $message->output_parameters(array(
			'a' => 'bad',
			'bits' => 'raw',
			'nested' => array('b' => 'bad2', 'bits' => 'raw2')
		));
		$this->assertSame(array(
			'a' => 'X:bad',
			'bits' => 'raw',
			'nested' => array('b' => 'X:bad2', 'bits' => 'raw2')
		), $direct);
	}

	// --------------------------------------------------------------------

	public function test_message_parser_callbacks_handle_valid_and_invalid_states()
	{
		$key = 'parser';
		$message = new XML_RPC_Message('demo');

		$message->xh[$key] = $this->_message_parser_state(array());
		$message->open_tag($key, 'FOO');
		$this->assertSame(2, $message->xh[$key]['isf']);
		$this->assertSame('Top level XML-RPC element is missing', $message->xh[$key]['isf_reason']);

		$message->xh[$key] = $this->_message_parser_state(array());
		$message->open_tag($key, 'METHODRESPONSE');
		$this->assertSame(0, $message->xh[$key]['isf']);
		$this->assertSame(array('METHODRESPONSE'), $message->xh[$key]['stack']);

		$message->open_tag($key, 'NAME');
		$this->assertSame(2, $message->xh[$key]['isf']);
		$this->assertSame('XML-RPC element NAME cannot be child of METHODRESPONSE', $message->xh[$key]['isf_reason']);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('VALUE', 'PARAM'),
			'vt' => 'string'
		));
		$message->open_tag($key, 'INT');
		$this->assertSame(2, $message->xh[$key]['isf']);
		$this->assertSame('There is a INT element following a string element inside a single value', $message->xh[$key]['isf_reason']);

		$message->open_tag($key, 'VALUE');
		$this->assertSame(2, $message->xh[$key]['isf']);
		$message->closing_tag($key, 'VALUE');
		$this->assertSame(2, $message->xh[$key]['isf']);
		$message->character_data($key, 'ignored');
		$this->assertSame(2, $message->xh[$key]['isf']);

		$message->xh[$key] = $this->_message_parser_state(array(
			'lv' => 3,
			'ac' => 'kept'
		));
		$message->character_data($key, 'ignored');
		$this->assertSame('kept', $message->xh[$key]['ac']);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('PARAM'),
			'lv' => 0
		));
		$message->open_tag($key, 'VALUE');
		$this->assertSame('value', $message->xh[$key]['vt']);
		$this->assertSame(1, $message->xh[$key]['lv']);
		$this->assertSame(array('VALUE', 'PARAM'), $message->xh[$key]['stack']);
		$message->character_data($key, 'Hel');
		$this->assertSame(2, $message->xh[$key]['lv']);
		$message->character_data($key, 'lo');
		$this->assertSame('Hello', $message->xh[$key]['ac']);
		$message->xh[$key]['stack'] = array('STRING', 'VALUE', 'PARAM');
		$message->closing_tag($key, 'STRING');
		$this->assertSame('Hello', $message->xh[$key]['value']);
		$this->assertSame('string', $message->xh[$key]['vt']);
		$this->assertSame('', $message->xh[$key]['ac']);
		$this->assertSame(3, $message->xh[$key]['lv']);
		$message->closing_tag($key, 'VALUE');
		$this->assertInstanceOf('XML_RPC_Values', $message->xh[$key]['value']);
		$this->assertSame('Hello', $message->xh[$key]['value']->scalarval());

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('VALUE', 'PARAM'),
			'value' => NULL
		));
		$message->closing_tag($key, 'VALUE');
		$this->assertInstanceOf('XML_RPC_Values', $message->xh[$key]['value']);
		$this->assertSame('', $message->xh[$key]['value']->scalarval());

		$scalars = array(
			array('INT', '42', 42),
			array('I4', '-7', -7),
			array('BOOLEAN', '1', TRUE),
			array('BOOLEAN', '0', FALSE),
			array('DOUBLE', '3.5', 3.5),
			array('DATETIME.ISO8601', '20240102T030405', '20240102T030405'),
			array('BASE64', 'aGVsbG8=', 'hello'),
			array('INT', 'not-a-number', 'ERROR_NON_NUMERIC_FOUND'),
			array('DOUBLE', 'not-a-number', 'ERROR_NON_NUMERIC_FOUND')
		);
		foreach ($scalars as $case)
		{
			$message->xh[$key] = $this->_message_parser_state(array(
				'stack' => array($case[0], 'VALUE'),
				'ac' => $case[1]
			));
			$message->closing_tag($key, $case[0]);
			$this->assertSame($case[2], $message->xh[$key]['value'], $case[0].' '.$case[1]);
			$this->assertSame(3, $message->xh[$key]['lv']);
		}

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('ARRAY'),
			'valuestack' => array(array('type' => 'ARRAY', 'values' => array('a', 'b')))
		));
		$message->closing_tag($key, 'ARRAY');
		$this->assertSame(array('a', 'b'), $message->xh[$key]['value']);
		$this->assertSame('array', $message->xh[$key]['vt']);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('STRUCT'),
			'valuestack' => array(array('type' => 'STRUCT', 'values' => array('k' => 'v')))
		));
		$message->closing_tag($key, 'STRUCT');
		$this->assertSame(array('k' => 'v'), $message->xh[$key]['value']);
		$this->assertSame('struct', $message->xh[$key]['vt']);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('ARRAY'),
			'valuestack' => array(array('type' => 'ARRAY'))
		));
		$message->closing_tag($key, 'ARRAY');
		$this->assertSame(array(), $message->xh[$key]['value']);
		$this->assertSame('array', $message->xh[$key]['vt']);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('STRUCT'),
			'valuestack' => array(array('type' => 'STRUCT'))
		));
		$message->closing_tag($key, 'STRUCT');
		$this->assertSame(array(), $message->xh[$key]['value']);
		$this->assertSame('struct', $message->xh[$key]['vt']);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('NAME', 'MEMBER'),
			'ac' => 'field',
			'valuestack' => array(array('name' => '', 'values' => array()))
		));
		$message->closing_tag($key, 'NAME');
		$this->assertSame('field', $message->xh[$key]['valuestack'][0]['name']);

		$member_value = new XML_RPC_Values('v', 'string');
		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('MEMBER', 'STRUCT'),
			'value' => $member_value,
			'valuestack' => array(array('name' => 'k', 'values' => array()))
		));
		$message->closing_tag($key, 'MEMBER');
		$this->assertSame('', $message->xh[$key]['ac']);
		$this->assertSame($member_value, $message->xh[$key]['valuestack'][0]['values']['k']);

		$param_value = new XML_RPC_Values('p', 'string');
		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('PARAM', 'PARAMS'),
			'value' => $param_value
		));
		$message->closing_tag($key, 'PARAM');
		$this->assertCount(1, $message->xh[$key]['params']);
		$this->assertSame('p', $message->xh[$key]['params'][0]->scalarval());

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('MEMBER', 'STRUCT'),
			'value' => NULL,
			'valuestack' => array(array('name' => 'empty', 'values' => array()))
		));
		$message->closing_tag($key, 'MEMBER');
		$this->assertSame(array(), $message->xh[$key]['valuestack'][0]['values']);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('PARAM', 'PARAMS'),
			'value' => NULL
		));
		$message->closing_tag($key, 'PARAM');
		$this->assertSame(array(), $message->xh[$key]['params']);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('METHODNAME', 'METHODCALL'),
			'ac' => ' demo.method'
		));
		$message->closing_tag($key, 'METHODNAME');
		$this->assertSame('demo.method', $message->xh[$key]['method']);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('STRUCT'),
			'valuestack' => array(array('name' => 'old', 'values' => array()))
		));
		$message->open_tag($key, 'MEMBER');
		$this->assertSame('', $message->xh[$key]['valuestack'][0]['name']);
		$this->assertNull($message->xh[$key]['value']);
	}

	public function test_message_parse_response_success_and_faults()
	{
		$success = "HTTP/1.1 200 OK\r\nContent-Type: text/xml\r\nContent-Length: 12\r\n\r\n"
			.'<?xml version="1.0"?>'."\r\n"
			.'<methodResponse><params><param><value><string>Hello</string></value></param></params></methodResponse>';
		$response = $this->_parse_response($success);

		$this->assertSame(0, $response->faultCode());
		$this->assertSame('', $response->faultString());
		$this->assertSame('scalar', $response->value()->kindOf());
		$this->assertSame('Hello', $response->value()->scalarval());
		$this->assertCount(3, $response->headers);
		$this->assertSame('HTTP/1.1 200 OK', $response->headers[0]);
		$this->assertSame('Content-Type: text/xml', $response->headers[1]);

		$fault = "HTTP/1.1 200 OK\r\nContent-Type: text/xml\r\n\r\n"
			.'<?xml version="1.0"?>'."\r\n"
			.'<methodResponse><fault><value><struct>'
			.'<member><name>faultCode</name><value><int>42</int></value></member>'
			.'<member><name>faultString</name><value><string>Bad &amp; worse</string></value></member>'
			.'</struct></value></fault></methodResponse>';
		$response = $this->_parse_response($fault);

		$this->assertSame(42, $response->faultCode());
		$this->assertSame('Bad &amp; worse', $response->faultString());
		$this->assertSame(0, $response->value());

		$zero_fault = "HTTP/1.1 200 OK\r\nContent-Type: text/xml\r\n\r\n"
			.'<methodResponse><fault><value><struct>'
			.'<member><name>faultCode</name><value><int>0</int></value></member>'
			.'<member><name>faultString</name><value><string>Zero</string></value></member>'
			.'</struct></value></fault></methodResponse>';
		$response = $this->_parse_response($zero_fault);

		$this->assertSame(-1, $response->faultCode());
		$this->assertSame('Zero', $response->faultString());

		$http_error = $this->_parse_response("HTTP/1.1 500 Server Error\r\nContent-Type: text/plain\r\n\r\nError body");
		$this->assertEquals(5, $http_error->faultCode());
		$this->assertStringContains('Did not receive', $http_error->faultString());
		$this->assertStringContains('500 Server Error', $http_error->faultString());

		$log_state = $this->_start_error_log_capture();
		$message = new XML_RPC_Message('test');
		$fp = fopen('php://memory', 'r+');
		$response = $message->parseResponse($fp);
		fclose($fp);
		$log = $this->_stop_error_log_capture($log_state);

		$this->assertEquals(6, $response->faultCode());
		$this->assertSame('No data received from server.', $response->faultString());
		$this->assertStringContains('No data received from server.', $log);
	}

	// --------------------------------------------------------------------

	public function test_message_parse_response_value_types_and_debug()
	{
		$xml = "HTTP/1.1 200 OK\r\nContent-Type: text/xml\r\n\r\n"
			.'<?xml version="1.0"?>'."\r\n"
			.'<methodResponse><params><param><value><struct>'
			.'<member><name>string</name><value><string>hello &amp; done</string></value></member>'
			.'<member><name>int</name><value><int>42</int></value></member>'
			.'<member><name>i4</name><value><i4>-7</i4></value></member>'
			.'<member><name>bool_true</name><value><boolean>1</boolean></value></member>'
			.'<member><name>bool_false</name><value><boolean>0</boolean></value></member>'
			.'<member><name>double</name><value><double>3.5</double></value></member>'
			.'<member><name>datetime</name><value><dateTime.iso8601>20240102T030405</dateTime.iso8601></value></member>'
			.'<member><name>base64</name><value><base64>aGVsbG8=</base64></value></member>'
			.'<member><name>empty</name><value></value></member>'
			.'<member><name>list</name><value><array><data>'
			.'<value><int>1</int></value>'
			.'<value><int>2</int></value>'
			.'<value><string>three</string></value>'
			.'</data></array></value></member>'
			.'<member><name>nested</name><value><struct>'
			.'<member><name>key</name><value><string>value</string></value></member>'
			.'</struct></value></member>'
			.'<member><name>bad_int</name><value><int>abc</int></value></member>'
			.'<member><name>bad_double</name><value><double>abc</double></value></member>'
			.'</struct></value></param></params></methodResponse>';

		$response = $this->_parse_response($xml);
		$this->assertSame(0, $response->faultCode());

		$decoded = $response->xmlrpc_decoder($response->value());
		$this->assertSame(array(
			'string' => 'hello & done',
			'int' => 42,
			'i4' => -7,
			'bool_true' => 1,
			'bool_false' => 0,
			'double' => 3.5,
			'datetime' => '20240102T030405',
			'base64' => 'hello',
			'empty' => '',
			'list' => array(1, 2, 'three'),
			'nested' => array('key' => 'value'),
			'bad_int' => 'ERROR_NON_NUMERIC_FOUND',
			'bad_double' => 'ERROR_NON_NUMERIC_FOUND'
		), $decoded);

		ob_start();
		$message = new XML_RPC_Message('debug');
		$message->debug = TRUE;
		$fp = fopen('php://memory', 'r+');
		fwrite($fp, $xml);
		rewind($fp);
		$debug_response = $message->parseResponse($fp);
		fclose($fp);
		$output = ob_get_clean();

		$this->assertSame(0, $debug_response->faultCode());
		$this->assertStringContains('<pre>---DATA---', $output);
		$this->assertStringContains('---HEADERS---', $output);
		$this->assertStringContains('---PARSED---', $output);
	}

	// --------------------------------------------------------------------

	public function test_message_parse_response_invalid_payloads()
	{
		$malformed = $this->_parse_response("HTTP/1.1 200 OK\r\n\r\n<methodResponse><params>");
		$this->assertEquals(2, $malformed->faultCode());
		$this->assertStringContains('The XML data received was either invalid', $malformed->faultString());

		$invalid_parent = $this->_parse_response(
			"HTTP/1.1 200 OK\r\nContent-Type: text/xml\r\n\r\n"
			.'<methodResponse><name>x</name></methodResponse>'
		);
		$this->assertEquals(2, $invalid_parent->faultCode());
		$this->assertStringContains('XML-RPC element NAME cannot be child of METHODRESPONSE', $invalid_parent->faultString());

		$double_value = $this->_parse_response(
			"HTTP/1.1 200 OK\r\nContent-Type: text/xml\r\n\r\n"
			.'<methodResponse><params><param><value><string>a</string><int>2</int></value></param></params></methodResponse>'
		);
		$this->assertEquals(2, $double_value->faultCode());
		$this->assertStringContains('There is a INT element following a string element inside a single value', $double_value->faultString());

		$top_level = $this->_parse_response(
			"HTTP/1.1 200 OK\r\nContent-Type: text/xml\r\n\r\n<notMethodResponse></notMethodResponse>"
		);
		$this->assertEquals(2, $top_level->faultCode());
		$this->assertStringContains('Top level XML-RPC element is missing', $top_level->faultString());

		ob_start();
		$message = new XML_RPC_Message('debug');
		$message->debug = TRUE;
		$fp = fopen('php://memory', 'r+');
		fwrite($fp, "HTTP/1.1 200 OK\r\nContent-Type: text/xml\r\n\r\n<methodResponse><name>x</name></methodResponse>");
		rewind($fp);
		$response = $message->parseResponse($fp);
		fclose($fp);
		$output = ob_get_clean();

		$this->assertEquals(2, $response->faultCode());
		$this->assertStringContains('---Invalid Return---', $output);
		$this->assertStringContains('XML-RPC element NAME cannot be child of METHODRESPONSE', $output);
	}

	// --------------------------------------------------------------------

	public function test_message_parser_callbacks_cover_remaining_elements()
	{
		$key = 'parser';
		$message = new XML_RPC_Message('demo');

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('VALUE')
		));
		$message->open_tag($key, 'STRUCT');
		$this->assertSame('STRUCT', $message->xh[$key]['valuestack'][0]['type']);
		$this->assertSame('STRUCT', $message->xh[$key]['stack'][0]);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('VALUE')
		));
		$message->open_tag($key, 'ARRAY');
		$this->assertSame('ARRAY', $message->xh[$key]['valuestack'][0]['type']);
		$this->assertSame('ARRAY', $message->xh[$key]['stack'][0]);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('METHODCALL'),
			'ac' => 'old'
		));
		$message->open_tag($key, 'METHODNAME');
		$this->assertSame('', $message->xh[$key]['ac']);
		$this->assertSame('METHODNAME', $message->xh[$key]['stack'][0]);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('MEMBER'),
			'ac' => 'old'
		));
		$message->open_tag($key, 'NAME');
		$this->assertSame('', $message->xh[$key]['ac']);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('METHODRESPONSE')
		));
		$message->open_tag($key, 'FAULT');
		$this->assertSame(1, $message->xh[$key]['isf']);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('PARAMS'),
			'value' => 'old'
		));
		$message->open_tag($key, 'PARAM');
		$this->assertNull($message->xh[$key]['value']);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('PARAM'),
			'vt' => 'value',
			'ac' => 'old',
			'lv' => 0
		));
		$message->open_tag($key, 'VALUE');
		$this->assertSame('value', $message->xh[$key]['vt']);
		$this->assertSame('', $message->xh[$key]['ac']);
		$this->assertSame(1, $message->xh[$key]['lv']);

		foreach (array('I4', 'INT', 'STRING', 'BOOLEAN', 'DOUBLE', 'DATETIME.ISO8601', 'BASE64') as $name)
		{
			$message->xh[$key] = $this->_message_parser_state(array(
				'stack' => array('VALUE'),
				'vt' => 'value',
				'ac' => 'old',
				'lv' => 0
			));
			$message->open_tag($key, $name);
			$this->assertSame('', $message->xh[$key]['ac'], $name);
			$this->assertSame(0, $message->xh[$key]['lv'], $name);
			$this->assertSame($name, $message->xh[$key]['stack'][0], $name);
		}

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('STRUCT'),
			'value' => 'old',
			'valuestack' => array(array('name' => 'old', 'values' => array()))
		));
		$message->open_tag($key, 'MEMBER');
		$this->assertSame('', $message->xh[$key]['valuestack'][0]['name']);
		$this->assertNull($message->xh[$key]['value']);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('ARRAY')
		));
		$message->open_tag($key, 'DATA');
		$this->assertSame('DATA', $message->xh[$key]['stack'][0]);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('METHODCALL')
		));
		$message->open_tag($key, 'PARAMS');
		$this->assertSame('PARAMS', $message->xh[$key]['stack'][0]);

		$message->xh[$key] = $this->_message_parser_state(array());
		$message->open_tag($key, 'METHODCALL');
		$this->assertSame('METHODCALL', $message->xh[$key]['stack'][0]);

		$message->xh[$key] = $this->_message_parser_state(array());
		$message->open_tag($key, 'METHODRESPONSE');
		$this->assertSame('METHODRESPONSE', $message->xh[$key]['stack'][0]);

		$message->xh[$key] = $this->_message_parser_state(array(
			'stack' => array('DATA', 'ARRAY'),
			'ac' => 'old'
		));
		$message->closing_tag($key, 'DATA');
		$this->assertSame('', $message->xh[$key]['ac']);

		$closing_tags = array('PARAMS', 'FAULT', 'METHODCALL', 'METHORESPONSE');
		foreach ($closing_tags as $name)
		{
			$message->xh[$key] = $this->_message_parser_state(array(
				'stack' => array('METHODRESPONSE')
			));
			$message->closing_tag($key, $name);
			$this->assertSame(array(), $message->xh[$key]['stack'], $name);
		}

		$message->xh[$key] = $this->_message_parser_state(array('lv' => 1));
		unset($message->xh[$key]['ac']);
		$message->character_data($key, 'value');
		$this->assertSame('value', $message->xh[$key]['ac']);
		$this->assertSame(2, $message->xh[$key]['lv']);
	}

	// --------------------------------------------------------------------

	public function test_send_payload_success_through_local_server()
	{
		if ( ! function_exists('proc_open') OR ! function_exists('stream_socket_server') OR ! function_exists('stream_socket_accept'))
		{
			$this->markTestSkipped('Local socket server helpers are not available.');
		}

		$body = '<?xml version="1.0"?>'."\r\n"
			.'<methodResponse><params><param><value><string>pong</string></value></param></params></methodResponse>';
		$response = "HTTP/1.1 200 OK\r\nContent-Type: text/xml\r\nContent-Length: ".strlen($body)."\r\n\r\n".$body;

		$state = array();
		$port = $this->_start_rpc_server($response, $state);
		if ($port === FALSE)
		{
			$this->markTestSkipped('Unable to start local XML-RPC test server.');
		}

		$client = new XML_RPC_Client('/rpc', 'user:pass@127.0.0.1', $port);
		$client->timeout = 5;
		$message = new XML_RPC_Message('demo.echo');
		$result = $client->send($message);
		$server = $this->_stop_rpc_server($state);

		$this->assertSame(0, $result->faultCode(), $server['stderr'].$server['stdout']);
		$this->assertSame('pong', $result->value()->scalarval());
		$this->assertTrue(is_string($message->payload));
		$this->assertStringContains('<methodName>demo.echo</methodName>', $message->payload);
		$this->assertSame(0, strpos($server['log'], "POST /rpc HTTP/1.0\r\n"));
		$this->assertStringContains('Host: 127.0.0.1', $server['log']);
		$this->assertStringContains('Content-Type: text/xml', $server['log']);
		$this->assertStringContains('Authorization: Basic '.base64_encode('user:pass'), $server['log']);
		$this->assertStringContains('User-Agent: XML-RPC for CodeIgniter', $server['log']);
		$this->assertStringContains('Content-Length: '.strlen($message->payload), $server['log']);
		$this->assertStringContains($message->payload, $server['log']);
	}

	// --------------------------------------------------------------------

	public function test_xmlrpc_requires_xml_extension()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function show_error(\$message, \$status_code = 500, \$heading = 'An Error Was Encountered')
{
	fwrite(STDERR, \$message."\\n");
	exit(8);
}
require BASEPATH.'libraries/Xmlrpc.php';
PHP;

		$response = $this->run_php_cli($script, array(), array('disable_functions' => 'xml_parser_create'));
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(8, $response['exit_code'], $response['stderr']);
		$this->assertStringContains('Your PHP installation does not support XML', $response['stderr']);
	}

	// --------------------------------------------------------------------

	public function test_parse_response_missing_value_is_invalid_return()
	{
		$response = @$this->_parse_response(
			"HTTP/1.1 200 OK\r\nContent-Type: text/xml\r\n\r\n"
			.'<methodResponse><params></params></methodResponse>'
		);

		$this->assertEquals(2, $response->faultCode());
		$this->assertStringContains(
			'The XML data received was either invalid or not in the correct form for XML-RPC.',
			$response->faultString()
		);
	}

	// --------------------------------------------------------------------

	protected function _message_parser_state($overrides)
	{
		return array_merge(array(
			'isf' => 0,
			'ac' => '',
			'headers' => array(),
			'stack' => array(),
			'valuestack' => array(),
			'vt' => 'value',
			'lv' => 0,
			'value' => NULL,
			'params' => array(),
			'method' => ''
		), $overrides);
	}

	// --------------------------------------------------------------------

	protected function _parse_response($data, $debug = FALSE)
	{
		$message = new XML_RPC_Message('test');
		$message->debug = $debug;
		$fp = fopen('php://memory', 'r+');
		fwrite($fp, $data);
		rewind($fp);
		$response = $message->parseResponse($fp);
		fclose($fp);
		return $response;
	}

	// --------------------------------------------------------------------

	protected function _start_rpc_server($response, &$state)
	{
		$php = $this->_find_php_binary('php');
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
		$base = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_xmlrpc_server_'.$unique;
		$ready = $base.'_ready';
		$log = $base.'_log';
		$script_file = $base.'.php';
		$response_file = $base.'_response';
		file_put_contents($response_file, $response);

		$script = <<<'PHP'
<?php
$port = (int) $argv[1];
$ready = $argv[2];
$log = $argv[3];
$response_file = $argv[4];
$server = @stream_socket_server("tcp://127.0.0.1:".$port, $errno, $errstr);
if ( ! $server)
{
	file_put_contents($ready, "ERR");
	exit(1);
}
file_put_contents($ready, "OK");
$client = @stream_socket_accept($server, 10);
if ($client)
{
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
	file_put_contents($log, $request);
	$payload = file_get_contents($response_file);
	$written = 0;
	$payload_length = strlen($payload);
	while ($written < $payload_length)
	{
		$written_now = fwrite($client, substr($payload, $written));
		if ($written_now === FALSE OR $written_now === 0) break;
		$written += $written_now;
	}
}
@fclose($client);
@fclose($server);
PHP;
		file_put_contents($script_file, $script);

		$descriptors = array(
			0 => array('pipe', 'r'),
			1 => array('pipe', 'w'),
			2 => array('pipe', 'w')
		);
		$command = escapeshellarg($php).' '.escapeshellarg($script_file).' '.$port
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
			$this->_stop_rpc_server(array(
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
		return $port;
	}

	// --------------------------------------------------------------------

	protected function _stop_rpc_server($state)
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
			'stdout' => $stdout,
			'stderr' => $stderr,
			'exit_code' => $code,
			'log' => $log
		);
	}

	// --------------------------------------------------------------------

	protected function _start_error_log_capture()
	{
		$log = tempnam(sys_get_temp_dir(), 'ci_xmlrpc_');
		$old = ini_get('error_log');
		ini_set('error_log', $log);
		return array($log, $old);
	}

	// --------------------------------------------------------------------

	protected function _stop_error_log_capture($state)
	{
		ini_set('error_log', $state[1]);
		$contents = file_exists($state[0]) ? file_get_contents($state[0]) : '';
		@unlink($state[0]);
		return $contents;
	}

}
