/* =========================================================
   Pasar Nusantara - JavaScript
   1. Helper (fetch, toast, format rupiah)
   2. Keranjang tanpa reload (AJAX) + tombol jumlah
   3. Pencarian dengan saran otomatis (autocomplete)
   4. Filter & urutan katalog
   5. "Terakhir dilihat" (localStorage) - rekomendasi sisi klien
   6. Checkout & simulasi pembayaran (validasi, hitung mundur, salin)
   7. Admin (grafik omzet, update stok cepat, pratinjau foto)
   ========================================================= */
(function () {
    'use strict';

    // ---------------- 1. Helper ----------------
    const BASE = document.body.dataset.base || '';
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const $ = (s, el = document) => el.querySelector(s);
    const $$ = (s, el = document) => [...el.querySelectorAll(s)];
    const rupiah = (n) => 'Rp' + Number(n).toLocaleString('id-ID');
    const debounce = (fn, ms) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

    async function api(path, data) {
        const opt = { credentials: 'same-origin', headers: { 'X-CSRF-Token': CSRF, 'X-Requested-With': 'fetch' } };
        if (data) { opt.method = 'POST'; opt.body = new URLSearchParams(data); }
        const res = await fetch(`${BASE}/${path}`, opt);
        const json = await res.json().catch(() => ({ ok: false, message: 'Respons server tidak valid' }));
        if (!res.ok && json.ok !== false) json.ok = false;
        return json;
    }

    function toast(msg, { link, linkText, error } = {}) {
        const wrap = $('#toastWrap');
        if (!wrap) return;
        const el = document.createElement('div');
        el.className = 'toast' + (error ? ' err' : '');
        const span = document.createElement('span');
        span.textContent = msg;
        el.appendChild(span);
        if (link) {
            const a = document.createElement('a');
            a.href = link; a.textContent = linkText || 'Lihat';
            el.appendChild(a);
        }
        wrap.appendChild(el);
        setTimeout(() => { el.classList.add('hide'); setTimeout(() => el.remove(), 300); }, 3800);
    }

    function setCartCount(n) {
        const c = $('#cartCount');
        if (!c) return;
        c.textContent = n;
        c.hidden = n <= 0;
        c.classList.remove('bump'); void c.offsetWidth; c.classList.add('bump');
    }

    // ---------------- 2. Keranjang ----------------
    // Tombol +/- pada input jumlah
    document.addEventListener('click', (e) => {
        const b = e.target.closest('.qty-btn');
        if (!b) return;
        const box = b.closest('.qty');
        const input = $('input', box);
        const max = parseInt(box.dataset.max || '999', 10);
        input.value = Math.min(max, Math.max(1, (parseInt(input.value, 10) || 1) + parseInt(b.dataset.step, 10)));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    // Tambah ke keranjang (event delegation: berlaku untuk semua kartu produk)
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.js-add-cart');
        if (!btn) return;
        e.preventDefault();
        const qtyInput = btn.dataset.qtyInput ? $(btn.dataset.qtyInput) : null;
        btn.classList.add('loading');
        const old = btn.textContent;
        btn.textContent = 'Menambahkan…';
        const r = await api('api/cart.php', { action: 'add', id: btn.dataset.id, qty: qtyInput ? qtyInput.value : 1 });
        btn.classList.remove('loading');
        btn.textContent = old;
        if (r.ok) {
            setCartCount(r.count);
            toast('✔ ' + r.message, { link: `${BASE}/keranjang.php`, linkText: 'Lihat keranjang' });
        } else {
            toast(r.message || 'Gagal menambahkan', { error: true });
        }
    });

    // Halaman keranjang: ubah jumlah & hapus tanpa reload
    const cartPage = $('#cartPage');
    if (cartPage) {
        const render = (r) => {
            setCartCount(r.count);
            $('#sumJumlah').textContent = r.jumlah;
            $('#sumSubtotal').textContent = r.fmt.subtotal;
            $('#sumOngkir').textContent = r.fmt.ongkir;
            $('#sumTotal').textContent = r.fmt.total;
            r.items.forEach((it) => {
                const row = $(`.cart-item[data-id="${it.id}"]`);
                if (row) { $('.ci-sub', row).textContent = it.subtotal; $('.js-cart-qty', row).value = it.qty; }
            });
            const pct = Math.min(100, Math.round((r.subtotal / r.gratis_ongkir_min) * 100));
            $('#ongkirBar .bar span').style.width = pct + '%';
            $('#ongkirMsg').textContent = r.subtotal >= r.gratis_ongkir_min
                ? '🎉 Anda mendapat gratis ongkir!'
                : `Belanja ${rupiah(r.gratis_ongkir_min - r.subtotal)} lagi untuk gratis ongkir`;
            if (r.count === 0) location.reload();
        };
        const kirim = debounce(async (id, qty) => {
            const r = await api('api/cart.php', { action: 'set', id, qty });
            if (r.ok) render(r); else toast(r.message, { error: true });
        }, 350);
        cartPage.addEventListener('change', (e) => {
            if (!e.target.matches('.js-cart-qty')) return;
            const row = e.target.closest('.cart-item');
            // tampilkan subtotal sementara secara instan (optimistic UI)
            $('.ci-sub', row).textContent = rupiah(row.dataset.harga * e.target.value);
            kirim(row.dataset.id, e.target.value);
        });
        cartPage.addEventListener('click', async (e) => {
            const del = e.target.closest('.js-cart-remove');
            if (!del) return;
            const row = del.closest('.cart-item');
            row.classList.add('removing');
            const r = await api('api/cart.php', { action: 'remove', id: row.dataset.id });
            setTimeout(() => row.remove(), 300);
            if (r.ok) render(r);
        });
    }

    // ---------------- 3. Pencarian + saran ----------------
    const sInput = $('#searchInput');
    const sBox = $('#suggestBox');
    if (sInput && sBox) {
        let active = -1;
        const close = () => { sBox.hidden = true; active = -1; };
        const cari = debounce(async () => {
            const q = sInput.value.trim();
            if (q.length < 2) return close();
            const r = await fetch(`${BASE}/api/search.php?q=${encodeURIComponent(q)}`).then((x) => x.json());
            sBox.innerHTML = '';
            if (!r.items.length) {
                sBox.innerHTML = '<li class="muted" style="padding:.5rem">Tidak ada produk yang cocok</li>';
            }
            r.items.forEach((it) => {
                const li = document.createElement('li');
                const a = document.createElement('a');
                a.href = it.url;
                const img = document.createElement('img'); img.src = it.img; img.alt = '';
                const div = document.createElement('div');
                const strong = document.createElement('strong'); strong.textContent = it.nama;
                const small = document.createElement('small'); small.textContent = `${it.kategori} · ${it.harga}`;
                div.append(strong, small); a.append(img, div); li.appendChild(a); sBox.appendChild(li);
            });
            sBox.hidden = false;
        }, 250);
        sInput.addEventListener('input', cari);
        sInput.addEventListener('keydown', (e) => {
            const items = $$('li', sBox).filter((li) => li.querySelector('a'));
            if (sBox.hidden || !items.length) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                active = (active + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
                items.forEach((li, i) => li.classList.toggle('active', i === active));
            } else if (e.key === 'Enter' && active >= 0) {
                e.preventDefault();
                location.href = $('a', items[active]).href;
            } else if (e.key === 'Escape') close();
        });
        document.addEventListener('click', (e) => { if (!e.target.closest('.search')) close(); });
    }

    // ---------------- 4. Katalog: filter & urutan ----------------
    const sortSelect = $('#sortSelect');
    if (sortSelect) {
        sortSelect.addEventListener('change', () => {
            const u = new URL(location.href);
            u.searchParams.set('urut', sortSelect.value);
            u.searchParams.delete('page');
            location.href = u.toString();
        });
    }
    const filterForm = $('#filterForm');
    if (filterForm) {
        // radio kategori & checkbox stok langsung diterapkan
        filterForm.addEventListener('change', (e) => { if (e.target.matches('[type=radio],[type=checkbox]')) filterForm.submit(); });
        $$('.js-price', filterForm).forEach((chip) => chip.addEventListener('click', () => {
            filterForm.min.value = chip.dataset.min;
            filterForm.max.value = chip.dataset.max;
            filterForm.submit();
        }));
        // input kosong tidak perlu dikirim agar URL rapi
        filterForm.addEventListener('submit', () => {
            $$('input', filterForm).forEach((i) => { if (i.value === '' && i.type !== 'radio') i.disabled = true; });
        });
    }
    $('#filterToggle')?.addEventListener('click', () => $('#filterPanel').classList.toggle('open'));

    // ---------------- 5. Terakhir dilihat (localStorage) ----------------
    const KEY = 'pn_recent';
    const loadRecent = () => { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch { return []; } };
    const detail = $('#productDetail');
    if (detail) {
        const d = detail.dataset;
        const list = loadRecent().filter((x) => x.id !== d.id);
        list.unshift({ id: d.id, nama: d.nama, slug: d.slug, harga: +d.harga, img: d.img });
        try { localStorage.setItem(KEY, JSON.stringify(list.slice(0, 10))); } catch { /* storage penuh / diblokir */ }
    }
    const recentList = $('#recentList');
    if (recentList) {
        const list = loadRecent();
        if (list.length) {
            list.forEach((p) => {
                const a = document.createElement('a');
                a.className = 'recent-item';
                a.href = `${BASE}/detail.php?slug=${encodeURIComponent(p.slug)}`;
                const img = document.createElement('img'); img.src = p.img; img.alt = '';
                const name = document.createElement('div'); name.textContent = p.nama;
                const price = document.createElement('strong'); price.textContent = rupiah(p.harga);
                a.append(img, name, price);
                recentList.appendChild(a);
            });
            $('#recentSection').hidden = false;
        }
    }

    // ---------------- 6. Checkout & pembayaran ----------------
    const checkout = $('#checkoutForm');
    if (checkout) {
        checkout.addEventListener('submit', (e) => {
            $$('.field-error', checkout).forEach((x) => x.remove());
            $$('.invalid', checkout).forEach((x) => x.classList.remove('invalid'));
            let ok = true;
            $$('[required]', checkout).forEach((el) => {
                let msg = '';
                if (!el.value.trim()) msg = 'Wajib diisi.';
                else if (el.minLength > 0 && el.value.trim().length < el.minLength) msg = `Minimal ${el.minLength} karakter.`;
                else if (el.pattern && !new RegExp(`^(?:${el.pattern})$`).test(el.value.trim())) msg = 'Format tidak valid, contoh 081234567890.';
                if (msg) {
                    ok = false;
                    el.classList.add('invalid');
                    const s = document.createElement('small'); s.className = 'field-error'; s.textContent = msg; el.after(s);
                }
            });
            if (!ok) { e.preventDefault(); $('.invalid', checkout)?.focus(); return; }
            const btn = $('button[type=submit]', checkout);
            btn.classList.add('loading'); btn.textContent = 'Memproses pesanan…';
        });
    }

    const cd = $('#countdown');
    if (cd) {
        const deadline = new Date(cd.dataset.deadline).getTime();
        const tick = () => {
            const s = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
            const pad = (n) => String(n).padStart(2, '0');
            cd.textContent = `${pad(Math.floor(s / 3600))}:${pad(Math.floor((s % 3600) / 60))}:${pad(s % 60)}`;
            if (s === 0) { clearInterval(timer); location.reload(); }
        };
        const timer = setInterval(tick, 1000);
        tick();
    }

    // Simulasi "menghubungi payment gateway" sebelum konfirmasi
    const payForm = $('#payForm');
    if (payForm) {
        payForm.addEventListener('submit', (e) => {
            if (payForm.dataset.done) return;
            e.preventDefault();
            const btn = $('button', payForm);
            btn.classList.add('loading');
            const steps = ['Menghubungkan ke payment gateway…', 'Memverifikasi pembayaran…', 'Pembayaran diterima ✔'];
            steps.forEach((t, i) => setTimeout(() => { btn.textContent = t; }, i * 800));
            setTimeout(() => { payForm.dataset.done = '1'; payForm.submit(); }, steps.length * 800);
        });
    }

    document.addEventListener('click', async (e) => {
        const b = e.target.closest('.js-copy');
        if (!b) return;
        try { await navigator.clipboard.writeText(b.dataset.copy); toast('Disalin: ' + b.dataset.copy); }
        catch { toast('Gagal menyalin, salin manual ya', { error: true }); }
    });

    // Indikator kekuatan password (register)
    const pwd = $('#pwd');
    if (pwd) {
        pwd.addEventListener('input', () => {
            const v = pwd.value;
            const skor = [v.length >= 8, /[A-Z]/.test(v), /[0-9]/.test(v), /[^A-Za-z0-9]/.test(v)].filter(Boolean).length;
            const bar = $('#pwdBar');
            bar.style.width = (skor * 25) + '%';
            bar.style.background = ['#dc2626', '#dc2626', '#f59e0b', '#14b8a6', '#15803d'][skor];
        });
    }

    $$('form[data-confirm]').forEach((f) => f.addEventListener('submit', (e) => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));

    // ---------------- 7. Admin ----------------
    $('#adminToggle')?.addEventListener('click', (e) => { e.stopPropagation(); $('#adminSide').classList.toggle('open'); });
    document.addEventListener('click', (e) => {
        const side = $('#adminSide');
        if (side?.classList.contains('open') && !side.contains(e.target)) side.classList.remove('open');
    });

    const chart = $('#chartOmzet');
    if (chart && window.Chart) {
        new Chart(chart, {
            data: {
                labels: JSON.parse(chart.dataset.labels),
                datasets: [
                    { type: 'bar', label: 'Omzet', data: JSON.parse(chart.dataset.omzet), backgroundColor: '#14b8a6', borderRadius: 6, yAxisID: 'y' },
                    { type: 'line', label: 'Jumlah pesanan', data: JSON.parse(chart.dataset.order), borderColor: '#ea580c', backgroundColor: '#ea580c', yAxisID: 'y1', tension: .3 },
                ],
            },
            options: {
                maintainAspectRatio: false,
                plugins: { tooltip: { callbacks: { label: (c) => c.dataset.yAxisID === 'y' ? ' ' + rupiah(c.raw) : ` ${c.raw} pesanan` } } },
                scales: {
                    y: { beginAtZero: true, ticks: { callback: (v) => 'Rp' + (v / 1000) + 'rb' } },
                    y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { precision: 0 } },
                },
            },
        });
    }

    // Update stok cepat tanpa reload
    $$('.js-stock-form').forEach((f) => f.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = Object.fromEntries(new FormData(f));
        const r = await api('admin/produk.php', fd);
        if (r.ok) {
            const inp = $('input[name=stok]', f);
            inp.classList.toggle('low', r.stok <= 5);
            f.classList.add('saved');
            setTimeout(() => f.classList.remove('saved'), 1200);
            toast('Stok disimpan: ' + r.stok);
        } else toast('Gagal menyimpan stok', { error: true });
    }));

    const imgInput = $('#imgInput');
    imgInput?.addEventListener('change', () => {
        const f = imgInput.files[0];
        if (!f) return;
        if (f.size > 2 * 1024 * 1024) { toast('Ukuran foto maksimal 2 MB', { error: true }); imgInput.value = ''; return; }
        const prev = $('#imgPreview');
        prev.src = URL.createObjectURL(f);
        prev.hidden = false;
    });
})();
