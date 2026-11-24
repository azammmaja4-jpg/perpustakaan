import Chart from 'chart.js/auto';

const ready = (fn) => {
    if (document.readyState !== 'loading') {
        fn();
    } else {
        document.addEventListener('DOMContentLoaded', fn);
    }
};

const rupiah = (value) => 'Rp' + Number(value || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });

ready(() => {
    initSidebar();
    initDropdowns();
    initPasswordToggles();
    initConfirmForms();
    initToasts();
    initModals();
    initIsbnLookup();
    initCharts();
    initLiveDashboard();
    initCountdowns();
    initFormLoading();
    initLoanBookPicker();
    initBarcodeScanner();
});

function initSidebar() {
    document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => document.body.classList.toggle('sidebar-open'));
    });

    document.querySelectorAll('[data-sidebar-close]').forEach((el) => {
        el.addEventListener('click', () => document.body.classList.remove('sidebar-open'));
    });
}

function initDropdowns() {
    document.querySelectorAll('[data-dropdown-toggle]').forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.stopPropagation();
            const menu = document.getElementById(btn.dataset.dropdownToggle);
            document.querySelectorAll('.dropdown-menu.is-open').forEach((open) => {
                if (open !== menu) open.classList.remove('is-open');
            });
            menu?.classList.toggle('is-open');
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.dropdown-menu')) {
            document.querySelectorAll('.dropdown-menu.is-open').forEach((menu) => menu.classList.remove('is-open'));
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('.dropdown-menu.is-open').forEach((menu) => menu.classList.remove('is-open'));
        }
    });
}

function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        const input = document.getElementById(btn.dataset.target);
        if (!input) return;

        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.querySelector('[data-eye-open]')?.classList.toggle('hidden', show);
            btn.querySelector('[data-eye-closed]')?.classList.toggle('hidden', !show);
            btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        });
    });
}

function initConfirmForms() {
    let pendingForm = null;
    const modal = document.getElementById('confirm-modal');
    if (!modal) return;

    const titleEl = modal.querySelector('[data-confirm-title]');
    const textEl = modal.querySelector('[data-confirm-text]');
    const confirmBtn = modal.querySelector('[data-confirm-accept]');

    const close = () => {
        modal.classList.add('hidden');
        pendingForm = null;
    };

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (!form || form.dataset.confirmed === '1') return;

        event.preventDefault();
        pendingForm = form;
        if (titleEl) titleEl.textContent = form.dataset.confirmTitle || 'Konfirmasi tindakan';
        if (textEl) textEl.textContent = form.dataset.confirm;
        modal.classList.remove('hidden');
    });

    confirmBtn?.addEventListener('click', () => {
        if (!pendingForm) return;
        pendingForm.dataset.confirmed = '1';
        pendingForm.requestSubmit();
        close();
    });

    modal.querySelectorAll('[data-confirm-cancel]').forEach((el) => el.addEventListener('click', close));
    modal.addEventListener('click', (event) => {
        if (event.target === modal) close();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) close();
    });
}

function initToasts() {
    document.querySelectorAll('[data-toast]').forEach((toast) => {
        const timeout = Number(toast.dataset.dismissAfter || 5500);
        const hide = () => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-8px)';
            window.setTimeout(() => toast.remove(), 300);
        };
        const timer = window.setTimeout(hide, timeout);
        toast.querySelector('[data-toast-close]')?.addEventListener('click', () => {
            window.clearTimeout(timer);
            hide();
        });
    });
}

function initModals() {
    document.querySelectorAll('[data-modal-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById(btn.dataset.modalOpen)?.classList.remove('hidden');
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((btn) => {
        btn.addEventListener('click', () => btn.closest('.modal-backdrop')?.classList.add('hidden'));
    });

    document.querySelectorAll('.modal-backdrop').forEach((modal) => {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) modal.classList.add('hidden');
        });
    });
}

function initIsbnLookup() {
    const button = document.getElementById('isbn-lookup');
    if (!button) return;

    const status = document.getElementById('isbn-status');
    const isbnInput = document.getElementById('isbn');
    const setValue = (id, value) => {
        const field = document.getElementById(id);
        if (field && value) field.value = value;
    };

    button.addEventListener('click', async () => {
        const isbn = isbnInput?.value.trim();
        if (!isbn) {
            if (status) status.innerHTML = '<span class="text-danger">Masukkan ISBN terlebih dahulu.</span>';
            isbnInput?.focus();
            return;
        }

        button.disabled = true;
        const original = button.innerHTML;
        button.innerHTML = '<span class="animate-spin">◌</span> Mencari...';
        if (status) status.innerHTML = '<span class="text-muted">Menghubungi Open Library / Google Books...</span>';

        try {
            const response = await fetch(`${button.dataset.lookupUrl}?isbn=${encodeURIComponent(isbn)}`, {
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();

            if (!response.ok || !payload.found) {
                if (status) status.innerHTML = `<span class="text-warning">${payload.message || 'Metadata tidak ditemukan. Isi manual.'}</span>`;
                return;
            }

            const data = payload.data;
            setValue('title', data.title);
            setValue('author', data.author);
            setValue('publisher', data.publisher);
            setValue('publish_year', data.publish_year);
            setValue('cover_url', data.cover_url);
            setValue('reference_url', data.reference_url);
            setValue('description', data.description);

            if (status) {
                status.innerHTML = `<span class="text-success">Metadata ditemukan melalui ${data.source}.</span> <a class="underline decoration-dotted" href="${data.reference_url}" target="_blank" rel="noopener">Lihat referensi asli</a>`;
            }

            const preview = document.getElementById('cover-preview-img');
            if (preview && data.cover_url) {
                preview.src = data.cover_url;
                preview.classList.remove('hidden');
                document.getElementById('cover-preview-empty')?.classList.add('hidden');
            }
        } catch (error) {
            if (status) status.innerHTML = '<span class="text-danger">Gagal menghubungi layanan metadata. Silakan isi data secara manual.</span>';
        } finally {
            button.disabled = false;
            button.innerHTML = original;
        }
    });
}

function initCharts() {
    const chartConfigs = [
        { id: 'loans-chart', global: '__loansChart', type: 'line' },
        { id: 'monthly-chart', global: '__monthlyChart', type: 'bar' },
    ];

    chartConfigs.forEach(({ id, global, type }) => {
        const canvas = document.getElementById(id);
        const data = window[global];
        if (!canvas || !data) return;

        const ctx = canvas.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, canvas.height || 260);
        gradient.addColorStop(0, 'rgba(169, 61, 87, 0.42)');
        gradient.addColorStop(1, 'rgba(169, 61, 87, 0.02)');

        new Chart(ctx, {
            type,
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: data.label || 'Peminjaman',
                        data: data.values,
                        borderColor: '#c2687f',
                        backgroundColor: type === 'line' ? gradient : 'rgba(169, 61, 87, 0.55)',
                        borderWidth: 2,
                        fill: type === 'line',
                        tension: 0.4,
                        pointBackgroundColor: '#f7f1f3',
                        pointBorderColor: '#a93d57',
                        pointBorderWidth: 2,
                        pointRadius: 3,
                        borderRadius: type === 'bar' ? 6 : 0,
                        maxBarThickness: 34,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(28, 23, 26, 0.96)',
                        borderColor: 'rgba(169, 61, 87, 0.35)',
                        borderWidth: 1,
                        titleColor: '#f7f1f3',
                        bodyColor: '#b7a9ae',
                        padding: 12,
                        displayColors: false,
                        callbacks: {
                            label: (context) => ` ${context.parsed.y} peminjaman`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#8e7d83', font: { size: 11 } },
                        border: { display: false },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(255,255,255,0.05)' },
                        ticks: { color: '#8e7d83', precision: 0, font: { size: 11 } },
                        border: { display: false },
                    },
                },
            },
        });
    });
}

function initLiveDashboard() {
    const root = document.querySelector('[data-live-dashboard]');
    if (!root) return;

    const endpoint = root.dataset.liveDashboard;
    let timer = null;

    const refresh = async () => {
        try {
            const response = await fetch(endpoint, { headers: { Accept: 'application/json' } });
            if (!response.ok) return;
            const data = await response.json();

            document.querySelectorAll('[data-live-running-total]').forEach((el) => {
                el.textContent = rupiah(data.running_total || 0);
            });
            document.querySelectorAll('[data-live-unpaid-total]').forEach((el) => {
                el.textContent = rupiah(data.unpaid_total !== undefined ? data.unpaid_total : data.unpaid_fines || 0);
            });

            (data.loans || []).forEach((loan) => {
                const card = document.querySelector(`[data-live-loan="${loan.loan_id}"]`);
                if (!card) return;
                const days = card.querySelector('[data-live-days]');
                const amount = card.querySelector('[data-live-amount]');
                if (days) days.textContent = `${loan.days} hari`;
                if (amount) amount.textContent = loan.waived ? 'Dibebaskan (VVIP)' : rupiah(loan.amount);
            });
        } catch (error) {
            // Silent: live updates are non-critical.
        }
    };

    if (endpoint) {
        timer = window.setInterval(refresh, 60000);
        document.querySelector('[data-live-refresh]')?.addEventListener('click', refresh);
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            window.clearInterval(timer);
        } else if (endpoint) {
            refresh();
            timer = window.setInterval(refresh, 60000);
        }
    });
}

function initFormLoading() {
    document.querySelectorAll('form[data-loading]').forEach((form) => {
        form.addEventListener('submit', () => {
            if (!form.checkValidity()) return;

            const button = form.querySelector('[data-submit-button]') || form.querySelector('button[type="submit"]');
            if (button) button.disabled = true;

            form.querySelectorAll('[data-loading-indicator]').forEach((el) => el.classList.remove('hidden'));
        });
    });
}

function initCountdowns() {    document.querySelectorAll('[data-due-date]').forEach((el) => {
        const target = new Date(`${el.dataset.dueDate}T23:59:59+07:00`);
        if (Number.isNaN(target.getTime())) return;

        const diff = Math.ceil((target.getTime() - Date.now()) / 86400000);
        const label = el.querySelector('[data-countdown]') || el;

        if (diff < 0) {
            label.textContent = `Terlambat ${Math.abs(diff)} hari`;
            label.classList.add('text-danger');
        } else if (diff === 0) {
            label.textContent = 'Jatuh tempo hari ini';
            label.classList.add('text-warning');
        } else {
            label.textContent = `${diff} hari lagi`;
        }
    });
}

function initLoanBookPicker() {
    const form = document.querySelector('[data-loan-picker]');
    if (!form) return;

    const options = Array.from(form.querySelectorAll('[data-book-option]'));
    const rows = Array.from(form.querySelectorAll('[data-book-row]'));
    const countEl = form.querySelector('[data-selected-count]');
    const listEl = form.querySelector('[data-selected-list]');
    const submit = form.querySelector('[data-submit-button]');
    const limitLabel = form.querySelector('[data-limit-label]');
    const quotaBadge = form.querySelector('[data-quota-badge]');
    const memberSelect = form.querySelector('[data-member-select]');
    const filter = form.querySelector('[data-book-filter]');
    const category = form.querySelector('[data-book-category]');
    const empty = form.querySelector('[data-book-empty]');

    let limit = Number(form.dataset.limit || 0) || Infinity;
    let activeCount = Number(form.dataset.activeCount || 0);

    const flashQuota = (message) => {
        if (!quotaBadge) return;
        quotaBadge.textContent = message;
        quotaBadge.style.borderColor = 'rgba(217, 87, 104, 0.5)';
        quotaBadge.style.color = '#f0a4ae';
        window.setTimeout(() => {
            quotaBadge.style.borderColor = '';
            quotaBadge.style.color = '';
            update();
        }, 2200);
    };

    const effectiveLimit = () => {
        if (form.dataset.mode === 'member') {
            return Math.max(0, limit - activeCount);
        }
        return limit || Infinity;
    };

    const update = () => {
        const selected = options.filter((o) => o.checked);

        if (countEl) countEl.textContent = String(selected.length);
        if (limitLabel) {
            limitLabel.textContent = form.dataset.mode === 'member'
                ? `${limit} buku (sisa ${Math.max(0, limit - activeCount)})`
                : (Number.isFinite(limit) ? `${limit} buku` : 'Sesuai peran');
        }

        options.forEach((option) => {
            const row = option.closest('[data-book-row]');
            if (!row) return;
            if (option.checked) {
                row.style.borderColor = 'rgba(169, 61, 87, 0.55)';
                row.style.background = 'rgba(88, 21, 37, 0.28)';
            } else {
                row.style.borderColor = '';
                row.style.background = '';
            }
        });

        if (listEl) {
            listEl.innerHTML = '';
            selected.forEach((option) => {
                const row = option.closest('[data-book-row]');
                const title = row?.querySelector('p')?.textContent?.trim() || `Buku #${option.value}`;
                const li = document.createElement('li');
                li.className = 'flex items-start gap-2 text-cream/80';
                li.innerHTML = '<span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-rose"></span>';
                li.append(document.createTextNode(title));
                listEl.append(li);
            });
        }

        if (submit) {
            const blocked = form.dataset.mode === 'member' && activeCount >= limit;
            submit.disabled = selected.length === 0 || blocked;
        }
    };

    const applyFilter = () => {
        const term = (filter?.value || '').toLowerCase().trim();
        const cat = category?.value || '';
        let visible = 0;

        rows.forEach((row) => {
            const matchesTerm = !term || (row.dataset.search || '').includes(term);
            const matchesCategory = !cat || row.dataset.category === cat;
            const show = matchesTerm && matchesCategory;
            row.classList.toggle('hidden', !show);
            if (show) visible += 1;
        });

        empty?.classList.toggle('hidden', visible > 0);
    };

    options.forEach((option) => {
        option.addEventListener('change', () => {
            if (option.checked) {
                const selected = options.filter((o) => o.checked).length;
                if (selected > effectiveLimit()) {
                    option.checked = false;
                    flashQuota(`Maksimal ${effectiveLimit()} buku untuk transaksi ini`);
                }
            }
            update();
        });
    });

    memberSelect?.addEventListener('change', () => {
        const option = memberSelect.selectedOptions[0];
        limit = Number(option?.dataset.limit || 0) || Infinity;
        activeCount = 0;
        options.forEach((option) => {
            if (option.checked && options.filter((o) => o.checked).length > effectiveLimit()) {
                option.checked = false;
            }
        });
        update();
    });

    filter?.addEventListener('input', applyFilter);
    category?.addEventListener('change', applyFilter);

    update();
    applyFilter();
}

function initBarcodeScanner() {
    const modal = document.getElementById('barcode-modal');
    if (!modal) return;

    // Allow trigger buttons to override which input receives the scanned value.
    document.querySelectorAll('[data-modal-open="barcode-modal"]').forEach((btn) => {
        btn.addEventListener('click', () => {
            modal.dataset.targetInput = btn.dataset.barcodeTarget || 'q';
            modal.dataset.mode = btn.dataset.barcodeMode || 'search';
        });
    });

    const video = modal.querySelector('[data-barcode-video]');
    const status = modal.querySelector('[data-barcode-status]');
    const manual = modal.querySelector('[data-barcode-input]');
    const startBtn = modal.querySelector('[data-barcode-start]');
    const stopBtn = modal.querySelector('[data-barcode-stop]');
    const targetInput = document.getElementById(modal.dataset.targetInput || 'q');
    let stream = null;
    let detector = null;
    let scanning = false;
    let frame = null;

    const setStatus = (text, tone = 'muted') => {
        if (!status) return;
        status.textContent = text;
        status.className = `mt-3 text-xs text-${tone}`;
    };

    const stop = () => {
        scanning = false;
        if (frame) window.cancelAnimationFrame(frame);
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        if (video) video.srcObject = null;
        modal.querySelector('[data-barcode-stage]')?.classList.add('hidden');
        stopBtn?.classList.add('hidden');
        startBtn?.classList.remove('hidden');
    };

    const submitCode = (code) => {
        const value = String(code || '').trim();
        if (!value) return;

        stop();

        if (modal.dataset.mode === 'lookup' && targetInput) {
            targetInput.value = value;
            document.getElementById('isbn-lookup')?.click();
            modal.classList.add('hidden');
            return;
        }

        if (targetInput) {
            targetInput.value = value;
            targetInput.closest('form')?.requestSubmit();
            return;
        }

        window.location.href = `${modal.dataset.searchUrl}?q=${encodeURIComponent(value)}`;
    };

    startBtn?.addEventListener('click', async () => {
        if (!('BarcodeDetector' in window)) {
            setStatus('Browser ini belum mendukung pemindai barcode. Gunakan input manual di bawah.', 'warning');
            manual?.focus();
            return;
        }

        try {
            detector = detector || new window.BarcodeDetector({ formats: ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128'] });
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            if (video) {
                video.srcObject = stream;
                await video.play();
            }
            modal.querySelector('[data-barcode-stage]')?.classList.remove('hidden');
            startBtn.classList.add('hidden');
            stopBtn?.classList.remove('hidden');
            setStatus('Arahkan kamera ke barcode ISBN pada sampul belakang buku...');

            scanning = true;
            const tick = async () => {
                if (!scanning || !video) return;
                try {
                    const codes = await detector.detect(video);
                    if (codes.length > 0) {
                        submitCode(codes[0].rawValue);
                        return;
                    }
                } catch (error) {
                    // Keep scanning on transient detection errors.
                }
                frame = window.requestAnimationFrame(tick);
            };
            tick();
        } catch (error) {
            setStatus('Kamera tidak dapat diakses. Periksa izin kamera atau gunakan input manual.', 'danger');
        }
    });

    stopBtn?.addEventListener('click', stop);
    modal.querySelectorAll('[data-modal-close]').forEach((btn) => btn.addEventListener('click', stop));
    modal.addEventListener('click', (event) => {
        if (event.target === modal) stop();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') stop();
    });

    modal.querySelector('[data-barcode-form]')?.addEventListener('submit', (event) => {
        event.preventDefault();
        submitCode(manual?.value);
    });
}
