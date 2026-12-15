document.addEventListener('DOMContentLoaded', () => {
    const homepage = document.querySelector('.fieldflow-homepage');

    if (!homepage) {
        return;
    }

    const revealElements = homepage.querySelectorAll(
        '.fieldflow-section-heading, ' +
        '.fieldflow-why-card, ' +
        '.fieldflow-home-service-card, ' +
        '.fieldflow-steps article, ' +
        '.fieldflow-testimonial-card, ' +
        '.fieldflow-home-cta'
    );

    const revealAll = () => {
        revealElements.forEach(element => {
            element.classList.add('ff-is-visible');
        });
    };

    const reduceMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    ).matches;

    if (reduceMotion || !('IntersectionObserver' in window)) {
        revealAll();
        return;
    }

    homepage.classList.add('ff-motion-ready');

    const observer = new IntersectionObserver((entries, currentObserver) => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) {
                return;
            }

            entry.target.classList.add('ff-is-visible');
            currentObserver.unobserve(entry.target);
        });
    }, {
        threshold: 0.05,
        rootMargin: '0px 0px 0px 0px'
    });

    revealElements.forEach((element, index) => {
        element.style.setProperty(
            '--ff-reveal-delay',
            `${(index % 3) * 120}ms`
        );

        observer.observe(element);
    });

    // Safety fallback: never leave content permanently hidden.
    window.setTimeout(revealAll, 2500);
});
