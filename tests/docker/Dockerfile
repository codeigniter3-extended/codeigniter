# Test-only PHP image built from source on Alpine.
# Use build-matrix.sh instead of calling `docker build` directly for the
# supported version matrix (package lists and configure flags differ per PHP
# version).
ARG BASE_IMAGE=alpine:3.12
FROM ${BASE_IMAGE}

ARG PHP_VERSION
ARG PHP_TARBALL_EXT=tar.xz
ARG PHP_SHA256
ARG APK_PACKAGES
ARG PHP_CONFIGURE_FLAGS

RUN apk update \
	&& apk add --no-progress ca-certificates curl tar xz ${APK_PACKAGES} \
	&& rm -rf /var/cache/apk/*

WORKDIR /usr/src

RUN set -eu; \
	archive="php-${PHP_VERSION}.${PHP_TARBALL_EXT}"; \
	curl -fsSL -o "${archive}" "https://www.php.net/distributions/${archive}"; \
	echo "${PHP_SHA256}  ${archive}" | sha256sum -c -; \
	tar -xf "${archive}"; \
	rm "${archive}"; \
	cd "php-${PHP_VERSION}"; \
	./configure ${PHP_CONFIGURE_FLAGS}; \
	make -j"$(nproc)"; \
	make install; \
	mkdir -p /usr/local/etc/php/conf.d /usr/local/var/log; \
	cd /usr/src; \
	rm -rf "php-${PHP_VERSION}"

CMD ["php", "-a"]
