import getConfig from "../../../../../s3d2/scripts/getConfig";
const CONFIG = getConfig();

// ─── Дефолти сторінки intro (view_type: "landing") ───────────────────────────
//
// ЦЕ НЕ МІСЦЕ ДЛЯ КОНТЕНТУ ПРОЄКТУ. Тут лежать лише плейсхолдери, щоб сторінка
// не ламалась, коли конфіг порожній. Реальний контент задається в
//     settings.json → intro.landing
// (public/s3d/static/settings.json — жива копія, resources/s3d/static/settings.json
// — bundled fallback). Опис ключів: resources/s3d/README.md → `intro.landing`.
//
// Приклад повністю заповненого конфігу на 4 мовах (архів демо-проєкту, який
// раніше був зашитий тут як об'єкт TRANSLATIONS):
//     resources/s3d/examples/intro-landing.example.json
//
// Токени, які підставляються в будь-який рядок (див. introConfig.js):
//     {unitsCount} {minPrice} {minBedrooms} {maxBedrooms} {projectName} {year}

const domain =
    document.documentElement.dataset.mode == "local"
        ? "https://framerusercontent.com/images/"
        : "/s3d/images/intro-v3/";

const PLACEHOLDER_IMAGE = domain + "qC98fYGHYpMtT0X6F8MR1fMFyD4.png";

/**
 * Динамічні величини, порахованi з юнітів (/api/v1/flats).
 *
 * Винесено окремо, бо ці ж значення підставляються як токени
 * ({unitsCount}, {minPrice}…) у контент із settings.json — див. introConfig.js.
 */
export const computeUnitStats = (units = []) => {
    const minPrice = units.reduce((min, u) => {
        if (!u.price) return min;
        const p = parseInt(u.price);
        return p < min ? p : min;
    }, Infinity);
    let minPriceFormatted = `$${(minPrice / 1_000_000).toFixed(1)}M`;

    if (minPriceFormatted == "$InfinityM") {
        minPriceFormatted = "1M+";
    }

    const minBedrooms = units.reduce((min, u) => {
        const b = parseInt(u.rooms);
        if (b == 0) return min; // skip studios or units with unknown bedroom count
        return b < min ? b : min;
    }, Infinity);

    const maxBedrooms = units.reduce((max, u) => {
        const b = parseInt(u.rooms);
        return b > max ? b : max;
    }, -Infinity);

    return {
        unitsCount: units.length,
        minPriceFormatted,
        minBedrooms: Number.isFinite(minBedrooms) ? minBedrooms : "—",
        maxBedrooms: Number.isFinite(maxBedrooms) ? maxBedrooms : "—",
    };
};

export const DEFAULT_DATA = ({ units }) => {
    const { minPriceFormatted, minBedrooms, maxBedrooms } =
        computeUnitStats(units);

    return {
        urgency: {
            message:
                "✦   Limited Release — {unitsCount} Exclusive Residences  ·  Now Pre-Selling from {minPrice}   ✦",
        },

        nav: {
            logoSrc: domain + "KWEJVx8XhvjwCcbp1OgFmnpQk.png",
            logoAlt: "{projectName}",
            links: [
                { label: "Residences", href: "#features" },
                { label: "Amenities", href: "#amenities" },
                { label: "Location", href: "#location" },
                { label: "Team", href: "#team" },
            ],
        },

        hero: {
            videoSrc: "",
            imageSrc: domain + "q79TPI2MC7ySEiM72tPcv0Xwl8.webp",
            imageAlt: "{projectName}",
            address: "Addres address address, address address",
            title: "Title",
            titleEm: "Subtitle.",
            description:
                "Lorem amet, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.",
            primaryCta: "Schedule a Presentation",
            secondaryCta: "Explore Residences",
            exploreTarget: "features",
        },

        intro: {
            label: "Label",
            title: "Lorem ipsum dolor",
            titleEm: "Laboris nisi.",
            paragraphs: [
                "Sed ut perspiciatis unde omnis iste natus error sit voluptatem accusantium doloremque laudantium, totam rem aperiam, eaque ipsa quae ab illo inventore veritatis et quasi architecto beatae vitae dicta sunt explicabo.",
                "Nemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia consequuntur magni dolores eos qui ratione voluptatem sequi nesciunt. Neque porro quisquam est, qui dolorem ipsum quia dolor sit amet.",
                "Consectetur ad velit.",
            ],
            ctaLabel: "Download Fact Sheet",
            images: [
                { src: PLACEHOLDER_IMAGE, alt: "{projectName}" },
                { src: PLACEHOLDER_IMAGE, alt: "{projectName}" },
                { src: PLACEHOLDER_IMAGE, alt: "{projectName}" },
            ],
        },

        stats: {
            items: [
                { num: units.length, label: "Text" },
                { num: "6", label: "Text" },
                { num: `${minBedrooms}–${maxBedrooms}`, label: "Text" },
                { num: minPriceFormatted, label: "Text" },
            ],
        },

        residences: {
            label: "Label",
            title: "Nisl nostra tristique\nCurabitur augue curabitur",
            subtitle:
                "Ut enim ad minima veniam, quis nostrum exercitationem ullam corporis suscipit laboriosam, nisi ut aliquid ex ea commodi consequatur.",
            ctaLabel: "Schedule a Presentation",
            cards: [
                {
                    imageSrc: PLACEHOLDER_IMAGE,
                    imageAlt: "Residence",
                    badge: "",
                    badgeVariant: "default",
                    label: "Label · Label",
                    title: "Subtitle",
                    detail: "",
                    price: "",
                },
                {
                    imageSrc: PLACEHOLDER_IMAGE,
                    imageAlt: "Residence",
                    badge: "",
                    badgeVariant: "default",
                    label: "Label · Label",
                    title: "Subtitle",
                    detail: "",
                    price: "",
                },
                {
                    imageSrc: PLACEHOLDER_IMAGE,
                    imageAlt: "Residence",
                    badge: "",
                    badgeVariant: "limited",
                    label: "Label · Label",
                    title: "Subtitle",
                    detail: "",
                    price: "",
                },
                {
                    imageSrc: PLACEHOLDER_IMAGE,
                    imageAlt: "Residence",
                    badge: "",
                    badgeVariant: "limited",
                    label: "Label · Label",
                    title: "Subtitle",
                    detail: "",
                    price: "",
                },
            ],
        },

        features: {
            label: "Label",
            title: "Diam faucibus vehicula",
            cells: [
                { imageSrc: PLACEHOLDER_IMAGE, label: "Label" },
                { imageSrc: PLACEHOLDER_IMAGE, label: "Label" },
                { imageSrc: PLACEHOLDER_IMAGE, label: "Label" },
            ],
            items: [
                {
                    title: "Subtitle",
                    body: "Neque porro quisquam est, qui dolorem ipsum quia dolor sit amet, consectetur, adipisci velit, sed quia non numquam eius tempora aliquam quaerat voluptatem.",
                },
                {
                    title: "Subtitle",
                    body: "Neque porro quisquam est, qui dolorem ipsum quia dolor sit amet, consectetur, adipisci velit, sed quia non numquam eius aliquam quaerat voluptatem.",
                },
                {
                    title: "Subtitle",
                    body: "Neque porro quisquam est, qui dolorem ipsum quia dolor sit amet, consectetur, adipisci velit, sed quia non.",
                },
                {
                    title: "Subtitle",
                    body: "Neque porro quisquam est, qui dolorem ipsum quia dolor sit amet, consectetur, adipisci velit, sed quia non numquam eius aliquam.",
                },
                {
                    title: "Subtitle",
                    body: "Neque porro quisquam est, qui dolorem ipsum quia dolor sit amet, consectetur, adipisci velit, sed quia non numquam eius aliquam.",
                },
                {
                    title: "Subtitle",
                    body: "Neque porro quisquam est, qui dolorem ipsum quia dolor sit amet, consectetur, adipisci velit, sed quia non numquam eius aliquam.",
                },
            ],
        },

        designQuote: {
            imageSrc: PLACEHOLDER_IMAGE,
            imageAlt: "Behind the Design",
            label: "Label",
            title: "A Nulla\nImperdiet quisque",
            quote: '"Netus nam tortor, laoreet torquent platea urna. Suscipit fusce dictum phasellus, proin platea neque, nostra aliquam conubia condimentum potenti lacinia rutrum senectus. Velit ac pulvinar, fermentum molestie adipiscing euismod. Ut vel, dapibus mattis vestibulum mollis"',
            cite: "Author Name · Source",
        },

        amenities: {
            heroImageSrc: domain + "SEZEAIZsIdNz5JFnLXck18CA5ho.webp",
            heroImageAlt: "{projectName}",
            heroLabel: "Label",
            heroTitle: "Tincidunt",
            heroTitleEm: "Turpis",
            cards: [
                {
                    imageSrc: PLACEHOLDER_IMAGE,
                    title: "Subtitle",
                    body: "Enim tellus habitasse, turpis hac nisi aliquet. Tellus rutrum dui curabitur, praesent nibh torquent.",
                },
                {
                    imageSrc: PLACEHOLDER_IMAGE,
                    title: "Subtitle",
                    body: "Morbi hac libero nullam, laoreet ante ullamcorper, ut suspendisse convallis donec aliquam at.",
                },
                {
                    imageSrc: PLACEHOLDER_IMAGE,
                    title: "Subtitle",
                    body: "Nullam at, volutpat cubilia pellentesque venenatis ut ad pellentesque elementum.",
                },
                {
                    imageSrc: PLACEHOLDER_IMAGE,
                    title: "Subtitle",
                    body: "Infrared sauna, ice bath, and treatment area wrapped in dark pearl tones — designed for deep reset.",
                },
                {
                    imageSrc: PLACEHOLDER_IMAGE,
                    title: "Subtitle",
                    body: "Venenatis ultricies accumsan, phasellus proin ut tristique fermentum quis justo.",
                },
                {
                    imageSrc: PLACEHOLDER_IMAGE,
                    title: "Subtitle",
                    body: "Phasellus mollis, diam urna nisl ullamcorper. Imperdiet mollis potenti nullam, pellentesque.",
                },
            ],
            items: [
                {
                    title: "Subtitle",
                    body: "Gravida quam, taciti duis ullamcorper. Proin libero torquent sagittis, ante sollicitudin litora, quisque vitae placerat consectetur sem eget hac rhoncus scelerisque varius curae enim fermentum accumsan.",
                },
                {
                    title: "Subtitle",
                    body: "Gravida quam, taciti duis ullamcorper. Proin libero torquent sagittis, ante sollicitudin litora, quisque vitae placerat consectetur sem eget hac rhoncus scelerisque varius curae enim fermentum accumsan.",
                },
                {
                    title: "Subtitle",
                    body: "Gravida quam, taciti duis ullamcorper. Proin libero torquent sagittis, ante sollicitudin litora, quisque vitae placerat consectetur sem eget hac rhoncus scelerisque.",
                },
                {
                    title: "Subtitle",
                    body: "Gravida quam, taciti duis ullamcorper. Proin libero torquent sagittis, ante sollicitudin litora, quisque vitae placerat consectetur sem eget hac rhoncus scelerisque varius curae.",
                },
                {
                    title: "Subtitle",
                    body: "Gravida quam, taciti duis ullamcorper. Proin libero torquent sagittis, ante sollicitudin litora, quisque vitae placerat consectetur sem eget hac rhoncus scelerisque.",
                },
                {
                    title: "Subtitle",
                    body: "Gravida quam, taciti duis ullamcorper. Proin libero torquent sagittis, ante sollicitudin litora, quisque vitae placerat consectetur sem eget hac rhoncus scelerisque varius curae.",
                },
            ],
        },

        explore: {
            label: "Label",
            title: "Title",
            subtitle:
                "Sociosqu gravida, eros ornare ligula torquent ipsum neque. Eu et elementum, massa sem, mi conubia.",
            tourUrl: "",
            ctaLabel: "Explore Residences →",
            // "flyby" — головна кнопка веде на обліт; "tour" — відкриває 3D-тур
            ctaAction: "flyby",
            cards: [
                {
                    id: "flyover",
                    imageSrc: domain + "q79TPI2MC7ySEiM72tPcv0Xwl8.webp",
                    title: "Tour Title",
                    type: "3D Tour",
                    tourUrl: "",
                },
                {
                    id: "walkthrough",
                    imageSrc: domain + "q79TPI2MC7ySEiM72tPcv0Xwl8.webp",
                    title: "Tour Title",
                    type: "3D Tour",
                    tourUrl: "",
                },
                {
                    id: "amenities",
                    imageSrc: domain + "q79TPI2MC7ySEiM72tPcv0Xwl8.webp",
                    title: "Tour Title",
                    type: "3D Tour",
                    tourUrl: "",
                },
            ],
        },

        location: {
            label: "Label",
            title: "Justo varius commodo",
            cards: [
                { imageSrc: PLACEHOLDER_IMAGE, label: "Title" },
                { imageSrc: PLACEHOLDER_IMAGE, label: "Title" },
                { imageSrc: PLACEHOLDER_IMAGE, label: "Title" },
                { imageSrc: PLACEHOLDER_IMAGE, label: "Title" },
            ],
            description:
                "Nisl nostra tristique, curabitur augue curabitur diam convallis. Diam faucibus vehicula elit, nulla imperdiet quisque, justo a varius commodo tincidunt turpis pellentesque. Euismod id diam, ultricies faucibus, pulvinar proin suscipit facilisis nec imperdiet.Dolor fames faucibus, maecenas massa commodo tempus.",
            distances: [
                { place: "Point", dist: "time" },
                { place: "Point", dist: "time" },
                { place: "Point", dist: "time" },
                { place: "Point", dist: "time" },
                { place: "Point", dist: "time" },
                { place: "Point", dist: "time" },
            ],
        },

        team: {
            label: "Label",
            title: "Maecenas massa\nCommodo tempus",
            subtitle:
                " Torquent hendrerit ad, malesuada donec, molestie mauris amet est fringilla mi. A adipiscing himenaeos duis, scelerisque tincidunt vehicula ornare mollis.",
            members: [
                {
                    role: "Role",
                    firm: "Firm",
                    desc: "Ultrices augue erat primis, etiam dictum neque ipsum feugiat. Aptent tortor, molestie enim odio nullam. Venenatis ante facilisis.",
                },
                {
                    role: "Role",
                    firm: "Firm",
                    desc: "Adipiscing orci maecenas, phasellus convallis massa erat. Congue maecenas, tempor augue mi ut. Netus sollicitudin posuere ad.",
                },
                {
                    role: "Role",
                    firm: "Firm",
                    desc: "Consequat sollicitudin purus, laoreet ad, luctus sociosqu nullam sit praesent. Ut rhoncus lorem, purus nunc, ipsum felis fringilla congue duis.",
                },
                {
                    role: "Role",
                    firm: "Firm",
                    desc: "Pharetra donec potenti ad, senectus ornare posuere, fringilla elementum mattis curabitur quisque faucibus.  Etiam malesuada facilisis aptent.",
                },
            ],
        },

        register: {
            label: "Label",
            title: "Risus iaculis luctus",
            titleEm: "Pulvinar",
            body: "Aliquam varius tortor. Interdum fusce nisi, curabitur etiam suspendisse ut convallis. Accumsan laoreet mauris, rhoncus cursus porta ligula velit. Egestas porttitor imperdiet.",
            ctaLabel: "Schedule a Private Presentation",
            phone: "[phone number]",
            phoneHref: "",
            fine: "Vitae libero amet, integer eros consectetur convallis. Nunc posuere felis ipsum, magna urna orci accumsan fringilla.",
        },

        presentation: {
            tourUrl: "",
            times: [
                "9:00 AM",
                "10:30 AM",
                "12:00 PM",
                "2:00 PM",
                "3:30 PM",
                "5:00 PM",
            ],
            galleryAddress: "[address]",
            galleryNote: "",
            meetingTypes: [
                {
                    id: "in-person",
                    name: "In Person",
                    detail: "Visit our sales gallery",
                    mtype: "In-Person",
                    mtypeDetail: "Sales Gallery",
                    imageSrc: domain + "6uW8iPX63JaVCLFKztZpChlt5kQ.webp",
                },
                {
                    id: "virtual",
                    name: "Virtual",
                    detail: "Live video walkthrough",
                    mtype: "Virtual",
                    mtypeDetail: "Video Call",
                    imageSrc: domain + "Eq2JbMGPIK7V5J9P8dMv4sZ1k.webp",
                },
            ],
            phone: "[phone number]",
            phoneHref: "",
            budgetOptions: [
                "Under $2M",
                "$2M–$4M",
                "$4M–$7M",
                "Over $7M",
            ],
            timelineOptions: [
                "Ready to Buy",
                "Within 6 Months",
                "6–12 Months",
                "12+ Months",
                "Just Exploring",
            ],
            icsFileName: "presentation.ics",
        },

        factSheet: {
            title: "Your Fact Sheet Is Ready",
            description:
                "Download the complete fact sheet, including residence details, pricing, and building specs.",
            ctaLabel: "Schedule a Private Viewing",
            fine: "All information is subject to change without notice.",
        },

        disclaimer: {
            title: "[Disclaimers Title]",
            paragraphs: [
                "Accumsan morbi suscipit, malesuada lacinia, libero diam condimentum pulvinar convallis eros ornare. Integer elit tempus fusce, lobortis etiam tempor, eros maecenas ornare mollis et ullamcorper cursus. Senectus commodo, platea laoreet phasellus tortor. Fermentum vivamus lorem consequat, class etiam phasellus et nec.",
                "Tristique commodo phasellus, facilisis viverra, rutrum vehicula porta vel dui leo nisi. Morbi etiam eleifend nunc, vestibulum diam venenatis, nostra ornare aptent nam egestas lacinia cras vivamus. Id nam eu porta, sem hac congue.",
                "Suspendisse tristique consectetur, sociosqu sapien laoreet nisl. Nostra ligula, venenatis pellentesque platea. Molestie posuere velit, tellus habitant, metus tortor diam convallis ornare vestibulum. Habitant class erat, euismod primis, ultricies ligula ut aenean molestie. Taciti primis a, venenatis bibendum tempor ornare. Lacinia diam, praesent cras amet pretium. Leo inceptos arcu, cursus odio, tortor sollicitudin interdum massa euismod orci. Morbi taciti condimentum, habitasse amet.",
            ],
            logo: "/s3d/images/mansion-big-logo-white.png",
        },

        footer: {
            logoSrc: domain + "mansion-big-logo-white.png",
            logoAlt: "{projectName}",
            tagline: "Rutrum aenean eleifend",
            copyright: "© {year} {projectName}. All Rights Reserved.",
            salesGallery: {
                label: "Title",
                line1: "Address address address",
                line2: "Address address address, address address",
                mapsUrl: "",
            },
            project: {
                label: "Title",
                line1: "{projectName}",
                line2: "Address address address, address address",
                note: "{unitsCount} Exclusive Residences",
            },
            salesTeam: {
                label: "Title",
                phone: "[phone number]",
                phoneHref: "",
                email: "[email]",
                hours: "[Location]: [Work schedule]",
            },
            navLinks: [
                { label: "Residences", href: "#residences" },
                { label: "Amenities", href: "#amenities" },
                { label: "Location", href: "#location" },
                { label: "Contact", href: "#team" },
            ],
            legal: [
                { label: "Terms & Conditions", href: "#" },
                { label: "Privacy Policy", href: "#" },
            ],
            ctaLabel: "Schedule a Presentation",
            registerTitle: "Register Your\nInterest",
            whereNextTitle: "Where\nNext?",
            disclaimer: "",
        },

        stickyCta: {
            text: "{projectName} · {minBedrooms}–{maxBedrooms} Bedrooms from {minPrice}",
            ctaLabel: "Schedule a Presentation",
        },

        map: {
            // токен/координати/маркери — з кореневого блоку `map` у settings.json
            accessToken: CONFIG.map?.mapbox_access_token,
            center: CONFIG.map?.default_coordinates,
            zoom: CONFIG.map?.default_zoom,
            markers: CONFIG.map?.markers || [],
            markerTitle: "{projectName}",
            markerSubtitle: "[address]",
            directionsOptions: [],
        },

        landing_music: CONFIG?.landing_music ?? null,
    };
};
