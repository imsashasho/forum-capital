import { Swiper, Navigation, EffectFade } from "swiper";
import s3d2spriteIcon from "../../../../../../s3d2/scripts/templates/spriteIcon";
import s3d2_InfoHoverTips from "../../../../../../s3d2/scripts/templates/common/s3d2_InfoHoverTips";
import BigButton from "../../../../../../s3d2/scripts/templates/common/BigButton";
import get from "lodash/get";

const closeIconSVG = `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
  <path fill-rule="evenodd" clip-rule="evenodd" d="M17.707 8L13.207 12.5L17.707 17L17 17.707L12.5 13.207L8 17.707L7.29297 17L11.793 12.5L7.29297 8L8 7.29297L12.5 11.793L17 7.29297L17.707 8Z" fill="var(--s3d2-color-icon-gray-900)"/>
</svg>`;

/**
 * Renders the amenities section: mosaic gallery with hover text + swiper popup.
 * @param {string[]} [images=[]] - Optional image URL overrides per item.
 * @returns {string} HTML string.
 */
export default function s3d2AmenitiesDashboard({ i18n, amenities = [] }) {
    const items = amenities;
    const lang = i18n.language;

    const hasEnoughForMosaic = items.length >= 5;
    const galleryItems = items.slice(0, 5);

    const galleryItemsHtml = galleryItems
        .map((item, i) => {
            const subtitle = get(item, ["subtitle", lang], "");

            return `<div class="s3d2-amenities-dashboard__gallery-item-wrap" data-open-amenities-popup="${i}">
                        <div class="s3d2-amenities-dashboard__gallery-item">
                        <img src="${item.image}" alt="${subtitle}" loading="lazy" />
                        <div class="s3d2-amenities-dashboard__gallery-overlay">
                            <span class="s3d2-amenities-dashboard__gallery-subtitle">${subtitle}</span>
                        </div>
                        </div>
                    </div>`;
        })
        .join("");

    const slidesHtml = items
        .map((item) => {
            const title = get(item, ["title", lang], "");
            const subtitle = get(item, ["subtitle", lang], "");
            const text = get(item, ["text", lang], "");

            return `
            <div class="swiper-slide s3d2-amenities-popup__slide">
                <div class="s3d2-amenities-popup__slide-image">
                <img src="${item.image}" alt="${subtitle}" loading="lazy" />
                </div>
                <div class="s3d2-amenities-popup__slide-content">
                <span class="s3d2-amenities-popup__slide-label fonts-3d-h1">${title.toUpperCase()}</span>
                <h3 class="s3d2-amenities-popup__slide-subtitle fonts-3d-h3-semibold">${subtitle}</h3>
                <div class="s3d2-amenities-popup__slide-text fonts-3d-body">
                    ${text
                        .split("\n\n")
                        .filter(Boolean)
                        .map((p) => `<p>${p.trim()}</p>`)
                        .join("")}
                </div>
                ${item.action ? BigButton("s3d2-amenities-popup__learn-more", `data-amenities-action="${item.action}"`, i18n.t("Amenities.learn_more"), "") : ""}
                </div>
            </div>`;
        })
        .join("");

    return `
    <section class="s3d2-amenities-dashboard" data-amenities-dashboard>
      <div class="s3d2-amenities-dashboard__header">
        <div class="s3d2-amenities-dashboard__title">
            ${i18n.t("Amenities.title")}
            ${s3d2_InfoHoverTips({ content: i18n.t("Amenities.tips") })}
        </div>
        <div class="s3d2-amenities-dashboard__subtitle">
            ${i18n.t("Amenities.subtitle")}
        </div>
    </div>

      <div class="s3d2-amenities-dashboard__gallery ${
          !hasEnoughForMosaic
              ? "s3d2-amenities-dashboard__gallery--less-items"
              : ""
      }">
        ${galleryItemsHtml}
        <button class="s3d2-ButtonIconLeft s3d2-amenities-dashboard__gallery-button" data-open-amenities-popup="0">
          ${s3d2spriteIcon("gallery", "ButtonIconLeft__icon")}
          <span>${i18n.t("Amenities.see_all_photos", { count: items.length })}</span>
        </button>
      </div>

      <div class="s3d2-amenities-popup" data-amenities-popup style="display:none;">
        <div class="s3d2-amenities-popup__backdrop" data-close-amenities-popup></div>
        <div class="s3d2-amenities-popup__inner">
          <button class="s3d2-amenities-popup__close" data-close-amenities-popup>
            ${closeIconSVG}
          </button>
          <div class="swiper s3d2-amenities-popup__swiper swiper-container" data-amenities-swiper>
            <div class="swiper-wrapper">
              ${slidesHtml}
            </div>
          </div>
          <div class="s3d2-amenities-popup__nav">
            <div class="s3d2-SpinNav">
              <button class="s3d2-SpinNav__arrow" data-amenities-prev type="button">
                ${s3d2spriteIcon("Big arrow left")}
              </button>
              <span class="s3d2-SpinNav__counter">
                <span data-amenities-current>1</span>&nbsp;/&nbsp;<span data-amenities-total>${items.length}</span>
              </span>
              <button class="s3d2-SpinNav__arrow" data-amenities-next type="button">
                ${s3d2spriteIcon("Big arrow right")}
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>
  `;
}

/**
 * Wires up the popup Swiper and open/close events.
 * Call after the HTML from s3d2AmenitiesDashboard() is inserted into the DOM.
 * @param {HTMLElement} [rootEl=document] - Scope element.
 */
export function initS3d2AmenitiesDashboard(rootEl = document) {
    const section = rootEl.querySelector("[data-amenities-dashboard]");
    if (!section) return;

    const popup = section.querySelector("[data-amenities-popup]");
    if (!popup) return;
    // document.body.appendChild(popup); // Move popup to body for better stacking context
    if (!document.body.contains(popup)) {
        document.body.appendChild(popup);
    } // Move popup to body for better stacking context

    let swiperInstance = null;

    function updateCounter(index) {
        const counter = popup.querySelector("[data-amenities-current]");
        if (counter) counter.textContent = index + 1;
    }

    function initSwiper(startIndex) {
        // if (swiperInstance) {
        //     swiperInstance.slideToLoop(startIndex, 0);
        //     updateCounter(startIndex);
        //     return;
        // }
        swiperInstance = new Swiper(
            document.body.querySelector("[data-amenities-swiper]"),
            {
                modules: [Navigation, EffectFade],
                slidesPerView: 1,
                loop: true,
                effect: "fade",
                fadeEffect: { crossFade: true },
                initialSlide: startIndex,
                speed: 1,
                navigation: {
                    nextEl: popup.querySelector("[data-amenities-next]"),
                    prevEl: popup.querySelector("[data-amenities-prev]"),
                },
                on: {
                    realIndexChange(swiper) {
                        updateCounter(swiper.realIndex);
                    },
                },
            },
        );
        updateCounter(startIndex);
    }

    function openPopup(index) {
        popup.style.display = "flex";
        document.body.style.overflow = "hidden";

        document.body.classList.add("amenities-popup--open");

        if (swiperInstance) {
            swiperInstance.destroy(true, true);
            swiperInstance = null;
        }

        initSwiper(index);
        // Force reflow so the transition triggers on the next frame
        // eslint-disable-next-line no-unused-expressions
        popup.offsetHeight;
        requestAnimationFrame(() => {
            popup.classList.add("s3d2-amenities-popup--visible");
        });
    }

    function closePopup() {
        popup.classList.remove("s3d2-amenities-popup--visible");
        popup.style.display = "none";
        document.body.style.overflow = "";
        document.body.classList.remove("amenities-popup--open");

        const onTransitionEnd = (evt) => {
            if (evt.target !== popup || evt.propertyName !== "opacity") return;
            popup.style.display = "none";
            popup.removeEventListener("transitionend", onTransitionEnd);
        };
        popup.addEventListener("transitionend", onTransitionEnd);
    }

    document.body.addEventListener("click", (evt) => {
        const trigger = evt.target.closest("[data-open-amenities-popup]");
        if (trigger) {
            openPopup(parseInt(trigger.dataset.openAmenitiesPopup, 10) || 0);
            return;
        }
        if (evt.target.closest("[data-close-amenities-popup]")) {
            closePopup();
        }
    });

    document.addEventListener("keydown", (evt) => {
        // if (evt.key === "Escape" && popup.style.display !== "none") {
        //     closePopup();
        // }

        if (popup.style.display !== "none") {
            if (evt.key === "Escape") closePopup();
            if (evt.key === "ArrowRight") swiperInstance?.slideNext();
            if (evt.key === "ArrowLeft") swiperInstance?.slidePrev();
        }
    });
}
