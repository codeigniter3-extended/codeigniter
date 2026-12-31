# CodeIgniter Unit Tests #

Status : [![Build Status](https://secure.travis-ci.org/bcit-ci/CodeIgniter.png?branch=develop)](http://travis-ci.org/bcit-ci/CodeIgniter)

### Introduction:

This is the preliminary CodeIgniter testing documentation. It
will cover both internal as well as external APIs and the reasoning
behind their implementation, where appropriate. As with all CodeIgniter
documentation, this file should maintain a mostly human readable
format to facilitate clean api design. [see http://arrenbrecht.ch/testing/]

*First public draft: everything is subject to change*

### Requirements

PHP Unit >= 3.5.6

	pear channel-discover pear.phpunit.de
	pear channel-discover pear.symfony.com
	pear install phpunit/PHPUnit

vfsStream

	pear channel-discover pear.bovigo.org
	pear install bovigo/vfsStream-beta

#### Installation of PEAR and PHPUnit on Ubuntu

  Installation on Ubuntu requires a few steps. Depending on your setup you may
  need to use 'sudo' to install these. Mileage may vary but these steps are a
  good start.

	# Install the PEAR package
	sudo apt-get install php-pear

	# Add a few sources to PEAR
	pear channel-discover pear.phpunit.de
	pear channel-discover pear.symfony-project.com
	pear channel-discover components.ez.no
	pear channel-discover pear.bovigo.org

	# Finally install PHPUnit and vfsStream (including dependencies)
	pear install --alldeps phpunit/PHPUnit
	pear install --alldeps bovigo/vfsStream-beta

	# Finally, run 'phpunit' from within the ./tests directory
	# and you should be on your way!

## Test Suites:

CodeIgniter bootstraps a request very directly, with very flat class
hierarchy. As a result, there is no main CodeIgniter class until the
controller is instantiated.

This has forced the core classes to be relatively decoupled, which is
a good thing. However, it makes that portion of code relatively hard
to test.

Right now that means we'll probably have two core test suites, along
with a base for application and package tests. That gives us:

1. Bootstrap Test	- test common.php and sanity check codeigniter.php [in planning]
2. System Test		- test core components in relative isolation [in development]
3. Application Test	- bootstrapping for application/tests [not started]
4. Package Test		- bootstrapping for <package>/tests [not started]

### Test Environment:

The test/Bootstrap.php file establishes global constants such as BASEPATH,
APPPATH, and VIEWPATH, initializing them to point to VFS locations. The
test case class employs vfsStream to make a clean virtual filesystem with
the necessary paths for every individual test.

Within each test case, VFS directory objects are available to use as arguments
to the VFS convenience functions (see below):

- ci_vfs_root: VFS filesystem root
- ci_app_root: Application directory
- ci_base_root: System directory
- ci_view_root: Views directory

Classes being instantiated for testing are read from the actual filesystem
by the unit test autoloader, as are mockups created in tests/mocks. If you
need access to the real system directory, the SYSTEM_PATH constant always
points to it.

Any other resources which need to be read from the path constants must be
created or cloned within your test. Functions for doing so are outlined
below.

### CI_TestCase Documentation

Test cases should extend CI_TestCase. This internally extends
PHPUnit\_Framework\_TestCase, so you have access to all of your
usual PHPUnit methods.

We need to provide a simple way to modify the globals and the
common function output. We also need to be able to mock up
the super object as we please.

Current API is *not stable*. Names and implementations will change.

    $this->ci_set_config($key, $val)

Set the global config variables in a mock Config object. If key is an array,
it will replace the entire config array. They are _not_ merged. If called
without any parameters, it will create the mock object but not set any values.
The mock Config object also provides rudimentary item() and load() stubs for
delivering configured values to classes being tested and handling config load
calls, respectively. The load() stub does _not_ actually load any files, it
only records the filename provided. Check the config->loaded array to verify
calls made.

    $this->ci_instance($obj)

Set the object to use as the "super object", in a lot
of cases this will be a simple stdClass with the attributes
you need it to have. If no parameter, will return the instance.

	$this->ci_instance_var($name, $val)

Add an attribute to the super object. This is useful if you
set up a simple instance in setUp and then need to add different
class mockups to your super object.

	$this->ci_core_class($name)

Get the _class name_ of a core class, so that you can instantiate
it. The variable is returned by reference and is tied to the correct
$GLOBALS key. For example:
    
	$cfg =& $this->ci_core_class('cfg'); // returns 'CI_Config'
    $cfg = new $cfg; // instantiates config and overwrites the CFG global

	$this->ci_set_core_class($name, $obj)

An alternative way to set one of the core globals.

	$this->ci_vfs_mkdir($name, $root)

Creates a new directory in the test VFS. Pass a directory object to be the
parent directory or none to create a root-level directory. Returns the new
directory object.

	$this->ci_vfs_create($file, $content, $root, $path)

Creates a new VFS file. '.php' is automatically appended to the filename if
it has no extension. Pass a directory object as the root, and an optional path
to recurse and/or create for containing the file. Path may be a string (such
as 'models/subdir') or an array (e.g. - array('models', 'subdir') ). Existing
directories in the VFS root will be recursed until a new directory is
identified - all others in the path will be created, so you can mix-and-match
old and new directories. If $file is an array (key = name, value = content),
multiple files will be created in the same path.

	$this->ci_vfs_clone($path)

Clones an existing file from the real filesystem to exist in the same path of
the VFS. Path must be relative to the project root (i.e. - starting with
'system' or 'application').

	$this->ci_vfs_path($path, $base)

Creates a VFS file path string suitable for use with PHP file operations. Path
may be absolute from the VFS root, or relative to a base path. It is often
useful to use APPPATH or BASEPATH as the base.

	$this->helper($name)

Loads a helper from the real filesystem.

	$this->lang($name)

Loads a language file from the real filesystem and returns the $lang array.

	$this->ci_get_config()  __internal__

Returns the global config array. Internal as you shouldn't need to
call this (you're setting it, after all). Used internally to make
CI's get_config() work.

	CI_TestCase::instance()  __internal__

Returns an instance of the current test case. We force phpunit to
run with backup-globals enabled, so this will always be the instance
of the currently running test class.

### Going forward

#### 1. Bootstrap Test

Testing common.php should be pretty simple. Include the file, and test the
functions. May require some tweaking so that we can grab the statics from all
methods (see is_loaded()). Testing the actual CodeIgniter.php file will most
likely be an output test for the default view, with some object checking after
the file runs. Needs consideration.

#### 2. System Test

Testing the core system relies on being able to isolate the core components
as much as possible. A few of them access other core classes as globals. These
should be mocked up and easy to manipulate.

All functions in common.php should be a minimal implementation, or and mapped
to a method in the test's parent class to gives us full control of their output.

#### 3. Application Test:

Not sure yet, needs to handle:

- Libraries
- Helpers
- Models
- MY_* files
- Controllers (uh...?)
- Views? (watir, selenium, cucumber?)
- Database Testing

#### 4. Package Test:

I don't have a clue how this will work.

Needs to be able to handle packages
that are used multiple times within the application (i.e. EE/Pyro modules)
as well as packages that are used by multiple applications (library distributions)

## Database Driver Tests

The database suites live under `tests/codeigniter/database/` and use the four
driver configurations in `tests/travis/`: `mysqli.phpunit.xml`,
`pdo/mysql.phpunit.xml`, `pgsql.phpunit.xml`, and `pdo/pgsql.phpunit.xml`.
They connect to `127.0.0.1` with the credentials configured by the local
database server (`travis`/`travis` for MySQL `ci_test`, and
`postgres`/`postgres` for PostgreSQL `ci_test`).

CI splits the databases into separate `database-mysql` and
`database-postgresql` jobs. Every supported PHP version (5.3–8.5) runs against
the MySQL 8.4 LTS baseline and PostgreSQL 17. Representative MySQL jobs also
cover 5.7 on PHP 5.3 and 8.5, 8.0 on PHP 5.3 and 8.5, and 9 on PHP 8.5, while
representative PostgreSQL jobs cover 15 on PHP 5.3 and 8.5 and 19 on PHP 8.5.
PHP 5.3–7.3 against MySQL 8.4 enables `mysql_native_password` with
`--mysql-native-password=ON --authentication-policy='*:mysql_native_password,,'`,
and PHP 5.3 against MySQL 8.0 uses
`--default-authentication-plugin=mysql_native_password`; PHP 7.4 (7.4.4+) and
newer use the default `caching_sha2_password` authentication. PHP 8.2–8.5 runs
are strict
(`--fail-on-skipped --fail-on-warning`).

Run an individual suite locally after starting the matching database service:

```sh
vendor/bin/phpunit --colors=always --configuration tests/travis/mysqli.phpunit.xml
vendor/bin/phpunit --colors=always --configuration tests/travis/pdo/mysql.phpunit.xml
vendor/bin/phpunit --colors=always --configuration tests/travis/pgsql.phpunit.xml
vendor/bin/phpunit --colors=always --configuration tests/travis/pdo/pgsql.phpunit.xml
```

## External Driver Integration Tests

Redis, Memcached, Firebird, and ODBC runtime integration tests live in
`tests/integration/` and are not part of the default unit suites. They require
the PHP `redis`, `memcached`, `pdo_firebird`, `odbc`, and `pdo_odbc` extensions
plus dedicated services (the cache/session tests flush the Redis
database/Memcached instance and use Redis database 15).

Configure the Redis and Memcached endpoints with `CI_REDIS_HOST`/`CI_REDIS_PORT`
and `CI_MEMCACHED_HOST`/`CI_MEMCACHED_PORT`; they default to `127.0.0.1:6379`
and `127.0.0.1:11211`.

The Firebird tests require a running Firebird 3 server and a dedicated writable
database. They create and drop tables with unique prefixes and do not assume
the database is empty. Configure the connection with `CI_FIREBIRD_HOST`,
`CI_FIREBIRD_PORT`, `CI_FIREBIRD_DATABASE`, `CI_FIREBIRD_USERNAME`,
`CI_FIREBIRD_PASSWORD`, and `CI_FIREBIRD_CHARSET`; the defaults are
`127.0.0.1`, `3050`, `/var/lib/firebird/data/ci_test.fdb`, `SYSDBA`,
`masterkey`, and `UTF8`.

The ODBC and PDO ODBC tests require `unixodbc` plus the SQLite3 ODBC driver
(`libsqliteodbc` on Debian/Ubuntu, with the `SQLite3` driver registered in
`odbcinst.ini`). They create temporary SQLite database files and require no
external database service. Where `PDO_ODBC::getColumnMeta()` is unavailable
(PHP 8.0 and older), the PDO ODBC test asserts that result metadata falls back
to `NULL` field names from `list_fields()` and `FALSE` from `field_data()`
without PHP errors, while still exercising CRUD, prepared binds, errors, and
transactions.

```sh
vendor/bin/phpunit --colors=always --fail-on-skipped --fail-on-warning --configuration tests/travis/external.phpunit.xml
```

Use `--fail-on-skipped` in CI so missing extensions or unreachable services fail
the job instead of silently skipping the integration suite. The `external-drivers`
CI job runs on every supported PHP version (5.3–8.5), starts Redis 7,
Memcached 1.6, and Firebird 3.0.12 services, installs `unixodbc` and
`libsqliteodbc`, and runs this command. Because setup-php does not provide
usable `pdo_firebird` modules on PHP 5.3–5.5 and its PHP 5.4 `odbc` module is
incompatible with current unixODBC, the job builds `pdo_firebird` from the
matching php-src tag for PHP 5.3–5.5 and rebuilds PHP 5.4 `odbc` from the PHP
5.5.38 `ext/odbc` source. It also verifies all extensions and services before
running the tests. PHP 7.3–8.5 runs add `--fail-on-skipped --fail-on-warning`;
every version validates the JUnit report as well so missing tests, skips, or
warnings fail the job on older PHPUnit versions.

The legacy `memcache` extension is covered by the separate `memcache-legacy` CI
job on every supported PHP version (5.3–8.5). It uses setup-php's prebuilt
`memcache` 3.0.8 on PHP 5.3–5.5, `memcache` 3.0.9-dev on PHP 5.6, and
`memcache` 4.0.5.2 on PHP 7.0–7.4, and builds PECL `memcache` 8.6 from the
`websupport-sk/pecl-memcache` GitHub tag on PHP 8.0–8.5 (the PECL release feed
only publishes 8.2). It loads only `memcache` (disabling `memcached` with
setup-php's `:memcached` option) against Memcached 1.6, verifies the loaded
extension version, and runs the cache driver tests with
`--filter 'Cache_external_drivers_test::test_memcached_cache_driver_'`,
exercising the `Memcache` fallback in `CI_Cache_memcached`. PHPUnit 9 runs add
`--fail-on-skipped --fail-on-warning`; older PHPUnit versions validate the JUnit
report instead so skipped or missing tests fail the job.
