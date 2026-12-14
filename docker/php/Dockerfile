ARG PHP_VERSION=latest
FROM php:${PHP_VERSION}-fpm

# application dependencies
RUN apt-get update -q -y \
	&& apt-get install -q -y --no-install-recommends \
		libfreetype6-dev \
		libjpeg62-turbo-dev \
		libpng-dev \
		libmagickwand-dev \
		imagemagick \
	&& pecl install imagick \
	&& docker-php-ext-configure gd --with-freetype --with-jpeg \
	&& docker-php-ext-install -j$(nproc) gd \
	&& docker-php-ext-install mysqli \
	&& docker-php-ext-enable imagick

# cleanup
RUN apt-get clean && \
    rm -rf /var/lib/apt/lists/* /tmp/* /var/tmp/* && \
    rm /var/log/lastlog /var/log/faillog

# configure non-root user
ARG USER_ID=1000
ARG GROUP_ID=1000
RUN groupmod -o -g ${GROUP_ID} www-data && \
    usermod -o -u ${USER_ID} -g www-data www-data

WORKDIR /var/www/html
