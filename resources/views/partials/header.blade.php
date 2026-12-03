    <!-- START MENU-->
    <div class="menu" id="menu" data-menu aria-hidden="true">
        <div class="menu__bg">
            <video class="menu__video" autoplay muted loop playsinline preload="metadata" poster="{{ asset('assets/images/menu-poster.jpg') }}">
                <source src="{{ asset('assets/images/menu.mp4') }}" type="video/mp4">
            </video>
        </div>
        <div class="menu__content">
            @php
                $navHome = _t('ui.nav.home', 'Головна');
                $navProjects = _t('ui.nav.projects', 'Проєкти');
                $navAbout = _t('ui.nav.about', 'Про нас');
                $navNews = _t('ui.nav.news', 'Новини');
                $navContacts = _t('ui.nav.contacts', 'Контакти');
            @endphp
            <nav class="menu__list" aria-label="{{ _t('ui.menu.open', 'Меню') }}"><a class="menu__link text-h1" href="{{ route('pages.home') }}"><span class="btn-text btn-text--tight"><span class="btn-text__inner"><span class="btn-text__line">{{ $navHome }}</span><span class="btn-text__line">{{ $navHome }}</span></span></span></a><a class="menu__link text-h1" href="{{ route('projects.index') }}"><span class="btn-text btn-text--tight"><span class="btn-text__inner"><span class="btn-text__line">{{ $navProjects }}</span><span class="btn-text__line">{{ $navProjects }}</span></span></span></a><a class="menu__link text-h1" href="{{ route('pages.show', 'about') }}"><span class="btn-text btn-text--tight"><span class="btn-text__inner"><span class="btn-text__line">{{ $navAbout }}</span><span class="btn-text__line">{{ $navAbout }}</span></span></span></a><a class="menu__link text-h1" href="{{ route('news.index') }}"><span class="btn-text btn-text--tight"><span class="btn-text__inner"><span class="btn-text__line">{{ $navNews }}</span><span class="btn-text__line">{{ $navNews }}</span></span></span></a><a class="menu__link text-h1" href="#contacts"><span class="btn-text btn-text--tight"><span class="btn-text__inner"><span class="btn-text__line">{{ $navContacts }}</span><span class="btn-text__line">{{ $navContacts }}</span></span></span></a>
            </nav>
            <div class="menu__card">
                @if($salesAddress)
                    <div class="menu__office">
                        <p class="menu__office-title text-h3 text-dark-blue">{{ _t('ui.map.office', 'Офіс') }}</p>
                        <p class="menu__office-address text-body text-dark-blue">{{ $salesAddress }}</p>
                        @if($salesMapUrl && $salesMapUrl !== '#footer')
                            <div class="menu__office-btn"><a class="btn btn--compact" href="{{ $salesMapUrl }}"><span class="btn-text text-button"><span class="btn-text__inner"><span class="btn-text__line">{{ _t('ui.projects.show_on_map', 'Показати на мапі') }}</span><span class="btn-text__line">{{ _t('ui.projects.show_on_map', 'Показати на мапі') }}</span></span></span></a>
                            </div>
                        @endif
                    </div>
                @endif
                <div class="menu__divider"><span class="menu__divider-line"></span>
                    <svg class="ui-icon menu__divider-sign" role="presentation" aria-hidden="true">
                        <use xlink:href="#icon-logo-sign"></use>
                    </svg><span class="menu__divider-line"></span>
                </div>
                <div class="menu__contacts">
                    @if($primaryPhone)
                        <a class="menu__contact text-h3 text-dark-blue" href="tel:{{ preg_replace('/[^+\d]/', '', $primaryPhone) }}">{{ $primaryPhone }}</a>
                    @endif
                    @if($primaryEmail)
                        <a class="menu__contact text-h3 text-dark-blue" href="mailto:{{ $primaryEmail }}">{{ $primaryEmail }}</a>
                    @endif
                    @if($socialLinks->isNotEmpty())
                        <div class="menu__socials">
                            @foreach($socialLinks as $social)
                                @php
                                    $socialIcon = \App\Modules\Shared\Support\SocialIcon::forName($social['name'] ?? '');
                                @endphp
                                <a class="social" href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['name'] }}"><span class="social__fill"></span>
                                    <svg class="ui-icon social__ico" role="presentation" aria-hidden="true">
                                        <use xlink:href="#{{ $socialIcon }}"></use>
                                    </svg></a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <!-- END MENU-->

    <!-- START HEADER-->
    <header class="header" data-header>
        <div class="header__inner"><a class="logo header__logo" href="{{ route('pages.home') }}" aria-label="Forum Capital"><span class="logo__sign"></span><span class="logo__text"><span class="logo__col logo__col--forum"><span class="logo__word"></span><span class="logo__word"></span></span><span class="logo__col logo__col--capital"><span class="logo__word"></span><span class="logo__word"></span></span></span></a>
            <div class="header__right">
                @php
                    $isUk = app()->getLocale() === 'uk';
                @endphp
                <div class="header__lang">
                    <a class="header__lang-{{ $isUk ? 'current' : 'alt text-button-underline' }}" href="{{ route('locale.switch', ['locale' => 'uk']) }}" aria-label="{{ $isUk ? 'Українська версія сайту' : 'Перемкнути на українську' }}">
                        @if($isUk)
                            <span class="btn-text text-button"><span class="btn-text__inner"><span class="btn-text__line">УКР</span><span class="btn-text__line">УКР</span></span></span>
                        @else
                            УКР
                        @endif
                    </a>
                    <span class="header__lang-divider"></span>
                    <a class="header__lang-{{ $isUk ? 'alt text-button-underline' : 'current' }}" href="{{ route('locale.switch', ['locale' => 'en']) }}" aria-label="{{ $isUk ? 'Switch to English' : 'English version of the site' }}">
                        @if($isUk)
                            ENG
                        @else
                            <span class="btn-text text-button"><span class="btn-text__inner"><span class="btn-text__line">ENG</span><span class="btn-text__line">ENG</span></span></span>
                        @endif
                    </a>
                </div>
                @if($primaryPhone)
                    @php
                        $primaryPhoneHref = preg_replace('/[^+\d]/', '', $primaryPhone);
                    @endphp
                    <a class="header__phone" href="tel:{{ $primaryPhoneHref }}">
                        <svg class="ui-icon header__phone-ico" role="presentation" aria-hidden="true">
                            <use xlink:href="#icon-phone"></use>
                        </svg><span class="btn-text text-button"><span class="btn-text__inner"><span class="btn-text__line">{{ $primaryPhone }}</span><span class="btn-text__line">{{ $primaryPhone }}</span></span></span></a><a class="header__btn btn btn--compact" href="tel:{{ $primaryPhoneHref }}"><span class="btn-text text-button"><span class="btn-text__inner"><span class="btn-text__line">{{ _t('ui.form.order_call', 'Замовити дзвінок') }}</span><span class="btn-text__line">{{ _t('ui.form.order_call', 'Замовити дзвінок') }}</span></span></span></a>
                @endif
                <button class="menu-btn header__menu-btn" type="button" aria-label="{{ _t('ui.menu.open', 'Меню') }}" data-menu-toggle aria-expanded="false" aria-controls="menu"><span class="btn-text text-button"><span class="btn-text__inner"><span class="btn-text__line">{{ _t('ui.menu.open', 'Меню') }}</span><span class="btn-text__line">{{ _t('ui.menu.open', 'Меню') }}</span></span></span><span class="menu-btn__burger"><span></span><span></span></span>
                </button>
            </div>
        </div>
    </header>
