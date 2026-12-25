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

}