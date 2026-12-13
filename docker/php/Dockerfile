FROM php:8.5-fpm-alpine

# Установка системных зависимостей и расширений PHP
RUN apk add --no-cache \
    git \
    unzip \
    icu-dev \
    libzip-dev \
    && docker-php-ext-install \
    intl \
    pdo \
    pdo_mysql \
    zip

# Настройка глобального профиля Git внутри контейнера
RUN git config --global user.name "Paul Nikitin" \
    && git config --global user.email "paulnikitin@gmail.com" \
    && git config --global --add safe.directory /var/www/backend

# Установка Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Установка Symfony CLI
COPY --from=ghcr.io/symfony-cli/symfony-cli:latest /usr/local/bin/symfony /usr/local/bin/symfony

WORKDIR /var/www/backend

EXPOSE 9000
CMD ["php-fpm"]
