# 4. Вимоги до підготовки та форматування інформації про проєкт

Найбільша прогалина з файлу 02 — категорія Q&A (Building/Location/Fees/
Financing/Investor, ~40 рядків еталонної таблиці). Причина не в коді, а в
тому, що **немає джерела фактів** — контекст сьогодні збирається виключно з
UI-конфіга (`settings.json`) і живих даних квартир (Devbase), жодне з яких не
призначене зберігати "коли здача", "які HOA fees", "хто забудовник".

## 4.1 Пропозиція: окрема "База знань" (Knowledge Base), не розширення `settings.json`

`settings.json` — це **конфігурація вигляду й поведінки** in'єра (per
`resources/s3d/CLAUDE.md`), не місце для фактажу про проєкт. Змішувати їх —
означає, що контент-менеджер редагує JSON-файл, від якого залежить рендер
UI, щоб поправити один факт про дедлайн будівництва — ризиковано і не
відповідає власним трьом стратегіям контенту з `CLAUDE.md` (розділ "Три
види контенту").

Правильний патерн за конвенцією цього репозиторію — **варіант "Dynamic DB
content with translations"** (як `News`/`Constructions`): список записів,
кожен окремо редагований, з `{model}_translations`-таблицею для
мультимовності. Пропоную нову сутність усередині модуля `ThreeD`:

```
three_d_ai_agent_knowledge_entries
  id, topic (unique slug), category (enum: building|location|pricing|fees|
  financing|amenities|investor|unit_specs|reservation), always_escalate (bool),
  is_active (bool), sort_order (int)

three_d_ai_agent_knowledge_entry_translations
  entry_id, locale, question_examples (text, довідково для адміна),
  answer (text)
```

+ Filament-ресурс (список, групування по `category`, inline-переклад — той
самий UX, що вже є для `News`/`Constructions`).

### Чому не JSON-блоб на синглтоні (як `ThreeDAiAgentSetting`)

Бо кількість фактів зростатиме (~45 тем зі стартового списку нижче, і буде
більше), кожен факт має свій життєвий цикл (додати/деактивувати/поправити),
і адміну зручніше редагувати список карток, ніж один величезний textarea з
JSON, як зараз `sitemap_json`.

## 4.2 Як це потрапляє в контекст LLM

`ThreeDAiAgentContextBuilder::build()` додає новий блок `knowledge_base`:
компактний масив `{topic, category, answer}` (тільки активні записи,
локалізовані під поточну `app()->getLocale()`), поряд із вже існуючими
`filter_bounds`/`sitemap`/`project`. Оскільки контекст і так кешується через
`cache_control: ephemeral` на весь сеанс — додавання ще ~45 коротких фактів
не створює відчутного здорожчання (одноразова оплата на сесію, не на кожне
повідомлення), тож **не потрібно** ускладнювати систему "підвантаженням по
запиту" — досить завжди віддавати повний активний список.

Системний промпт отримує нове явне правило (дзеркало вже існуючого розділу
"Unsupported Filter Requests"):

> **Unsupported/Unknown Topic Requests** — якщо тема питання користувача не
> має відповідного запису в `knowledge_base` (за `topic` або очевидним
> синонімом), НЕ вигадуй відповідь. Використовуй `ask_question` з
> `need_contact=true` і чесно скажи, що уточниш це в менеджера. Якщо запис
> є, але `always_escalate=true` — дай факт з `answer`, але завжди додай
> запрошення підтвердити деталі з менеджером (для юридично чутливих тем).

## 4.3 Стартовий перелік тем (topic slugs)

Беремо один в один із колонки "Bot Action" еталонної таблиці (`qa.answer('...')`)
— це вже готова, продумана таксономія, яку не треба вигадувати заново. Її
варто звірити з `Legend`-листом ("Applies To") і **пропустити нерелевантні
для типу цього проєкту** (Condo / Townhome / Gated Community — див. відкрите
питання у файлі 06, зараз невідомо, який це тип).

| category | topics (slug) |
| --- | --- |
| `building` | `developer`, `developer_portfolio`, `delivery_date`, `construction_status`, `total_units`, `architect`, `interior_designer`, `pet_policy`, `hoa_governance`, `gated_status`*, `security`*, `total_homes`*, `mgmt_company`* |
| `location` | `nearby_pois`, `airport_distance`, `schools`, `walkability`, `waterfront_access` |
| `pricing` | `price_per_sqft`, `pricing_policy` |
| `fees` | `hoa_fees`, `hoa_coverage`, `cdd_fees`*, `closing_costs`, `property_tax` |
| `financing` | `preferred_lenders`, `deposit_structure` |
| `amenities` | `amenities_list`, `concierge`†, `pool_heated`, `courts`*, `golf`*, `amenity_access`, `marina`* |
| `investor` | `rental_potential`, `str_policy`, `contract_assignment`, `owner_occupied_pct`, `rental_mgmt`, `delay_policy`, `escrow_info`, `permit_status` |
| `unit_specs` | `ceiling_height`, `appliances`, `standard_finishes`, `customization`, `parking`, `private_elevator`†, `smart_home`, `energy_certification`, `yard`‡, `garage`‡ |
| `reservation` | `deposit_amount`, `deposit_refund_policy`, `hold_duration`, `agent_required`, `post_reservation_process`, `purchase_agreement_timeline`, `design_selection_process` |

`*` — лише для Gated Community. `†` — лише для Condo. `‡` — лише для
Townhome/Gated. Решта — `All`.

Рекомендую за замовчуванням позначити `always_escalate=true` для всього
блоку `investor` (переуступка контракту, ескроу, дозволи — юридично чутливий
контент, факт можна дати, але з обов'язковим "уточніть у менеджера") і для
`hoa_governance`, `pricing_policy` (переговори по ціні) — це радше
рекомендація власнику продукту, ніж жорстка вимога.

## 4.4 Хто й як наповнює базу знань

**Рішення (файл 06, §6.2)**: чорновик готує Claude на основі вже наявного
контенту сайту (`project_description`, `manager_info`, `menu_brochure_link`,
`flat_description_2`, публічні сторінки), клієнт/менеджер проєкту потім
редагує й доповнює. Це окремий наступний крок після затвердження цього
плану (зараз — лише аналіз). Загальні вимоги до чернетки нижче лишаються
чинними незалежно від того, хто пише перший варіант:

- **Не дублювати** те, що вже публічно доступне деінде на сайті
  (`manager_info`, сторінка контактів, брошура) — для таких тем краще
  короткий факт + посилання, ніж переписаний текст.
- Кожен запис — 1-3 речення, той самий тон, що заданий у системному промпті
  ("тепло, як консультант, без маркетингового наповнювача, без emoji").
- Мультимовність — **не хардкодити EN/UK/RU**. Поточний системний промпт
  (`ThreeDAiAgentSetting::defaultSystemPrompt()`) захардкоджує саме ці три
  мови в розділі "Supported Languages", хоча `resources/s3d/static/language/`
  реєструє 7 локалей (`en, es, he, pt, uk, uz, zh`), а
  `app_supported_locales()`/`app_primary_locale()` — це єдине джерело правди
  для того, які локалі реально активні в конкретному деплої (`CLAUDE.md`
  прямо попереджає не вважати uk/en універсальними). **Перед наповненням
  бази знань — перевірити активні локалі цього проєкту** і завести переклади
  саме під них; заодно системний промпт варто генерувати мову-список
  динамічно з `app_supported_locales()`, а не текстом у промпті.
- Юридично чутливі теми (`investor.*`, частина `fees`/`financing`) — варто
  дати на рев'ю юристу/власнику проєкту перед публікацією, а не писати
  "правдоподібно" редактором контенту.

## 4.5 Вимоги до якості даних квартир (окремо від Knowledge Base)

Це не про Knowledge Base, але напряму впливає на точність відповідей чату,
тож фіксую тут: `ThreeD/CLAUDE.md` вже документує, що `ThreeDService::getFlats()`
**хардкодить** `adress`, `discount`, `bedrooms`, `garages`, `pool` як
однакові константи для всіх квартир незалежно від реальних CRM-даних. Доки
це так — будь-яка команда з еталонної таблиці на кшталт "квартира з гаражем
на 2 машини" чи "покажи домівки з басейном" технічно відпрацює (фільтр
спрацює), але дасть **системно неправдиву** відповідь для всіх, крім
дефолтного значення. Це не завдання ШІ-чату — це передумова в
`ThreeDService::getFlats()`, яку варто виправити до/паралельно з апгрейдом
чату, інакше апгрейд intent'ів по цих полях буде розширювати брехню, а не
цінність.

## 4.6 Вимоги до `sitemap_json` і `pinsInfo` (уточнення до вже існуючих механізмів)

- `sitemap_json` (в адмінці) — зараз порожній за замовчуванням (закоментовані
  приклади в `defaultSitemapJson()`). Для роботи `open_page`-intent'у він має
  бути реально заповнений під конкретний проєкт (`plannings`, `favourites`,
  `contacts`, `contact-form` тощо) — це операційна, не архітектурна вимога:
  перевірити при увімкненні чату на новому проєкті.
- `pinsInfo` (у `settings.json`) — вже найкраще спрацьований механізм
  (Amenity-категорія, файл 02). Вимога до контенту: кожен пін має
  `title` на кожну активну локаль, і якщо він фізично присутній на обльоті —
  прив'язку `flyby/side/controlPoint`, інакше кнопка "показати на
  мастерплані" в чаті не зʼявиться навіть за наявності інформації про
  зручнення.
