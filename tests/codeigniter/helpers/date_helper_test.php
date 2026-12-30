<?php

class Date_helper_test extends CI_TestCase {

	protected $time;

	public function set_up()
	{
		$this->helper('date');
		$this->time = time();
	}

	// ------------------------------------------------------------------------

	public function test_nice_date()
	{
		$this->assertEquals('2016-11-01', nice_date('201611',   'Y-m-d'));
		$this->assertEquals('2016-11-23', nice_date('20161123', 'Y-m-d'));
	}

	// ------------------------------------------------------------------------

	public function test_now_local()
	{
		/*

		// This stub job, is simply to cater $config['time_reference']
		$config = $this->getMockBuilder('CI_Config')->getMock();
		$config->expects($this->any())
			   ->method('item')
			   ->will($this->returnValue('local'));

		// Add the stub to our test instance
		$this->ci_instance_var('config', $config);

		*/

		$this->ci_set_config('time_reference', 'local');

		$this->assertEquals(time(), now());
	}

	// ------------------------------------------------------------------------

	public function test_now_utc()
	{
		/*

		// This stub job, is simply to cater $config['time_reference']
		$config = $this->getMockBuilder('CI_Config')->getMock();
		$config->expects($this->any())
			   ->method('item')
			   ->will($this->returnValue('UTC'));

		// Add the stub to our stdClass
		$this->ci_instance_var('config', $config);

		*/

		$this->assertEquals(
			mktime(gmdate('G'), gmdate('i'), gmdate('s'), gmdate('n'), gmdate('j'), gmdate('Y')),
			now('UTC')
		);
	}

	// ------------------------------------------------------------------------

	public function test_mdate()
	{
		$this->assertEquals(
			date('Y-m-d - h:i a', $this->time),
			mdate('%Y-%m-%d - %h:%i %a', $this->time)
		);
	}

	// ------------------------------------------------------------------------

	public function test_standard_date_rfc822()
	{
		$this->assertEquals(
			date(DATE_RFC822, $this->time),
			standard_date('DATE_RFC822', $this->time)
		);
	}

	// ------------------------------------------------------------------------

	public function test_standard_date_atom()
	{
		$this->assertEquals(
			date(DATE_ATOM, $this->time),
			standard_date('DATE_ATOM', $this->time)
		);
	}

	// ------------------------------------------------------------------------

	public function test_standard_date_cookie()
	{
		$this->assertEquals(
			date(DATE_COOKIE, $this->time),
			standard_date('DATE_COOKIE', $this->time)
		);
	}

	// ------------------------------------------------------------------------

	public function test_standard_date_iso8601()
	{
		$this->assertEquals(
			date(DATE_ISO8601, $this->time),
			standard_date('DATE_ISO8601', $this->time)
		);
	}

	// ------------------------------------------------------------------------

	public function test_standard_date_rfc850()
	{
		$this->assertEquals(
			date(DATE_RFC850, $this->time),
			standard_date('DATE_RFC850', $this->time)
		);
	}

	// ------------------------------------------------------------------------

	public function test_standard_date_rfc1036()
	{
		$this->assertEquals(
			date(DATE_RFC1036, $this->time),
			standard_date('DATE_RFC1036', $this->time)
		);
	}

	// ------------------------------------------------------------------------

	public function test_standard_date_rfc1123()
	{
		$this->assertEquals(
			date(DATE_RFC1123, $this->time),
			standard_date('DATE_RFC1123', $this->time)
		);
	}

	// ------------------------------------------------------------------------

	public function test_standard_date_rfc2822()
	{
		$this->assertEquals(
			date(DATE_RFC2822, $this->time),
			standard_date('DATE_RFC2822', $this->time)
		);
	}

	// ------------------------------------------------------------------------

	public function test_standard_date_rss()
	{
		$this->assertEquals(
			date(DATE_RSS, $this->time),
			standard_date('DATE_RSS', $this->time)
		);
	}

	// ------------------------------------------------------------------------

	public function test_standard_date_w3c()
	{
		$this->assertEquals(
			date(DATE_W3C, $this->time),
			standard_date('DATE_W3C', $this->time)
		);
	}

	// ------------------------------------------------------------------------

	public function test_timespan()
	{
		$this->_load_date_lang();

		$this->assertEquals('1 Second', timespan(time(), time()+1));
		$this->assertEquals('1 Minute', timespan(time(), time()+60));
		$this->assertEquals('1 Hour', timespan(time(), time()+3600));
		$this->assertEquals('2 Hours', timespan(time(), time()+7200));
	}

	// ------------------------------------------------------------------------

	public function test_days_in_month()
	{
		$this->assertEquals(30, days_in_month(06, 2005));
		$this->assertEquals(28, days_in_month(02, 2011));
		$this->assertEquals(29, days_in_month(02, 2012));
	}

	// ------------------------------------------------------------------------

	public function test_local_to_gmt()
	{
		$this->assertEquals(
			mktime(
				gmdate('G', $this->time), gmdate('i', $this->time), gmdate('s', $this->time),
				gmdate('n', $this->time), gmdate('j', $this->time), gmdate('Y', $this->time)
			),
			local_to_gmt($this->time)
		);
	}

	// ------------------------------------------------------------------------

	public function test_gmt_to_local()
	{
		$this->assertEquals(1140128493, gmt_to_local('1140153693', 'UM8', TRUE));
		$this->ci_set_config('time_reference', 'local');
		$before = time();
		$result = gmt_to_local();
		$after = time();
		$this->assertTrue($result >= $before && $result <= $after);
	}

	// ------------------------------------------------------------------------

	public function test_mysql_to_unix()
	{
		$this->assertEquals($this->time, mysql_to_unix(date('Y-m-d H:i:s', $this->time)));
	}

	// ------------------------------------------------------------------------

	public function test_unix_to_human()
	{
		$this->assertEquals(date('Y-m-d h:i A', $this->time), unix_to_human($this->time));
		$this->assertEquals(date('Y-m-d h:i:s A', $this->time), unix_to_human($this->time, TRUE, 'us'));
		$this->assertEquals(date('Y-m-d H:i:s', $this->time), unix_to_human($this->time, TRUE, 'eu'));
		$this->assertSame(date('Y-m-d h:i A', 0), unix_to_human(0));
	}

	// ------------------------------------------------------------------------

	public function test_unix_to_human_empty_and_null_use_current_time()
	{
		$before = time();
		$default = $this->ci_call_without_php_errors(function ()
		{
			return unix_to_human();
		});
		$empty = $this->ci_call_without_php_errors(function ()
		{
			return unix_to_human('');
		});
		$null = $this->ci_call_without_php_errors(function ()
		{
			return unix_to_human(NULL);
		});
		$after = time();
		$valid = array(date('Y-m-d h:i A', $before), date('Y-m-d h:i A', $after));

		$this->assertTrue(in_array($default, $valid, TRUE), $default);
		$this->assertTrue(in_array($empty, $valid, TRUE), $empty);
		$this->assertTrue(in_array($null, $valid, TRUE), $null);
	}

	// ------------------------------------------------------------------------

	public function test_human_to_unix()
	{
		$date = '2000-12-31 10:00:00 PM';
		$this->assertEquals(strtotime($date), human_to_unix($date));
		$this->assertFalse(human_to_unix());
	}

	// ------------------------------------------------------------------------

	public function test_timezones()
	{
		$zones = array(
			'UM12'		=> -12,
			'UM11'		=> -11,
			'UM10'		=> -10,
			'UM95'		=> -9.5,
			'UM9'		=> -9,
			'UM8'		=> -8,
			'UM7'		=> -7,
			'UM6'		=> -6,
			'UM5'		=> -5,
			'UM45'		=> -4.5,
			'UM4'		=> -4,
			'UM35'		=> -3.5,
			'UM3'		=> -3,
			'UM2'		=> -2,
			'UM1'		=> -1,
			'UTC'		=> 0,
			'UP1'		=> +1,
			'UP2'		=> +2,
			'UP3'		=> +3,
			'UP35'		=> +3.5,
			'UP4'		=> +4,
			'UP45'		=> +4.5,
			'UP5'		=> +5,
			'UP55'		=> +5.5,
			'UP575'		=> +5.75,
			'UP6'		=> +6,
			'UP65'		=> +6.5,
			'UP7'		=> +7,
			'UP8'		=> +8,
			'UP875'		=> +8.75,
			'UP9'		=> +9,
			'UP95'		=> +9.5,
			'UP10'		=> +10,
			'UP105'		=> +10.5,
			'UP11'		=> +11,
			'UP115'		=> +11.5,
			'UP12'		=> +12,
			'UP1275'	=> +12.75,
			'UP13'		=> +13,
			'UP14'		=> +14
		);

		foreach ($zones AS $test => $expected)
		{
			$this->assertEquals($expected, timezones($test));
		}

		$this->assertArrayHasKey('UP3', timezones());
		$this->assertEquals(0, timezones('non_existent'));
	}

	// ------------------------------------------------------------------------

	public function test_date_range()
	{
		$dates = array(
			'29-01-2012', '30-01-2012', '31-01-2012',
			'01-02-2012', '02-02-2012', '03-02-2012',
			'04-02-2012', '05-02-2012', '06-02-2012',
			'07-02-2012', '08-02-2012', '09-02-2012',
			'10-02-2012', '11-02-2012', '12-02-2012',
			'13-02-2012', '14-02-2012', '15-02-2012',
			'16-02-2012', '17-02-2012', '18-02-2012',
			'19-02-2012', '20-02-2012', '21-02-2012',
			'22-02-2012', '23-02-2012', '24-02-2012',
			'25-02-2012', '26-02-2012', '27-02-2012',
			'28-02-2012', '29-02-2012', '01-03-2012'
		);

		$this->assertEquals($dates, date_range(mktime(12, 0, 0, 1, 29, 2012), mktime(12, 0, 0, 3, 1, 2012), TRUE, 'd-m-Y'));
		array_pop($dates);
		$this->assertEquals($dates, date_range(mktime(12, 0, 0, 1, 29, 2012), 31, FALSE, 'd-m-Y'));
	}

	// ------------------------------------------------------------------------

	public function test_timezone_menu()
	{
		$lang = new Date_helper_test_Lang();
		$this->ci_instance_var('lang', $lang);

		$menu = timezone_menu('GMT', 'timezone', 'tz', array('id' => 'tz-menu'));

		$this->assertTrue(is_string($menu));
		$this->assertStringContains('<select name="tz" class="timezone" id="tz-menu">', $menu);
		$this->assertStringContains('<option value="UTC" selected="selected">TZ:UTC</option>', $menu);
		$this->assertStringContains('<option value="UP7">TZ:UP7</option>', $menu);
		$this->assertStringContains('</select>', $menu);
		$this->assertSame(count(timezones()), substr_count($menu, '<option '));
		$this->assertSame(1, substr_count($menu, 'selected="selected"'));
		$this->assertSame(array('date'), $lang->loaded);

		$default = timezone_menu();
		$this->assertStringContains('<select name="timezones">', $default);
		$this->assertStringContains('<option value="UTC" selected="selected">TZ:UTC</option>', $default);
	}

	// ------------------------------------------------------------------------

	public function test_now_with_explicit_timezone()
	{
		$current = time();
		$now = now('Asia/Jakarta');
		$zone = new DateTimeZone('Asia/Jakarta');
		$expected = $current + $zone->getOffset(new DateTime('@'.$current)) - date('Z', $current);

		$this->assertTrue(is_int($now));
		$this->assertLessThanOrEqual(2, abs($expected - $now));
	}

	// ------------------------------------------------------------------------

	public function test_mdate_and_standard_date_edge_cases()
	{
		$this->ci_set_config('time_reference', 'local');

		$this->assertSame('', mdate(''));
		$this->assertSame(1, preg_match('/^\d{4}$/', mdate('%Y')));
		$this->assertFalse(standard_date('NOT_A_DATE', $this->time));
		$this->assertFalse(standard_date('RFC822', $this->time));
		$default = standard_date();
		$this->assertSame(
			1,
			preg_match('/^[A-Z][a-z]{2}, \d{2} [A-Z][a-z]{2} \d{2} \d{2}:\d{2}:\d{2} [+\-]\d{4}$/', $default),
			$default
		);
	}

	// ------------------------------------------------------------------------

	public function test_timespan_larger_units_and_unit_limit()
	{
		$this->_load_date_lang();

		$start = 1000000000;
		$end = $start + 31557600 * 2 + 2629743 * 3 + 604800 * 2 + 86400 * 4 + 3600 * 5 + 60 * 6 + 7;

		$this->assertSame(
			'2 Years, 3 Months, 2 Weeks, 4 Days, 5 Hours, 6 Minutes',
			timespan($start, $end, 10)
		);
		$this->assertSame('2 Years, 3 Months', timespan($start, $end, 2));
		$this->assertSame('1 Week', timespan($start, $start + 604800 + 1));
		$this->assertSame('1 Day', timespan($start, $start + 86400 + 1));
	}

	// ------------------------------------------------------------------------

	public function test_days_in_month_invalid_and_pre_epoch_years()
	{
		$this->assertSame(0, days_in_month(0, 2020));
		$this->assertSame(0, days_in_month(13, 2020));

		$expected = (int) date('t', mktime(12, 0, 0, 2, 1, (int) date('Y')));
		$this->assertSame($expected, days_in_month(2, '20'));

		$this->assertSame(29, days_in_month(2, 1960));
		$this->assertSame(28, days_in_month(2, 1900));
		$this->assertSame(30, days_in_month(4, 1960));
	}

	// ------------------------------------------------------------------------

	public function test_local_to_gmt_defaults_to_current_time()
	{
		$time = time();
		$result = local_to_gmt();
		$this->assertTrue(
			$result === local_to_gmt($time)
			OR $result === local_to_gmt($time + 1)
		);
	}

	// ------------------------------------------------------------------------

	public function test_human_to_unix_invalid_and_midnight_noon()
	{
		$this->assertFalse(human_to_unix('not a date'));

		$this->assertSame(
			strtotime('2000-12-31 10:00:00'),
			human_to_unix('2000-12-31 10:00')
		);
		$this->assertSame(
			strtotime('2000-12-31 00:00:00'),
			human_to_unix('2000-12-31 12:00 AM')
		);
		$this->assertSame(
			strtotime('2000-12-31 12:00:00'),
			human_to_unix('2000-12-31 12:00 PM')
		);
	}

	// ------------------------------------------------------------------------

	public function test_nice_date_edge_cases()
	{
		$this->assertSame('Unknown', nice_date());
		$this->assertSame('2016-11-01', nice_date('112016', 'Y-m-d'));
		$this->assertSame('2016-11-23', nice_date('11-23-2016', 'Y-m-d'));
		$this->assertSame('Invalid Date', nice_date('not a date', 'Y-m-d'));
		$this->assertSame(
			date('Y-m-d', strtotime('November 23, 2016')),
			nice_date('November 23, 2016', 'Y-m-d')
		);
		$this->assertSame(1, preg_match('/^\d+$/', nice_date('201611')));
	}

	// ------------------------------------------------------------------------

	public function test_date_range_edge_cases()
	{
		$this->assertFalse(date_range());
		$this->assertFalse(date_range('not-a-date', '2012-01-03', TRUE, 'Y-m-d'));
		$this->assertFalse(date_range('2012-01-03', '2012-01-01', TRUE, 'Y-m-d'));

		$same = mktime(12, 0, 0, 1, 1, 2012);
		$this->assertFalse(date_range($same, $same, TRUE, ''));
		$this->assertSame(array('2012-01-01'), date_range($same, $same, TRUE, 'Y-m-d'));
		$this->assertSame(
			array('2012-01-01', '2012-01-02'),
			date_range('2012-01-01', '2012-01-02', TRUE, 'Y-m-d')
		);
		$this->assertSame(
			array('2012-01-01'),
			date_range('2012-01-01', 0, FALSE, 'Y-m-d')
		);
		$this->assertSame(
			array('2012-01-01'),
			date_range('2012-01-01', '0', FALSE, 'Y-m-d')
		);
		$this->assertFalse(date_range('2012-01-01', -1, FALSE, 'Y-m-d'));
		$this->assertSame(
			array('1970-01-01'),
			date_range(0, 0, TRUE, 'Y-m-d')
		);
	}

	// ------------------------------------------------------------------------

	public function test_null_date_helper_inputs_without_php_errors()
	{
		$time = $this->time;
		$mdate = $this->ci_call_without_php_errors(function () use ($time)
		{
			return mdate(NULL, $time);
		});
		$standard = $this->ci_call_without_php_errors(function () use ($time)
		{
			return standard_date(NULL, $time);
		});
		$mysql_null = $this->ci_call_without_php_errors(function ()
		{
			return mysql_to_unix(NULL);
		});
		$mysql_value = $this->ci_call_without_php_errors(function ()
		{
			return mysql_to_unix('2020-01-02 03:04:05');
		});
		$human_null = $this->ci_call_without_php_errors(function ()
		{
			return human_to_unix(NULL);
		});
		$human_value = $this->ci_call_without_php_errors(function ()
		{
			return human_to_unix('2020-01-02 03:04:05');
		});

		$this->assertSame('', $mdate);
		$this->assertFalse($standard);
		$this->assertTrue(is_int($mysql_null));
		$this->assertSame(mktime(3, 4, 5, 1, 2, 2020), $mysql_value);
		$this->assertFalse($human_null);
		$this->assertSame(mktime(3, 4, 5, 1, 2, 2020), $human_value);
	}

	// ------------------------------------------------------------------------

	public function test_scalar_date_helper_inputs_without_php_errors()
	{
		$time = $this->time;
		$result = $this->ci_call_without_php_errors(function () use ($time)
		{
			return array(
				'mdate_zero' => mdate(0, $time),
				'mdate_false' => mdate(FALSE, $time),
				'standard_int' => standard_date(123, $time),
				'standard_null_format' => standard_date('DATE_RFC822', $time),
				'mysql_int' => mysql_to_unix(20200102030405),
				'mysql_zero' => mysql_to_unix(0),
				'human_int' => human_to_unix(123),
				'human_true' => human_to_unix(TRUE),
				'human_false' => human_to_unix(FALSE)
			);
		});

		$this->assertSame('0', $result['mdate_zero']);
		$this->assertSame('', $result['mdate_false']);
		$this->assertFalse($result['standard_int']);
		$this->assertSame(date(DATE_RFC822, $time), $result['standard_null_format']);
		$this->assertSame(mktime(3, 4, 5, 1, 2, 2020), $result['mysql_int']);
		$this->assertTrue(is_int($result['mysql_zero']));
		$this->assertFalse($result['human_int']);
		$this->assertFalse($result['human_true']);
		$this->assertFalse($result['human_false']);
	}

	// ------------------------------------------------------------------------

	protected function _load_date_lang()
	{
		$this->ci_vfs_clone('system/language/english/date_lang.php');

		$loader_cls = $this->ci_core_class('load');
		$this->ci_instance_var('load', new $loader_cls);

		$lang_cls = $this->ci_core_class('lang');
		$this->ci_instance_var('lang', new $lang_cls);
	}
}

class Date_helper_test_Lang {

	public $loaded = array();

	public function load($file)
	{
		$this->loaded[] = $file;
		return $this;
	}

	public function line($line)
	{
		return 'TZ:'.$line;
	}
}
