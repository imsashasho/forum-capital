import React, { useEffect, useRef, useState } from 'react';

const CloseIcon = () => (
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
        <line x1="18" y1="6" x2="6" y2="18" />
        <line x1="6" y1="6" x2="18" y2="18" />
    </svg>
);

const CarIcon = () => (
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
        <path d="M5 17H3a2 2 0 01-2-2V9a2 2 0 012-2h1M17 17h2a2 2 0 002-2V9a2 2 0 00-2-2h-1M7 7h10l2 5H5z" />
        <circle cx="7.5" cy="17.5" r="1.5" />
        <circle cx="16.5" cy="17.5" r="1.5" />
    </svg>
);

const WalkIcon = () => (
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
        <circle cx="12" cy="4" r="1.5" />
        <path d="M9 11l3-3 3 3M9 22l1.5-5 1.5 2 1.5-2L15 22" />
    </svg>
);

/**
 * @param {{
 *   isOpen:  boolean,
 *   onClose: () => void,
 *   config: {
 *     accessToken:        string,
 *     center:             [number, number],
 *     zoom:               number,
 *     markerLabel:        string,
 *     directionsOptions:  Array<{ label: string, duration: string, mode: 'drive'|'walk' }>,
 *   }
 * }} props
 */
export function MapModal({ isOpen, onClose, config }) {
    const {
        accessToken = '',
        center = [-80.034, 26.7765],
        zoom = 14,
        markerLabel = '123 Ocean',
        directionsOptions = [],
    } = config || {};

    const containerRef = useRef(null);
    const mapRef = useRef(null);
    const [dirOpen, setDirOpen] = useState(false);

    useEffect(() => {
        if (!isOpen) return;

        // lazy-load mapbox-gl only when modal opens
        let map;
        let marker;

        const initMap = () => {
            if (mapRef.current || !containerRef.current) return;
            if (!window.mapboxgl) return;

            window.mapboxgl.accessToken = accessToken;
            map = new window.mapboxgl.Map({
                container: containerRef.current,
                style: 'mapbox://styles/mapbox/light-v11',
                center,
                zoom,
            });

            map.addControl(new window.mapboxgl.NavigationControl(), 'top-right');

            const el = document.createElement('div');
            el.className = 'v3-map-marker';
            el.innerHTML = `<span>${markerLabel}</span>`;

            marker = new window.mapboxgl.Marker({ element: el, anchor: 'bottom' })
                .setLngLat(center)
                .addTo(map);

            mapRef.current = map;
        };

        if (window.mapboxgl) {
            initMap();
        } else {
            // inject script if not present
            const existing = document.querySelector('script[src*="mapbox-gl"]');
            if (!existing) {
                const link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = 'https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css';
                document.head.appendChild(link);

                const script = document.createElement('script');
                script.src = 'https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js';
                script.onload = initMap;
                document.head.appendChild(script);
            } else {
                existing.addEventListener('load', initMap);
            }
        }

        return () => {
            // don't destroy the map — just hide modal; reuse on re-open
        };
    }, [isOpen, accessToken, center, zoom, markerLabel]);

    // resize map when modal becomes visible (flex layout may have been 0-height)
    useEffect(() => {
        if (isOpen && mapRef.current) {
            setTimeout(() => mapRef.current && mapRef.current.resize(), 50);
        }
    }, [isOpen]);

    if (!isOpen) return null;

    const googleMapsUrl = `https://maps.google.com/?q=${center[1]},${center[0]}`;

    return (
        <div
            className="v3-map-modal-backdrop v3-map-modal-backdrop--open"
            onClick={e => { if (e.target === e.currentTarget) onClose(); }}
        >
            <div className="v3-map-modal">
                <div className="v3-map-modal__header">
                    <span className="v3-map-modal__title">{markerLabel}</span>
                    <div className="v3-map-modal__header-actions">
                        {directionsOptions.length > 0 && (
                            <div className="v3-dir-dropdown">
                                <button
                                    className="v3-btn-outline v3-btn-sm"
                                    onClick={() => setDirOpen(o => !o)}
                                >
                                    Directions ▾
                                </button>
                                {dirOpen && (
                                    <ul className="v3-dir-dropdown__menu">
                                        {directionsOptions.map((opt, i) => (
                                            <li key={i}>
                                                <a
                                                    href={`${googleMapsUrl}&dirflg=${opt.mode === 'walk' ? 'w' : 'd'}`}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    onClick={() => setDirOpen(false)}
                                                >
                                                    <span className="v3-dir-dropdown__icon">
                                                        {opt.mode === 'walk' ? <WalkIcon /> : <CarIcon />}
                                                    </span>
                                                    <span className="v3-dir-dropdown__label">{opt.label}</span>
                                                    <span className="v3-dir-dropdown__duration">{opt.duration}</span>
                                                </a>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </div>
                        )}
                        <a
                            href={googleMapsUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="v3-btn-outline v3-btn-sm"
                        >
                            Open in Google Maps
                        </a>
                        <button className="v3-modal-close" onClick={onClose} aria-label="Close">
                            <CloseIcon />
                        </button>
                    </div>
                </div>

                <div ref={containerRef} className="v3-map-modal__canvas" />
            </div>
        </div>
    );
}
