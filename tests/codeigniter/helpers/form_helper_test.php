<?php

class Form_helper_test extends CI_TestCase
{
	public function set_up()
	{
		$this->helper('form');
		$this->ci_set_config(array(
			'charset' => 'UTF-8',
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php',
			'enable_query_strings' => FALSE,
			'url_suffix' => '',
			'csrf_protection' => FALSE,
			'allow_get_array' => TRUE,
			'global_xss_filtering' => FALSE
		));
		$uri = new Form_helper_test_URI();
		$this->ci_instance_var('uri', $uri);
	}

	// ------------------------------------------------------------------------

	public function tear_down()
	{
		$_POST = array();
	}

	// ------------------------------------------------------------------------

	public function test_form_hidden()
	{
		$expected = <<<EOH

<input type="hidden" name="username" value="johndoe" />

EOH;

		$this->assertEquals($expected, form_hidden('username', 'johndoe'));
	}

	// ------------------------------------------------------------------------

	public function test_form_hidden_arrays()
	{
		$expected = <<<'EOH'

<input type="hidden" name="username" value="johndoe" />
<input type="hidden" name="html" value="&lt;b&gt;x&lt;/b&gt;" />
<input type="hidden" name="profile[age]" value="30" />
<input type="hidden" name="profile[]" value="five" />
<input type="hidden" name="profile[prefs][color]" value="blue" />

EOH;

		$data = array(
			'username' => 'johndoe',
			'html' => '<b>x</b>',
			'profile' => array(
				'age' => 30,
				5 => 'five',
				'prefs' => array('color' => 'blue')
			)
		);

		$this->assertSame($expected, form_hidden($data));
		$this->assertSame("\n<input type=\"hidden\" name=\"simple\" value=\"x\" />\n", form_hidden('simple', 'x'));
	}

	// ------------------------------------------------------------------------

	public function test_form_input()
	{
		$expected = <<<EOH
<input type="text" name="username" value="johndoe" id="username" maxlength="100" size="50" style="width:50%"  />

EOH;

		$data = array(
			'name'        => 'username',
			'id'          => 'username',
			'value'       => 'johndoe',
			'maxlength'   => '100',
			'size'        => '50',
			'style'       => 'width:50%',
		);

		$this->assertEquals($expected, form_input($data));
	}

	// ------------------------------------------------------------------------

	public function test_form_password()
	{
		$expected = <<<EOH
<input type="password" name="password" value=""  />

EOH;

		$this->assertEquals($expected, form_password('password'));
	}

	// ------------------------------------------------------------------------

	public function test_form_upload()
	{
		$expected = <<<EOH
<input type="file" name="attachment"  />

EOH;

		$this->assertEquals($expected, form_upload('attachment'));
	}

	// ------------------------------------------------------------------------

	public function test_form_textarea()
	{
		$expected = <<<EOH
<textarea name="notes" cols="40" rows="10" >Notes</textarea>

EOH;

		$this->assertEquals($expected, form_textarea('notes', 'Notes'));
	}

	// ------------------------------------------------------------------------

	public function test_form_textarea_array_value_and_escaping()
	{
		$expected = <<<'EOH'
<textarea name="notes" cols="30" rows="10" data-id="7" >&lt;b&gt;Hello&lt;/b&gt;</textarea>

EOH;

		$data = array(
			'name' => 'notes',
			'value' => '<b>Hello</b>',
			'cols' => '30',
			'data-id' => '7'
		);

		$this->assertSame($expected, form_textarea($data));
	}

	// ------------------------------------------------------------------------

	public function test_form_dropdown()
	{
		$expected = <<<EOH
<select name="shirts">
<option value="small">Small Shirt</option>
<option value="med">Medium Shirt</option>
<option value="large" selected="selected">Large Shirt</option>
<option value="xlarge">Extra Large Shirt</option>
</select>

EOH;

		$options = array(
			'small'		=> 'Small Shirt',
			'med'		=> 'Medium Shirt',
			'large'		=> 'Large Shirt',
			'xlarge'	=> 'Extra Large Shirt',
		);

		$this->assertEquals($expected, form_dropdown('shirts', $options, 'large'));

		$expected = <<<EOH
<select name="shirts" multiple="multiple">
<option value="small" selected="selected">Small Shirt</option>
<option value="med">Medium Shirt</option>
<option value="large" selected="selected">Large Shirt</option>
<option value="xlarge">Extra Large Shirt</option>
</select>

EOH;

		$shirts_on_sale = array('small', 'large');

		$this->assertEquals($expected, form_dropdown('shirts', $options, $shirts_on_sale));

		$options = array(
			'Swedish Cars' => array(
				'volvo'	=> 'Volvo',
				'saab'	=> 'Saab'
			),
			'German Cars' => array(
				'mercedes'	=> 'Mercedes',
				'audi'		=> 'Audi'
			)
		);

		$expected = <<<EOH
<select name="cars" multiple="multiple">
<optgroup label="Swedish Cars">
<option value="volvo" selected="selected">Volvo</option>
<option value="saab">Saab</option>
</optgroup>
<optgroup label="German Cars">
<option value="mercedes">Mercedes</option>
<option value="audi" selected="selected">Audi</option>
</optgroup>
</select>

EOH;

		$this->assertEquals($expected, form_dropdown('cars', $options, array('volvo', 'audi')));
	}

	// ------------------------------------------------------------------------

	public function test_form_dropdown_data_array_and_post_selection()
	{
		$options = array(
			'small' => 'Small Shirt',
			'med' => 'Medium Shirt',
			'large' => 'Large Shirt'
		);

		$expected = <<<'EOH'
<select name="shirts" id="shirt-select" class="pick">
<option value="small">Small Shirt</option>
<option value="med">Medium Shirt</option>
<option value="large" selected="selected">Large Shirt</option>
</select>

EOH;

		$data = array(
			'name' => 'shirts',
			'id' => 'shirt-select',
			'class' => 'pick',
			'selected' => 'large',
			'options' => $options
		);

		$this->assertSame($expected, form_dropdown($data));

		$_POST['shirts'] = 'med';
		$expected = <<<'EOH'
<select name="shirts">
<option value="small">Small Shirt</option>
<option value="med" selected="selected">Medium Shirt</option>
<option value="large">Large Shirt</option>
</select>

EOH;

		$this->assertSame($expected, form_dropdown(array('name' => 'shirts'), $options));

		$_POST['shirts'] = 'large';
		$expected = <<<'EOH'
<select name="shirts">
<option value="small">Small Shirt</option>
<option value="med">Medium Shirt</option>
<option value="large" selected="selected">Large Shirt</option>
</select>

EOH;

		$this->assertSame($expected, form_dropdown('shirts', $options));

		$options = array(
			'Empty' => array(),
			'Group' => array('a&b' => 'A & B'),
			'x&y' => 'X & Y'
		);
		$expected = <<<'EOH'
<select name="mixed">
<optgroup label="Group">
<option value="a&amp;b" selected="selected">A &amp; B</option>
</optgroup>
<option value="x&amp;y">X &amp; Y</option>
</select>

EOH;

		$this->assertSame($expected, form_dropdown('mixed', $options, array('a&b')));
	}

	// ------------------------------------------------------------------------

	public function test_form_multiselect()
	{
		$expected = <<<EOH
<select name="shirts[]"  multiple="multiple">
<option value="small">Small Shirt</option>
<option value="med" selected="selected">Medium Shirt</option>
<option value="large" selected="selected">Large Shirt</option>
<option value="xlarge">Extra Large Shirt</option>
</select>

EOH;

		$options = array(
			'small'		=> 'Small Shirt',
			'med'		=> 'Medium Shirt',
			'large'		=> 'Large Shirt',
			'xlarge'	=> 'Extra Large Shirt',
		);

		$this->assertEquals($expected, form_multiselect('shirts[]', $options, array('med', 'large')));
	}

	// ------------------------------------------------------------------------

	public function test_form_fieldset()
	{
		$expected = <<<EOH
<fieldset>
<legend>Address Information</legend>

EOH;

		$this->assertEquals($expected, form_fieldset('Address Information'));
	}

	// ------------------------------------------------------------------------

	public function test_form_fieldset_without_legend_and_attributes()
	{
		$this->assertSame("<fieldset id=\"field\" class=\"group\">\n", form_fieldset('', array('id' => 'field', 'class' => 'group')));
	}

	// ------------------------------------------------------------------------

	public function test_form_fieldset_close()
	{
		$expected = <<<EOH
</fieldset></div></div>
EOH;

		$this->assertEquals($expected, form_fieldset_close('</div></div>'));
	}

	// ------------------------------------------------------------------------

	public function test_form_checkbox()
	{
		$expected = <<<EOH
<input type="checkbox" name="newsletter" value="accept" checked="checked"  />

EOH;

		$this->assertEquals($expected, form_checkbox('newsletter', 'accept', TRUE));
	}

	// ------------------------------------------------------------------------

	public function test_form_checkbox_array_checked()
	{
		$expected = <<<'EOH'
<input type="checkbox" name="newsletter" value="accept" checked="checked" class="check"  />

EOH;

		$data = array(
			'name' => 'newsletter',
			'value' => 'accept',
			'checked' => TRUE,
			'class' => 'check'
		);
		$this->assertSame($expected, form_checkbox($data));

		$expected = <<<'EOH'
<input type="checkbox" name="news" value="yes" id="news-check"  />

EOH;

		$data = array(
			'name' => 'news',
			'value' => 'yes',
			'checked' => FALSE,
			'id' => 'news-check'
		);
		$this->assertSame($expected, form_checkbox($data));
	}

	// ------------------------------------------------------------------------

	public function test_form_radio()
	{
		$expected = <<<EOH
<input type="radio" name="newsletter" value="accept" checked="checked"  />

EOH;

		$this->assertEquals($expected, form_radio('newsletter', 'accept', TRUE));
	}

	// ------------------------------------------------------------------------

	public function test_form_submit()
	{
		$expected = <<<EOH
<input type="submit" name="mysubmit" value="Submit Post!"  />

EOH;

		$this->assertEquals($expected, form_submit('mysubmit', 'Submit Post!'));
	}

	// ------------------------------------------------------------------------

	public function test_form_label()
	{
		$expected = <<<EOH
<label for="username">What is your Name</label>
EOH;

		$this->assertEquals($expected, form_label('What is your Name', 'username'));
	}

	// ------------------------------------------------------------------------

	public function test_form_label_without_id_and_with_attributes()
	{
		$this->assertSame('<label>Plain</label>', form_label('Plain'));
		$this->assertSame('<label class="label">Name</label>', form_label('Name', '', array('class' => 'label')));
	}

	// ------------------------------------------------------------------------

	public function test_form_reset()
	{
		$expected = <<<EOH
<input type="reset" name="myreset" value="Reset"  />

EOH;

		$this->assertEquals($expected, form_reset('myreset', 'Reset'));
	}

	// ------------------------------------------------------------------------

	public function test_form_button()
	{
		$expected = <<<EOH
<button name="name" type="button" >content</button>

EOH;

		$this->assertEquals($expected, form_button('name', 'content'));
	}

	// ------------------------------------------------------------------------

	public function test_form_button_array_content()
	{
		$expected = <<<'EOH'
<button name="save" type="submit" class="btn" >Save <b>now</b></button>

EOH;

		$data = array(
			'name' => 'save',
			'type' => 'submit',
			'content' => 'Save <b>now</b>',
			'class' => 'btn'
		);

		$this->assertSame($expected, form_button($data));
	}

	// ------------------------------------------------------------------------

	public function test_form_close()
	{
		$expected = <<<EOH
</form></div></div>
EOH;

		$this->assertEquals($expected, form_close('</div></div>'));
	}

	// ------------------------------------------------------------------------

	public function test_form_prep()
	{
		$this->assertEquals(
			'Here is a string containing &quot;quoted&quot; text.',
			form_prep('Here is a string containing "quoted" text.')
		);

		$this->assertEquals(
			'Here is a string containing a &lt;tag&gt;.',
			form_prep('Here is a string containing a <tag>.', TRUE)
		);
	}

	// ------------------------------------------------------------------------

	public function test_form_open()
	{
		$this->assertSame(
			'<form action="http://example.com/index.php/news/create" method="post" accept-charset="utf-8">'."\n",
			form_open('news/create')
		);

		$this->assertSame(
			'<form action="http://example.com/index.php/controller/method" method="post" accept-charset="utf-8">'."\n",
			form_open()
		);

		$this->assertSame(
			'<form action="http://example.com/index.php/news/create" class="form" method="post" accept-charset="utf-8">'."\n",
			form_open('news/create', array('class' => 'form'))
		);

		$this->assertSame(
			'<form action="http://example.com/index.php/news/create" method="get" class="form" accept-charset="utf-8">'."\n",
			form_open('news/create', 'method="get" class="form"')
		);

		$this->assertSame(
			'<form action="http://external.example.com/form" method="post" accept-charset="utf-8">'."\n",
			form_open('http://external.example.com/form')
		);

		$this->assertSame(
			'<form action="http://example.com/index.php/news/create" method="post" accept-charset="utf-8">'."\n"
			.'<input type="hidden" name="foo" value="bar" />'."\n"
			.'<input type="hidden" name="html" value="&lt;b&gt;x&lt;/b&gt;" />'."\n",
			form_open('news/create', array(), array('foo' => 'bar', 'html' => '<b>x</b>'))
		);
	}

	// ------------------------------------------------------------------------

	public function test_form_open_with_null_charset_config()
	{
		$this->ci_set_config('charset', NULL);

		$form = $this->ci_call_without_php_errors(function ()
		{
			return form_open('news/create');
		});

		$this->assertSame(
			'<form action="http://example.com/index.php/news/create" method="post" accept-charset="">'."\n",
			$form
		);
	}

	// ------------------------------------------------------------------------

	public function test_form_open_multipart()
	{
		$this->assertSame(
			'<form action="http://example.com/index.php/upload" class="upload" enctype="multipart/form-data" method="post" accept-charset="utf-8">'."\n",
			form_open_multipart('upload', array('class' => 'upload'))
		);

		$this->assertSame(
			'<form action="http://example.com/index.php/upload" class="upload" enctype="multipart/form-data" method="post" accept-charset="utf-8">'."\n",
			form_open_multipart('upload', 'class="upload"')
		);
	}

	// ------------------------------------------------------------------------

	public function test_form_open_with_csrf()
	{
		$this->ci_set_config('csrf_protection', TRUE);
		$security = new Form_helper_test_Security();
		$this->ci_instance_var('security', $security);

		$this->assertSame(
			'<form action="http://example.com/index.php/news/create" method="post" accept-charset="utf-8">'."\n"
			.'<input type="hidden" name="token_check" value="yes" />'."\n"
			.'<input type="hidden" name="csrf_test_name" value="csrf_test_value" />'."\n",
			form_open('news/create', array(), array('token_check' => 'yes'))
		);

		$this->assertSame(
			'<form action="http://external.example.com/form" method="post" accept-charset="utf-8">'."\n",
			form_open('http://external.example.com/form')
		);

		$this->assertSame(
			'<form action="http://example.com/index.php/news/create" method="get" accept-charset="utf-8">'."\n",
			form_open('news/create', 'method="get"')
		);

		$this->ci_instance_var('security', new Form_helper_test_Fallback_Security());
		$form = form_open('news/create');
		$this->assertStringContains('<input type="hidden" name="csrf_test_name" value="csrf_test_value" />', $form);
	}

	// ------------------------------------------------------------------------

	public function test_set_value_without_validation()
	{
		$input = new Mock_Core_Input(new Mock_Core_Security(), new Mock_Core_Utf8());
		$this->ci_instance_var('input', $input);

		$this->assertSame('default', set_value('missing', 'default'));

		$_POST['title'] = '<b>Hello</b>';
		$this->assertSame('&lt;b&gt;Hello&lt;/b&gt;', set_value('title'));
		$this->assertSame('<b>Hello</b>', set_value('title', '', FALSE));
	}

	// ------------------------------------------------------------------------

	public function test_set_select_without_validation()
	{
		$input = new Mock_Core_Input(new Mock_Core_Security(), new Mock_Core_Utf8());
		$this->ci_instance_var('input', $input);
		$_SERVER['REQUEST_METHOD'] = 'POST';

		$_POST = array();
		$this->assertSame('', set_select('color', 'red'));
		$this->assertSame(' selected="selected"', set_select('color', 'red', TRUE));

		$_POST['color'] = 'blue';
		$this->assertSame('', set_select('color', 'red'));
		$this->assertSame(' selected="selected"', set_select('color', 'blue'));

		$_POST['colors'] = array('red', 'green');
		$this->assertSame(' selected="selected"', set_select('colors', 'green'));
		$this->assertSame('', set_select('colors', 'blue'));
	}

	// ------------------------------------------------------------------------

	public function test_set_checkbox_and_radio_without_validation()
	{
		$input = new Mock_Core_Input(new Mock_Core_Security(), new Mock_Core_Utf8());
		$this->ci_instance_var('input', $input);

		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST = array();
		$this->assertSame('', set_checkbox('agree', 'yes'));
		$this->assertSame('', set_checkbox('agree', 'yes', TRUE));

		$_POST['agree'] = 'yes';
		$this->assertSame(' checked="checked"', set_checkbox('agree', 'yes'));
		$this->assertSame('', set_checkbox('agree', 'no'));

		$_POST['options'] = array('yes', 'maybe');
		$this->assertSame(' checked="checked"', set_checkbox('options', 'maybe'));
		$this->assertSame(' checked="checked"', set_radio('options', 'yes'));
		$this->assertSame('', set_radio('options', 'no'));

		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_POST = array();
		$this->assertSame(' checked="checked"', set_checkbox('agree', 'yes', TRUE));
		$this->assertSame('', set_checkbox('agree', 'yes'));
		$this->assertSame(' checked="checked"', set_radio('agree', 'yes', TRUE));
		$this->assertSame('', set_radio('agree', 'yes'));
	}

	// ------------------------------------------------------------------------

	public function test_form_error_and_validation_errors()
	{
		$loader = new Form_helper_test_Loader(FALSE);
		$this->ci_instance_var('load', $loader);

		$this->assertFalse(_get_validation_object());
		$this->assertSame('', form_error('title'));
		$this->assertSame('', validation_errors());

		$loader = new Form_helper_test_Loader('form_validation');
		$this->ci_instance_var('load', $loader);
		$this->assertFalse(_get_validation_object());

		$validation = new Form_helper_test_Validation();
		$this->ci_instance_var('form_validation', $validation);

		$this->assertSame($validation, _get_validation_object());
		$this->assertSame('Error:title', form_error('title'));
		$this->assertSame('<p>Error:title</p>', form_error('title', '<p>', '</p>'));
		$this->assertSame('All errors', validation_errors());
		$this->assertSame('<div>All errors</div>', validation_errors('<div>', '</div>'));
	}

	// ------------------------------------------------------------------------

	public function test_set_value_select_checkbox_radio_with_validation()
	{
		$input = new Mock_Core_Input(new Mock_Core_Security(), new Mock_Core_Utf8());
		$this->ci_instance_var('input', $input);
		$validation = new Form_helper_test_Validation();
		$this->ci_instance_var('form_validation', $validation);

		$this->assertSame('&lt;title&gt;:default', set_value('title', 'default'));
		$this->assertSame('<title>:default', set_value('title', 'default', FALSE));

		$_POST['other'] = '<posted>';
		$this->assertSame('&lt;posted&gt;', set_value('other', 'fallback'));
		$this->assertSame('<posted>', set_value('other', 'fallback', FALSE));
		$this->assertSame(' selected="selected"', set_select('other', '<posted>'));

		$this->assertSame(' SELECT|title|a|1', set_select('title', 'a', TRUE));
		$this->assertSame(' CHECKBOX|title|b|0', set_checkbox('title', 'b'));
		$this->assertSame(' RADIO|title|c|1', set_radio('title', 'c', TRUE));

		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['other'] = 'yes';
		$this->assertSame(' checked="checked"', set_checkbox('other', 'yes'));
		$this->assertSame(' checked="checked"', set_radio('other', 'yes'));

		$_POST['multi'] = array('one', 'two');
		$this->assertSame('', set_checkbox('multi', 'three'));
		$this->assertSame('', set_radio('multi', 'three'));
	}

	// ------------------------------------------------------------------------

	public function test_attribute_helpers()
	{
		$this->assertSame('', _attributes_to_string(array()));
		$this->assertSame(' class="foo" id="bar"', _attributes_to_string(array('class' => 'foo', 'id' => 'bar')));
		$this->assertSame(' class="foo"', _attributes_to_string('class="foo"'));
		$this->assertFalse(_attributes_to_string(123));

		$atts = new stdClass();
		$atts->class = 'foo';
		$atts->id = 'bar';
		$this->assertSame(' class="foo" id="bar"', _attributes_to_string($atts));

		$this->assertSame(
			'name="foo" value="bar" extra="x" ',
			_parse_form_attributes(array('value' => 'bar', 'extra' => 'x'), array('name' => 'foo'))
		);
		$this->assertSame(
			'value="a&quot;b" ',
			_parse_form_attributes(array('value' => 'a"b'), array())
		);
		$this->assertSame(
			'id="x" ',
			_parse_form_attributes(array('name' => '', 'id' => 'x'), array('name' => ''))
		);
		$this->assertSame(
			'id="x" ',
			$this->ci_call_without_php_errors(function ()
			{
				return _parse_form_attributes(array('id' => 'x'), array('name' => NULL));
			})
		);
		$this->assertSame(
			'name="0" id="x" ',
			$this->ci_call_without_php_errors(function ()
			{
				return _parse_form_attributes(array('id' => 'x'), array('name' => 0));
			})
		);
		$this->assertSame(
			'id="x" ',
			$this->ci_call_without_php_errors(function ()
			{
				return _parse_form_attributes(array('id' => 'x'), array('name' => FALSE));
			})
		);
	}

}

class Form_helper_test_URI {

	public $uri_string = 'controller/method';

	public function uri_string()
	{
		return $this->uri_string;
	}
}

class Form_helper_test_Loader {

	protected $loaded;

	public function __construct($loaded)
	{
		$this->loaded = $loaded;
	}

	public function is_loaded($class)
	{
		return $this->loaded;
	}
}

class Form_helper_test_Validation {

	public function error($field, $prefix = '', $suffix = '')
	{
		return $prefix.'Error:'.$field.$suffix;
	}

	public function error_string($prefix = '', $suffix = '')
	{
		return $prefix.'All errors'.$suffix;
	}

	public function has_rule($field)
	{
		return $field === 'title';
	}

	public function set_value($field, $default = '')
	{
		return '<'.$field.'>:'.$default;
	}

	public function set_select($field, $value = '', $default = FALSE)
	{
		return ' SELECT|'.$field.'|'.$value.'|'.($default ? '1' : '0');
	}

	public function set_checkbox($field, $value = '', $default = FALSE)
	{
		return ' CHECKBOX|'.$field.'|'.$value.'|'.($default ? '1' : '0');
	}

	public function set_radio($field, $value = '', $default = FALSE)
	{
		return ' RADIO|'.$field.'|'.$value.'|'.($default ? '1' : '0');
	}
}

class Form_helper_test_Security {

	public function get_random_bytes($length)
	{
		return "\0";
	}

	public function get_csrf_token_name()
	{
		return 'csrf_test_name';
	}

	public function get_csrf_hash()
	{
		return 'csrf_test_value';
	}
}

class Form_helper_test_Fallback_Security {

	public function get_random_bytes($length)
	{
		return FALSE;
	}

	public function get_csrf_token_name()
	{
		return 'csrf_test_name';
	}

	public function get_csrf_hash()
	{
		return 'csrf_test_value';
	}
}
