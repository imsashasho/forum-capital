# 1. Аудит поточного стану ШІ-консьєржа

## 1.1 Бекенд (Laravel)

Маршрути (`app/Modules/ThreeD/routes/web.php`, під `EnsureThreeDEnabled` +
`throttle:api`):

- `GET /api/v1/ai-agent/history`
- `POST /api/v1/ai-agent/chat`
- `POST /api/v1/ai-agent/feedback`

Все йде через `ThreeDAiAgentController` → `ThreeDAiAgentService` →
Anthropic Messages API напряму (без SDK, з `cache_control: ephemeral` на
контексті/системному промпті/історії — це вже правильно зроблено для
здешевлення).

**Ключові факти:**

- **Історія чату — тільки в сесії Laravel**, не в БД. Модель
  `ThreeDAiAgentChatMessage` існує, таблиця `three_d_ai_agent_chat_messages`
  — ні (міграції немає). Тобто зараз неможливо: (a) побачити транскрипти в
  адмінці, (b) прив'язати розмову до ліда/CRM, (c) відновити історію на іншому
  пристрої чи після очищення cookies.
- **Контекст будується раз на сесію** (`ThreeDAiAgentService::ensureContextInHistory`)
  і кешується у `cache_control: ephemeral` — це `ThreeDAiAgentContextBuilder::build()`:
  - `sitemap` — з адмінки (`sitemap_json`, зараз порожній за замовчуванням).
  - `project` — вибірка **13 конкретних ключів** з `resources/s3d/static/settings.json`
    (`filter`, `flat`, `flyby`, `flat_description_2`, `g_contact_advantaged_list`,
    `g_contacts`, `manager_info`, `menu_brochure_link`, `menu_tours_list`,
    `pinsInfo`, `project_google_map_location`, `show_phoneNumber`,
    `social_media_links`, `project_description`).
  - `filter_bounds` — **обчислюється наживо** з `ThreeDService::getFlats()`
    (реальні min/max по числових полях, реальні унікальні значення по
    checkbox-полях) — це добре зроблено, бот ніколи не вигадує межі фільтра.
- **Системний промпт** (`ThreeDAiAgentSetting::defaultSystemPrompt()`, ~250
  рядків) вже описує 9 intent'ів, правила мерджу/скидання фільтрів
  ("Search Continuity Detection"), явну обробку непідтримуваних фільтрів
  ("Unsupported Filter Requests" — 3 випадки + змішані критерії), мову
  відповіді (EN/UK/RU), заборону вигадувати дані. Це вже досить зріла
  промпт-інженерія, апгрейд має **розширювати**, а не переписувати з нуля.
- **API-ключ**: DB-поле перемагає, інакше `config('services.anthropic.api_key',
  env('AI_AGENT_API_KEY'))` — але `config/services.php` не має ключа `anthropic`,
  тож `env()`-шлях мовчки ламається після `config:cache` в проді. Дрібний, але
  реальний операційний ризик.
- **Відомий баг**: `ThreeDPageController::index()` не передає `aiAgentConfig` у
  view — тому `accent_color_1/2` і `voice_lang`, редаговані в адмінці, ніколи
  не доходять до фронтенду (blade падає на `??` дефолти). Голосовий ввід
  завжди слухає `uk-UA`, навіть якщо в адмінці стоїть інше.

## 1.2 Мапінг intent → legacy-відповідь (`ThreeDAiAgentService::mapIntentToLegacyResponse`)

LLM повертає `{"intent","entities","message"}`. PHP конвертує це у legacy-форму
`{action, page, id, build, section, floor}`, але **обробляє явно лише**:
`open_page`, `select_apartment`, `contact_request`, `ask_question`,
`search_apartment` (просто `action: none`). Інші 4 intent'и зі списку
пріоритету промпта (`show_infrastructure`, `selected_apartment_amenities`,
`interactive_flyby_masterplan`, `unknown`) падають у `default → action: none`.

**Це не баг** — фронтенд насправді перемикається напряму по
`res.intent_data.intent` (об'єкт `intentHandlers` у `script.js`), а не по
legacy `action`. Legacy-поле зараз використовується лише як допоміжне для двох
кейсів (`favourites`, `floor-found`). Але це означає, що **в системі існує два
паралельні способи роутити intent** (legacy `action/page/id` і прямий
`intent_data.intent`) — плутанина для будь-кого, хто додаватиме нові intent'и.
Варто прибрати legacy-шар при апгрейді (див. файл 06).

## 1.3 Фронтенд — `public/modules/ai-agent/*` (НЕ через Vite, статичні файли)

- `script.js` — основна логіка: рендер відповіді, обробка `intentHandlers` (по
  одному хендлеру на кожен intent), капчур `locationContext` (де користувач
  зараз — сторінка квартири, тип сторінки), кнопки-дії, фідбек (лайк/дизлайк
  + форма коментаря → зовнішній `analytics_url`).
- `chat-ui.js` — UI-клас `ModernChatUI`: відкриття/закриття, автоскрол, typing-
  анімація, **голосовий ввід** (`SpeechRecognition`, автовідправка через 1.5с
  тиші), тултіпи, стартові питання.
- `wake-word.js` — окремий wake-word listener (не читав детально, є в бандлі).
- `ui-helpers.js` — форматування відповіді LLM у HTML: **лінки/email/телефони
  автоматично стають tappable-чіпами**, весь текст екранується (LLM не може
  інʼєктити розмітку) — це вже дуже добре зроблено.
- `sphere-toggle.js` — 3D-іконка перемикача (CDN `three.min.js`).

### ⚠️ Головна структурна проблема: пряма зв'язка з `window.s3dSpinhouse`

`script.js` у `intentHandlers` **напряму** звертається до внутрішнього
`AppModel`-інстансу s3d-модуля (`window.s3dSpinhouse`, той самий об'єкт, що й
`app.model.js` навмисно виставляє як debug-хук):

- `s3dSpinhouse.updateFsm(...)` — навігація по FSM (це ще відносно ОК, це і є
  головна точка входу за задумом `s3d`).
- `s3dSpinhouse.highlightFlybySvgElements$.next(true)` — **напряму штовхає
  значення в приватний RxJS BehaviorSubject** AppModel.
- `s3dSpinhouse.typeSelectedFlyby$.next('flat')` — те саме.
- `s3dSpinhouse.filter.configProject[filterKey]` — читає **внутрішню
  конфігурацію DOM-елементів фільтра** (`fieldConfig.elem.forEach(el => el.checked
  = false)`) — це вже не "публічний API", це порпання в DOM-обвʼязці фільтра.
- `s3dSpinhouse.filter.changeFilterProgramatically()`,
  `s3dSpinhouse.filter.filterFlatStart()`, `s3dSpinhouse.filter.resetFilter()`.
- `s3dSpinhouse.getFlybysList()`, `s3dSpinhouse.getInfrastructurePolygonsList()`,
  `s3dSpinhouse.getFlat(id)`, `s3dSpinhouse.floorList$.value`,
  `s3dSpinhouse.getParamDefault()`, `s3dSpinhouse.config.pinsInfo`.

Це саме та зв'язка, яку користувач попросив розірвати. Наслідки:

1. Будь-який рефакторинг `AppModel` (перейменування стріму, зміна форми
   `filter.configProject`, зміна сигнатури `updateFsm`) **мовчки ламає чат**,
   і навпаки — ніхто, хто рефакторить `s3d`, не здогадається перевірити
   `public/modules/ai-agent/script.js`, бо це інша тека, інший білд
   (не-Vite), інший "модуль" з точки зору репозиторію.
2. Немає жодного контракту/версії — нові фічі чату (напр. "поверни ракурс")
   змушені будуть так само лізти в нові внутрішні деталі `s3d`/`s3d2`
   (RxJS-стріми слайдера, GSAP-таймлайн), поглиблюючи зв'язку.
3. `resources/s3d/CLAUDE.md` прямо попереджає: `s3d` — це вендор-імпорт з
   іншого репо, з активним рефакторингом (`s3d` → `s3d2` міграція в процесі).
   Чим глибше чат вросте у `s3d`-конкретику, тим дорожче буде та міграція.

Детальний план розв'язки — у [03-decoupling-architecture.md](03-decoupling-architecture.md).

## 1.4 Що вже добре і варто зберегти без змін

- Кешування контексту через `cache_control: ephemeral` — правильна економія.
- `filter_bounds` рахується наживо з реальних квартир — бот ніколи не бреше
  про діапазони.
- Розділ системного промпту "Unsupported Filter Requests" (3 явні кейси +
  змішані критерії) — точно те, що потрібно масштабувати на Q&A-теми з
  еталонної таблиці (файл 04).
- Санітизація відповіді LLM на фронтенді (`escapeAiChatHtml`, чіпи для
  лінків/email/телефонів) — LLM фізично не може інʼєктити HTML.
- Voice input + wake word вже реалізовані — не потрібно перевинаходити.
- Фідбек-механізм (лайк/дизлайк + коментар → зовнішня аналітика) вже є.
