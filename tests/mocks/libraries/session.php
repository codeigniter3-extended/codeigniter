<?php

/**
 * Mock library to add testing features to Session driver library
 */
class Mock_Libraries_Session extends CI_Session {

	/**
	 * Skip environment initialization so in-process tests can operate on $_SESSION
	 */
	public function __construct(array $params = array())
	{
		$this->userdata =& $_SESSION;
	}

	/**
	 * Simulate new page load
	 */
	public function reload()
	{
		$this->_ci_init_vars();
	}

	/**
	 * Expose configuration handling for unit tests
	 */
	public function configure(&$params)
	{
		$this->_configure($params);
	}

	/**
	 * Expose SID length configuration for unit tests
	 */
	public function configure_sid_length()
	{
		$this->_configure_sid_length();
	}

	/**
	 * Expose SID regular expression for unit tests
	 */
	public function sid_regexp()
	{
		return $this->_sid_regexp;
	}

}
