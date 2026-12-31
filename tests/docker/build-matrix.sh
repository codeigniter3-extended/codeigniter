#!/usr/bin/env bash
#
# Build the PHP test-matrix images from the PHP source releases.
#
# Usage:
#   tests/docker/build-matrix.sh              # build all supported PHP versions
#   tests/docker/build-matrix.sh 5.3 7.4      # build selected versions
#   WITHOUT_MBSTRING=1 tests/docker/build-matrix.sh 7.2
#                                             # build one fallback image without mbstring
#
set -euo pipefail

script_dir=$(cd "$(dirname "$0")" && pwd)

# Main images enable mbstring so PHPUnit 9 works unmodified and the native
# mbstring code path is tested. Use WITHOUT_MBSTRING=1 to build a separate
# fallback image for the mbstring compatibility (polyfill) tests.
#
# Extensions deliberately left out:
#   - mcrypt: removed from PHP core in 7.2, and deprecated in 7.1. The 7.2+
#     images are built without it.
#   - sqlite (the legacy ext/sqlite): disabled on 5.3 due to its build failure
#     on that version; PDO SQLite and sqlite3 are still available.
#
# MySQL/MySQLi/PDO MySQL and PostgreSQL/PDO PostgreSQL client extensions are
# included so the database suites can also run against external servers. The
# images ship clients only; the database servers must be provided separately.
if [ "${WITHOUT_MBSTRING:-0}" = "1" ]; then
	image_suffix="nombstring"
	mbstring_flags=""
else
	image_suffix="custom"
	mbstring_flags="--enable-mbstring"
fi

common_flags="--prefix=/usr/local --with-config-file-path=/usr/local/etc/php --with-config-file-scan-dir=/usr/local/etc/php/conf.d --enable-cli --enable-cgi --with-openssl=/usr --with-zlib=/usr --with-pdo-sqlite=/usr --with-sqlite3=/usr --without-pear --with-mysqli=mysqlnd --with-pdo-mysql=mysqlnd --with-pgsql --with-pdo-pgsql"
alpine34_packages="gcc make musl-dev linux-headers openssl-dev zlib-dev freetype-dev libpng-dev libjpeg-turbo-dev sqlite-dev libxml2-dev postgresql-dev"
alpine312_packages="gcc make musl-dev linux-headers pkgconf openssl-dev zlib-dev freetype-dev libpng-dev libjpeg-turbo-dev sqlite-dev libxml2-dev oniguruma-dev postgresql-dev"
alpine318_packages="$alpine312_packages"
legacy_gd_flags="--with-libxml-dir=/usr --with-gd --with-freetype-dir=/usr --with-png-dir=/usr --with-jpeg-dir=/usr"
modern_gd_flags="--enable-gd --with-freetype --with-jpeg"
legacy_mysql_flags="--with-mysql=mysqlnd"

version_config() {
	case "$1" in
		53)
			php_version=5.3.29
			tarball_ext=tar.xz
			sha256=8438c2f14ab8f3d6cd2495aa37de7b559e33b610f9ab264f0c61b531bf0c262d
			base_image=alpine:3.4
			apk_packages="$alpine34_packages libmcrypt-dev"
			configure_flags="$common_flags $mbstring_flags $legacy_gd_flags $legacy_mysql_flags --with-mcrypt=/usr --enable-gd-native-ttf --without-sqlite"
			;;
		54)
			php_version=5.4.45
			tarball_ext=tar.gz
			sha256=25bc4723955f4e352935258002af14a14a9810b491a19400d76fcdfa9d04b28f
			base_image=alpine:3.4
			apk_packages="$alpine34_packages libmcrypt-dev"
			configure_flags="$common_flags $mbstring_flags $legacy_gd_flags $legacy_mysql_flags --with-mcrypt=/usr --enable-gd-native-ttf"
			;;
		55)
			php_version=5.5.38
			tarball_ext=tar.xz
			sha256=cb527c44b48343c8557fe2446464ff1d4695155a95601083e5d1f175df95580f
			base_image=alpine:3.4
			apk_packages="$alpine34_packages libmcrypt-dev"
			configure_flags="$common_flags $mbstring_flags $legacy_gd_flags $legacy_mysql_flags --with-mcrypt=/usr --enable-gd-native-ttf"
			;;
		56)
			php_version=5.6.40
			tarball_ext=tar.xz
			sha256=1369a51eee3995d7fbd1c5342e5cc917760e276d561595b6052b21ace2656d1c
			base_image=alpine:3.4
			apk_packages="$alpine34_packages libmcrypt-dev"
			configure_flags="$common_flags $mbstring_flags $legacy_gd_flags $legacy_mysql_flags --with-mcrypt=/usr --enable-gd-native-ttf"
			;;
		70)
			php_version=7.0.33
			tarball_ext=tar.xz
			sha256=ab8c5be6e32b1f8d032909dedaaaa4bbb1a209e519abb01a52ce3914f9a13d96
			base_image=alpine:3.4
			apk_packages="$alpine34_packages libmcrypt-dev"
			configure_flags="$common_flags $mbstring_flags $legacy_gd_flags --with-mcrypt=/usr --enable-gd-native-ttf"
			;;
		71)
			php_version=7.1.33
			tarball_ext=tar.xz
			sha256=bd7c0a9bd5433289ee01fd440af3715309faf583f75832b64fe169c100d52968
			base_image=alpine:3.4
			apk_packages="$alpine34_packages libmcrypt-dev"
			configure_flags="$common_flags $mbstring_flags $legacy_gd_flags --with-mcrypt=/usr --enable-gd-native-ttf"
			;;
		72)
			php_version=7.2.34
			tarball_ext=tar.xz
			sha256=409e11bc6a2c18707dfc44bc61c820ddfd81e17481470f3405ee7822d8379903
			base_image=alpine:3.4
			apk_packages="$alpine34_packages"
			configure_flags="$common_flags $mbstring_flags $legacy_gd_flags"
			;;
		73)
			php_version=7.3.33
			tarball_ext=tar.xz
			sha256=166eaccde933381da9516a2b70ad0f447d7cec4b603d07b9a916032b215b90cc
			base_image=alpine:3.4
			apk_packages="$alpine34_packages"
			configure_flags="$common_flags $mbstring_flags $legacy_gd_flags"
			;;
		74)
			php_version=7.4.33
			tarball_ext=tar.xz
			sha256=924846abf93bc613815c55dd3f5809377813ac62a9ec4eb3778675b82a27b927
			base_image=alpine:3.12
			apk_packages="$alpine312_packages"
			configure_flags="$common_flags $mbstring_flags $modern_gd_flags"
			;;
		80)
			php_version=8.0.30
			tarball_ext=tar.xz
			sha256=216ab305737a5d392107112d618a755dc5df42058226f1670e9db90e77d777d9
			base_image=alpine:3.12
			apk_packages="$alpine312_packages"
			configure_flags="$common_flags $mbstring_flags $modern_gd_flags"
			;;
		81)
			php_version=8.1.34
			tarball_ext=tar.xz
			sha256=ffa9e0982e82eeaea848f57687b425ed173aa278fe563001310ae2638db5c251
			base_image=alpine:3.12
			apk_packages="$alpine312_packages"
			configure_flags="$common_flags $mbstring_flags $modern_gd_flags"
			;;
		82)
			php_version=8.2.36
			tarball_ext=tar.xz
			sha256=df50a00d2b453096608bf2bd98a9fab9a3df8678a77b93011b65c3cfe9a018fa
			base_image=alpine:3.12
			apk_packages="$alpine312_packages"
			configure_flags="$common_flags $mbstring_flags $modern_gd_flags"
			;;
		83)
			php_version=8.3.38
			tarball_ext=tar.xz
			sha256=c66ae4a604629c44af9a702a60961053cbc989c3b1796c5d8f525a5a8f0ea415
			base_image=alpine:3.18
			apk_packages="$alpine318_packages"
			configure_flags="$common_flags $mbstring_flags $modern_gd_flags"
			;;
		84)
			php_version=8.4.29
			tarball_ext=tar.xz
			sha256=f9b561a9990affaf48d0bec376a6b8c15c3324db0eac178b2a90a31bd285db47
			base_image=alpine:3.18
			apk_packages="$alpine318_packages"
			configure_flags="$common_flags $mbstring_flags $modern_gd_flags"
			;;
		85)
			php_version=8.5.14
			tarball_ext=tar.xz
			sha256=1aa2b57cb65747377cb76c54c21780b6fb5b1906af431f8e2812e5ab3435e17e
			base_image=alpine:3.18
			apk_packages="$alpine318_packages"
			configure_flags="$common_flags $mbstring_flags $modern_gd_flags"
			;;
		*)
			echo "Unsupported PHP version selector: $1" >&2
			echo "Supported selectors: 53 54 55 56 70 71 72 73 74 80 81 82 83 84 85 (or 5.3 ... 8.5)" >&2
			return 1
			;;
	esac
}

if [ "$#" -eq 0 ]; then
	set -- 53 54 55 56 70 71 72 73 74 80 81 82 83 84 85
fi

for requested in "$@"; do
	selector=${requested//./}
	version_config "$selector"
	image="ci3-php${selector}-${image_suffix}"
	expected_mbstring=$([ -n "$mbstring_flags" ] && echo 1 || echo 0)

	echo "==> Building ${image}: PHP ${php_version} on ${base_image}"

	docker build \
		--file "$script_dir/Dockerfile" \
		--tag "$image" \
		--build-arg "BASE_IMAGE=${base_image}" \
		--build-arg "PHP_VERSION=${php_version}" \
		--build-arg "PHP_TARBALL_EXT=${tarball_ext}" \
		--build-arg "PHP_SHA256=${sha256}" \
		--build-arg "APK_PACKAGES=${apk_packages}" \
		--build-arg "PHP_CONFIGURE_FLAGS=${configure_flags}" \
		"$script_dir"

	docker run --rm -e "EXPECT_MBSTRING=${expected_mbstring}" "$image" php -r '
		$functions = array("imagecreate", "imagettftext", "imagejpeg");
		foreach ($functions as $function) {
			if ( ! function_exists($function)) {
				fwrite(STDERR, "Missing GD function: $function\n");
				exit(1);
			}
		}

		$expect_mbstring = getenv("EXPECT_MBSTRING") === "1";
		if (extension_loaded("mbstring") !== $expect_mbstring) {
			fwrite(STDERR, "Unexpected mbstring state\n");
			exit(1);
		}

		$extensions = array("mysqli", "pdo_mysql", "pgsql", "pdo_pgsql");
		if (PHP_VERSION_ID < 70000) {
			$extensions[] = "mysql";
		}
		foreach ($extensions as $extension) {
			if ( ! extension_loaded($extension)) {
				fwrite(STDERR, "Missing database extension: $extension\n");
				exit(1);
			}
		}

		echo "PHP ", PHP_VERSION, " ", implode(",", get_loaded_extensions()), PHP_EOL;
	'
done
