import React from 'react';

/**
 * @param {{ message: string }} props
 */
export function UrgencyBanner({ message }) {
    return (
        <div className="v3-urgency">
            {message}
        </div>
    );
}
