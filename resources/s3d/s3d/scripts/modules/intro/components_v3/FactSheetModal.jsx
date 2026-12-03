import React from 'react';

const CloseIcon = () => (
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
        <line x1="18" y1="6" x2="6" y2="18" />
        <line x1="6" y1="6" x2="18" y2="18" />
    </svg>
);

const PdfIcon = () => (
    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
        <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" />
        <polyline points="14 2 14 8 20 8" />
        <line x1="12" y1="13" x2="12" y2="18" />
        <polyline points="9 16 12 19 15 16" />
    </svg>
);

/**
 * @param {{
 *   isOpen:      boolean,
 *   onClose:     () => void,
 *   onSchedule:  () => void,
 *   title:       string,
 *   description: string,
 *   ctaLabel:    string,
 *   fine:        string,
 * }} props
 */
export function FactSheetModal({
    isOpen,
    onClose,
    onSchedule,
    title = 'Your Fact Sheet Is Ready',
    description = 'Download the complete 123 Ocean fact sheet, including residence details, pricing, and building specs.',
    ctaLabel = 'Schedule a Private Viewing',
    fine = 'All information is subject to change without notice.',
}) {
    if (!isOpen) return null;

    return (
        <div
            className="v3-factsheet-modal-backdrop v3-factsheet-modal-backdrop--open"
            onClick={e => { if (e.target === e.currentTarget) onClose(); }}
        >
            <div className="v3-factsheet-modal">
                <button className="v3-modal-close v3-factsheet-modal__close" onClick={onClose} aria-label="Close">
                    <CloseIcon />
                </button>

                <div className="v3-factsheet-modal__icon">
                    <PdfIcon />
                </div>

                <h3 className="v3-factsheet-modal__title">{title}</h3>
                <p className="v3-factsheet-modal__desc">{description}</p>

                <button className="v3-btn-dark v3-factsheet-modal__cta" onClick={() => { onSchedule(); onClose(); }}>
                    {ctaLabel}
                </button>

                <p className="v3-factsheet-modal__fine">{fine}</p>
            </div>
        </div>
    );
}
