import React from 'react';

const PhoneIcon = () => (
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
        <path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z" />
    </svg>
);

/**
 * @param {{
 *   label:     string,
 *   title:     string,
 *   titleEm:   string,
 *   body:      string,
 *   ctaLabel:  string,
 *   phone:     string,
 *   phoneHref: string,
 *   fine:      string,
 *   onCta:     () => void,
 * }} props
 */
export function RegisterSection({
    label,
    title,
    titleEm,
    body,
    ctaLabel,
    phone,
    phoneHref,
    fine,
    onCta,
    i18n,
}) {
    return (
        <section id="register" className="v3-register">
            <div className="v3-register__inner">
                <div className="v3-label v3-label--center">{label}</div>
                <h2>
                    {title}
                    <br />
                    <em>{titleEm}</em>
                </h2>
                <p>{body}</p>

                <button className="v3-btn-dark v3-register__cta" onClick={onCta}>
                    {ctaLabel}
                </button>

                <div className="v3-register__divider">
                    <div className="v3-register__divider-line" />
                    <span>
                        {i18n
                            ? i18n.t("intro.register_or_call")
                            : "or call us directly"}
                    </span>
                    <div className="v3-register__divider-line" />
                </div>

                <a href={phoneHref} className="v3-register__phone">
                    <PhoneIcon />
                    {phone}
                </a>

                <p className="v3-register__fine">{fine}</p>
            </div>
        </section>
    );
}
