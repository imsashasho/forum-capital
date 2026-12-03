<a class="up-btn" href="#top"><span class="up-btn__text text-button">{{ _t('ui.common.up', 'Вгору') }}</span><span class="up-btn__box"><span class="up-btn__track">
                <svg class="ui-icon" role="presentation" aria-hidden="true">
                    <use xlink:href="#icon-arrow-top"></use>
                </svg>
                <svg class="ui-icon" role="presentation" aria-hidden="true">
                    <use xlink:href="#icon-arrow-top"></use>
                </svg></span></span></a>
    <div class="form-popup" data-form-popup data-lenis-prevent>
        <div class="form-popup-inner">
            <div class="form-popup-success" data-success>
                <p class="form-popup-success__title text-h3">{{ _t('ui.modal.thanks_title', 'Дякуємо за звернення!') }}</p>
                <p class="form-popup-success__text text-body">{{ _t('ui.modal.thanks_text', 'Ми зв\'яжемось з вами через декілька хвилин') }}</p><img class="form-popup-success__img" src="{{ asset('assets/images/icons/success.svg') }}" alt="Handshake icon">
                <button class="form-popup-success__button text-button" data-form-popup-close>{{ _t('ui.modal.close', 'Закрити') }}</button>
            </div>
            <div class="form-content">
                <div class="form-wrapper" data-form-wrapper="data-form-wrapper">
                    <div class="form-popup-close" data-form-popup-close="data-form-popup-close"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                            <path d="M4.05176 3.83984L7.67676 7.52832L11.2607 3.88379L12.3125 4.95312L8.72852 8.59863L12.3125 12.2432L11.2607 13.3135L7.67676 9.66895L4.05176 13.3564L3 12.2861L6.625 8.59863L3 4.91016L4.05176 3.83984Z" fill="#1c1c1e" />
                        </svg>
                    </div>
                    <form class="form" data-form="contact" autocomplete="off">
                        <div class="form-inner">
                            <div class="form-popup-info">
                                <h3 class="form-popup-info__title text-h3">{{ _t('ui.modal.callback_title', 'Зворотній дзвінок') }}</h3>
                                <p class="form-popup-info__descr text-body">{{ _t('ui.modal.callback_descr', 'Бажаєте дізнатися про вигідні умови розтермінування або актуальні знижки? Залиште заявку, і ми розповімо про всі доступні варіанти.') }}</p>
                            </div>
                            <div class="form-fields-wrap">
                                <div class="form-field form-field-input" data-field-input="data-field-input" data-field-name="data-field-name" data-status="field--inactive" data-before="">
                                    <input class="form-field__input" type="text" name="name" placeholder="{{ _t('ui.modal.name_placeholder', 'Введіть ім\'я') }}" />
                                    <div class="input-message" data-input-message="data-input-message"></div>
                                </div>
                                <div class="form-field disabled form-field-input" data-field-input="data-field-input" data-field-phone="data-field-phone" data-status="field--inactive" data-before="">
                                    <input class="form-field__input" type="tel" name="phone" placeholder="" />
                                    <div class="input-message" data-input-message="data-input-message"></div>
                                </div>
                                <div class="form-field form-field-input" data-field-input="data-field-input" data-field-email="data-field-email" data-status="field--inactive" data-before="">
                                    <input class="form-field__input" type="email" name="email" placeholder="{{ _t('ui.modal.email_placeholder', 'Введіть email') }}" />
                                    <div class="input-message" data-input-message="data-input-message"></div>
                                </div>
                            </div>
                        </div>
                        <button class="button-arrow" type="submit" data-btn-submit="data-btn-submit"><span class="text-button text-blue" data-btn-submit-text="data-btn-submit-text">{{ _t('ui.form.submit', 'Надіслати повідомлення') }}</span></button>
                        <div class="form-popup-info">
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-mobile" data-modal-mobile>
        <div class="modal-mobile-inner">
            <div class="modal-mobile-list">
                @if($primaryPhone)
                    <a class="modal-mobile-btn modal-mobile-btn--link" href="tel:{{ preg_replace('/[^+\d]/', '', $primaryPhone) }}"><span class="text-body">{{ _t('ui.form.call', 'Виклик') }} {{ $primaryPhone }}</span></a>
                @endif
                <button class="modal-mobile-btn modal-mobile-btn--open" data-open-form><span class="text-body">{{ _t('ui.form.order_callback', 'Замовити зворотній дзвінок') }}</span></button>
                <button class="modal-mobile-btn modal-mobile-btn--close" data-close-mobile><span class="text-body text-white">{{ _t('ui.modal.close', 'Закрити') }}</span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                        <path d="M6.86182 6.09668L11.5122 10.8281L16.1079 6.15234L17.1597 7.22168L12.563 11.8975L17.1597 16.5723L16.1079 17.6426L11.5112 12.9678L6.86182 17.6973L5.81006 16.6279L10.4595 11.8975L5.81006 7.16699L6.86182 6.09668Z" fill="white" />
                    </svg>
                </button>
            </div>
        </div>
    </div>
    <div class="popup-construction">
        <div class="popup-construction-inner">
            <button class="popup-construction-close" type="button" data-close-popup><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                    <path d="M4.05176 3.8396L7.67676 7.52808L11.2607 3.88354L12.3125 4.95288L8.72852 8.59839L12.3125 12.2429L11.2607 13.3132L7.67676 9.6687L4.05176 13.3562L3 12.2859L6.625 8.59839L3 4.90991L4.05176 3.8396Z" fill="#1C1C1E" />
                    <path d="M4.05176 3.8396L7.67676 7.52808L11.2607 3.88354L12.3125 4.95288L8.72852 8.59839L12.3125 12.2429L11.2607 13.3132L7.67676 9.6687L4.05176 13.3562L3 12.2859L6.625 8.59839L3 4.90991L4.05176 3.8396Z" fill="black" fill-opacity="0.2" />
                </svg>
            </button>
            <div class="popup-construction-content">
                <div class="popup-construction-swiper swiper">
                    <div class="popup-construction-swiper-wrapper swiper-wrapper"></div>
                </div>
                <div class="popup-construction-nav">
                    <button class="popup-construction-swiper-button popup-construction-swiper-button--prev swiper-button-prev"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path d="M11.3846 20L4 12L11.3846 4M4 12H20" stroke="#1C1C1E" stroke-width="2" />
                            <path d="M11.3846 20L4 12L11.3846 4M4 12H20" stroke="black" stroke-opacity="0.2" stroke-width="2" />
                        </svg>
                    </button>
                    <div class="popup-construction-swiper-number-wrapper"><span class="popup-construction-swiper-current-number text-body">1</span><span class="popup-construction-swiper-separator text-body">/</span><span class="popup-construction-swiper-total-number text-body">2</span></div>
                    <button class="popup-construction-swiper-button popup-construction-swiper-button--next swiper-button-next"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path d="M12.6154 4L20 12L12.6154 20M20 12L4 12" stroke="#1C1C1E" stroke-width="2" />
                            <path d="M12.6154 4L20 12L12.6154 20M20 12L4 12" stroke="black" stroke-opacity="0.2" stroke-width="2" />
                        </svg>
                    </button>
                </div>
            </div>
            <div class="popup-construction-text"><span class="popup-construction-date text-small" data-popup-date>
                    <svg class="ui-icon popup-construction-date-ico" role="presentation" aria-hidden="true">
                        <use xlink:href="#icon-calendar"></use>
                    </svg><span data-popup-date-value></span></span>
                <h3 class="popup-construction-title text-h3" data-popup-title></h3>
                <div class="popup-construction-body rich-text" data-popup-body></div>
                <div class="popup-construction-socials" data-popup-socials></div>
                <div class="popup-construction-cta" data-popup-cta></div>
            </div>
        </div>
    </div>
