import React from 'react';

/**
 * @param {{ items: Array<{ num: string, label: string }> }} props
 */
export function StatsBar({ items }) {
    return (
        <div id="stats" className="v3-stats">
            {(items ?? []).map((item, i) => (
                <div
                    key={i}
                    className="v3-stats__item v3-reveal"
                    style={{ transitionDelay: `${i * 0.08}s` }}
                >
                    <div className="v3-stats__num">{item.num}</div>
                    <div className="v3-stats__label">{item.label}</div>
                </div>
            ))}
        </div>
    );
}
