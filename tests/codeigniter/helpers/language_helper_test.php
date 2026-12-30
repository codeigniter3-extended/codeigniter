<?php

class Language_helper_test extends CI_TestCase {

	public function test_lang()
	{
		$this->helper('language');
		$lang = $this->getMockBuilder('CI_Lang')->setMethods(array('line'))->getMock();
		$lang->expects($this->any())->method('line')->will($this->returnValue(FALSE));
		$this->ci_instance_var('lang', $lang);

		$this->assertFalse(lang(1));
		$this->assertEquals('<label for="foo" class="bar"></label>', lang(1, 'foo', array('class' => 'bar')));
	}

	// --------------------------------------------------------------------

	public function test_lang_escapes_label_for_attribute()
	{
		$this->ci_set_config('charset', 'UTF-8');
		$this->helper('language');
		$lang = $this->getMockBuilder('CI_Lang')->setMethods(array('line'))->getMock();
		$lang->expects($this->any())->method('line')->will($this->returnValue('Name'));
		$this->ci_instance_var('lang', $lang);

		$xss = 'name"><script>alert(1)</script>';
		$this->assertSame(
			'<label for="name&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;">Name</label>',
			lang('form_name', $xss)
		);
	}

}
