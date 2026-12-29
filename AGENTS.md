# AGENTS.md

Guidance for coding agents working on CodeIgniter 3 Extended (CIE).

## Project Overview

- CodeIgniter 3 Extended is a community-maintained fork of CodeIgniter 3. It is
  **not** the official CodeIgniter distribution.
- Framework code lives in `system/`. The skeleton application lives in
  `application/`.
- Tests live in `tests/` and use PHPUnit with vfsStream.
- The user guide source lives in `user_guide_src/` and is built with Hugo.
- Use "CodeIgniter Extended" or "CIE" for project branding. Preserve upstream,
  historical, and legal references to "CodeIgniter" and EllisLab where they are
  intentional.
- Do not reintroduce a DCO requirement.
- Security reports go through GitHub private vulnerability reporting, not public
  issues.

## Reference Repositories

Check these reference forks and related projects when reviewing compatibility
gaps, including PHP 8.3 support:

- https://github.com/pocketarc/codeigniter
- https://github.com/NielBuys/CodeIgniter
- https://github.com/jpdagostin0/betterci3
- https://github.com/amift/codeigniter
- https://github.com/webbyphp/webby

## Compatibility

- Supported PHP range: **5.3.7 through 8.3** (8.3 recommended). Do not claim or
  assume support for PHP 8.4+ without testing and updating project docs/CI.
- Framework code must remain compatible with PHP 5.3.7. Avoid newer syntax or
  features unless guarded with a fallback or version check.
- Follow the existing CodeIgniter style and the PHP Style Guide at
  `user_guide_src/content/general/styleguide.html`.
- `.editorconfig` requires UTF-8, LF line endings, a final newline, and tabs for
  indentation.
- Release archives do not include `vendor/`. Do not add runtime Composer
  dependencies to the framework.

## Tests

Install development dependencies from the repository root:

```bash
composer install --no-interaction --prefer-dist --no-progress
```

The Composer scripts patch vfsStream for PHPUnit compatibility. Run the full
core and database suite with:

```bash
vendor/bin/phpunit --colors=always --configuration tests/travis/sqlite.phpunit.xml
```

- `tests/travis/sqlite.phpunit.xml` includes the database tests with
  `DB_DRIVER=sqlite`.
- `tests/phpunit.xml` omits the database suite.
- Other database configurations live in `tests/travis/`.
- Always add or update unit tests for every new feature and bug fix. Place
  tests under `tests/codeigniter/` and match the existing structure and
  naming. Bug fixes should include a regression test when possible.
  Do not submit behavior changes without relevant tests.
- Tests may skip when optional extensions or binaries (such as `php-cgi`, GD,
  mbstring, or database extensions) are unavailable. Do not weaken tests just to
  hide environment-related skips.
- The Docker test images are documented in `tests/docker/README.md` and cover
  PHP 5.3–8.3. They are test-only images, not production environments.

## Documentation

- The user guide is HTML pages under `user_guide_src/content/` with YAML front
  matter. Navigation is configured in `user_guide_src/data/navigation.yaml`.
- New pages need front matter, section wrappers with unique IDs, a navigation
  entry, and updated `prev`/`next` links on neighboring pages as appropriate.
- When changing production code (`system/`, `application/`, or other shipped
  runtime files), update the relevant user guide pages, add an entry to
  `user_guide_src/content/changelog.html`, and update the applicable upgrade
  guide under `user_guide_src/content/installation/` (add a new
  `upgrade_*.html` page and update `upgrading.html` plus neighboring `prev`/
  `next` links when the change warrants upgrade notes).
- Docs-only changes do not require changelog or upgrade entries unless they
  affect documented behavior.
- Keep `user_guide_src/content/changelog.html` focused on changes that touch
  production code (`system/`, `application/`, or other shipped runtime files).
  Do not add changelog entries for tests, CI workflows, coverage audits,
  tooling, or other non-production changes.
- Preserve existing guide URLs and search behavior unless the task explicitly
  requires changing them.
- Build the guide with Hugo (the workflows pin **0.173.0**):

```bash
hugo --source user_guide_src --destination "$PWD/user_guide_src/build/html" --cleanDestinationDir
```

- If `hugo` is not on `PATH`, use `/tmp/opencode/hugo/hugo` when that binary is
  available in the workspace. Always write the build to
  `user_guide_src/build/html` (matching the docs workflow), not a temporary
  directory. Use an absolute destination because Hugo resolves relative
  destinations from the source directory.
- After any change (especially production code), rebuild the user guide
  immediately so `user_guide_src/build/html` reflects the latest sources, and
  verify the build succeeds.
- Do not commit `user_guide_src/build/`.
- The `Check User Guide` workflow verifies the Hugo build plus local links and
  anchors. Keep links valid and anchors present.

## CI and Releases

- `.github/workflows/tests.yml` runs PHPUnit on PRs and pushes to `main` across
  PHP 5.3–8.3. It ignores docs-only paths to save CI minutes. PHP 8.2 and 8.3
  run with `--fail-on-skipped --fail-on-warning` and also cover PDO SQLite. The
  database matrix runs every supported PHP version 5.3 through 8.3 against
  MySQL 8.0 and PostgreSQL 13, plus PHP 8.2 and 8.3 against MySQL 8.4 and
  PostgreSQL 17, covering MySQLi, PDO MySQL, PostgreSQL, and PDO PostgreSQL.
  MySQL 8.0 is started with
  `--default-authentication-plugin=mysql_native_password` and
  `utf8mb4_general_ci` for PHP 5.3 compatibility; MySQL 8.4 uses its default
  authentication because the native password option was removed. PHP 8.2 and
  8.3 database runs are strict (`--fail-on-skipped --fail-on-warning`). The
  `external-drivers` job runs on PHP 8.2 and 8.3 with Redis 7, Memcached 1.6,
  and Firebird 3.0.12 service containers plus the `redis`, `memcached`,
  `pdo_firebird`, `odbc`, and `pdo_odbc` extensions and SQLite ODBC
  (`unixodbc` + `libsqliteodbc`), exercising the real cache, session, PDO
  Firebird, ODBC, and PDO ODBC drivers through `tests/integration/` and
  `tests/travis/external.phpunit.xml`. The `memcache-legacy` job runs on PHP
  8.3 with only PECL `memcache` loaded against Memcached 1.6 and filters the
  cache driver tests to exercise the `Memcache` fallback. PHPStan level 1 runs
  on PHP 8.3 at `phpVersion: 80300` with a checked-in baseline.
- `.github/workflows/docs.yml` builds the user guide and checks local links and
  anchors for PRs affecting the guide.
- `.github/workflows/release.yml` builds releases from `X.Y.Z` tags. The tag must
  match `CI_VERSION` in `system/core/CodeIgniter.php`, and the release package
  includes the built user guide plus root files listed in its copy command.
- CI runs on free public-repository minutes. Keep workflows lightweight: use
  path filters, concurrency cancellation, least-privilege permissions, and
  `coverage: none` unless coverage is needed.
- If root release files are renamed or added, update the release packaging copy
  list and any relevant workflow path filters.
- Do not push commits, create tags, or publish releases unless explicitly asked.
- Only commit when requested. Before committing, run relevant checks and
  `git diff --check`.

## PHP 8.2 and PHP 8.3 Compatibility Audit Status (2026-12-29)

### PHP 8.3

Static PHP 8.3 audit of `system/` and `application/` is complete on the current
PHP 8.3 compatibility work (on top of local commit `ac2303b`). Do not repeat
the completed static scans unless new code, dependency changes, or failing
tests indicate a gap.

- PHP 8.3.38 lint passed for all 176 `system/` and 26 `application/` PHP files.
- Audited PHP 8.3 deprecations and behavior changes. No unsafe uses were found
  for no-argument `get_class()`/`get_parent_class()`, one-argument
  `ReflectionProperty::setValue()`, `assert_options()`,
  `SQLite3::enableExceptions()`, `MT_RAND_PHP`, `FL_RECOMPRESS`,
  `mb_strimwidth()`, `range()`, CSV escaping, or `unserialize()` trailing-data
  warnings. Existing uses of `imagerotate()`, `proc_open()`, `strtok()`,
  `array_sum()`, and increment/decrement operators were reviewed as safe with
  the current argument shapes and guards.
- `system/helpers/text_helper.php` `highlight_code()` now normalizes PHP 8.3's
  `<pre><code>` HTML5 markup and raw whitespace from `highlight_string()` back
  to the legacy `<code><span>` markup. `Text_helper_test::test_highlight_code`
  asserts the exact output and fails on PHP 8.3 without the fix.
- `Session_database_driver_test` now expects the driver's base64-encoded stored
  session data on PostgreSQL and PDO PostgreSQL while still asserting decoded
  values from `read()`. This keeps the four database suites valid across the
  supported versions.
- PHP 8.3 strict unit coverage: SQLite 1423 tests, 8393 assertions, 0 skipped;
  PDO SQLite 1423 tests, 8392 assertions, 0 skipped.
- PHP 8.3 strict database suites against MySQL 8.0 and PostgreSQL 13: MySQLi
  1421 tests/8355 assertions/0 skipped; PDO MySQL 1421/8350/0 skipped;
  PostgreSQL 1421/8352/0 skipped; PDO PostgreSQL 1421/8349/0 skipped. The
  PostgreSQL `REPLACE` unsupported case now asserts that the query fails and
  leaves the original row unchanged instead of skipping.
- PHP 8.2/8.3 strict database suites against MySQL 8.4 and PostgreSQL 17:
  MySQL 8.4 MySQLi 1421 tests/8383 assertions/0 skipped on PHP 8.2 and
  1421/8355/0 skipped on PHP 8.3; PDO MySQL 1421/8378/0 skipped on PHP 8.2 and
  1421/8350/0 skipped on PHP 8.3; PostgreSQL 17 PostgreSQL 1421/8380/0 skipped
  on PHP 8.2 and 1421/8352/0 skipped on PHP 8.3; PDO PostgreSQL 1421/8377/0
  skipped on PHP 8.2 and 1421/8349/0 skipped on PHP 8.3.
- The updated `Insert_test` assertions (`insert_test.php`, including the
  PostgreSQL `REPLACE` failure/unchanged-row path) were verified on every
  supported PHP version 5.3–8.3 against SQLite, MySQLi, PDO MySQL, PostgreSQL,
  and PDO PostgreSQL (8 tests per driver: 32 assertions on MySQL, 31 on
  PostgreSQL, 29 on SQLite).
- PHP 8.3 external driver integrations against Redis 7, Memcached 1.6, and
  Firebird 3.0.12: 16 tests, 360 assertions, 0 skipped. The ODBC and PDO ODBC
  SQLite ODBC runtime tests add 2 tests/81 assertions; the separate legacy PECL
  `memcache` fallback run passes 2 tests/51 assertions with only `memcache`
  loaded.
- One-time PHP 8.3 `pcov` coverage audit over the full SQLite suite (176 files,
  not a CI gate): 10,803/14,953 statements covered (72.2%) and 1,127/1,585
  methods covered (71.1%). By top-level directory: `system/core`
  1,568/2,326 (67.4%), `system/database` 2,760/4,720 (58.5%), `system/helpers`
  1,532/1,632 (93.9%), `system/language` 61/287 (21.3%), and
  `system/libraries` 4,882/5,988 (81.5%). The lowest coverage is concentrated
  in database driver/forge/result files not loaded by the SQLite suite,
  language files, and compatibility or boot paths exercised only in isolated
  subprocesses (whose coverage `pcov` does not attribute to the parent run).
- PHPStan 2.4.1 level 1 at `phpVersion: 80300` reports no errors.
- Updated PHP 8.3 references in the user guide (`requirements`,
  `contributing/code`, `styleguide`, `text_helper`), `changelog.html`,
  `upgrade_3116.html`, `README.md`, `CONTRIBUTING.md`, `tests/README.md`,
  `tests/docker/README.md`, and `.github/workflows/tests.yml`; added PHP 8.3
  to `tests/docker/build-matrix.sh`; rebuilt the Hugo guide and passed local
  link/anchor validation.

### PHP 8.2

Static PHP 8.2 audit of `system/` is complete through local commit `cbb438d`
(commits `d68fcb2..cbb438d`), plus the follow-up hash compatibility fix,
stricter PHP 8.2 regression-test coverage, stream-write failure handling, and
expanded driver/forge edge-case coverage. Do not repeat the completed static
scans unless new code, dependency changes, or failing tests indicate a gap.

Completed coverage:

- PHP 8.2 lint for all `system/` PHP files (176 files at audit time).
- Dynamic-property scan; classes intentionally accepting dynamic properties
  declare `#[\AllowDynamicProperties]`.
- Removed/deprecated API scans (`each`, `create_function`, `money_format`,
  `split`, `ereg*`, magic quotes, `__autoload`, `strftime`,
  `utf8_encode`/`utf8_decode`, `FILTER_SANITIZE_STRING`, `${}` interpolation).
- Reviewed all `system/` files, including database drivers/forge/result/utility,
  Cache and Session drivers/wrappers, helpers, compat files, `Unit_test`,
  `Xmlrpcs`, `Controller`, and language files.
- Hardened nullable/non-string values before PHP 8.1+/8.2 internal string,
  array, and filesystem calls while preserving PHP 5.3.7 compatibility.
- Cache follow-up in `cbb438d`: memcached `get_metadata()` rejects non-array
  values; file cache treats malformed, non-array, or incomplete records as
  misses without notices.
- Regression tests added under `tests/codeigniter/`; user guide pages,
  `changelog.html`, and `upgrade_3116.html` updated; Hugo guide rebuilt and
  local link/anchor check passed.
- Strict PHP 8.2 test coverage has zero skipped tests: hash, password,
  standard, mbstring, and Inflector compatibility fallbacks are exercised in
  isolated PHP CLI subprocesses with native functions disabled, and the legacy
  Encrypt/Encryption Mcrypt paths use isolated subprocess shims.
- `system/core/compat/hash.php` no longer passes `NULL` to `hash()` while
  measuring the digest length in the `hash_pbkdf2()` fallback, avoiding PHP
  8.1+ deprecation warnings if the fallback is loaded on newer PHP versions.
- Stream-write fixes: `system/helpers/file_helper.php` `write_file()`,
  `system/libraries/Zip.php` `archive()`, `system/core/Output.php` cache
  writing, and `system/libraries/Session/drivers/Session_files_driver.php`
  `write()` now treat a `0`-byte `fwrite()` result as failure on PHP < 7.4,
  preventing infinite loops and returning failure consistently. Regression
  tests cover failed stream writes for each path, including partial output
  cache cleanup without cache headers and failed session writes.
- Driver/forge edge-case coverage: `DB_forge::_attr_unsigned()` now handles
  string `TYPE` keys correctly; CUBRID default port/DSN parsing, iBase
  metadata/forge quoting and drop behavior, ODBC/PDO ODBC escaping and DSN
  handling, PDO Oracle alter handling, and PDO Firebird unsupported database
  operations are covered by unit/stub tests. Cache driver metadata/edge cases,
  session database driver lifecycle, and application skeleton smoke tests are
  also covered.
- Library edge-case coverage: `CI_Email::send()` rejects messages with no
  configured recipients while still accepting `To`, `Cc`, and `Bcc` header
  recipients; `CI_FTP::_is_conn()` rejects fresh/uninitialized connection IDs;
  `CI_Image_lib::rotate()` swaps dimensions for numeric-string `'90'` and
  `'270'` rotation angles, and zero `quality` values fall back to the default;
  `CI_Trackback::receive()` uses its iconv fallback without mbstring;
  `CI_Profiler` displays `HTTP_HOST`; `CI_Pagination` honors legacy
  `anchor_class`; `CI_Xmlrpcs` handles invalid debug requests, frees the parser,
  detects only `system.` methods, and corrects its parameter fault string; and
  `CI_Zip::archive()` fails without creating an empty file when no entries were
  added. Regression tests cover each case.

Additional PHP 8.2 coverage:

- Skeleton lint, default-route boot, CLI welcome request, CLI 404 page, and
  HTTP 404 page smoke tests live in
  `tests/codeigniter/core/Application_skeleton_test.php` with full error
  reporting enabled.
- The shipped application audit covers the default `webp` MIME mapping in
  `application/config/mimes.php`, WebP image metadata detection in
  `CI_Upload::set_image_properties()`, and HTML escaping in the shipped exception
  and PHP error views; regression tests live in
  `tests/codeigniter/libraries/Upload_test.php` and
  `tests/codeigniter/core/Exceptions_test.php`.
- The CI database matrix covers every supported PHP version 5.3–8.3 against
  MySQL 8.0 and PostgreSQL 13, and PHP 8.2/8.3 against MySQL 8.4 and
  PostgreSQL 17, across MySQLi, PDO MySQL, PostgreSQL, and PDO PostgreSQL.
  Full suites were verified locally on PHP 5.3, 7.4, 8.2, and 8.3; the updated
  `Insert_test` was verified on every PHP version 5.3–8.3. PHP 8.2 and 8.3 run
  strictly with zero skipped tests after the PostgreSQL `REPLACE` unsupported
  case was changed to assert failure with unchanged rows; the existing legacy
  skips on PHP 5.3 and 7.4 remain. PDO SQLite is included in the strict PHP 8.2
  and 8.3 CI runs.
- PHPStan 2.4.1 level 1 runs on `system/` using
  `tests/static-analysis/phpstan.neon`,
  `tests/static-analysis/phpstan-baseline.neon`, and the `CI_DB` plus
  runtime/extension constant stubs in
  `tests/static-analysis/phpstan-stubs.php`; the target is now `phpVersion:
  80300` as noted above.
- Redis and Memcached runtime integration tests live in `tests/integration/`
  and run outside the default unit suite. They exercise `CI_Cache_redis`,
  `CI_Cache_memcached`, `CI_Session_redis_driver`, and
  `CI_Session_memcached_driver` lifecycle, prefix isolation, metadata,
  counters, deletion, flushing, expiration, session ID regeneration, database
  selection, and lock acquisition/release against dedicated Redis 7 and
  Memcached 1.6 services.
- Firebird runtime integration tests live in
  `tests/integration/Database_firebird_external_drivers_test.php`. They cover
  PDO Firebird connection/version/error state, Database Forge table and column
  creation/modification/drop (including defaults, nullability, and rename),
  metadata (`table_exists`, `list_tables`, `list_fields`, `field_exists`,
  `field_data`), Query Builder CRUD/count/limit/offset/escape/truncate,
  affected rows, and transaction commit/rollback/test mode/nested/failure plus
  connection reuse against dedicated Firebird 3.0.12. Unit regression tests
  cover the Firebird driver and forge SQL generation without a server.
- ODBC runtime integration tests live in
  `tests/integration/Database_odbc_external_drivers_test.php` and cover the
  legacy ODBC and PDO ODBC drivers against temporary SQLite ODBC databases:
  connection, forge create/drop, raw SQL and prepared binds, result metadata,
  result objects/arrays, count/limit, PDO ODBC integer Query Builder
  update/delete, errors, and transactions (2 tests, 81 assertions, 0 skipped).
  The legacy PECL `memcache` fallback test run passes 2 tests, 51 assertions
  with only `memcache` loaded.
- The Redis, Memcached, and Firebird portion of the external suite was verified
  on PHP 8.2 and 8.3 against Redis 7, Memcached 1.6, and Firebird 3.0.12:
  16 tests, 360 assertions, 0 skipped on each version.

Last verified full SQLite suites (`tests/travis/sqlite.phpunit.xml`):

- PHP 8.3: 1423 tests, 8393 assertions, 0 skipped — OK.
- PHP 8.2: 1423 tests, 8421 assertions, 0 skipped — OK.
- PHP 5.3: 1423 tests, 8317 assertions, 5 skipped — OK.

The full PHP 5.3–8.3 SQLite matrix and the PHP 8.2 and 8.3 strict runs
(`--fail-on-skipped --fail-on-warning`) pass, as do the PDO SQLite suites and
the database driver suites on PHP 5.3, 7.4, 8.2, and 8.3. The updated
`Insert_test` passes all four database drivers on every PHP version 5.3–8.3,
and the database CI matrix runs all supported PHP versions.

Known coverage limits (not known bugs):

- Runtime integration for unavailable extensions/drivers is not exercised:
  `oci8`, `ibase`, `mssql`, `sqlsrv`, `cubrid`, PDO subdrivers other than
  SQLite/MySQL/PostgreSQL/Firebird/ODBC, legacy `apc`, and `wincache`. These
  drivers/forges have unit/stub coverage where practical, but not live-server
  coverage. Redis, Memcached, PDO Firebird, ODBC, and PDO ODBC are exercised by
  the dedicated PHP 8.2 and 8.3 `external-drivers` job and `tests/integration/`,
  not the default unit suite; the legacy PECL `memcache` fallback is exercised
  by the PHP 8.3 `memcache-legacy` job. The integration test files are
  syntax-compatible with PHP 5.3–8.3, but the service-backed jobs stay on PHP
  8.2/8.3 because older setup-php builds do not provide the required ODBC/PDO
  Firebird extensions and only PHPUnit 9 supports the strict skip/warning flags.
- ODBC runtime coverage uses SQLite ODBC and the supported raw SQL, prepared
  bind, forge, result metadata, and transaction paths. The legacy
  `CI_DB_odbc_driver` extends `CI_DB_driver` (so Query Builder methods are not
  available) and both ODBC drivers report string escaping as unsupported;
  legacy ODBC `affected_rows()` is not exercised because its `result_id` is a
  boolean for write queries.
- Firebird runtime integration targets Firebird 3.0.12; the pre-3 forge
  nullability fallback is unit tested but not runtime tested.
- Skips depend on optional extensions/binaries missing from the test
  environment. The remaining 5 PHP 5.3 skips are the 4 mbstring fallback
  subprocess tests (PHP 5.3 cannot disable statically compiled mbstring
  functions) and the array-form `setcookie()` behavior test on PHP < 7.3.
- PHP 5.4–7.4 cannot hide native internal functions from `function_exists()`
  while redeclaring compatibility fallbacks, so the forced-fallback subprocess
  tests skip only on those intermediate versions when the relevant native
  function already exists.
- The `application/` skeleton has line-by-line audit coverage plus PHP 8.2 and
  8.3 lint and CLI/HTTP smoke coverage. The audit identified and fixed the
  missing WebP MIME mapping and unescaped dynamic values in the HTML exception
  and PHP error views.

Possible follow-up if requested: evaluate runtime integration for SQL Server,
legacy `ibase`, Oracle, DB2, CUBRID, APC, and WinCache where practical or raise
PHPStan beyond level 1.
