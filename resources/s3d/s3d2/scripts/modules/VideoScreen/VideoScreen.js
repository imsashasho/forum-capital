import s3d2_InfoHoverTips from "../../../../s3d2/scripts/templates/common/s3d2_InfoHoverTips";

/**
 * Renders the Panorama Screen section.
 *
 * @param {Object} i18n - The internationalization object.
 * @param {Object} config - The configuration object containing panorama_view.
 * @returns {string} - The HTML string for the panorama section.
 */
export function s3d2_VideoScreen(i18n, config) {
    // Verify that the panorama configuration exists for the current language
    if (!config?.video_view) {
        return "";
    }

    return `
    <section class="panorama-screen video-screen">
      <div class="payment__title-icon-container">
        <h2 class="payment__title-icon-container__title">${i18n.t("Flat.video.title")}</h2>
        ${s3d2_InfoHoverTips({ content: i18n.t("Flat.video.tips") })}
      </div>
      <p class="payment__description">${i18n.t("Flat.video.description")}.</p>
      <video class="video__iframe" src="${config.video_view}" controls ></video>
    </section>
  `;
}
