{{-- Applies the saved/system theme before first paint to avoid a light-mode flash. --}}
<script>
    (function () {
        var stored = null;
        try { stored = localStorage.getItem('quirka-theme'); } catch (e) {}
        var dark = stored ? stored === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.classList.toggle('theme-charcoal', dark);
    })();
</script>
