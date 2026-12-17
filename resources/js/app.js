import './bootstrap';

/**
 * Format numeric string in Indian numbering format (1,23,45,678.50).
 */
window.formatIndianNumber = function (value, decimals = 2) {
    if (value === null || value === undefined || value === '') {
        return '';
    }

    const cleaned = String(value).replace(/,/g, '').trim();
    const num = Number(cleaned);
    if (Number.isNaN(num)) {
        return '';
    }

    const negative = num < 0;
    const absFixed = Math.abs(num).toFixed(decimals);
    const [intPart, decPart] = absFixed.split('.');

    let formattedInt = intPart;
    if (intPart.length > 3) {
        const lastThree = intPart.slice(-3);
        const remaining = intPart.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',');
        formattedInt = `${remaining},${lastThree}`;
    }

    const sign = negative ? '-' : '';
    return decimals > 0 ? `${sign}${formattedInt}.${decPart}` : `${sign}${formattedInt}`;
};

/**
 * Register Alpine helpers when Livewire boots Alpine.
 */
function registerMandiAlpineComponents() {
    if (!window.Alpine || window.__mandiAlpineRegistered) {
        return;
    }
    window.__mandiAlpineRegistered = true;

    window.Alpine.data('mandiKeyboardForm', () => ({
        init() {
            this.$nextTick(() => {
                const autoFocus = this.$el.querySelector('[data-autofocus]:not([disabled]):not([readonly])')
                    || this.$el.querySelector('input:not([type="hidden"]):not([disabled]):not([readonly]), select:not([disabled])');
                if (autoFocus && typeof autoFocus.focus === 'function') {
                    autoFocus.focus();
                }
            });
        },

        handleKeydown(event) {
            // F2 = Save
            if (event.key === 'F2') {
                event.preventDefault();
                const saveBtn = this.$el.querySelector('[data-shortcut="save"]') || document.querySelector('[data-shortcut="save"]');
                if (saveBtn) saveBtn.click();
                return;
            }

            // F3 = New entry
            if (event.key === 'F3') {
                event.preventDefault();
                const newBtn = this.$el.querySelector('[data-shortcut="new"]') || document.querySelector('[data-shortcut="new"]');
                if (newBtn) newBtn.click();
                return;
            }

            // F4 = Search / Select Party
            if (event.key === 'F4') {
                event.preventDefault();
                const partySearch = this.$el.querySelector('[data-shortcut="party-search"]') || document.querySelector('[data-shortcut="party-search"]');
                if (partySearch) {
                    partySearch.focus();
                    partySearch.click();
                }
                return;
            }

            // Esc = Cancel / Close
            if (event.key === 'Escape') {
                const cancelBtn = this.$el.querySelector('[data-shortcut="cancel"]');
                if (cancelBtn) {
                    cancelBtn.click();
                }
                return;
            }

            // Enter moves to next field (unless inside textarea, button, or active dropdown)
            if (event.key === 'Enter' && !event.shiftKey) {
                const target = event.target;
                if (!target) return;

                if (target.closest('[data-dropdown-open="true"]')) {
                    return;
                }

                const tag = target.tagName.toLowerCase();
                if (tag === 'textarea' || tag === 'button' || (tag === 'input' && target.type === 'submit')) {
                    return;
                }

                event.preventDefault();
                const focusables = Array.from(
                    this.$el.querySelectorAll('input:not([type="hidden"]):not([disabled]):not([tabindex="-1"]), select:not([disabled]):not([tabindex="-1"]), textarea:not([disabled]):not([tabindex="-1"]), button[data-shortcut="save"]:not([disabled])')
                ).filter((el) => el.offsetParent !== null);

                const idx = focusables.indexOf(target);
                if (idx >= 0 && idx < focusables.length - 1) {
                    focusables[idx + 1].focus();
                    if (typeof focusables[idx + 1].select === 'function' && focusables[idx + 1].tagName.toLowerCase() === 'input') {
                        focusables[idx + 1].select();
                    }
                }
            }
        },
    }));
}

document.addEventListener('alpine:init', registerMandiAlpineComponents);
if (window.Alpine) {
    registerMandiAlpineComponents();
}
