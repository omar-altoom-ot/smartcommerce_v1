import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import SmartForm from './SmartForm';

const dishes = ['mansaf', 'maqluba', 'musakhan', 'molokhia'];

export default function AiPage({ mount }) {
    const { t } = useTranslation();
    const [selectedDish, setSelectedDish] = useState(null);
    return <div className="container ai-page">
        <header className="page-head ai-page-heading"><span className="eyebrow">{t('ai.eyebrow')}</span><h1>{t('ai.title')}</h1><p>{t('hero.intro')}</p></header>
        <div className="ai-workspace"><SmartForm mount={mount} selectedDish={selectedDish} />
            <aside className="panel ai-guide"><h2>{t('home.how')}</h2><ol><li>{t('home.step1')}</li><li>{t('home.step2')}</li><li>{t('home.step3')}</li></ol><p>{t('ai.reviewHint')}</p><a className="text-link" href="/history">{t('ai.history')}</a></aside>
        </div>
        <section id="dishes" className="home-section" aria-labelledby="dishes-title"><div className="home-heading"><h2 id="dishes-title">{t('home.dishes')}</h2><p>{t('ai.dishHint')}</p></div>
            <div className="dish-grid">{dishes.map(dish => <button type="button" className="dish-card" key={dish} onClick={() => { setSelectedDish({ name: t(`ai.dishes.${dish}`) }); document.getElementById('smart-list')?.scrollIntoView({ block: 'start' }); }}>
                <img src={`/images/home/${dish}.jpg`} alt="" loading="lazy" /><strong>{t(`ai.dishes.${dish}`)}</strong>
            </button>)}</div>
        </section>
    </div>;
}
