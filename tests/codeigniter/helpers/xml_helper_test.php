<?php

class Xml_helper_test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('xml');
	}

	public function test_xml_convert()
	{
		$this->assertEquals('&lt;tag&gt;my &amp; test &#45; &lt;/tag&gt;', xml_convert('<tag>my & test - </tag>'));
		$this->assertSame('&nbsp; &lt;tag&gt; &copy;', xml_convert('&nbsp; <tag> &copy;', TRUE));
		$this->assertSame('&#38; &#60;', xml_convert('&#38; &#60;', TRUE));
	}

	public function test_xml_convert_null_without_php_errors()
	{
		$result = $this->ci_call_without_php_errors(function ()
		{
			return xml_convert(NULL);
		});

		$this->assertSame('', $result);
	}

	public function test_xml_convert_scalar_inputs_without_php_errors()
	{
		$result = $this->ci_call_without_php_errors(function ()
		{
			return array(
				xml_convert(123),
				xml_convert(0),
				xml_convert(1.5),
				xml_convert(FALSE),
				xml_convert(TRUE)
			);
		});

		$this->assertSame(array('123', '0', '1.5', '', '1'), $result);
	}

}