import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../../context/AuthContext';

const dishes = [
    ['Mansaf', 'منسف'], ['Maqluba', 'مقلوبة'], ['Musakhan', 'مسخن'], ['Molokhia', 'ملوخية'],
];

export default function HeroSection({ question, error, csrf, initialPrompt, selectedDish }) {
    const { t } = useTranslation();
    const { user, loading } = useAuth();
    const [prompt, setPrompt] = useState(initialPrompt || '');
    const [servings, setServings] = useState(4);
    const [submitting, setSubmitting] = useState(false);

    useEffect(() => {
        if (selectedDish) setPrompt(selectedDish);
    }, [selectedDish]);

    function selectDish(dish) {
        setPrompt(dish);
        window.location.hash = 'smart-list';
    }

    function submit(event) {
        if (!user) {
            event.preventDefault();
            window.location.assign('/login');
            return;
        }
        if (submitting) {
            event.preventDefault();
            return;
        }
        setSubmitting(true);
    }

    return <section className="market-hero" id="smart-list" aria-labelledby="market-title">
        <div className="container market-hero-grid">
            <div className="market-hero-copy">
                <h1 className="market-title" id="market-title">{t('hero.title')}</h1>
                <p className="market-intro">{t('hero.intro')}</p>
                <div className="market-smart-form">
                    {question && <div className="smart-question" role="status"><strong dir="auto">{question}</strong><span>{t('hero.clarification')}</span></div>}
                    {user?.role === 'customer' && <p className="smart-limit">{t('hero.limit')}</p>}
                    {error && <p className="field-error" role="alert">{error}</p>}
                    <form method="post" action="/smart-list" className="smart-form" onSubmit={submit}>
                        <input type="hidden" name="_token" value={csrf} />
                        <label className="field-label" htmlFor="smart-prompt">{t('hero.describe')}</label>
                        <textarea className="textarea smart-textarea" id="smart-prompt" name="prompt" dir="auto" rows="3" maxLength="1000" required placeholder="منسف لـ 6 أشخاص، مقلوبة أو مسخّن" value={prompt} onChange={(event) => setPrompt(event.target.value)} />
                        <div className="dish-chips">{dishes.map(([label, dish]) => <button type="button" key={dish} onClick={() => selectDish(dish)}>{label}</button>)}</div>
                        <div className="smart-form-footer">
                            <div><label className="field-label" htmlFor="servings">{t('hero.servings')}</label>
                                <div className="serving-counter">
                                    <button type="button" aria-label={t('hero.fewer')} onClick={() => setServings((value) => Math.max(1, value - 1))}>−</button>
                                    <input id="servings" type="number" name="servings" min="1" max="100" required value={servings} onChange={(event) => setServings(Math.max(1, Math.min(100, Number(event.target.value) || 1)))} />
                                    <button type="button" aria-label={t('hero.more')} onClick={() => setServings((value) => Math.min(100, value + 1))}>+</button>
                                </div>
                            </div>
                            <button className="button button-primary" type="submit" disabled={submitting || loading}>{submitting ? t('hero.preparing') : t('hero.submit')}</button>
                        </div>
                        {!user && !loading && <p className="smart-limit">{t('hero.login')}</p>}
                    </form>
                </div>
                <a className="button button-secondary" href="/browse">{t('home.browse')}</a>
            </div>
            <div className="market-hero-image">
                <img src="/images/home/store-selection.jpg" alt="Milk, rice, chicken and groceries beside a basket" width="1536" height="1024" fetchPriority="high" />
                <div className="dish-preview"><small>{t('hero.example')}</small><strong>Mansaf</strong><span>{t('hero.exampleItems')}</span></div>
            </div>
        </div>
    </section>;
}
