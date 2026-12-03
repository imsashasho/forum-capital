import React, { useEffect, useRef } from "react";

/**
 * @param {{
 *   videoSrc:     string,
 *   imageSrc:     string,
 *   imageAlt:     string,
 *   address:      string,
 *   title:        string,
 *   titleEm:      string,
 *   description:  string,
 *   primaryCta:   string,
 *   secondaryCta: string,
 *   exploreTarget: string,
 *   onPrimaryCta:  () => void,
 * }} props
 */
export function HeroSection({
    flybyUrl = { flybyUrl },
    videoSrc,
    imageSrc,
    imageAlt,
    address,
    title,
    titleEm,
    description,
    primaryCta,
    secondaryCta,
    exploreTarget,
    i18n,
    onPrimaryCta,
}) {
    const $videoRef = React.useRef(null);
    const glowRef = useRef(null);
    const sceneRef = useRef(null);

    React.useEffect(() => {
        const videoEl = $videoRef.current;
        if (!videoEl || !videoSrc) return;

        videoEl.load();

        const timer = setTimeout(() => {
            videoEl.play().catch(() => {});
        }, 2000);

        return () => clearTimeout(timer);
    }, [videoSrc]);

    React.useEffect(() => {
        const videoEl = $videoRef.current;
        if (!videoEl) return;

        const observer = new IntersectionObserver(
            ([entry]) => {
                if (entry.isIntersecting) {
                    videoEl.play().catch(() => {});
                } else {
                    videoEl.pause();
                }
            },
            { threshold: 0 },
        );

        observer.observe(videoEl);
        return () => observer.disconnect();
    }, []);

    useEffect(() => {
        const scene = sceneRef.current;
        const glow = glowRef.current;
        if (!scene || !glow) return;

        const handleMouseMove = (e) => {
            const r = scene.getBoundingClientRect();
            const btnCx = r.left + r.width / 2;
            const btnCy = r.top + r.height / 2;

            const dx = e.clientX - btnCx;
            const dy = e.clientY - btnCy;
            const dist = Math.sqrt(dx * dx + dy * dy) || 1;

            const factor = Math.min(dist / 120, 1) * 28;
            glow.style.transform = `translate(${-(dx / dist) * factor}px, ${-(dy / dist) * factor}px)`;
        };

        const handleMouseLeave = () => {
            glow.style.transform = "translate(0, 0)";
        };

        scene.addEventListener("mousemove", handleMouseMove);
        scene.addEventListener("mouseleave", handleMouseLeave);
        return () => {
            scene.removeEventListener("mousemove", handleMouseMove);
            scene.removeEventListener("mouseleave", handleMouseLeave);
        };
    }, []);

    const handleExplore = () => {
        window.s3dSpinhouse.updateFsm({
            type: "flyby",
            flyby: "1",
            side: "outside",
        });
    };

    return (
        <section className="v3-hero">
            <div className="v3-hero__bg">
                <video
                    ref={$videoRef}
                    autoPlay
                    muted
                    loop
                    playsInline
                    poster={imageSrc}
                    src={videoSrc}
                ></video>
            </div>
            <div className="v3-hero__overlay" />

            <div className="v3-hero__content">
                <div className="v3-hero__address">
                    {i18n ? i18n.t("project_name") : ""} {address}
                </div>
                <h1 className="v3-hero__title">
                    {title}
                    <br />
                    <em>{titleEm}</em>
                </h1>
                <p className="v3-hero__description">{description}</p>
                <div className="v3-hero__btns">
                    {/* <button className="v3-btn-light" onClick={onPrimaryCta}>
                        {primaryCta}
                    </button> */}
                    {/* <button
                        className="v3-btn-outline v3-btn-outline--light"
                        onClick={handleExplore}
                    >
                        {secondaryCta}
                    </button> */}

                    <div ref={sceneRef} className="btn-scene">
                        <div ref={glowRef} className="btn-glow"></div>
                        <a
                            className="v3-btn-outline v3-btn-outline--accent"
                            href={flybyUrl}
                        >
                            {secondaryCta}
                        </a>
                    </div>
                </div>
            </div>

            <div className="v3-hero__scroll-hint">
                <span>{i18n ? i18n.t("intro.hero_scroll") : "Scroll"}</span>
                <div className="v3-hero__scroll-line" />
            </div>
        </section>
    );
}
