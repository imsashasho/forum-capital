import $s3d2GoToFloor from '../$s3d2GoToFloor';

export default function s3d2FloorPlanSection(i18n, flat, floorList) {
    return `<section class="s3d2-floor-section">
                <h1 class="s3d2-floor-section__title">${i18n.t("Flat.floor_plan")}</h1>
                ${$s3d2GoToFloor(i18n, flat, floorList, 's3d2-floor-info-separate-section')}
            </section>
           `
}
