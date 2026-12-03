# Контент: дамп з адмінки у сідер і назад

Контент сайту (проєкти, хід будівництва, новини, сторінки, контакти,
налаштування) живе **рівно в одному місці**:

```
database/seeders/data/cms-content.json
```

Наповнюємо руками в адмінці → знімаємо дамп однією командою → комітимо JSON →
розгортаємо будь-де. Так dev і prod мають однаковий вміст, а git показує
історію змін контенту.

| Що | Де |
|----|-----|
| Дамп контенту | `database/seeders/data/cms-content.json` |
| Команда зняття дампу | `app/Console/Commands/ExportCmsContent.php` (`cms:export`) |
| Сідер, що розгортає | `database/seeders/CmsContentSeeder.php` |
| Файли медіа | `storage/app/public` (у git **не** зберігаються) |

---

## Робочий цикл

### 1. Наповнити / поправити

Звичайна робота в адмінці: http://localhost:8080/admin

### 2. Зняти дамп

```bash
docker compose exec app php artisan cms:export
```

Виведе, скільки чого знято:

```
Записано: /var/www/html/database/seeders/data/cms-content.json
  проєктів: 6, ходів будівництва: 32, новин: 9, сторінок: 6, медіа-посилань: 119
```

Без Docker (на сервері): `php artisan cms:export`.

### 3. Закомітити JSON

```bash
git add database/seeders/data/cms-content.json
git commit -m "content: оновив опис Luxberry і додав новину"
```

JSON ~200 КБ і відформатований по рядках, тож у `git diff` видно, що саме
змінилось у тексті.

### 4. Розгорнути

```bash
docker compose exec app php artisan db:seed --class=CmsContentSeeder
```

Сідер **ідемпотентний**: шукає по природних ключах (`slug` у проєктів і новин,
`locale` у перекладів, дата у ходу будівництва), тож повторний запуск оновлює
наявне, а не плодить дублі. Медіа, яке вже причеплене, не перезаливає.

---

## Що потрапляє у дамп, а що ні

**Потрапляє:** проєкти + переклади, хід будівництва + переклади, новини +
переклади (звʼязок із проєктом зберігається по `slug`, бо `id` після
`migrate:fresh` буде інший), сторінки **разом з блоками конструктора сторінок**
(`page_blocks`/`page_block_translations` — усе, що редагується через "Редагувати
блоки" в адмінці: вступні тексти, заголовки, мозаїки), контакти, налаштування
(контентна частина), **посилання** на медіа.

**НЕ потрапляє:**

| Що | Чому |
|----|------|
| Токени CRM, ключ Google Maps, `<script>`-вставки, google-site-verification | JSON лежить у git — секретам там не місце. Список у `ExportCmsContent::SETTINGS_SECRET_KEYS`. Сідер їх не чіпає, тож на кожному середовищі лишаються свої. |
| Самі файли медіа | Це сотні мегабайтів (зараз ~444 МБ). У git не тягнемо — переносяться окремо, див. нижче. |
| Ролі, користувачі адмінки | Це не контент, їх піднімає каркас (див. `DatabaseSeeder`). |

---

## Медіа

У JSON лежить тільки шлях відносно диска (`5/luxberry.jpg`), а файли —
у `storage/app/public`. Тому перенос складається з двох кроків:

```bash
# 1. файли
rsync -av storage/app/public/ user@server:/path/to/app/storage/app/public/

# 2. база
php artisan db:seed --class=CmsContentSeeder
```

Якщо файла немає на місці, сідер **не падає** — пропускає й наприкінці пише
список того, чого бракує:

```
CmsContentSeeder: немає 3 файлів у storage/app/public (перенесіть каталог): 5/x.jpg, …
```

Це навмисно: краще залити текст і побачити перелік проблем, ніж не залити нічого.

> ⚠️ На новому середовищі потрібен симлінк `public/storage`:
> `php artisan storage:link`

---

## Новий сервер / повний перезапуск

`php artisan migrate:fresh --seed` піднімає все з нуля:

```
каркас   RoleSeeder, AdminUserSeeder, SettingsSeeder,
         ThreeDSettingsSeeder, TranslationGroupsSeeder,
         ThreeDAiAgentKnowledgeSeeder
контент  CmsContentSeeder   ← увесь вміст із cms-content.json
```

Каркас — це те, чого в дампі немає і не має бути: ролі, користувач адмінки,
дефолти модулів, мовні файли (`TranslationGroupsSeeder` пише `lang/*`, а не базу).

### Старі контент-сідери

`ConstructionSeeder`, `ConstructionProgressSeeder`, `RealProjectDataSeeder`,
`RealProjectProgressSeeder`, `ProjectPhotosSeeder`, `NewsSeeder`,
`ContactsSeeder`, `SystemPagesSeeder`, `HomepageBlocksSeeder`,
`AboutPageBlocksSeeder`, `LegalPagesSeeder` — **свідомо відключені** від
`DatabaseSeeder`. Вони дублювали б той самий контент іншими значеннями, а
`RealProjectDataSeeder` ще й робив `clearMediaCollection()`, тобто зносив медіа.

Файли лишились у теці як історія. Викликати вручну можна, але **не варто**:

```bash
# так робити не треба — перезапише контент демо-даними
php artisan db:seed --class=RealProjectDataSeeder
```

---

## Перенос на бойовий хостинг

**Якщо на сервері є SSH/консоль** — звичайний шлях:

1. залити код (`database/seeders/data/cms-content.json` обовʼязково)
2. `rsync` теки `storage/app/public`
3. `php artisan db:seed --class=CmsContentSeeder`
4. `php artisan optimize:clear`

**Якщо консолі немає** (звичайний shared-хостинг по FTP) — `artisan` запустити
ніде, сідер не спрацює. Тоді простіше перенести базу дампом:

```bash
# з дева
docker compose exec db mysqldump -u root -proot --single-transaction s_admin > dump.sql
# на проді — імпорт через phpMyAdmin, плюс та сама тека storage/app/public
```

JSON у цьому випадку лишається джерелом правди для git та для dev-середовищ.

---

## Захист від втрати даних

Раніше правка в адмінці, не знята командою `cms:export`, пропадала на
найближчому рестарті контейнера. Тепер три рівні захисту.

### 1. Автоматичний експорт перед стиранням

`docker/entrypoint.sh` перед кожним `migrate:fresh` сам виконує `cms:export`,
поки база ще жива. У логах контейнера видно:

```
FRESH_MIGRATIONS=1 -> знімаю dump поточного стану перед стиранням (cms:export)
Записано: /var/www/html/database/seeders/data/cms-content.json
FRESH_MIGRATIONS=1 -> migrate:fresh
```

Перевірено: правка в БД без ручного експорту → `docker compose up -d
--force-recreate app` → правка на місці після reseed.

**Межі захисту** (це не чарівна паличка):

| Ситуація | Що буде |
|----------|---------|
| Рестарт / `up --force-recreate` / `restart` | ✅ дані збережуться |
| Перший запуск на порожній БД | нічого експортувати — крок пропускається без помилки |
| `cms:export` впав | пише `!! cms:export не вдався`, іде далі зі старим дампом — тому не покладайся лише на це |
| `docker compose down -v` / видалення volume `dbdata` | ❌ база зникла разом з томом, entrypoint уже не запускається — спершу `cms:export` |
| Файли медіа в `storage/app/public` | дамп їх не містить, лише посилання (див. розділ «Медіа») |
| Секрети (ключ Google Maps, CRM-токени) | навмисно не в дампі, див. вище |

> ⚠️ `entrypoint.sh` вшитий в образ (`COPY` у Dockerfile), а **не** змонтований.
> Після будь-якої правки цього файлу потрібен `docker compose build app`;
> самого `--force-recreate` замало — контейнер підніметься зі старим скриптом.
> Код PHP і сам дамп — навпаки, живі (`./` змонтовано), білд для них не треба.

Побічний ефект: кожен рестарт перезаписує `cms-content.json` (щонайменше поле
`exported_at`). Це нормально — у `git diff` зміни змісту видно окремо.

### 2. Перевірка: чи безпечно рестартувати — `cms:status`

```bash
docker compose exec -T app php artisan cms:status
```

Показує **коли знято дамп** і **коли востаннє змінювалась база**, а вердикт
виносить за змістом: знімає свіжий експорт у тимчасовий файл і звіряє з дампом
(дати самі по собі брешуть — сідер при reseed оновлює `updated_at`).

Все гаразд (код виходу `0`):

```
Дамп знято:        2026-09-21 11:58:19 (1 секунду тому)
Останні зміни в БД: 2026-09-21 11:58:19 (1 секунду тому), таблиця constructions

✓ Зміст бази збігається з дампом.
  Безпечно рестартувати / деплоїти.
```

Є зміни, яких немає в дампі (код виходу `1`) — команда називає, що саме:

```
⚠ У базі є зміни, яких немає в дампі:
    constructions: luxberry
  Якщо зараз станеться migrate:fresh без експорту — вони пропадуть.
  Запусти: php artisan cms:export
```

Запускай перед рестартом, `down`, деплоєм і перед тим, як тестувати щось
руйнівне. Код виходу зручно використати в скриптах:
`php artisan cms:status && docker compose down`.

### 3. Правило для змін «в обхід адмінки»

Усе, що показується на сайті, має лежати **в адмінці** (поле Filament →
БД → дамп) або в `lang/*` (статичний текст). Одноразова правка через tinker/SQL
чи хардкод у blade — це те, що згодом мовчки зникає. Якщо правку все ж зроблено
руками — одразу `cms:export`, а потім `cms:status` для впевненості.

---

## Мітка офісу продажу на мапі проєкту

У кожного проєкту є два **необовʼязкові** поля — координати офісу продажу:

| Де | Що |
|----|-----|
| Адмінка → Проєкти → редагування → блок під координатами проєкту | «Широта офісу продажу» / «Довгота офісу продажу» |
| БД (`constructions`) | `sales_office_latitude`, `sales_office_longitude` (`decimal(10,7)`, nullable) |
| Міграція | `2026_09_21_120000_add_sales_office_location_to_constructions` |
| Дамп | потрапляють у `cms-content.json` автоматично (експорт бере всі колонки) |

Як це працює на сайті — `resources/views/projects/show.blade.php` збирає масив
маркерів для `data-map-markers` мапи «Інфраструктура»:

- завжди — маркер проєкту (фото-мініатюра);
- **якщо обидва поля офісу заповнені** — другий маркер `type: "office"` з
  брендовим значком «F» і підписом «Офіс продажу» (`ui.projects.sales_office_label`);
- 2+ маркерів → додається `data-map-fit`, і мапа сама підганяє масштаб, щоб
  влізли обидва (офіс може бути далеко від будівництва);
- порожні поля → нічого не малюється, мапа працює як раніше.

Фронт-скрипт (`forum-capital/src/assets/scripts/common/map/projectsMap.js`) тип
`office` уже вмів — змін у верстці не потрібно.

**Щоб додати офіс:** відкрити проєкт у адмінці → вписати широту й довготу →
зберегти → `php artisan cms:export` → закомітити JSON. Стерти мітку — очистити
обидва поля.

> Локально мапа може писати «Мапу не вдалося завантажити» — ключ
> `google_maps_api_key` навмисно не в дампі, тож на деві він порожній. На проді
> ключ свій, і мапа з міткою офісу відрисується.

---

## Що варто памʼятати

**`FRESH_MIGRATIONS` у `docker-compose.yml` за замовчуванням `1`.** На кожному
старті контейнера `entrypoint` робить `migrate:fresh` — база чиститься, і
піднімається тільки те, що є в дампі. Тому дивись наступний розділ: від втрати
ручного наповнення є захист, але знати його межі треба.

**Осиротілі теки медіа.** Після `migrate:fresh` медіа отримує нові `id`, і Spatie
копіює файли у теки з новими номерами, а старі лишаються. На деві це поступово
роздуває `storage/app/public` (за кілька перезапусків було 444 → 514 МБ).
Періодично варто чистити теки, яким не відповідає жоден рядок у `media`.

**JSON-колонки.** `cms:export` віддає `stats`, `specs`, `purchase_terms`,
`phones`, `work_schedule` тощо вже розібраними масивами, а не сирим рядком з
бази. Якщо колись правитимете команду — не замінюйте це на `getAttributes()`
без кастів: сідер присвоїть рядок полю з кастом `array`, Eloquent закодує його
ще раз, і контент тихо зламається (`specs` стане рядком замість масиву), хоча
кількість рядків у таблицях виглядатиме правильно.

**Диск Docker.** Якщо `migrate:fresh` падає з `3675 … as disk is full` або
Docker Desktop віддає `input/output error` (containerd `meta.db`) — віртуальний
диск Docker переповнений. Найчастіше винен `build cache` (десятки ГБ невикористаного):
`docker system df`, потім `docker builder prune -f` (образи й volumes не чіпає).
Захист із entrypoint у цьому випадку теж спрацьовує: експорт іде ДО стирання.

---

## Перевірка, що все на місці

```bash
docker compose exec app php artisan tinker --execute='
use App\Modules\Constructions\Models\Construction;
$c = Construction::where("slug","luxberry")->first();
$t = $c->translations->firstWhere("locale","uk");
printf("specs=%d stats=%d hero=%d gallery=%d progress=%d\n",
  count($t->specs), count($t->stats),
  $c->getMedia("construction_hero")->count(),
  $c->getMedia("construction_gallery")->count(),
  $c->progressEntries()->count());'
```

Очікувано (станом на поточний дамп):

```
specs=8 stats=7 hero=2 gallery=24 progress=12
```
