# Аналіз невикористаних скриптів у `resources/s3d`

> **Статус: повторний аналіз 2026-08-18.** 76 файлів з попереднього списку вже
> видалено. Залишилось **20 кандидатів**. Кожен перевірений повторним запуском
> аналізатора + ручним `grep` по всьому `resources/s3d`.
> Аналіз від [index-app.js](../resources/s3d/s3d/scripts/index-app.js)
> з перевіркою реального використання binding'ів, а не лише факту `import`.

**Мета:** визначити, які `.js`/`.jsx` файли в `resources/s3d` більше не
підключені до застосунку і можуть бути видалені.

---

## 1. Методика

### 1.1 Чому просте "чи є `import`" не підійшло

Перша ітерація аналізу просто рекурсивно йшла за `import`-графом від
`index-app.js` (з урахуванням alias'ів `@s3d`, `@s3d2`, `@static` з
`vite.config.js`) і вважала файл "живим", якщо на нього десь є `import`.

Це дало хибний результат: `modules/templates/header/menu.js` та
`modules/templates/header/header.js` — обидва **імпортовані** в
`index-app.js`, але сам `resources/s3d/CLAUDE.md` прямо документує, що вони
"the v1 header" — імпортовані, але їхній рендер-виклик закоментований, реально
рендериться лише `s3d2_menu`/`header_2`. Тобто **факт `import` не означає
використання**.

### 1.2 Виправлена методика (v2)

Файл вважається "живим" лише якщо конкретна прив'язка (imported binding)
справді **використовується** десь у коді файлу, що імпортує — виклик,
JSX-тег, властивість об'єкта, spread (`...binding`) — а не лише сам рядок
`import`. Побудова графу — BFS від `index-app.js`, де перехід у файл
відбувається тільки через "живе" ребро.

Реалізація: [find-unused-s3d-scripts.cjs](find-unused-s3d-scripts.cjs)
(запуск: `node .ai-plans/find-unused-s3d-scripts.cjs` з кореня репо).

### 1.3 Три приховані баги, знайдені й виправлені по дорозі

Під час розробки аналізатора виявилися три помилки, які довелось послідовно
виправити (кожна підтверджена вручну на реальному коді):

1. **Нежадібний парсинг `import ... from`** "перестрибував" через сусідній
   `import 'path';` (side-effect, без `from`) до наступного `from`, зливаючи
   два різні імпорти в один спотворений запис і губля перший з них зовсім.
   Виправлено забороною символу `;` у clause між `import` і `from`.
2. **Плутанина spread-оператора з property access.** `...browserInfo()`
   (spread) і `config.header.logo` (звернення до властивості) обидва мають
   крапку прямо перед ідентифікатором, але означають протилежне — перше є
   використанням, друге ні. Виправлено розрізненням одинарної крапки (виняток)
   і потрійної (`...`, не виняток).
3. **Розсинхронізація на regex-літералі.** Код
   `err.stack...replace(/'|"/g, '')` в `index-app.js` містить лапки *всередині*
   regex-патерну. Наївний посимвольний сканер рядків не розпізнає
   regex-літерали, тому ці лапки зсувають парність лапок для **всього
   залишку файлу** — через це `isDevice(...)` (реально викликаний на
   рядку 174) хибно позначався невикористаним. Виправлено об'єднаним
   токенізатором в один прохід, який розрізняє коментарі / рядки /
   темплейт-літерали / regex-літерали (евристика "чи можливий regex тут" за
   попереднім значущим символом).

Кожен виправлений випадок перевірено вручну (`grep`/читання файлу), а не
лише повторним запуском скрипта.

### 1.4 Відомі обмеження

- Це лексичний аналіз (посимвольний), не повний AST/parser (в проєкті немає
  `acorn`/`@babel/parser` як прямої залежності). Евристика regex-vs-division
  не є 100% точною для всіх мислимих edge-case'ів JS-синтаксису, хоч і
  перекриває всі патерни, що реально зустрілися в цій кодовій базі.
- `export ... from` (barrel re-export) завжди вважається "живим" ребром —
  cross-file трасування використання ре-експортованого імені не реалізоване
  (у цій кодовій базі такий патерн майже не зустрічається).
- Перед фактичним видаленням будь-якого файлу з списку нижче — **особливо
  тих, що не входять до вже задокументованих у
  [resources/s3d/CLAUDE.md](../resources/s3d/CLAUDE.md) категорій** — варто
  зробити `npm run build` і пройти основні сценарії в `/3d` (див. скіл
  `s3d-build`), оскільки `resources/s3d` — легко патчений vendor-імпорт із
  сусіднього репозиторію, де відсутність виклику не завжди означає "неможливо
  викликати" (див. розділ "Known dead code" у CLAUDE.md).

---

## 2. Результат (після видалення 76 файлів)

**260 файлів `.js`/`.jsx` у `resources/s3d` → 240 досяжні "живими" ребрами →
20 кандидатів на видалення.**

Повний список: [unused-candidates.json](unused-candidates.json).

### 2.1 Старий v1-хедер (2 файли)

Витіснений `header_2.js` / `s3d2_menu.js`:

- `s3d/scripts/modules/templates/header/header.js`
- `s3d/scripts/modules/templates/header/$header-menu-icon.js` — єдиний імпортер `header.js`, а він сам мертвий

### 2.2 Vendor-бандл `libs/` (2 файли)

- `s3d/scripts/libs/libs.js`
- `s3d/scripts/libs/payload/Payload.js`

### 2.3 «Двійники» s3d2 (3 файли)

Імпортовані, але binding ніде реально не викликається:

- `s3d2/scripts/api/api.js` (порожній файл)
- `s3d2/scripts/features/flat/priceHistoryGraphic.js` (виклик закоментований у `flatModel.js`)
- `s3d2/scripts/templates/flat/FlatFinancialTermsCard.js` — імпортований у `flat.js` рядок 15, але жодного виклику `FlatFinancialTermsCard(...)` в тілі файлу немає (підтверджено ручним `grep`)

### 2.4 Старі шаблони flat/floor-сторінки (9 файлів)

Всі імпортовані у `flat.js` або `floor.js`, але binding'и в тілі файлу не викликаються.
`flat.js` сам є живим (викликається як `flat: CreateFlat` у `flatModel.js:512`), однак:

- `s3d/scripts/modules/templates/flatPage/$flatInfo.js` — `createFlatInfo` імпортовано, не викликається
- `s3d/scripts/modules/templates/flatPage/$goToFloor.js` — `$goToFloor` імпортовано, не викликається
- `s3d/scripts/modules/templates/flatPage/flat/floor/flatFloor.js` — `s3dFlatFloor` імпортовано, не викликається
- `s3d/scripts/modules/templates/flatPage/flat/floor/flatFllorDetails.js` — ланцюг від `flatFloor.js` (теж мертвий)
- `s3d/scripts/modules/templates/flatPage/flat/floorPlan/floorPlan.js` — `s3dFloorPlan` імпортовано, не викликається
- `s3d/scripts/modules/templates/floorPage/floor.js` — `createFloor` є dead edge з `floorModel.js`
- `s3d/scripts/modules/templates/floorPage/$floorInfo.js` — імпортовано лише з мертвого `floor.js`
- `s3d/scripts/modules/templates/floorPage/$floorNav.js` — те саме
- `s3d/scripts/modules/templates/filter/$checkboxes.js` — ніде не імпортується
- `s3d/scripts/modules/templates/filter/$reset.js` — ніде не імпортується

### 2.5 Intro / осиротілі файли (4 файли)

- `s3d/scripts/modules/infoBox-hover-active.js` — клас `InfoBox`, ніде не імпортується (згадка в `CLAUDE.md` застаріла)
- `s3d/scripts/modules/intro/MusicPlayer/MusicPlayer.js` — `IntroPage_v3.jsx` імпортує `MusicPlayerCore` напряму
- `s3d/scripts/modules/intro/components_v3/NavBar.jsx` — `IntroPage_v3.jsx` імпортує, але binding не використовує
- `s3d/scripts/libs/payload/Payload.js` (переміщено до 2.2)

---

## 3. Наступний крок

Список перевірений — це реальні кандидати, не хибні спрацьовування.
Перед видаленням:

1. `npm run build` після кожної порції.
2. Найбезпечніша перша порція: **2.1** (header), **2.2** (libs) + **`api.js`**.
3. Для групи 2.4 (flatPage/floorPage templates) — додатково перевірити
   сторінки `/3d/flat/...` і `/3d/floor/...` вручну після видалення.

Повні списки (JSON): [unused-candidates.json](unused-candidates.json),
[dead-edges.json](dead-edges.json) (діагностика — які саме imports
локально "мертві", навіть якщо цільовий файл живий через інший шлях).

### 2.1 Старий v1-хедер (3 файли)

Витіснений `header_2.js` / `s3d2_menu.js` (документовано в CLAUDE.md; це і є
кейс, що спричинив перехід на методику v2):

- `s3d/scripts/modules/templates/header/header.js`
- `s3d/scripts/modules/templates/header/menu.js`
- `s3d/scripts/modules/templates/header/$header-menu-icon.js`

### 2.2 Vendor-бандл `libs/` + `gulp-modules/` (23 файли)

Вже задокументовано в `resources/s3d/CLAUDE.md` як мертвий код — Vite
використовує реальні npm-пакети (gsap, jquery, lodash тощо), не ці копії:

- `s3d/scripts/gulp-modules/libs.js`
- `s3d/scripts/libs/libs.js`
- `s3d/scripts/libs/gsap/*` (14 файлів: CSSRulePlugin, CustomEase, Draggable,
  EasePack, EaselPlugin, Flip, MotionPathPlugin, PixiPlugin, ScrollToPlugin,
  ScrollTrigger, TextPlugin, TweenMax, gsap.js, gsap.min.js)
- `s3d/scripts/libs/ion.rangeSlider/js/*` (2 файли)
- `s3d/scripts/libs/jquery/jquery.min.js`
- `s3d/scripts/libs/lodash/core.min.js`, `lodash/lodash.js`
- `s3d/scripts/libs/magnific-popup/jquery.magnific-popup.min.js`
- `s3d/scripts/libs/payload/Payload.js`

### 2.3 Стара версія "intro"-лендінгу v1/v2 (33 файли)

Витіснена `components_v3/` + `IntroPage_v3.jsx` — `introModel.js` імпортує
**обидві** версії (`IntroPage` зі старого `template/introPage.jsx` і
`IntroPage_v3`), але реально рендерить (`React.createElement`) лише
`IntroPage_v3`:

- увесь `s3d/scripts/modules/intro/components/*.jsx` (30 файлів — Hero,
  AllResidences, AmenitiesSection, BrokerPortal, BuyerDashboard,
  BuyerJourneyMap, CompareDrawer, ConstructionFeed, DealRoom,
  DemoVideoShowcase, DeveloperSection, FinancialsTab, FinishStudio,
  FloorPlanSVG, Footer, GlobalInterestMap, IntlBuyerHub,
  InvestmentCalculator, LeadCaptureModal, LifestyleMatcher,
  LiveActivityTicker, MarketPulse, MortgageQualifier, Nav,
  NeighborhoodSection, NotificationCenter, PriceEvolution, RangeSlider,
  ReservationWizard, SchedulerModal, StatsBar, StickyCTA,
  TestimonialSection, UnitCard, UnitDetailModal, UnitPage, UrgencyBanner,
  AIConcierge)
- `s3d/scripts/modules/intro/data.js`
- `s3d/scripts/modules/intro/hooks.js`
- `s3d/scripts/modules/intro/template/introPage.jsx`
- `s3d/scripts/modules/intro/components_v3/NavBar.jsx` (навіть у v3-дереві —
  `IntroPage_v3.jsx` імпортує його, але не використовує)

### 2.4 "Двійники" — s3d2-компонент імпортується, але ніде не викликається (10 файлів)

Той самий патерн, що CLAUDE.md вже описує для `ButtonWithoutIcon.js` /
`s3d2_ButtonWithoutIcon.js`, тільки для компонентів, де **жоден** імпортер
файл реально не викликає:

- `s3d2/scripts/api/api.js` (порожній файл, вже задокументовано)
- `s3d2/scripts/features/flat/priceHistoryGraphic.js` (виклик і імпорт
  закоментовані в `flatModel.js`)
- `s3d2/scripts/templates/SpinNav.js`
- `s3d2/scripts/templates/common/Dropdown.js` (витіснений `s3d2_Dropdown.js`)
- `s3d2/scripts/templates/common/MobileAccordion.js`
- `s3d2/scripts/templates/flat/FlatFinancialTermsCard.js`
- `s3d2/scripts/templates/floor/SvgFloorPolygonTooltip.js`
- `s3d2/scripts/templates/header/header-breadcrumbs.js` (немає навіть
  префіксованого `s3d2_`-варіанту; `header_2.js` breadcrumbs взагалі не
  згадує)
- `s3d2/scripts/templates/header/navBar.js` (витіснений `s3d2_navBar.js`)
- `s3d/scripts/features/share.js` (єдина згадка `share(...)` в `app.model.js`
  — насправді виклик `navigator.share(...)`, а не імпортованого `share`)

### 2.5 Старі шаблони flat/floor-сторінки, витіснені s3d2-версіями (13 файлів)

Реальний рендер апартаменту (`s3dDashboard.js`) і поверху
(`s3d2-floor-page.js`, `floorModel.js`) іде через `s3d2`; ці — залишки
попереднього шаблону:

- `s3d/scripts/modules/templates/$projectLogo.js`
- `s3d/scripts/modules/templates/filter/$checkboxes.js`
- `s3d/scripts/modules/templates/filter/$reset.js`
- `s3d/scripts/modules/templates/flatPage/$flatInfo.js`
- `s3d/scripts/modules/templates/flatPage/$goToFloor.js` (витіснений
  `$s3d2GoToFloor.js`)
- `s3d/scripts/modules/templates/flatPage/$timer.js`
- `s3d/scripts/modules/templates/flatPage/flat/floorPlan/floorPlan.js`
- `s3d/scripts/modules/templates/flatPage/flat/floor/flatFllorDetails.js`
- `s3d/scripts/modules/templates/flatPage/flat/floor/flatFloor.js`
- `s3d/scripts/modules/templates/flatPage/villa/flybyIndividual/prepareFlybyVilla.js`
  (навіть сусідній `villa.js` імпортує інший файл, `villaFlybyView`, не цей)
- `s3d/scripts/modules/templates/floorPage/floor.js`
- `s3d/scripts/modules/templates/floorPage/$floorInfo.js`
- `s3d/scripts/modules/templates/floorPage/$floorNav.js`

### 2.6 Самостійні осиротілі файли (6 файлів)

Не входять до жодного парного патерну вище — просто ніде не викликані:

- `s3d/scripts/modules/createCard.js`
- `s3d/scripts/modules/infoBox-hover-active.js` — ⚠️ розбіжність з
  `resources/s3d/CLAUDE.md`, де цей файл описаний як живий разом з
  `infoBox.js` ("hover/click popover system"); перевірено явно — жодних
  реальних викликів немає, документація тут застаріла
- `s3d/scripts/modules/loaderTime.js`
- `s3d/scripts/modules/svgFloor.js`
- `s3d/scripts/modules/intro/MusicPlayer/MusicPlayer.js` — `IntroPage_v3.jsx`
  імпортує `MusicPlayerCore` напряму, обгортку `MusicPlayer` (яка від неї
  успадковується) ніхто не підключає

---

## 3. Наступний крок

Список вище — кандидати, не остаточне рішення. Перед видаленням:

1. Прогнати `node .ai-plans/find-unused-s3d-scripts.cjs` ще раз, якщо з часу
   цього аналізу в `resources/s3d` щось змінювалось.
2. Видаляти файли, `npm run build` (скіл `s3d-build`), пройти `/3d` вручну —
   особливо сторінки flat/floor/intro, де зосереджена більшість знахідок.
3. Розділи 2.2 і частина 2.4 (`api.js`) вже підтверджені в CLAUDE.md як мертві
   — найбезпечніша підмножина для першого проходу, якщо видаляти частинами.
