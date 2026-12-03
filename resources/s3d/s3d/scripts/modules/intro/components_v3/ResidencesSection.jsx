import React from "react";

/**
 * @param {{
 *   label:    string,
 *   title:    string,
 *   subtitle: string,
 *   ctaLabel: string,
 *   cards:    Array<{
 *     imageSrc: string,
 *     imageAlt: string,
 *     badge:    string,
 *     badgeVariant: 'default' | 'limited',
 *     label:    string,
 *     title:    string,
 *     detail:   string,
 *     price:    string,
 *   }>,
 *   onCta: () => void,
 * }} props
 */
export function ResidencesSection({
    label,
    title,
    subtitle,
    ctaLabel,
    cards,
    onCta,
}) {
    return (
        <section id="residences" className="v3-residences">
            <div className="v3-residences__inner">
                <div className="v3-label v3-reveal">{label}</div>
                <h2
                    className="v3-reveal"
                    dangerouslySetInnerHTML={{
                        __html: title.replace("\n", "<br/>"),
                    }}
                />
                <p className="v3-reveal">{subtitle}</p>

                <div className="v3-residences__grid">
                    {(cards ?? []).map((card, i) => (
                        <div
                            key={i}
                            className="v3-residences__card v3-reveal"
                            style={{ transitionDelay: `${i * 0.1}s` }}
                        >
                            <img src={card.imageSrc} alt={card.imageAlt} />
                            <div
                                className={`v3-residences__badge${
                                    card.badgeVariant === "limited"
                                        ? "v3-residences__badge--limited"
                                        : ""
                                } ${card.badge.length === 0 ? "v3-residences__badge--none" : ""}`}
                            >
                                {card.badge}
                            </div>
                            <div className="v3-residences__card-overlay">
                                <div className="v3-label">{card.label}</div>
                                <h3>{card.title}</h3>
                                <div className="v3-residences__card-detail">
                                    {card.detail}
                                </div>
                                <div className="v3-residences__card-price">
                                    {card.price}
                                </div>
                            </div>
                        </div>
                    ))}
                </div>

                <div className="v3-residences__cta">
                    <button className="v3-btn-dark" onClick={onCta}>
                        {ctaLabel}
                    </button>
                </div>
            </div>
        </section>
    );
}
