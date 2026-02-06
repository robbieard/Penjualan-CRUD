// Smooth scrolling untuk navigation links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Contact form handling
const contactForm = document.querySelector('.contact-form');
if (contactForm) {
    contactForm.addEventListener('submit', function(e) {
        e.preventDefault();
        alert('Terima kasih! Pesan Anda telah dikirim. Kami akan segera menghubungi Anda.');
        this.reset();
    });
}

// Header background on scroll
window.addEventListener('scroll', function() {
    const header = document.querySelector('.header');
    if (!header) return;
    if (window.scrollY > 100) {
        header.style.background = 'rgba(255, 255, 255, 0.98)';
    } else {
        header.style.background = 'rgba(255, 255, 255, 0.95)';
    }
});

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-carousel]')?.forEach((carousel) => {
        const track = carousel.querySelector('[data-carousel-track]');
        const slides = Array.from(carousel.querySelectorAll('[data-carousel-slide]'));
        const prevBtn = carousel.querySelector('[data-carousel-prev]');
        const nextBtn = carousel.querySelector('[data-carousel-next]');
        const dotsWrap = carousel.querySelector('[data-carousel-dots]');

        if (!track || slides.length === 0) return;

        let index = 0;
        let timer = null;
        let isPaused = false;

        const setIndex = (nextIndex) => {
            index = (nextIndex + slides.length) % slides.length;
            track.style.transform = `translate3d(-${index * 100}%, 0, 0)`;
            if (dotsWrap) {
                dotsWrap.querySelectorAll('button').forEach((btn, i) => {
                    if (i === index) btn.setAttribute('aria-current', 'true');
                    else btn.removeAttribute('aria-current');
                });
            }
        };

        if (dotsWrap) {
            dotsWrap.innerHTML = '';
            slides.forEach((_, i) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.setAttribute('aria-label', `Slide ${i + 1}`);
                b.addEventListener('click', () => {
                    setIndex(i);
                });
                dotsWrap.appendChild(b);
            });
        }

        const start = () => {
            if (timer) return;
            timer = window.setInterval(() => {
                if (isPaused) return;
                setIndex(index + 1);
            }, 4500);
        };

        const stop = () => {
            if (!timer) return;
            window.clearInterval(timer);
            timer = null;
        };

        prevBtn?.addEventListener('click', () => setIndex(index - 1));
        nextBtn?.addEventListener('click', () => setIndex(index + 1));

        carousel.addEventListener('mouseenter', () => {
            isPaused = true;
        });
        carousel.addEventListener('mouseleave', () => {
            isPaused = false;
        });

        carousel.addEventListener('focusin', () => {
            isPaused = true;
        });
        carousel.addEventListener('focusout', () => {
            isPaused = false;
        });

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) stop();
            else start();
        });

        track.style.transform = 'translate3d(0,0,0)';
        setIndex(0);
        start();
    });

    const modal = document.getElementById('productDetailModal');
    if (modal) {
        const closeBtn = modal.querySelector('[data-product-modal-close]');
        const nameEl = document.getElementById('productModalName');
        const priceEl = document.getElementById('productModalPrice');
        const stockEl = document.getElementById('productModalStock');
        const catEl = document.getElementById('productModalCategory');
        const descEl = document.getElementById('productModalDesc');
        const imgEl = document.getElementById('productModalImage');
        const actionEl = document.getElementById('productModalAction');

        const open = (card) => {
            const name = card.getAttribute('data-product-name') || '';
            const price = card.getAttribute('data-product-price') || '';
            const originalPrice = card.getAttribute('data-product-original-price') || '';
            const stock = card.getAttribute('data-product-stock') || '';
            const category = card.getAttribute('data-product-category') || '';
            const subcategory = card.getAttribute('data-product-subcategory') || '';
            const image = card.getAttribute('data-product-image') || '';
            const description = card.getAttribute('data-product-description') || '';
            const canBuy = (card.getAttribute('data-product-can-buy') || '0') === '1';
            const id = card.getAttribute('data-product-id') || '';

            if (nameEl) nameEl.textContent = name;
            if (priceEl) {
                if (originalPrice) {
                    priceEl.innerHTML = `<span class="price-current">${price}</span> <span class="price-original">${originalPrice}</span>`;
                } else {
                    priceEl.textContent = price;
                }
            }
            if (stockEl) stockEl.textContent = `Stok: ${stock}`;
            if (catEl) {
                const c = [category, subcategory].filter(Boolean).join(' • ');
                catEl.textContent = c;
            }
            if (descEl) descEl.textContent = description;
            if (imgEl) {
                imgEl.src = image;
                imgEl.alt = name;
            }

            if (actionEl) {
                actionEl.innerHTML = '';
                if (canBuy) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'add_to_cart.php';
                    form.className = 'add-to-cart-form';
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'product_id';
                    hidden.value = id;
                    form.appendChild(hidden);

                    const qtyWrap = document.createElement('div');
                    qtyWrap.className = 'quantity-selector';
                    const label = document.createElement('label');
                    label.textContent = 'Jumlah:';
                    const input = document.createElement('input');
                    input.type = 'number';
                    input.name = 'quantity';
                    input.value = '1';
                    input.min = '1';
                    input.max = String(stock || 1);
                    input.required = true;
                    qtyWrap.appendChild(label);
                    qtyWrap.appendChild(input);
                    form.appendChild(qtyWrap);

                    const btn = document.createElement('button');
                    btn.type = 'submit';
                    btn.className = 'btn btn-primary btn-block';
                    btn.textContent = '+ Keranjang';
                    form.appendChild(btn);
                    actionEl.appendChild(form);
                } else {
                    const a = document.createElement('a');
                    a.href = 'login.php';
                    a.className = 'btn btn-primary btn-block';
                    a.textContent = 'Login untuk beli';
                    actionEl.appendChild(a);
                }
            }

            modal.style.display = 'block';
            modal.setAttribute('aria-hidden', 'false');
        };

        const close = () => {
            modal.style.display = 'none';
            modal.setAttribute('aria-hidden', 'true');
        };

        document.querySelectorAll('[data-product-modal-open]')?.forEach((card) => {
            const shouldIgnore = (target) => {
                if (!target) return false;
                return Boolean(target.closest('a, button, input, label, select, textarea, form, [data-product-form]'));
            };

            card.addEventListener('click', (e) => {
                if (shouldIgnore(e.target)) return;
                open(card);
            });

            card.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    open(card);
                }
            });
        });

        closeBtn?.addEventListener('click', close);

        modal.addEventListener('click', (e) => {
            if (e.target === modal) close();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.style.display === 'block') close();
        });
    }
});