import { TOOLTIP_ATTRIBUTE } from "../../../../../s3d2/scripts/constants";
import {
    isMobile,
    isTablet,
    isDesktop,
    isNotDesktopTouchMode,
    numberWithCommas,
} from "../../../../../s3d2/scripts/helpers/helpers_s3d2";
import ButtonWithoutIcon from "../../../../../s3d2/scripts/templates/common/ButtonWithoutIcon";
import s3d2spriteIcon from "../../../../../s3d2/scripts/templates/spriteIcon";
import $closeBtn from "./$closeBtn";

function Flat(i18n, data) {
    const imageDefault = `${window.defaultModulePath}/images/examples/no-image.png`;
    const {
        rooms,
        rooms_unit,
        floor,
        price,
        price_m2,
        build,
        type,
        number,
        project_deadline,
        baths,
        area,
        sale,
        id,
        show_prices,
        parking_spots,
        img_small: srcImage,
        specifiedFlybys,
        img_big: src,
    } = data;
    const $vrButton = (() => {
        const isMarked = data["3d_tour"] || data["3d_tour_v3"];
        if (!isMarked) return "";
        return `
      <div class="s3d-card__right-bottom-button s3d-card__right-bottom-button--vr" ${TOOLTIP_ATTRIBUTE}="${i18n.t("card--has_vr")}"
      >
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
          <path d="M11.999 4C9.84533 4.00003 7.0502 4.36161 4.78418 4.98438C3.65392 5.29504 2.62468 5.67905 1.86719 6.13281C1.14754 6.56401 0.499083 7.1653 0.499023 7.96387V15.7959L0.511719 16.041C0.633327 17.2381 1.63863 17.9551 2.63184 18.3613C3.71719 18.8051 4.99647 18.9752 5.84375 19C5.97875 19.0039 6.11012 18.9525 6.20703 18.8584C6.30375 18.7643 6.3584 18.635 6.3584 18.5V15.7734C7.8092 15.251 9.41446 14.9268 11.999 14.9268C14.5836 14.9268 16.1889 15.251 17.6396 15.7734V18.5C17.6396 18.6349 17.6944 18.7643 17.791 18.8584C17.8879 18.9525 18.0194 19.0038 18.1543 19C19.0015 18.9752 20.2808 18.8051 21.3662 18.3613C22.4255 17.9281 23.4989 17.1416 23.499 15.7959V7.96387C23.499 7.16525 22.8506 6.56401 22.1309 6.13281C21.3733 5.67908 20.3441 5.29501 19.2139 4.98438C16.9478 4.36163 14.1527 4 11.999 4ZM22.499 15.7959C22.4989 16.4995 21.9524 17.0409 20.9873 17.4355C20.2397 17.7412 19.3578 17.9019 18.6396 17.9668V11.1387C19.4468 11.0728 20.4723 10.8948 21.3662 10.5293C21.7608 10.368 22.1568 10.1567 22.499 9.88672V15.7959ZM1.49902 9.88672C1.84123 10.1567 2.23734 10.3679 2.63184 10.5293C3.52569 10.8948 4.55125 11.0728 5.3584 11.1387V17.9668C4.64024 17.9019 3.75833 17.7412 3.01074 17.4355C2.10608 17.0656 1.56947 16.5664 1.50586 15.9258L1.49902 15.7959V9.88672ZM11.999 5C14.0636 5 16.769 5.35036 18.9482 5.94922C20.0401 6.24929 20.9705 6.60356 21.6162 6.99023C22.2996 7.3996 22.499 7.74259 22.499 7.96387C22.4988 8.66739 21.9524 9.20889 20.9873 9.60352C20.0482 9.98747 18.8974 10.1453 18.125 10.168C17.8549 10.1761 17.6397 10.3977 17.6396 10.668V14.7129C16.1578 14.2188 14.4956 13.9268 11.999 13.9268C9.50239 13.9268 7.84027 14.2187 6.3584 14.7129V10.668C6.35834 10.3976 6.14326 10.176 5.87305 10.168C5.10063 10.1453 3.94981 9.98748 3.01074 9.60352C2.04585 9.2089 1.49921 8.66733 1.49902 7.96387C1.49909 7.74261 1.69859 7.39956 2.38184 6.99023C3.02753 6.60352 3.95792 6.24931 5.0498 5.94922C7.22897 5.35033 9.93437 5.00003 11.999 5ZM12.6455 7.40723V12.5H13.7188V10.6953H14.5059L15.4727 12.5H16.6621L15.5811 10.5225C15.596 10.5161 15.6113 10.5107 15.626 10.5039C15.9039 10.3741 16.1159 10.1871 16.2617 9.94336C16.4075 9.69966 16.4804 9.4093 16.4805 9.07227C16.4805 8.73503 16.4076 8.44173 16.2617 8.19336C16.1182 7.94281 15.9101 7.74899 15.6367 7.6123C15.3656 7.47559 15.0374 7.40723 14.6523 7.40723H12.6455ZM11.0732 7.40723L9.83984 11.2764H9.79199L8.56445 7.40723H7.36523L9.12207 12.5H10.5098L12.2627 7.40723H11.0732ZM14.4473 8.28906C14.6545 8.28906 14.8262 8.32038 14.9629 8.38184C15.0996 8.44108 15.2015 8.52832 15.2676 8.64453C15.3359 8.75846 15.3701 8.90137 15.3701 9.07227C15.3701 9.24067 15.3359 9.38064 15.2676 9.49219C15.2015 9.60384 15.0996 9.68815 14.9629 9.74512C14.8285 9.80197 14.6573 9.83105 14.4502 9.83105H13.7188V8.28906H14.4473Z" />
        </svg>
      </div>
    `;
    })();
    const $showIn3dButton = (() => {
        const isMarked =
            Array.isArray(specifiedFlybys) && specifiedFlybys.length > 0;
        if (!isMarked) return "";
        const firstFlyby = specifiedFlybys.find(() => true);
        return `
      <div class="s3d-card__right-bottom-button"
        data-show-flat-in-flyby
        data-side="${firstFlyby.side}"
        data-control-point="${firstFlyby.controlPoint}"
        data-flyby="${firstFlyby.flyby}"
        data-type="flyby"
        change="true"
        data-flatid="${id}"
        ${TOOLTIP_ATTRIBUTE}="${i18n.t("Flat.buttons.showIn3d")}"
      >
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path fill-rule="evenodd" clip-rule="evenodd" d="M4 5.75V6.3315V18.25L11.5001 22.7031L12.0001 23L12.5001 22.7031L20 18.25V6.33149V5.75L19.5103 5.45925L12.0001 1L4.48968 5.45926L4 5.75ZM5 6.92526V17.6808L11.5001 21.5401L11.4999 10.7846L5 6.92526ZM12.4999 10.7846L12.5001 21.5401L19 17.6808V6.92523L12.4999 10.7846ZM18.531 6.04074L12.0001 2.16299L5.46903 6.04076L11.9999 9.91851L18.531 6.04074Z" fill="#1A1E21"></path>
        </svg>
      </div>
    `;
    })();

    const currency = i18n.t("Flat.information.priceText");

    const $status = (i18n, flat) => {
        const tooltipAttributes =
            flat.sale == 1
                ? `${TOOLTIP_ATTRIBUTE}="${i18n.t("unit_statuses.1_tooltip")}"`
                : "";
        return `
       <div class="s3d-card__status s3d-card__image-info" data-sale='${sale}' ${tooltipAttributes}>
          ${i18n.t(`unit_statuses.${sale}`)}
          ${s3d2spriteIcon("Info", "s3d-card__status-icon")}
        </div>
    `;
    };

    const $number = (i18n, flat) => {
        return `
      <div class="s3d-card__rooms-count s3d-card__image-info">
        ${i18n.t("Flat.information.area")}: ${numberWithCommas(flat.area)} ${i18n.t(
            "Flat.information.area_unit",
        )}
      </div>
    `;
    };

    const $price = () => {
        if (!show_prices) return "";
        if (!price || price === "0") {
            return `
    <div class="s3d-card__price">
          ${i18n.t("inquire_for_pricing")}
        </div>`;
        }
        if (currency.trim() == "$") {
            return `
        <div class="s3d-card__price">
          ${i18n.t("Flat.information.priceText")} ${numberWithCommas(price)}
        </div>
      `;
        }
        return `
      <div class="s3d-card__price">
        ${numberWithCommas(price)} ${i18n.t("Flat.information.priceText")}
      </div>
    `;
    };

    const $priceM2 = () => {
        if (!show_prices) return "";
        if (currency.trim() == "$") {
            return `
        <div class="s3d-card__price">
          <div class="s3d-card__name">
            ${i18n.t("Flat.information.priceText")}
            ${numberWithCommas(price_m2)}
            ${i18n.t("Flat.information.per")}
            ${i18n.t("Flat.information.area_unit")}
          </div>
        </div>
      `;
        }
        return `
      <div class="s3d-card__row">
        <div class="s3d-card__name">
          ${price_m2}
          ${i18n.t("Flat.information.priceText")}
          ${i18n.t("Flat.information.per")}
          ${i18n.t("Flat.information.area_unit")}
        </div>
      </div>
    `;
    };

    return `
    ${
        isMobile() || isTablet()
            ? `
            <div class="s3d-infoBox__flat-overlay" data-s3d-event="closed"></div>
          `
            : ""
    }
    <div class="s3d-card s3d2-infobox js-s3d-card" data-id="${id}" data-key="id" data-sale="${sale}">
      <!--<div class="s3d-card__header">
        <div class="left">

          ${
              project_deadline
                  ? `
            <div class="s3d-card__badge">
              ${project_deadline}
              ${s3d2spriteIcon("Construction", "s3d-card__badge-icon")}
            </div>
            `
                  : ""
          }
        </div>
        <div class="right">

        </div>

       ${$number(i18n, data)}
      </div>-->
      <div class="s3d-card__middle">
        <div class="s3d-card__flat-title">${i18n.t("ctr.nav.flat")} ${number}</div>
          ${$status(i18n, data)}
        ${isDesktop() ? "" : $closeBtn()}
        <!-- <div>${area} м²</div> -->
      </div>
      <div class="s3d-card__image">
        <img src="${
            src || imageDefault
        }" onerror="this.src='${imageDefault}'" data-key="src" loading="lazy">
      </div>
      <div class="s3d-card__info-wrapper">
        <div class="s3d-card__info-label-wrapper">
          <div class="s3d-card__info-label">
            ${rooms ? `${rooms} ${i18n.t("Flat.beds")}` : ""}
          </div>
          <div class="s3d-card__info-label">
            ${baths ? `${baths} ${i18n.t("Flat.baths")}` : ""}
          </div>
          <div class="s3d-card__info-label">
            ${area ? `${numberWithCommas(area)} ${i18n.t("Flat.information.area_unit")}` : ""}
          </div>
        </div>
        <div class="s3d-card__info-bottom">
            ${$price()}
            ${$vrButton}
        </div>

      <div class="s3d-card__buttons">
          ${isDesktop() && isNotDesktopTouchMode() ? "" : ButtonWithoutIcon("js-s3d-nav__btn", `style="width: 100%;margin-top: var(--space-2);" data-s3d-event="closed" data-type="flat" data-id="${id}"`, i18n.t("Flat.goToFlat"), "secondary")}
      </div>

      </div>
   </div>`;
}

export default Flat;
