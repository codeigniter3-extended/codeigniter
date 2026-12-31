<?php

class Cart_test_Session {

	public $data = array();
	public $config = NULL;

	public function initialize($config = array())
	{
		$this->config = $config;
	}

	public function userdata($key)
	{
		return isset($this->data[$key]) ? $this->data[$key] : NULL;
	}

	public function set_userdata($newdata = array())
	{
		foreach ($newdata as $key => $val)
		{
			$this->data[$key] = $val;
		}

		return $this;
	}

	public function unset_userdata($key)
	{
		unset($this->data[$key]);
	}
}

class Cart_test_Loader {

	public $CI;
	public $drivers = array();

	public function __construct($ci)
	{
		$this->CI = $ci;
	}

	public function driver($driver = 'session', $params = array())
	{
		$this->drivers[] = array($driver, $params);

		if ( ! isset($this->CI->session))
		{
			$this->CI->session = new Cart_test_Session();
		}

		$this->CI->session->initialize($params);
		return $this->CI->session;
	}
}

class Cart_test extends CI_TestCase {

	protected $cart;
	protected $loader;
	protected $session;
	protected $ci;

	public function set_up()
	{
		if ( ! defined('UTF8_ENABLED'))
		{
			$this->ci_set_config('charset', 'UTF-8');
			define(
				'UTF8_ENABLED',
				defined('PREG_BAD_UTF8_ERROR')
					&& (ICONV_ENABLED === TRUE OR MB_ENABLED === TRUE)
					&& strtoupper(config_item('charset')) === 'UTF-8'
			);
		}

		$this->ci = $this->ci_instance();
		$this->loader = new Cart_test_Loader($this->ci);
		$this->session = new Cart_test_Session();
		$this->ci->load = $this->loader;
		$this->ci->session = $this->session;

		$this->cart = new CI_Cart();
	}

	// --------------------------------------------------------------------

	protected function _item($overrides = array())
	{
		return array_merge(array(
			'id' => 'sku1',
			'qty' => 2,
			'price' => 10.5,
			'name' => 'Widget'
		), $overrides);
	}

	// --------------------------------------------------------------------

	public function test_constructor_loads_session_and_initializes_empty_cart()
	{
		$this->assertSame(array('session', array()), $this->loader->drivers[0]);
		$this->assertSame(0, $this->cart->total());
		$this->assertSame(0, $this->cart->total_items());
		$this->assertSame(array(), $this->cart->contents());
		$this->assertFalse($this->cart->get_item('cart_total'));
		$this->assertFalse($this->cart->get_item('total_items'));
	}

	// --------------------------------------------------------------------

	public function test_constructor_passes_config_and_restores_session_cart()
	{
		$saved = array(
			'cart_total' => 25.0,
			'total_items' => 3,
			'row-a' => array('id' => 'a', 'qty' => 3, 'price' => 25.0 / 3, 'name' => 'A', 'rowid' => 'row-a', 'subtotal' => 25.0)
		);
		$this->session->data['cart_contents'] = $saved;

		$cart = new CI_Cart(array('product_name_safe' => FALSE));

		$this->assertSame(array('session', array('product_name_safe' => FALSE)), $this->loader->drivers[1]);
		$this->assertSame(array('product_name_safe' => FALSE), $this->session->config);
		$this->assertSame(25.0, $cart->total());
		$this->assertSame(3, $cart->total_items());
		$this->assertSame($saved['row-a'], $cart->get_item('row-a'));
	}

	// --------------------------------------------------------------------

	public function test_insert_validation_failures()
	{
		$this->assertFalse($this->cart->insert());
		$this->assertFalse($this->cart->insert(array()));
		$this->assertFalse($this->cart->insert('invalid'));

		$method = new ReflectionMethod($this->cart, '_insert');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }
		$this->assertFalse($method->invoke($this->cart, array()));

		foreach (array('id', 'qty', 'price', 'name') as $required)
		{
			$item = $this->_item();
			unset($item[$required]);
			$this->assertFalse($this->cart->insert($item));
		}

		$this->assertFalse($this->cart->insert($this->_item(array('qty' => 0))));
		$this->assertFalse($this->cart->insert($this->_item(array('qty' => '0'))));
		$this->assertFalse($this->cart->insert($this->_item(array('id' => 'bad id!'))));
		$this->assertFalse($this->cart->insert($this->_item(array('name' => '<bad>'))));

		$this->assertSame(0, $this->cart->total());
		$this->assertSame(array(), $this->cart->contents());
		$this->assertNull($this->session->userdata('cart_contents'));
	}

	// --------------------------------------------------------------------

	public function test_insert_single_item_calculates_totals_and_saves_session()
	{
		$rowid = $this->cart->insert($this->_item());

		$this->assertSame(md5('sku1'), $rowid);
		$this->assertSame(21.0, $this->cart->total());
		$this->assertSame(2.0, $this->cart->total_items());

		$item = $this->cart->get_item($rowid);
		$this->assertSame('sku1', $item['id']);
		$this->assertSame('Widget', $item['name']);
		$this->assertSame(2.0, $item['qty']);
		$this->assertSame(10.5, $item['price']);
		$this->assertSame(21.0, $item['subtotal']);

		$contents = $this->cart->contents();
		$this->assertSame(array($rowid), array_keys($contents));
		$this->assertFalse(isset($contents['total_items']));
		$this->assertFalse(isset($contents['cart_total']));

		$saved = $this->session->userdata('cart_contents');
		$this->assertSame(21.0, $saved['cart_total']);
		$this->assertSame(2.0, $saved['total_items']);
		$this->assertSame(21.0, $saved[$rowid]['subtotal']);
	}

	// --------------------------------------------------------------------

	public function test_insert_same_item_accumulates_quantity()
	{
		$rowid = $this->cart->insert($this->_item());
		$second = $this->cart->insert($this->_item(array('qty' => 3)));

		$this->assertSame($rowid, $second);
		$this->assertCount(1, $this->cart->contents());
		$item = $this->cart->get_item($rowid);
		$this->assertSame(5.0, $item['qty']);
		$this->assertSame(52.5, $this->cart->total());
		$this->assertSame(5.0, $this->cart->total_items());
	}

	// --------------------------------------------------------------------

	public function test_insert_with_options_creates_distinct_row_and_helpers()
	{
		$plain = $this->cart->insert($this->_item());
		$options = array('size' => 'L', 'color' => 'red');
		$with_options = $this->cart->insert($this->_item(array('options' => $options)));

		$this->assertNotSame($plain, $with_options);
		$this->assertSame(md5('sku1'.serialize($options)), $with_options);
		$this->assertCount(2, $this->cart->contents());
		$this->assertFalse($this->cart->has_options($plain));
		$this->assertTrue($this->cart->has_options($with_options));
		$this->assertSame(array(), $this->cart->product_options($plain));
		$this->assertSame($options, $this->cart->product_options($with_options));
		$this->assertFalse($this->cart->has_options(''));
		$this->assertSame(array(), $this->cart->product_options(''));
		$this->assertSame(42.0, $this->cart->total());
		$this->assertSame(4.0, $this->cart->total_items());
	}

	// --------------------------------------------------------------------

	public function test_insert_multiple_items_and_contents_ordering()
	{
		$first = $this->cart->insert($this->_item(array('id' => 'first', 'price' => 1, 'qty' => 1)));
		$result = $this->cart->insert(array(
			$this->_item(array('id' => 'second', 'price' => 2, 'qty' => 1)),
			$this->_item(array('id' => 'third', 'price' => 3, 'qty' => 1)),
			array('id' => 'incomplete')
		));

		$this->assertTrue($result);
		$this->assertSame(6.0, $this->cart->total());
		$this->assertSame(3.0, $this->cart->total_items());

		$keys = array_keys($this->cart->contents());
		$this->assertCount(3, $keys);
		$this->assertSame($first, $keys[0]);
		$this->assertSame(md5('second'), $keys[1]);
		$this->assertSame(md5('third'), $keys[2]);
		$this->assertSame(array_reverse($keys), array_keys($this->cart->contents(TRUE)));

		$this->assertFalse($this->cart->insert(array(
			array('id' => 'bad'),
			array('name' => 'missing id')
		)));
	}

	// --------------------------------------------------------------------

	public function test_product_name_safe_and_custom_id_rules()
	{
		$this->cart->product_name_safe = FALSE;
		$rowid = $this->cart->insert($this->_item(array('id' => 'sku1', 'name' => '<b>Bold</b>')));
		$this->assertSame(md5('sku1'), $rowid);
		$item = $this->cart->get_item($rowid);
		$this->assertSame('<b>Bold</b>', $item['name']);

		$this->cart->destroy();
		$this->cart->product_id_rules = '\w';
		$this->assertFalse($this->cart->insert($this->_item(array('id' => 'sku.1'))));
		$this->assertSame(md5('sku_1'), $this->cart->insert($this->_item(array('id' => 'sku_1'))));
	}

	// --------------------------------------------------------------------

	public function test_update_changes_quantity_and_price_and_ignores_id_and_name()
	{
		$rowid = $this->cart->insert($this->_item());

		$this->assertFalse($this->cart->update());
		$this->assertFalse($this->cart->update(array()));
		$this->assertFalse($this->cart->update(array('rowid' => 'missing', 'qty' => 1)));

		$this->assertTrue($this->cart->update(array(
			'rowid' => $rowid,
			'qty' => 5,
			'price' => 2.25,
			'id' => 'changed',
			'name' => 'Changed'
		)));

		$item = $this->cart->get_item($rowid);
		$this->assertSame(5.0, $item['qty']);
		$this->assertSame(2.25, $item['price']);
		$this->assertSame('sku1', $item['id']);
		$this->assertSame('Widget', $item['name']);
		$this->assertSame(11.25, $item['subtotal']);
		$this->assertSame(11.25, $this->cart->total());
		$this->assertSame(5.0, $this->cart->total_items());
	}

	// --------------------------------------------------------------------

	public function test_update_options_and_multiple_updates()
	{
		$one = $this->cart->insert($this->_item(array('id' => 'one', 'price' => 1, 'qty' => 1)));
		$two = $this->cart->insert($this->_item(array(
			'id' => 'two',
			'price' => 2,
			'qty' => 1,
			'options' => array('gift' => FALSE)
		)));

		$this->assertTrue($this->cart->update(array(
			array('rowid' => $one, 'qty' => 3),
			array('rowid' => $two, 'options' => array('gift' => TRUE)),
			array('rowid' => 'unknown', 'qty' => 9)
		)));

		$item = $this->cart->get_item($one);
		$this->assertSame(3.0, $item['qty']);
		$this->assertSame(array('gift' => TRUE), $this->cart->product_options($two));
		$this->assertSame(5.0, $this->cart->total());
	}

	// --------------------------------------------------------------------

	public function test_update_quantity_zero_removes_item_and_clears_empty_session()
	{
		$one = $this->cart->insert($this->_item(array('id' => 'one', 'price' => 2, 'qty' => 1)));
		$two = $this->cart->insert($this->_item(array('id' => 'two', 'price' => 3, 'qty' => 1)));

		$this->assertTrue($this->cart->update(array('rowid' => $one, 'qty' => 0)));
		$this->assertFalse($this->cart->get_item($one));
		$this->assertSame(3.0, $this->cart->total());
		$this->assertSame(1.0, $this->cart->total_items());
		$this->assertNotNull($this->session->userdata('cart_contents'));

		$this->assertTrue($this->cart->update(array('rowid' => $two, 'qty' => 0)));
		$this->assertSame(array(), $this->cart->contents());
		$this->assertSame(0, $this->cart->total());
		$this->assertSame(0, $this->cart->total_items());
		$this->assertNull($this->session->userdata('cart_contents'));
	}

	// --------------------------------------------------------------------

	public function test_remove_and_destroy()
	{
		$one = $this->cart->insert($this->_item(array('id' => 'one', 'price' => 2, 'qty' => 1)));
		$two = $this->cart->insert($this->_item(array('id' => 'two', 'price' => 3, 'qty' => 2)));

		$this->assertTrue($this->cart->remove($one));
		$this->assertFalse($this->cart->get_item($one));
		$this->assertSame(6.0, $this->cart->total());
		$this->assertSame(2.0, $this->cart->total_items());

		$this->assertTrue($this->cart->remove('does-not-exist'));
		$this->assertCount(1, $this->cart->contents());

		$this->assertTrue($this->cart->remove($two));
		$this->assertSame(array(), $this->cart->contents());
		$this->assertNull($this->session->userdata('cart_contents'));

		$three = $this->cart->insert($this->_item(array('id' => 'three', 'price' => 4, 'qty' => 1)));
		$this->assertSame(4.0, $this->cart->total());

		$this->cart->destroy();
		$this->assertSame(0, $this->cart->total());
		$this->assertSame(0, $this->cart->total_items());
		$this->assertSame(array(), $this->cart->contents());
		$this->assertFalse($this->cart->get_item($three));
		$this->assertNull($this->session->userdata('cart_contents'));
	}

	// --------------------------------------------------------------------

	public function test_format_number()
	{
		$this->assertSame('', $this->cart->format_number(''));
		$this->assertSame('0.00', $this->cart->format_number(0));
		$this->assertSame('1,234.50', $this->cart->format_number(1234.5));
		$this->assertSame('1,234.57', $this->cart->format_number('1234.567'));
		$this->assertSame('-1,234.50', $this->cart->format_number(-1234.5));
	}

	// --------------------------------------------------------------------

	public function test_constructor_handles_corrupt_session_cart_and_missing_totals()
	{
		$this->session->data['cart_contents'] = 'not-an-array';
		$cart = new CI_Cart();
		$this->assertSame(0, $cart->total());
		$this->assertSame(0, $cart->total_items());
		$this->assertSame(array(), $cart->contents());

		$row = array('id' => 'sku1', 'qty' => 1, 'price' => 2.0, 'name' => 'Widget', 'rowid' => 'row-x');
		$this->session->data['cart_contents'] = array('row-x' => $row);
		$cart = new CI_Cart();
		$this->assertSame(0, $cart->total());
		$this->assertSame(0, $cart->total_items());
		$this->assertSame($row, $cart->get_item('row-x'));
		$this->assertSame(array('row-x' => $row), $cart->contents());
	}

	// --------------------------------------------------------------------

	public function test_insert_validates_scalar_fields_and_handles_scalar_options()
	{
		foreach (array('id', 'qty', 'price', 'name') as $field)
		{
			$this->assertFalse($this->cart->insert($this->_item(array($field => array('invalid')))));
		}

		$rowid = $this->cart->insert($this->_item(array('options' => 'medium')));
		$this->assertSame(md5('sku1'), $rowid);
		$this->assertFalse($this->cart->has_options($rowid));
		$this->assertSame(array(), $this->cart->product_options($rowid));
		$item = $this->cart->get_item($rowid);
		$this->assertSame('medium', $item['options']);
	}

	// --------------------------------------------------------------------

	public function test_invalid_row_ids_are_rejected_without_errors()
	{
		$rowid = $this->cart->insert($this->_item());
		$invalid = array('invalid');

		$this->assertFalse($this->cart->get_item($invalid));
		$this->assertFalse($this->cart->has_options($invalid));
		$this->assertSame(array(), $this->cart->product_options($invalid));
		$this->assertFalse($this->cart->remove($invalid));
		$this->assertFalse($this->cart->update(array('rowid' => $invalid, 'qty' => 5)));

		$item = $this->cart->get_item($rowid);
		$this->assertSame(2.0, $item['qty']);
		$this->assertSame(21.0, $this->cart->total());
	}

	// --------------------------------------------------------------------

	public function test_update_ignores_non_array_cart_row()
	{
		$rowid = $this->cart->insert($this->_item());

		$contents = new ReflectionProperty('CI_Cart', '_cart_contents');
		if (PHP_VERSION_ID < 80100) { $contents->setAccessible(TRUE); }
		$cart = $contents->getValue($this->cart);
		$cart[$rowid] = 'corrupt';
		$contents->setValue($this->cart, $cart);

		$this->assertFalse($this->cart->update(array('rowid' => $rowid, 'qty' => 3)));
	}
}
