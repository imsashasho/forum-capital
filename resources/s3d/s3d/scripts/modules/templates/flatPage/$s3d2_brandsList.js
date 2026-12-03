import get from "lodash/get";
import s3d2_Accordion from "./villa/faq/s3d2_villaFaq";
import s3d2_renderFaqCard from "./villa/faq/s3d2_villaFaqCard";
import { escapeHtml } from "../../../../../s3d2/scripts/helpers/helpers_s3d2";
import s3d2_InfoHoverTips from "../../../../../s3d2/scripts/templates/common/s3d2_InfoHoverTips";
import s3d2spriteIcon from "../../../../../s3d2/scripts/templates/spriteIcon";

export default function $s3d2_brandsList({
    i18n,
    flat,
    brands = [],
    faqs = [],
}) {
    if (brands.length === 0 && faqs.length === 0) return "";

    const lang = i18n.language || "en";

    const brandsMarkup =
        brands.length > 0
            ? `
      <div class="subtitle-brands-container">
        <h3 class="s3d2-villa__floor__subtitle">${i18n.t("Flat.brands.subtitle")}</h3>
        <div class="s3d2-brands-grid" id="brands-grid">
          ${brands.map((item) => cardTemplate(item, lang)).join("")}
        </div>
      </div>`
            : "";

    const processedFaqs = faqs.reduce((acc, el) => {
        const ignoreList = get(el, "ignore", {});

        if (
            typeof isNeedToRenderFaq === "function" &&
            !isNeedToRenderFaq(ignoreList, flat)
        ) {
            return acc;
        }

        let question = get(el, `question.${lang}`, get(el, "question.en", ""));
        let answer = get(el, `answer.${lang}`, get(el, "answer.en", ""));

        question = replacePlaceholders(question, flat, i18n);
        answer = replacePlaceholders(answer, flat, i18n);

        acc.push(s3d2_renderFaqCard(question, answer));
        return acc;
    }, []);

    const faqMarkup =
        processedFaqs.length > 0
            ? `
        <div class="s3d2-villa__faq-list">
          ${processedFaqs.join("")}
        </div>`
            : "";

    if (!window.s3d2FlatAccordeon) {
        new s3d2_Accordion("body", { singleOpen: true });
        window.s3d2FlatAccordeon = true;
    }

    return `
        <div class="s3d2-villa__floor" aria-labelledby="brands-title">
            <div class="s3d2-villa__floor__title-wrap">
                <div class="s3d2-villa__floor__title-info-block">
                  <h2 class="s3d2-villa__floor__title"> ${i18n.t("Flat.brands.title")}</h2>
                  ${s3d2_InfoHoverTips({
                      classNameBlock: "mobile-right-align",
                      classNameContent: "s3d2-villa__floor__info-block",
                      content: i18n.t("Flat.brands.tips"),
                  })}
                </div>
                <p class="s3d2-villa__floor__description"> ${i18n.t("Flat.brands.description")}</p>
            </div>

            ${brandsMarkup}
            ${faqMarkup}
        </div>
    `;
}

const cardTemplate = (item, lang) => {
    const brandName = escapeHtml(
        get(item, `brand.${lang}`, get(item, "brand", "")),
    );
    const category = escapeHtml(
        get(item, `category.${lang}`, get(item, "category", "")),
    );
    const description = escapeHtml(
        get(item, `description.${lang}`, get(item, "description", "")),
    );
    const logoUrl = get(item, "logoUrl", "");
    const iconName = logoUrl
        ? logoUrl
              .split("/")
              .pop()
              .replace(/\.[^/.]+$/, "")
        : "";

    return `
    <article class="s3d2-brand-card">
        <div class="s3d2-brand-top">
        ${
            iconName
                ? s3d2spriteIcon(iconName, "s3d2-brand-logo")
                : `<span class="fonts-3d-body" aria-hidden="true">${brandName}</span>`
        }
        <h3 class="fonts-3d-body">${category}</h3>
        </div>
        <p class="s3d2-brand-desc">${description}</p>
    </article>
  `;
};

function replacePlaceholders(str, flat, i18n) {
    return str
        .replace(/\{\{(.*?)\}\}/g, (_, key) => i18n.t(key.trim()))
        .replace(/\[\[(.*?)\]\]/g, (_, key) => flat[key.trim()] || "");
}

function isNeedToRenderFaq(ignore = {}, flat) {
    let isNeedToRender = true;

    Object.entries(ignore).forEach(([key, value]) => {
        value.forEach((valueToIgnore) => {
            if (flat[key] == valueToIgnore) {
                isNeedToRender = false;
            }
        });
    });

    return isNeedToRender;
}
