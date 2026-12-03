# Запуск S-admin у Docker (dev)

Стек: **Laravel 10 + Filament 3.3 + Spatie Media Library**, фронтенд збирається **Vite**.
Оточення підіймає **PHP 8.2 + Apache** (застосунок) та **MySQL 8** (БД).

| Сервіс | URL / порт | Опис |
|--------|-----------|------|
| Застосунок | http://localhost:8080 | сайт |
| Адмінка | http://localhost:8080/admin | Filament |
| MySQL (з хоста) | `127.0.0.1:3307` | БД `s_admin`, юзер `s_admin` / `secret` |

> ⚠️ `localhost:3307` — це **порт MySQL**, у браузері він не відкривається
> (`ERR_INVALID_HTTP_RESPONSE`). Сайт завжди на **8080**.

## Як влаштований фронтенд

Проєкт **не** використовує Vite dev-сервер/HMR — Vite тут лише **збирач**
(`npm run build`), що робить `public/build` (потрібен для сторінки `/3d`).
Образ застосунку — **тільки PHP**; `public/build` контейнер віддає **з хоста**.
Тому ассети можна збирати як завгодно, і результат одразу підхоплюється:

- **без Docker** — `npm run build` (Node на хості; для розробки `-- --watch`);
- **через Docker** — сервіс `assets` (Node на хості не потрібен).

---

## Передумови
- Встановлений **Docker Desktop** (або Docker Engine + Compose v2).
- Перевір: `docker --version` та `docker compose version`.
- Для збірки фронтенду на хості — **Node 20.19+ / 22** (інакше збирай через Docker).

---

## 1. Перший запуск

**Крок 1 — застосунок + БД** (зі збіркою образу та сідерами, що створять адмін-акаунт):

```bash
# з кореня проєкту (там, де docker-compose.yml)
SEED_DATABASE=1 docker compose up -d --build
```

**Крок 2 — зібрати фронтенд** (інакше сторінка `/3d` буде без стилів). Обери один спосіб:

```bash
# варіант А — без Docker (є Node на хості):
npm install && npm run build

# варіант Б — через Docker (Node не потрібен):
docker compose --profile assets run --rm assets
```

> Головний сайт і адмінка працюють і без цього кроку — збірка потрібна саме для `/3d`.

Що відбувається автоматично всередині контейнера `app` (`docker/entrypoint.sh`):
1. створюється `.env` з `.env.example` (якщо його ще немає);
2. генерується `APP_KEY`;
3. контейнер чекає готовності MySQL;
4. `php artisan storage:link`;
5. `php artisan migrate --seed`;
6. чистяться кеші конфіга/маршрутів/в'юх.

Перевірити, що все піднялось:

```bash
docker compose ps            # статус сервісів
docker compose logs -f app   # логи застосунку (Ctrl+C — вийти)
```

Відкрити http://localhost:8080/admin і зайти:

> **email:** `admin@example.com`
> **пароль:** `password`

> ℹ️ `SEED_DATABASE=1` потрібен **лише на першому запуску**. Далі його не став —
> інакше сідери проганятимуться повторно.

---

## 2. Подальші запуски

Просто підняти вже зібрані контейнери:

```bash
docker compose up -d
```

Зупинити (контейнери зупиняться, дані БД у томі збережуться):

```bash
docker compose stop
# або повністю прибрати контейнери (том dbdata лишається):
docker compose down
```

Після зміни залежностей (`composer.json`, `package.json`) або `Dockerfile` —
перезібрати образ:

```bash
docker compose up -d --build
```

---

## 3. Часті команди

Artisan / Composer усередині контейнера:

```bash
docker compose exec app php artisan <команда>
docker compose exec app php artisan migrate
docker compose exec app php artisan tinker
docker compose exec app composer install
docker compose exec app bash        # шел усередині контейнера
```

Прогнати міграції заново з сідерами (⚠️ стирає дані):

```bash
docker compose exec app php artisan migrate:fresh --seed
```

---

## 4. Фронтенд (Vite) — збірка `public/build`

Vite тут — збирач без dev-сервера. `public/build` контейнер читає з хоста,
тож будь-який спосіб збірки видно одразу (максимум — оновити сторінку).

**На хості (Node 20.19+/22)** — найлегше, особливо на Windows:

```bash
npm install                 # один раз
npm run build               # разова збірка
npm run build -- --watch    # авто-перезбірка при змінах (для активної розробки)
```

**Через Docker** (якщо Node на хості немає):

```bash
docker compose --profile assets run --rm assets                 # разова збірка
docker compose --profile assets run --rm assets \
  sh -c "npm run build -- --watch"                              # авто-перезбірка
```

> Обидва способи пишуть у той самий хостовий `public/build`, який віддає `app`.
> Після збірки онови сторінку `/3d` з **Cmd/Ctrl+Shift+R** (скинути кеш браузера).

---

## 5. Налаштування через docker-compose.yml

Ключові змінні сервісу `app` (секція `environment`):

| Змінна | За замовч. | Призначення |
|--------|-----------|-------------|
| `APP_URL` | `http://localhost:8080` | базовий URL |
| `RUN_MIGRATIONS` | `1` | ганяти `migrate` на старті |
| `SEED_DATABASE` | `0` | залити сідери на старті |
| `DB_*` | вказує на сервіс `db` | підключення до MySQL |

Реальні env-змінні з compose **мають пріоритет** над значеннями у `.env`.

### Альтернатива: SQLite замість MySQL
Прибери `depends_on` та сервіс `db`, і в `app.environment` постав:
```yaml
DB_CONNECTION: sqlite
DB_DATABASE: /var/www/html/database/database.sqlite
```
Файл БД створиться автоматично при старті.

---

## 6. Скидання середовища

Повністю знести контейнери **разом з даними БД**:

```bash
docker compose down -v
```

Наступний `up` буде знову «чистим» — не забудь `SEED_DATABASE=1`.
