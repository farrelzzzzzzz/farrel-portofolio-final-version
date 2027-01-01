<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">@include('partials.favicon')@include('partials.theme')
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — FARREL. Control Center</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,800" rel="stylesheet">
    <style>
        /* Aksen, huruf, dan warna panel mengikuti admin/layouts/app.blade.php */
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;min-height:100dvh;color:var(--t-tx-d4d4d8,#d4d4d8);font-family:'Instrument Sans',system-ui,sans-serif;background:radial-gradient(60rem 40rem at 8% 100%,rgba(229,9,20,.13),transparent 65%),radial-gradient(50rem 36rem at 92% 0,rgba(110,122,160,.12),transparent 65%),var(--t-bg-0b0c10,#0b0c10);overflow-x:hidden}
        .shell{min-height:100vh;min-height:100dvh;display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr)}
        .brand{color:var(--t-tx-fff,#fff);font-size:1.1rem;font-weight:800}.brand i{color:var(--t-tx-e50914,#e50914);font-style:normal}
        .story{position:relative;display:flex;flex-direction:column;justify-content:space-between;gap:2rem;padding:2.75rem 3.5rem;border-right:1px solid var(--t-bd-rgba-255-255-255-p07,rgba(255,255,255,.07));overflow:hidden}
        .story::before{content:"";position:absolute;inset:0;background-image:linear-gradient(var(--t-bg-rgba-255-255-255-p04,rgba(255,255,255,.04)) 1px,transparent 1px),linear-gradient(90deg,var(--t-bg-rgba-255-255-255-p04,rgba(255,255,255,.04)) 1px,transparent 1px);background-size:48px 48px;-webkit-mask-image:radial-gradient(ellipse at 40% 60%,#000,transparent 72%);mask-image:radial-gradient(ellipse at 40% 60%,#000,transparent 72%)}
        .story>*{position:relative}
        .story h2{margin:0;max-width:13ch;color:var(--t-tx-fff,#fff);font-size:clamp(2rem,3.6vw,3.25rem);font-weight:600;line-height:1.1;letter-spacing:-.035em}
        .story p{margin:1rem 0 0;max-width:38ch;color:var(--t-tx-a1a1aa,#a1a1aa);line-height:1.6}
        .stage{perspective:1400px}
        .window{display:grid;grid-template-columns:38% 1fr;height:clamp(200px,32vh,280px);max-width:540px;border:1px solid var(--t-bd-rgba-255-255-255-p1,rgba(255,255,255,.1));border-radius:14px;background:var(--t-bg-0e0e13,#0e0e13);overflow:hidden;box-shadow:0 40px 70px -30px var(--t-sh-000,#000),0 0 80px -30px rgba(229,9,20,.35);transform:rotateY(9deg) rotateX(4deg);animation:rise .8s .1s both cubic-bezier(.2,.7,.2,1)}
        .side{display:flex;flex-direction:column;gap:.35rem;padding:1rem .7rem;border-right:1px solid var(--t-bd-23232c,#23232c);font-size:.72rem;color:var(--t-tx-8b8b94,#8b8b94)}
        .side b{color:var(--t-tx-fff,#fff);margin:0 .5rem .6rem}.side span{padding:.4rem .5rem;border-radius:6px;white-space:nowrap}.side span.on{background:#e50914;color:#fff}
        .tiles{display:grid;grid-template-columns:repeat(3,1fr);grid-template-rows:1fr 1.7fr;gap:.7rem;padding:1rem}
        .tiles div{border:1px solid var(--t-bd-23232c,#23232c);border-radius:8px;background:linear-gradient(160deg,var(--t-bg-191a22,#191a22),var(--t-bg-111218,#111218))}
        .tiles div:first-child{border-top-color:#e50914}
        .tiles div:last-child{grid-column:1/-1;background:linear-gradient(transparent,var(--t-bg-111218,#111218)),repeating-linear-gradient(var(--t-bg-111218,#111218) 0 23px,var(--t-bg-22232c,#22232c) 23px 24px)}
        .pane{display:grid;place-items:center;padding:2rem 1.25rem}
        .box{width:100%;max-width:412px;animation:rise .5s both ease-out}
        .mobile{display:none}
        .card{padding:2.5rem;border:1px solid var(--t-bd-rgba-255-255-255-p09,rgba(255,255,255,.09));border-radius:18px;background:linear-gradient(170deg,var(--t-bg-rgba-29-30-38-p92,rgba(29,30,38,.92)),var(--t-bg-rgba-16-17-22-p94,rgba(16,17,22,.94)));box-shadow:0 30px 60px -28px var(--t-sh-rgba-0-0-0-p85,rgba(0,0,0,.85)),inset 0 1px 0 rgba(255,255,255,.05)}
        h1{margin:0;color:var(--t-tx-fff,#fff);font-size:1.6rem;font-weight:600;letter-spacing:-.02em}
        .sub{margin:.4rem 0 1.75rem;color:var(--t-tx-9d9da8,#9d9da8);font-size:.92rem;line-height:1.5}
        .alert{margin:0 0 1.25rem;padding:.75rem .85rem;border:1px solid rgba(248,113,113,.3);border-radius:10px;background:rgba(229,9,20,.1);color:var(--t-tx-fecaca,#fecaca);font-size:.875rem;line-height:1.5}
        label{display:block;margin-bottom:.45rem;font-size:.85rem;font-weight:500;color:var(--t-tx-e4e4e7,#e4e4e7)}
        .field{position:relative;margin-bottom:1.15rem}
        .field>svg{position:absolute;left:.95rem;top:50%;transform:translateY(-50%);color:var(--t-tx-80808c,#80808c);pointer-events:none;transition:color .15s}
        .field:focus-within>svg{color:var(--t-tx-ff5a63,#ff5a63)}
        input{width:100%;height:50px;padding:0 .95rem 0 2.9rem;border:1px solid var(--t-bd-30313b,#30313b);border-radius:11px;background:var(--t-bg-0b0c10,#0b0c10);color:var(--t-tx-fff,#fff);font:inherit;font-size:16px;transition:border-color .15s,box-shadow .15s}
        input:hover{border-color:var(--t-bd-454652,#454652)}
        input:focus{outline:none;border-color:#c92a34;box-shadow:0 0 0 4px rgba(229,9,20,.16)}
        #password{padding-right:3.2rem}
        .eye{position:absolute;right:3px;top:3px;width:44px;height:44px;display:grid;place-items:center;border:0;border-radius:8px;background:none;color:var(--t-tx-8b8b94,#8b8b94);cursor:pointer}
        .eye:hover{color:var(--t-tx-fff,#fff)}
        .eye .off,.eye[aria-pressed=true] .on{display:none}
        .eye[aria-pressed=true] .off{display:block}
        .submit{width:100%;height:50px;margin-top:.6rem;display:flex;align-items:center;justify-content:center;gap:.55rem;border:1px solid var(--t-bd-rgba-255-255-255-p1,rgba(255,255,255,.1));border-radius:11px;background:linear-gradient(#c81e2a,#a8121d);color:#fff;font:600 .95rem 'Instrument Sans',system-ui,sans-serif;cursor:pointer;box-shadow:0 10px 24px -14px rgba(229,9,20,.9);transition:filter .15s,transform .15s}
        .submit:hover{filter:brightness(1.12);transform:translateY(-1px)}.submit:active{transform:none}
        .submit:disabled{opacity:.75;cursor:wait;transform:none}
        .eye:focus-visible,.submit:focus-visible{outline:2px solid var(--t-bd-fff,#fff);outline-offset:2px}
        .spin{display:none;width:16px;height:16px;border:2px solid var(--t-bd-rgba-255-255-255-p4,rgba(255,255,255,.4));border-top-color:var(--t-bd-fff,#fff);border-radius:50%;animation:spin .7s linear infinite}
        .loading .spin{display:block}
        @keyframes rise{from{opacity:0;translate:0 14px}}
        @keyframes spin{to{transform:rotate(360deg)}}
        @media (max-width:900px){
            .shell{grid-template-columns:minmax(0,1fr)}.story{display:none}
            .mobile{display:block;margin-bottom:1.5rem;text-align:center}
            .mobile small{display:block;font-weight:400;margin-top:.35rem;color:var(--t-tx-9d9da8,#9d9da8);font-size:.875rem}
        }
        @media (max-width:420px){.card{padding:1.6rem 1.25rem}.pane{padding:1.5rem 1rem}}
        @media (prefers-reduced-motion:reduce){.box,.window{animation:none}.submit{transition:none}}
    </style>
</head>
<body>
    <div class="shell">
    <aside class="story">
        <div class="brand">FARREL<i>.</i> Control Center</div>
        <div>
            <h2>Semua karya, satu ruang kendali.</h2>
            <p>Kelola portofolio, website showcase, majalah, dan sertifikat dari satu panel.</p>
        </div>
        <div class="stage" aria-hidden="true">
            <div class="window">
                <div class="side"><b>FARREL.</b><span class="on">Dashboard</span><span>Website Showcase</span><span>Magazines</span><span>Akun &amp; Pemulihan</span></div>
                <div class="tiles"><div></div><div></div><div></div><div></div></div>
            </div>
        </div>
    </aside>
    <main class="pane">
        <div class="box">
        <div class="mobile brand">FARREL<i>.</i> Control Center<small>Semua karya, satu ruang kendali.</small></div>
        <div class="card">
        <h1>Selamat datang</h1>
        <p class="sub">Masuk dengan akun admin Anda.</p>

        @if ($errors->any())
            <p class="alert" id="login-error" role="alert">{{ $errors->first() }}</p>
        @endif

        <form action="/admin/login" method="POST" id="login-form">
            @csrf
            <label for="email">Email</label>
            <div class="field">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" maxlength="255" required @if (! old('email')) autofocus @endif>
            </div>

            <label for="password">Password</label>
            <div class="field">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                <input type="password" id="password" name="password" autocomplete="current-password" required @if (old('email')) autofocus @endif>
                <button type="button" class="eye" id="toggle" aria-label="Tampilkan password" aria-controls="password" aria-pressed="false">
                    <svg class="on" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><path d="M4 4l16 16"/></svg>
                </button>
            </div>

            <button type="submit" class="submit" id="submit"><span class="spin" aria-hidden="true"></span><span id="submit-text">Masuk</span></button>
        </form>
        </div>
        </div>
    </main>
    </div>
    <script>
        (() => {
            const form = document.getElementById('login-form'), pass = document.getElementById('password');
            const eye = document.getElementById('toggle'), btn = document.getElementById('submit'), text = document.getElementById('submit-text');
            const show = on => {
                pass.type = on ? 'text' : 'password';
                eye.setAttribute('aria-pressed', on);
                eye.setAttribute('aria-label', on ? 'Sembunyikan password' : 'Tampilkan password');
            };
            const loading = on => {
                btn.disabled = on;
                btn.classList.toggle('loading', on);
                text.textContent = on ? 'Memproses…' : 'Masuk';
            };
            eye.addEventListener('click', () => show(pass.type === 'password'));
            form.addEventListener('submit', () => { show(false); loading(true); });
            // Kembali lewat tombol Back: jangan tertinggal dalam keadaan loading
            window.addEventListener('pageshow', () => loading(false));
        })();
    </script>
@include('partials.theme-toggle', ['class' => 'theme-toggle-float'])
</body>
</html>
