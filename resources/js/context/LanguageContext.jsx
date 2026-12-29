import { createContext, useContext, useEffect, useState } from 'react';
import i18n from '../i18n';

const LanguageContext = createContext(null);

export function LanguageProvider({ children }) {
    const [language, setLanguage] = useState(i18n.language === 'ar' ? 'ar' : 'en');

    useEffect(() => {
        const sync = event => setLanguage(event.detail === 'ar' ? 'ar' : 'en');
        window.addEventListener('smartcommerce:language', sync);
        return () => window.removeEventListener('smartcommerce:language', sync);
    }, []);

    useEffect(() => {
        document.documentElement.lang = language;
        document.documentElement.dir = language === 'ar' ? 'rtl' : 'ltr';
        document.documentElement.dataset.language = language;
        try { localStorage.setItem('smartcommerce-language', language); } catch {}
        document.cookie = `smartcommerce-language=${language}; path=/; max-age=31536000; SameSite=Lax`;
        i18n.changeLanguage(language);
        window.dispatchEvent(new CustomEvent('smartcommerce:language', { detail: language }));
    }, [language]);

    return <LanguageContext.Provider value={{ language, setLanguage }}>{children}</LanguageContext.Provider>;
}

export const useLanguage = () => useContext(LanguageContext);
