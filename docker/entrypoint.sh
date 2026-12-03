#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

echo "==> S-admin: ініціалізація контейнера"

# 1. .env — якщо не змонтований, беремо з прикладу
if [ ! -f .env ]; then
    echo "--> .env не знайдено, копіюю з .env.example"
    cp .env.example .env
fi

# 2. Права на теки запису (актуально при монтуванні томів)
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

# 3. APP_KEY
if ! grep -q '^APP_KEY=base64:' .env; then
    echo "--> Генерую APP_KEY"
    php artisan key:generate --force
fi

# 4. Очікування БД (тільки для mysql/mariadb/pgsql)
#    Змінна середовища (з compose) має пріоритет над значенням у .env
#    Перевіряємо саме TCP-доступність порту, а не `migrate:status`: на
#    щойно створеній (порожній) БД migrate:status падає з "Migration
#    table not found" навіть коли MySQL уже повністю готовий — це не
#    ознака недоступності БД, і чекати тут 60с на кожному чистому старті
#    (Windows/Linux/Mac — однаково) немає сенсу.
DB_CONNECTION="${DB_CONNECTION:-$(php -r '$e=@parse_ini_file(".env"); echo $e["DB_CONNECTION"] ?? "sqlite";')}"
if [ "$DB_CONNECTION" = "mysql" ] || [ "$DB_CONNECTION" = "mariadb" ] || [ "$DB_CONNECTION" = "pgsql" ]; then
    DB_WAIT_HOST="${DB_HOST:-$(php -r '$e=@parse_ini_file(".env"); echo $e["DB_HOST"] ?? "127.0.0.1";')}"
    DB_WAIT_PORT="${DB_PORT:-$(php -r '$e=@parse_ini_file(".env"); echo $e["DB_PORT"] ?? "3306";')}"
    echo "--> Очікую готовності БД ($DB_CONNECTION $DB_WAIT_HOST:$DB_WAIT_PORT)..."
    tries=0
    until (exec 3<>"/dev/tcp/$DB_WAIT_HOST/$DB_WAIT_PORT") 2>/dev/null; do
        exec 3<&- 2>/dev/null || true
        tries=$((tries + 1))
        if [ "$tries" -ge 30 ]; then
            echo "!! БД не піднялась за 60с — продовжую, але міграції можуть впасти"
            break
        fi
        sleep 2
    done
    exec 3<&- 2>/dev/null || true
fi

# 5. SQLite — створюємо файл БД, якщо його немає
if [ "$DB_CONNECTION" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-$(php -r '$e=@parse_ini_file(".env"); echo $e["DB_DATABASE"] ?? "database/database.sqlite";')}"
    [ -f "$DB_FILE" ] || { echo "--> Створюю $DB_FILE"; touch "$DB_FILE"; }
fi

# 6. Симлінк public/storage -> storage/app/public (пропускаємо, якщо вже є)
[ -L public/storage ] || php artisan storage:link 2>/dev/null || true

# 7. Міграції (RUN_MIGRATIONS=1 за замовчуванням).
#    Сідинг: автоматично при порожній БД (перший запуск на будь-якій ОС),
#    або примусово через SEED_DATABASE=1 (сідери ідемпотентні — updateOrCreate).
if [ "${RUN_MIGRATIONS:-1}" = "1" ]; then
    if [ "${FRESH_MIGRATIONS:-0}" = "1" ]; then
        # Захист від втрати ручного наповнення в адмінці: migrate:fresh
        # зараз же зітре базу дощенту, а cms:seed-if-empty/db:seed підніме
        # назад лише те, що є в cms-content.json. Якщо після останнього
        # `cms:export` хтось устиг щось поправити в адмінці — це саме
        # той момент, коли воно пропало б без сліду. Тому знімаємо дамп
        # ПРЯМО ЗАРАЗ, поки база ще жива, і саме він піде на реseed нижче.
        #
        # migrate:status/cms:export валяться на щойно створеній (порожній)
        # БД чи до першої-ліпшої міграції — це не помилка, а нормальний
        # стан першого запуску, тому й `|| true`, а не зупинка entrypoint.
        if php artisan migrate:status >/dev/null 2>&1; then
            echo "FRESH_MIGRATIONS=1 -> знімаю dump поточного стану перед стиранням (cms:export)"
            php artisan cms:export || echo "!! cms:export не вдався — продовжую з тим дампом, що вже є"
        fi
        echo "FRESH_MIGRATIONS=1 -> migrate:fresh"
        php artisan migrate:fresh --force
    else
        echo "--> migrate"
        php artisan migrate --force
    fi

    if [ "${SEED_DATABASE:-0}" = "1" ]; then
        echo "--> db:seed (форсовано SEED_DATABASE=1)"
        php artisan db:seed --force
    else
        php artisan cms:seed-if-empty
    fi
fi

# 8. Прогрів кешів конфіга/маршрутів/подій (для dev не кешуємо конфіг,
#    щоб зміни .env підхоплювались; чистимо на випадок старих кешів)
php artisan config:clear
php artisan route:clear
php artisan view:cache

echo "==> Готово. Запускаю: $*"
exec "$@"
