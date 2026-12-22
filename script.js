/* ==========================================================
   Sundarban Explorer – script.js
   ========================================================== */
document.addEventListener('DOMContentLoaded', () => {
    const $  = (s, el = document) => el.querySelector(s);
    const $$ = (s, el = document) => [...el.querySelectorAll(s)];

    /* ---------- Sticky header & back-to-top ---------- */
    const header = $('#header');
    const toTop = $('#toTop');
    const onScroll = () => {
        const y = window.scrollY;
        header.classList.toggle('scrolled', y > 60);
        toTop.classList.toggle('show', y > 600);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    toTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

    /* ---------- Mobile navigation ---------- */
    const navToggle = $('#navToggle');
    const nav = $('#nav');
    const closeNav = () => {
        nav.classList.remove('open');
        navToggle.classList.remove('open');
        navToggle.setAttribute('aria-expanded', 'false');
    };
    navToggle.addEventListener('click', () => {
        const open = nav.classList.toggle('open');
        navToggle.classList.toggle('open', open);
        navToggle.setAttribute('aria-expanded', String(open));
    });
    $$('a', nav).forEach(a => a.addEventListener('click', closeNav));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeNav(); });

    /* ---------- Active nav link on scroll ---------- */
    const sections = $$('section[id]');
    const navLinks = $$('.nav a:not(.btn)');
    const sectionObserver = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                navLinks.forEach(l => l.classList.toggle('active', l.getAttribute('href') === '#' + entry.target.id));
            }
        });
    }, { rootMargin: '-45% 0px -50% 0px' });
    sections.forEach(s => sectionObserver.observe(s));

    /* ---------- Scroll reveal ---------- */
    const revealObserver = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                revealObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15 });
    $$('.reveal').forEach((el, i) => {
        el.style.transitionDelay = `${(i % 3) * 0.1}s`;
        revealObserver.observe(el);
    });

    /* ---------- Animated counters ---------- */
    const counterObserver = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            const el = entry.target;
            const target = +el.dataset.target;
            const duration = 1800;
            const start = performance.now();
            const tick = now => {
                const p = Math.min((now - start) / duration, 1);
                const eased = 1 - Math.pow(1 - p, 3);
                el.textContent = Math.floor(eased * target).toLocaleString('en-IN');
                if (p < 1) requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
            counterObserver.unobserve(el);
        });
    }, { threshold: 0.6 });
    $$('.counter').forEach(c => counterObserver.observe(c));

    /* ---------- Package filter ---------- */
    const filters = $$('.filter');
    const packages = $$('.package');
    filters.forEach(btn => btn.addEventListener('click', () => {
        filters.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const f = btn.dataset.filter;
        packages.forEach(p => p.classList.toggle('hide', f !== 'all' && p.dataset.type !== f));
    }));

    /* ---------- "Book this tour" pre-selects the package ---------- */
    const pkgSelect = $('#package');
    $$('.book-btn').forEach(btn => btn.addEventListener('click', () => {
        pkgSelect.value = btn.dataset.package;
        updateEstimate();
    }));

    /* ---------- Gallery lightbox ---------- */
    const lightbox = $('#lightbox');
    const lbImg = $('img', lightbox);
    const items = $$('.gallery-item');
    let current = 0;
    const showImage = i => {
        current = (i + items.length) % items.length;
        lbImg.src = items[current].dataset.full;
    };
    const openLightbox = i => {
        showImage(i);
        lightbox.classList.add('open');
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    };
    const closeLightbox = () => {
        lightbox.classList.remove('open');
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };
    items.forEach((item, i) => item.addEventListener('click', () => openLightbox(i)));
    $('.lb-close', lightbox).addEventListener('click', closeLightbox);
    $('.lb-prev', lightbox).addEventListener('click', () => showImage(current - 1));
    $('.lb-next', lightbox).addEventListener('click', () => showImage(current + 1));
    lightbox.addEventListener('click', e => { if (e.target === lightbox) closeLightbox(); });
    document.addEventListener('keydown', e => {
        if (!lightbox.classList.contains('open')) return;
        if (e.key === 'Escape') closeLightbox();
        if (e.key === 'ArrowLeft') showImage(current - 1);
        if (e.key === 'ArrowRight') showImage(current + 1);
    });

    /* ---------- Testimonial slider ---------- */
    const slides = $$('.slide');
    const dots = $$('.dot');
    let slideIndex = 0;
    let timer;
    const goTo = i => {
        slideIndex = (i + slides.length) % slides.length;
        slides.forEach((s, n) => s.classList.toggle('active', n === slideIndex));
        dots.forEach((d, n) => d.classList.toggle('active', n === slideIndex));
    };
    const autoPlay = () => { clearInterval(timer); timer = setInterval(() => goTo(slideIndex + 1), 6000); };
    dots.forEach(d => d.addEventListener('click', () => { goTo(+d.dataset.index); autoPlay(); }));
    autoPlay();

    /* ---------- Booking form: price estimate + validation ---------- */
    const form = $('#bookingForm');
    const guests = $('#guests');
    const estimate = $('#estimate');

    function updateEstimate() {
        const opt = pkgSelect.selectedOptions[0];
        const price = opt ? +opt.dataset.price || 0 : 0;
        const n = Math.max(0, parseInt(guests.value, 10) || 0);
        estimate.textContent = price && n
            ? `Estimated total: ₹${(price * n).toLocaleString('en-IN')} for ${n} guest${n > 1 ? 's' : ''}`
            : '';
    }
    pkgSelect.addEventListener('change', updateEstimate);
    guests.addEventListener('input', updateEstimate);
    updateEstimate();

    const rules = {
        name:    v => v.trim().length > 1 || 'Please enter your name.',
        email:   v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || 'Please enter a valid email.',
        phone:   v => /^[0-9+\-\s]{8,15}$/.test(v) || 'Please enter a valid phone number.',
        package: v => v !== '' || 'Please choose a package.',
        date:    v => (v && new Date(v) >= new Date(new Date().toDateString())) || 'Please choose a future date.',
        guests:  v => (+v >= 1 && +v <= 30) || 'Guests must be between 1 and 30.',
    };

    const validateField = input => {
        const rule = rules[input.name];
        if (!rule) return true;
        const result = rule(input.value);
        const field = input.closest('.field');
        const msg = $('.error-msg', field);
        const ok = result === true;
        field.classList.toggle('invalid', !ok);
        msg.textContent = ok ? '' : result;
        return ok;
    };

    Object.keys(rules).forEach(name => {
        const input = form.elements[name];
        input.addEventListener('blur', () => validateField(input));
        input.addEventListener('input', () => {
            if (input.closest('.field').classList.contains('invalid')) validateField(input);
        });
    });

    form.addEventListener('submit', e => {
        const allValid = Object.keys(rules).map(n => validateField(form.elements[n])).every(Boolean);
        if (!allValid) {
            e.preventDefault();
            $('.field.invalid input, .field.invalid select', form)?.focus();
        } else {
            const btn = $('button[type="submit"]', form);
            btn.disabled = true;
            btn.textContent = 'Sending…';
        }
    });

    // Scroll to the form after a server-side submit
    if ($('.alert', form)) form.scrollIntoView({ behavior: 'smooth', block: 'center' });
});

/* ==========================================================
   Premium enhancements
   ========================================================== */
window.addEventListener('load', () => {
    setTimeout(() => document.getElementById('preloader')?.classList.add('done'), 300);
});

document.addEventListener('DOMContentLoaded', () => {
    /* Scroll progress bar */
    const bar = document.getElementById('progressBar');
    const setProgress = () => {
        const h = document.documentElement.scrollHeight - innerHeight;
        bar.style.width = (h > 0 ? (scrollY / h) * 100 : 0) + '%';
    };
    addEventListener('scroll', setProgress, { passive: true });
    setProgress();

    /* FAQ accordion */
    document.querySelectorAll('.faq-q').forEach(q => q.addEventListener('click', () => {
        const open = q.getAttribute('aria-expanded') === 'true';
        document.querySelectorAll('.faq-q').forEach(o => {
            o.setAttribute('aria-expanded', 'false');
            o.nextElementSibling.style.maxHeight = null;
        });
        if (!open) {
            q.setAttribute('aria-expanded', 'true');
            q.nextElementSibling.style.maxHeight = q.nextElementSibling.scrollHeight + 'px';
        }
    }));

    /* Hero quick-book bar fills the main booking form */
    const qb = document.getElementById('quickBook');
    qb?.addEventListener('submit', e => {
        e.preventDefault();
        const f = document.getElementById('bookingForm');
        f.elements.package.value = qb.querySelector('#qbPackage').value;
        f.elements.date.value = qb.querySelector('#qbDate').value;
        f.elements.guests.value = qb.querySelector('#qbGuests').value;
        f.elements.package.dispatchEvent(new Event('change'));
        document.getElementById('booking').scrollIntoView({ behavior: 'smooth' });
        setTimeout(() => f.elements.name.focus({ preventScroll: true }), 700);
    });

    /* Subtle parallax on the hero */
    const heroMedia = document.querySelector('.hero-video');
    if (heroMedia && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        addEventListener('scroll', () => {
            if (scrollY < innerHeight) heroMedia.style.transform = `translateY(${scrollY * 0.3}px) scale(1.05)`;
        }, { passive: true });
    }
});
