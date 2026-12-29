import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import Icon from '../common/Icon';

export default function LandingHero() {
    const { t } = useTranslation();
    const heroRef = useRef(null);
    useLayoutEffect(() => {
        const updateHeight = () => {
            const hero = heroRef.current;
            if (hero) hero.style.setProperty('--hero-top-offset', `${hero.getBoundingClientRect().top + window.scrollY}px`);
        };
        updateHeight();
        const observer = new ResizeObserver(updateHeight);
        document.querySelectorAll('.site-header, .announcement').forEach(element => observer.observe(element));
        window.addEventListener('resize', updateHeight);
        return () => {
            observer.disconnect();
            window.removeEventListener('resize', updateHeight);
        };
    }, []);
    const [prompt, setPrompt] = useState(() => {
        try { return sessionStorage.getItem('smartcommerce-hero-draft') || ''; } catch { return ''; }
    });
    useEffect(() => { try { sessionStorage.removeItem('smartcommerce-hero-draft'); } catch {} }, []);
    useEffect(() => {
        const remember = () => { try { sessionStorage.setItem('smartcommerce-hero-draft', prompt); } catch {} };
        window.addEventListener('smartcommerce:before-language-reload', remember);
        return () => window.removeEventListener('smartcommerce:before-language-reload', remember);
    }, [prompt]);
    return <section ref={heroRef} className="market-hero landing-hero" aria-labelledby="market-title">
        <div className="container market-hero-grid">
            <div className="market-hero-copy">
                <span className="eyebrow">{t('ai.eyebrow')}</span>
                <h1 className="market-title" id="market-title">{t('hero.title')}</h1>
                <p className="market-intro">{t('hero.intro')}</p>
                <form method="get" action="/ai-shop" className="hero-quick-form">
                    <label className="field-label" htmlFor="hero-prompt">{t('hero.describe')}</label>
                    <div className="hero-quick-input"><input className="input" id="hero-prompt" name="prompt" maxLength="1000" placeholder={t('ai.quickPlaceholder')} value={prompt} onChange={event => setPrompt(event.target.value)} /><button className="button button-primary" type="submit">{t('ai.open')}</button></div>
                    <p>{t('ai.quickHint')}</p>
                </form>
                <a className="text-link" href="/browse">{t('home.browse')} <Icon name="arrow-right" size={16} /></a>
            </div>
            <div className="market-hero-image">
                <img src="/images/home/store-selection.jpg" alt={t('ai.imageAlt')} width="1536" height="1024" fetchPriority="high" />
                <div className="dish-preview"><small>{t('hero.example')}</small><strong>{t('ai.recipeExample')}</strong><span>{t('hero.exampleItems')}</span></div>
            </div>
        </div>
    </section>;
}
