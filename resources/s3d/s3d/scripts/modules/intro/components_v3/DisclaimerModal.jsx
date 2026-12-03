import React from "react";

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
 *   onClose:     () => void,
 *   title:       string,
 *   description: string,
 *   logo:        string,
 * }} props
 */

export function DisclaimerModal({
    isOpen,
    onClose,
    title = "[Disclaimers Title]", //Legal Disclaimers
    description = [
        "Accumsan morbi suscipit, malesuada lacinia, libero diam condimentum pulvinar convallis eros ornare. Integer elit tempus fusce, lobortis etiam tempor, eros maecenas ornare mollis et ullamcorper cursus. Senectus commodo, platea laoreet phasellus tortor. Fermentum vivamus lorem consequat, class etiam phasellus et nec.",
        "Tristique commodo phasellus, facilisis viverra, rutrum vehicula porta vel dui leo nisi. Morbi etiam eleifend nunc, vestibulum diam venenatis, nostra ornare aptent nam egestas lacinia cras vivamus. Id nam eu porta, sem hac congue.",
        "Suspendisse tristique consectetur, sociosqu sapien laoreet nisl. Nostra ligula, venenatis pellentesque platea. Molestie posuere velit, tellus habitant, metus tortor diam convallis ornare vestibulum. Habitant class erat, euismod primis, ultricies ligula ut aenean molestie. Taciti primis a, venenatis bibendum tempor ornare. Lacinia diam, praesent cras amet pretium. Leo inceptos arcu, cursus odio, tortor sollicitudin interdum massa euismod orci. Morbi taciti condimentum, habitasse amet.",
    ] /*"ORAL REPRESENTATIONS CANNOT BE RELIED UPON AS CORRECTLY STATING THE REPRESENTATIONS OF THE DEVELOPER. FOR CORRECT REPRESENTATIONS, MAKE REFERENCE TO THIS WEBSITE AND TO THE DOCUMENTS REQUIRED BY SECTION 718.503, FLORIDA STATUTES, TO BE FURNISHED BY A DEVELOPER TO A BUYER OR LESSEE. REFERENCE TO THIS WEBSITE AND TO THE DOCUMENTS REQUIRED BY SECTION 718.503, FLORIDA STATUTES, TO BE FURNISHED BY A DEVELOPER TO A BUYER OR LESSEE.",
    "This is not intended to be an offer to sell, or solicitation to buy, condominium units to residents of any jurisdiction whereprohibited by law, and your eligibility for purchase will depend upon your state of residency. This offering is made only by theprospectus for the condominium and no statement should be relied upon if not made in the prospectus.",
    "All residence features and building amenities are subject to change, including, without limitation, changes in manufacturers, brands,amenities, services and/or the design team. Certain finishes, furnishings and services, may not be included with the purchase of aunit, and if provided, may be upgrades or extras and require additional payments. The specifications, features and amenities areproposed only, and the Developer reserves the right to modify, revise or withdraw any or all of same in its sole discretion and withoutprior notice. All ceiling heights are approximate and may vary with actual construction.", */,
    logo = "/s3d/images/mansion-big-logo-white.png", ///s3d/images/disclaimer-logo.png
}) {
    if (!isOpen) return null;

    return (
        <div
            className="disclaimer-modal-backdrop disclaimer-modal-backdrop--open"
            onClick={(e) => {
                if (e.target === e.currentTarget) onClose();
            }}
        >
            <div className="disclaimer-modal">
                <button
                    className="disclaimer-close disclaimer-modal__close"
                    onClick={onClose}
                    aria-label="Close"
                >
                    <CloseIcon />
                </button>

                <h2 className="disclaimer-modal__title">{title}</h2>

                <div className="disclaimer-modal__logo-desk-block">
                    <div className="disclaimer-modal__desc-text-block">
                        {description.map((desc, index) => (
                            <p key={index} className="disclaimer-modal__desc">
                                {desc}
                            </p>
                        ))}
                    </div>

                    <img
                        src={logo}
                        className="disclaimer-modal__logo"
                        alt="disclaimer logo"
                    />
                </div>
            </div>
        </div>
    );
}
