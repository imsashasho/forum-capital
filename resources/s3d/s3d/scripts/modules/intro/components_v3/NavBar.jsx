import React, { useState, useEffect } from 'react';

/**
 * @param {{
 *   logoSrc:  string,
 *   logoAlt:  string,
 *   links:    Array<{ label: string, href: string }>,
 *   onTour:   () => void,
 *   onInquire: () => void,
 * }} props
 */
export function NavBar({ logoSrc, logoAlt, links, onTour, onInquire, scroller }) {
    const [scrolled, setScrolled] = useState(false);

    useEffect(() => {
        if (scroller) {
            const handler = () => setScrolled(scroller.scrollTop > 60);
            scroller.addEventListener('scroll', handler, { passive: true });
            return () => scroller.removeEventListener('scroll', handler);
        } else {
            const handler = () => setScrolled(window.scrollY > 60);
            window.addEventListener('scroll', handler, { passive: true });
            return () => window.removeEventListener('scroll', handler);
        }

        const handler = () => setScrolled(window.scrollY > 60);
        window.addEventListener('scroll', handler, { passive: true });
        return () => window.removeEventListener('scroll', handler);
    }, []);

    return (
        <nav className={`v3-nav${scrolled ? ' v3-nav--scrolled' : ''}`}>
            <img className="v3-nav__logo" src={logoSrc} alt={logoAlt} />

            <ul className="v3-nav__links">
                {(links ?? []).map((link) => (
                    <li key={link.href}>
                        <a href={link.href}>{link.label}</a>
                    </li>
                ))}
            </ul>

            <div className="v3-nav__cta-wrap">
                <button
                    className="v3-btn-outline"
                    style={{ fontSize: 10, padding: '10px 20px' }}
                    onClick={onTour}
                >
                    3D Tour
                </button>
                <button
                    className="v3-btn-dark"
                    style={{ fontSize: 10, padding: '10px 22px' }}
                    onClick={onInquire}
                >
                    Schedule a Presentation
                </button>
            </div>
        </nav>
    );
}
