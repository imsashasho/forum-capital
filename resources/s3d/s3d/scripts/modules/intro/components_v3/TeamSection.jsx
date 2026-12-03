import React from 'react';

/**
 * @param {{
 *   label:    string,
 *   title:    string,
 *   subtitle: string,
 *   members:  Array<{ role: string, firm: string, desc: string }>,
 * }} props
 */
export function TeamSection({ label, title, subtitle, members }) {
    return (
        <section id="team" className="v3-team">
            <div className="v3-team__inner">
                <div className="v3-label v3-reveal">{label}</div>
                <h2
                    className="v3-team__title v3-reveal"
                    dangerouslySetInnerHTML={{ __html: title.replace('\n', '<br/>') }}
                />
                <p className="v3-team__subtitle v3-reveal">{subtitle}</p>

                <div className="v3-team__grid">
                    {(members ?? []).map((member, i) => (
                        <div
                            key={i}
                            className="v3-team__card v3-reveal"
                            style={{ transitionDelay: `${i * 0.1}s` }}
                        >
                            <div className="v3-team__role">{member.role}</div>
                            <div className="v3-team__firm">{member.firm}</div>
                            <div className="v3-team__desc">{member.desc}</div>
                        </div>
                    ))}
                </div>
            </div>
        </section>
    );
}
