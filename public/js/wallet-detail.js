(() => {
    const root = document.querySelector('[data-wallet-detail]');
    if (!root) return;

    const storeUrl = root.getAttribute('data-store-url');
    const filterUrl = root.getAttribute('data-filter-url');
    const categoriesRaw = root.getAttribute('data-categories') || '[]';

    let categories = [];
    try {
        categories = JSON.parse(categoriesRaw);
    } catch {
        categories = [];
    }

    const ICON_PATHS = {
        transfer: '<path d="m17 3 4 4-4 4"/><path d="M3 7h18"/><path d="m7 21-4-4 4-4"/><path d="M21 17H3"/>',
        trash: '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/>',
        salary: '<rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
        gift: '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/>',
        food: '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
        transport: '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
        bills: '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/>',
        shopping: '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
        health: '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
        entertainment: '<rect width="20" height="15" x="2" y="7" rx="2" ry="2"/><polyline points="17 2 12 7 7 2"/>',
        education: '<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        tag: '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
    };

    const makeIconSvg = (name) => {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('class', 'icon icon-sm');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '1.8');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');
        svg.innerHTML = ICON_PATHS[name] || ICON_PATHS.tag;
        return svg;
    };

    const tbody = document.getElementById('transactions-tbody');
    const txForm = document.getElementById('transaction-form');
    const txCategorySelect = document.getElementById('tx-category');
    const txSubmitBtn = document.getElementById('tx-submit-btn');
    const txFormError = document.getElementById('tx-form-error');
    const txFormErrorText = document.getElementById('tx-form-error-text');

    const filterForm = document.getElementById('transactions-filter-form');
    const filterSearch = document.getElementById('filter-search');
    const filterType = document.getElementById('filter-type');
    const filterCategory = document.getElementById('filter-category');
    const filterStartDate = document.getElementById('filter-start-date');
    const filterEndDate = document.getElementById('filter-end-date');
    const filterReset = document.getElementById('filter-reset');

    const warningBanner = document.getElementById('budget-warning-banner');
    const warningBannerText = document.getElementById('budget-warning-banner-text');
    const warningDismiss = document.getElementById('budget-warning-dismiss');

    if (warningDismiss && warningBanner) {
        warningDismiss.addEventListener('click', () => {
            warningBanner.hidden = true;
        });
    }

    const populateCategoryOptions = (typeValue) => {
        if (!txCategorySelect) return;
        const filtered = categories.filter((c) => c.type === typeValue);
        txCategorySelect.innerHTML = '';

        if (filtered.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'Belum ada kategori untuk tipe ini';
            txCategorySelect.appendChild(opt);
            return;
        }

        filtered.forEach((cat) => {
            const opt = document.createElement('option');
            opt.value = String(cat.id);
            opt.textContent = cat.name;
            txCategorySelect.appendChild(opt);
        });
    };

    if (txForm) {
        const typeRadios = txForm.querySelectorAll('input[name="type"]');
        const checkedRadio = txForm.querySelector('input[name="type"]:checked');
        populateCategoryOptions(checkedRadio ? checkedRadio.value : 'expense');

        typeRadios.forEach((radio) => {
            radio.addEventListener('change', () => {
                populateCategoryOptions(radio.value);
            });
        });
    }

    const updateBalanceAndSummary = (walletPayload, summaryPayload) => {
        if (walletPayload && walletPayload.balance_formatted) {
            document.querySelectorAll('[data-wallet-balance]').forEach((el) => {
                el.textContent = walletPayload.balance_formatted;
            });
        }
        if (!summaryPayload) return;

        const incEl = document.querySelector('[data-summary-income]');
        const expEl = document.querySelector('[data-summary-expense]');
        const netEl = document.querySelector('[data-summary-net]');
        const cntEl = document.querySelector('[data-summary-count]');

        if (incEl && summaryPayload.total_income_formatted) incEl.textContent = summaryPayload.total_income_formatted;
        if (expEl && summaryPayload.total_expense_formatted) expEl.textContent = summaryPayload.total_expense_formatted;
        if (netEl && summaryPayload.net_flow_formatted) netEl.textContent = summaryPayload.net_flow_formatted;
        if (cntEl && typeof summaryPayload.transaction_count !== 'undefined') {
            cntEl.textContent = String(summaryPayload.transaction_count);
        }
    };

    const updateBudgetCard = (limitPayload) => {
        if (!limitPayload) return;
        const card = document.querySelector(`[data-budget-id="${limitPayload.id}"]`);
        if (!card) return;

        const badge = card.querySelector('[data-budget-badge]');
        const bar = card.querySelector('[data-budget-bar]');
        const spentEl = card.querySelector('[data-budget-spent]');
        const limitEl = card.querySelector('[data-budget-limit]');

        if (badge) {
            badge.textContent = `${limitPayload.percentage}%`;
            badge.classList.remove('badge-income', 'badge-warning', 'badge-exceeded');
            if (limitPayload.status === 'exceeded') badge.classList.add('badge-exceeded');
            else if (limitPayload.status === 'warning') badge.classList.add('badge-warning');
            else badge.classList.add('badge-income');
        }

        if (bar) {
            bar.style.width = `${limitPayload.bar_width}%`;
            bar.classList.remove('is-warning', 'is-exceeded');
            if (limitPayload.status === 'exceeded') bar.classList.add('is-exceeded');
            else if (limitPayload.status === 'warning') bar.classList.add('is-warning');
        }

        if (spentEl) spentEl.textContent = limitPayload.spent_formatted;
        if (limitEl) limitEl.textContent = limitPayload.limit_formatted;
    };

    const prependActivityLog = (logPayload) => {
        if (!logPayload) return;
        const list = document.querySelector('[data-activity-list]');
        if (!list) return;

        const row = document.createElement('div');
        row.className = 'item-row';
        row.style.alignItems = 'flex-start';

        const inner = document.createElement('div');
        const desc = document.createElement('div');
        desc.style.fontSize = '13.5px';
        desc.style.color = 'var(--text-primary)';
        desc.textContent = logPayload.description;

        const meta = document.createElement('div');
        meta.style.fontSize = '12px';
        meta.style.color = 'var(--text-muted)';
        meta.style.marginTop = '2px';
        meta.textContent = `${logPayload.action} · ${logPayload.created_at_exact}`;

        inner.appendChild(desc);
        inner.appendChild(meta);
        row.appendChild(inner);
        list.prepend(row);
    };

    const buildTransactionRow = (tx) => {
        const tr = document.createElement('tr');
        tr.setAttribute('data-tx-row', String(tx.id));

        const tdDate = document.createElement('td');
        tdDate.className = 'tabular';
        tdDate.style.whiteSpace = 'nowrap';
        tdDate.style.color = 'var(--text-secondary)';
        tdDate.textContent = tx.transaction_date_human || tx.transaction_date || '';

        const tdTitle = document.createElement('td');
        const titleDiv = document.createElement('div');
        titleDiv.className = 'tx-title';
        titleDiv.textContent = tx.title;
        tdTitle.appendChild(titleDiv);
        if (tx.notes) {
            const notesDiv = document.createElement('div');
            notesDiv.className = 'tx-notes';
            notesDiv.textContent = tx.notes;
            tdTitle.appendChild(notesDiv);
        }

        const tdCategory = document.createElement('td');
        const catSpan = document.createElement('span');
        catSpan.className = 'tx-cat-cell';
        catSpan.appendChild(makeIconSvg(tx.category_icon));
        const catName = document.createElement('span');
        catName.textContent = tx.category_name;
        catSpan.appendChild(catName);
        tdCategory.appendChild(catSpan);

        const tdUser = document.createElement('td');
        tdUser.style.color = 'var(--text-secondary)';
        tdUser.textContent = tx.user_name;

        const tdAmount = document.createElement('td');
        tdAmount.style.textAlign = 'right';
        tdAmount.style.whiteSpace = 'nowrap';
        tdAmount.className = `tabular ${tx.is_inflow ? 'amount-inflow' : 'amount-outflow'}`;
        tdAmount.textContent = tx.amount_formatted;

        const tdAction = document.createElement('td');
        tdAction.style.textAlign = 'right';

        if (tx.can_delete) {
            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'btn btn-sm btn-ghost';
            delBtn.setAttribute('data-delete-transaction', String(tx.id));
            delBtn.setAttribute('data-delete-url', tx.delete_url);
            delBtn.setAttribute('data-tx-title', tx.title);
            delBtn.setAttribute('aria-label', `Hapus transaksi ${tx.title}`);
            delBtn.appendChild(makeIconSvg('trash'));
            tdAction.appendChild(delBtn);
        } else {
            const dash = document.createElement('span');
            dash.style.fontSize = '12px';
            dash.style.color = 'var(--text-muted)';
            dash.textContent = '—';
            tdAction.appendChild(dash);
        }

        tr.append(tdDate, tdTitle, tdCategory, tdUser, tdAmount, tdAction);
        return tr;
    };

    const renderEmptyStateRow = (title, copy) => {
        if (!tbody) return;
        tbody.innerHTML = '';
        const tr = document.createElement('tr');
        tr.setAttribute('data-empty-row', 'true');
        const td = document.createElement('td');
        td.colSpan = 6;

        const wrap = document.createElement('div');
        wrap.className = 'empty-state';

        const heading = document.createElement('h3');
        heading.className = 'empty-state-title';
        heading.textContent = title;

        const p = document.createElement('p');
        p.className = 'empty-state-copy';
        p.textContent = copy;

        wrap.append(heading, p);
        td.appendChild(wrap);
        tr.appendChild(td);
        tbody.appendChild(tr);
    };

    window.S2FlowWalletDetail = {
        updateBalanceAndSummary,
        prependTransactionRow(tx) {
            if (!tbody || !tx) return;
            const emptyRow = tbody.querySelector('[data-empty-row]');
            if (emptyRow) emptyRow.remove();
            tbody.prepend(buildTransactionRow(tx));
        },
    };

    // 1. Store Transaction via AJAX Fetch
    if (txForm && storeUrl) {
        txForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (txFormError) txFormError.hidden = true;
            if (txSubmitBtn) {
                txSubmitBtn.disabled = true;
                txSubmitBtn.textContent = 'Menyimpan...';
            }

            const formData = new FormData(txForm);
            const payload = Object.fromEntries(formData.entries());

            try {
                const response = await fetch(storeUrl, {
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
                    const firstFieldErrors = data.errors ? Object.values(data.errors).flat() : [];
                    const errorMessage = firstFieldErrors[0] || data.message || 'Gagal menyimpan transaksi.';
                    if (txFormError && txFormErrorText) {
                        txFormErrorText.textContent = errorMessage;
                        txFormError.hidden = false;
                    }
                    return;
                }

                updateBalanceAndSummary(data.wallet, data.summary);
                updateBudgetCard(data.budget_limit);
                prependActivityLog(data.activity_log);
                window.S2FlowWalletDetail.prependTransactionRow(data.transaction);

                if (data.budget_warning && data.budget_warning.triggered) {
                    if (warningBanner && warningBannerText) {
                        warningBannerText.textContent = data.budget_warning.message;
                        warningBanner.hidden = false;
                    }
                    window.S2Flow.showToast(
                        data.budget_warning.message,
                        data.budget_warning.level === 'exceeded' ? 'error' : 'warning'
                    );
                } else {
                    window.S2Flow.showToast(data.message || 'Transaksi berhasil dicatat.', 'success');
                }

                txForm.reset();
                const defaultType = txForm.querySelector('input[name="type"][value="expense"]');
                if (defaultType) defaultType.checked = true;
                populateCategoryOptions('expense');
                const dateInput = document.getElementById('tx-date');
                if (dateInput) dateInput.value = new Date().toISOString().slice(0, 10);

                window.S2Flow.closeModal(document.getElementById('transaction-modal'));
            } catch {
                if (txFormError && txFormErrorText) {
                    txFormErrorText.textContent = 'Koneksi jaringan terganggu. Silakan coba lagi.';
                    txFormError.hidden = false;
                }
            } finally {
                if (txSubmitBtn) {
                    txSubmitBtn.disabled = false;
                    txSubmitBtn.textContent = 'Simpan Transaksi';
                }
            }
        });
    }

    // 2. Filter Transactions via AJAX Fetch
    const fetchFilteredTransactions = async () => {
        if (!filterUrl || !tbody) return;

        const params = new URLSearchParams();
        if (filterSearch && filterSearch.value.trim() !== '') params.set('q', filterSearch.value.trim());
        if (filterType && filterType.value !== '') params.set('type', filterType.value);
        if (filterCategory && filterCategory.value !== '') params.set('category_id', filterCategory.value);
        if (filterStartDate && filterStartDate.value !== '') params.set('start_date', filterStartDate.value);
        if (filterEndDate && filterEndDate.value !== '') params.set('end_date', filterEndDate.value);

        try {
            const response = await fetch(`${filterUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) return;

            const data = await response.json();
            updateBalanceAndSummary(data.wallet, data.summary);

            tbody.innerHTML = '';
            if (!data.transactions || data.transactions.length === 0) {
                renderEmptyStateRow(
                    'Tidak Ada Mutasi Sesuai Filter',
                    'Ubah kriteria pencarian atau klik tombol Reset untuk melihat semua transaksi.'
                );
                return;
            }

            data.transactions.forEach((tx) => {
                tbody.appendChild(buildTransactionRow(tx));
            });
        } catch {
            window.S2Flow.showToast('Gagal memuat ulang daftar mutasi.', 'error');
        }
    };

    if (filterForm) {
        let searchTimer = null;
        if (filterSearch) {
            filterSearch.addEventListener('input', () => {
                window.clearTimeout(searchTimer);
                searchTimer = window.setTimeout(fetchFilteredTransactions, 260);
            });
        }

        [filterType, filterCategory, filterStartDate, filterEndDate].forEach((input) => {
            if (input) {
                input.addEventListener('change', fetchFilteredTransactions);
            }
        });

        if (filterReset) {
            filterReset.addEventListener('click', () => {
                filterForm.reset();
                fetchFilteredTransactions();
            });
        }
    }

    // 3. Delete Transaction via AJAX Fetch
    if (tbody) {
        tbody.addEventListener('click', async (event) => {
            const delBtn = event.target.closest('[data-delete-transaction]');
            if (!delBtn) return;

            const deleteUrl = delBtn.getAttribute('data-delete-url');
            const txTitle = delBtn.getAttribute('data-tx-title') || 'transaksi ini';
            if (!deleteUrl) return;

            const confirmed = await window.S2Flow.confirmAction(
                `Hapus "${txTitle}"? Saldo dompet dan progres anggaran akan dikembalikan otomatis.`
            );
            if (!confirmed) return;

            delBtn.disabled = true;

            try {
                const response = await fetch(deleteUrl, {
                    method: 'DELETE',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': window.S2Flow.getCsrfToken(),
                    },
                });
                const data = await response.json();

                if (!response.ok) {
                    window.S2Flow.showToast(data.message || 'Gagal menghapus transaksi.', 'error');
                    delBtn.disabled = false;
                    return;
                }

                const row = delBtn.closest('tr');
                if (row) row.remove();

                if (tbody.querySelectorAll('tr[data-tx-row]').length === 0) {
                    renderEmptyStateRow(
                        'Belum Ada Mutasi Transaksi',
                        'Catat pemasukan atau pengeluaran baru menggunakan tombol Catat Transaksi.'
                    );
                }

                updateBalanceAndSummary(data.wallet, data.summary);
                updateBudgetCard(data.budget_limit);
                if (warningBanner) {
                    if (!data.budget_limit || data.budget_limit.percentage < 80) {
                        warningBanner.hidden = true;
                    } else if (!warningBanner.hidden && warningBannerText) {
                        warningBannerText.textContent = `Peringatan: Anggaran ${data.budget_limit.category_name} (${data.budget_limit.month}) berada di ${data.budget_limit.percentage}% dari batas.`;
                    }
                }
                prependActivityLog(data.activity_log);
                window.S2Flow.showToast(data.message || 'Transaksi berhasil dihapus.', 'success');
            } catch {
                window.S2Flow.showToast('Terjadi kesalahan koneksi saat menghapus.', 'error');
                delBtn.disabled = false;
            }
        });
    }
})();
