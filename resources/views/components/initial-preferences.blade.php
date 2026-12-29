<script>
    {
        const root = document.documentElement;
        let savedLanguage;
        try {
            root.dataset.theme = localStorage.getItem('smartcommerce-theme') === 'dark' ? 'dark' : 'light';
            savedLanguage = localStorage.getItem('smartcommerce-language');
        } catch {}
        const language = savedLanguage === 'ar' ? 'ar' : savedLanguage === 'en' ? 'en' : root.lang;
        root.lang = language;
        root.dir = root.lang === 'ar' ? 'rtl' : 'ltr';
        root.dataset.language = root.lang;
        try {
            document.cookie = 'smartcommerce-language=' + language + '; path=/; max-age=31536000; SameSite=Lax';
            const cookieSaved = document.cookie.split(';').some(value => value.trim() === 'smartcommerce-language=' + language);
            if (!location.pathname.startsWith('/admin') && cookieSaved && savedLanguage && @json(app()->getLocale()) !== language) { location.reload(); }
        } catch {}
    }
</script>
