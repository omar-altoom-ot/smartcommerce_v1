(() => {
    const home = document.querySelector('.home-page');
    if (!home) return;

    const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
    const groceries = [...home.querySelectorAll('.flying-grocery')];
    let ticking = false;

    // Scroll work is grouped into a single animation frame and only changes transforms.
    const moveGroceries = () => {
        ticking = false;
        if (motionPreference.matches) return;
        const scroll = window.scrollY;
        groceries.forEach((grocery, index) => {
            const direction = index % 2 === 0 ? 1 : -1;
            const speed = .08 + index * .018;
            const travel = Math.sin(scroll * .0015 + index * 1.7);
            grocery.style.setProperty('--fly-x', `${Math.round(travel * 16 * direction)}px`);
            grocery.style.setProperty('--fly-y', `${Math.round(Math.sin(scroll * .001 * (1 + speed) + index) * 42)}px`);
            grocery.style.setProperty('--fly-rotate', `${Math.round(travel * 22 * direction)}deg`);
        });
    };
    const queueMotion = () => {
        if (!ticking && !motionPreference.matches) {
            ticking = true;
            requestAnimationFrame(moveGroceries);
        }
    };
    if (groceries.length) {
        window.addEventListener('scroll', queueMotion, { passive: true });
        queueMotion();
    }

    // Content remains visible if JavaScript or IntersectionObserver is unavailable.
    if ('IntersectionObserver' in window && !motionPreference.matches) {
        const targets = home.querySelectorAll('.home-heading-copy, .market-hero-copy, .market-hero-image, .market-smart-copy, .market-category, .market-featured .product-card, .market-arrivals-intro, .market-arrival, .market-closing-inner');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: .08, rootMargin: '0px 0px 40px 0px' });
        targets.forEach((target, index) => {
            target.style.setProperty('--reveal-delay', `${Math.min(index % 4 * 65, 195)}ms`);
            target.classList.add('market-reveal');
            observer.observe(target);
        });
    }
})();
