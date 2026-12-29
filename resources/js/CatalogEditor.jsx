import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { draftTranslation } from './api/catalogApi';

export default function CatalogEditor({ mount }) {
    const { t } = useTranslation();
    const type = mount.dataset.type;
    const product = type === 'product';
    const field = product ? 'detail' : 'description';
    const [rows, setRows] = useState(() => JSON.parse(mount.dataset.rows));
    const [busy, setBusy] = useState('');
    const [error, setError] = useState(false);
    function edit(locale, key, value) {
        setRows(old => ({...old, [locale]: {...old[locale], [key]: value}}));
    }
    async function generate(target) {
        const source = rows[target === 'ar' ? 'en' : 'ar'];
        const form = new FormData(mount.closest('form'));
        setBusy(target);
        setError(false);
        try {
            const draft = await draftTranslation({
                target, type, name: source?.name || form.get('name'),
                detail: source?.name ? source[field] : form.get(field),
            });
            setRows(old => ({...old, [target]: {name: draft.name, [field]: draft.detail || ''}}));
        } catch { setError(true); }
        finally { setBusy(''); }
    }
    return <section className="form-stack">
        <h3>{t('catalog.title')}</h3>
        {['en','ar'].map(locale => {
            const row = rows[locale] || {};
            return <fieldset key={locale} className="form-stack">
                <legend>{t('catalog.'+locale)} {!row.name && t('catalog.missing')}</legend>
                {['name',field].map(key => {
                    const Control = key === 'name' ? 'input' : 'textarea';
                    return <label key={key} className="field-label">{t(key === 'name' ? 'catalog.name' : 'catalog.detail')}
                        <Control className={key === 'name' ? 'input' : 'textarea'} dir="auto" lang={locale}
                            name={'translations['+locale+']['+key+']'} readOnly={!!busy}
                            maxLength={key === 'name' ? (product ? 180 : 80) : (product ? 5000 : 500)}
                            value={row[key] || ''} onChange={e=>edit(locale,key,e.target.value)}/>
                    </label>;
                })}
                {!row.name && !row[field] && <button type="button" className="button button-secondary" disabled={!!busy} onClick={()=>generate(locale)}>
                    {t(busy === locale ? 'dialogs.processing' : 'catalog.generate'+locale)}
                </button>}
                {row.name && <article dir="auto"><strong>{row.name}</strong><p>{row[field]}</p></article>}
            </fieldset>;
        })}
        {error && <p role="alert" className="field-error">{t('catalog.error')}</p>}
    </section>;
}
