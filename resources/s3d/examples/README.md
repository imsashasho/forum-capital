# examples/ — довідкові конфіги

Файли в цій теці **не читаються в рантаймі** і не потрапляють у збірку. Це
зразки, на які можна дивитись, заповнюючи реальний конфіг.

## `intro-landing.example.json`

Повністю заповнений блок `intro.landing` на чотирьох мовах (`en` / `es` / `pt` /
`zh`) — архів контенту демо-проєкту «123 Ocean» (Palm Beach), який раніше був
зашитий у коді як об'єкт `TRANSLATIONS` у
[defaultData_v3.js](../s3d/scripts/modules/intro/components_v3/defaultData_v3.js).

Показує, як виглядає готовий конфіг лендінгу: локалізовані рядки у форматі
`{ "en": …, "es": … }`, токени (`{unitsCount}`, `{minPrice}`, `{projectName}`…),
`imagesBase`, масиви карток.

**Робочий конфіг живе не тут**, а в:

- `public/s3d/static/settings.json` → `intro.landing` — жива копія, діє одразу;
- `resources/s3d/static/settings.json` → `intro.landing` — bundled fallback,
  потребує `npm run build`.

Опис усіх ключів: [../README.md](../README.md) → розділ `intro.landing`.
