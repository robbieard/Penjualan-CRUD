(function () {
    const slider = document.querySelector('[data-product-slider]');
    const prevBtn = document.querySelector('[data-slider-prev]');
    const nextBtn = document.querySelector('[data-slider-next]');

    if (!slider || !prevBtn || !nextBtn) return;

    function getSlideWidth() {
        const slide = slider.querySelector('.product-slide');
        if (!slide) return 320;
        const style = window.getComputedStyle(slide);
        const marginRight = parseFloat(style.marginRight || '0');
        const marginLeft = parseFloat(style.marginLeft || '0');
        return slide.getBoundingClientRect().width + marginLeft + marginRight;
    }

    function scrollBySlides(direction) {
        const w = getSlideWidth();
        slider.scrollBy({ left: direction * w, behavior: 'smooth' });
    }

    prevBtn.addEventListener('click', function () {
        scrollBySlides(-1);
    });

    nextBtn.addEventListener('click', function () {
        scrollBySlides(1);
    });

    // Optional: wheel to scroll horizontally when hovering slider
    slider.addEventListener('wheel', function (e) {
        if (!e.shiftKey) return;
        if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
            e.preventDefault();
            slider.scrollBy({ left: e.deltaY, behavior: 'smooth' });
        }
    }, { passive: false });
})();
