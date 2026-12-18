<?php

class Xmlrpc_test extends CI_TestCase {

	public function set_up()
	{
		require_once(SYSTEM_PATH.'libraries/Xmlrpc.php');
		require_once(SYSTEM_PATH.'libraries/Xmlrpcs.php');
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
}
