import s3d2_InfoHoverTips from "../../../../s3d2/scripts/templates/common/s3d2_InfoHoverTips";

/**
 * Renders the Panorama Screen section.
 *
 * @param {Object} i18n - The internationalization object.
 * @param {Object} config - The configuration object containing panorama_view.
 * @returns {string} - The HTML string for the panorama section.
 */
export function s3d2_PanoramaScreen(i18n, config) {
    const currentLang = document.documentElement.lang || "en";

    // Verify that the panorama configuration exists for the current language
    if (!config?.panorama_view?.[currentLang]) {
        return "";
    }

    return `
    <section class="panorama-screen">
    <div class="payment__title-icon-container">
        <h1 class="payment__title-icon-container__title">${i18n.t("Flat.panorama.title")}</h1>
        ${s3d2_InfoHoverTips({ content: i18n.t("Flat.panorama.tips") })}
      </div>
      <p class="payment__description">${i18n.t("Flat.panorama.description")}.</p>
      <iframe class="panorama__iframe" src=${config.panorama_view[currentLang]} loading="lazy" allow="fullscreen"  allowfullscreen></iframe>
      </section>
  `;
}
