import Alpine from 'alpinejs';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

window.Alpine = Alpine;
Alpine.start();

const motion = gsap.matchMedia();

motion.add('(prefers-reduced-motion: no-preference)', () => {
    gsap.registerPlugin(ScrollTrigger);

    const heroItems = document.querySelectorAll('[data-hero-item]');
    if (heroItems.length) {
        gsap.from(heroItems, {
            y: 18,
            autoAlpha: 0,
            duration: 0.8,
            stagger: 0.08,
            ease: 'power2.out',
        });
    }

    const reveals = document.querySelectorAll('[data-reveal]');
    if (reveals.length) {
        gsap.set(reveals, { autoAlpha: 0, y: 16 });
        ScrollTrigger.batch(reveals, {
            start: 'top 88%',
            once: true,
            onEnter: (elements) => {
                gsap.to(elements, {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.7,
                    stagger: 0.06,
                    ease: 'power2.out',
                    overwrite: 'auto',
                });
            },
        });
    }
});

document.querySelectorAll('[data-hero-video]').forEach((video) => {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce || video.dataset.autoplay !== 'true') {
        video.removeAttribute('autoplay');
        video.pause();
        return;
    }
    video.muted = true;
    video.play().catch(() => {});
});

async function initSwipers() {
    const nodes = document.querySelectorAll('[data-hero-swiper]');
    if (! nodes.length) {
        return;
    }
    const [{ default: Swiper }, modules] = await Promise.all([
        import('swiper'),
        import('swiper/modules'),
    ]);
    await import('swiper/css');
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    nodes.forEach((node) => {
        const autoplay = ! reduce && node.dataset.autoplay === 'true';
        new Swiper(node, {
            modules: [modules.Navigation, modules.Pagination, modules.Autoplay, modules.A11y],
            speed: reduce ? 0 : 700,
            loop: node.querySelectorAll('.swiper-slide').length > 1,
            autoplay: autoplay ? { delay: Number(node.dataset.delay || 6000), disableOnInteraction: false } : false,
            pagination: { el: node.querySelector('.swiper-pagination'), clickable: true },
            navigation: {
                nextEl: node.querySelector('.swiper-button-next'),
                prevEl: node.querySelector('.swiper-button-prev'),
            },
            a11y: { enabled: true },
        });
    });
}

initSwipers();
