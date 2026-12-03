# 3. Відв'язка ШІ-чату від внутрішностей s3d — архітектура API-прошарку

Це найважливіша структурна вимога апгрейду (за прямим побажанням власника
продукту): **ШІ-чат і 3D-модуль не можна сильно зв'язувати**. Якщо чату
потрібна нова можливість керування обльотом — вона має зʼявитись як окремий,
задокументований метод, а не як черговий прямий виклик у внутрішній стан
`AppModel`.

## 3.1 Принцип

```
ДО (зараз):
  public/modules/ai-agent/script.js
      → напряму викликає window.s3dSpinhouse.highlightFlybySvgElements$.next(true)
      → напряму читає window.s3dSpinhouse.filter.configProject[key].elem
      → напряму викликає window.s3dSpinhouse.updateFsm({...40-field config...})

ПІСЛЯ (ціль):
  public/modules/ai-agent/script.js
      → викликає window.S3DAiBridge.highlightFlats(ids)
      → викликає window.S3DAiBridge.applyFilter({...}, {merge: true})
      → викликає window.S3DAiBridge.goToFlyby({flyby, side, controlPoint})

  resources/s3d/s3d/scripts/modules/aiChatBridge.js   ← НОВИЙ файл, живе всередині s3d,
      → тільки тут дозволено торкатись AppModel/RxJS-стрімів/filter internals
      → компілюється звичайним Vite-білдом разом з рештою s3d
```

`AiChatBridge` — це той самий патерн, що вже застосований для Laravel-сторони
(`ThreeDAiAgentContextBuilder` ніколи не лізе в сирі Devbase-відповіді напряму
— він завжди йде через `ThreeDService`, тобто вже є "публічний API" між
AI-агентом і Devbase-інтеграцією). Треба той самий принцип застосувати на
фронтенді між AI-чатом і `s3d`.

## 3.2 Де живе бридж і чому саме там

- Файл: `resources/s3d/s3d/scripts/modules/aiChatBridge.js` (або `s3d2/`, якщо
  команда вважає це частиною нового шару — не критично, головне не в
  `public/modules/ai-agent/`).
- Ініціалізується в `index-app.js` **після** `app.init()`, отримує посилання
  на `app` (`AppModel`-інстанс) у своєму конструкторі — тобто має доступ до
  всього, до чого має доступ сьогоднішній `window.s3dSpinhouse`.
- Виставляється як **окремий** глобал: `window.S3DAiBridge = new AiChatBridge(app)`.
  `window.s3dSpinhouse` залишається (debug-хук, як і задокументовано в
  `resources/s3d/CLAUDE.md`), але це вже **не публічний контракт** — це
  внутрішній debug-доступ, ним AI-чат більше не користується.
- Компілюється разом зі звичайним `s3d`-Vite-бандлом → якщо хтось перейменує
  внутрішній метод `AppModel`, білд-помилка (або хоча б ревʼю) станеться
  **всередині `s3d`**, там, де людина й так рефакторить, а не в статичному
  JS-файлі іншого модуля, про який легко забути (саме так стався сьогоднішній
  розрив — `resources/s3d/CLAUDE.md` прямо попереджає про активну
  `s3d`→`s3d2`-міграцію).

## 3.3 Контракт: публічні методи бриджа

Побудовано на основі **аудиту всіх точок, де сьогоднішній `script.js` реально
торкається `window.s3dSpinhouse`** (файл 01, розділ 1.3). Кожен рядок нижче —
заміна одного конкретного місця в поточному коді.

### Навігація / перегляд

| Метод бриджа | Що робить | Замінює сьогоднішній прямий виклик |
| --- | --- | --- |
| `goToFlyby({ flyby, side, controlPoint, markedFlat })` | Перейти на обліт/сторону/кадр-зупинку, опційно підсвітити юніт | `updateFsm({type:'flyby', ...})` (кілька місць) |
| `goToFloor({ build, section, floor })` | Перейти на сторінку поверху | `updateFsm({type:'floor',...})` через кнопки `data-type="floor"` |
| `goToFlat(id)` | Відкрити сторінку конкретної квартири | `updateFsm({type:'flat', id})` |
| `goToPlanningsList()` | Список квартир (сітка) | `updateFsm({type:'plannings'})` |
| `goToFavourites()` | Обране/порівняння | `updateFsm({type:'favourites'})` |
| `goToDefault()` | Стартова сторінка/дефолтний стан | `updateFsm({...getParamDefault()})` |
| `highlightFlats(ids \| true \| false)` | Підсвітити конкретні юніти на обліті, або увімкнути/вимкнути підсвітку відфільтрованих | `highlightFlybySvgElements$.next(...)` |
| `setHighlightMode(type)` | Що саме підсвічувати (`'flat' \| 'floor'`) | `typeSelectedFlyby$.next(type)` |

### Обертання/зміна ракурсу обльоту — **новий функціонал для файлу 05**

| Метод бриджа | Що робить |
| --- | --- |
| `rotateFlyby(direction)` | `'next' \| 'prev'` — на один keyframe/controlPoint далі-ближче (замінює ручні кнопки `js-s3d__button-left/right`) |
| `rotateFlybyToControlPoint(controlPointIndex)` | Стрибок на конкретну "зупинку" в поточному обльоті |
| `spinFlyby({ durationMs })` | Програти автоматичне прокручування всього `numberSlide`-діапазону — новий UX-примітив під команди типу "поверни на 360" |
| `switchFlybySide(side)` | `'outside' \| 'inside'`, якщо в проєкту є обидва варіанти |

### Фільтр

| Метод бриджа | Замінює |
| --- | --- |
| `applyFilter(entities, { merge: boolean })` | Всю логіку `applyFilterValue` + `configProject[key].elem.forEach(...)` з `script.js` — **бридж сам знає**, як влаштований фільтр всередині, чат більше не читає DOM-елементи фільтра напряму |
| `resetFilter()` | `filter.resetFilter()` |
| `getFilterBounds()` | вже рахується на бекенді (`filter_bounds` у контексті) — фронтовий метод потрібен, лише якщо чат захоче звірити live-стан без нового запиту |

### Читання даних (тільки чисті, серіалізовані значення — жодних RxJS-обʼєктів назовні)

| Метод бриджа | Замінює |
| --- | --- |
| `getFlybysList()` | `getFlybysList()` (уже є на AppModel, бридж просто ре-експортує) |
| `getInfrastructurePoints()` | `getInfrastructurePolygonsList()` + `config.pinsInfo` (обʼєднані в один зручний список) |
| `getFlat(id)` | `getFlat(id)` |
| `getFloorList()` | `floorList$.value` |
| `getCurrentPageContext()` | Заміняє `captureLocationContext()` із `script.js`, яка зараз напряму читає `s3dSpinhouse.fsm.settings`/`getFlat` — бридж повертає готовий, стабільний обʼєкт `{pageType, flyby, side, floor, flatId, filters}` |

### Дії поза обльотом (форми, галерея, скрол)

| Метод бриджа | Замінює |
| --- | --- |
| `openContactForm(prefill)` | `document.querySelector('[data-open-form]')`-подібні кліки + ручне заповнення `[name="phone"]` тощо |
| `openGallery()` | `document.querySelector('[data-flat-gallery-fancybox]').click()` |
| `scrollToSection(sectionId)` | `document.querySelector('#map-root').scrollIntoView(...)` тощо — бридж мапить логічні `'location' \| 'gallery' \| 'brands' \| 'materials'` на реальні селектори, чат більше не знає CSS-селекторів `s3d` |
| `showFlatOnMasterplan(flatId)` | Комбінований виклик `updateFsm` + `highlightFlybySvgElements$.next(true)` (зараз дублюється в 3+ місцях `script.js` як inline-рядок) |

### Події (щоб чат міг реагувати на зміну сторінки, як зараз через `window.addEventListener('updateFsm', ...)`)

Залишити як є — `dispatchTrigger()`/`CustomEvent` вже є нейтральним,
задокументованим публічним механізмом у `s3d` (`resources/s3d/CLAUDE.md`,
розділ "Analytics & errors"). Це вже правильно спроєктовано, чіпати не треба
— просто задокументувати в контракті бриджа, які саме події й з якими
`detail`-полями чат може слухати.

## 3.4 Правило для будь-якої нової фічі чату

> Якщо для нової команди чату потрібні дані чи дія, яких немає в бриджі —
> **спершу додається метод у `AiChatBridge` (з юніт-тестом/смоук-тестом
> всередині `s3d`), і лише потім** `public/modules/ai-agent/script.js`
> викликає цей метод. Пряме звернення до `window.s3dSpinhouse.*` з
> `public/modules/ai-agent/*` після цього рефакторингу вважається
> порушенням архітектури й має відхилятись у код-рев'ю.

Те саме правило дзеркально застосовується на бекенді: якщо
`ThreeDAiAgentContextBuilder` потребує нових даних (наприклад, "факти про
проєкт" з файлу 04) — вони йдуть через новий метод сервісу
(`ThreeDService` або новий `ThreeDAiAgentKnowledgeService`), а не через прямий
`file_get_contents`/сирий Devbase-запит із контекст-білдера. Це вже так
зроблено сьогодні (`ThreeDAiAgentContextBuilder` не лізе в Devbase напряму,
йде через `ThreeDService::getFlats()`) — просто зафіксувати як явне правило,
щоб не розʼїхалось при додаванні Knowledge Base.

## 3.5 Побічний ефект: спрощення legacy-мапінгу

Файл 01 (розділ 1.2) зафіксував, що сьогодні існує два паралельні шляхи
роутингу — legacy `{action,page,id}` (з `ThreeDAiAgentService::mapIntentToLegacyResponse`)
і прямий `intent_data.intent` (яким реально керується `intentHandlers` у
`script.js`). Коли `intentHandlers` переписуються на виклики бриджа замість
прямих `window.s3dSpinhouse.*`, варто заодно **прибрати legacy-мапінг** на
бекенді й лишити тільки `{intent, entities, message}` — одне джерело правди
для роутингу, менше шансів на розсинхрон при додаванні нових intent'ів (файл
05 додає кілька нових).

## 3.6 Що НЕ змінюється

- `ThreeDAiAgentContextBuilder` → `ThreeDService` — межа вже правильна,
  чіпати не треба.
- Санітизація відповіді LLM на фронтенді (`ui-helpers.js`) — вже ізольована,
  бридж її не стосується.
- Сесійна модель запиту/відповіді (`POST /chat`) — бридж це фронтовий шар,
  бекенд-контракт не міняється цим документом (зміни бекенду — файли 04/05).
