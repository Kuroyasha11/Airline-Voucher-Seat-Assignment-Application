FROM php:8.3-cli

RUN apt-get update && apt-get install -y \
        git unzip libsqlite3-dev \
    && docker-php-ext-install pdo pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-progress

COPY . .

EXPOSE 8000

CMD ["sh", "-c", "\
    [ -f .env ] || cp .env.example .env; \
    grep -q '^APP_KEY=base64' .env || php artisan key:generate --force; \
    mkdir -p database && touch database/database.sqlite; \
    php artisan migrate --force; \
    php artisan serve --host=0.0.0.0 --port=8000"]
