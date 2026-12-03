import s3d2_FloorList from './s3d2-floor-list'
import s3d2_FloorZoom from './s3d2-floor-zoom'

function Floor_s3d2({ i18n, floorList = [], floorsOfActiveBuild = [], activeFloor, activeBuild, activeSection, hideOverlay, showPrices, getFlat }) {
    // console.log('floorList: ', floorList);

    const uniqueBuilds = [...new Map(
        floorList.map(floor => [floor.build, floor]))
    .values()];

    const $buildItems = uniqueBuilds
        .map(floor => {
            const isActive = floor.build === activeBuild;

            return `<button
                        class="s3d2-floor-page__build-list__button ${isActive ? 'active' : ''}"
                        data-type="build"
                        data-floor-id="${floor.id}"
                        data-floor_direct-btn=""
                        data-build="${floor.build}"
                        data-section="${floor.section}"
                        data-floor="${floor.floor}">

                        ${floor.build}
                    </button>`
        })
        .join('')

    return `
        <div class="s3d2-floor-page">
            ${s3d2_FloorZoom()}
            <div class="s3d2-floor-page__svg-container js-s3d-floor" data-svg-floor-zoom></div>
            ${s3d2_FloorList(floorsOfActiveBuild, activeFloor)}

            <div class="s3d2-floor-page__build-list">
                ${$buildItems}
            </div>
        </div>
    `;
}

export default Floor_s3d2;
