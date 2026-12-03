(() => {
    const form = document.querySelector('[data-transfer-form]');
    if (!form) return;

    const transferUrl = form.getAttribute('data-transfer-url');
    const activeWalletId = form.getAttribute('data-active-wallet-id');
    const errorBox = form.querySelector('[data-transfer-error]');
    const errorText = form.querySelector('[data-transfer-error-text]');
    const submitBtn = form.querySelector('[data-transfer-submit]');
    const fromSelect = form.querySelector('select[name="from_wallet_id"]');
    const toSelect = form.querySelector('select[name="to_wallet_id"]');

    const syncDestinationOptions = () => {
        if (!fromSelect || !toSelect) return;
        const fromId = fromSelect.value;
        const selectedOption = fromSelect.options[fromSelect.selectedIndex];
        const fromCurrency = selectedOption ? selectedOption.getAttribute('data-currency') : null;

        let firstValidValue = null;

        Array.from(toSelect.options).forEach((opt) => {
            const optCurrency = opt.getAttribute('data-currency');
            const sameWallet = opt.value === fromId;
            const diffCurrency = fromCurrency && optCurrency && optCurrency !== fromCurrency;
            const disabled = sameWallet || diffCurrency;

            opt.disabled = Boolean(disabled);
            if (!disabled && firstValidValue === null) {
                firstValidValue = opt.value;
            }
        });

        if (toSelect.options[toSelect.selectedIndex]?.disabled && firstValidValue !== null) {
            toSelect.value = firstValidValue;
        }
    };

    if (fromSelect && toSelect) {
        syncDestinationOptions();
        fromSelect.addEventListener('change', syncDestinationOptions);
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (errorBox) errorBox.hidden = true;

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses...';
        }

        const formData = new FormData(form);
        const payload = Object.fromEntries(formData.entries());
        if (activeWalletId) {
            payload.active_wallet_id = activeWalletId;
        }

        try {
            const response = await fetch(transferUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': window.S2Flow.getCsrfToken(),
                },
                body: JSON.stringify(payload),
            });

            const data = await response.json();

            if (!response.ok) {
                const firstErrors = data.errors ? Object.values(data.errors).flat() : [];
                const msg = firstErrors[0] || data.message || 'Transfer saldo gagal diproses.';
                if (errorBox && errorText) {
                    errorText.textContent = msg;
                    errorBox.hidden = false;
                }
                return;
            }

            // Update card balances on index page
            [data.from_wallet, data.to_wallet].forEach((w) => {
                if (!w) return;
                const cardBalance = document.querySelector(`[data-wallet-card-balance="${w.id}"]`);
                if (cardBalance) {
                    cardBalance.textContent = w.balance_formatted;
                }
                if (fromSelect) {
                    const fromOpt = fromSelect.querySelector(`option[value="${w.id}"]`);
                    if (fromOpt) {
                        fromOpt.textContent = `${w.name} (${w.balance_formatted})`;
                    }
                }
            });

            // Update active wallet view if inside wallets.show
            if (window.S2FlowWalletDetail && activeWalletId) {
                const activeWallet =
                    String(data.from_wallet?.id) === String(activeWalletId)
                        ? data.from_wallet
                        : data.to_wallet;

                window.S2FlowWalletDetail.updateBalanceAndSummary(activeWallet, data.active_summary);
                if (data.active_transaction) {
                    window.S2FlowWalletDetail.prependTransactionRow(data.active_transaction);
                }
            }

            window.S2Flow.showToast(data.message || 'Transfer antar-dompet berhasil.', 'success');
            form.reset();
            syncDestinationOptions();

            const dateInput = form.querySelector('input[name="transaction_date"]');
            if (dateInput) dateInput.value = new Date().toISOString().slice(0, 10);

            window.S2Flow.closeModal(document.getElementById('transfer-modal'));
        } catch {
            if (errorBox && errorText) {
                errorText.textContent = 'Gagal terhubung ke server. Silakan coba kembali.';
                errorBox.hidden = false;
            }
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = activeWalletId ? 'Kirim Transfer' : 'Proses Transfer';
            }
        }
    });
})();
