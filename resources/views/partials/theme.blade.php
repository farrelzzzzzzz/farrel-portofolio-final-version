{{-- Theme switcher: harus dimuat paling awal di <head> agar tidak ada kilatan tema. --}}
<script>
(function () {
    var root = document.documentElement, KEY = 'theme';
    function saved() { try { return localStorage.getItem(KEY) === 'light' ? 'light' : 'dark'; } catch (e) { return 'dark'; } }
    function apply(t) {
        root.setAttribute('data-theme', t);
        document.querySelectorAll('[data-theme-toggle]').forEach(function (b) { b.setAttribute('aria-checked', t === 'light'); });
    }
    apply(saved());
    document.addEventListener('DOMContentLoaded', function () { apply(root.getAttribute('data-theme')); });
    // Tab lain dan tombol Back (bfcache) ikut tersinkron
    window.addEventListener('storage', function (e) { if (e.key === KEY) apply(saved()); });
    window.addEventListener('pageshow', function (e) { if (e.persisted) apply(saved()); });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('[data-theme-toggle]')) return;
        var next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
        try { localStorage.setItem(KEY, next); } catch (err) {}
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return apply(next);
        root.classList.add('theme-anim');
        apply(next);
        setTimeout(function () { root.classList.remove('theme-anim'); }, 350);
    });
})();
</script>
@include('partials.theme-styles')
@include('partials.theme-tokens')
