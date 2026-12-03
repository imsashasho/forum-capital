/**
 * intro.landing — читання контенту лендінгу з settings.json.
 *
 * Контент сторінки intro береться з `settings.json` → `intro.landing`, а
 * `DEFAULT_DATA` (defaultData_v3.js) лишається набором дефолтів-плейсхолдерів:
 * якщо блоку в конфізі немає (або він неповний) — сторінка рендериться так само,
 * як і до появи цього модуля.
 *
 * Три перетворення, у такому порядку:
 *   1. resolveLocales() — { en: "...", uk: "..." } → рядок для поточної мови;
 *   2. deepMerge()      — конфіг накладається на дефолти;
 *   3. interpolate()    — підстановка {unitsCount}, {minPrice} тощо.
 */

const LOCALE_FALLBACK = "en";

/** Ключ виглядає як код локалі: en, uk, es, zh, pt-BR, en_US… */
const LOCALE_KEY_RE = /^[a-z]{2}(?:[-_][a-z0-9]{2,4})?$/i;

/** Поля, значення яких — шлях до зображення/відео (для `imagesBase`). */
const ASSET_KEYS = new Set([
    "imageSrc",
    "heroImageSrc",
    "logoSrc",
    "videoSrc",
    "src",
    "logo",
    "img",
]);

function isPlainObject(value) {
    return value !== null && typeof value === "object" && !Array.isArray(value);
}

/**
 * Чи є об'єкт мапою локалізованих значень.
 *
 * Вимагаємо, щоб УСІ ключі виглядали як коди локалей, а всі значення були
 * рядками або масивами — щоб не сплутати з об'єктом контенту. Набір мов
 * жорстко не зашитий: проєкт може мати будь-які локалі.
 */
function isLocaleMap(value) {
    if (!isPlainObject(value)) return false;

    const keys = Object.keys(value);
    if (keys.length === 0) return false;

    return keys.every(
        (key) =>
            LOCALE_KEY_RE.test(key) &&
            (typeof value[key] === "string" || Array.isArray(value[key])),
    );
}

/** Дістати значення мапи локалей: поточна мова → базова → en → перша наявна. */
function pickLocale(map, lang) {
    const candidates = [lang, String(lang).split(/[-_]/)[0], LOCALE_FALLBACK];

    for (const candidate of candidates) {
        if (candidate && map[candidate] != null) return map[candidate];
    }

    const first = Object.keys(map)[0];
    return first ? map[first] : "";
}

/** Рекурсивно замінити всі мапи локалей на значення для `lang`. */
export function resolveLocales(node, lang) {
    if (isLocaleMap(node)) return pickLocale(node, lang);

    if (Array.isArray(node)) {
        return node.map((item) => resolveLocales(item, lang));
    }

    if (isPlainObject(node)) {
        return Object.keys(node).reduce((acc, key) => {
            // `_faq`/`_faq_*` — коментарі всередині JSON, у дані не потрапляють
            if (key.startsWith("_")) return acc;
            acc[key] = resolveLocales(node[key], lang);
            return acc;
        }, {});
    }

    return node;
}

/**
 * Накласти `override` на `base`.
 *
 * Об'єкти мержаться вглиб. Масиви об'єктів — поелементно за індексом, а
 * довжину задає `override` (тобто в конфізі можна перевизначити лише кілька
 * полів картки, не переписуючи картинку; або задати 6 карток там, де дефолт
 * має 4). Масиви примітивів замінюються цілком.
 */
export function deepMerge(base, override) {
    if (override === undefined) return base;
    if (override === null) return null;

    if (Array.isArray(override)) {
        if (!Array.isArray(base)) return override;

        return override.map((item, i) =>
            isPlainObject(item) && isPlainObject(base[i])
                ? deepMerge(base[i], item)
                : item,
        );
    }

    if (isPlainObject(override)) {
        if (!isPlainObject(base)) return override;

        return Object.keys(override).reduce(
            (acc, key) => {
                acc[key] = deepMerge(base[key], override[key]);
                return acc;
            },
            { ...base },
        );
    }

    return override;
}

/**
 * Токени, які можна вживати в будь-якому рядку конфігу.
 *
 * Квадратні форми (`[Number of units]`) підтримані тому, що саме такі
 * плейсхолдери зашиті в дефолтах — раніше вони виводились у верстку як текст.
 */
function buildTokenMap({
    unitsCount,
    minPrice,
    minBedrooms,
    maxBedrooms,
    projectName,
}) {
    const year = String(new Date().getFullYear());

    return {
        "{unitsCount}": unitsCount,
        "[Number of units]": unitsCount,
        "{minPrice}": minPrice,
        "[min price]": minPrice,
        "{minBedrooms}": minBedrooms,
        "[min bedrooms]": minBedrooms,
        "{maxBedrooms}": maxBedrooms,
        "[max bedrooms]": maxBedrooms,
        "{projectName}": projectName,
        "[Project name]": projectName,
        "{year}": year,
        "[Year]": year,
    };
}

function interpolateString(value, tokens) {
    return Object.keys(tokens).reduce(
        (acc, token) => acc.split(token).join(tokens[token]),
        value,
    );
}

/** Рекурсивно підставити токени в усі рядки дерева. */
export function interpolate(node, tokens) {
    if (typeof node === "string") return interpolateString(node, tokens);

    if (Array.isArray(node)) {
        return node.map((item) => interpolate(item, tokens));
    }

    if (isPlainObject(node)) {
        return Object.keys(node).reduce((acc, key) => {
            acc[key] = interpolate(node[key], tokens);
            return acc;
        }, {});
    }

    return node;
}

/**
 * Дописати базовий шлях до зображень, якщо в конфізі вказано лише ім'я файлу.
 * Абсолютні шляхи (`/…`), URL-и та data-URI лишаються як є.
 */
export function applyAssetsBase(node, base, key = null) {
    if (!base) return node;

    if (typeof node === "string") {
        if (!ASSET_KEYS.has(key) || node === "") return node;
        if (/^(?:https?:)?\/\//i.test(node)) return node;
        if (node.startsWith("/") || node.startsWith("data:")) return node;
        return `${base.replace(/\/+$/, "")}/${node.replace(/^\/+/, "")}`;
    }

    if (Array.isArray(node)) {
        return node.map((item) => applyAssetsBase(item, base, key));
    }

    if (isPlainObject(node)) {
        return Object.keys(node).reduce((acc, childKey) => {
            acc[childKey] = applyAssetsBase(node[childKey], base, childKey);
            return acc;
        }, {});
    }

    return node;
}

/**
 * Зібрати фінальні дані сторінки: дефолти + `settings.json` → `intro.landing`.
 *
 * @param {{
 *   defaults:  object,            // результат DEFAULT_DATA({ units })
 *   config?:   object|null,       // settings.json → intro.landing
 *   lang?:     string,            // документна мова, напр. "uk"
 *   units?:    Array<object>,     // юніти з /api/v1/flats — для токенів
 *   tokens?:   object,            // готові значення токенів (див. buildTokenMap)
 * }} params
 */
export function buildIntroData({
    defaults,
    config = null,
    lang = LOCALE_FALLBACK,
    tokens = {},
}) {
    let data = defaults;

    if (isPlainObject(config)) {
        const { imagesBase, ...content } = config;
        let override = resolveLocales(content, lang);
        override = applyAssetsBase(override, imagesBase);
        data = deepMerge(defaults, override);
    }

    return interpolate(data, buildTokenMap(tokens));
}
