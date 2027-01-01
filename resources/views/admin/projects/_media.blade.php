@php
    $sections = ['image' => ['Images', '.jpg,.jpeg,.png,.webp', 'JPG, PNG, WEBP'], 'video' => ['Videos', '.mp4,.webm', 'MP4, WEBM']];
    if ($project->category === 'Animation') {
        $sections = array_reverse($sections);
    }
@endphp
@foreach($sections as $type => [$label, $accept, $formats])
    <section class="ad-card mg" data-type="{{ $type }}" data-url="{{ route('admin.media.store', $project) }}">
        <h2>{{ $label }}</h2>
        <p class="af-hint">{{ $formats }}, maksimal {{ \App\Support\Uploads::human(\App\Support\Uploads::maxBytes($type === 'image' ? 'thumbnail' : 'video_file')) }} per file. Perubahan di sini langsung tersimpan. File bertanda ★ tampil pertama.</p>
        <ul class="mg-list">@include('admin.projects._media-list', ['items' => $project->galleryOf($type)])</ul>
        <input type="file" class="mg-pick" accept="{{ $accept }}" multiple aria-label="Tambah {{ $label }}">
        <input type="file" class="mg-swap" accept="{{ $accept }}" hidden>
        <ul class="mg-list mg-queue"></ul>
        <button type="button" class="af-btn mg-send" hidden>Upload</button>
        <p class="af-hint mg-status" role="status" aria-live="polite"></p>
    </section>
@endforeach
<style>
    .mg{margin-top:1.25rem}.mg h2{color:var(--t-tx-fff,#fff);font-size:1.15rem;margin:0}
    .mg-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:.75rem;list-style:none;margin:.75rem 0;padding:0}
    .mg-list:empty{display:none}
    .mg-list li{min-width:0;border:1px solid var(--t-bd-2c2c36,#2c2c36);border-radius:8px;padding:.5rem;font-size:.75rem;color:var(--t-tx-d4d4d8,#d4d4d8);overflow-wrap:anywhere}
    .mg-list img,.mg-list video{display:block;width:100%;aspect-ratio:4/3;object-fit:contain;background:#000;border-radius:6px;margin-bottom:.4rem}
    .mg-list div{display:flex;flex-wrap:wrap;gap:.3rem;margin-top:.4rem}
    .mg-list button{min-height:32px;padding:0 .6rem;border:1px solid var(--t-bd-30303a,#30303a);border-radius:6px;background:transparent;color:inherit;cursor:pointer}
    .mg button:disabled{opacity:.4;cursor:default}.mg input[type=file]{max-width:100%;color:var(--t-tx-a1a1aa,#a1a1aa)}
</style>
<script>
document.querySelectorAll('.mg').forEach(box => {
    const q = s => box.querySelector(s), list = q('.mg-list'), queue = q('.mg-queue'), pick = q('.mg-pick'), swap = q('.mg-swap'), send = q('.mg-send');
    const type = box.dataset.type, url = box.dataset.url, field = 'media_' + type;
    const token = () => document.querySelector('input[name=_token]').value;
    const say = text => q('.mg-status').textContent = text;
    let files = [], busy = false, replacing = null;

    const call = async (target, method, body, json) => {
        const res = await fetch(target, { method, credentials: 'same-origin', body,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token(), ...(json ? { 'Content-Type': 'application/json' } : {}) } });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(Object.values(data.errors || {})[0]?.[0] || data.message || 'Gagal (kode ' + res.status + ').');
        return data;
    };
    const put = (session, file) => new Promise((ok, no) => {
        const x = new XMLHttpRequest();
        x.open('PUT', session.url);
        x.setRequestHeader('Content-Type', session.mime);
        x.upload.onprogress = e => say('Mengunggah ' + file.name + ': ' + Math.floor(e.loaded / file.size * 100) + '%');
        x.onload = () => x.status < 300 ? ok() : no(new Error('Google Drive menolak upload (kode ' + x.status + ').'));
        x.onerror = () => no(new Error('Upload terputus.'));
        x.send(file);
    });
    const upload = async (file, replace) => {
        const body = new FormData(), direct = document.querySelector('form[data-direct]')?.dataset.direct;
        body.append('type', type);
        if (replace) body.append('replace', replace);
        say('Mengunggah ' + file.name + '…');
        if (direct) {
            const session = await call(direct, 'POST', JSON.stringify({ field, name: file.name, size: file.size, context: url }), true);
            await put(session, file);
            body.append('direct[' + field + ']', session.token);
        } else body.append(field, file);
        list.innerHTML = (await call(url, 'POST', body)).html;
    };
    const run = async work => {
        if (busy) return;
        busy = true;
        box.querySelectorAll('button, input').forEach(e => { e.dataset.was = e.disabled ? '1' : ''; e.disabled = true; });
        try { await work(); say('Tersimpan.'); } catch (e) { say(e.message); }
        box.querySelectorAll('[data-was]').forEach(e => { e.disabled = e.dataset.was === '1'; delete e.dataset.was; });
        busy = false;
        draw();
    };
    const draw = () => {
        queue.querySelectorAll('img, video').forEach(e => URL.revokeObjectURL(e.src));
        queue.replaceChildren(...files.map((file, i) => {
            const li = document.createElement('li'), view = document.createElement(type === 'image' ? 'img' : 'video'), drop = document.createElement('button');
            view.src = URL.createObjectURL(file);
            if (type === 'video') view.controls = true;
            drop.type = 'button'; drop.textContent = 'Batalkan'; drop.onclick = () => { files.splice(i, 1); draw(); };
            li.append(view, file.name, document.createElement('br'), drop);
            return li;
        }));
        send.hidden = !files.length;
        send.textContent = 'Upload ' + files.length + ' file';
    };

    pick.onchange = () => { files.push(...pick.files); pick.value = ''; say(''); draw(); };
    // File yang gagal tetap di antrean agar bisa dicoba lagi
    send.onclick = () => run(async () => { while (files.length) { await upload(files[0]); files.shift(); } });
    swap.onchange = () => { const file = swap.files[0]; swap.value = ''; if (file) run(() => upload(file, replacing)); };
    list.onclick = e => {
        const button = e.target.closest('button[data-act]');
        if (!button || busy) return;
        const li = button.closest('li'), act = button.dataset.act, main = 'primary' in li.dataset;
        if (act === 'replace') { replacing = main ? 'primary' : li.dataset.id; return swap.click(); }
        if (act === 'primary') return run(async () => { list.innerHTML = (await call(url + '/' + li.dataset.id + '/primary', 'POST')).html; });
        if (act === 'delete') {
            if (!button.dataset.sure) { button.dataset.sure = 1; button.textContent = 'Yakin hapus?'; return; }
            const target = url + '/' + (main ? 'primary?type=' + type : li.dataset.id);
            return run(async () => { list.innerHTML = (await call(target, 'DELETE')).html; });
        }
        const ids = [...list.querySelectorAll('li[data-id]')].map(x => +x.dataset.id), i = ids.indexOf(+li.dataset.id), j = act === 'up' ? i - 1 : i + 1;
        [ids[i], ids[j]] = [ids[j], ids[i]];
        run(async () => { list.innerHTML = (await call(url + '/order', 'PUT', JSON.stringify({ type, ids }), true)).html; });
    };
});
</script>
