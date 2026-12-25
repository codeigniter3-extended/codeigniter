<?php

class Calendar_test extends CI_TestCase {

	protected $calendar;

	public function set_up()
	{
		require_once SYSTEM_PATH.'helpers/date_helper.php';

		// Required for get_total_days()
		$this->ci_instance_var('load', $this->getMockBuilder('CI_Loader')->setMethods(array('helper'))->getMock());

		$lang = $this->getMockBuilder('CI_Lang')->setMethods(array('load', 'line'))->getMock();
		$lang->expects($this->any())->method('line')->will($this->returnValue(FALSE));
		$this->ci_instance_var('lang', $lang);

		$this->calendar = new CI_Calendar();
	}

	// --------------------------------------------------------------------

	public function test_initialize()
	{
		$this->calendar->initialize(array(
			'month_type'	=>	'short',
			'start_day'	=>	'monday'
		));
		$this->assertEquals('short', $this->calendar->month_type);
		$this->assertEquals('monday', $this->calendar->start_day);
	}

	// --------------------------------------------------------------------

	public function test_generate()
	{
		$no_events = '<table border="0" cellpadding="4" cellspacing="0">

<tr>
<th colspan="7">September&nbsp;2011</th>

</tr>

<tr>
<td>Su</td><td>Mo</td><td>Tu</td><td>We</td><td>Th</td><td>Fr</td><td>Sa</td>
</tr>

<tr>
<td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>1</td><td>2</td><td>3</td>
</tr>

<tr>
<td>4</td><td>5</td><td>6</td><td>7</td><td>8</td><td>9</td><td>10</td>
</tr>

<tr>
<td>11</td><td>12</td><td>13</td><td>14</td><td>15</td><td>16</td><td>17</td>
</tr>

<tr>
<td>18</td><td>19</td><td>20</td><td>21</td><td>22</td><td>23</td><td>24</td>
</tr>

<tr>
<td>25</td><td>26</td><td>27</td><td>28</td><td>29</td><td>30</td><td>&nbsp;</td>
</tr>

</table>';

		$this->assertEquals($no_events, $this->calendar->generate(2011, 9));

		$data = array(
			3  => 'http://example.com/news/article/2006/03/',
			7  => 'http://example.com/news/article/2006/07/',
			13 => 'http://example.com/news/article/2006/13/',
			26 => 'http://example.com/news/article/2006/26/'
		);

		$events = '<table border="0" cellpadding="4" cellspacing="0">

<tr>
<th colspan="7">September&nbsp;2011</th>

</tr>

<tr>
<td>Su</td><td>Mo</td><td>Tu</td><td>We</td><td>Th</td><td>Fr</td><td>Sa</td>
</tr>

<tr>
<td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>1</td><td>2</td><td><a href="http://example.com/news/article/2006/03/">3</a></td>
</tr>

<tr>
<td>4</td><td>5</td><td>6</td><td><a href="http://example.com/news/article/2006/07/">7</a></td><td>8</td><td>9</td><td>10</td>
</tr>

<tr>
<td>11</td><td>12</td><td><a href="http://example.com/news/article/2006/13/">13</a></td><td>14</td><td>15</td><td>16</td><td>17</td>
</tr>

<tr>
<td>18</td><td>19</td><td>20</td><td>21</td><td>22</td><td>23</td><td>24</td>
</tr>

<tr>
<td>25</td><td><a href="http://example.com/news/article/2006/26/">26</a></td><td>27</td><td>28</td><td>29</td><td>30</td><td>&nbsp;</td>
</tr>

</table>';

		$this->assertEquals($events, $this->calendar->generate(2011, 9, $data));
	}

	// --------------------------------------------------------------------

	public function test_get_month_name()
	{
		$this->calendar->month_type = NULL;
		$this->assertEquals('January', $this->calendar->get_month_name('01'));

		$this->calendar->month_type = 'short';
		$this->assertEquals('Jan', $this->calendar->get_month_name('01'));
	}

	// --------------------------------------------------------------------

	public function test_get_day_names()
	{
		$this->assertEquals(array(
			'Sunday',
			'Monday',
			'Tuesday',
			'Wednesday',
			'Thursday',
			'Friday',
			'Saturday'
		), $this->calendar->get_day_names('long'));

		$this->assertEquals(array(
			'Sun',
			'Mon',
			'Tue',
			'Wed',
			'Thu',
			'Fri',
			'Sat'
		), $this->calendar->get_day_names('short'));

		$this->calendar->day_type = NULL;

		$this->assertEquals(array(
			'Su',
			'Mo',
			'Tu',
			'We',
			'Th',
			'Fr',
			'Sa'
		), $this->calendar->get_day_names());
	}

	// --------------------------------------------------------------------

	public function test_adjust_date()
	{
		$this->assertEquals(array('month' => 8, 'year' => 2012), $this->calendar->adjust_date(8, 2012));
		$this->assertEquals(array('month' => 1, 'year' => 2013), $this->calendar->adjust_date(13, 2012));
	}

	// --------------------------------------------------------------------

	public function test_get_total_days()
	{
		$this->assertEquals(0, $this->calendar->get_total_days(13, 2012));

		$this->assertEquals(31, $this->calendar->get_total_days(1, 2012));
		$this->assertEquals(28, $this->calendar->get_total_days(2, 2011));
		$this->assertEquals(29, $this->calendar->get_total_days(2, 2012));
		$this->assertEquals(31, $this->calendar->get_total_days(3, 2012));
		$this->assertEquals(30, $this->calendar->get_total_days(4, 2012));
		$this->assertEquals(31, $this->calendar->get_total_days(5, 2012));
		$this->assertEquals(30, $this->calendar->get_total_days(6, 2012));
		$this->assertEquals(31, $this->calendar->get_total_days(7, 2012));
		$this->assertEquals(31, $this->calendar->get_total_days(8, 2012));
		$this->assertEquals(30, $this->calendar->get_total_days(9, 2012));
		$this->assertEquals(31, $this->calendar->get_total_days(10, 2012));
		$this->assertEquals(30, $this->calendar->get_total_days(11, 2012));
		$this->assertEquals(31, $this->calendar->get_total_days(12, 2012));
	}

	// --------------------------------------------------------------------

	public function test_default_template()
	{
		$array = array(
			'table_open'			=> '<table border="0" cellpadding="4" cellspacing="0">',
			'heading_row_start'		=> '<tr>',
			'heading_previous_cell'		=> '<th><a href="{previous_url}">&lt;&lt;</a></th>',
			'heading_title_cell'		=> '<th colspan="{colspan}">{heading}</th>',
			'heading_next_cell'		=> '<th><a href="{next_url}">&gt;&gt;</a></th>',
			'heading_row_end'		=> '</tr>',
			'week_row_start'		=> '<tr>',
			'week_day_cell'			=> '<td>{week_day}</td>',
			'week_row_end'			=> '</tr>',
			'cal_row_start'			=> '<tr>',
			'cal_cell_start'		=> '<td>',
			'cal_cell_start_today'		=> '<td>',
			'cal_cell_content'		=> '<a href="{content}">{day}</a>',
			'cal_cell_content_today'	=> '<a href="{content}"><strong>{day}</strong></a>',
			'cal_cell_no_content'		=> '{day}',
			'cal_cell_no_content_today'	=> '<strong>{day}</strong>',
			'cal_cell_blank'		=> '&nbsp;',
			'cal_cell_end'			=> '</td>',
			'cal_cell_end_today'		=> '</td>',
			'cal_row_end'			=> '</tr>',
			'table_close'			=> '</table>',
			'cal_cell_start_other'		=> '<td style="color: #666;">',
			'cal_cell_other'		=> '{day}',
			'cal_cell_end_other'		=> '</td>'
		);

		$this->assertEquals($array, $this->calendar->default_template());
	}


	// --------------------------------------------------------------------

	public function test_parse_template_default_when_empty()
	{
		$this->calendar->template = '';
		$result = $this->calendar->parse_template();

		$this->assertSame($this->calendar, $result);
		$this->assertSame($this->calendar->default_template(), $this->calendar->replacements);
	}

	// --------------------------------------------------------------------

	public function test_parse_template_string()
	{
		$this->calendar->template = '{table_open}<table class="custom">{/table_open}'
			.'{cal_cell_start}<td class="day">{/cal_cell_start}'
			.'{cal_cell_content}<a href="{content}">{day}</a>{/cal_cell_content}'
			.'{cal_cell_start_today}<td class="today">{/cal_cell_start_today}'
			.'{cal_cell_content_today}<strong>{day}</strong>{/cal_cell_content_today}';

		$result = $this->calendar->parse_template();
		$replacements = $this->calendar->replacements;

		$this->assertSame($this->calendar, $result);
		$this->assertSame('<table class="custom">', $replacements['table_open']);
		$this->assertSame('<td class="day">', $replacements['cal_cell_start']);
		$this->assertSame('<a href="{content}">{day}</a>', $replacements['cal_cell_content']);
		$this->assertSame('<td class="today">', $replacements['cal_cell_start_today']);
		$this->assertSame('<strong>{day}</strong>', $replacements['cal_cell_content_today']);

		// Undefined today-specific tags fall back to their regular counterparts.
		$this->assertSame('{day}', $replacements['cal_cell_no_content_today']);
		$this->assertSame('</td>', $replacements['cal_cell_end_today']);

		// Unmodified tags keep their defaults.
		$this->assertSame('</table>', $replacements['table_close']);
	}

	// --------------------------------------------------------------------

	public function test_parse_template_array_merges_with_defaults()
	{
		$this->calendar->template = array(
			'table_open' => '<table class="array-template">',
			'cal_cell_start_today' => '<td class="today-array">',
			'cal_cell_no_content' => 'Day {day}'
		);

		$result = $this->calendar->parse_template();
		$replacements = $this->calendar->replacements;

		$this->assertSame($this->calendar, $result);
		$this->assertSame('<table class="array-template">', $replacements['table_open']);
		$this->assertSame('<td class="today-array">', $replacements['cal_cell_start_today']);
		$this->assertSame('Day {day}', $replacements['cal_cell_no_content']);
		$this->assertSame('</table>', $replacements['table_close']);
		$this->assertSame('<td>', $replacements['cal_cell_start']);
	}

	// --------------------------------------------------------------------

	protected function _simple_template()
	{
		return '{table_open}<table class="custom">{/table_open}'
			.'{heading_row_start}<tr>{/heading_row_start}'
			.'{heading_previous_cell}<th>{previous_url}</th>{/heading_previous_cell}'
			.'{heading_title_cell}<th colspan="{colspan}">{heading}</th>{/heading_title_cell}'
			.'{heading_next_cell}<th>{next_url}</th>{/heading_next_cell}'
			.'{heading_row_end}</tr>{/heading_row_end}'
			.'{week_row_start}<tr>{/week_row_start}'
			.'{week_day_cell}<td>{week_day}</td>{/week_day_cell}'
			.'{week_row_end}</tr>{/week_row_end}'
			.'{cal_row_start}<tr>{/cal_row_start}'
			.'{cal_cell_start}<td>{/cal_cell_start}'
			.'{cal_cell_start_today}<td class="today">{/cal_cell_start_today}'
			.'{cal_cell_start_other}<td class="other">{/cal_cell_start_other}'
			.'{cal_cell_content}<a href="{content}">{day}</a>{/cal_cell_content}'
			.'{cal_cell_content_today}<a class="today-link" href="{content}">{day}</a>{/cal_cell_content_today}'
			.'{cal_cell_no_content}{day}{/cal_cell_no_content}'
			.'{cal_cell_no_content_today}<strong>{day}</strong>{/cal_cell_no_content_today}'
			.'{cal_cell_blank}&nbsp;{/cal_cell_blank}'
			.'{cal_cell_other}{day}{/cal_cell_other}'
			.'{cal_cell_end}</td>{/cal_cell_end}'
			.'{cal_cell_end_today}</td>{/cal_cell_end_today}'
			.'{cal_cell_end_other}</td>{/cal_cell_end_other}'
			.'{cal_row_end}</tr>{/cal_row_end}'
			.'{table_close}</table>{/table_close}';
	}

	// --------------------------------------------------------------------

	public function test_generate_next_prev_links()
	{
		$this->calendar->template = $this->_simple_template();
		$this->calendar->initialize(array(
			'show_next_prev' => TRUE,
			'next_prev_url' => 'http://example.com/calendar'
		));

		$output = $this->calendar->generate(2011, 1);

		$this->assertStringContains('<table class="custom">', $output);
		$this->assertStringContains('<th colspan="5">January&nbsp;2011</th>', $output);
		$this->assertStringContains('<th>http://example.com/calendar/2010/12</th>', $output);
		$this->assertStringContains('<th>http://example.com/calendar/2011/02</th>', $output);

		$output = $this->calendar->generate(2011, 12);
		$this->assertStringContains('<th>http://example.com/calendar/2011/11</th>', $output);
		$this->assertStringContains('<th>http://example.com/calendar/2012/01</th>', $output);
	}

	// --------------------------------------------------------------------

	public function test_initialize_builds_next_prev_url_from_router()
	{
		$this->ci_set_config(array(
			'base_url' => 'http://example.com/',
			'index_page' => 'index.php'
		));
		$router = new stdClass();
		$router->class = 'calendar';
		$router->method = 'index';
		$this->ci_instance_var('router', $router);

		$this->calendar->initialize(array('show_next_prev' => TRUE));

		$this->assertSame('http://example.com/index.php/calendar/index', $this->calendar->next_prev_url);
	}

	// --------------------------------------------------------------------

	public function test_generate_show_other_days()
	{
		$this->calendar->template = $this->_simple_template();
		$this->calendar->initialize(array('show_other_days' => TRUE));

		$output = $this->calendar->generate(2011, 9);

		$this->assertStringContains(
			'<td class="other">28</td><td class="other">29</td><td class="other">30</td><td class="other">31</td>',
			$output
		);
		$this->assertStringContains(
			'<td>25</td><td>26</td><td>27</td><td>28</td><td>29</td><td>30</td><td class="other">1</td>',
			$output
		);
		$this->assertFalse(strpos($output, '<td>&nbsp;</td>') !== FALSE);
	}

	// --------------------------------------------------------------------

	public function test_generate_highlights_today()
	{
		$this->calendar->template = $this->_simple_template();
		$year = date('Y');
		$month = date('m');
		$day = date('j');

		$output = $this->calendar->generate($year, $month, array($day => 'today-url'));
		$this->assertStringContains(
			'<a class="today-link" href="today-url">'.$day.'</a>',
			$output
		);

		$output = $this->calendar->generate($year, $month);
		$this->assertSame(1, substr_count($output, '<strong>'.$day.'</strong>'));
	}

	// --------------------------------------------------------------------

	public function test_generate_custom_start_day_and_short_names()
	{
		$this->calendar->template = $this->_simple_template();
		$this->calendar->initialize(array(
			'month_type' => 'short',
			'day_type' => 'short',
			'start_day' => 'monday'
		));

		$output = $this->calendar->generate(2011, 9);

		$this->assertStringContains('<th colspan="7">Sep&nbsp;2011</th>', $output);
		$this->assertStringContains(
			'<td>Mon</td><td>Tue</td><td>Wed</td><td>Thu</td><td>Fri</td><td>Sat</td><td>Sun</td>',
			$output
		);
		$this->assertStringContains(
			'<td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>1</td><td>2</td><td>3</td><td>4</td>',
			$output
		);
	}

	// --------------------------------------------------------------------

	public function test_generate_start_day_with_positive_offset()
	{
		$this->calendar->template = $this->_simple_template();
		$this->calendar->initialize(array('start_day' => 'saturday'));
		$output = $this->calendar->generate(2011, 5);
		$this->assertStringContains('<td>Sa</td><td>Su</td><td>Mo</td><td>Tu</td><td>We</td><td>Th</td><td>Fr</td>', $output);
		$this->assertStringContains('<td>&nbsp;</td><td>1</td><td>2</td><td>3</td><td>4</td><td>5</td><td>6</td>', $output);
	}

	// --------------------------------------------------------------------

	public function test_generate_year_month_aliases_and_adjustments()
	{
		$this->calendar->template = $this->_simple_template();

		$this->assertStringContains('<th colspan="7">September&nbsp;2001</th>', $this->calendar->generate('1', '9'));
		$this->assertStringContains('<th colspan="7">September&nbsp;2011</th>', $this->calendar->generate('11', '9'));
		$this->assertStringContains('<th colspan="7">January&nbsp;2012</th>', $this->calendar->generate(2011, 13));
		$this->assertStringContains('<th colspan="7">December&nbsp;2010</th>', $this->calendar->generate(2011, '00'));
		$this->assertStringContains(
			'<th colspan="7">'.date('F').'&nbsp;'.date('Y').'</th>',
			$this->calendar->generate()
		);
	}

	// --------------------------------------------------------------------

	public function test_get_month_and_day_names_use_language_lines()
	{
		$map = array(
			'cal_january' => 'Janvier',
			'cal_jan' => 'Janv',
			'cal_su' => 'Di',
			'cal_mo' => 'Lu'
		);
		$lang = $this->getMockBuilder('CI_Lang')->setMethods(array('load', 'line'))->getMock();
		$lang->expects($this->any())->method('line')->will($this->returnCallback(
			function ($line) use ($map)
			{
				return isset($map[$line]) ? $map[$line] : FALSE;
			}
		));
		$this->ci_instance_var('lang', $lang);
		$calendar = new CI_Calendar();

		$this->assertSame('Janvier', $calendar->get_month_name('01'));
		$calendar->month_type = 'short';
		$this->assertSame('Janv', $calendar->get_month_name('01'));
		$this->assertSame(
			array('Di', 'Lu', 'Tu', 'We', 'Th', 'Fr', 'Sa'),
			$calendar->get_day_names()
		);
	}

	// --------------------------------------------------------------------

	public function test_null_and_non_numeric_inputs_are_handled_without_php_errors()
	{
		$calendar = $this->calendar;
		$calendar->template = $this->_simple_template();

		$result = $this->ci_call_without_php_errors(function () use ($calendar)
		{
			return array(
				'generate_invalid' => $calendar->generate('bad', 'wrong'),
				'generate_null_data' => $calendar->generate(2011, 9, array(1 => NULL)),
				'generate_empty_data' => $calendar->generate(2011, 9),
				'generate_content_data' => $calendar->generate(2011, 9, array(1 => 0)),
				'month_null' => $calendar->get_month_name(NULL),
				'month_invalid' => $calendar->get_month_name('13'),
				'month_alpha' => $calendar->get_month_name('abc'),
				'adjust_null' => $calendar->adjust_date(NULL, 2012)
			);
		});

		$this->assertStringContains(
			'<th colspan="7">'.date('F').'&nbsp;'.date('Y').'</th>',
			$result['generate_invalid']
		);
		$this->assertSame($result['generate_empty_data'], $result['generate_null_data']);
		$this->assertStringContains('<a href="0">1</a>', $result['generate_content_data']);
		$this->assertSame('', $result['month_null']);
		$this->assertSame('', $result['month_invalid']);
		$this->assertSame('', $result['month_alpha']);
		$this->assertSame(array('month' => 12, 'year' => 2011), $result['adjust_null']);
	}

	// --------------------------------------------------------------------

	public function test_generate_with_non_array_data_and_adjust_date_boundaries()
	{
		$calendar = $this->calendar;
		$calendar->template = $this->_simple_template();

		$result = $this->ci_call_without_php_errors(function () use ($calendar)
		{
			$empty = $calendar->generate(2011, 9);
			$short_names = $calendar->get_month_name('12');
			$calendar->month_type = 'short';
			$short_december = $calendar->get_month_name('12');
			$calendar->month_type = 'long';

			return array(
				'empty' => $empty,
				'null_data' => $calendar->generate(2011, 9, NULL),
				'int_data' => $calendar->generate(2011, 9, 123),
				'false_data' => $calendar->generate(2011, 9, FALSE),
				'adjust_zero' => $calendar->adjust_date(0, 2012),
				'adjust_negative' => $calendar->adjust_date(-1, 2012),
				'adjust_negative_year' => $calendar->adjust_date(-12, 2012),
				'adjust_twentyfive' => $calendar->adjust_date(25, 2012),
				'adjust_string_zero' => $calendar->adjust_date('0', 2012),
				'adjust_string_thirteen' => $calendar->adjust_date('13', '2012'),
				'month_zero' => $calendar->get_month_name(0),
				'month_string_zero' => $calendar->get_month_name('0'),
				'month_december' => $short_names,
				'month_short_december' => $short_december
			);
		});

		$this->assertSame($result['empty'], $result['null_data']);
		$this->assertSame($result['empty'], $result['int_data']);
		$this->assertSame($result['empty'], $result['false_data']);
		$this->assertSame(array('month' => 12, 'year' => 2011), $result['adjust_zero']);
		$this->assertSame(array('month' => 11, 'year' => 2011), $result['adjust_negative']);
		$this->assertSame(array('month' => 12, 'year' => 2010), $result['adjust_negative_year']);
		$this->assertSame(array('month' => '01', 'year' => 2014), $result['adjust_twentyfive']);
		$this->assertSame(array('month' => 12, 'year' => 2011), $result['adjust_string_zero']);
		$this->assertSame(array('month' => '01', 'year' => 2013), $result['adjust_string_thirteen']);
		$this->assertSame('', $result['month_zero']);
		$this->assertSame('', $result['month_string_zero']);
		$this->assertSame('December', $result['month_december']);
		$this->assertSame('Dec', $result['month_short_december']);
	}

}
