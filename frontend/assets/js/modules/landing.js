/**
 * Interações da landing page do BlueBox.
 *
 * Tudo é opcional: sem JavaScript a página continua legível, os links
 * funcionam e o FAQ mostra o primeiro item aberto.
 */

const header = document.querySelector('[data-landing-header]');
const nav = document.querySelector('[data-nav]');
const navToggle = document.querySelector('[data-nav-toggle]');
const toast = document.querySelector('[data-toast]');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const desktopNav = window.matchMedia('(min-width: 981px)');

/* -------------------------------------------------------------------------
   Header fixo
   ------------------------------------------------------------------------- */

if (header) {
    const syncHeader = () => {
        header.classList.toggle('is-scrolled', window.scrollY > 8);
    };

    syncHeader();
    window.addEventListener('scroll', syncHeader, { passive: true });
}

/* -------------------------------------------------------------------------
   Menu mobile
   ------------------------------------------------------------------------- */

if (nav && navToggle) {
    const label = navToggle.querySelector('.sr-only');

    const setNav = (open) => {
        nav.classList.toggle('is-open', open);
        navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (label) {
            label.textContent = open ? 'Fechar menu' : 'Abrir menu';
        }
    };

    navToggle.addEventListener('click', () => {
        setNav(navToggle.getAttribute('aria-expanded') !== 'true');
    });

    nav.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            setNav(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && nav.classList.contains('is-open')) {
            setNav(false);
            navToggle.focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (!nav.classList.contains('is-open')) {
            return;
        }
        if (!nav.contains(event.target) && !navToggle.contains(event.target)) {
            setNav(false);
        }
    });

    const closeOnDesktop = (event) => {
        if (event.matches) {
            setNav(false);
        }
    };

    if (desktopNav.addEventListener) {
        desktopNav.addEventListener('change', closeOnDesktop);
    } else if (desktopNav.addListener) {
        desktopNav.addListener(closeOnDesktop);
    }
}

/* -------------------------------------------------------------------------
   Revelação suave das seções
   ------------------------------------------------------------------------- */

const revealItems = Array.from(document.querySelectorAll('[data-reveal]'));

const showItem = (element) => {
    element.classList.add('is-visible');
};

if (revealItems.length > 0) {
    const cards = Array.from(document.querySelectorAll('.lp-cards [data-reveal]'));
    cards.forEach((card, index) => {
        if (!card.style.getPropertyValue('--lp-delay')) {
            card.style.setProperty('--lp-delay', `${index % 3 * 70}ms`);
        }
    });

    if (reduceMotion.matches || !('IntersectionObserver' in window)) {
        revealItems.forEach(showItem);
    } else {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        showItem(entry.target);
                        observer.unobserve(entry.target);
                    }
                });
            },
            { rootMargin: '0px 0px -8% 0px', threshold: 0.12 }
        );

        revealItems.forEach((item) => observer.observe(item));
    }
}

/* -------------------------------------------------------------------------
   Contadores da faixa de números
   ------------------------------------------------------------------------- */

const formatNumber = (value, decimals) =>
    value.toLocaleString('pt-BR', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });

const counters = Array.from(document.querySelectorAll('[data-counter]'));

const runCounter = (element) => {
    if (element.dataset.counted === 'true') {
        return;
    }

    element.dataset.counted = 'true';

    const target = Number.parseFloat(element.dataset.target || '0');
    const prefix = element.dataset.prefix || '';
    const suffix = element.dataset.suffix || '';
    const decimals = Number.parseInt(element.dataset.decimals || '0', 10) || 0;

    if (!Number.isFinite(target)) {
        return;
    }

    if (reduceMotion.matches) {
        element.textContent = `${prefix}${formatNumber(target, decimals)}${suffix}`;
        return;
    }

    const duration = 1200;
    const start = performance.now();

    const tick = (now) => {
        const progress = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        element.textContent = `${prefix}${formatNumber(target * eased, decimals)}${suffix}`;

        if (progress < 1) {
            window.requestAnimationFrame(tick);
        } else {
            element.textContent = `${prefix}${formatNumber(target, decimals)}${suffix}`;
        }
    };

    window.requestAnimationFrame(tick);
};

if (counters.length > 0) {
    if (reduceMotion.matches || !('IntersectionObserver' in window)) {
        counters.forEach(runCounter);
    } else {
        const counterObserver = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        runCounter(entry.target);
                        counterObserver.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.45 }
        );

        counters.forEach((counter) => counterObserver.observe(counter));
    }
}

/* -------------------------------------------------------------------------
   FAQ (acordeão acessível, um item aberto por vez)
   ------------------------------------------------------------------------- */

const faqItems = Array.from(document.querySelectorAll('[data-faq-item]'));

const setFaqItem = (item, open) => {
    const trigger = item.querySelector('[data-faq-trigger]');
    const panel = item.querySelector('[data-faq-panel]');

    item.classList.toggle('is-open', open);

    if (trigger) {
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (panel) {
        panel.setAttribute('aria-hidden', open ? 'false' : 'true');
    }
};

faqItems.forEach((item) => {
    const trigger = item.querySelector('[data-faq-trigger]');

    if (!trigger) {
        return;
    }

    if (!item.classList.contains('is-open')) {
        setFaqItem(item, false);
    }

    trigger.addEventListener('click', () => {
        const isOpen = item.classList.contains('is-open');

        faqItems.forEach((other) => {
            if (other !== item) {
                setFaqItem(other, false);
            }
        });

        setFaqItem(item, !isOpen);
    });
});

/* -------------------------------------------------------------------------
   Links marcados como "em breve"
   ------------------------------------------------------------------------- */

if (toast) {
    let toastTimer = 0;

    const showToast = (message) => {
        toast.textContent = message;
        toast.classList.add('is-visible');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => {
            toast.classList.remove('is-visible');
        }, 2800);
    };

    document.querySelectorAll('[data-soon]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            showToast('Esta página estará disponível em breve.');
        });
    });
}

/* -------------------------------------------------------------------------
   Rolagem suave respeitando a preferência de movimento
   ------------------------------------------------------------------------- */

if (!reduceMotion.matches) {
    document.documentElement.style.scrollBehavior = 'smooth';
}

document.documentElement.style.scrollPaddingTop = '92px';

window.__lpReady = true;
