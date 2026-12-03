import React from 'react';

/**
 * @param {{
 *   heroImageSrc: string,
 *   heroImageAlt: string,
 *   heroLabel:    string,
 *   heroTitle:    string,
 *   heroTitleEm:  string,
 *   cards: Array<{ imageSrc: string, title: string, body: string }>,
 *   items: Array<{ title: string, body: string }>,
 * }} props
 */
export function AmenitiesSection({
    heroImageSrc,
    heroImageAlt,
    heroLabel,
    heroTitle,
    heroTitleEm,
    cards,
    items,
}) {
    return (
        <section id="amenities" className="v3-amenities">
            <div className="v3-amenities__hero">
                <img src={heroImageSrc} alt={heroImageAlt} />
                <div className="v3-amenities__hero-text">
                    <div className="v3-label">{heroLabel}</div>
                    <h2>
                        {heroTitle} <em>{heroTitleEm}</em>
                    </h2>
                </div>
            </div>

            <div className="v3-amenities__cards">
                {(cards ?? []).map((card, i) => (
                    <div
                        key={i}
                        className="v3-amenities__card v3-reveal"
                        style={{ transitionDelay: `${(i % 3) * 0.1}s` }}
                    >
                        <img src={card.imageSrc} alt={card.title} />
                        <div className="v3-amenities__card-overlay">
                            <h4>{card.title}</h4>
                            <p>{card.body}</p>
                        </div>
                    </div>
                ))}
            </div>

            <div className="v3-amenities__grid">
                {(items ?? []).map((item, i) => (
                    <div
                        key={i}
                        className="v3-amenities__item v3-reveal"
                        style={{ transitionDelay: `${(i % 3) * 0.1}s` }}
                    >
                        <h4>{item.title}</h4>
                        <div className="v3-amenities__divider" />
                        <p>{item.body}</p>
                    </div>
                ))}
            </div>
        </section>
    );
}
