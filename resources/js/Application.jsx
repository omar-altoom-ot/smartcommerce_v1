import { useEffect, useState } from 'react';
import { BrowserRouter, Route, Routes } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { getHome } from './api/catalogApi';
import HeroSection from './components/storefront/LandingHero';
import AiPage from './components/storefront/AiPage';
import { useLanguage } from './context/LanguageContext';

function ProductCard({ product, language }) {
    const price = new Intl.NumberFormat(language === 'ar' ? 'ar-JO' : 'en-JO', { style: 'currency', currency: 'JOD' }).format(Number(product.price));
    return <a className="product-card home-product-card" href={`/product/${product.id}`}>
        <img src={product.image_url} alt="" loading="lazy" />
        <div className="product-card-body"><strong className="home-product-name" dir="auto">{product.name}</strong><span className="home-product-description" dir="auto">{product.detail}</span><strong className="home-product-price">{price}</strong></div>
    </a>;
}

function Home({ mount }) {
    const { t } = useTranslation();
    const { language } = useLanguage();
    const [data, setData] = useState(null);
    const [error, setError] = useState(false);
    const [retry, setRetry] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        setError(false);
        getHome(controller.signal).then(setData).catch((reason) => { if (reason.code !== 'ERR_CANCELED') setError(true); });
        return () => controller.abort();
    }, [language, retry]);

    useEffect(() => {
        if (data && window.location.hash === '#categories') {
            requestAnimationFrame(() => document.getElementById('categories')?.scrollIntoView());
        }
    }, [data]);

    return <>
        <HeroSection />
        <section className="container dish-steps" aria-labelledby="steps-title"><h2 id="steps-title">{t('home.how')}</h2><ol><li>{t('home.step1')}</li><li>{t('home.step2')}</li><li>{t('home.step3')}</li></ol></section>
        <section id="categories" className="home-section" aria-labelledby="category-title"><div className="container"><div className="home-heading"><h2 id="category-title">{t('home.categories')}</h2></div>
            {error ? <div role="alert">{t('home.error')} <button type="button" onClick={() => setRetry((value) => value + 1)}>{t('home.retry')}</button></div>
                : !data ? <p role="status">{t('home.loading')}</p>
                : data.categories.length ? <div className="market-categories">{data.categories.map((category) => <a className="market-category" href={`/category/${category.slug}`} key={category.id}>
                    <span className="market-category-image"><img src={category.image_url} alt="" loading="lazy" /></span><span className="market-category-name" dir="auto">{category.name}</span><span className="market-category-count">{t('home.productCount', { count: category.active_products_count })}</span>
                </a>)}</div> : <p>{t('home.emptyCategories')}</p>}
        </div></section>
        {data && <><section className="home-section market-featured" aria-labelledby="featured-title"><div className="container"><div className="home-heading"><h2 id="featured-title">{t('home.featured')}</h2><a className="market-section-link" href="/browse">{t('home.allProducts')}</a></div>
            {data.featured.length ? <div className="product-grid">{data.featured.map((product) => <ProductCard key={product.id} product={product} language={language} />)}</div> : <p>{t('home.emptyProducts')}</p>}
        </div></section><section className="home-section" aria-labelledby="arrivals-title"><div className="container"><div className="home-heading"><h2 id="arrivals-title">{t('home.arrivals')}</h2></div><div className="product-grid">{data.new_arrivals.map((product) => <ProductCard key={product.id} product={product} language={language} />)}</div></div></section></>}
    </>;
}

export default function Application({ mount }) {
    return <BrowserRouter><Routes><Route path="/" element={<Home mount={mount} />} /><Route path="/ai-shop" element={<AiPage mount={mount} />} /></Routes></BrowserRouter>;
}
