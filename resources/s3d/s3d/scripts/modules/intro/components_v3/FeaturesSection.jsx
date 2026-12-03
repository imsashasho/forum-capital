import React from 'react';

/**
 * @param {{
 *   label: string,
 *   title: string,
 *   cells: Array<{ imageSrc: string, label: string }>,
 *   items: Array<{ title: string, body: string }>,
 * }} props
 */
export function FeaturesSection({ label, title, cells, items }) {
    return (
        <section id="features" className="v3-features">
            <div className="v3-features__header v3-reveal">
                <div className="v3-label">{label}</div>
                <h2>{title}</h2>
            </div>

            <div className="v3-features__carousel">
                {(cells ?? []).map((cell, i) => (
                    <div
                        key={i}
                        className="v3-features__cell v3-reveal"
                        style={{ transitionDelay: `${i * 0.1}s` }}
                    >
                        <img src={cell.imageSrc} alt={cell.label} />
                        <div className="v3-features__cell-label">{cell.label}</div>
                    </div>
                ))}
            </div>

            <div className="v3-features__list">
                {(items ?? []).map((item, i) => (
                    <div
                        key={i}
                        className="v3-features__item v3-reveal"
                        style={{ transitionDelay: `${(i % 3) * 0.1}s` }}
                    >
                        <h4>{item.title}</h4>
                        <p>{item.body}</p>
                    </div>
                ))}
            </div>
        </section>
    );
}
