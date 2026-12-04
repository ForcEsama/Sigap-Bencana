@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
@livewireScripts
<script>
    document.addEventListener('livewire:navigated', () => {
        document.querySelectorAll('a[href]').forEach((link) => {
            if (link.hasAttribute('wire:navigate') || link.hasAttribute('data-navigate-ignore')) {
                return;
            }

            const href = link.getAttribute('href') || '';
            if (href.startsWith('#') || /^(javascript|mailto|tel|data):/i.test(href)) {
                return;
            }
            if (link.hasAttribute('download') || (link.target && link.target !== '_self')) {
                return;
            }

            let url;
            try {
                url = new URL(link.href, window.location.href);
            } catch (error) {
                return;
            }

            if (url.origin !== window.location.origin) {
                return;
            }
            if (url.pathname.startsWith('/api/') || url.pathname.startsWith('/livewire-')) {
                return;
            }
            if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) {
                return;
            }

            link.setAttribute('wire:navigate', '');
        });
    });
</script>
