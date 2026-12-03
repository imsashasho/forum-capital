/**
 * Tracks which SmartoToursV3 instance is currently mounted, so code outside the
 * two mount sites can address a running tour at all. Both of them
 * (`FlatModel.initSmartoToursV3()` and `Popup_SmartoToursV3`'s `init()`) keep
 * their instance in a local `const`, so before this there was no way to reach
 * it — which is what blocked the AI chat from following/driving a tour.
 *
 * Registration is done by SmartoToursV3 itself (`init()`/`destroy()`), not by
 * the mount sites, so a future third mount site is covered for free; a mount
 * site only supplies `config.meta` describing *what* it opened.
 *
 * A stack, not a single slot: the flat page can have its inline tour mounted
 * while the visitor opens a second one from the menu in a popup on top of it.
 * The top of the stack is "the tour on screen"; closing the popup restores the
 * inline one as active.
 */

const stack = [];
const listeners = new Set();

function notify() {
    const active = getActiveTour();
    listeners.forEach((listener) => {
        try {
            listener(active);
        } catch (error) {
            console.error("tourRegistry listener failed", error);
        }
    });
}

/**
 * @param {object} instance   the SmartoToursV3 instance
 * @param {object} [meta]     `{source: 'flat'|'popup', title, url, flatId, close}`
 *                            — `close` lets a caller dismiss a popup-mounted
 *                            tour without knowing the popup's markup.
 */
export function registerTour(instance, meta = {}) {
    if (!instance) return;
    // A re-`init()` of the same instance must not stack it twice.
    removeEntry(instance);
    stack.push({ instance, meta });
    notify();
}

export function unregisterTour(instance) {
    if (!removeEntry(instance)) return;
    notify();
}

function removeEntry(instance) {
    const index = stack.findIndex((entry) => entry.instance === instance);
    if (index === -1) return false;
    stack.splice(index, 1);
    return true;
}

/** `{instance, meta}` of the tour on screen, or `null` when none is mounted. */
export function getActiveTour() {
    return stack.length ? stack[stack.length - 1] : null;
}

/** Subscribe to mount/unmount. Returns an unsubscribe function. */
export function onActiveTourChange(listener) {
    listeners.add(listener);
    return () => listeners.delete(listener);
}
