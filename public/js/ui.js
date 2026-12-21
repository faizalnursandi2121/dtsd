/* Shared progressive enhancements for existing Blade forms and dialogs. */
(() => {
    let nextId = 0;
    const next = prefix => `ui-${prefix}-${++nextId}`;
    const focusable = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    const visible = el => !!(el.getClientRects().length && getComputedStyle(el).visibility !== 'hidden');
    let activeDialog = null;
    let previousFocus = null;

    function labelControls(root = document) {
        root.querySelectorAll('input:not([type="hidden"]), select, textarea').forEach(control => {
            if (control.labels?.length || control.hasAttribute('aria-label') || control.hasAttribute('aria-labelledby')) return;
            // A label may be a sibling of an input wrapper rather than of the input itself.
            let container = control.parentElement;
            for (let depth = 0; container && depth < 2; depth++, container = container.parentElement) {
                const label = [...container.children].find(el => el.tagName === 'LABEL' && !el.htmlFor && !el.querySelector('input,select,textarea'));
                if (label && container.querySelectorAll('input:not([type="hidden"]),select,textarea').length === 1) {
                    control.id ||= next('field');
                    label.htmlFor = control.id;
                    return;
                }
            }
            const fallback = control.getAttribute('placeholder') || (control.tagName === 'SELECT' ? control.options[0]?.textContent.trim() : '');
            if (fallback) control.setAttribute('aria-label', fallback);
        });
    }

    function syncDialog(dialog) {
        if (visible(dialog)) {
            if (activeDialog === dialog) return;
            previousFocus = document.activeElement;
            activeDialog = dialog;
            const heading = dialog.querySelector('h1,h2,h3');
            if (heading) {
                heading.id ||= next('dialog-title');
                dialog.setAttribute('aria-labelledby', heading.id);
            } else {
                dialog.setAttribute('aria-label', 'Detail');
            }
            requestAnimationFrame(() => {
                if (activeDialog !== dialog || !visible(dialog)) return;
                (dialog.querySelector('[autofocus]') || [...dialog.querySelectorAll(focusable)].find(visible) || dialog).focus();
            });
        } else if (activeDialog === dialog) {
            activeDialog = null;
            if (previousFocus && visible(previousFocus)) previousFocus.focus();
            previousFocus = null;
        }
    }

    function initialize() {
        labelControls();
        document.querySelectorAll('[data-ui-dialog]').forEach(dialog => {
            dialog.setAttribute('role', 'dialog');
            dialog.setAttribute('aria-modal', 'true');
            dialog.tabIndex = -1;
            syncDialog(dialog);
        });
    }
    document.addEventListener('keydown', event => {
        if (!activeDialog || !visible(activeDialog)) return;
        if (event.key === 'Escape' && event.target.tagName !== 'SELECT') {
            activeDialog.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
        }
        if (event.key !== 'Tab') return;
        const controls = [...activeDialog.querySelectorAll(focusable)].filter(visible);
        if (!controls.length) { event.preventDefault(); activeDialog.focus(); return; }
        const first = controls[0], last = controls[controls.length - 1];
        if (!activeDialog.contains(document.activeElement) || (event.shiftKey && document.activeElement === first)) {
            event.preventDefault(); (event.shiftKey ? last : first).focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault(); first.focus();
        }
    });
    document.addEventListener('focusin', event => {
        if (activeDialog && visible(activeDialog) && !activeDialog.contains(event.target)) {
            ([...activeDialog.querySelectorAll(focusable)].find(visible) || activeDialog).focus();
        }
    });
    document.addEventListener('DOMContentLoaded', () => {
        initialize();
        const checklist = document.querySelector('[data-checklist-form]');
        if (checklist) {
            const progress = checklist.querySelector('[data-checklist-progress]');
            const updateProgress = () => {
                const count = checklist.querySelectorAll('input[type="radio"][name^="results["]:checked').length;
                progress.querySelector('[data-checklist-count]').textContent = count;
                progress.querySelector('progress').value = count;
            };
            checklist.addEventListener('change', updateProgress);
            updateProgress();
        }
        const category = document.querySelector('[data-asset-category]');
        if (category) {
            const form = category.form;
            const storageKey = 'dtsd-asset-category-draft';
            try {
                const draft = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
                sessionStorage.removeItem(storageKey);
                if (draft) Object.entries(draft).forEach(([name, value]) => {
                    const field = form.elements.namedItem(name);
                    if (!field || field instanceof RadioNodeList || field.type === 'file') return;
                    if (field.type === 'checkbox') field.checked = value === '1';
                    else if (field.tagName !== 'SELECT' || [...field.options].some(option => option.value === value)) field.value = value;
                });
            } catch (_) { /* Storage can be unavailable in private browsing. */ }
            let selected = category.value;
            category.addEventListener('change', () => {
                const dirty = [...form.elements].some(field => {
                    if (!field.name || ['_token', '_method', 'category_id'].includes(field.name)) return false;
                    if (field.type === 'file') return field.files.length > 0;
                    if (field.type === 'checkbox' || field.type === 'radio') return field.checked !== field.defaultChecked;
                    if (field.tagName === 'SELECT') return [...field.options].some(option => option.selected !== option.defaultSelected);
                    return field.value !== field.defaultValue;
                });
                if (dirty && !confirm('Ganti kategori? Isian yang sesuai akan dipertahankan. Field khusus dan file yang dipilih mungkin perlu diisi kembali.')) {
                    category.value = selected;
                    return;
                }
                const values = {};
                new FormData(form).forEach((value, name) => {
                    if (typeof value === 'string' && !['_token', '_method', 'category_id'].includes(name)) values[name] = value;
                });
                try { sessionStorage.setItem(storageKey, JSON.stringify(values)); }
                catch (_) {
                    if (dirty && !confirm('Isian tidak dapat dipertahankan di browser ini. Lanjutkan dan kosongkan form?')) { category.value = selected; return; }
                }
                const url = new URL(category.dataset.url, location.href);
                url.searchParams.set('category', category.value);
                location.assign(url);
            });
        }
        const observer = new MutationObserver(records => {
            if (records.some(record => record.type === 'childList')) labelControls();
            records.filter(record => record.type === 'attributes' && record.target.hasAttribute('data-ui-dialog')).forEach(record => syncDialog(record.target));
        });
        observer.observe(document.body, { subtree: true, childList: true, attributes: true, attributeFilter: ['style'] });
    });
})();
