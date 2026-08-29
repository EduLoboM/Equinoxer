FROM php:8.3-cli-alpine

# Install system dependencies
RUN apk add --no-cache \
    icu-dev \
    libzip-dev \
    zip

# Install PHP extensions
RUN docker-php-ext-configure intl && docker-php-ext-install \
    intl \
    opcache \
    zip

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy composer files
COPY composer.json composer.lock symfony.lock ./

# Install dependencies
RUN composer install --no-dev --no-scripts --no-progress --prefer-dist

# Copy application source
COPY . .

# Run composer scripts (auto-scripts)
RUN composer run-script post-install-cmd

EXPOSE 8000

CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]
