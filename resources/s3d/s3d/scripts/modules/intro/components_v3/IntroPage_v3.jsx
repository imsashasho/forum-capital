import React, { useState, useRef, useEffect } from "react";
import converter from "number-to-words";

import "../../../../styles/intro_Page_v3.scss";

import { initLazyMap } from "../../../modules/flat/mapBox/mapInit";
import { get } from "lodash";

import { DEFAULT_DATA, computeUnitStats } from "./defaultData_v3";
import { buildIntroData } from "./introConfig";
import { useReveal } from "./useReveal";

import { UrgencyBanner } from "./UrgencyBanner";
import { NavBar } from "./NavBar";
import { HeroSection } from "./HeroSection";
import { IntroSection } from "./IntroSection";
import { StatsBar } from "./StatsBar";
import { ResidencesSection } from "./ResidencesSection";
import { FeaturesSection } from "./FeaturesSection";
import { DesignQuote } from "./DesignQuote";
import { AmenitiesSection } from "./AmenitiesSection";
import { ExploreSection } from "./ExploreSection";
import { LocationSection } from "./LocationSection";
import { TeamSection } from "./TeamSection";
import { RegisterSection } from "./RegisterSection";
import { StickyCtaBar } from "./StickyCtaBar";
import { FooterSection } from "./FooterSection";

import { PresentationModal } from "./PresentationModal";
import { PdfModal } from "./PdfModal";
import { TourModal } from "./TourModal";
import { FactSheetModal } from "./FactSheetModal";
import { MapModal } from "./MapModal";
import { DisclaimerModal } from "./DisclaimerModal";

import MusicPlayerCore from "../MusicPlayer/MusicPlayerCore";

/* ─── helpers ─────────────────────────────────────────────────────────────── */

/* ─── normalize meetingTypes for PresentationModal ─ */
function normalizeMeetingTypes(rawTypes = []) {
    return rawTypes.map((mt) => ({
        id: mt.id,
        label: mt.label || mt.name,
        description: mt.description || mt.detail,
        imageSrc: mt.imageSrc || mt.image || "",
    }));
}

/* ─── normalize footer data for FooterSection ─────── */
function normalizeFooter(f = {}) {
    const sg = f.salesGallery || {};
    const pr = f.project || {};
    const st = f.salesTeam || {};

    return {
        logoSrc: f.logoSrc,
        logoAlt: f.logoAlt,
        tagline: f.tagline,
        galleryLabel: sg.label,
        galleryLines: [sg.line1, sg.line2].filter(Boolean),
        galleryHours: st.hours,
        projectLabel: pr.label,
        projectLines: [pr.line1, pr.line2, pr.note].filter(Boolean),
        teamLabel: st.label,
        teamContacts: st.phone
            ? [
                  {
                      name: "",
                      title: "",
                      phone: st.phone,
                      phoneHref: st.phoneHref,
                      email: st.email,
                  },
              ]
            : [],
        galleryMapsUrl: sg.mapsUrl || "",
        registerTitle: f.registerTitle,
        whereNextTitle: f.whereNextTitle,
        navLinks: f.navLinks || [],
        ctaLabel: f.ctaLabel,
        copyright: f.copyright,
        legalLinks: (f.legal || []).map((l) => ({
            label: l.label,
            href: l.href,
        })),
        disclaimer: f.disclaimer || "",
    };
}

/* ═══════════════════════════════════════════════════════════════════════════
   IntroPage_v3
═══════════════════════════════════════════════════════════════════════════ */
/**
 * @param {{
 *   global_units?:  object,
 *   i18n?:          object,
 *   introSettings?: object,
 *   s3dConfig?:     object,
 * }} props
 */
export default function IntroPage_v3({
    global_units,
    i18n,
    introSettings,
    s3dConfig,
    scroller,
}) {
    /* ── контент: дефолти + settings.json → intro.landing ── */
    const units = Object.values(global_units || {});
    const lang = (document.documentElement.lang || "en").toLowerCase();
    const unitStats = computeUnitStats(units);

    const d = buildIntroData({
        defaults: DEFAULT_DATA({ units }),
        config: get(s3dConfig, "intro.landing", null),
        lang,
        tokens: {
            unitsCount: unitStats.unitsCount,
            minPrice: unitStats.minPriceFormatted,
            minBedrooms: unitStats.minBedrooms,
            maxBedrooms: unitStats.maxBedrooms,
            projectName: i18n ? i18n.t("project_name") : "",
        },
    });

    /* ── reveal animation ── */
    const pageRef = useRef(null);
    useReveal(pageRef, { scroller });

    /* ── modal state ── */
    const [presentationOpen, setPresentationOpen] = useState(false);
    const [pdfModalOpen, setPdfModalOpen] = useState(false);
    const [tourOpen, setTourOpen] = useState(false);
    const [tourTitle, setTourTitle] = useState("");
    const [tourUrl, setTourUrl] = useState("");
    const [factSheetOpen, setFactSheetOpen] = useState(false);
    const [mapOpen, setMapOpen] = useState(false);
    const [openedFromFactSheet, setOpenedFromFactSheet] = useState(false);
    const [openDisclaimer, setOpenDisclaimer] = useState(false);

    const musicRef = useRef(null);
    const [ready, setReady] = useState(false);

    const isMobile = /Android|iPhone|iPad/i.test(navigator.userAgent);
    const [muted, setMuted] = useState(true);

    /* ── action handlers ── */
    const openPresentation = () => setPresentationOpen(true);
    const handleOpenDisclaimer = () => setOpenDisclaimer(true);

    const openTour = (title, url) => {
        setTourTitle(title || d.hero.title);
        setTourUrl(url || d.explore.tourUrl || d.presentation.tourUrl || "");
        setTourOpen(true);
    };

    const openFactSheet = () => setFactSheetOpen(true);
    const openMap = () => setMapOpen(true);

    const openPDFFromFactSheet = () => {
        setFactSheetOpen(false);
        setPdfModalOpen(true);
    };

    const handlePDFClose = () => {
        setOpenedFromFactSheet(false);
        setPdfModalOpen(false);
    };

    const landingMusic = d?.landing_music;
    useEffect(() => {
        const core = new MusicPlayerCore(landingMusic);

        core.onReady = () => {
            // if (isMobile) core.mute();
            core.mute();
            setReady(true);
        };
        core.init();
        musicRef.current = core;

        const handleUrlChange = () => {
            const params = new URLSearchParams(window.location.search);
            if (params.get("type") !== "intro") {
                musicRef.current?.mute();
                setMuted(true);
            }
        };

        // перехоплюємо pushState і replaceState
        const originalPushState = history.pushState.bind(history);
        const originalReplaceState = history.replaceState.bind(history);

        history.pushState = (...args) => {
            originalPushState(...args);
            handleUrlChange();
        };

        history.replaceState = (...args) => {
            originalReplaceState(...args);
            handleUrlChange();
        };

        window.addEventListener("popstate", handleUrlChange);

        return () => {
            musicRef.current?.destroy();
            window.removeEventListener("popstate", handleUrlChange);
            history.pushState = originalPushState;
            history.replaceState = originalReplaceState;
        };
    }, []);

    const toggle = () => {
        if (muted) {
            musicRef.current?.unmute();
            musicRef.current?.player?.playVideo();
        } else {
            musicRef.current?.mute();
        }
        setMuted((prev) => !prev);
    };

    useEffect(() => {
        const onOpen = () => {
            musicRef.current?.mute();
        };

        const onClose = () => {
            const params = new URLSearchParams(window.location.search);
            if (!muted && params.get("type") === "intro") {
                musicRef.current?.unmute();
            }
        };

        window.addEventListener("tour-opened", onOpen);
        window.addEventListener("tour-closed", onClose);

        return () => {
            window.removeEventListener("tour-opened", onOpen);
            window.removeEventListener("tour-closed", onClose);
        };
    }, [muted]);

    /* ── build normalised data for children that need it ── */
    const presentationConfig = {
        projectTitle: d.nav.logoAlt || "123 Ocean",
        galleryAddress: d.presentation.galleryAddress,
        phone: get(
            introSettings,
            "g_contacts.global_number",
            d.presentation.phone,
        ),
        phoneHref: d.presentation.phoneHref,
        meetingTypes: normalizeMeetingTypes(d.presentation.meetingTypes),
        times: d.presentation.times,
        budgetOptions: d.presentation.budgetOptions,
        timelineOptions: d.presentation.timelineOptions,
        icsFileName: d.presentation.icsFileName,
    };

    const footerProps = normalizeFooter(d.footer);

    useEffect(() => {
        if (!d.map?.accessToken) return;

        initLazyMap({
            selector: "#map-root-landing",
            accessToken: d.map.accessToken,
            i18n: i18n ?? { t: (key) => key },
            center: d.map.center,
            zoom: d.map.zoom,
            markers: (d.map.markers || []).map((marker) => ({
                type: marker.type,
                title: marker.title,
                description: marker.description,
                images: marker.images,
                coordinates: marker.coordinates,
                lng: marker.coordinates[0],
                lat: marker.coordinates[1],
            })),
        });
    }, []);

    const objectLengthInWords = converter.toWords(units.length);
    const description =
        // objectLengthInWords
        //     .split(" ")
        //     .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        //     .join(" ") +
        // " " +
        d.hero.description;

    useEffect(() => {
        window.s3dExtendedFormInit = function () {
            setPresentationOpen(true);
        };

        return () => {
            window.s3dExtendedFormInit = null;
        };
    }, []);

    // flybyUrl
    const flybyUrl = get(s3dConfig, "flyby.1.outside")
        ? `/3d?type=flyby&flyby=1&side=outside`
        : "#";

    /* ── render ── */

    const SoundIcon = () => (
        <svg
            width="20"
            height="20"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
        >
            <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5" />
            <path d="M19.07 4.93a10 10 0 0 1 0 14.14" />
            <path d="M15.54 8.46a5 5 0 0 1 0 7.07" />
        </svg>
    );

    const MuteIcon = () => (
        <svg
            width="20"
            height="20"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
        >
            <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5" />
            <line x1="23" y1="9" x2="17" y2="15" />
            <line x1="17" y1="9" x2="23" y2="15" />
        </svg>
    );

    return (
        <div className="v3-page" ref={pageRef}>
            {/* ── top strips ── */}
            <UrgencyBanner message={d.urgency.message} />

            {/* <NavBar
                logoSrc={d.nav.logoSrc}
                logoAlt={d.nav.logoAlt}
                links={d.nav.links}
                onTour={openPresentation}
                onInquire={openPresentation}
                scroller={scroller}
            /> */}

            {/* ── main sections ── */}
            {landingMusic && (
                <button
                    className="v3-music-btn"
                    onClick={toggle}
                    aria-label={muted ? "Unmute" : "Mute"}
                >
                    {muted ? <MuteIcon /> : <SoundIcon />}
                </button>
            )}

            <HeroSection
                flybyUrl={flybyUrl}
                videoSrc={d.hero.videoSrc}
                imageSrc={d.hero.imageSrc}
                imageAlt={d.hero.imageAlt}
                address={d.hero.address}
                title={d.hero.title}
                titleEm={d.hero.titleEm}
                description={description}
                primaryCta={d.hero.primaryCta}
                secondaryCta={d.hero.secondaryCta}
                exploreTarget={d.hero.exploreTarget}
                onPrimaryCta={openPresentation}
                i18n={i18n}
            />

            <IntroSection
                label={d.intro.label}
                title={d.intro.title}
                titleEm={d.intro.titleEm}
                paragraphs={d.intro.paragraphs}
                ctaLabel={d.intro.ctaLabel}
                images={d.intro.images}
                onCta={openFactSheet}
                i18n={i18n}
            />

            <StatsBar items={d.stats.items} />

            <ResidencesSection
                label={d.residences.label}
                title={d.residences.title}
                subtitle={d.residences.subtitle}
                ctaLabel={d.residences.ctaLabel}
                cards={d.residences.cards}
                onCta={openPresentation}
            />

            <FeaturesSection
                label={d.features.label}
                title={d.features.title}
                cells={d.features.cells}
                items={d.features.items}
            />

            <DesignQuote
                imageSrc={d.designQuote.imageSrc}
                imageAlt={d.designQuote.imageAlt}
                label={d.designQuote.label}
                title={d.designQuote.title}
                quote={d.designQuote.quote}
                cite={d.designQuote.cite}
            />

            <AmenitiesSection
                heroImageSrc={d.amenities.heroImageSrc}
                heroImageAlt={d.amenities.heroImageAlt}
                heroLabel={d.amenities.heroLabel}
                heroTitle={d.amenities.heroTitle}
                heroTitleEm={d.amenities.heroTitleEm}
                cards={d.amenities.cards}
                items={d.amenities.items}
            />

            <ExploreSection
                label={d.explore.label}
                title={d.explore.title}
                subtitle={d.explore.subtitle}
                ctaLabel={d.explore.ctaLabel}
                cards={d.explore.cards}
                onCardClick={(id, title, url) => openTour(title, url)}
                onCta={
                    d.explore.ctaAction === "tour"
                        ? () => openTour(d.explore.title, d.explore.tourUrl)
                        : () => {
                              window.s3dSpinhouse.updateFsm({
                                  type: "flyby",
                                  flyby: "1",
                                  side: "outside",
                              });
                          }
                }
                i18n={i18n}
            />

            <LocationSection
                label={d.location.label}
                title={d.location.title}
                cards={d.location.cards}
                description={d.location.description}
                distances={d.location.distances}
                onMap={openMap}
            />

            <div
                id="map-root-landing"
                style={{ minHeight: "600px", padding: "0 0 80px" }}
            ></div>

            <TeamSection
                label={d.team.label}
                title={d.team.title}
                subtitle={d.team.subtitle}
                members={d.team.members}
            />

            <RegisterSection
                label={d.register.label}
                title={d.register.title}
                titleEm={d.register.titleEm}
                body={d.register.body}
                ctaLabel={d.register.ctaLabel}
                phone={d.register.phone}
                phoneHref={d.register.phoneHref}
                fine={d.register.fine}
                onCta={openPresentation}
                i18n={i18n}
            />

            {/* ── footer ── */}
            <FooterSection
                {...footerProps}
                onCta={openPresentation}
                openDisclaimer={handleOpenDisclaimer}
                i18n={i18n}
            />

            {/* ── sticky CTA ── */}
            <StickyCtaBar
                text={d.stickyCta.text}
                ctaLabel={d.stickyCta.ctaLabel}
                onCta={openPresentation}
                scroller={scroller}
            />

            {/* ── modals ── */}

            <PresentationModal
                isOpen={presentationOpen}
                onClose={() => setPresentationOpen(false)}
                onOpenMap={() => {
                    setPresentationOpen(false);
                    setMapOpen(true);
                }}
                config={presentationConfig}
                i18n={i18n}
            />

            <PdfModal
                isOpen={pdfModalOpen}
                onClose={handlePDFClose}
                config={presentationConfig}
                onSuccess={handlePDFClose}
                i18n={i18n}
            />

            <TourModal
                isOpen={tourOpen}
                title={tourTitle}
                tourUrl={tourUrl}
                onClose={() => setTourOpen(false)}
                onSchedule={() => {
                    setTourOpen(false);
                    setPresentationOpen(true);
                }}
            />

            <FactSheetModal
                isOpen={factSheetOpen}
                onClose={() => setFactSheetOpen(false)}
                onSchedule={openPDFFromFactSheet}
                title={d.factSheet.title}
                description={d.factSheet.description}
                ctaLabel={d.factSheet.ctaLabel}
                fine={d.factSheet.fine}
            />

            <DisclaimerModal
                isOpen={openDisclaimer}
                onClose={() => setOpenDisclaimer(false)}
                title={d.disclaimer.title}
                description={d.disclaimer.paragraphs}
                logo={d.disclaimer.logo}
            />

            <MapModal
                isOpen={mapOpen}
                onClose={() => setMapOpen(false)}
                config={{
                    accessToken: d.map.accessToken,
                    center: d.map.center,
                    zoom: d.map.zoom,
                    markerLabel: d.map.markerTitle,
                    directionsOptions: (d.map.directionsOptions || []).map(
                        (opt) => ({
                            label: opt.label,
                            duration: opt.subtitle,
                            mode: "drive",
                        }),
                    ),
                }}
            />
        </div>
    );
}
