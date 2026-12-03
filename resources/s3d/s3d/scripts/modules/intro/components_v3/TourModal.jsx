import React, { useState, useEffect, useRef } from "react";
import { createPortal } from "react-dom";

const CloseIcon = () => (
    <svg
        width="22"
        height="22"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        strokeWidth="2"
    >
        <line x1="18" y1="6" x2="6" y2="18" />
        <line x1="6" y1="6" x2="18" y2="18" />
    </svg>
);

/**
 * @param {{
 *   isOpen:      boolean,
 *   title:       string,
 *   tourUrl:     string,
 *   onClose:     () => void,
 *   onSchedule:  () => void,
 * }} props
 */
export function TourModal({ isOpen, title, tourUrl, onClose, onSchedule }) {
    const [loaded, setLoaded] = useState(false);
    const iframeRef = useRef(null);

    /* set src only after mount/open to avoid loading tours in background */
    useEffect(() => {
        if (!isOpen) {
            setLoaded(false);
            return;
        }
        const id = setTimeout(() => {
            if (iframeRef.current) {
                iframeRef.current.src = tourUrl || "";
            }
        }, 80);
        return () => clearTimeout(id);
    }, [isOpen, tourUrl]);

    if (!isOpen) return null;

    return createPortal(
        <div
            className="v3-tour-modal-backdrop v3-tour-modal-backdrop--open"
            onClick={(e) => {
                if (e.target === e.currentTarget) onClose();
            }}
        >
            <div className="v3-tour-modal">
                <div className="v3-tour-modal__header">
                    <span className="v3-tour-modal__title">{title}</span>
                    <div className="v3-tour-modal__header-actions">
                        <button
                            className="v3-btn-outline v3-btn-sm"
                            onClick={onSchedule}
                        >
                            Schedule a Visit
                        </button>
                        <button
                            className="v3-modal-close"
                            onClick={onClose}
                            aria-label="Close"
                        >
                            <CloseIcon />
                        </button>
                    </div>
                </div>

                <div className="v3-tour-modal__frame-wrap">
                    {/* loader overlay */}
                    <div
                        className={`v3-tour-modal__loader${loaded ? " v3-tour-modal__loader--hidden" : ""}`}
                    >
                        <div className="v3-tour-modal__spinner" />
                        <span>Loading 3D Tour…</span>
                    </div>

                    <iframe
                        ref={iframeRef}
                        className="v3-tour-modal__iframe"
                        title={title}
                        allow="fullscreen; vr; xr; gyroscope; accelerometer"
                        allowFullScreen
                        onLoad={() => setLoaded(true)}
                    />
                </div>
            </div>
        </div>,
        document.body,
    );
}
