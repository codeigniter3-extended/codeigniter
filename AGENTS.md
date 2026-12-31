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
gaps, including PHP 8.5 support:

- https://github.com/pocketarc/codeigniter
- https://github.com/NielBuys/CodeIgniter
- https://github.com/jpdagostin0/betterci3
- https://github.com/amift/codeigniter
- https://github.com/webbyphp/webby

## Compatibility

- Supported PHP range: **5.3.7 through 8.5** (8.5 recommended). Do not claim or
  assume support for PHP 8.6+ without testing and updating project docs/CI.
- `composer.json` is the machine-readable source for PHP support metadata:
  `require.php` is the Composer constraint (`>=5.3.7`), and
  `extra.codeigniter_extended.php_support.min`, `.max`, and `.recommended`
  record the supported range and recommendation. Keep
  `extra.codeigniter_extended.php_support.min` in sync with `require.php`. When
  changing the supported PHP range, update these entries together with README,
  user-guide requirements/styleguide, CI matrix, and related documentation. The
  release workflow exports this metadata as the `php-support.json` release
  asset, which the landing-page workflow reads; do not add a separate tracked
  PHP support metadata file.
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
  PHP 5.3–8.5. They are test-only images, not production environments.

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
- Upgrade guides under `user_guide_src/content/installation/upgrade_*.html`
  contain numbered `Step 1`, `Step 2`, ... instructions only. Do not add
  standalone narrative, behavior, or compatibility sections; full change details
  belong in `changelog.html`, and behavior changes that require user action
  belong as numbered `Check ...` steps. Keep guides concise: do not create one
  step per changed file. Format file and directory paths with
  `<code class="docutils literal"><span class="pre">...</span></code>`.
- Structure upgrade guides as a small number of numbered steps: Step 1 updates
  `system/`; give `index.php` and each changed shipped `application/` file its
  own concise step with the full file path first in the heading and paragraph;
  and use separate `Check ...` steps for configuration changes, custom
  overrides, or behavior changes requiring user action. Keep each step short and
  avoid duplicating full change details from `changelog.html`. Tell users to
  replace a file only if they have not customized it, and to merge the specific
  change into their copy otherwise. For config files, use a `Check ...` heading
  and name the added or changed entries instead of telling users to copy over the
  file.
- Step 1 updates `system/` using the wording from earlier guides (`<= 3.1.13`):
  `Replace all files and directories in your <em>system/</em> directory.` followed
  by the note `If you have any custom developed files in these directories,
  please make copies of them first.` Do not enumerate every changed `system/`
  file or tell users to overwrite customized copies.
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
  PHP 5.3–8.5. It ignores docs-only paths to save CI minutes. PHP 8.2, 8.3,
  8.4, and 8.5 run with `--fail-on-skipped --fail-on-warning` and also cover
  PDO SQLite. Separate `database-mysql` and `database-postgresql` jobs cover
  MySQLi, PDO MySQL, PostgreSQL, and PDO PostgreSQL. Every supported PHP
  version 5.3 through 8.5 runs against the MySQL 8.4 LTS baseline and
  PostgreSQL 17; additional MySQL jobs sample 5.7 on PHP 5.3 and 8.5, 8.0 on
  PHP 5.3 and 8.5, and 9 on PHP 8.5, and additional PostgreSQL jobs sample 15
  on PHP 5.3 and 8.5 and 19 on PHP 8.5. MySQL jobs use `utf8mb4_general_ci`.
  PHP 5.3–7.3 against MySQL 8.4 enable native password authentication with
  `--mysql-native-password=ON` and
  `--authentication-policy='*:mysql_native_password,,'`; PHP 5.3 against
  MySQL 8.0 uses `--default-authentication-plugin=mysql_native_password`.
  PHP 7.4 (7.4.4+) and newer use the default `caching_sha2_password`
  authentication, and MySQL 9 is only paired with PHP 8.5 because the native
  password plugin was removed.
  PHP 8.2, 8.3, 8.4, and 8.5 database runs are strict
  (`--fail-on-skipped --fail-on-warning`).
  The `external-drivers` job runs on every supported PHP version (5.3–8.5)
  with Redis 7, Memcached 1.6, and Firebird 3.0.12 service containers plus the
  `redis`, `memcached`, `pdo_firebird`, `odbc`, and `pdo_odbc` extensions and
  SQLite ODBC (`unixodbc` + `libsqliteodbc`), exercising the real cache,
  session, PDO Firebird, ODBC, and PDO ODBC drivers through
  `tests/integration/` and `tests/travis/external.phpunit.xml`. setup-php does
  not ship usable `pdo_firebird` modules for PHP 5.3–5.5 and its PHP 5.4
  `odbc` module crashes against current unixODBC, so the job builds
  `pdo_firebird` from the matching php-src tag for PHP 5.3–5.5 and rebuilds
  `odbc` for PHP 5.4 from the PHP 5.5.38 `ext/odbc` source. It verifies all
  extensions and services with a preflight before running the suite, and PHP
  7.3–8.5 runs add `--fail-on-skipped --fail-on-warning`. All versions also
  validate the JUnit report so skipped or missing tests fail on older PHPUnit
  versions that lack those flags. The `memcache-legacy` job runs on every
  supported PHP version (5.3–8.5) with only the legacy PECL `memcache`
  extension loaded against Memcached 1.6 and filters the cache driver tests to
  exercise the `Memcache` fallback. It verifies the loaded version: `3.0.8` on
  PHP 5.3–5.5, `3.0.9-dev` on PHP 5.6, `4.0.5.2` on PHP 7.0–7.4, and `8.6`
  built from the `websupport-sk/pecl-memcache` GitHub tag on PHP 8.0–8.5
  because the PECL release feed only publishes 8.2. It also validates the JUnit
  report so skipped or missing tests fail on older PHPUnit versions that lack
  `--fail-on-skipped --fail-on-warning`. PHPStan level 1 runs on PHP 8.5 at
  `phpVersion: 80500` with a checked-in baseline.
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
- Format commit subjects with a Conventional Commits style type prefix and a
  lowercase summary: `feat:`, `fix:`, `docs:`, `test:`, `ci:`, or `release:`
  (for example, `feat: add PHP 8.5 support` or `fix: guard deprecated session
  settings`). Do not use capitalised, unprefixed subjects.

## PHP 8.2, PHP 8.3, PHP 8.4, and PHP 8.5 Compatibility Audit Status (2026-12-31)

### PHP 8.5

Static PHP 8.5 audit of `system/` and `application/` is complete for the 3.1.17
development cycle. Do not repeat the completed static scans unless new code,
dependency changes, or failing tests indicate a gap.

- PHP 8.5.14 lint passed for all `system/`, `application/`, and `tests/` PHP
  files.
- Production fixes for PHP 8.5:
  - `CI_Image_lib` uses a protected `_destroy_image()` helper that only calls
    `imagedestroy()` on PHP < 8.5; `captcha_helper.php` guards `ImageDestroy()`
    the same way.
  - `CI_Upload` only calls `finfo_close()` on PHP < 8.5.
  - `CI_Xmlrpc` and `CI_Xmlrpcs` only call `xml_parser_free()` on PHP < 8.5.
  - `CI_Email` and `email_helper.php` use `@mail()` to suppress the new PHP 8.5
    sendmail warning while preserving `FALSE` returns on failure.
  - `CI_DB_pdo_mysql_driver` resolves `Pdo\Mysql::ATTR_*` attributes through
    `_mysql_attr()` on PHP 8.5, falling back to the legacy
    `PDO::MYSQL_ATTR_*` constants on older PHP versions.
  - `CI_DB_pdo_driver::_escape_str()` handles `PDO::quote()` returning `FALSE`
    without PHP errors, such as for null bytes with PDO SQLite on PHP 8.5.
- Test compatibility changes:
  - Reflection `setAccessible(TRUE)` calls are guarded with
    `PHP_VERSION_ID < 80100`; test-only `imagedestroy()` calls are guarded with
    `PHP_VERSION_ID < 80500`.
  - `Zip_test` uses an empty string instead of `NULL` as an array key.
  - `DB_pdo_mysql_driver_test` was added for the PDO MySQL attribute resolution
    and connection options; `DB_pdo_subdrivers_test` covers the `PDO::quote()`
    failure path.
- Verified on PHP 8.5.14 with MySQL/PostgreSQL/GD/PDO SQLite extensions built in
  a local test image:
  - Strict SQLite suite: 1521 tests, 9273 assertions, 0 skipped.
  - Strict PDO SQLite suite: 1521 tests, 9272 assertions, 0 skipped.
  - Strict database suites each passed 1521 tests with 0 skipped against MySQL
    8.0 and PostgreSQL 13: MySQLi 9277 assertions, PDO MySQL 9273, PostgreSQL
    9274, PDO PostgreSQL 9272.
- One-time PHP 8.5 `pcov` coverage audit over the full SQLite suite (176 files,
  not a CI gate, `pcov` 1.0.12 on PHP 8.5.14): 11,147/15,257 statements covered
  (73.1%) and 1,140/1,592 methods covered (71.6%). By top-level directory:
  `system/core` 1,580/2,384 (66.3%), `system/database` 2,941/4,812 (61.1%),
  `system/helpers` 1,576/1,681 (93.8%), `system/language` 61/287 (21.3%), and
  `system/libraries` 4,989/6,093 (81.9%). Counts use Clover statement and method
  line entries with uncovered files included; the full SQLite run passed 1521
  tests, 9282 assertions, 0 skipped. The lowest coverage is concentrated in
  database driver/forge/result files not loaded by the SQLite suite, language
  files, and compatibility or boot paths exercised only in isolated
  subprocesses (whose coverage `pcov` does not attribute to the parent run).
- PHPStan 2.4.1 level 1 at `phpVersion: 80500` reports no errors.
- Updated PHP 8.5 references in `composer.json` metadata, README, CONTRIBUTING,
  user-guide requirements/contributing/styleguide, `tests/README.md`,
  `tests/docker/README.md`, `tests/docker/build-matrix.sh`,
  `.github/workflows/tests.yml`, `tests/static-analysis/phpstan.neon`,
  `changelog.html`, and `upgrade_3117.html`.

### PHP 8.4

Static PHP 8.4 audit of `system/` and `application/` is complete for the 3.1.17
development cycle. Do not repeat the completed static scans unless new code,
dependency changes, or failing tests indicate a gap.

- PHP 8.4.29 lint passed for all 202 `system/` and `application/` PHP files (176
  `system/`, 26 `application/`).
- Audited PHP 8.4 deprecations and behavior changes. Production fixes:
  - `index.php`, `CI_Exceptions`, and `tests/Bootstrap.php` avoid evaluating
    deprecated `E_STRICT` on PHP 8.4 while preserving runtime notice levels on
    older versions.
  - XML-RPC message parsing and server dispatch in `system/libraries/Xmlrpc.php`
    and `system/libraries/Xmlrpcs.php` register parser handlers as callable
    arrays instead of calling deprecated `xml_set_object()`.
  - `CI_Encryption::encrypt()` and `decrypt()` no longer declare implicitly
    nullable `array $params = NULL`; the optional `$params` argument remains
    unchanged for callers and still accepts arrays or `NULL`.
  - `CI_Session::_configure_sid_length()` no longer changes the deprecated
    `session.sid_length`/`session.sid_bits_per_character` INI settings on PHP
    8.4 and derives `_sid_regexp` from the configured values. The existing
    compatibility logic still applies on older PHP versions.
  - `CI_DB_mysqli_driver::reconnect()` checks the connection with a lightweight
    `SELECT 1` query on PHP 8.4 instead of deprecated `mysqli::ping()`, catching
    exceptions and preserving the `ping()` path on older PHP versions.
  - The existing `MYSQLI_TYPE_INTERVAL` mapping handles that constant's removal
    in PHP 8.4 (it was an alias for `MYSQLI_TYPE_ENUM`), and bcrypt default-cost
    assertions account for PHP 8.4 raising the default from 10 to 12.
- Regression coverage added or updated in `Exceptions_test`,
  `Encryption_test`, `Session_test`, `DB_driver_null_metadata_test`,
  `DB_result_test`, and `password_test`.
- Strict PHP 8.4 unit coverage (`--fail-on-skipped --fail-on-warning`): SQLite
  1466 tests, 8847 assertions, 0 skipped; PDO SQLite 1466 tests, 8846
  assertions, 0 skipped. A targeted PHP 8.4 run covering exceptions, password
  compatibility, Encryption, Session, XML-RPC, XML-RPC Server, application
  skeleton, and database metadata/result tests passed 137 tests and 1364
  assertions with 0 skipped.
- PHP 8.4 full database suites against local MySQL 8.0 and PostgreSQL 13 passed
  all 1466 tests per driver with `--fail-on-skipped --fail-on-warning` and 0
  skipped: MySQLi 8852 assertions, PDO MySQL 8847, PostgreSQL 8849, PDO
  PostgreSQL 8846. The local Docker runs used bridge networking so the Trackback
  port-80 test could bind.
- PHP 8.3 and PHP 8.2 strict SQLite suites also pass with the added tests, and
  PHP 5.3 retains its expected legacy skips (details below).
- PHPStan 2.4.1 level 1 at `phpVersion: 80400` reports no errors (verified on
  PHP 8.3 and PHP 8.4). The obsolete `system/core/Log.php` baseline entry was
  removed.
- PHP 8.4 test dependency note: `mikey179/vfsstream` `1.6.*` resolves to
  vfsStream 1.6.13 on PHP 8.4, which fixes implicit-nullable deprecations;
  Composer keeps an older compatible release for PHP 5.3–7.0.
- Updated PHP 8.4 references in `composer.json` metadata, `.github/workflows/tests.yml`,
  `tests/static-analysis/phpstan.neon`, `README.md`, `CONTRIBUTING.md`,
  `tests/README.md`, `tests/docker/README.md`,
  `tests/docker/build-matrix.sh`, user-guide requirements/styleguide/code
  pages, `changelog.html`, `upgrade_3117.html`, and upgrade navigation;
  rebuilt the Hugo guide and passed local link/anchor validation.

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

### Upstream bcit-ci/CodeIgniter Audit (2026-12-29)

Audited upstream `bcit-ci/CodeIgniter` branches `develop` (HEAD `3658d731e`,
2024-03-19), `master`, and `3.1-stable`, tag `3.1.13`, plus related PRs and
issues. Upstream is effectively inactive for PHP 8.3 support; issue `#6340`
proposes archiving the repository and pointing to forks. Do not assume upstream
contains fixes that are not merged there.

- No upstream PHP 8.3 compatibility PR has been merged. The main open PR is
  `#6339` (opened 2026-12-06, commit `0baf3c006`), "Make CodeIgniter 3 run
  cleanly on PHP 8.2 through 8.6". Its PHP 8.3-relevant pieces are already
  present in this tree: dynamic property allowances/properties, restored
  `CI_Model::__construct()`, `E_DEPRECATED`/`E_USER_DEPRECATED`/
  `E_RECOVERABLE_ERROR` labels, the `highlight_code()` PHP 8.3 normalization,
  and XML-RPC XMLParser object handling via `_parser_id()` using
  `spl_object_hash()` (preserves PHP 5.3 syntax compatibility).
- Local commit `8a7287a` ports the remaining small fixes found during the
  reference-fork review: initialize `$result = FALSE` before the `Log` write
  loop, normalize/strictly validate `Image_lib::rotate()` angles, and add
  no-PHP-tag coverage for `highlight_code()`. The `Log` and `Image_lib` tests
  cover the regressions.
- Upstream PRs/issues mapped to this tree:
  - `#6299`, `#6298`, `#6291` (dynamic properties PHP 8.2/8.3; duplicates
    `#6312`-`#6315`, `#6328`): covered by `#[\AllowDynamicProperties]` and
    declared properties on `Controller`, `Loader`, `Model`, `Router`, `URI`,
    `DB_driver`, `Driver`, `Profiler`, `Migration`, `Image_lib`, and `Table`.
  - `#6173` (PHP 8.2 support): system changes already present, including
    `Table` temporary template handling, `Image_lib::$dest_image`, and
    PostgreSQL forge `_create_table_if`.
  - `#6264` and `#6187` (XML-RPC PHP 8): covered by `_parser_id()`; upstream's
    per-message `xh` refactor and `xml_set_object()` removal are not required
    for PHP 8.3.
  - `#6227` (`convert_accented_characters()` and `highlight_code()`): covered.
  - `#6286` (PostgreSQL `ctype_digit()` cast), `#6117` (`URI::ruri_string()`
    cast), `#6136` (`ReflectionMethod` constructor guard), `#6129`
    (`remove_invisible_characters()` null guard), `#6217` (`Output` empty
    guard), `#6193` (`CI_URI::$config`), `#6281`/`#6280` (static variables in
    inherited database methods): all already implemented or verified.
  - `#6278` closed (PHP 8.3 support; only reported dynamic property
    `CI_URI::$config`, already fixed), `#6244` closed (PHP 8.3 deprecations;
    only `MT_RAND_PHP`, audited safe). `#6275` (`mt_rand()` replacement),
    `#6243` (SMTP on PHP 8.2), `#6229` (optional parameter before required),
    and `#6185` (`CI_SessionWrapper` on PHP 8.2) remain open upstream and are
    not PHP 8.3-specific regressions in this tree.
- The PHP 8.4-relevant pieces of `#6339` are now implemented for 3.1.17: the
  `E_STRICT` guards, `mysqli::ping()` replacement, `session.sid_length` guard,
  implicitly nullable `Encryption` parameters, and XML-RPC callable-array parser
  handlers (see the PHP 8.4 audit above). The PHP 8.5-relevant pieces are also
  implemented: `PDO::MYSQL_ATTR_*` to `Pdo\Mysql::ATTR_*`, skipping
  `imagedestroy()`/`finfo_close()`/`xml_parser_free()`, and `mail()` warning
  handling. The `Lang::line(NULL)` guard and PHP 8.6 changes remain out of scope
  unless PHP 8.6 becomes an explicit target with updated docs/CI.

### Reference Repository Review (2026-12-29)

Reviewed the six reference repositories listed at the top of this file
(`pocketarc/codeigniter`, `NielBuys/CodeIgniter`, `jpdagostin0/betterci3`,
`amift/codeigniter`, `webbyphp/webby`, and the `webbyphp/engine` framework
history) against this 3.1 branch. The table records the review outcome.
Bug/security fixes suitable for the 3.1.x series are applied with PHP 5.3.7
through 8.5 compatible implementations and regression tests. Reference-fork
feature work, including WebP support (which is a 3.2-dev/upstream-develop
feature plus fork additions), is deferred so this branch keeps following
upstream and remains focused on PHP version compatibility. Form Validation
items that already existed in this tree are noted separately.

| Item | Repo referensi | Referensi perubahan | Kategori | Status dan alasan |
| --- | --- | --- | --- | --- |
| HTML helper URL and attribute escaping in `img()`, `link_tag()`, `meta()` | NielBuys/CodeIgniter | `08276eee3` | 1 | Diterapkan untuk 3.1.x. Escapes URLs and values with `html_escape(..., FALSE)`, shared helper enhanced for invalid UTF-8 on PHP 5.3. |
| URL helper escaping and `auto_link()` script-scheme filtering | NielBuys/CodeIgniter | `92b6b71d6`, `3e2fba7a7` | 1 | Diterapkan untuk 3.1.x. `anchor()`, `anchor_popup()`, `mailto()`, and `auto_link()` escape URL/attributes/JavaScript values and skip script schemes. |
| Form helper escaping of attributes, hidden names, labels, and option text | NielBuys/CodeIgniter | `3dc96fe57` | 1 | Diterapkan untuk 3.1.x. Attribute values, form action, hidden field names, label `for`, and select/optgroup text are escaped. |
| CSRF hidden field only for same-site form actions | NielBuys/CodeIgniter | `e4670c4b9`, `2c05e3d6a` | 1 | Diterapkan untuk 3.1.x. The action must start with `base_url()`; protocol-relative base URLs are handled without treating external URLs containing the base URL as local. |
| `sanitize_filename()` backslash removal | NielBuys/CodeIgniter | `735f9769b` | 1 | Diterapkan untuk 3.1.x. Backslashes are removed inside the sanitizing loop instead of relying on post-loop `stripslashes()`. |
| File cache ID validation | NielBuys/CodeIgniter | `f9787d620` | 1 | Diterapkan untuk 3.1.x. Rejects NUL bytes and `..` path segments for `save()`, `delete()`, `get_metadata()`, reads, and increments; valid subdirectories remain supported. |
| Cache path normalization for output and file cache | pocketarc/codeigniter | `5eed7b938`, `25428f656` | 1 | Diterapkan untuk 3.1.x. Empty or `NULL` paths fall back to `application/cache/`; trailing `/\` separators are normalized consistently for write, read, delete, and save. |
| Email SMTP CR/LF rejection | NielBuys/CodeIgniter | `e83392d09` | 1 | Diterapkan untuk 3.1.x. `from`, `to`, `cc`, and `bcc` addresses containing CR/LF are rejected by `_send_command()` so they cannot inject SMTP commands. |
| Email and Form Validation long-IDN input guard | NielBuys/CodeIgniter | `5ca88e6d3` | 1 | Diterapkan untuk 3.1.x. Inputs longer than 4096 bytes fail validation before expensive `idn_to_ascii()` conversion. |
| Form Validation NULL labels and blank array-notation fields | NielBuys/CodeIgniter, pocketarc/codeigniter | `fa9e105ca`, `18b862671`, `2ebbcffc9` | 1 | Sudah ada di tree dengan tes regresi; diverifikasi tidak perlu perubahan sumber tambahan. |
| PostgreSQL Forge comment on renamed columns | NielBuys/CodeIgniter, pocketarc/codeigniter | `e312a2a73`, `f553c4d70` | 1 | Diterapkan untuk 3.1.x. In both `postgre` and `pdo_pgsql` forges, `COMMENT ON COLUMN` uses `new_name` when a column is renamed. |
| Image_lib NetPBM command escaping and unique temporary file | NielBuys/CodeIgniter | `20995c5b1` | 1 | Diterapkan untuk 3.1.x. Uses `tempnam()` in the destination folder, verifies `realpath()`, escapes shell arguments, cleans up failures, and checks `copy()`. |
| Image_lib WebP transparency and GD/NetPBM support | NielBuys/CodeIgniter | `8cfdd88a8`, `9613532ba`, `1ff6a1a65` | 1 | Ditunda. Basic WebP support exists in upstream `develop` (3.2-dev), not 3.1-stable, and transparency/MIME additions come from the fork. Not taken for 3.1.x while focusing on security/bug fixes and PHP compatibility. |
| Opt-in right-to-left `X-Forwarded-For` parsing | NielBuys/CodeIgniter | `b5eea66c8` | 2 | Ditunda. Adds a trust/proxy configuration decision and needs documentation and proxy-chain tests. |
| Database bind-marker parsing matches server string escaping | NielBuys/CodeIgniter | `1025c7fcb`, `713867c02` | 2 | Diterapkan sebagian untuk 3.1.x. `713867c02`: `compile_binds()` mengenali string literal dengan backslash-escaped quote untuk MySQL, CUBRID, dan PDO subdrivernya (kecuali Big5/CP932/GBK/GB18030/SJIS), dengan fallback aman bila PCRE gagal. `1025c7fcb` parser lengkap lintas driver masih ditunda. |
| `field_data()` adds `is_nullable` metadata | NielBuys/CodeIgniter | `ed531d39a` | 2 | Ditunda. Public metadata shape addition; requires tests across all supported database drivers. |
| Shared DB driver escape-character handling | pocketarc/codeigniter | `c762fe68b` | 2 | Ditunda. Changes cross-driver escape behavior and must be evaluated against PHP 5.3-8.5 and database matrix. |
| Query Builder `order_by()` and `join()` NULL handling | NielBuys/CodeIgniter, pocketarc/codeigniter, amift/codeigniter | `cc7731d26`, `179abcb1b`, `b008b9ad5`, `62c846360` | 2 | Ditunda. Compare with existing PHP 8.2 normalizations already in this tree and add driver-specific regression coverage before changing. |
| Redis session TLS, port, and save-path handling | pocketarc/codeigniter, NielBuys/CodeIgniter | `929f65182`, `1e2becfbf`, `e6091256a`, `f69a69e55`, `b08d67c54`, `37844eaf4` | 1 | Diterapkan untuk 3.1.x. Parses optional `tcp`/`tls`/`ssl` schemes case-insensitively, preserves TLS schemes for phpredis, clears malformed paths, defaults port/timeout to non-NULL values, keeps `match_ip` save path, accepts SSL context `stream[...]` options with phpredis 5.3+ and boolean conversion, and parses integer timeouts. Unit/stub regression tests cover valid, invalid, option, and lifecycle paths. |
| CAPTCHA integer arguments and timestamp-image cleanup | NielBuys/CodeIgniter, pocketarc/codeigniter | `16e9c5be3`, `a257aee02`, `020416071` | 2 | Diterapkan untuk 3.1.x. `a257aee02`: cleanup hanya menghapus gambar dengan nama timestamp 10 digit (opsional pecahan `.`/`,`); cast GD/`mt_rand()` (`16e9c5be3`, `020416071`) sudah ada di tree sebelumnya. |
| PHP 8.4-8.6 compatibility batches | pocketarc/codeigniter, NielBuys/CodeIgniter | `96fcced12`, `28467baca`, `b20f6cdda`, `9cad199f2`, `4c54df635` | 3 | Diterapkan sebagian untuk 3.1.17. PHP 8.4 and PHP 8.5 fixes are implemented with PHP 5.3.7-compatible syntax and regression tests (see the PHP 8.4 and PHP 8.5 audits above). PHP 8.6 changes remain out of scope. |
| Redis cache scalar/type behavior from newer branches | pocketarc/codeigniter | `0fc1a1247`, `00be03f52`, `67486ece9` | 3 | Tidak diambil. Tied to newer cache semantics and storage compatibility; not a safe 3.1 branch change without a compatibility design. |
| 3.2-dev architecture and PHP 8-only syntax changes | pocketarc/codeigniter, jpdagostin0/betterci3, amift/codeigniter, webbyphp/webby | `de08df41f`, `e7fafb604`, `bd963de`, `f9f1ed6` and related history | 3 | Tidak diambil. Breaks this branch's 3.1 compatibility and PHP 5.3.7 syntax floor or belongs to a different branch/version. |
| Restored removed libraries and 3.2 back-compat shims | pocketarc/codeigniter | `f534bc3a0`, `3bb853dc4`, `f04361707` | 3 | Tidak diambil. Targets a different 3.2 removal history; not needed for this 3.1 tree. |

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
- The CI database matrix covers every supported PHP version 5.3–8.5 against
  MySQL 8.0 and PostgreSQL 13, and PHP 8.2/8.3/8.4/8.5 against MySQL 8.4 and
  PostgreSQL 17, across MySQLi, PDO MySQL, PostgreSQL, and PDO PostgreSQL.
  Full suites were verified locally on PHP 5.3, 7.0–7.4, and 8.2–8.5;
  the updated `Insert_test` was verified on every PHP version 5.3–8.5. PHP 8.2,
  8.3, 8.4, and 8.5 run strictly with zero skipped tests after the PostgreSQL
  `REPLACE` unsupported case was changed to assert failure with unchanged rows;
  the existing legacy skips on PHP 5.3 and 7.4 remain. PDO SQLite is included
  in the strict PHP 8.2, 8.3, 8.4, and 8.5 CI runs.
- PHPStan 2.4.1 level 1 runs on `system/` using
  `tests/static-analysis/phpstan.neon`,
  `tests/static-analysis/phpstan-baseline.neon`, and the `CI_DB` plus
  runtime/extension constant stubs in
  `tests/static-analysis/phpstan-stubs.php`; the target is now `phpVersion:
  80500` as noted above.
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
  update/delete, errors, and transactions. On PHP 8.0 and older, where
  `PDO_ODBC::getColumnMeta()` is unavailable, the PDO ODBC test asserts the
  fallback behavior (`NULL` names from `list_fields()` and `FALSE` from
  `field_data()`) without PHP errors while keeping the CRUD and ODBC
  assertions. The legacy PECL `memcache` fallback test run passes 2 tests, 51
  assertions with only `memcache` loaded.
- The external integration suite was verified locally on PHP 5.3–8.2 against
  Redis 7, Memcached 1.6, Firebird 3.0.12, and SQLite ODBC: 18 tests,
  431 assertions on PHP 5.3–8.0, and 18 tests, 433 assertions on PHP 8.1–8.2,
  with 0 skipped.

Last verified full SQLite suites (`tests/travis/sqlite.phpunit.xml`):

- PHP 8.5: 1521 tests, 9273 assertions, 0 skipped — OK.
- PHP 8.4: 1521 tests, 9273 assertions, 0 skipped — OK.
- PHP 8.3: 1521 tests, 9270 assertions, 0 skipped — OK.
- PHP 8.2: 1521 tests, 9310 assertions, 0 skipped — OK.
- PHP 7.4: 1521 tests, 9244 assertions, 10 skipped — OK.
- PHP 7.0–7.3: 1521 tests, 9142–9244 assertions, 10–14 skipped — OK.
- PHP 5.3: 1521 tests, 9203 assertions, 5 skipped — OK.

The full PHP 5.3–8.5 SQLite matrix and the PHP 8.2, 8.3, 8.4, and 8.5 strict
runs (`--fail-on-skipped --fail-on-warning`) pass, as do the PDO SQLite suites
(PHP 8.4 and 8.5 each 1521 tests, 9272 assertions, 0 skipped) and the database
driver suites on PHP 5.3, 7.4, 8.2, 8.3, 8.4, and 8.5 (PHP 8.5 all four drivers
with 0 skipped). The updated `Insert_test` passes all four database drivers on
every PHP version 5.3–8.5, and the database CI matrix runs all supported PHP
versions.

Known coverage limits (not known bugs):

- Runtime integration for unavailable extensions/drivers is not exercised:
  `oci8`, `ibase`, `mssql`, `sqlsrv`, `cubrid`, PDO subdrivers other than
  SQLite/MySQL/PostgreSQL/Firebird/ODBC, legacy `apc`, and `wincache`. These
  drivers/forges have unit/stub coverage where practical, but not live-server
  coverage. Legacy `apc` and `wincache` cannot run on the supported Linux
  PHP 8.5 matrix (APC was removed before PHP 7 and WinCache is Windows-only),
  while SQL Server, Oracle, DB2, and CUBRID would require proprietary or heavy
  external services and are intentionally left out to keep CI lightweight.
  Redis, Memcached, PDO Firebird, ODBC, and PDO ODBC are exercised by the
  dedicated PHP 5.3–8.5 `external-drivers` job and `tests/integration/`, not
  the default unit suite; the legacy PECL `memcache` fallback is exercised by
  the PHP 5.3–8.5 `memcache-legacy` matrix. Both jobs build the extensions that
  older setup-php builds do not provide and cover older PHP versions with
  explicit extension/service preflight checks and JUnit result verification.
  PDO ODBC column metadata is only capability-tested on PHP 8.1 and newer,
  where `PDO_ODBC::getColumnMeta()` is available; older versions assert the
  framework's no-warning fallback behavior instead.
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
- The `application/` skeleton has line-by-line audit coverage plus PHP 8.2, 8.3,
  8.4, and 8.5 lint and CLI/HTTP smoke coverage. The audit identified and fixed the
  missing WebP MIME mapping and unescaped dynamic values in the HTML exception
  and PHP error views.

Possible follow-up if requested: evaluate runtime integration for SQL Server,
legacy `ibase`, Oracle, DB2, CUBRID, APC, and WinCache where practical or raise
PHPStan beyond level 1.
