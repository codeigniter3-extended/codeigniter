<?php

class Xmlrpcs_test extends CI_TestCase {

	protected $security;

	public function set_up()
	{
		require_once(SYSTEM_PATH.'libraries/Xmlrpc.php');
		require_once(SYSTEM_PATH.'libraries/Xmlrpcs.php');

		if ( ! class_exists('Xmlrpcs_test_security', FALSE))
		{
			eval('class Xmlrpcs_test_security {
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

		if ( ! class_exists('Xmlrpcs_test_handler', FALSE))
		{
			eval('class Xmlrpcs_test_handler {
				public $calls = array();
				public $last_message;

				public function echoParam($m)
				{
					$this->calls[] = $m->method_name;
					$this->last_message = $m;
					$value = isset($m->params[0]) ? $m->params[0]->scalarval() : NULL;
					return new XML_RPC_Response(new XML_RPC_Values($value, "string"));
				}

				public function concat($m)
				{
					$this->calls[] = $m->method_name;
					$this->last_message = $m;
					$value = "";
					foreach ($m->params as $param)
					{
						$value .= ($param->kindOf() === "scalar") ? $param->scalarval() : $param->kindOf();
					}
					return new XML_RPC_Response(new XML_RPC_Values($value, "string"));
				}

				public function fail($m)
				{
					$this->calls[] = $m->method_name;
					return new XML_RPC_Response(0, 55, "Handler failed");
				}

				public function instanceMethod($m)
				{
					$this->calls[] = $m->method_name;
					return new XML_RPC_Response(new XML_RPC_Values("instance", "string"));
				}

				protected function protectedMethod($m)
				{
					return $m;
				}

				private function privateMethod($m)
				{
					return $m;
				}
			}');
		}

		if ( ! class_exists('Xmlrpcs_test_input', FALSE))
		{
			eval('class Xmlrpcs_test_input {
				public $mode = "get";
				public $raw_input_stream = "";

				public function __construct($mode = "get", $raw_input_stream = "")
				{
					$this->mode = $mode;
					$this->raw_input_stream = $raw_input_stream;
				}

				public function method()
				{
					return $this->mode;
				}
			}');
		}

		if ( ! function_exists('xmlrpcs_test_callback'))
		{
			eval('function xmlrpcs_test_callback($m) {
				return new XML_RPC_Response(new XML_RPC_Values("callback:".$m->method_name, "string"));
			}');
		}

		$this->security = new Xmlrpcs_test_security();
		$ci = $this->ci_instance();
		$ci->security = $this->security;
	}

	// --------------------------------------------------------------------

	public function test_constructor_system_methods_initialize_and_add_to_map()
	{
		$server = new CI_Xmlrpcs();

		$this->assertFalse($server->object);
		$this->assertSame('', $server->debug_msg);
		$this->assertSame(array(), $server->system_methods);
		$this->assertArrayHasKey('system.listMethods', $server->methods);
		$this->assertArrayHasKey('system.methodHelp', $server->methods);
		$this->assertArrayHasKey('system.methodSignature', $server->methods);
		$this->assertArrayHasKey('system.multicall', $server->methods);
		$this->assertSame('this.listMethods', $server->methods['system.listMethods']['function']);
		$this->assertSame('this.methodHelp', $server->methods['system.methodHelp']['function']);
		$this->assertSame('this.methodSignature', $server->methods['system.methodSignature']['function']);
		$this->assertSame('this.multicall', $server->methods['system.multicall']['function']);
		$this->assertSame('Returns an array of available methods on this server', $server->methods['system.listMethods']['docstring']);

		$server = new CI_Xmlrpcs(array(
			'functions' => array(
				'demo.ping' => array(
					'function' => 'demo_ping',
					'signature' => array(),
					'docstring' => 'Ping'
				)
			)
		));
		$this->assertArrayHasKey('system.listMethods', $server->methods);
		$this->assertArrayHasKey('demo.ping', $server->methods);
		$this->assertSame('Ping', $server->methods['demo.ping']['docstring']);

		$handler = new Xmlrpcs_test_handler();
		$server = new CI_Xmlrpcs();
		$server->initialize(array(
			'functions' => array(
				'demo.echo' => array(
					'function' => 'Xmlrpcs_test_handler.echoParam',
					'signature' => array(),
					'docstring' => 'Echo'
				)
			),
			'debug' => TRUE,
			'object' => $handler,
			'xss_clean' => FALSE
		));

		$this->assertTrue($server->debug);
		$this->assertSame($handler, $server->object);
		$this->assertFalse($server->xss_clean);
		$this->assertArrayHasKey('demo.echo', $server->methods);

		$server->initialize(array('object' => 'not-an-object', 'xss_clean' => TRUE));
		$this->assertSame($handler, $server->object);
		$this->assertTrue($server->xss_clean);

		$server->add_to_map('demo.add', 'Xmlrpcs_test_handler.echoParam', array(array('string', 'string')), 'Echo a value');
		$this->assertSame('Xmlrpcs_test_handler.echoParam', $server->methods['demo.add']['function']);
		$this->assertSame(array(array('string', 'string')), $server->methods['demo.add']['signature']);
		$this->assertSame('Echo a value', $server->methods['demo.add']['docstring']);

		$server->set_system_methods();
		$this->assertFalse(isset($server->methods['demo.add']));
		$this->assertCount(4, $server->methods);
		$this->assertArrayHasKey('system.listMethods', $server->methods);
	}

	// --------------------------------------------------------------------

	public function test_list_methods_signature_and_help()
	{
		$server = new CI_Xmlrpcs(array(
			'functions' => array(
				'demo.echo' => array(
					'function' => 'Xmlrpcs_test_handler.echoParam',
					'signature' => array(array('string', 'string')),
					'docstring' => 'Echo a value'
				),
				'demo.undef' => array(
					'function' => 'Xmlrpcs_test_handler.echoParam',
					'signature' => array()
				),
				'demo.nodoc' => array(
					'function' => 'Xmlrpcs_test_handler.echoParam'
				)
			)
		));
		$server->system_methods = array('custom.system' => 'something');

		$response = $server->listMethods(new XML_RPC_Message('system.listMethods'));
		$this->assertSame(0, $response->faultCode());
		$value = $response->value();
		$this->assertSame('array', $value->kindOf());
		$names = array();
		foreach ($value->me['array'] as $entry)
		{
			$this->assertSame('scalar', $entry->kindOf());
			$names[] = $entry->scalarval();
		}
		foreach (array('system.listMethods', 'system.methodHelp', 'system.methodSignature', 'system.multicall', 'demo.echo', 'custom.system') as $expected_name)
		{
			$this->assertTrue(in_array($expected_name, $names, TRUE), 'Missing method '.$expected_name);
		}

		$msg = new XML_RPC_Message('system.methodSignature', array(new XML_RPC_Values('demo.echo', 'string')));
		$response = $server->methodSignature($msg);
		$this->assertSame(0, $response->faultCode());
		$value = $response->value();
		$this->assertSame('array', $value->kindOf());
		$this->assertCount(1, $value->me['array']);
		$signature = $value->me['array'][0];
		$this->assertSame('array', $signature->kindOf());
		$this->assertCount(2, $signature->me['array']);
		$this->assertSame('string', $signature->me['array'][0]->scalarval());
		$this->assertSame('string', $signature->me['array'][1]->scalarval());

		$msg = new XML_RPC_Message('system.methodSignature', array(new XML_RPC_Values('demo.undef', 'string')));
		$response = $server->methodSignature($msg);
		$this->assertSame(0, $response->faultCode());
		$this->assertSame('undef', $response->value()->scalarval());

		$msg = new XML_RPC_Message('system.methodSignature', array(new XML_RPC_Values('missing.method', 'string')));
		$response = $server->methodSignature($msg);
		$this->assertEquals(4, $response->faultCode());
		$this->assertSame($server->xmlrpcstr['introspect_unknown'], $response->faultString());

		$msg = new XML_RPC_Message('system.methodHelp', array(new XML_RPC_Values('demo.echo', 'string')));
		$response = $server->methodHelp($msg);
		$this->assertSame(0, $response->faultCode());
		$this->assertSame('Echo a value', $response->value()->scalarval());

		$msg = new XML_RPC_Message('system.methodHelp', array(new XML_RPC_Values('demo.nodoc', 'string')));
		$response = $server->methodHelp($msg);
		$this->assertSame(0, $response->faultCode());
		$this->assertSame('', $response->value()->scalarval());

		$msg = new XML_RPC_Message('system.methodHelp', array(new XML_RPC_Values('missing.method', 'string')));
		$response = $server->methodHelp($msg);
		$this->assertEquals(4, $response->faultCode());
		$this->assertSame($server->xmlrpcstr['introspect_unknown'], $response->faultString());
	}

	public function test_execute_methods_signatures_and_error_paths()
	{
		$handler = new Xmlrpcs_test_handler();
		$server = new CI_Xmlrpcs();
		$server->object = $handler;
		$server->add_to_map('demo.echo', 'Xmlrpcs_test_handler.echoParam', array(), 'Echo');
		$server->add_to_map('demo.concat', 'Xmlrpcs_test_handler.concat', array(array('string', 'alpha', 'beta')), 'Concat');
		$server->add_to_map('demo.list', 'Xmlrpcs_test_handler.concat', array(array('string', 'array')), 'Array concat');
		$server->add_to_map('demo.fail', 'Xmlrpcs_test_handler.fail', array(), 'Fail');
		$server->add_to_map('demo.private', 'Xmlrpcs_test_handler.privateMethod', array(), 'Private');
		$server->add_to_map('demo.missing', 'Xmlrpcs_test_handler.notFound', array(), 'Missing');
		$server->add_to_map('demo.callback', 'xmlrpcs_test_callback', array(), 'Callback');
		$server->add_to_map('demo.badcallback', 'xmlrpcs_test_missing_function', array(), 'Bad callback');
		$server->add_to_map('system.missing', 'this.notAFunction', array(), 'Missing system');
		$server->add_to_map('demo.instance', 'Xmlrpcs_test_handler.instanceMethod', array(), 'Instance');
		$server->add_to_map('systematic.echo', 'Xmlrpcs_test_handler.echoParam', array(), 'Echo with a non-system prefix');

		$message = new XML_RPC_Message('demo.echo', array(new XML_RPC_Values('hello', 'string')));
		$response = $this->_execute($server, $message);
		$this->assertSame(0, $response->faultCode());
		$this->assertSame('hello', $response->value()->scalarval());
		$this->assertSame(array('demo.echo'), $handler->calls);
		$this->assertSame($message, $handler->last_message);

		$message = new XML_RPC_Message('demo.concat', array(
			new XML_RPC_Values('alpha', 'string'),
			new XML_RPC_Values('beta', 'string')
		));
		$response = $this->_execute($server, $message);
		$this->assertSame(0, $response->faultCode());
		$this->assertSame('alphabeta', $response->value()->scalarval());

		$message = new XML_RPC_Message('demo.list', array(new XML_RPC_Values(array(), 'array')));
		$response = $this->_execute($server, $message);
		$this->assertSame(0, $response->faultCode());
		$this->assertSame('array', $response->value()->scalarval());

		$message = new XML_RPC_Message('demo.concat', array(
			new XML_RPC_Values('ALPHA', 'string'),
			new XML_RPC_Values('beta', 'string')
		));
		$response = $this->_execute($server, $message);
		$this->assertEquals(3, $response->faultCode());
		$this->assertSame(
			'Incorrect parameters were passed to method: Wanted alpha, got ALPHA at param 1',
			$response->faultString()
		);

		$message = new XML_RPC_Message('demo.fail');
		$response = $this->_execute($server, $message);
		$this->assertSame(55, $response->faultCode());
		$this->assertSame('Handler failed', $response->faultString());

		$message = new XML_RPC_Message('demo.private');
		$response = $this->_execute($server, $message);
		$this->assertEquals(1, $response->faultCode());
		$this->assertSame($server->xmlrpcstr['unknown_method'], $response->faultString());

		$message = new XML_RPC_Message('demo.missing');
		$response = $this->_execute($server, $message);
		$this->assertEquals(1, $response->faultCode());

		$message = new XML_RPC_Message('demo.badcallback');
		$response = $this->_execute($server, $message);
		$this->assertEquals(1, $response->faultCode());

		$message = new XML_RPC_Message('system.missing');
		$response = $this->_execute($server, $message);
		$this->assertEquals(1, $response->faultCode());

		$message = new XML_RPC_Message('systematic.echo', array(new XML_RPC_Values('prefixed', 'string')));
		$response = $this->_execute($server, $message);
		$this->assertSame(0, $response->faultCode());
		$this->assertSame('prefixed', $response->value()->scalarval());

		$message = new XML_RPC_Message('missing.method');
		$response = $this->_execute($server, $message);
		$this->assertEquals(1, $response->faultCode());

		$message = new XML_RPC_Message('demo.callback');
		$response = $this->_execute($server, $message);
		$this->assertSame(0, $response->faultCode());
		$this->assertSame('callback:demo.callback', $response->value()->scalarval());

		$message = new XML_RPC_Message('system.listMethods');
		$response = $this->_execute($server, $message);
		$this->assertSame(0, $response->faultCode());
		$this->assertSame('array', $response->value()->kindOf());

		$server->xss_clean = FALSE;
		$message = new XML_RPC_Message('demo.echo', array(new XML_RPC_Values('clean-check', 'string')));
		$this->assertTrue($message->xss_clean);
		$response = $this->_execute($server, $message);
		$this->assertSame('clean-check', $response->value()->scalarval());
		$this->assertFalse($message->xss_clean);

		$server->object = FALSE;
		$old_ci = $this->ci_instance();
		$this->ci_instance($handler);
		try
		{
			$response = $this->_execute($server, new XML_RPC_Message('demo.instance'));
		}
		catch (Exception $e)
		{
			$this->ci_instance($old_ci);
			throw $e;
		}
		$this->ci_instance($old_ci);

		$this->assertSame(0, $response->faultCode());
		$this->assertSame('instance', $response->value()->scalarval());
	}

	// --------------------------------------------------------------------

	public function test_do_multicall_and_multicall_disabled()
	{
		$handler = new Xmlrpcs_test_handler();
		$server = new CI_Xmlrpcs();
		$this->_configure_multicall_errors($server);
		$server->object = $handler;
		$server->add_to_map('demo.echo', 'Xmlrpcs_test_handler.echoParam', array(), 'Echo');
		$server->add_to_map('demo.fail', 'Xmlrpcs_test_handler.fail', array(), 'Fail');

		$disabled = $server->multicall(new XML_RPC_Message('system.multicall'));
		$this->assertInstanceOf('XML_RPC_Response', $disabled);
		$this->assertEquals(1, $disabled->faultCode());
		$this->assertSame($server->xmlrpcstr['unknown_method'], $disabled->faultString());

		$this->_assert_multicall_error(
			$server->do_multicall(new XML_RPC_Values('not-a-struct', 'string')),
			'910',
			'Expected a struct'
		);

		$this->_assert_multicall_error(
			$server->do_multicall(new XML_RPC_Values(array('methodName' => FALSE), 'struct')),
			'911',
			'No method name'
		);

		$wrong_type = new XML_RPC_Values(array(
			'methodName' => new XML_RPC_Values(42, 'int')
		), 'struct');
		$this->_assert_multicall_error($server->do_multicall($wrong_type), '912', 'Method name must be a string');

		$i4_method = new XML_RPC_Values(array(
			'methodName' => new XML_RPC_Values('42', 'i4')
		), 'struct');
		$this->_assert_multicall_error($server->do_multicall($i4_method), '912', 'Method name must be a string');

		$recursion = new XML_RPC_Values(array(
			'methodName' => new XML_RPC_Values('system.multicall', 'string')
		), 'struct');
		$this->_assert_multicall_error(
			$server->do_multicall($recursion),
			'913',
			'Recursive system.multicall forbidden'
		);

		$no_params = new XML_RPC_Values(array(
			'methodName' => new XML_RPC_Values('demo.echo', 'string'),
			'params' => FALSE
		), 'struct');
		$this->_assert_multicall_error($server->do_multicall($no_params), '914', 'No parameters');

		$not_array = new XML_RPC_Values(array(
			'methodName' => new XML_RPC_Values('demo.echo', 'string'),
			'params' => new XML_RPC_Values('not-an-array', 'string')
		), 'struct');
		$this->_assert_multicall_error($server->do_multicall($not_array), '915', 'Parameters must be an array');

		$success = new XML_RPC_Values(array(
			'methodName' => new XML_RPC_Values('demo.echo', 'string'),
			'params' => new XML_RPC_Values(array(
				new XML_RPC_Values('hello', 'string')
			), 'array')
		), 'struct');
		$result = $server->do_multicall($success);
		$this->assertSame('array', $result->kindOf());
		$this->assertCount(1, $result->me['array']);
		$this->assertInstanceOf('XML_RPC_Values', $result->me['array'][0]);
		$this->assertSame('hello', $result->me['array'][0]->scalarval());

		$failure = new XML_RPC_Values(array(
			'methodName' => new XML_RPC_Values('demo.fail', 'string'),
			'params' => new XML_RPC_Values(array(), 'array')
		), 'struct');
		$this->_assert_multicall_error($server->do_multicall($failure), 55, 'Handler failed');
	}

	public function test_parse_request_xml_input_and_errors()
	{
		$handler = new Xmlrpcs_test_handler();
		$server = new CI_Xmlrpcs();
		$server->object = $handler;
		$server->add_to_map('demo.echo', 'Xmlrpcs_test_handler.echoParam', array(), 'Echo');

		$request = '<?xml version="1.0"?>'."\n"
			.'<methodCall><methodName>demo.echo</methodName>'
			.'<params><param><value><string>Hello</string></value></param></params></methodCall>';
		$response = $server->parseRequest($request);

		$this->assertSame(0, $response->faultCode());
		$this->assertSame('Hello', $response->value()->scalarval());
		$this->assertSame(array('demo.echo'), $handler->calls);
		$this->assertSame('Hello', $handler->last_message->params[0]->scalarval());

		$response = $server->parseRequest(
			'<methodCall><methodName>missing.method</methodName><params></params></methodCall>'
		);
		$this->assertEquals(1, $response->faultCode());
		$this->assertSame($server->xmlrpcstr['unknown_method'], $response->faultString());

		$response = $server->parseRequest('<methodCall><name>x</name></methodCall>');
		$this->assertEquals(2, $response->faultCode());
		$this->assertSame($server->xmlrpcstr['invalid_return'], $response->faultString());

		$response = $server->parseRequest('<methodCall><methodName>broken</methodName>');
		$this->assertTrue($response->faultCode() >= 100);
		$this->assertStringContains('XML error:', $response->faultString());
		$this->assertStringContains('at line', $response->faultString());

		$input_xml = '<methodCall><methodName>demo.echo</methodName>'
			.'<params><param><value><string>FromInput</string></value></param></params></methodCall>';
		$ci = $this->ci_instance();
		$ci->input = new Xmlrpcs_test_input('post', $input_xml);
		$response = $server->parseRequest();
		$this->assertSame(0, $response->faultCode());
		$this->assertSame('FromInput', $response->value()->scalarval());
		$this->assertSame('FromInput', $handler->last_message->params[0]->scalarval());

		$ci->input = new Xmlrpcs_test_input('get', '<should-not-be-used>');
		$response = $server->parseRequest();
		$this->assertTrue($response->faultCode() >= 100);
		$this->assertStringContains('XML error:', $response->faultString());
		$this->assertStringContains('at line', $response->faultString());
		$this->assertSame('FromInput', $handler->last_message->params[0]->scalarval());

		$server->debug = TRUE;
		ob_start();
		$response = $server->parseRequest($request);
		$debug_output = ob_get_clean();

		$this->assertSame(0, $response->faultCode());
		$this->assertStringContains('<pre>---PLIST---', $debug_output);
		$this->assertStringContains('---PLIST END---', $debug_output);
		$this->assertStringContains('DEBUG INFO', $server->debug_msg);
		$this->assertStringContains('END DEBUG', $server->debug_msg);

		$server->debug_msg = '';
		ob_start();
		$response = $this->ci_call_without_php_errors(function () use ($server)
		{
			return $server->parseRequest('<methodCall><methodName>broken</methodName>');
		});
		$debug_output = ob_get_clean();

		$this->assertTrue($response->faultCode() >= 100);
		$this->assertSame('', $debug_output);
		$this->assertStringContains('DEBUG INFO', $server->debug_msg);
		$this->assertStringContains('END DEBUG', $server->debug_msg);

		$server->debug_msg = '';
		ob_start();
		$response = $this->ci_call_without_php_errors(function () use ($server)
		{
			return $server->parseRequest('<methodCall><name>x</name></methodCall>');
		});
		$debug_output = ob_get_clean();

		$this->assertEquals(2, $response->faultCode());
		$this->assertSame('', $debug_output);
		$this->assertSame('', $server->debug_msg);
	}

	// --------------------------------------------------------------------

	public function test_serve_outputs_xml_response()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$xml = '<methodCall><methodName>demo.ping</methodName><params></params></methodCall>';
		$xml_export = var_export($xml, TRUE);

		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('ENVIRONMENT', 'development');
function log_message(\$level, \$message)
{
	return TRUE;
}
function show_error(\$message, \$status_code = 500, \$heading = 'An Error Was Encountered')
{
	fwrite(STDERR, \$message."\\n");
	exit(9);
}
class Xmlrpcs_test_serve_input
{
	public \$raw_input_stream = {$xml_export};
	public function method()
	{
		return 'post';
	}
}
function &get_instance()
{
	static \$ci;
	if ( ! is_object(\$ci))
	{
		\$ci = new stdClass();
		\$ci->input = new Xmlrpcs_test_serve_input();
	}
	return \$ci;
}
function xmlrpcs_test_serve_ping(\$m)
{
	return new XML_RPC_Response(new XML_RPC_Values('pong', 'string'));
}
require BASEPATH.'libraries/Xmlrpc.php';
require BASEPATH.'libraries/Xmlrpcs.php';
\$server = new CI_Xmlrpcs(array(
	'functions' => array(
		'demo.ping' => array(
			'function' => 'xmlrpcs_test_serve_ping',
			'signature' => array(),
			'docstring' => 'Ping'
		)
	)
));
\$server->serve();
PHP;

		$response = $this->run_php_cgi($script);
		if ($response === FALSE)
		{
			$response = $this->run_php_cli($script);
			if ($response === FALSE)
			{
				$this->markTestSkipped('PHP CLI/CGI binary is not available.');
			}

			$this->assertSame(0, $response['exit_code'], $response['stderr']);
			$this->assertStringContains('<methodResponse>', $response['output']);
			$this->assertStringContains('<string>pong</string>', $response['output']);
			return;
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertStringContains('<methodResponse>', $response['body']);
		$this->assertStringContains('<string>pong</string>', $response['body']);
		$this->assertArrayHasKey('content-type', $response['headers']);
		$this->assertTrue(strpos($response['headers']['content-type'][0], 'text/xml') === 0);
		$this->assertArrayHasKey('content-length', $response['headers']);
		$this->assertSame((string) strlen($response['body']), $response['headers']['content-length'][0]);
	}

	// --------------------------------------------------------------------

	public function test_xmlrpcs_requires_xmlrpc_library()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function show_error(\$message, \$status_code = 500, \$heading = 'An Error Was Encountered')
{
	fwrite(STDERR, \$message."\\n");
	exit(7);
}
require BASEPATH.'libraries/Xmlrpcs.php';
PHP;

		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(7, $response['exit_code'], $response['stderr']);
		$this->assertStringContains(
			'You must load the Xmlrpc class before loading the Xmlrpcs class in order to create a server.',
			$response['stderr']
		);
	}

	// --------------------------------------------------------------------

	public function test_xmlrpcs_requires_xml_extension()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
function show_error(\$message, \$status_code = 500, \$heading = 'An Error Was Encountered')
{
	fwrite(STDERR, \$message."\\n");
	exit(8);
}
require BASEPATH.'libraries/Xmlrpcs.php';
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

	protected function _execute($server, $message)
	{
		$method = new ReflectionMethod('CI_Xmlrpcs', '_execute');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }
		return $method->invoke($server, $message);
	}

	// --------------------------------------------------------------------

	protected function _configure_multicall_errors($server)
	{
		$errors = array(
			'notstruct' => array('910', 'Expected a struct'),
			'nomethod' => array('911', 'No method name'),
			'notstring' => array('912', 'Method name must be a string'),
			'recursion' => array('913', 'Recursive system.multicall forbidden'),
			'noparams' => array('914', 'No parameters'),
			'notarray' => array('915', 'Parameters must be an array')
		);

		foreach ($errors as $name => $values)
		{
			$server->xmlrpcerr['multicall_'.$name] = $values[0];
			$server->xmlrpcstr['multicall_'.$name] = $values[1];
		}
	}

	// --------------------------------------------------------------------

	protected function _assert_multicall_error($result, $code, $message)
	{
		$this->assertInstanceOf('XML_RPC_Values', $result);
		$this->assertSame('struct', $result->kindOf());
		$this->assertSame((string) $code, (string) $result->me['struct']['faultCode']->scalarval());
		$this->assertSame($message, $result->me['struct']['faultString']->scalarval());
	}

}
