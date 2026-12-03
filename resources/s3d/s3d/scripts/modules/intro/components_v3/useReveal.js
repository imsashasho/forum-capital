import { useEffect } from 'react';

/**
 * Attaches an IntersectionObserver to all .v3-reveal elements
 * inside the given container ref. Adds .v3-reveal--visible when
 * an element enters the viewport.
 *
 * @param {React.RefObject<HTMLElement>} containerRef
 */
export function useReveal(containerRef, { scroller = null } = {}) {
    useEffect(() => {
        const root = containerRef?.current ?? document;
        const obs = new IntersectionObserver(
            (entries) => {
                entries.forEach((e) => {
                    if (e.isIntersecting) {
                        e.target.classList.add('v3-reveal--visible');
                        obs.unobserve(e.target);
                    }
                });
            },
            { threshold: 0.08 }
        );
        root.querySelectorAll('.v3-reveal').forEach((el) => obs.observe(el));
        return () => obs.disconnect();
    }, []);
}
