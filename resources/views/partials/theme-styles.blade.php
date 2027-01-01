{{-- White Theme: satu-satunya tempat token & override. Black Theme tidak diubah. --}}
<style>
:root[data-theme="light"]{color-scheme:light;--ink:#14161c;--color-darkBg:#f5f6f9;--color-obsidian:#f5f6f9;--color-cardBg:#ffffff;--color-panel:#ffffff;--color-panelLighter:#eef0f5;--color-cardBorder:#dde0e8;--color-borderSubtle:#dfe2ea;--color-accentRed:#d30812;--color-gray-100:#14161c;--color-gray-200:#242833;--color-gray-300:#3a3f4c;--color-gray-400:#515767;--color-gray-500:#646a7a;--color-gray-700:#d5d8e1;--color-gray-800:#e6e8ee;--color-gray-900:#f0f1f5;--color-slate-200:#2b3242;--color-slate-300:#3a4254;--color-slate-400:#515a6e;--color-slate-700:#d3d8e2;--color-slate-800:#e5e8ef;--color-slate-900:#ffffff;--color-slate-950:#f3f4f8;--color-zinc-900:#ffffff;--color-zinc-950:#f3f4f8;--color-teal-900:#99f6e4;--color-orange-900:#fed7aa;--color-emerald-900:#a7f3d0;--color-amber-900:#fde68a;--color-emerald-950:#d1fae5;--color-amber-950:#fef3c7;}
:root[data-theme="light"] .text-white{color:var(--ink)}
:root[data-theme="light"] .hover\:text-white:hover,:root[data-theme="light"] .group:hover .group-hover\:text-white{color:var(--ink)}
:root[data-theme="light"] :is(.bg-neonRed,.bg-accentRed,.bg-red-500,.bg-red-600,.bg-red-700,.bg-emerald-500,.bg-emerald-600,.bg-emerald-700,.bg-indigo-600,.bg-indigo-700,.from-neonRed,.from-accentRed,.from-blue-500,.from-blue-600,.from-emerald-700,.from-red-600).text-white,:root[data-theme="light"] :is(.bg-neonRed,.bg-accentRed,.bg-red-500,.bg-red-600,.bg-red-700,.bg-emerald-500,.bg-emerald-600,.bg-emerald-700,.bg-indigo-600,.bg-indigo-700,.from-neonRed,.from-accentRed,.from-blue-500,.from-blue-600,.from-emerald-700,.from-red-600) .text-white,:root[data-theme="light"] :is(.hover\:bg-neonRed:hover,.hover\:bg-accentRed:hover,.hover\:bg-accentRedHover:hover,.hover\:bg-red-600:hover,.hover\:bg-red-700:hover,.hover\:bg-emerald-600:hover,.hover\:bg-indigo-600:hover,.hover\:bg-indigo-700:hover),:root[data-theme="light"] :is(.hover\:bg-neonRed:hover,.hover\:bg-accentRed:hover,.hover\:bg-accentRedHover:hover,.hover\:bg-red-600:hover,.hover\:bg-red-700:hover,.hover\:bg-emerald-600:hover,.hover\:bg-indigo-600:hover,.hover\:bg-indigo-700:hover) *{color:#fff}
:root[data-theme="light"] :is(.bg-neonRed,.bg-accentRed,.bg-red-500,.bg-red-600,.bg-red-700,.bg-emerald-500,.bg-emerald-600,.bg-emerald-700,.bg-indigo-600,.bg-indigo-700,.from-neonRed,.from-accentRed,.from-blue-500,.from-blue-600,.from-emerald-700,.from-red-600):is(.text-gray-100,.text-gray-200),:root[data-theme="light"] body .bg-neonRed .text-gray-200{color:#fff}
:root[data-theme="light"] .text-neonRed{color:#d3062a}
:root[data-theme="light"] .text-accentRed{color:#d30812}
:root[data-theme="light"] .text-red-300{color:#b91c1c}
:root[data-theme="light"] .text-red-400{color:#c81e1e}
:root[data-theme="light"] .text-red-500{color:#c81e1e}
:root[data-theme="light"] .text-emerald-300{color:#047857}
:root[data-theme="light"] .text-emerald-400{color:#047857}
:root[data-theme="light"] .text-green-400{color:#15803d}
:root[data-theme="light"] .text-teal-400{color:#0f766e}
:root[data-theme="light"] .text-cyan-300{color:#0e7490}
:root[data-theme="light"] .text-cyan-400{color:#0e7490}
:root[data-theme="light"] .text-blue-200{color:#1e40af}
:root[data-theme="light"] .text-blue-300{color:#1d4ed8}
:root[data-theme="light"] .text-blue-400{color:#1d4ed8}
:root[data-theme="light"] .text-indigo-300{color:#4338ca}
:root[data-theme="light"] .text-indigo-400{color:#4338ca}
:root[data-theme="light"] .text-indigo-500{color:#4338ca}
:root[data-theme="light"] .text-purple-300{color:#7e22ce}
:root[data-theme="light"] .text-purple-400{color:#7e22ce}
:root[data-theme="light"] .text-rose-200{color:#9f1239}
:root[data-theme="light"] .text-orange-300{color:#c2410c}
:root[data-theme="light"] .text-orange-400{color:#c2410c}
:root[data-theme="light"] .text-amber-300{color:#a34a07}
:root[data-theme="light"] .text-amber-400{color:#a34a07}
:root[data-theme="light"] .text-yellow-300{color:#8a5a00}
:root[data-theme="light"] .text-yellow-400{color:#8a5a00}
:root[data-theme="light"] .text-yellow-200\/80{color:#7c5200}
:root[data-theme="light"] .text-yellow-200\/60{color:#7c5200}
:root[data-theme="light"] .text-blue-200\/70{color:#1e40af}
:root[data-theme="light"] .text-neonRed\/80{color:#b90525}
:root[data-theme="light"] .text-gray-600{color:#4b5563}
:root[data-theme="light"] .text-gray-700{color:#374151}
:root[data-theme="light"] .text-gray-900{color:#111827}
:root[data-theme="light"] .text-slate-500{color:#64748b}
:root[data-theme="light"] .text-slate-600{color:#475569}
:root[data-theme="light"] .bg-white\/5{background-color:rgba(23,27,45,.05)}
:root[data-theme="light"] .bg-black\/40{background-color:rgba(255,255,255,.75)}
:root[data-theme="light"] .border-white\/10{border-color:rgba(23,27,45,.14)}
:root[data-theme="light"] .via-\[\#12121a\]{--tw-gradient-via:#f1f2f7}
:root[data-theme="light"] .via-\[\#08060d\]\/80{--tw-gradient-via:rgba(236,238,244,.8)}
:root[data-theme="light"] .to-\[\#04030a\]{--tw-gradient-to:#e9ebf2}
:root[data-theme="light"] .bg-clip-text.to-white{--tw-gradient-to:#14161c}
:root[data-theme="light"] .shadow-2xl{--tw-shadow-color:rgba(23,27,45,.12)}
:root[data-theme="light"] .mesh-1,:root[data-theme="light"] .mesh-2,:root[data-theme="light"] .mesh-3,:root[data-theme="light"] .mesh-4{opacity:.22}
:root[data-theme="light"] .animated-bg::before{animation:none;background:linear-gradient(125deg,#f7f7fb,#f1eef9,#eef3fb,#f8f1f5)!important}
:root[data-theme="light"] .animate-gradient-text{background-image:linear-gradient(270deg,#e30b2c,#14161c,#6d28d9,#1d4ed8,#e30b2c)}
:root[data-theme="light"] .text-glow{text-shadow:none}
:root[data-theme="light"] .programming-carousel{scrollbar-color:rgba(23,27,45,.25) transparent}
:root[data-theme="light"] .programming-carousel::-webkit-scrollbar-track{background:rgba(23,27,45,.05)}
:root[data-theme="light"] .programming-carousel::-webkit-scrollbar-thumb{background:rgba(23,27,45,.25)}
:root[data-theme="light"] ::-webkit-scrollbar-track{background:#e9ebf1}
:root[data-theme="light"] ::-webkit-scrollbar-thumb{background:#b9bdca}
:root[data-theme="light"] .book-face.bg-gradient-to-br{--color-darkBg:#0b0b0f;--color-obsidian:#030305;--color-cardBg:#13131a;--color-panel:#09090e;--color-panelLighter:#12121c;--color-cardBorder:#232330;--color-borderSubtle:#1b1b29;--color-accentRed:#e50914;--color-gray-100:#f3f4f6;--color-gray-200:#e5e7eb;--color-gray-300:#d1d5db;--color-gray-400:#9ca3af;--color-gray-500:#6b7280;--color-zinc-900:#18181b;--color-emerald-950:#022c22;--color-amber-950:#451a03;--color-slate-200:#e2e8f0;--color-slate-400:#90a1b9;--ink:#fff;color:#f3f4f6}
:root[data-theme="light"] .book-face.bg-gradient-to-br .text-emerald-300{color:#5ee9b5}
:root[data-theme="light"] .book-face.bg-gradient-to-br .text-emerald-400{color:#00d492}
:root[data-theme="light"] .book-face.bg-gradient-to-br .text-teal-400{color:#00d5be}
:root[data-theme="light"] .book-face.bg-gradient-to-br .text-amber-300{color:#ffd230}
:root[data-theme="light"] .book-face.bg-gradient-to-br .text-amber-400{color:#ffb900}
:root[data-theme="light"] .book-face.bg-gradient-to-br .text-orange-300{color:#ffb86a}
:root[data-theme="light"] .book-face.bg-gradient-to-br .text-orange-400{color:#ff8904}
:root[data-theme="light"] .book-face.bg-gradient-to-br .text-red-400{color:#ff6467}
:root[data-theme="light"] .book-face.bg-gradient-to-br .text-neonRed{color:#ff1736}
:root[data-theme="light"] .book-face.bg-gradient-to-br .text-yellow-300{color:#ffdf20}
:root[data-theme="light"] .book-face.bg-gradient-to-br .text-yellow-200\/80{color:#fff085}

:root[data-theme="light"] .ad-side a.ad-link[aria-current="page"]{color:#fff}
:root[data-theme="light"] header.fixed{box-shadow:0 10px 30px rgba(23,27,45,.10)}

/* Navbar desktop dirapatkan agar tombol tema muat tanpa memotong tombol di kanan */
@media (min-width:1280px){
    .site-nav{padding-left:.5rem;padding-right:.5rem;letter-spacing:.04em}
    .site-nav>a{padding-left:.5rem;padding-right:.5rem}
    .site-nav>:not(:last-child){margin-inline-end:0}
}
@media (min-width:1280px) and (max-width:1535px){.site-status{display:none!important}}

/* Transisi hanya aktif sesaat ketika tombol ditekan */
.theme-anim,.theme-anim *,.theme-anim *::before,.theme-anim *::after{transition:background-color .3s,color .3s,border-color .3s,fill .3s!important}

/* Tombol pengganti tema */
.theme-toggle{display:inline-flex;flex:none;align-items:center;gap:2px;padding:3px;margin:0;border:1px solid #2c2c36;border-radius:999px;background:#0e0e13;color:#8b8b94;cursor:pointer;line-height:0}
.theme-toggle span{display:grid;place-items:center;width:28px;height:28px;border-radius:999px;transition:background-color .25s,color .25s}
.theme-toggle svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.theme-toggle .tt-dark{background:#e50914;color:#fff}
.theme-toggle:focus-visible{outline:2px solid #e50914;outline-offset:2px}
:root[data-theme="light"] .theme-toggle{background:#fff;border-color:#d5d8e1;color:#646a7a}
:root[data-theme="light"] .theme-toggle .tt-dark{background:transparent;color:inherit}
:root[data-theme="light"] .theme-toggle .tt-light{background:#d30812;color:#fff}
.theme-toggle-float{position:fixed;right:14px;bottom:14px;z-index:9990;box-shadow:0 6px 20px rgba(0,0,0,.25);margin-bottom:env(safe-area-inset-bottom,0px)}
@media (max-width:360px){.ad-top{gap:.4rem!important;padding-inline:.75rem!important}}
/* Layar sempit: hanya ikon tema aktif; ketuk untuk berganti */
@media (max-width:639px){
    .theme-toggle .tt-light,:root[data-theme="light"] .theme-toggle .tt-dark{display:none}
    :root[data-theme="light"] .theme-toggle .tt-light{display:grid}
}
</style>
