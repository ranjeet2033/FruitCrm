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

/**
 * Global Searchable <select> Popover for all dropdowns with >= 6 options inside <main>.
 * Lives on document.body so Livewire DOM morphing never conflicts with it.
 */
(function initGlobalSearchableSelects() {
    let activeSelect = null;
    let popover = null;
    let searchInput = null;
    let listEl = null;
    let highlightedIndex = 0;
    let filteredOptions = [];

    function isSearchable(select) {
        if (!select || select.tagName !== 'SELECT' || select.disabled || select.multiple) return false;
        if (select.hasAttribute('data-no-search')) return false;
        if (select.closest('header')) return false;
        return select.options.length >= 2;
    }

    function closePopover(restoreFocus = false) {
        if (popover) {
            popover.remove();
            popover = null;
        }
        if (restoreFocus && activeSelect) {
            activeSelect.focus();
        }
        activeSelect = null;
        searchInput = null;
        listEl = null;
        filteredOptions = [];
    }

    function selectOption(opt) {
        if (!activeSelect || !opt) return;
        const target = activeSelect;
        target.value = opt.value;
        target.dispatchEvent(new Event('input', { bubbles: true }));
        target.dispatchEvent(new Event('change', { bubbles: true }));
        closePopover(true);
    }

    function renderList() {
        if (!listEl || !activeSelect) return;
        const q = (searchInput?.value || '').trim().toLowerCase();
        const all = Array.from(activeSelect.options).map((o) => ({
            value: o.value,
            text: (o.textContent || '').trim(),
            disabled: o.disabled,
            selected: o.value === activeSelect.value,
        }));

        filteredOptions = q === ''
            ? all
            : all.filter((o) => o.text.toLowerCase().includes(q));

        if (highlightedIndex >= filteredOptions.length) {
            highlightedIndex = Math.max(0, filteredOptions.length - 1);
        }

        listEl.innerHTML = '';
        if (filteredOptions.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'px-3 py-3 text-xs text-slate-400 text-center';
            empty.textContent = 'No matching option found';
            listEl.appendChild(empty);
            return;
        }

        filteredOptions.forEach((opt, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.disabled = opt.disabled;
            const isHighlighted = idx === highlightedIndex;
            btn.className = [
                'w-full text-left px-3 py-2 text-sm rounded-lg transition flex items-center justify-between gap-2',
                opt.disabled ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer',
                isHighlighted
                    ? 'bg-emerald-600 text-white font-semibold'
                    : opt.selected
                        ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold'
                        : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800',
            ].join(' ');
            btn.textContent = opt.text;
            btn.addEventListener('mousedown', (e) => {
                e.preventDefault();
                if (!opt.disabled) selectOption(opt);
            });
            listEl.appendChild(btn);
        });

        const activeItem = listEl.children[highlightedIndex];
        if (activeItem && typeof activeItem.scrollIntoView === 'function') {
            activeItem.scrollIntoView({ block: 'nearest' });
        }
    }

    function openPopover(select) {
        if (activeSelect === select && popover) {
            closePopover(false);
            return;
        }
        closePopover(false);
        activeSelect = select;

        const rect = select.getBoundingClientRect();
        const isDark = document.documentElement.classList.contains('dark');

        popover = document.createElement('div');
        popover.className = [
            'fixed z-[9999] rounded-xl border shadow-2xl p-2 flex flex-col gap-1.5',
            isDark ? 'bg-slate-900 border-slate-700 text-slate-100' : 'bg-white border-slate-200 text-slate-900',
        ].join(' ');

        const width = Math.max(rect.width, 240);
        const left = Math.min(rect.left, window.innerWidth - width - 12);
        const spaceBelow = window.innerHeight - rect.bottom;
        const openAbove = spaceBelow < 260 && rect.top > 260;

        popover.style.width = `${width}px`;
        popover.style.left = `${Math.max(8, left)}px`;
        if (openAbove) {
            popover.style.bottom = `${window.innerHeight - rect.top + 4}px`;
        } else {
            popover.style.top = `${rect.bottom + 4}px`;
        }

        searchInput = document.createElement('input');
        searchInput.type = 'search';
        searchInput.placeholder = 'Search option... (खोजें)';
        searchInput.className = 'w-full rounded-lg border px-2.5 py-1.5 text-sm focus:outline-none';

        listEl = document.createElement('div');
        listEl.className = 'max-h-60 overflow-y-auto space-y-0.5';

        popover.appendChild(searchInput);
        popover.appendChild(listEl);
        document.body.appendChild(popover);

        const currentIdx = Array.from(select.options).findIndex((o) => o.value === select.value);
        highlightedIndex = currentIdx >= 0 ? currentIdx : 0;
        renderList();

        requestAnimationFrame(() => searchInput?.focus());

        searchInput.addEventListener('input', () => {
            highlightedIndex = 0;
            renderList();
        });

        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (highlightedIndex < filteredOptions.length - 1) {
                    highlightedIndex++;
                    renderList();
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (highlightedIndex > 0) {
                    highlightedIndex--;
                    renderList();
                }
            } else if (e.key === 'Enter') {
                e.preventDefault();
                const opt = filteredOptions[highlightedIndex];
                if (opt && !opt.disabled) selectOption(opt);
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closePopover(true);
            }
        });
    }

    document.addEventListener('mousedown', (e) => {
        if (popover && popover.contains(e.target)) return;
        const select = e.target?.closest?.('select');
        if (select && isSearchable(select)) {
            e.preventDefault();
            openPopover(select);
            return;
        }
        closePopover(false);
    });

    document.addEventListener('keydown', (e) => {
        const select = document.activeElement;
        if (!select || !isSearchable(select)) return;
        if (e.key === ' ' || e.key === 'ArrowDown' || e.key === 'F4') {
            e.preventDefault();
            openPopover(select);
        }
    });

    window.addEventListener('scroll', () => {
        if (popover) closePopover(false);
    }, true);
})();
