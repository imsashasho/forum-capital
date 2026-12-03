import React from "react";

/**
 * @param {{
 *   label:      string,
 *   title:      string,
 *   titleEm:    string,
 *   paragraphs: string[],
 *   ctaLabel:   string,
 *   images:     Array<{ src: string, alt: string }>,
 *   onCta:      () => void,
 * }} props
 */
export function IntroSection({
    label,
    title,
    titleEm,
    paragraphs,
    ctaLabel,
    i18n,
    images,
    onCta,
}) {
    return (
        <section id="intro" className="v3-intro">
            <div className="v3-intro__inner">
                <div className="v3-intro__text v3-reveal">
                    <div className="v3-label">
                        {label} {i18n ? i18n.t("project_name") : ""}
                    </div>
                    <h2>
                        {title}
                        <br />
                        <em>{titleEm}</em>
                    </h2>
                    {(paragraphs ?? []).map((p, i) => (
                        <p key={i}>{p}</p>
                    ))}
                    <button className="v3-btn-dark" onClick={onCta}>
                        {ctaLabel}
                    </button>
                </div>

                <div
                    className="v3-intro__images v3-reveal"
                    style={{ transitionDelay: "0.15s" }}
                >
                    {(images ?? []).map((img, i) => (
                        <img key={i} src={img.src} alt={img.alt} />
                    ))}
                </div>
            </div>
        </section>
    );
}
