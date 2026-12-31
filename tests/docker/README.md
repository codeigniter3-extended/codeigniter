# Docker test-matrix images

This Dockerfile and its build script build PHP from source on Alpine for
running the CodeIgniter unit test suite across **PHP 5.3 through 8.5**.

> **Test-only:** Alpine 3.4/3.12/3.18, OpenSSL 1.0.2/1.1/3 and these PHP
> releases are end-of-life. Do not use these images for production workloads.

The images intentionally differ from the official `php:*` images:

- **GD with FreeType, PNG and JPEG** so CAPTCHA and image tests run.
- **`php-cgi`** so CGI/header/cookie/upload/download tests run.
- **mcrypt** on PHP 5.3–7.1 (bundled `ext/mcrypt`) so encryption tests exercise
  the mcrypt driver. mcrypt was removed from PHP core in 7.2, so 7.2+ images do
  not include it.
- **OpenSSL, zlib, PDO SQLite, sqlite3, libxml and DOM** for the database,
  encryption, download and XML tests.
- **MySQL/MySQLi/PDO MySQL and PostgreSQL/PDO PostgreSQL client extensions**
  so the database suites can also run against external servers. On PHP
  5.3–5.6 the legacy `mysql` extension is included as well; it was removed
  from PHP core in 7.0. The images contain only the client extensions, not
  database servers.
- **`mbstring`** in the main images, so PHPUnit 9 works unmodified and the
  native mbstring code path is exercised. A separate fallback image can be
  built without `mbstring` to run the mbstring compatibility (polyfill) tests.
- **No intl:** the compatibility tests check their fallback paths when intl is
  unavailable. `iconv` comes from the default build (it is not explicitly
  disabled).
- PHP 5.3 disables the legacy `ext/sqlite` extension (PDO SQLite and sqlite3 are
  still enabled).

## Usage

Build every supported image:

```sh
tests/docker/build-matrix.sh
```

Build selected versions (both `5.3` and `53` forms are accepted):

```sh
tests/docker/build-matrix.sh 5.3 7.4
```

Each main image is tagged `ci3-php<short>-custom`, for example
`ci3-php53-custom` or `ci3-php84-custom`. The build script downloads the pinned
PHP source release inside the Docker build, verifies its SHA-256 checksum, and
fails if GD/FreeType, the database client extensions, or the expected mbstring
state is not usable.

Build the dedicated fallback image without mbstring (tagged
`ci3-php<short>-nombstring`) to exercise the mbstring compatibility tests:

```sh
WITHOUT_MBSTRING=1 tests/docker/build-matrix.sh 7.2
```

The supported main matrix is:

| PHP  | Image tag           | Base          | PHPUnit for the suite |
|------|---------------------|---------------|-----------------------|
| 5.3  | `ci3-php53-custom`  | `alpine:3.4`  | 4.8.x                 |
| 5.4  | `ci3-php54-custom`  | `alpine:3.4`  | 4.8.x                 |
| 5.5  | `ci3-php55-custom`  | `alpine:3.4`  | 4.8.x                 |
| 5.6  | `ci3-php56-custom`  | `alpine:3.4`  | 5.7.x                 |
| 7.0  | `ci3-php70-custom`  | `alpine:3.4`  | 5.7.x                 |
| 7.1  | `ci3-php71-custom`  | `alpine:3.4`  | 5.7.x                 |
| 7.2  | `ci3-php72-custom`  | `alpine:3.4`  | 5.7.x                 |
| 7.3  | `ci3-php73-custom`  | `alpine:3.4`  | 9.6.x                 |
| 7.4  | `ci3-php74-custom`  | `alpine:3.12` | 9.6.x                 |
| 8.0  | `ci3-php80-custom`  | `alpine:3.12` | 9.6.x                 |
| 8.1  | `ci3-php81-custom`  | `alpine:3.12` | 9.6.x                 |
| 8.2  | `ci3-php82-custom`  | `alpine:3.12` | 9.6.x                 |
| 8.3  | `ci3-php83-custom`  | `alpine:3.18` | 9.6.x                 |
| 8.4  | `ci3-php84-custom`  | `alpine:3.18` | 9.6.x                 |
| 8.5  | `ci3-php85-custom`  | `alpine:3.18` | 9.6.x                 |

The fallback image used for this matrix is PHP 7.2 (`ci3-php72-nombstring`),
which uses PHPUnit 5.7 and needs no mbstring support in the PHPUnit PHAR
itself. Its mbstring compatibility tests then run instead of being skipped.

Run the suite from the repository root once dependencies are installed (mount
your PHPUnit PHAR and test dependencies according to your local setup):

```sh
docker run --rm --user "$(id -u):$(id -g)" \
  -v "$PWD:/app" -w /app \
  ci3-php53-custom \
  php /path/to/phpunit.phar --configuration tests/travis/sqlite.phpunit.xml
```

On PHP 8.1 through 8.5, vfsStream 1.6.x needs `#[ReturnTypeWillChange]` on its
iterator methods (or a patched copy) to avoid PHPUnit 9.6 deprecation warnings.
PHP 8.4 also requires vfsStream 1.6.12 or newer for explicit nullable parameter
types; Composer selects that release automatically on PHP 7.1 and newer and
keeps an older compatible release for PHP 5.3 through 7.0. The custom images are
test-only and do not install Composer or vfsStream themselves.

The Redis, Memcached, Firebird, and ODBC runtime integration tests are not
included in these images. CI installs the PECL `redis`, `memcached`, and
legacy `memcache` extensions plus the `pdo_firebird`, `odbc`, and `pdo_odbc`
extensions and SQLite ODBC support, and starts dedicated Redis, Memcached, and
Firebird service containers; see `tests/README.md` for the separate integration
suite commands and the `memcache-legacy` job.
