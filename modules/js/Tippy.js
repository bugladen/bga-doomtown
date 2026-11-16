/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * modules/js/Tippy.js
 *
 * Tippy.js loader + wrapper (pattern from 7s5s Utilities / tippy-loader,
 * adapted for the modern ES-module Game entry).
 *
 */

/**
 * Loads Popper then Tippy onto window, queues early tooltip requests, and
 * creates interactive card hover tippies.
 */
export class Tippy {
    constructor() {
        this._instances = [];
        this._pending = [];
        this._ready = false;
        this._loadPromise = null;
    }

    /**
     * Start loading vendor scripts (idempotent). Call once from Game.setup.
     *
     * @returns {Promise<void>}
     */
    init() {
        if (this._ready) {
            return Promise.resolve();
        }
        if (this._loadPromise) {
            return this._loadPromise;
        }

        this._loadPromise = this._loadVendorLibs()
            .then(() => {
                this._ready = true;
                this._pending.forEach(({ elementId, html, delay }) => {
                    this._create(elementId, html, delay);
                });
                this._pending = [];
            })
            .catch((err) => {
                console.error('Tippy.js failed to load', err);
            });

        return this._loadPromise;
    }

    /**
     * @returns {Promise<void>}
     */
    _loadVendorLibs() {
        if (typeof window.tippy === 'function' && typeof window.Popper !== 'undefined') {
            return Promise.resolve();
        }

        const root = typeof g_gamethemeurl !== 'undefined' ? g_gamethemeurl : '';

        return this._injectScript(root + 'modules/js/vendor/popper.js').then(() =>
            this._injectScript(root + 'modules/js/vendor/tippy.js').then(() => {
                if (typeof window.tippy !== 'function' || typeof window.Popper === 'undefined') {
                    throw new Error('Tippy.js or Popper.js failed to initialize');
                }
            })
        );
    }

    /**
     * @param {string} src
     * @returns {Promise<void>}
     */
    _injectScript(src) {
        return new Promise((resolve, reject) => {
            const existing = document.querySelector(`script[src="${src}"]`);
            if (existing) {
                if (existing.dataset.loaded === '1') {
                    resolve();
                    return;
                }
                existing.addEventListener('load', () => resolve());
                existing.addEventListener('error', () => reject(new Error('Failed to load ' + src)));
                return;
            }

            const script = document.createElement('script');
            script.src = src;
            script.onload = () => {
                script.dataset.loaded = '1';
                resolve();
            };
            script.onerror = () => reject(new Error('Failed to load ' + src));
            document.head.appendChild(script);
        });
    }

    /**
     * Shared Tippy/Popper options so wide image+text tooltips stay on-screen.
     *
     * @param {string} html
     * @param {number} delay
     * @returns {object}
     */
    _baseOptions(html, delay) {
        return {
            content: html,
            allowHTML: true,
            delay: [delay, 0],
            interactive: true,
            // Click-to-select on hand cards would otherwise dismiss Tippy while
            // the pointer never leaves — no second mouseenter, so no tooltip.
            hideOnClick: false,
            appendTo: document.body,
            maxWidth: 'none',
            theme: 'dt',
            placement: 'auto',
            zIndex: 10000,
            // Hold on touch so a short tap can still select the card later.
            touch: ['hold', 1000],
            popperOptions: {
                strategy: 'fixed',
                modifiers: [
                    {
                        name: 'preventOverflow',
                        options: {
                            padding: 8,
                            rootBoundary: 'viewport',
                            tether: false,
                            altAxis: true,
                        },
                    },
                    {
                        name: 'flip',
                        options: {
                            padding: 8,
                            rootBoundary: 'viewport',
                        },
                    },
                ],
            },
        };
    }

    /**
     * @param {string} elementId
     * @param {string} html
     * @param {number} delay
     * @returns {object|null}
     */
    _create(elementId, html, delay) {
        // Prefer live lookup; during bga-cards setupFrontDiv the node is on
        // document.body briefly, then moved into the stock — tippy stays on the
        // element reference across that move.
        const element = document.getElementById(elementId);
        if (!element) {
            return null;
        }

        if (element._tippy) {
            element._tippy.destroy();
        }

        const instance = window.tippy(element, this._baseOptions(html, delay));
        this._instances.push(instance);
        return instance;
    }

    /**
     * Attach (or queue) a tooltip on an element id.
     *
     * @param {string} elementId
     * @param {string} html
     * @param {number} [delay=200]
     * @returns {object|null}
     */
    addTooltip(elementId, html, delay = 200) {
        if (!this._ready) {
            this._pending.push({ elementId, html, delay });
            this.init();
            return null;
        }
        return this._create(elementId, html, delay);
    }

    /**
     * Destroy every tippy created through this helper.
     */
    destroyAll() {
        this._instances.forEach((instance) => {
            if (instance && !instance.state.isDestroyed) {
                instance.destroy();
            }
        });
        this._instances = [];
    }
}
