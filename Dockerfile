# syntax=docker/dockerfile:1

##########################################################################
# Образ застосунку — тільки PHP 8.2 + Apache.
#
# Vite/фронтенд СВІДОМО тут не збирається: ассети (public/build) — окрема
# відповідальність. Їх будують або на хості (`npm run build`), або docker-
# сервісом `assets` (див. docker-compose.yml). Контейнер читає public/build
# з хоста через bind-mount. Тому образ легкий і не залежить від Node.
##########################################################################
FROM php:8.2-apache-bookworm AS runtime

# --- Системні пакети + PHP-розширення --------------------------------
# install-php-extensions сам підтягує потрібні dev-бібліотеки (freetype,
# libjpeg, libwebp для gd тощо) і чистить їх після збірки.
ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

RUN install-php-extensions \
        pdo_mysql \
        pdo_sqlite \
        gd \
        exif \
        intl \
        zip \
        bcmath \
        pcntl \
        opcache

# git/unzip — для composer (prefer-dist), решта — базові утиліти
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

# composer як бінарник (phar виконується під PHP 8.2 цього образу)
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# --- Apache: rewrite + DocumentRoot -> public ------------------------
RUN a2enmod rewrite headers
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
COPY docker/apache/vhost.conf /etc/apache2/sites-available/000-default.conf

# --- PHP ini (dev-налаштування, розмір завантажень) ------------------
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini

WORKDIR /var/www/html

# --- Composer-залежності (окремим шаром для кешу) --------------------
# --no-scripts: artisan-скрипти (package:discover / filament:upgrade)
# потребують повного коду застосунку, тож відкладаємо їх нижче
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-scripts \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader

# --- Код застосунку ---------------------------------------------------
# vendor/ виключений через .dockerignore і не перетирається.
# public/build у dev приходить з хоста (bind-mount), тож у образ не кладемо.
COPY . .

# Довершуємо composer-скрипти, які пропустили вище
RUN composer dump-autoload --optimize --no-interaction \
    && php artisan package:discover --ansi || true

# Права на теки, у які пише застосунок
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

# --- Entrypoint -------------------------------------------------------
# sed прибирає можливі CRLF (якщо репо клонували на Windows) — інакше
# shebang ламається з "bad interpreter: bash\r". .gitattributes також
# форсить eol=lf, це подвійний запобіжник.
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80
ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
