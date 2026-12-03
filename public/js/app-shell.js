(() => {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');

    window.S2Flow = {
        getCsrfToken() {
            return csrfMeta ? csrfMeta.getAttribute('content') : '';
        },

        showToast(message, variant = 'success') {
            const stack = document.getElementById('toast-stack');
            if (!stack || !message) return;

            const toast = document.createElement('div');
            toast.className = `toast toast-${variant}`;
            toast.setAttribute('role', 'status');
            toast.textContent = message;

            stack.appendChild(toast);

            window.setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transition = 'opacity 200ms ease';
                window.setTimeout(() => toast.remove(), 220);
            }, 4600);
        },

        openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (!modal) return;
            modal.hidden = false;
            const firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea, button[type="submit"]');
            if (firstInput) {
                window.setTimeout(() => firstInput.focus(), 30);
            }
        },

        closeModal(modalEl) {
            if (!modalEl) return;
            modalEl.hidden = true;
        },

        confirmAction(message) {
            return new Promise((resolve) => {
                const modal = document.getElementById('confirm-dialog-modal');
                const msgEl = document.getElementById('confirm-dialog-message');
                const proceedBtn = document.getElementById('confirm-dialog-proceed');

                if (!modal || !msgEl || !proceedBtn) {
                    resolve(window.confirm(message));
                    return;
                }

                msgEl.textContent = message;
                modal.hidden = false;
                proceedBtn.focus();

                const cleanup = (result) => {
                    modal.hidden = true;
                    proceedBtn.removeEventListener('click', onProceed);
                    modal.removeEventListener('click', onCancelBackdrop);
                    document.removeEventListener('keydown', onEscape);
                    closeBtns.forEach((btn) => btn.removeEventListener('click', onCancel));
                    resolve(result);
                };

                const onProceed = () => cleanup(true);
                const onCancel = () => cleanup(false);
                const onCancelBackdrop = (e) => {
                    if (e.target === modal) cleanup(false);
                };
                const onEscape = (e) => {
                    if (e.key === 'Escape') cleanup(false);
                };

                const closeBtns = modal.querySelectorAll('[data-modal-close]');
                proceedBtn.addEventListener('click', onProceed);
                closeBtns.forEach((btn) => btn.addEventListener('click', onCancel));
                modal.addEventListener('click', onCancelBackdrop);
                document.addEventListener('keydown', onEscape);
            });
        },
    };

    // Mobile Rail Toggle
    const railToggle = document.querySelector('[data-rail-toggle]');
    const rail = document.getElementById('app-rail');
    if (railToggle && rail) {
        railToggle.addEventListener('click', () => {
            rail.classList.toggle('is-open');
        });
    }

    // Declarative Modal Openers & Closers
    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-modal-open]');
        if (opener) {
            event.preventDefault();
            window.S2Flow.openModal(opener.getAttribute('data-modal-open'));
            return;
        }

        const closer = event.target.closest('[data-modal-close]');
        if (closer) {
            const modal = closer.closest('.modal-backdrop');
            if (modal && modal.id !== 'confirm-dialog-modal') {
                window.S2Flow.closeModal(modal);
            }
            return;
        }

        if (event.target.classList.contains('modal-backdrop') && event.target.id !== 'confirm-dialog-modal') {
            window.S2Flow.closeModal(event.target);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        document.querySelectorAll('.modal-backdrop:not([hidden])').forEach((modal) => {
            if (modal.id !== 'confirm-dialog-modal') {
                window.S2Flow.closeModal(modal);
            }
        });
    });

    // Declarative Tabs
    document.querySelectorAll('[data-tab-group]').forEach((group) => {
        const buttons = group.querySelectorAll('[data-tab-target]');
        const panels = group.querySelectorAll('[data-tab-panel]');

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetId = btn.getAttribute('data-tab-target');
                buttons.forEach((b) => {
                    const active = b === btn;
                    b.classList.toggle('is-active', active);
                    b.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                panels.forEach((panel) => {
                    panel.hidden = panel.id !== targetId;
                });
            });
        });
    });

    // Declarative Confirm Forms
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const confirmMsg = form.getAttribute('data-confirm');
        if (!confirmMsg || form.dataset.confirmed === 'true') return;

        event.preventDefault();
        const confirmed = await window.S2Flow.confirmAction(confirmMsg);
        if (confirmed) {
            form.dataset.confirmed = 'true';
            form.submit();
        }
    });
})();
