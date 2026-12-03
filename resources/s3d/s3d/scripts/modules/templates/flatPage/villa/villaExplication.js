export function VillaExplicationPropertyRow(title, value, i18n, order, index) {
  // console.log(order, index);
  return `
      <div class="s3d-villa__floor-explication-screen-info-row">
        <div class="s3d-villa__floor-explication-screen-info-row-title">${Number(order) ? order : index + 1}. ${title}</div>
        <div class="s3d-villa__floor-explication-screen-info-row-blank"></div>
        <div class="s3d-villa__floor-explication-screen-info-row-value">
          ${value}  ${i18n.t('area_unit')}
        </div>
      </div>
    `;
}
