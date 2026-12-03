import React, { useState, useEffect } from 'react';

/**
 * @param {{
 *   text:     string,
 *   ctaLabel: string,
 *   onCta:    () => void,
 * }} props
 */
export function StickyCtaBar({ text, ctaLabel, onCta, scroller }) {
    const [visible, setVisible] = useState(false);

    useEffect(() => {
        const onScroll = () => {
            if (!scroller) {
                setVisible(window.scrollY > 500);
            } else {
                setVisible(scroller.scrollTop > 500);
            }
        };
        const scrollContainer = scroller || window;
        scrollContainer.addEventListener('scroll', onScroll, { passive: true });
        return () => scrollContainer.removeEventListener('scroll', onScroll);
    }, [scroller]);

    return (
        <div className={`v3-sticky-cta${visible ? ' v3-sticky-cta--visible' : ''}`}>
            <span className="v3-sticky-cta__text">{text}</span>
            <button className="v3-btn-dark v3-sticky-cta__btn" onClick={onCta}>
                {ctaLabel}
            </button>
        </div>
    );
}
