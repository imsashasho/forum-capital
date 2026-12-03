import React from 'react';

/**
 * @param {{
 *   imageSrc: string,
 *   imageAlt: string,
 *   label:    string,
 *   title:    string,
 *   quote:    string,
 *   cite:     string,
 * }} props
 */
export function DesignQuote({ imageSrc, imageAlt, label, title, quote, cite }) {
    return (
        <section id="design-quote" className="v3-design-quote">
            <div className="v3-design-quote__image v3-reveal">
                <img src={imageSrc} alt={imageAlt} />
            </div>
            <div className="v3-design-quote__text v3-reveal" style={{ transitionDelay: '0.1s' }}>
                <div className="v3-label">{label}</div>
                <h2 dangerouslySetInnerHTML={{ __html: title.replace('\n', '<br/>') }} />
                <blockquote>{quote}</blockquote>
                <cite>{cite}</cite>
            </div>
        </section>
    );
}
