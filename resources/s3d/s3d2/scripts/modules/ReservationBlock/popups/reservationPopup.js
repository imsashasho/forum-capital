import { TOOLTIP_ATTRIBUTE } from "../../../constants";


export function reservationPopup(i18n, flat, estimatedIncome = '', reservationAmount, settings = {}) {
  const t = key => i18n?.t?.(key) || key;
  const manager = settings?.manager_info || {};
  const managerName = manager?.name?.[i18n?.language || 'en'] || manager?.name?.en || '';
  const managerImg = manager?.img_2 || manager?.img || '';
  const managerTel = manager?.tel || '';
  const managerEmail = manager?.email || '';
  const formatPrice = v => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 }).format(v);

  
  return `
  <div class="s3d2-popup reservation-popup">

    <button data-popup-close class="popup-close">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
<path d="M17.707 8L13.207 12.5L17.707 17L17 17.707L12.5 13.207L8 17.707L7.29297 17L11.793 12.5L7.29297 8L8 7.29297L12.5 11.793L17 7.29297L17.707 8Z" fill="#1A1E21"/>
</svg>
</button>

    <!-- STEPS NAV (full width above columns) -->
    <div class="reservation-steps-nav">
      <button type="button" class="step-btn step-btn--active" data-nav-step="1">
        <span class="step-btn__label">${t('Reservation.reservationPopup.Step')} 1</span>
        <span class="step-btn__sep">|</span>
        <span class="step-btn__name">${t('Reservation.reservationPopup.descr.1')}</span>
      </button>
      <button type="button" class="step-btn step-btn--locked" data-nav-step="2" disabled>
        <span class="step-btn__label">${t('Reservation.reservationPopup.Step')} 2</span>
        <span class="step-btn__sep">|</span>
        <span class="step-btn__name">${t('Reservation.reservationPopup.descr.2')}</span>
      </button>
      <button type="button" class="step-btn step-btn--locked" data-nav-step="3" disabled>
        <span class="step-btn__label">${t('Reservation.reservationPopup.Step')} 3</span>
        <span class="step-btn__sep">|</span>
        <span class="step-btn__name">${t('Reservation.reservationPopup.descr.3')}</span>
      </button>
      <button type="button" class="step-btn step-btn--locked step-btn--success" data-nav-step="4" disabled>
        <span class="step-btn__label">${t('Reservation.reservationPopup.Success')} &#9825;</span>
        <span class="step-btn__sep">|</span>
        <span class="step-btn__name">${t('Reservation.reservationPopup.descr.4')}</span>
      </button>
    </div>

    <!-- HEADER (однаковий для всіх частин) -->
    <div class="reservation-header">

      <div class="reservation-flat-info">
        <div class="reservation-flat-info__top"> 
          <p class="reservation-strong" >${t('ctr.nav.flat')} ${flat.number}</p>
          <div class="s3d-flat-dashboard__status-label" ${flat.sale == 1 ? `${TOOLTIP_ATTRIBUTE}="${i18n.t('unit_statuses.1_tooltip')}"` : ''}  data-sale='${flat.sale}'>
              <span>${i18n.t(`sales.${flat.sale}`)}</span>
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                  <path d="M8 1C4.13404 1 1 4.13404 1 8C1 11.866 4.13404 15 8 15C11.866 15 15 11.866 15 8C15 4.13404 11.866 1 8 1ZM7.49414 6.64258C7.89296 6.64263 8.20081 6.74476 8.41699 6.94922C8.63313 7.15359 8.74121 7.41997 8.74121 7.74707C8.74118 7.81456 8.73381 7.93343 8.71875 8.10352C8.70374 8.27424 8.67603 8.4311 8.63574 8.57324L8.22266 10.125C8.18919 10.2494 8.15957 10.3918 8.13281 10.5518C8.10595 10.7117 8.0918 10.8332 8.0918 10.915C8.09185 11.1208 8.13562 11.2614 8.22266 11.3359C8.30978 11.4106 8.46125 11.4482 8.67578 11.4482C8.7763 11.4482 8.89024 11.4289 9.01758 11.3916C9.14481 11.3543 9.23695 11.3214 9.29395 11.293L9.18359 11.7734C8.85171 11.9121 8.58641 12.0179 8.38867 12.0908C8.19094 12.1636 7.96154 12.2002 7.7002 12.2002C7.29807 12.2002 6.98562 12.0957 6.7627 11.8877C6.53975 11.6797 6.42773 11.4157 6.42773 11.0957C6.42774 10.9715 6.43636 10.8445 6.45312 10.7148C6.46992 10.5851 6.49636 10.438 6.5332 10.2744L6.94531 8.7168C6.98212 8.56764 7.01389 8.42613 7.03906 8.29297C7.06411 8.15974 7.07617 8.03795 7.07617 7.92773C7.07615 7.72876 7.03797 7.58985 6.96094 7.51172C6.88379 7.43354 6.73626 7.39456 6.51855 7.39453C6.41128 7.39453 6.30078 7.41262 6.18848 7.44824C6.07638 7.4837 5.97971 7.51682 5.89941 7.54883L6.01074 7.06934C6.28219 6.95205 6.54199 6.85104 6.79004 6.76758C7.03797 6.68404 7.27296 6.64258 7.49414 6.64258ZM8.41406 3.7998C8.68563 3.7998 8.91767 3.89596 9.11035 4.08789C9.30315 4.27991 9.3994 4.51107 9.39941 4.78125C9.39941 5.0514 9.30314 5.28144 9.11035 5.47168C8.91764 5.66193 8.6857 5.75684 8.41406 5.75684C8.14253 5.75683 7.90935 5.66193 7.71484 5.47168C7.52065 5.28149 7.42383 5.05129 7.42383 4.78125C7.42384 4.51114 7.52053 4.27991 7.71484 4.08789C7.90933 3.89586 8.14251 3.79981 8.41406 3.7998Z" fill="none"/>
              </svg>
          </div>
        </div>
        <div class="reservation-flat-info__middle">
          <div class="flat-meta">
            <div class="meta-column">
              <strong class="reservation-strong">${flat.rooms}</strong>
              <span class="reservation-text">${t('Flat.information.rooms')}</span>
            </div>
            <div class="meta-column">
              <strong class="reservation-strong">${flat.floor}</strong>
              <span class="reservation-text">${t('Flat.information.floor')}</span>
            </div>
          </div>

          <div class="flat-img">
            <img src="${flat.img_big}" alt="flat"/>
          </div>
        </div>
        <div class="reservation-flat-info__bottom">
          <div class="meta-row">
            <span class="reservation-text">${t('Flat.information.area')}</span>
            <div class="meta-line"></div>
            <span class="reservation-text">${flat.area} ${t('area_unit')}</span>
          </div>
          <div class="meta-row">
            <span class="reservation-text">${t('Flat.information.life_area')}</span>
            <div class="meta-line"></div>
            <span class="reservation-text">${flat.life_room} ${t('area_unit')}</span>
          </div>
          </div>
        
      </div>
    </div>


    <!-- BODY -->
    <div class="reservation-body">
      <div id="form-preloader-docusign" class="preloader-docusign">
      
        <div class="loader-docusign"></div>
        <p class="reservation-strong"> ${t("Please wait, a PDF document is being generated.")}</p>
      </div>
      <!-- STEP 1 -->
      <div class="reservation-step active" data-step="1">

        <div class="reservation-step__wrap"> 
          <div class="reservation-step__sidebar">

            <div class="reservation-step__sidebar-tips">
            <h2 class="reservation-strong">${t('What is Reserve Unit?')}</h2>
            <p class="reservation-text"> ${t('By reserving an apartment, the unit is secured for you or for the person whose details you provide in the application.')} </p> 
            <div class="separate-line"></div>
            <ul class="tips-list"> 
              <li> <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                      <path d="M14.0405 3.29297C13.6501 2.90259 13.017 2.90264 12.6265 3.29297L5.99951 9.91895L3.37354 7.29297C2.983 6.90253 2.34997 6.90247 1.95947 7.29297C1.56905 7.68347 1.56906 8.31653 1.95947 8.70703L5.29248 12.04C5.68298 12.4305 6.31601 12.4305 6.70654 12.04L14.0405 4.70703C14.4308 4.31655 14.4308 3.68345 14.0405 3.29297Z" fill="#83AF8D"/>
                      </svg> 
                  <span  class="reservation-text">${t('The apartment price at the time of reservation is fixed and remains unchanged until the reservation period expires.')}</span>
              </li>
              <li> <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                      <path d="M14.0405 3.29297C13.6501 2.90259 13.017 2.90264 12.6265 3.29297L5.99951 9.91895L3.37354 7.29297C2.983 6.90253 2.34997 6.90247 1.95947 7.29297C1.56905 7.68347 1.56906 8.31653 1.95947 8.70703L5.29248 12.04C5.68298 12.4305 6.31601 12.4305 6.70654 12.04L14.0405 4.70703C14.4308 4.31655 14.4308 3.68345 14.0405 3.29297Z" fill="#83AF8D"/>
                      </svg> 
                  <span class="reservation-text">${t('The reservation period is n days.')}</span>
              </li>
              <li> <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                      <path d="M14.0405 3.29297C13.6501 2.90259 13.017 2.90264 12.6265 3.29297L5.99951 9.91895L3.37354 7.29297C2.983 6.90253 2.34997 6.90247 1.95947 7.29297C1.56905 7.68347 1.56906 8.31653 1.95947 8.70703L5.29248 12.04C5.68298 12.4305 6.31601 12.4305 6.70654 12.04L14.0405 4.70703C14.4308 4.31655 14.4308 3.68345 14.0405 3.29297Z" fill="#83AF8D"/>
                      </svg> 
                  <span class="reservation-text">${t('To reserve the apartment, a reservation payment is required.')}</span>
              </li>
              <li> <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                      <path d="M14.0405 3.29297C13.6501 2.90259 13.017 2.90264 12.6265 3.29297L5.99951 9.91895L3.37354 7.29297C2.983 6.90253 2.34997 6.90247 1.95947 7.29297C1.56905 7.68347 1.56906 8.31653 1.95947 8.70703L5.29248 12.04C5.68298 12.4305 6.31601 12.4305 6.70654 12.04L14.0405 4.70703C14.4308 4.31655 14.4308 3.68345 14.0405 3.29297Z" fill="#83AF8D"/>
                      </svg> 
                  <span class="reservation-text">${t('The reservation fee is ')} ${reservationAmount} </span>
              </li>
            </ul>
            </div>
          </div>

        <div class="reservation-step__form-wrap"> 
        <h2 class="reservation-title">${t('Reserve Unit')} ${flat.number}</h2>
        <p class="reservation-text"> ${t("To reserve the unit and proceed with the agreement, please provide your contact details")}</p>
        <form id="reservation-form" class="reservation-form"> 

          <div class="form-group">
            <label class="s3d2__contact__form__title">${t('Full Name (First and Last Name)')}*</label>
            <input type="text" class="TextInput s3d2-TextInput s3d2-TextInput--compact" name="name" placeholder="${t('John Smith')}"/>
            <span class="error"></span>
          </div>

          <div class="form-group" data-field-phone="data-field-phone" data-field-input="data-field-input" data-field-phone="data-field-phone" data-status="field--inactive">
            <label class="s3d2__contact__form__title">${t('YOUR PHONE')}*</label>
            <input type="text" class="TextInput s3d2-TextInput s3d2-TextInput--compact" name="phone" placeholder="${t('+1')}"/>
            <span class="error"></span>
          </div>

          <div class="form-group" >
            <label class="s3d2__contact__form__title">${t('YOUR EMAIL')}*</label>
            <input  type="email" class="TextInput s3d2-TextInput s3d2-TextInput--compact" name="email" placeholder="${t('Type your Email')}"/>
            <span class="error"></span>
          </div>

          <div class="form-group">
            <label class="s3d2__contact__form__title">${t('Address')}*</label>
            <input type="text" class="TextInput s3d2-TextInput s3d2-TextInput--compact" name="address" placeholder="${t('123 Main Street, City, State')}"/>
            <span class="error"></span>
          </div>

          <button type="submit" class="btn-primary">
            ${t('Next step')}
          </button>

        </form>
        </div>
        </div>
      </div>


      <!-- STEP 2 -->
      <div class="reservation-step" data-step="2">
        <div class="reservation-step__sidebar-tips reservation-step__sidebar-tips--step-2">
        <div class="reservation-step__sidebar-tips--wrap">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
          <path d="M17.8813 2.96191C16.585 2.18737 15.0677 1.86612 13.5688 2.05078C12.5999 2.17018 11.6752 2.49738 10.853 3.00098H4.00049C4.00132 2.48902 3.61086 2.05236 3.09131 2.00488C2.54129 1.95488 2.0544 2.36014 2.00439 2.91016L1.00439 13.9102C0.977654 14.2056 1.08369 14.4982 1.29346 14.708L7.79346 21.208C8.37878 21.7931 9.17286 22.1221 10.0005 22.1221C10.8281 22.122 11.6222 21.7932 12.2075 21.208C12.5053 20.9102 12.7356 20.5575 12.8911 20.1748C13.0237 20.2546 13.1626 20.3243 13.3062 20.3838C13.6848 20.5406 14.0907 20.6221 14.5005 20.6221C14.9103 20.6221 15.3162 20.5406 15.6948 20.3838C16.0734 20.227 16.4178 19.9977 16.7075 19.708C16.9973 19.4183 17.2274 19.0739 17.3843 18.6953C17.4651 18.5002 17.5252 18.2972 17.5649 18.0908C17.7084 18.111 17.854 18.1221 18.0005 18.1221L18.1548 18.1182C18.9263 18.08 19.6587 17.7567 20.2075 17.208C20.7927 16.6228 21.1214 15.8286 21.1216 15.001H22.0005C22.2814 15.0009 22.5493 14.8822 22.7388 14.6748C22.9281 14.4674 23.0219 14.1898 22.9966 13.9102L21.9966 2.91016C21.9466 2.36018 21.4596 1.95496 20.9097 2.00488C20.3599 2.05503 19.9545 2.541 20.0044 3.09082L20.0122 3.17871L19.0669 3.36914C18.8231 3.4171 18.5697 3.3725 18.3569 3.24414L18.3521 3.24121L17.8813 2.96191ZM8.58545 5.00098L6.79346 6.79297C6.20811 7.37833 5.87939 8.17316 5.87939 9.00098C5.87957 9.82856 6.20825 10.6228 6.79346 11.208C7.37878 11.7931 8.17286 12.1221 9.00049 12.1221C9.82814 12.122 10.6222 11.7932 11.2075 11.208L12.0864 10.3271L12.0874 10.3281C12.4624 9.95364 12.9705 9.74316 13.5005 9.74316C14.0302 9.7432 14.5387 9.95301 14.9136 10.3271L18.7935 14.208C19.0035 14.4183 19.1216 14.7038 19.1216 15.001C19.1214 15.298 19.0034 15.5829 18.7935 15.793C18.6094 15.977 18.3676 16.0908 18.1108 16.1162L18.0005 16.1221C17.7032 16.1221 17.4178 16.0031 17.2075 15.793L14.7075 13.293C14.3171 12.9028 13.6839 12.9028 13.2935 13.293C12.903 13.6835 12.9029 14.3175 13.2935 14.708L15.2935 16.708L15.3677 16.7891C15.4374 16.8741 15.4944 16.9694 15.5366 17.0713C15.5929 17.2073 15.6216 17.3538 15.6216 17.501C15.6215 17.648 15.5929 17.7938 15.5366 17.9297C15.4803 18.0656 15.3974 18.1889 15.2935 18.293C15.1894 18.3971 15.0652 18.4798 14.9292 18.5361C14.7933 18.5924 14.6476 18.6221 14.5005 18.6221C14.3534 18.6221 14.2077 18.5924 14.0718 18.5361C13.9358 18.4798 13.8116 18.397 13.7075 18.293L11.7075 16.293C11.3171 15.9028 10.6839 15.9028 10.2935 16.293C9.90296 16.6835 9.90294 17.3175 10.2935 17.708L10.7935 18.208L10.8677 18.29C11.0311 18.4895 11.1216 18.7408 11.1216 19.001C11.1214 19.298 11.0034 19.5829 10.7935 19.793C10.5832 20.0032 10.2978 20.122 10.0005 20.1221C9.70318 20.1221 9.41779 20.0032 9.20752 19.793L3.03857 13.624L3.82275 5.00098H8.58545ZM13.813 4.03613C14.8707 3.90582 15.9422 4.1319 16.8569 4.67871L16.8589 4.67969L17.3286 4.95898C17.9662 5.34221 18.7236 5.47578 19.4536 5.33203L19.4575 5.33105L20.1938 5.18164L20.9058 13.001H20.396C20.3364 12.9295 20.2738 12.8593 20.2075 12.793L16.3276 8.91309L16.1831 8.77637C15.4496 8.11308 14.4941 7.7432 13.5005 7.74316C12.5068 7.74316 11.5514 8.11304 10.8179 8.77637L10.6733 8.91309L9.79346 9.79297C9.58321 10.0032 9.29782 10.122 9.00049 10.1221C8.70318 10.1221 8.41779 10.0031 8.20752 9.79297C7.99755 9.58286 7.87957 9.29801 7.87939 9.00098C7.87939 8.70371 7.99739 8.41827 8.20752 8.20801L11.0171 5.39844C11.7716 4.64598 12.7554 4.16656 13.813 4.03613Z" fill="#1A1E21"/>
          </svg>
          <h4 class="reservation-strong">${t('Thank you for providing your details.')}</h4>
        </div>
        <p class="reservation-text"> ${t('The next step is to review and sign the reservation agreement, which secures the unit under your name for the reservation period. Please scroll down to review the agreement and enable the “Sign agreement & next” button.')}</p>
        </div>
        <div class="pdf-container">
          <iframe id="generated-pdf" width="100%" height="500px"></iframe>
        </div>

          <!--<button type="button" class="btn-primary" data-action="sign">
            ${t('Signed')}
          </button>-->

      </div>

 
      <!-- STEP 3 -->
      <div class="reservation-step" data-step="3">
        <div class="reservation-step__wrap"> 
          <div class="reservation-step__sidebar">
            <div class="reservation-step__sidebar-tips">
              <div class="reservation-step__sidebar-tips--title">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                  <path d="M17.8813 2.96191C16.585 2.18737 15.0677 1.86612 13.5688 2.05078C12.5999 2.17018 11.6752 2.49738 10.853 3.00098H4.00049C4.00132 2.48902 3.61086 2.05236 3.09131 2.00488C2.54129 1.95488 2.0544 2.36014 2.00439 2.91016L1.00439 13.9102C0.977654 14.2056 1.08369 14.4982 1.29346 14.708L7.79346 21.208C8.37878 21.7931 9.17286 22.1221 10.0005 22.1221C10.8281 22.122 11.6222 21.7932 12.2075 21.208C12.5053 20.9102 12.7356 20.5575 12.8911 20.1748C13.0237 20.2546 13.1626 20.3243 13.3062 20.3838C13.6848 20.5406 14.0907 20.6221 14.5005 20.6221C14.9103 20.6221 15.3162 20.5406 15.6948 20.3838C16.0734 20.227 16.4178 19.9977 16.7075 19.708C16.9973 19.4183 17.2274 19.0739 17.3843 18.6953C17.4651 18.5002 17.5252 18.2972 17.5649 18.0908C17.7084 18.111 17.854 18.1221 18.0005 18.1221L18.1548 18.1182C18.9263 18.08 19.6587 17.7567 20.2075 17.208C20.7927 16.6228 21.1214 15.8286 21.1216 15.001H22.0005C22.2814 15.0009 22.5493 14.8822 22.7388 14.6748C22.9281 14.4674 23.0219 14.1898 22.9966 13.9102L21.9966 2.91016C21.9466 2.36018 21.4596 1.95496 20.9097 2.00488C20.3599 2.05503 19.9545 2.541 20.0044 3.09082L20.0122 3.17871L19.0669 3.36914C18.8231 3.4171 18.5697 3.3725 18.3569 3.24414L18.3521 3.24121L17.8813 2.96191ZM8.58545 5.00098L6.79346 6.79297C6.20811 7.37833 5.87939 8.17316 5.87939 9.00098C5.87957 9.82856 6.20825 10.6228 6.79346 11.208C7.37878 11.7931 8.17286 12.1221 9.00049 12.1221C9.82814 12.122 10.6222 11.7932 11.2075 11.208L12.0864 10.3271L12.0874 10.3281C12.4624 9.95364 12.9705 9.74316 13.5005 9.74316C14.0302 9.7432 14.5387 9.95301 14.9136 10.3271L18.7935 14.208C19.0035 14.4183 19.1216 14.7038 19.1216 15.001C19.1214 15.298 19.0034 15.5829 18.7935 15.793C18.6094 15.977 18.3676 16.0908 18.1108 16.1162L18.0005 16.1221C17.7032 16.1221 17.4178 16.0031 17.2075 15.793L14.7075 13.293C14.3171 12.9028 13.6839 12.9028 13.2935 13.293C12.903 13.6835 12.9029 14.3175 13.2935 14.708L15.2935 16.708L15.3677 16.7891C15.4374 16.8741 15.4944 16.9694 15.5366 17.0713C15.5929 17.2073 15.6216 17.3538 15.6216 17.501C15.6215 17.648 15.5929 17.7938 15.5366 17.9297C15.4803 18.0656 15.3974 18.1889 15.2935 18.293C15.1894 18.3971 15.0652 18.4798 14.9292 18.5361C14.7933 18.5924 14.6476 18.6221 14.5005 18.6221C14.3534 18.6221 14.2077 18.5924 14.0718 18.5361C13.9358 18.4798 13.8116 18.397 13.7075 18.293L11.7075 16.293C11.3171 15.9028 10.6839 15.9028 10.2935 16.293C9.90296 16.6835 9.90294 17.3175 10.2935 17.708L10.7935 18.208L10.8677 18.29C11.0311 18.4895 11.1216 18.7408 11.1216 19.001C11.1214 19.298 11.0034 19.5829 10.7935 19.793C10.5832 20.0032 10.2978 20.122 10.0005 20.1221C9.70318 20.1221 9.41779 20.0032 9.20752 19.793L3.03857 13.624L3.82275 5.00098H8.58545ZM13.813 4.03613C14.8707 3.90582 15.9422 4.1319 16.8569 4.67871L16.8589 4.67969L17.3286 4.95898C17.9662 5.34221 18.7236 5.47578 19.4536 5.33203L19.4575 5.33105L20.1938 5.18164L20.9058 13.001H20.396C20.3364 12.9295 20.2738 12.8593 20.2075 12.793L16.3276 8.91309L16.1831 8.77637C15.4496 8.11308 14.4941 7.7432 13.5005 7.74316C12.5068 7.74316 11.5514 8.11304 10.8179 8.77637L10.6733 8.91309L9.79346 9.79297C9.58321 10.0032 9.29782 10.122 9.00049 10.1221C8.70318 10.1221 8.41779 10.0031 8.20752 9.79297C7.99755 9.58286 7.87957 9.29801 7.87939 9.00098C7.87939 8.70371 7.99739 8.41827 8.20752 8.20801L11.0171 5.39844C11.7716 4.64598 12.7554 4.16656 13.813 4.03613Z" fill="#1A1E21"/>
                </svg>
                <h4 class="reservation-strong">${t('Thank you for signing the reservation agreement.')}</h4>
              </div>
              <p class="reservation-text"> ${t('Your reservation deposit has been successfully received and the unit is now reserved for you.')}</p>
              <p class="reservation-text"> ${t('Our team will review the details and reach out shortly to guide you through the next steps.')}</p>
            </div>
          </div>
          <div class="reservation-step__form-wrap">
            <h3 class="reservation-strong">${t('A Secure Escrow Payment')}</h3>
            <ul class="help-list"> 
            <li> <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                    <path d="M14.0405 3.29297C13.6501 2.90259 13.017 2.90264 12.6265 3.29297L5.99951 9.91895L3.37354 7.29297C2.983 6.90253 2.34997 6.90247 1.95947 7.29297C1.56905 7.68347 1.56906 8.31653 1.95947 8.70703L5.29248 12.04C5.68298 12.4305 6.31601 12.4305 6.70654 12.04L14.0405 4.70703C14.4308 4.31655 14.4308 3.68345 14.0405 3.29297Z" fill="#83AF8D"/>
                    </svg> 
                <span>${t('Funds are held in a secure escrow account')}</span>
            </li>
            <li> <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                    <path d="M14.0405 3.29297C13.6501 2.90259 13.017 2.90264 12.6265 3.29297L5.99951 9.91895L3.37354 7.29297C2.983 6.90253 2.34997 6.90247 1.95947 7.29297C1.56905 7.68347 1.56906 8.31653 1.95947 8.70703L5.29248 12.04C5.68298 12.4305 6.31601 12.4305 6.70654 12.04L14.0405 4.70703C14.4308 4.31655 14.4308 3.68345 14.0405 3.29297Z" fill="#83AF8D"/>
                    </svg> 
                <span>${t('Full refund if canceled within the reservation period')}</span>
            </li>
            <li> <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                    <path d="M14.0405 3.29297C13.6501 2.90259 13.017 2.90264 12.6265 3.29297L5.99951 9.91895L3.37354 7.29297C2.983 6.90253 2.34997 6.90247 1.95947 7.29297C1.56905 7.68347 1.56906 8.31653 1.95947 8.70703L5.29248 12.04C5.68298 12.4305 6.31601 12.4305 6.70654 12.04L14.0405 4.70703C14.4308 4.31655 14.4308 3.68345 14.0405 3.29297Z" fill="#83AF8D"/>
                    </svg> 
                <span>${t('PCI compliant and fully encrypted')}</span>
            </li>
            </ul>
            <div class="reservation-agree-wrap">
            <span class="reservation-subtitle" >${t('Amount due:')}</span>
            <strong class="reservation-strong">${reservationAmount}</strong>
          </div>
          <div class = "reservation-period-wrap"> 
            <div class="space-between">
                <span class="reservation-text">${t('Reservation Period')}</span>
                <span class="reservation-text"><strong class="reservation-strong">7</strong> Days</span> 
            </div>
            <div class="space-between">
                <span class="reservation-text">${t('Purchase timeline')}</span>
                <span class="reservation-text"><strong class="reservation-strong">137 </strong>Days</span>
            </div>
          </div>
          <div class="reservation-check-wrap">
            <p class="reservation-text">
              ${t('The unit will be held for 7 days following the reservation.')}
            </p>
            <div class="reservation-check-svg" >
              <svg xmlns="http://www.w3.org/2000/svg" width="19" height="14" viewBox="0 0 19 14" fill="none">
                <path d="M18.5602 0.43934C17.9745 -0.146447 17.0249 -0.146447 16.4392 0.43934L6.4997 10.3788L2.56025 6.43934C1.97446 5.85355 1.02494 5.85355 0.439152 6.43934C-0.14631 7.02515 -0.146526 7.97475 0.439152 8.56043L5.43915 13.5604C6.02484 14.146 6.97448 14.1458 7.56025 13.5604L18.5602 2.56043C19.146 1.9747 19.1459 1.02514 18.5602 0.43934Z" fill="#83AF8D"/>
              </svg>
            </div>
            
          </div>
          <label class="reservation-label">
            <input type="checkbox" class="reservation-checkbox">
            <p class="reservation-text"> I understand this is a reservation intent, not a final purchase </p>
          </label>
            <button type="button" class="btn-primary" data-payload-btn disabled=true>
              ${t('Proceed to Secure Payment')}
            </button>
            <div>
             <p class="reservation-secure">
            ${t('Secure payment')}
          </p>
          <p class="reservation-text reservation-refund"> 
            ${t('Fully refundable if terms are not confirmed')}
          </p>
          </div>
          
          </div>
        </div>
      </div>


      <!-- STEP 4 (Success) -->
      <div class="reservation-step reservation-step--success" data-step="4">
        <div class="reservation-step__wrap">

          <!-- Left sidebar -->
          <div class="reservation-step__sidebar">
            <div class="reservation-step__sidebar-tips success-tip">
              <div class="success-tip__icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none">
                  <path d="M17.8813 2.96191C16.585 2.18737 15.0677 1.86612 13.5688 2.05078C12.5999 2.17018 11.6752 2.49738 10.853 3.00098H4.00049C4.00132 2.48902 3.61086 2.05236 3.09131 2.00488C2.54129 1.95488 2.0544 2.36014 2.00439 2.91016L1.00439 13.9102C0.977654 14.2056 1.08369 14.4982 1.29346 14.708L7.79346 21.208C8.37878 21.7931 9.17286 22.1221 10.0005 22.1221C10.8281 22.122 11.6222 21.7932 12.2075 21.208C12.5053 20.9102 12.7356 20.5575 12.8911 20.1748C13.0237 20.2546 13.1626 20.3243 13.3062 20.3838C13.6848 20.5406 14.0907 20.6221 14.5005 20.6221C14.9103 20.6221 15.3162 20.5406 15.6948 20.3838C16.0734 20.227 16.4178 19.9977 16.7075 19.708C16.9973 19.4183 17.2274 19.0739 17.3843 18.6953C17.4651 18.5002 17.5252 18.2972 17.5649 18.0908C17.7084 18.111 17.854 18.1221 18.0005 18.1221L18.1548 18.1182C18.9263 18.08 19.6587 17.7567 20.2075 17.208C20.7927 16.6228 21.1214 15.8286 21.1216 15.001H22.0005C22.2814 15.0009 22.5493 14.8822 22.7388 14.6748C22.9281 14.4674 23.0219 14.1898 22.9966 13.9102L21.9966 2.91016C21.9466 2.36018 21.4596 1.95496 20.9097 2.00488C20.3599 2.05503 19.9545 2.541 20.0044 3.09082L20.0122 3.17871L19.0669 3.36914C18.8231 3.4171 18.5697 3.3725 18.3569 3.24414L18.3521 3.24121L17.8813 2.96191Z" fill="#83AF8D"/>
                </svg>
              </div>
              <h4 class="reservation-strong">${t('Thank you for completing your reservation.')}</h4>
              <p class="reservation-text">${t('Your reservation deposit has been successfully received and the unit is now reserved for you.')}</p>
              <p class="reservation-text">${t('Our team will review the details and reach out shortly to guide you through the next steps.')}</p>
            </div>

            ${managerName ? `
            <div class="reservation-agent-card">
              <div class="reservation-agent-card__info">
                <p class="reservation-strong">${t('Any questions?')}</p>
                <div class="reservation-agent-card__contacts">
                  <span class="reservation-strong">${managerName}</span>
                  ${managerTel ? `<a href="tel:${managerTel}" class="reservation-text reservation-agent-card__link">${managerTel}</a>` : ''}
                  ${managerEmail ? `<a href="mailto:${managerEmail}" class="reservation-text reservation-agent-card__link">${managerEmail}</a>` : ''}
                </div>
              </div>
              ${managerImg ? `<div class="reservation-agent-card__photo"><img src="${managerImg}" alt="${managerName}"/></div>` : ''}
            </div>
            ` : ''}
          </div>

          <!-- Right main content -->
          <div class="reservation-step__form-wrap reservation-success-card">
            <div class="reservation-success-card__header">
              <div>
                <h2 class="reservation-title">${t('Congratulations')}</h2>
                <p class="reservation-text">${t('ctr.nav.flat')} ${flat.number} ${t('is reserved')}</p>
              </div>
              <div class="reservation-success-card__check">
                <svg xmlns="http://www.w3.org/2000/svg" width="44" height="44" viewBox="0 0 44 44" fill="none">
                  <circle cx="22" cy="22" r="22" fill="#83AF8D"/>
                  <path d="M32.5602 14.4393C31.9745 13.8536 31.0249 13.8536 30.4392 14.4393L18.4997 26.3788L12.5602 20.4393C11.9745 19.8536 11.0249 19.8536 10.4392 20.4393C9.8537 21.0252 9.85347 21.9748 10.4392 22.5604L17.4392 29.5604C18.0248 30.146 18.9745 30.1458 19.5602 29.5604L32.5602 16.5604C33.146 15.9747 33.1459 15.0251 32.5602 14.4393Z" fill="white"/>
                </svg>
              </div>
            </div>

            <div class="reservation-success-divider"></div>

            <div class="reservation-success-row">
              <div>
                <p class="reservation-strong">${t('Secure Deposit Paid')}</p>
                <p class="reservation-text">${t('Through Earnest Escrow service')}</p>
              </div>
              <div class="reservation-success-amount">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="12" viewBox="0 0 19 14" fill="none">
                  <path d="M18.5602 0.43934C17.9745 -0.146447 17.0249 -0.146447 16.4392 0.43934L6.4997 10.3788L2.56025 6.43934C1.97446 5.85355 1.02494 5.85355 0.439152 6.43934C-0.14631 7.02515 -0.146526 7.97475 0.439152 8.56043L5.43915 13.5604C6.02484 14.146 6.97448 14.1458 7.56025 13.5604L18.5602 2.56043C19.146 1.9747 19.1459 1.02514 18.5602 0.43934Z" fill="#83AF8D"/>
                </svg>
                <span class="reservation-strong">${reservationAmount}</span>
              </div>
            </div>

            <div class="reservation-success-divider"></div>

            <div class="reservation-success-row">
              <div>
                <p class="reservation-strong">${t('Reservation Agreement Signed')}</p>
                <p class="reservation-text">${t('ctr.nav.flat')} ${flat.number} ${t('reserved for 7 days')}</p>
              </div>
              <div class="reservation-success-amount">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="12" viewBox="0 0 19 14" fill="none">
                  <path d="M18.5602 0.43934C17.9745 -0.146447 17.0249 -0.146447 16.4392 0.43934L6.4997 10.3788L2.56025 6.43934C1.97446 5.85355 1.02494 5.85355 0.439152 6.43934C-0.14631 7.02515 -0.146526 7.97475 0.439152 8.56043L5.43915 13.5604C6.02484 14.146 6.97448 14.1458 7.56025 13.5604L18.5602 2.56043C19.146 1.9747 19.1459 1.02514 18.5602 0.43934Z" fill="#83AF8D"/>
                </svg>
                <span class="reservation-strong">${flat.price ? formatPrice(flat.price) : ''}</span>
              </div>
            </div>

            <div class="reservation-success-divider"></div>

            <button type="button" class="btn-primary btn-primary--dark" data-popup-close>
              ${t('Back to unit')}
            </button>
          </div>

        </div>
      </div>
    </div>

    <!-- WARNING OVERLAY -->
    
  </div>
  <div class="reservation-close-warning hidden" >
      <div class="reservation-close-warning__content">
        <h3 class="reservation-strong">${t('Are you sure you want to close?')}</h3>
        <p class="reservation-text">${t('Your reservation progress will be lost.')}</p>
        <div class="reservation-close-warning__actions">
          <button type="button" class="btn-primary" data-warning-action="stay">
            ${t('Stay')}
          </button>
          <button type="button" class="reservation-btn-secondary" data-warning-action="exit">
            ${t('Exit')}
          </button>
        </div>
      </div>
    </div>
  `;
}
