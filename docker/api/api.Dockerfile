# Stages:
#   base         PHP, nginx and extensions, shared by all stages
#   development  copies api/ as it is (docker-compose.yml mounts it anyway)
#   production   (default) installs the composer packages and builds the assets itself,
#                used by docker-compose.prod.yml – see docs/hosting.md

# Define base image
FROM php:8.3-fpm-alpine3.24 AS base

# Define build arguments
ARG USER_ID
ARG GROUP_ID

# Define environment variables
ENV DOCUMENT_ROOT=/var/www/html/public
ENV USER_NAME=verein
ENV GROUP_NAME=verein
ENV USER_ID=$USER_ID
ENV GROUP_ID=$GROUP_ID
ENV USER_ID=${USER_ID:-1001}
ENV GROUP_ID=${GROUP_ID:-1001}
ENV PS1='\u@\h \W \[\033[1;33m\]\$ \[\033[0m\]'
ENV PHP_OPCACHE_VALIDATE_TIMESTAMPS="0"

# Add group and user based on build arguments
RUN addgroup --gid ${GROUP_ID} ${GROUP_NAME}
RUN adduser --disabled-password --gecos '' --uid ${USER_ID} --ingroup ${GROUP_NAME} ${USER_NAME}

# Set user and group of working directory
RUN chown -R ${USER_NAME}:${GROUP_NAME} /var/www/html

# Set nginx document root
RUN mkdir ${DOCUMENT_ROOT}

# Update and install packages
RUN apk update && apk add \
    bash \
    icu-dev \
    nginx \
    libzip-dev \
    zip \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    pkgconfig \
    libpng \
    libjpeg-turbo \
    freetype \
    imagemagick \
    imagemagick-dev \
    ghostscript \
    su-exec \
    autoconf \
    g++ \
    make

# Install PHP extensions
RUN docker-php-ext-install pdo_mysql
RUN docker-php-ext-configure intl && docker-php-ext-install intl zip
RUN docker-php-ext-install opcache zip

# Configure and install GD extension for image processing
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd

# Install additional extensions for media processing
RUN docker-php-ext-install bcmath exif

# Install Imagick (Required for media PDF preview generation)
RUN pecl install imagick \
    && docker-php-ext-enable imagick

# Set nginx and PHP-FPM user
RUN sed -ri -e "s!user nginx!user ${USER_NAME}!g" /etc/nginx/nginx.conf
RUN sed -ri -e "s!user = www-data!user = ${USER_NAME}!g" /usr/local/etc/php-fpm.d/www.conf
RUN sed -ri -e "s!group = www-data!group = ${GROUP_NAME}!g" /usr/local/etc/php-fpm.d/www.conf

# Manualy expose port 80 for outside access to nginx
EXPOSE 80

# Copy configuration to application container
COPY docker/api/nginx.conf /etc/nginx/http.d/default.conf

# Use the default production configuration
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
# zzz-custom-php.ini is loaded last (because of the zzz) and can override any setting.
COPY docker/api/php.ini "$PHP_INI_DIR/conf.d/zzz-custom-php.ini"
# Copy php-fpm configuration
COPY docker/api/php-fpm-www.conf /usr/local/etc/php-fpm.d/zzz-www.conf

# Copy start scripts
COPY docker/api/entrypoint.sh /var/www/docker/entrypoint.sh
COPY docker/api/startup.sh /var/www/docker/startup.sh

# Make scripts executeable
RUN chmod +x /var/www/docker/entrypoint.sh
RUN chmod +x /var/www/docker/startup.sh

# Start app
ENTRYPOINT ["bash", "/var/www/docker/entrypoint.sh"]
CMD ["bash", "/var/www/docker/startup.sh"]


# Development: the api folder is mounted over /var/www/html (docker-compose.yml),
# composer and npm run in the tooling container.
FROM base AS development
COPY --chown=${USER_NAME}:${GROUP_NAME} api/ /var/www/html


# Production build step 1: composer packages without dev dependencies.
FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY api/composer.json api/composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader
COPY api/ ./
# The post-autoload-dump scripts discover the packages and publish the Filament
# and Livewire assets (public/js, public/css, public/vendor – not in git).
RUN composer dump-autoload --no-dev --optimize --no-interaction


# Production build step 2: Vite assets (Filament theme). The theme reads the
# Filament sources from vendor/, so it builds on the vendor stage.
FROM node:26-alpine3.24 AS assets
WORKDIR /app
COPY api/package.json api/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY --from=vendor /var/www/html ./
RUN npm run build


# Production: code, composer packages and built assets in the image, no mounts.
FROM base AS production
COPY --from=vendor --chown=${USER_NAME}:${GROUP_NAME} /var/www/html /var/www/html
COPY --from=assets --chown=${USER_NAME}:${GROUP_NAME} /app/public/build /var/www/html/public/build

# Installed version, shown in the admin panel (set by scripts/update.sh). Last,
# so that a new commit alone does not invalidate the layers above.
ARG APP_COMMIT=
ARG APP_COMMIT_DATE=
ENV APP_COMMIT=${APP_COMMIT}
ENV APP_COMMIT_DATE=${APP_COMMIT_DATE}
