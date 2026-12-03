# План: перенесення контенту сторінки Intro (v3) у `settings.json`

> **Статус: етапи 1-5 та локалізація модалок повністю виконані.** Рішення після обговорення: (а) один файл —
> `settings.json`, окремий `intro.json` не робимо; (б) службові підписи форм —
> через i18n, а не через конфіг; (в) мови не зашиті — резолвер бере ті ключі,
> які є в JSON; (г) `TRANSLATIONS` видалено з коду, контент es/pt/zh (+ en з
> коментарів) винесено в
> [resources/s3d/examples/intro-landing.example.json](resources/s3d/examples/intro-landing.example.json)
> як довідковий зразок, що не читається в рантаймі.

**Мета:** контент лендінгу `intro` має редагуватись у JSON, як і решта s3d-модуля,
без правок JS. Зараз ~90% контенту зашито в
[defaultData_v3.js](resources/s3d/s3d/scripts/modules/intro/components_v3/defaultData_v3.js)
(1441 рядок) + частина захардкоджена прямо в модалках і футері.

---

## 1. Що є зараз (результат аналізу)

### 1.1 Ланцюг рендеру

```
index-app.js  →  settings.json (public/s3d/static/settings.json перекриває bundled)
                 ↓ window.externalS3dSettings
AppModel.updateFsm()  → config.intro = this.config.intro      (app.model.js:1719)
                 ↓
IntroModel (introModel.js:42-48)
     React.createElement(IntroPage_v3, {
         global_units : flatList,          // юніти з /api/v1/flats
         i18n,                             // i18next
         introSettings: this.config,       // ВЕСЬ fsm-config (містить .intro, .g_contacts)
         s3dConfig    : getConfig(),       // сирий settings.json
         scroller,
     })
                 ↓
IntroPage_v3.jsx:133   const d = DEFAULT_DATA({ units })   ← контент береться ЗВІДСИ
                 ↓
<HeroSection {...} /> <IntroSection {...} /> ... <FooterSection {...} />
```

### 1.2 Ключове спостереження — секції вже готові до конфігу

Усі 14 секцій (`HeroSection`, `IntroSection`, `StatsBar`, `ResidencesSection`,
`FeaturesSection`, `DesignQuote`, `AmenitiesSection`, `ExploreSection`,
`LocationSection`, `TeamSection`, `RegisterSection`, `StickyCtaBar`,
`FooterSection`, `UrgencyBanner`) — **чисті presentational-компоненти на props**.
Хардкоду тексту в них майже немає (єдині винятки — `HeroSection.jsx:156` «Scroll»
і футер, див. §1.5).

**Це означає, що самі секції правити не треба взагалі.** Достатньо змінити те,
_звідки_ `IntroPage_v3` бере об'єкт `d`.

### 1.3 Що вже конфігурується через `settings.json`

| Що | Звідки | Де читається |
| --- | --- | --- |
| Mapbox токен, координати, зум, маркери | `map.*` | `defaultData_v3.js:1412-1416` |
| Фонова музика лендінгу | `landing_music` | `defaultData_v3.js:1438` (зараз `null`) |
| Телефон у формі презентації | `g_contacts.global_number` | `IntroPage_v3.jsx:262` |
| `view_type` (`landing` / `single`) | `intro.view_type` | `introModel.js:26` |
| Прапор доступності flyby-кнопки | `flyby.1.outside` | `IntroPage_v3.jsx:322` |

Тобто механізм уже частково є — треба його доопрацювати до кінця.

### 1.4 Як влаштовані переклади зараз (проблема)

`defaultData_v3.js` містить об'єкт `TRANSLATIONS` (рядки 18-872, ~850 рядків) з
жорстко вшитими `es` / `pt` / `zh`. Мова визначається через
`document.documentElement.lang` (`getLang()`, рядок 12).

**Наслідок:** у цьому проєкті `config/app.php` має `supported_locales => ['uk','en']`,
`APP_LOCALE=uk`. Отже `getLang()` повертає `uk`, `TRANSLATIONS.uk` не існує →
лендінг **завжди** показує англійські плейсхолдери (`"Title"`, `"Subtitle"`,
`"Lorem ipsum..."`, `[Project name]`, `[min price]`). А es/pt/zh — це контент
чужого проєкту («123 Ocean»), який тут ніколи не показується.

### 1.5 Захардкоджений контент поза `defaultData_v3.js`

| Файл | Що зашито |
| --- | --- |
| [FooterSection.jsx](resources/s3d/s3d/scripts/modules/intro/components_v3/FooterSection.jsx) | `<h3>Register Your Interest</h3>` (~58), `<h3>Where Next?</h3>` (~188), «Legal disclaimers» (~182), google-maps URL на `320 Inlet Way` (~77) |
| [FactSheetModal.jsx:34-37](resources/s3d/s3d/scripts/modules/intro/components_v3/FactSheetModal.jsx#L34-L37) | title / description / ctaLabel / fine — дефолти в сигнатурі, `IntroPage_v3` їх взагалі не передає |
| [DisclaimerModal.jsx:30-38](resources/s3d/s3d/scripts/modules/intro/components_v3/DisclaimerModal.jsx#L30-L38) | заголовок, 3 абзаци lorem, лого — теж не передаються |
| [PresentationModal.jsx](resources/s3d/s3d/scripts/modules/intro/components_v3/PresentationModal.jsx) | заголовок/підзаголовок (~603), опції бюджету й термінів (259-268), брокерські питання, назва ICS-файлу `Tula-Presentation.ics` (504) |
| [PdfModal.jsx:75-76](resources/s3d/s3d/scripts/modules/intro/components_v3/PdfModal.jsx#L75-L76) | телефон `305.763.8250` за замовчуванням |
| [defaultData_v3.js:1072](resources/s3d/s3d/scripts/modules/intro/components_v3/defaultData_v3.js#L1072) | `hero.videoSrc` → `dev-3d-version4-us.smarto.com.ua/...` (чужий dev-домен) |
| [defaultData_v3.js:1245](resources/s3d/s3d/scripts/modules/intro/components_v3/defaultData_v3.js#L1245), 1015-1029 | URL 3D-турів → `apartment-tours.smartorange.com.ua` |
| [defaultData_v3.js:6-9](resources/s3d/s3d/scripts/modules/intro/components_v3/defaultData_v3.js#L6-L9) | база картинок: `framerusercontent.com` на localhost, `/s3d/images/intro-v3/` на проді |

### 1.6 Знайдені баги (виправити попутно)

1. **`IntroPage_v3.jsx:130`** — `mergeData(DEFAULT_DATA, data)` закоментовано, проп
   `data` ігнорується, сама функція `mergeData` (43-61) мертва.
2. **`IntroPage_v3.jsx:453` і `459`** — проп `onCta` у `<ExploreSection>` передано
   **двічі**; другий перекриває перший, тому `explore.tourUrl` ніколи не
   спрацьовує, кнопка завжди веде на flyby.
3. **`normalizeFooter` (IntroPage_v3.jsx:74-109)** губить поля, які є в даних:
   `footer.registerTitle`, `footer.whereNextTitle`, `salesGallery.mapsUrl`,
   `project.note` (є в `projectLines`, ок), — саме через це футер має хардкод.
4. **`urgency.message` / `stickyCta.text`** в англійському дефолті містять літерали
   `[Number of units]`, `[min price]`, `[max bedrooms]` — підстановка є **тільки**
   в es/pt/zh (через функції), англійська версія показує плейсхолдери як текст.
5. Робочі `console.log` у `IntroPage_v3.jsx:131`, `defaultData_v3.js:875`,
   `introModel.js:50`, `IntroPage_v3.jsx:161-162`.

---

## 2. Цільова архітектура

### 2.1 Де живе конфіг

Новий блок **`intro.landing`** у `settings.json` — всередині вже наявного `intro`
(там уже є `view_type`, `bg_url`, `video_url` для варіанта `single`).

Редагувати треба **обидві** копії (правило з `s3d-config` skill):
- `public/s3d/static/settings.json` — жива, підтягується по HTTP, **повністю
  замінює** bundled-копію (не мержиться!), правки діють одразу без білду;
- `resources/s3d/static/settings.json` — bundled fallback, потребує `npm run build`.

### 2.2 Форма ключів = поточна форма даних

Ключі в JSON **називаються так само**, як зараз у `DEFAULT_DATA` (camelCase:
`ctaLabel`, `imageSrc`, `titleEm`, `badgeVariant`). Тоді:

- жоден компонент секції не треба чіпати;
- `defaultData_v3.js` перетворюється на тонкий шар «дефолти + мерж конфігу»;
- ніякого шару мапінгу імен, який доведеться підтримувати.

### 2.3 Локалізація — конвенція проєкту

Як у `manager_info`, `pinsInfo`, `map.markers`, `menu_tours_list` — локалізований
рядок є об'єктом:

```json
"ctaLabel": { "en": "Schedule a Presentation", "uk": "Записатись на презентацію" }
```

Резолвер — за зразком
[`MapboxBlock.getLocalizedField`](resources/s3d/s3d/scripts/modules/flat/mapBox/MapboxBlock.js#L974):
`value[lang] ?? value.en ?? fallback`. Звичайний рядок теж приймається (зворотна
сумісність + для нелокалізованих полів на кшталт `imageSrc`).

Масиви рядків локалізуються як `{ "en": [...], "uk": [...] }` (напр. `paragraphs`),
масиви об'єктів — як звичайний масив, у якому локалізовані **поля** всередині.

### 2.4 Динамічні значення — токени

Замість функцій-шаблонів у `TRANSLATIONS` — плейсхолдери, які підставляються
після мержу в **будь-якому** рядку конфігу:

| Токен | Джерело |
| --- | --- |
| `{unitsCount}` | `units.length` |
| `{minPrice}` | `minPriceFormatted` (`$1.6M`) |
| `{minBedrooms}` / `{maxBedrooms}` | обчислення по `units` |
| `{projectName}` | `i18n.t('project_name')` |
| `{year}` | поточний рік (для copyright) |

Це заодно лікує баг §1.6.4.

### 2.5 Розподіл «контент vs. UI-підписи»

Відповідно до правила трьох видів контенту з [CLAUDE.md](CLAUDE.md):

- **`settings.json`** → усе, що змінюється від проєкту до проєкту: заголовки,
  описи, картки, картинки, телефони, адреси, діапазони бюджету, типи зустрічей,
  слоти часу, URL турів.
- **`static/language/{uk,en}.json` (i18n)** → службові підписи інтерфейсу форм,
  які однакові для всіх проєктів: «Back», «Select an option», «Full Name»,
  «Scroll», «Legal disclaimers», тексти помилок валідації.

Не змішувати: інакше кожен новий проєкт мусить перекладати кнопку «Назад» у JSON.

---

## 3. Карта: секція → ключ конфігу

Повна схема (`intro.landing.*`). Скорочено: `L` = локалізований рядок
(`{en, uk}` або просто рядок).

```jsonc
"intro": {
  "view_type": "landing",
  "landing": {
    "imagesBase": "/s3d/images/intro-v3/",   // заміна хардкоду defaultData_v3.js:6-9

    "urgency":   { "message": L },                     // підтримує {unitsCount}, {minPrice}
    "nav":       { "logoSrc": "", "logoAlt": L,
                   "links": [ { "label": L, "href": "#features" } ] },
    "hero":      { "videoSrc": "", "imageSrc": "", "imageAlt": L, "address": L,
                   "title": L, "titleEm": L, "description": L,
                   "primaryCta": L, "secondaryCta": L, "exploreTarget": "features" },
    "intro":     { "label": L, "title": L, "titleEm": L,
                   "paragraphs": { "en": [], "uk": [] }, "ctaLabel": L,
                   "images": [ { "src": "", "alt": L } ] },
    "stats":     { "items": [ { "num": "{unitsCount}", "label": L } ] },
    "residences":{ "label": L, "title": L, "subtitle": L, "ctaLabel": L,
                   "cards": [ { "imageSrc": "", "imageAlt": L, "badge": L,
                                "badgeVariant": "default|limited",
                                "label": L, "title": L, "detail": L, "price": L } ] },
    "features":  { "label": L, "title": L,
                   "cells": [ { "imageSrc": "", "label": L } ],
                   "items": [ { "title": L, "body": L } ] },
    "designQuote": { "imageSrc": "", "imageAlt": L, "label": L,
                     "title": L, "quote": L, "cite": L },
    "amenities": { "heroImageSrc": "", "heroImageAlt": L, "heroLabel": L,
                   "heroTitle": L, "heroTitleEm": L,
                   "cards": [ { "imageSrc": "", "title": L, "body": L } ],
                   "items": [ { "title": L, "body": L } ] },
    "explore":   { "label": L, "title": L, "subtitle": L, "ctaLabel": L,
                   "tourUrl": "", "ctaAction": "flyby",   // "flyby" | "tour"
                   "cards": [ { "id": "", "imageSrc": "", "title": L,
                                "type": L, "tourUrl": "" } ] },
    "location":  { "label": L, "title": L, "description": L,
                   "cards": [ { "imageSrc": "", "label": L } ],
                   "distances": [ { "place": L, "dist": L } ] },
    "team":      { "label": L, "title": L, "subtitle": L,
                   "members": [ { "role": L, "firm": L, "desc": L } ] },
    "register":  { "label": L, "title": L, "titleEm": L, "body": L,
                   "ctaLabel": L, "phone": "", "phoneHref": "", "fine": L },
    "stickyCta": { "text": L, "ctaLabel": L },

    "footer":    { "logoSrc": "", "logoAlt": L, "tagline": L, "copyright": L,
                   "registerTitle": L, "whereNextTitle": L, "disclaimer": L,
                   "salesGallery": { "label": L, "line1": L, "line2": L, "mapsUrl": "" },
                   "project":      { "label": L, "line1": L, "line2": L, "note": L },
                   "salesTeam":    { "label": L, "phone": "", "phoneHref": "",
                                     "email": "", "hours": L },
                   "navLinks": [ { "label": L, "href": "" } ],
                   "legal":    [ { "label": L, "href": "" } ],
                   "ctaLabel": L },

    // ── модалки ──
    "presentation": { "title": L, "subtitle": L, "galleryAddress": L,
                      "phone": "", "phoneHref": "", "tourUrl": "",
                      "times": [ "9:00 AM" ],
                      "meetingTypes": [ { "id": "", "label": L, "description": L,
                                          "imageSrc": "" } ],
                      "budgetOptions":   { "en": [], "uk": [] },
                      "timelineOptions": { "en": [], "uk": [] },
                      "icsFileName": "presentation.ics" },
    "factSheet":  { "title": L, "description": L, "ctaLabel": L, "fine": L,
                    "fileUrl": "" },
    "disclaimer": { "title": L, "paragraphs": { "en": [], "uk": [] }, "logo": "" },
    "mapModal":   { "markerTitle": L, "markerSubtitle": L,
                    "directionsOptions": [ { "label": L, "subtitle": L,
                                             "url": "", "mode": "drive" } ] }
    // координати/токен/маркери лишаються в кореневому `map` (вже працює)
  }
}
```

Правило мержу: **об'єкти мержаться поглиблено, масиви замінюються цілком** (як у
наявній `mergeData`). Тобто задав 3 картки замість 4 — буде 3.

---

## 4. Етапи впровадження

### Етап 1 — інфраструктура (без зміни зовнішнього вигляду)

Новий файл `resources/s3d/s3d/scripts/modules/intro/components_v3/introConfig.js`:

- `resolveLocale(node, lang)` — рекурсивно перетворює `{en, uk}` → рядок/масив;
- `deepMerge(base, override)` — об'єкти вглиб, масиви заміною;
- `interpolate(tree, tokens)` — підстановка `{unitsCount}` тощо у всі рядки;
- `buildIntroData({ units, config, lang, i18n })` — склеює все й повертає той
  самий об'єкт `d`, що й зараз.

`defaultData_v3.js`:
- `DEFAULT_DATA` лишається як **набір плейсхолдерів-дефолтів** (та сама форма) —
  щоб лендінг не ламався, коли `intro.landing` відсутній;
- `TRANSLATIONS` поки **не чіпаємо** (видалення — етап 5).

`IntroPage_v3.jsx`:
- `const d = buildIntroData({ units, config: s3dConfig?.intro?.landing, lang, i18n })`.

**Критерій готовності етапу:** `intro.landing` ще не існує в JSON → сторінка
виглядає **байт-у-байт** як зараз.

### Етап 2 — наповнення JSON

1. Одноразовий скрипт (у scratchpad, не в репо) друкує поточний результат
   `DEFAULT_DATA` + весь `TRANSLATIONS` у форматі нової схеми — щоб es/pt/zh
   контент не загубився, а осів у JSON як `{en, es, pt, zh}`.
2. Отриманий блок вставляємо в **обидві** копії `settings.json`.
3. Заповнюємо реальний `uk` + `en` контент проєкту (заміна плейсхолдерів
   `[Project name]`, lorem-ipsum, «123 Ocean», адрес Palm Beach).
4. Валідація JSON (`python -m json.tool`) — файл ручний, кома легко ламає.

### Етап 3 — модалки й футер

- `IntroPage_v3` починає **передавати** пропси у `FactSheetModal`,
  `DisclaimerModal`, `MapModal`, `TourModal`, `PresentationModal`, `PdfModal`.
- `normalizeFooter` перестає губити `registerTitle` / `whereNextTitle` /
  `mapsUrl`; `FooterSection` отримує їх пропсами замість хардкоду.
- `PresentationModal` / `PdfModal`: `budgetOptions`, `timelineOptions`,
  `meetingTypes`, `times`, `galleryAddress`, `icsFileName` — з конфігу.

### Етап 4 — службові підписи в i18n

Переносимо UI-копію форм і футера в `static/language/uk.json` + `en.json`
(namespace `intro.*`, який уже існує) і замінюємо літерали на `i18n.t(...)`.
Стосується `PresentationModal`, `PdfModal`, `TourModal`, `HeroSection` («Scroll»),
`FooterSection` («Legal disclaimers»).

### Етап 5 — прибирання

- видалити `TRANSLATIONS` (рядки 18-872) — після підтвердження, що етап 2 переніс
  весь контент;
- видалити мертву `mergeData` + невикористаний проп `data` (`IntroPage_v3.jsx:43-61, 123`);
- прибрати дубль `onCta` в `<ExploreSection>` (баг §1.6.2), замінити на `ctaAction`;
- прибрати `console.log`;
- **оновити [resources/s3d/README.md](resources/s3d/README.md)** — розділ `## intro`
  (зараз рядки 56-61) розписати під нову схему; згадати `intro.landing` у
  `.claude/skills/s3d-config/SKILL.md`.

---

## 5. Ризики й рішення

| Ризик | Рішення |
| --- | --- |
| `public/s3d/static/settings.json` **замінює** bundled повністю. Якщо додати `intro.landing` лише в один файл — на іншому середовищі його не буде | Правити обидві копії синхронно (етап 2, крок 2) |
| Розмір: settings.json уже 78 KB, вантажиться на кожному відкритті `/3d`. Повний intro-контент на 2 мови додасть ~30-50 KB | Прийнятно (один файл = одна ментальна модель). Альтернатива, якщо розмір стане проблемою: окремий `public/s3d/static/intro.json`, що фетчиться лише при `view_type: "landing"` — але це вже друга точка правди |
| Ламкий ручний JSON | Валідація на етапі 2 + `_faq`-ключі (конвенція проєкту) з підказками допустимих значень |
| Локаль `uk` зараз не має контенту взагалі (§1.4) | Після етапу 2 `uk` стає першокласною мовою; `en` лишається fallback-ом у резолвері |
| Адмінки для `settings.json` у проєкті **немає** (перевірено: жоден Filament-ресурс його не читає) | Поза скоупом. Якщо потрібне редагування з `/admin` — це окремий етап: Filament-сторінка, що пише JSON у `public/s3d/static/settings.json` |

---

## 6. Як перевіряти

1. `npm run dev` (або `npm run build` — потрібен тільки для bundled-копії).
2. Відкрити `/3d?type=intro`.
3. У консолі `window.externalS3dSettings` — має бути об'єкт (тоді виграла
   `public`-копія) і містити `intro.landing`.
4. Перемкнути `APP_LOCALE` `uk` ↔ `en` — контент має перемикатися.
5. Перевірити токени: лічильник юнітів в `urgency` / `stickyCta` / `stats`
   підставляється числом, а не `[Number of units]`.
6. Перевірити, що при **видаленому** `intro.landing` сторінка не падає (працюють
   дефолти-плейсхолдери).

---

## 7. Що лишилось

- ~~**Підписи полів `PresentationModal`/`PdfModal`** («Are you working with a
  broker?», «Full Name», «Select an option») — досі літерали в JSX. Каркас під
  i18n уже є (`intro.*` namespace), але це ~40 рядків у двох великих формах;
  окремим проходом.~~ *(Виконано)*
- **Адмінка для `settings.json`** — у проєкті її немає взагалі, файл редагується
  руками. Якщо треба редагувати з `/admin` — це окрема Filament-сторінка.

## 8. Обсяг робіт

| Етап | Файли | Оцінка |
| --- | --- | --- |
| 1. Інфраструктура | `introConfig.js` (новий), `defaultData_v3.js`, `IntroPage_v3.jsx` | ~250 рядків |
| 2. Наповнення JSON | 2 × `settings.json` | ~600-900 рядків JSON |
| 3. Модалки + футер | 6 `.jsx` | ~150 рядків правок |
| 4. i18n-підписи | 5 `.jsx` + 2 `.json` | ~80 рядків |
| 5. Прибирання + доки | `defaultData_v3.js` (-850), `README.md`, `SKILL.md` | видалення |

Етапи 1-2 дають основну цінність і самодостатні — 3-5 можна робити окремо.
