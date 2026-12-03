        <!-- START FOOTER-->
        <footer class="footer" id="contacts">
            <div class="footer__cards">
                <section class="footer__card">
                    <h2 class="footer__title text-h1">{{ _t('ui.footer.contacts_title', 'Контакти') }}</h2>
                    <div class="footer__info">
                        <div class="footer__col">
                            @if($salesAddress)
                                <div class="footer__block">
                                    <div class="footer__block-label">
                                        <svg class="ui-icon footer__block-ico" role="presentation" aria-hidden="true">
                                            <use xlink:href="#icon-pin"></use>
                                        </svg>
                                        <h3 class="text-h3">{{ _t('ui.footer.office_address_title', 'Адреса') }}</h3>
                                    </div>
                                    <p class="text-body text-gray">{{ $salesAddress }}</p>
                                    @if($salesMapUrl && $salesMapUrl !== '#footer')
                                        <div class="footer__block-btn"><a class="btn btn--compact" href="{{ $salesMapUrl }}" target="_blank" rel="noopener noreferrer"><span class="btn-text text-button"><span class="btn-text__inner"><span class="btn-text__line">{{ _t('ui.projects.show_on_map', 'Показати на мапі') }}</span><span class="btn-text__line">{{ _t('ui.projects.show_on_map', 'Показати на мапі') }}</span></span></span></a>
                                        </div>
                                    @endif
                                </div><span class="footer__line"></span>
                            @endif
                            @if($workScheduleRows->isNotEmpty())
                                <div class="footer__block">
                                    <div class="footer__block-label">
                                        <svg class="ui-icon footer__block-ico" role="presentation" aria-hidden="true">
                                            <use xlink:href="#icon-calendar"></use>
                                        </svg>
                                        <h3 class="text-h3">{{ _t('ui.footer.schedule_label', 'Графік роботи') }}</h3>
                                    </div>
                                    <p class="text-body text-gray">{!! $workScheduleRows->map(fn (string $row) => e($row))->implode('<br>') !!}</p>
                                </div>
                            @endif
                        </div>
                        <div class="footer__col">
                            @if($primaryPhone)
                                <div class="footer__block">
                                    <div class="footer__block-label">
                                        <svg class="ui-icon footer__block-ico" role="presentation" aria-hidden="true">
                                            <use xlink:href="#icon-phone"></use>
                                        </svg>
                                        <h3 class="text-h3">{{ _t('ui.footer.connection_label', 'Зв\'язок') }}</h3>
                                    </div><a class="footer__link text-body text-gray" href="tel:{{ preg_replace('/[^+\d]/', '', $primaryPhone) }}">{{ $primaryPhone }}</a>
                                </div><span class="footer__line"></span>
                            @endif
                            @if($primaryEmail)
                                <div class="footer__block">
                                    <div class="footer__block-label">
                                        <svg class="ui-icon footer__block-ico" role="presentation" aria-hidden="true">
                                            <use xlink:href="#icon-mail"></use>
                                        </svg>
                                        <h3 class="text-h3">{{ _t('ui.footer.email', 'Email') }}</h3>
                                    </div><a class="footer__link text-body text-gray" href="mailto:{{ $primaryEmail }}">{{ $primaryEmail }}</a>
                                </div><span class="footer__line"></span>
                            @endif
                            @if($socialLinks->isNotEmpty())
                                <div class="footer__block">
                                    <div class="footer__block-label">
                                        <h3 class="text-h3">{{ _t('ui.common.socials_title', 'Соціальні мережі') }}</h3>
                                    </div>
                                    <div class="footer__socials">
                                        @foreach($socialLinks as $social)
                                            @php
                                                $socialIcon = \App\Modules\Shared\Support\SocialIcon::forName($social['name'] ?? '');
                                            @endphp
                                            <a class="social social--sm" href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['name'] }}"><span class="social__fill"></span>
                                                <svg class="ui-icon social__ico" role="presentation" aria-hidden="true">
                                                    <use xlink:href="#{{ $socialIcon }}"></use>
                                                </svg></a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
                <section class="footer__card">
                    <div class="footer__form-state" data-footer-form-state>
                        <div class="footer__head">
                            <h2 class="text-h1">{{ _t('ui.footer.feedback_title', 'Зворотній зв\'язок') }}</h2>
                            <p class="text-body text-gray">{{ _t('ui.footer.feedback_subtitle', 'Заповніть форму, і ми зв\'яжемося з Вами') }}</p>
                        </div>
                        <form class="footer__form" data-form="contact" autocomplete="off">
                            <div class="footer__fields">
                                <div class="footer__field" data-field-input data-field-name data-status="field--inactive">
                                    <input class="footer__input" type="text" name="name" placeholder="{{ _t('ui.footer.name_placeholder', 'Введіть Ваше ім\'я') }}">
                                    <div class="footer__field-message" data-input-message></div>
                                </div>
                                <div class="footer__field footer__field--phone" data-field-input data-field-phone data-status="field--inactive">
                                    <input class="footer__input" type="tel" name="phone">
                                    <div class="footer__field-message" data-input-message></div>
                                </div>
                                <div class="footer__field footer__field--message">
                                    <textarea class="footer__input footer__textarea" name="message" rows="2" placeholder="{{ _t('ui.footer.message_placeholder', 'Введіть Ваше повідомлення') }}"></textarea>
                                </div>
                            </div>
                            <label class="checkbox footer__consent" data-consent>
                                <input class="checkbox__input" type="checkbox" name="consent" checked><span class="checkbox__box">
                                    <svg class="ui-icon checkbox__check" role="presentation" aria-hidden="true">
                                        <use xlink:href="#icon-check"></use>
                                    </svg></span><span class="checkbox__label text-body">{{ _t('ui.footer.consent_prefix', 'Я згоден на обробку персональних даних і запис телефонного дзвінка. Відповідно до Закону України') }} <a class="footer__privacy" href="{{ route('pages.show', 'privacy-policy') }}">{{ _t('ui.footer.consent_link_text', '«Про захист персональних даних»') }}</a></span>
                            </label>
                            <button class="btn-icon footer__submit" type="submit" data-btn-submit><span class="btn-text text-button"><span class="btn-text__inner"><span class="btn-text__line" data-btn-submit-text>{{ _t('ui.form.submit', 'Надіслати повідомлення') }}</span><span class="btn-text__line">{{ _t('ui.form.submit', 'Надіслати повідомлення') }}</span></span></span><span class="btn-icon__box"><span class="btn-icon__track">
                                        <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true">
                                            <use xlink:href="#icon-arrow-right"></use>
                                        </svg>
                                        <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true">
                                            <use xlink:href="#icon-arrow-right"></use>
                                        </svg></span></span></button>
                        </form>
                    </div>
                    <div class="footer__success" data-footer-success hidden>
                        <div class="footer__head">
                            <h2 class="text-h1">{!! _t('ui.form.thanks_title', 'ДЯКУЄМО ЗА <br> ЗВЕРНЕННЯ') !!}</h2>
                            <p class="text-body text-gray">{{ _t('ui.form.thanks_subtitle', 'Ми зв\'яжемось з вами найближчим часом для уточнення деталей!') }}</p>
                        </div>
                        <span class="footer__success-logo" aria-hidden="true"></span>
                        <button class="btn-icon footer__success-btn" type="button" data-footer-success-close><span class="btn-text text-button"><span class="btn-text__inner"><span class="btn-text__line">{{ _t('ui.form.close_message', 'Закрити повідомлення') }}</span><span class="btn-text__line">{{ _t('ui.form.close_message', 'Закрити повідомлення') }}</span></span></span><span class="btn-icon__box"><span class="btn-icon__track">
                                    <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true">
                                        <use xlink:href="#icon-close"></use>
                                    </svg>
                                    <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true">
                                        <use xlink:href="#icon-close"></use>
                                    </svg></span></span></button>
                    </div>
                </section>
            </div>
            <div class="footer__bottom">
                <div class="footer__copy text-body text-gray"><span>© {{ now()->year }} {{ $siteName }}.</span>@if($footerRightsText)<span>{{ $footerRightsText }}</span>@endif</div>
                <div class="footer__bottom-right"><a class="footer__studio" href="#" aria-label="Smartorange" target="_blank" rel="noopener"><img src="{{ asset('assets/images/smarto.svg') }}" alt=""></a></div>
            </div>
        </footer>
        <!-- END FOOTER-->
