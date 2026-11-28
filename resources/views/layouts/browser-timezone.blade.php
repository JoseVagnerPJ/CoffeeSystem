<script>
    (() => {
        const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
        if (timezone && timezone !== @json(\App\Support\OperationalTime::zone())) {
            const cookie = 'browser_timezone=' + encodeURIComponent(timezone);
            if (!document.cookie.split('; ').includes(cookie)) {
                document.cookie = cookie + '; Path=/; Max-Age=31536000; SameSite=Lax' +
                    (location.protocol === 'https:' ? '; Secure' : '');
                if (document.cookie.split('; ').includes(cookie)) location.reload();
            }
        }
    })();
</script>
