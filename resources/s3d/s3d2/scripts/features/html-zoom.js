import WZoom from 'vanilla-js-wheel-zoom';
import throttle from 'lodash/throttle';

/**
 * WZoom вимірює свій viewport (це батьківський елемент того, що зумиться) рівно
 * один раз — у _prepare(). Далі в _computePosition() він змішує закешовані
 * viewport.originalLeft/Top зі свіжим getBoundingClientRect(), тож точка,
 * навколо якої відбувається зум, зміщується від центру рівно на
 * (де контейнер зараз) - (де він був на момент вимірювання).
 *
 * На сторінці квартири блок поверху рендериться всередині
 * [data-container-explication-floor="1"] зі style="display:none", тому інстанс
 * створюється з viewport 0x0 у точці (0,0) — звідси і зум не по центру.
 *
 * refresh() перевимірює все через публічний prepare() і повертає назад поточний
 * масштаб/зсув — сам по собі prepare() скидає зум до minScale.
 */
function refresh(instance) {
  if (!instance || !instance.content || !instance.content.$element) return;

  const { currentTop, currentLeft, currentScale } = instance.content;

  instance.prepare();

  // Елемент, що зумиться, буває shrink-to-fit (у .s3d2-apartment__floor-info
  // width: 100% закоментований) і може схлопнутись у нуль. Тоді підставляємо
  // розмір viewport-а: на точку зуму це не впливає, зате не ділимо на нуль.
  const { content, viewport } = instance;
  if (!content.originalWidth && viewport.originalWidth) {
    content.originalWidth = viewport.originalWidth;
    content.currentWidth = content.originalWidth * content.currentScale;
  }
  if (!content.originalHeight && viewport.originalHeight) {
    content.originalHeight = viewport.originalHeight;
    content.currentHeight = content.originalHeight * content.currentScale;
  }

  if (currentScale && currentScale !== instance.content.minScale) {
    instance.transform(currentTop, currentLeft, currentScale);
  }
}

// Поки елемент прихований, у нього нульові розміри, і _computePosition ділить
// на нуль — зсув стає NaN і трансформа ламається. Краще пропустити крок зуму.
function isMeasurable(instance) {
  return Boolean(
    instance &&
    instance.content &&
    instance.content.originalWidth &&
    instance.content.originalHeight
  );
}

export const htmlZoom = (wrapper, scrollSelector, params = {}, maxScale = 2.5) => {
  // console.log(params);

  const checkNavigationVisibility = throttle(checkNavigationVisibilityBody, 300);

  //const elementToZoom = wrapper.querySelector(scrollSelector);
  const elementsToZoom = wrapper.querySelectorAll(scrollSelector);

  const step = 30;
  const max_scale = maxScale;

  // const instance = WZoom.create(elementToZoom, {
  //   type: 'html',
  //   minScale: 1,
  //   maxScale: max_scale,
  //   zoomOnClick: false,
  //   width: window.innerWidth,
  //   height: window.innerHeight,
  //   smoothTime: 0.25,
  //   ...params
  // });

  const controls = Array.from(elementsToZoom).map((elementToZoom) => {
    const instance = WZoom.create(elementToZoom, {
      type: 'html',
      minScale: 1,
      maxScale: max_scale,
      zoomOnClick: false,
      // width/height навмисно не задаємо, щоб WZoom прочитав реальні
      // offsetWidth/offsetHeight елемента. Раніше сюди йшли
      // window.innerWidth/innerHeight — і межі перетягування та обмеження при
      // zoom-out рахувались від неіснуючого блоку розміром з вікно браузера.
      smoothTime: 0.25,
      ...params
    });

    return { elementToZoom, instance };
  });

  // elementToZoom.style.willChange = 'transform'; s
  // zoomTutorial();
  //wrapper.addEventListener('wheel',function(evt){
  //  checkNavigationVisibility(evt, instance);
  //});

  function onZoomNavClick(evt) {
    const target = evt.target.closest('[data-zoom]');
    if (!target) return;

    const container = target.closest('[data-floor-zoom-container]');
    const current = container
      ? controls.find((control) => container.contains(control.elementToZoom))
      : controls[0];

    if (!current) return;
    const { instance, elementToZoom } = current;

    // Перед будь-якою дією перевимірюємо контейнер, інакше зум крутиться
    // навколо позиції, актуальної на момент створення інстансу.
    refresh(instance);
    if (!isMeasurable(instance)) return;

    const state = instance.content;
    const elementBBox = elementToZoom.getBoundingClientRect();
    switch (target.dataset.zoom) {
      case 'up':
        document.documentElement.classList.contains('mobile') ? instance.maxZoomUp() : instance.zoomUp();
        break;
      case 'down':
        document.documentElement.classList.contains('mobile') ? instance.maxZoomDown() : instance.zoomDown();
        break;
      case 'left':
        if (state.currentScale === 1) return;
        if (elementBBox.left >= 0) return;
        instance.transform(state.currentTop, state.currentLeft + step, state.currentScale);
        break;
      case 'right':
          if (state.currentScale === 1) return;
          if (elementBBox.right <= window.innerWidth) return;
        instance.transform(state.currentTop, state.currentLeft - step, state.currentScale);
        break;
      case 'upward':
        if (state.currentScale === 1) return;
        if (elementBBox.top >= 0) return;
        instance.transform(state.currentTop + step, state.currentLeft, state.currentScale);
        break;
        case 'downward':
          if (state.currentScale === 1) return;
          if (elementBBox.bottom <= window.innerHeight) return;
        instance.transform(state.currentTop - step, state.currentLeft, state.currentScale);
        break;

      default:
        break;
    }
  }

  wrapper.addEventListener('click', onZoomNavClick);

  // Ресайз рухає контейнер — без цього після зміни розміру вікна зум знову
  // крутився б навколо старої точки.
  const onWindowResize = throttle(() => {
    controls.forEach((control) => refresh(control.instance));
  }, 200);

  window.addEventListener('resize', onWindowResize);


  function checkNavigationVisibilityBody(event, instance) {
    const state = instance.content;
    const elementBBox = elementToZoom.getBoundingClientRect();
    wrapper[0].querySelector('[data-zoom="down"]').style.opacity = (state.currentScale === 1) ? 0.5 : 1;
    wrapper[0].querySelector('[data-zoom="up"]').style.opacity = (state.currentScale >= max_scale) ? 0.5 : 1;
    wrapper[0].querySelector('[data-zoom="left"]').style.opacity = (elementBBox.left >= 0) ? 0.5 : 1;
    wrapper[0].querySelector('[data-zoom="right"]').style.opacity = (elementBBox.right <= window.innerWidth*1.05) ? 0.5 : 1;
    wrapper[0].querySelector('[data-zoom="upward"]').style.opacity = (elementBBox.top >= -5) ? 0.5 : 1;
    wrapper[0].querySelector('[data-zoom="downward"]').style.opacity = (elementBBox.bottom <= window.innerHeight*1.05) ? 0.5 : 1;
  }


  // wrapper[0].insertAdjacentHTML('beforeend', `
  //   <div class="zoom-navigation" >
  //     ${plusIcon('data-zoom="up"')}
  //     ${minusIcon('data-zoom="down"')}
  //     ${leftIcon('data-zoom="left"')}
  //     ${rightIcon('data-zoom="right"')}
  //     ${upIcon('data-zoom="upward"')}
  //     ${downIcon('data-zoom="downward"')}
  //     ${infoIcon('data-zoom-tutorial')}
  //   </div>
  // `);

  function zoomTutorial() {
    wrapper[0].insertAdjacentHTML('beforeend', `
      <div class="s3d-flyby-zoom-tutorial" data-zoom-tutorial-container>
        ${closeIcon('class="s3d-flyby-zoom-tutorial__close" data-zoom-tutorial-container-close')}
        <div class="s3d-flyby-zoom-tutorial__title">Zoom and move to select a location</div>
        ${iconZoomLoop()}
        ${moveIcon()}
      </div>
    `);
    const zoomContainer = wrapper[0].querySelector('[data-zoom-tutorial-container]');

    wrapper[0].addEventListener('click',function(evt){
      const target = evt.target.closest('[data-zoom-tutorial-container-close]');
      if (!target) return;
      zoomContainer.classList.remove('active');
    });
    wrapper[0].addEventListener('click',function(evt){
      const target = evt.target.closest('[data-zoom-tutorial]');
      if (!target) return;
      zoomContainer.classList.toggle('active');
    });
  }


  function getControlByTarget(target) {
    const container = target.closest('[data-floor-zoom-container]');
    if (!container) return controls[0] || null; // fallback — старий елемент, якщо контейнера нема
    const found = controls.find((c) => container.contains(c.elementToZoom));
    return found || null;
  }

  // instance
  // return {
  //   instance,
  //   zoomUp: () => {
  //     instance.zoomUp();
  //   },
  //   zoomDown: () => {
  //     instance.zoomDown();
  //   },
  //   setDefault: () => {
  //     instance.maxZoomDown();
  //   },
  //   destroy: () => {
  //     instance.destroy();
  //   },
  //   prepare: () => {
  //     instance.prepare();
  //   }
  // };

  return {
    getByTarget: (target) => {
      const control = getControlByTarget(target);
      if (!control) return null;

      const { instance } = control;

      // zoomUp/zoomDown зумлять у центр viewport-а, тож перед кожним кроком
      // перечитуємо його реальну геометрію.
      const zoom = (method) => () => {
        refresh(instance);
        if (!isMeasurable(instance)) return;
        instance[method]();
      };

      return {
        instance,
        zoomUp: zoom('zoomUp'),
        zoomDown: zoom('zoomDown'),
        setDefault: () => instance.maxZoomDown(),
        destroy: () => instance.destroy(),
        prepare: () => instance.prepare(),
        refresh: () => refresh(instance),
      };
    },

    prepareAll: () => controls.forEach((control) => control.instance.prepare()),
    // те саме, що prepareAll, але без скидання поточного масштабу
    refreshAll: () => controls.forEach((control) => refresh(control.instance)),
    destroyAll: () => {
      window.removeEventListener('resize', onWindowResize);
      wrapper.removeEventListener('click', onZoomNavClick);
      controls.forEach((control) => control.instance.destroy());
    },
  };
}
