function s3d2_FloorZoom() {
    return `<div class="s3d2-floor-page__zoom-container">
                <button type="button" class="s3d2-floor-page__zoom-container__plus" data-flat-floor-zoom-button-up>
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 12 12" fill="none">
                        <path d="M6.5 0V5.50195H12V6.50195H6.5V12H5.5V6.50195H0V5.50195H5.5V0H6.5Z" fill="var(--s3d2-color-gray-900)"/>
                    </svg>
                </button>
                <button type="button" class="s3d2-floor-page__zoom-container__minus" data-flat-floor-zoom-button-down>
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="1" viewBox="0 0 12 1" fill="none">
                        <path d="M8.74224e-08 1L0 1.04907e-06L12 0L12 1L8.74224e-08 1Z" fill="var(--s3d2-color-gray-900)"/>
                    </svg>
                </button>
            </div>`
}

export default s3d2_FloorZoom
