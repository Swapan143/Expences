<script>
    (function () {
        try {
            if (localStorage.getItem('dem-theme') === 'dark') {
                document.documentElement.classList.add('theme-dark');
            }
        } catch (error) {
            // Private mode can block localStorage.
        }
    })();
</script>
