import React from "react";

/**
 * @param {{
 *   logoSrc:      string,
 *   logoAlt:      string,
 *   tagline:      string,
 *   galleryLabel: string,
 *   galleryLines: string[],
 *   galleryHours: string,
 *   projectLabel: string,
 *   projectLines: string[],
 *   teamLabel:    string,
 *   teamContacts: Array<{ name: string, title: string, phone: string, phoneHref: string, email: string }>,
 *   navLinks:     Array<{ label: string, href: string }>,
 *   ctaLabel:     string,
 *   onCta:        () => void,
 * openDisclaimer: () => void,
 *   disclaimer:   string,
 *   copyright:    string,
 *   legalLinks:   Array<{ label: string, href: string }>,
 *   registerTitle:  string,   // "\n" рендериться як <br/>
 *   whereNextTitle: string,
 *   galleryMapsUrl: string,
 *   i18n:           object,
 * }} props
 */
export function FooterSection({
    logoSrc,
    logoAlt,
    tagline,
    galleryLabel,
    galleryLines = [],
    galleryHours,
    projectLabel,
    projectLines = [],
    teamLabel,
    teamContacts = [],
    navLinks = [],
    ctaLabel,
    onCta,
    openDisclaimer,
    disclaimer,
    copyright,
    legalLinks = [],
    registerTitle = "Register Your\nInterest",
    whereNextTitle = "Where\nNext?",
    galleryMapsUrl = "",
    i18n,
}) {
    const t = (key, fallback) => (i18n ? i18n.t(key) : fallback);
    const multiline = (value) => ({
        __html: String(value || "").replace(/\n/g, "<br/>"),
    });

    return (
        <footer className="v3-footer">
            <div className="v3-footer__inner">
                <div className="v3-footer__top">
                    {logoSrc && (
                        <img
                            src={logoSrc}
                            alt={logoAlt}
                            className="v3-footer__logo"
                        />
                    )}
                    {tagline && <p className="v3-footer__tagline">{tagline}</p>}
                </div>
                {/* ── left column ── */}
                <div className="v3-footer__left">
                    <h3 dangerouslySetInnerHTML={multiline(registerTitle)} />
                    {galleryLabel && (
                        <div className="v3-footer__block">
                            <div className="v3-footer__block-label">
                                {galleryLabel}
                            </div>
                            {galleryLines.map((ln, i) => (
                                <div key={i} className="v3-footer__block-line">
                                    {ln}
                                </div>
                            ))}
                            {galleryHours && (
                                <div className="v3-footer__block-line v3-footer__block-line--muted">
                                    {galleryHours}
                                </div>
                            )}
                            {galleryMapsUrl && (
                                <a
                                    href={galleryMapsUrl}
                                    target="_blank"
                                    rel="noopener"
                                    style={{
                                        display: "inline-flex",
                                        alignItems: "center",
                                        gap: "6px",
                                        fontSize: "11px",
                                        color: "var(--tan2)",
                                        textDecoration: "none",
                                        marginTop: "10px",
                                        letterSpacing: "1px",
                                        transition: "opacity .2s",
                                    }}
                                >
                                    <svg
                                        width="12"
                                        height="12"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.8"
                                    >
                                        <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" />
                                        <circle cx="12" cy="9" r="2.5" />
                                    </svg>
                                    {t(
                                        "intro.footer_get_directions",
                                        "Get Directions",
                                    )}
                                </a>
                            )}
                        </div>
                    )}

                    {projectLabel && (
                        <div className="v3-footer__block">
                            <div className="v3-footer__block-label">
                                {projectLabel}
                            </div>
                            {projectLines.map((ln, i) => (
                                <div key={i} className="v3-footer__block-line">
                                    {ln}
                                </div>
                            ))}
                        </div>
                    )}

                    {teamLabel && teamContacts.length > 0 && (
                        <div className="v3-footer__block">
                            <div className="v3-footer__block-label">
                                {teamLabel}
                            </div>
                            <div className="v3-footer__contacts">
                                {teamContacts.map((c, i) => (
                                    <div key={i} className="v3-footer__contact">
                                        <div className="v3-footer__contact-name">
                                            {c.name}
                                        </div>
                                        <div className="v3-footer__contact-title">
                                            {c.title}
                                        </div>
                                        <a
                                            href={c.phoneHref}
                                            className="v3-footer__contact-link"
                                        >
                                            <svg
                                                width="14"
                                                height="14"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="1.5"
                                            >
                                                <path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"></path>
                                            </svg>
                                            {c.phone}
                                        </a>
                                        <a
                                            href={`mailto:${c.email}`}
                                            className="v3-footer__contact-link"
                                        >
                                            <svg
                                                width="14"
                                                height="14"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="1.5"
                                            >
                                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                                <polyline points="22,6 12,13 2,6"></polyline>
                                            </svg>
                                            {c.email}
                                        </a>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    <button
                        type="button"
                        className="v3-footer__nav-link disclaimer-btn"
                        aria-label="Button for open modal with legal disclaimer"
                        onClick={openDisclaimer}
                    >
                        {t(
                            "intro.footer_legal_disclaimers",
                            "Legal disclaimers",
                        )}
                    </button>
                </div>

                {/* ── right column ── */}
                <div className="v3-footer__right">
                    <h3 dangerouslySetInnerHTML={multiline(whereNextTitle)} />
                    <nav className="v3-footer__nav">
                        {navLinks.map((lnk, i) => (
                            <div
                                key={i}
                                className="v3-footer__nav-link"
                                onClick={() => {
                                    window.s3dSpinhouse.updateFsm({
                                        type: "flyby",
                                        flyby: "1",
                                        side: "outside",
                                    });
                                }}
                            >
                                {lnk.label}
                                <span className="fnl-arrow">
                                    <svg
                                        width="14"
                                        height="14"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <path d="M5 12h14M12 5l7 7-7 7"></path>
                                    </svg>
                                </span>
                            </div>
                            // <a key={i} href={lnk.href} className="v3-footer__nav-link">
                            //     {lnk.label}
                            //     <span className="fnl-arrow"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M5 12h14M12 5l7 7-7 7"></path></svg></span>
                            // </a>
                        ))}
                    </nav>

                    {ctaLabel && (
                        <button
                            className="v3-btn-dark v3-footer__cta"
                            onClick={onCta}
                        >
                            {ctaLabel}
                            <span className="cta-arrow">
                                <svg
                                    width="14"
                                    height="14"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <path d="M5 12h14M12 5l7 7-7 7"></path>
                                </svg>
                            </span>
                        </button>
                    )}
                </div>
            </div>

            {/* ── disclaimer ── */}
            {disclaimer && (
                <div className="v3-footer__disclaimer">
                    <p>{disclaimer}</p>
                </div>
            )}

            {/* ── bottom bar ── */}
            <div className="v3-footer__bottom">
                <span className="v3-footer__copyright">{copyright}</span>
                <div className="v3-footer__legal">
                    {legalLinks.map((lnk, i) => (
                        <a
                            key={i}
                            href={lnk.href}
                            className="v3-footer__legal-link"
                        >
                            {lnk.label}
                        </a>
                    ))}
                </div>
            </div>
        </footer>
    );
}
