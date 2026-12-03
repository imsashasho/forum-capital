import React from "react";

const PlayIcon = () => (
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
        <polygon points="6,3 20,12 6,21" fill="rgba(253,250,246,.9)" />
    </svg>
);

/**
 * @param {{
 *   label:    string,
 *   title:    string,
 *   subtitle: string,
 *   ctaLabel: string,
 *   cards: Array<{ id: string, title: string, type: string, imageSrc: string }>,
 *   onCardClick: (id: string, title: string) => void,
 *   onCta:    () => void,
 *   i18n:     any,
 * }} props
 */
export function ExploreSection({
    label,
    title,
    subtitle,
    ctaLabel,
    cards,
    onCardClick,
    onCta,
    i18n,
}) {
    return (
        <section id="explore" className="v3-explore">
            <div className="v3-explore__inner">
                <div className="v3-explore__header v3-reveal">
                    <div className="v3-label v3-label--center">{label}</div>
                    <h2>
                        {title} {i18n ? i18n.t("project_name") : ""}
                    </h2>
                    <p>{subtitle}</p>
                </div>

                <div className="v3-explore__grid">
                    {(cards ?? []).map((card, i) => (
                        <div
                            key={card.id}
                            className="v3-explore__card v3-reveal js-s3d-flat__3d-tour"
                            style={{ transitionDelay: `${i * 0.1}s` }}
                            // onClick={() => onCardClick(card.id, card.title)}
                            data-href={card.tourUrl}
                            role="button"
                            tabIndex={0}
                            // onKeyDown={(e) =>
                            //     e.key === "Enter" &&
                            //     onCardClick(card.id, card.title)
                            // }
                            aria-label={`Open ${card.title}`}
                        >
                            <img
                                className="v3-explore__thumb"
                                src={card.imageSrc}
                                alt={card.title}
                            />
                            <div className="v3-explore__card-body">
                                <div className="v3-explore__play-btn">
                                    <PlayIcon />
                                </div>
                                <span className="v3-explore__card-title">
                                    {card.title}
                                </span>
                                <span className="v3-explore__card-type">
                                    {card.type}
                                </span>
                            </div>
                        </div>
                    ))}
                </div>

                <div className="v3-explore__cta v3-reveal">
                    <button className="v3-btn-dark" onClick={onCta}>
                        {ctaLabel}
                    </button>
                </div>
            </div>
        </section>
    );
}
