import React from 'react';

/**
 * @param {{
 *   label:       string,
 *   title:       string,
 *   cards:       Array<{ imageSrc: string, label: string }>,
 *   description: string,
 *   distances:   Array<{ place: string, dist: string }>,
 *   onMap:       () => void,
 * }} props
 */
export function LocationSection({ label, title, cards, description, distances, onMap }) {
    return (
        <section id="location" className="v3-location">
            <div className="v3-location__inner">
                <div className="v3-location__header v3-reveal">
                    <div className="v3-label v3-label--center">{label}</div>
                    <h2>{title}</h2>
                </div>

                <div className="v3-location__grid">
                    {(cards ?? []).map((card, i) => (
                        <div
                            key={i}
                            className="v3-location__card v3-reveal"
                            style={{ transitionDelay: `${i * 0.1}s` }}
                        >
                            <img src={card.imageSrc} alt={card.label} />
                            <div className="v3-location__card-label">{card.label}</div>
                        </div>
                    ))}
                </div>

                <div className="v3-location__desc">
                    <p className="v3-reveal">{description}</p>
                    <ul className="v3-location__distances v3-reveal" style={{ transitionDelay: '0.1s' }}>
                        {(distances ?? []).map((item, i) => (
                            <li key={i} className="v3-location__distance-item">
                                <span className="v3-location__place">{item.place}</span>
                                <span className="v3-location__dist">{item.dist}</span>
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
        </section>
    );
}
