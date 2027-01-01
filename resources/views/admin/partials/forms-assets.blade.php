<style>
    .af{color:var(--t-tx-d4d4d8,#d4d4d8);text-align:left}
    .af-group{margin-bottom:1.1rem}.af [data-for][hidden]{display:none}
    .af-label{display:block;font-size:.8rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em}
    .af-label em{color:var(--t-tx-ff5252,#ff5252);font-style:normal}
    .af-input{display:block;width:100%;box-sizing:border-box;margin-top:.4rem;background:var(--t-bg-0b0b0f,#0b0b0f);border:1px solid var(--t-bd-2c2c36,#2c2c36);border-radius:8px;padding:.7rem .9rem;color:var(--t-tx-fff,#fff);font:400 .95rem inherit;text-transform:none;letter-spacing:0}
    .af-input:focus{outline:2px solid #e50914;outline-offset:1px}
    .af-group.has-error .af-input{border-color:#ff5252}
    .af-hint{font-size:.75rem;color:var(--t-tx-8b8b94,#8b8b94);margin-top:.35rem}
    .af-error{font-size:.8rem;color:var(--t-tx-ff7373,#ff7373);margin-top:.35rem}
    .af-picked{margin-top:.5rem;padding:.6rem;border:1px dashed var(--t-bd-30303a,#30303a);border-radius:8px;font-size:.8rem;overflow-wrap:anywhere}
    .af-picked img,.af-picked video{display:block;max-width:100%;max-height:160px;margin-top:.5rem;border-radius:6px}
    .af-picked a{color:var(--t-tx-ff6b6b,#ff6b6b);margin-right:.75rem}.af-picked button{background:none;border:0;color:var(--t-tx-a1a1aa,#a1a1aa);text-decoration:underline;cursor:pointer;padding:0}
    .af-upload{border:1px solid var(--t-bd-2c2c36,#2c2c36);border-radius:12px;padding:1rem;background:var(--t-bg-0f0f14,#0f0f14)}.af-upload.has-error{border-color:#ff5252}
    .af-upload input[type=file]{padding:.9rem;border-style:dashed;font-size:.85rem;min-width:0}
    .af-upload input[type=file]::file-selector-button{min-height:36px;margin-right:.75rem;padding:0 1rem;border:0;border-radius:8px;background:#e50914;color:#fff;font-weight:700;cursor:pointer}
    .af-upload .af-hint{overflow-wrap:anywhere}.af-picked button{margin-right:.75rem}
    .af-actions{display:flex;gap:.6rem;flex-wrap:wrap;margin-top:1rem}
    .af-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 1.25rem;border-radius:8px;border:1px solid var(--t-bd-30303a,#30303a);background:transparent;color:var(--t-tx-e4e4e7,#e4e4e7);font:700 .9rem inherit;text-decoration:none;cursor:pointer}
    .af-primary{flex:1;background:#e50914;border-color:#e50914;color:#fff}
    .af-btn:disabled,.af-cancel[aria-disabled=true]{opacity:.55;cursor:wait}
    .af-status{margin-top:1rem;padding:.8rem;border:1px solid var(--t-bd-30303a,#30303a);border-radius:8px;font-size:.85rem}
    .af-status p{margin:.4rem 0;overflow-wrap:anywhere}
    .af-status.is-error{border-color:#ff5252;color:var(--t-tx-ff9b9b,#ff9b9b)}.af-status.is-ok{border-color:#10b981;color:var(--t-tx-34d399,#34d399)}
    .af-bar{height:8px;border-radius:99px;background:var(--t-bg-23232c,#23232c);overflow:hidden}.af-bar i{display:block;height:100%;width:0;background:#e50914}
    .af-bar.indeterminate i{width:35%;animation:af-move 1.1s linear infinite}
    @keyframes af-move{from{transform:translateX(-100%)}to{transform:translateX(300%)}}
    .ad-flash{margin:1rem 1.25rem 0;padding:.75rem 1rem;border:1px solid;border-radius:8px;font-size:.9rem;display:flex;gap:1rem;justify-content:space-between;align-items:flex-start}
    .ad-flash button{background:none;border:0;color:inherit;font-size:1.2rem;line-height:1;cursor:pointer}
    .ad-flash.ok{color:var(--t-tx-34d399,#34d399);border-color:#10b98166;background:#10b9811a}
    .ad-flash.warn{color:var(--t-tx-fbbf24,#fbbf24);border-color:#f59e0b66;background:#f59e0b1a}
    .ad-flash.err{color:var(--t-tx-ff8b8b,#ff8b8b);border-color:#ef444466;background:#ef44441a}
    .ad-page{max-width:760px;margin:0 auto;padding:1.5rem 1rem 3rem}.ad-page h1{color:var(--t-tx-fff,#fff);font-size:1.5rem;margin:0 0 1.25rem}
    .ad-card{background:var(--t-bg-09090d,#09090d);border:1px solid var(--t-bd-23232c,#23232c);border-radius:12px;padding:1.25rem}
</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const size = b => b >= 1048576 ? (b / 1048576).toFixed(1).replace(/\.0$/, '') + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB';
    const token = () => (window.crypto?.randomUUID?.() ?? Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12));

    document.querySelectorAll('form[data-asset-form]').forEach(form => {
        const status = form.querySelector('.af-status'), bar = status.querySelector('.af-bar'), fill = bar.querySelector('i');
        const text = status.querySelector('p'), retry = status.querySelector('.af-retry');
        const submit = form.querySelector('[type=submit]'), cancel = form.querySelector('.af-cancel');
        let busy = false, key = token(), urls = new Map();
        form.noValidate = true;

        const setError = (group, message) => {
            if (!group) return;
            const box = group.querySelector('.af-error');
            box.textContent = message || '';
            box.hidden = !message;
            group.classList.toggle('has-error', !!message);
        };

        const fileError = (input, file = input.files[0]) => {
            if (!file) return '';
            const ext = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';
            if (!input.dataset.ext.split(',').includes(ext)) return 'Format file tidak didukung. Gunakan: ' + input.dataset.ext.toUpperCase().replaceAll(',', ', ') + '.';
            if (!file.size) return 'File kosong (0 byte).';
            if (file.size > +input.dataset.max) return 'Ukuran ' + size(file.size) + ' melebihi batas ' + size(+input.dataset.max) + '.';
            return '';
        };

        const preview = input => {
            const box = input.closest('.af-group').querySelector('.af-picked');
            (urls.get(input) || []).forEach(URL.revokeObjectURL);
            urls.delete(input);
            box.replaceChildren();
            box.hidden = !input.files.length;
            if (!input.files.length) return;
            const made = [];
            urls.set(input, made);
            for (const file of input.files) {
            const name = document.createElement('div');
            name.textContent = file.name + ' · ' + size(file.size);
            box.append(name);
            const ext = file.name.split('.').pop().toLowerCase();
            const kind = ['jpg', 'jpeg', 'png', 'webp'].includes(ext) ? 'img' : ['mp4', 'webm'].includes(ext) ? 'video' : ext === 'pdf' ? 'a' : null;
            if (kind && !fileError(input, file)) {
                const url = URL.createObjectURL(file), el = document.createElement(kind);
                made.push(url);
                if (kind === 'a') { el.href = url; el.target = '_blank'; el.textContent = 'Pratinjau PDF'; }
                else { el.src = url; if (kind === 'video') { el.controls = true; el.preload = 'metadata'; } else el.alt = 'Pratinjau ' + file.name; }
                box.append(el);
            }
            }
            const change = document.createElement('button');
            change.type = 'button';
            change.textContent = 'Ganti file';
            change.onclick = () => input.click();
            box.append(change);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = 'Hapus pilihan';
            remove.onclick = () => { input.value = ''; input.dispatchEvent(new Event('change', { bubbles: true })); };
            box.append(remove);
        };

        const fieldError = input => {
            if (input.type === 'file') {
                const invalid = [...input.files].map(f => { const m = fileError(input, f); return m && input.multiple ? f.name + ': ' + m : m; }).find(Boolean);
                if (invalid) return invalid;
                return input.required && !input.files.length ? 'File wajib dipilih.' : '';
            }
            const value = input.value.trim();
            if (input.required && !value) return 'Wajib diisi.';
            if (input.type === 'url' && value && !/^https?:\/\/\S+$/i.test(value)) return 'Masukkan URL yang diawali http:// atau https://.';
            return input.validity.valid ? '' : input.validationMessage;
        };

        const validate = () => {
            form.querySelectorAll('.af-group').forEach(g => setError(g, ''));
            let first = null, total = 0;
            form.querySelectorAll('.af-input').forEach(input => {
                if (input.disabled) return;
                total += input.files?.[0]?.size || 0;
                const message = fieldError(input);
                if (message) { setError(input.closest('.af-group'), message); first ??= input; }
            });
            const post = +form.dataset.maxPost;
            if (!first && post && total > post * 0.98) { show('error', 'Total file ' + size(total) + ' melebihi batas server ' + size(post) + '.'); return false; }
            first?.focus();
            return !first;
        };

        const show = (type, message, percent) => {
            status.hidden = false;
            status.classList.toggle('is-error', type === 'error');
            status.classList.toggle('is-ok', type === 'ok');
            text.textContent = message;
            retry.hidden = type !== 'error';
            bar.hidden = type !== 'progress' && type !== 'wait';
            bar.classList.toggle('indeterminate', type === 'wait');
            fill.style.width = type === 'progress' ? percent + '%' : '';
            status.scrollIntoView({ block: 'nearest' });
        };

        const lock = on => {
            busy = on;
            form.querySelectorAll('input:not([type=hidden]), select, textarea, button').forEach(el => {
                if (on) { el.dataset.wasDisabled = el.disabled ? '1' : ''; el.disabled = true; }
                else if ('wasDisabled' in el.dataset) { el.disabled = el.dataset.wasDisabled === '1'; delete el.dataset.wasDisabled; }
            });
            cancel.setAttribute('aria-disabled', on);
        };

        const fail = message => { lock(false); show('error', message); };

        const uploaded = new WeakMap(); // File -> token; tidak diunggah ulang saat "Coba lagi"
        const drive = async (field, file, context) => {
            if (!uploaded.has(file)) {
                const res = await fetch(form.dataset.direct, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': form.querySelector('input[name=_token]').value },
                    body: JSON.stringify({ field, name: file.name, size: file.size, context }),
                });
                const session = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(session.message || 'Sesi upload gagal (kode ' + res.status + ').');
                await new Promise((resolve, reject) => {
                    const put = new XMLHttpRequest();
                    put.open('PUT', session.url);
                    put.setRequestHeader('Content-Type', session.mime);
                    put.upload.onprogress = e => {
                        const percent = Math.floor(e.loaded / file.size * 100);
                        show('progress', 'Mengunggah ' + file.name + ': ' + percent + '%', percent);
                    };
                    put.onload = () => put.status < 300 ? resolve() : reject(new Error('Google Drive menolak upload (kode ' + put.status + ').'));
                    put.onerror = () => reject(new Error('Upload ke Google Drive terputus. Coba lagi.'));
                    put.send(file);
                });
                uploaded.set(file, session.token);
            }
            return uploaded.get(file);
        };
        const direct = async (input, body) => {
            const value = await drive(input.name, input.files[0], form.getAttribute('action'));
            body.delete(input.name);
            body.append('direct[' + input.name + ']', value);
        };

        // Aset sudah tersimpan: kirim file ke-2 dst. satu per satu. Gagal = lanjut dari file itu, aset tidak dibuat ulang.
        let created = null;
        const extras = async () => {
            lock(true);
            const field = 'media_' + created.type;
            try {
                while (created.files.length) {
                    const file = created.files[0], body = new FormData();
                    body.append('_token', form.querySelector('input[name=_token]').value);
                    body.append('type', created.type);
                    show('wait', 'Mengunggah ' + file.name + ' (sisa ' + created.files.length + ' file)…');
                    if (form.dataset.direct) body.append('direct[' + field + ']', await drive(field, file, created.url));
                    else body.append(field, file);
                    const res = await fetch(created.url, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' }, body });
                    if (!res.ok) {
                        const data = await res.json().catch(() => ({}));
                        if (res.status === 422) uploaded.delete(file);
                        throw new Error(Object.values(data.errors || {})[0]?.[0] || data.message || 'Gagal (kode ' + res.status + ').');
                    }
                    created.files.shift();
                }
            } catch (e) {
                lock(false);
                form.querySelectorAll('input:not([type=hidden]), select, textarea, [type=submit]').forEach(el => el.disabled = true);
                return show('error', 'Aset sudah tersimpan, tetapi ' + created.files.length + ' file belum terunggah. ' + e.message);
            }
            show('ok', 'Aset dan semua file tersimpan.');
            location.assign(created.redirect);
        };

        const send = async () => {
            if (busy) return;
            if (created) return extras();
            status.hidden = true;
            if (!validate()) return;
            const body = new FormData(form); // dibuat sebelum field dinonaktifkan
            const files = [...form.querySelectorAll('input[type=file]')].filter(i => !i.disabled && i.files.length);
            const hasFile = files.length > 0;
            const many = files.find(i => i.dataset.media);
            if (many) body.set(many.name, many.files[0]); // file pertama saja yang ikut form
            const xhr = new XMLHttpRequest();
            xhr.open('POST', form.action);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-Upload-Token', key);
            lock(true);
            show('wait', hasFile ? 'Menyiapkan upload…' : 'Menyimpan data…');
            if (form.dataset.direct) {
                try {
                    for (const input of files) await direct(input, body);
                } catch (e) { return fail(e.message); }
                show('wait', hasFile ? 'Memverifikasi dan menyimpan…' : 'Menyimpan data…');
            } else if (hasFile) {
                xhr.upload.onprogress = e => {
                    if (!e.lengthComputable) return show('wait', 'Mengunggah…');
                    const percent = Math.floor(e.loaded / e.total * 100);
                    show('progress', 'Mengunggah ke server: ' + percent + '% (' + size(e.loaded) + ' dari ' + size(e.total) + ')', percent);
                };
                xhr.upload.onload = () => show('wait', 'File terkirim. Menyimpan ke storage dan database, jangan tutup halaman…');
            }
            xhr.onerror = () => fail('Koneksi terputus. Periksa jaringan lalu coba lagi.');
            xhr.onload = async () => {
                let data = null;
                try { data = JSON.parse(xhr.responseText); } catch (e) {}
                if (xhr.status >= 200 && xhr.status < 300 && data?.ok) {
                    const rest = many ? [...many.files].slice(1) : [];
                    if (rest.length && data.media_url) {
                        created = { url: data.media_url, redirect: data.redirect, type: many.dataset.media, files: rest };
                        lock(false); // extras() mengunci lagi; kunci ganda membuat tombol tetap mati
                        return extras();
                    }
                    show('ok', data.message);
                    location.assign(data.redirect);
                    return;
                }
                if (xhr.status === 422 && data?.errors) {
                    lock(false);
                    // File yang ditolak server harus diunggah ulang
                    files.forEach(i => data.errors[i.name] && uploaded.delete(i.files[0]));
                    const rest = [];
                    Object.entries(data.errors).forEach(([field, messages]) => {
                        const group = [...form.querySelectorAll('[data-field]')].find(g => g.dataset.field === field.split('.')[0]);
                        group ? setError(group, messages[0]) : rest.push(messages[0]);
                    });
                    return show('error', 'Belum tersimpan. ' + (rest.join(' ') || 'Periksa kolom yang ditandai.'));
                }
                if (xhr.status === 419) {
                    try {
                        const page = await (await fetch(location.href, { credentials: 'same-origin' })).text();
                        const fresh = new DOMParser().parseFromString(page, 'text/html').querySelector('input[name=_token]');
                        if (fresh) form.querySelector('input[name=_token]').value = fresh.value;
                    } catch (e) {}
                    return fail('Token keamanan kedaluwarsa. Tekan Coba lagi.');
                }
                const causes = {
                    401: 'Sesi login berakhir. Login lagi di tab baru, lalu tekan Coba lagi.',
                    413: 'Ukuran kiriman melebihi batas server.',
                    429: 'Terlalu banyak percobaan. Tunggu sebentar.',
                };
                fail(causes[xhr.status] || (xhr.status === 409 && data?.message)
                    || 'Belum tersimpan. Server gagal memproses (kode ' + xhr.status + ')' + (data?.message ? ': ' + data.message : '.'));
            };
            xhr.send(body);
        };

        form.addEventListener('submit', e => { e.preventDefault(); send(); });
        retry.addEventListener('click', send);
        cancel.addEventListener('click', e => {
            if (busy) return e.preventDefault();
            if (created) { e.preventDefault(); return location.assign(created.redirect); }
            const modal = form.closest('.modal-overlay');
            if (modal) { e.preventDefault(); modal.classList.remove('active'); }
        });
        // Pakai 'input' untuk teks: 'change' baru terjadi saat blur, sehingga tombol bergeser tepat ketika diklik
        const edited = e => {
            const input = e.target;
            if ((input.type === 'file') !== (e.type === 'change')) return;
            key = token(); // isi berubah: dianggap kiriman baru
            status.hidden = true;
            if (input.type === 'file') {
                setError(input.closest('.af-group'), [...input.files].map(f => fileError(input, f)).find(Boolean));
                preview(input);
            } else setError(input.closest('.af-group'), '');
        };
        form.addEventListener('input', edited);
        form.addEventListener('change', edited);

        const category = form.querySelector('[data-category]');
        const toggle = () => form.querySelectorAll('[data-for]').forEach(box => {
            const inputs = box.querySelectorAll('.af-input');
            const filled = [...inputs].some(i => i.defaultValue) || box.textContent.includes('File saat ini');
            box.hidden = category && box.dataset.for !== category.value && !filled;
            inputs.forEach(i => i.disabled = box.hidden);
        });
        if (category) { category.addEventListener('change', toggle); toggle(); }

        window.addEventListener('beforeunload', e => { if (busy && !status.classList.contains('is-ok')) e.preventDefault(); });
    });

    // Cegah kirim ganda pada form aksi (hapus, publish, cek ulang)
    document.querySelectorAll('form:not([data-asset-form])').forEach(form => form.addEventListener('submit', e => {
        if (e.defaultPrevented) return;
        if (form.dataset.sent) return e.preventDefault();
        form.dataset.sent = '1';
        const button = form.querySelector('button:not([type=button])');
        if (button) setTimeout(() => { button.disabled = true; button.textContent = 'Memproses…'; });
    }));
    window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
    document.querySelectorAll('.ad-flash button').forEach(b => b.onclick = () => b.parentElement.remove());
});
</script>
