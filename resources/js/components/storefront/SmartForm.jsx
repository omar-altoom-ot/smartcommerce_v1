import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../../context/AuthContext';
import Icon from '../common/Icon';

const draftKey = 'smartcommerce-ai-draft';

export default function SmartForm({ mount, selectedDish }) {
    const { t } = useTranslation();
    const { user, loading } = useAuth();
    const [prompt, setPrompt] = useState(mount.dataset.prompt || new URLSearchParams(location.search).get('prompt') || '');
    const [mode, setMode] = useState(/[,،]/.test(mount.dataset.prompt || new URLSearchParams(location.search).get('prompt') || '') ? 'items' : 'recipe');
    const [servings, setServings] = useState(4);
    const [submitting, setSubmitting] = useState(false);

    useEffect(() => {
        try {
            const draft = JSON.parse(sessionStorage.getItem(draftKey));
            if (draft && (draft.restoreUrl === location.pathname + location.search || (!draft.restoreUrl && !mount.dataset.prompt && !location.search))) {
                setPrompt(draft.prompt || '');
                setMode(draft.mode === 'items' ? 'items' : 'recipe');
                setServings(Math.max(1, Math.min(100, Number(draft.servings) || 4)));
                if (draft.restoreUrl) sessionStorage.removeItem(draftKey);
            }
        } catch { /* An unavailable draft must not block the form. */ }
        const reset = () => setSubmitting(false);
        window.addEventListener('pageshow', reset);
        return () => window.removeEventListener('pageshow', reset);
    }, [mount]);

    useEffect(() => {
        const remember = () => {
            try { sessionStorage.setItem(draftKey, JSON.stringify({ prompt, mode, servings, restoreUrl: location.pathname + location.search })); } catch {}
        };
        window.addEventListener('smartcommerce:before-language-reload', remember);
        return () => window.removeEventListener('smartcommerce:before-language-reload', remember);
    }, [prompt, mode, servings]);

    useEffect(() => {
        if (selectedDish) {
            setPrompt(selectedDish.name);
            setMode('recipe');
            document.getElementById('smart-prompt')?.focus({ preventScroll: true });
        }
    }, [selectedDish]);

    function submit(event) {
        if (submitting || loading) { event.preventDefault(); return; }
        if (!user) {
            event.preventDefault();
            try { sessionStorage.setItem(draftKey, JSON.stringify({ prompt, mode, servings })); } catch {}
            window.location.assign('/login?from=assistant');
            return;
        }
        try { sessionStorage.removeItem(draftKey); } catch {}
        setSubmitting(true);
    }

    return <div className="market-smart-form ai-full-form" id="smart-list">
        <div className="ai-mode-options" role="group" aria-label={t('ai.chooseMode')}>
            {['recipe', 'items'].map(value => <button key={value} type="button" className={`ai-mode-card ${mode === value ? 'is-active' : ''}`} aria-pressed={mode === value} onClick={() => setMode(value)}>
                <strong>{t(`ai.${value}Title`)}</strong><span>{t(`ai.${value}Description`)}</span>
            </button>)}
        </div>
        {mount.dataset.question && <p className="smart-question" role="status">{mount.dataset.question}</p>}
        {mount.dataset.error && <p className="field-error" role="alert">{mount.dataset.error}</p>}
        <form method="post" action="/smart-list" className="smart-form" onSubmit={submit} aria-busy={submitting}>
            <input type="hidden" name="_token" value={mount.dataset.csrf} />
            <label className="field-label" htmlFor="smart-prompt">{t('hero.describe')}</label>
            <textarea className="textarea smart-textarea" id="smart-prompt" name="prompt" rows="4" maxLength="1000" required placeholder={t(`ai.${mode}Placeholder`)} value={prompt} onChange={event => setPrompt(event.target.value)} aria-describedby="ai-input-hint" />
            <p id="ai-input-hint" className="ai-input-hint">{t(`ai.${mode}Hint`)}</p>
            <button className="text-button ai-example" type="button" onClick={() => setPrompt(t(`ai.${mode}Example`))}>{t('ai.tryExample')}: {t(`ai.${mode}Example`)}</button>
            <div className="smart-form-footer">
                {mode === 'recipe' ? <div><label className="field-label" htmlFor="servings">{t('hero.servings')}</label>
                    <div className="serving-counter">
                        <button type="button" aria-label={t('hero.fewer')} onClick={() => setServings(value => Math.max(1, value - 1))}><Icon name="minus" size={16} /></button>
                        <input id="servings" type="number" name="servings" min="1" max="100" required value={servings} onChange={event => setServings(event.target.value)} />
                        <button type="button" aria-label={t('hero.more')} onClick={() => setServings(value => Math.min(100, Number(value) + 1))}><Icon name="plus" size={16} /></button>
                    </div>
                </div> : <p className="ai-input-hint">{t('ai.itemsQuantity')}</p>}
                <button className="button button-primary" type="submit" disabled={submitting || loading}>{submitting ? t('hero.preparing') : t('hero.submit')}</button>
            </div>
            {user?.role === 'customer' && <p className="smart-limit">{t('hero.limit')}</p>}
            {!user && !loading && <p className="smart-limit">{t('hero.login')}</p>}
        </form>
    </div>;
}
