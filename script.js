document.addEventListener('DOMContentLoaded', () => {
    // ── Header scroll effect ────────────────────────────────────────────
    const header = document.querySelector('header');
    const hero = document.querySelector('.hero-section');

    if (header && hero) {
        const observer = new IntersectionObserver(([entry]) => {
            header.style.background = entry.isIntersecting 
                ? "rgba(10, 10, 10, 0.92)" 
                : "rgba(10, 10, 10, 1.00)";
            header.style.backdropFilter = entry.isIntersecting 
                ? "blur(12px)" 
                : "blur(0px)";
            header.style.borderBottom = entry.isIntersecting 
                ? "1px solid rgba(255,255,255,0.08)" 
                : "none";
        }, { rootMargin: "-80px 0px 0px 0px" });

        observer.observe(hero);
    }

    // ── Mobile menu ─────────────────────────────────────────────────────
    const burger = document.querySelector('.burger');
    const navMenu = document.querySelector('.nav-links');
    const navItems = document.querySelectorAll('.nav-links li');
    const body = document.body;

    if (burger && navMenu) {
        burger.addEventListener('click', () => {
            navMenu.classList.toggle('nav-active');
            body.classList.toggle('menu-open');
            burger.classList.toggle('toggle');

            navItems.forEach((item, i) => {
                item.style.animation = navMenu.classList.contains('nav-active')
                    ? `navLinkFade 0.45s ease forwards ${0.1 + i * 0.07}s`
                    : '';
            });
        });

        navItems.forEach(item => {
            item.addEventListener('click', () => {
                if (navMenu.classList.contains('nav-active')) {
                    navMenu.classList.remove('nav-active');
                    body.classList.remove('menu-open');
                    burger.classList.remove('toggle');
                    navItems.forEach(el => el.style.animation = '');
                }
            });
        });
    }

    // ── Featured Slider Functionality ───────────────────────────────────
    const sliderTrack = document.getElementById('sliderTrack');
    const sliderDots = document.getElementById('sliderDots');
    const prevBtn = document.getElementById('prevSlide');
    const nextBtn = document.getElementById('nextSlide');

    if (sliderTrack && sliderDots) {
        const slides = document.querySelectorAll('.slider-slide');
        const totalSlides = slides.length;
        let currentSlide = 0;
        let slideInterval;

        slides.forEach((_, index) => {
            const dot = document.createElement('div');
            dot.classList.add('dot');
            if (index === 0) dot.classList.add('active');
            dot.addEventListener('click', () => goToSlide(index));
            sliderDots.appendChild(dot);
        });

        const dots = document.querySelectorAll('.dot');

        function updateSlider() {
            sliderTrack.style.transform = `translateX(-${currentSlide * 100}%)`;
            dots.forEach((dot, index) => {
                dot.classList.toggle('active', index === currentSlide);
            });
            slides.forEach((slide, index) => {
                slide.classList.toggle('active', index === currentSlide);
            });
        }

        function goToSlide(index) {
            currentSlide = index;
            if (currentSlide >= totalSlides) currentSlide = 0;
            if (currentSlide < 0) currentSlide = totalSlides - 1;
            updateSlider();
            resetInterval();
        }

        function nextSlide() {
            currentSlide = (currentSlide + 1) % totalSlides;
            updateSlider();
            resetInterval();
        }

        function prevSlide() {
            currentSlide = (currentSlide - 1 + totalSlides) % totalSlides;
            updateSlider();
            resetInterval();
        }

        function startInterval() {
            slideInterval = setInterval(nextSlide, 5000);
        }

        function resetInterval() {
            clearInterval(slideInterval);
            startInterval();
        }

        if (prevBtn) prevBtn.addEventListener('click', prevSlide);
        if (nextBtn) nextBtn.addEventListener('click', nextSlide);

        sliderTrack.addEventListener('mouseenter', () => clearInterval(slideInterval));
        sliderTrack.addEventListener('mouseleave', startInterval);

        let startX = 0;
        let endX = 0;

        sliderTrack.addEventListener('touchstart', (e) => {
            startX = e.touches[0].clientX;
            clearInterval(slideInterval);
        });

        sliderTrack.addEventListener('touchmove', (e) => {
            endX = e.touches[0].clientX;
        });

        sliderTrack.addEventListener('touchend', () => {
            const threshold = 50;
            if (startX - endX > threshold) {
                nextSlide();
            } else if (endX - startX > threshold) {
                prevSlide();
            }
            startInterval();
        });

        startInterval();
        updateSlider();
    }

    // ── Product grid hover effects ──────────────────────────────────────
    const productCards = document.querySelectorAll('.product-card');
    
    productCards.forEach(card => {
        const image = card.querySelector('.product-image');
        
        card.addEventListener('mouseenter', () => {
            if (image) {
                image.style.transform = 'scale(1.05)';
            }
        });
        
        card.addEventListener('mouseleave', () => {
            if (image) {
                image.style.transform = 'scale(1)';
            }
        });
    });

    // ── Smooth scroll for navigation links ──────────────────────────────
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;
            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                if (navMenu && navMenu.classList.contains('nav-active')) {
                    navMenu.classList.remove('nav-active');
                    body.classList.remove('menu-open');
                    burger.classList.remove('toggle');
                    navItems.forEach(el => el.style.animation = '');
                }
                window.scrollTo({
                    top: targetElement.offsetTop - 100,
                    behavior: 'smooth'
                });
            }
        });
    });

    // ── Intersection Observer for animations ────────────────────────────
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animated');
            }
        });
    }, observerOptions);
    document.querySelectorAll('.slider-slide, .story-block, .product-card').forEach(el => {
        observer.observe(el);
    });

    // ── REVISED SMART FILTER FUNCTIONALITY ──────────────────────────────
    const filterButtons = document.querySelectorAll('.filter-btn');
    const allProducts = document.querySelectorAll('.product-card');

    if (filterButtons.length > 0) {
        filterButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                filterButtons.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');

                const rawFilter = btn.getAttribute('data-filter') || '';
                const filterValue = rawFilter.toLowerCase().trim();

                allProducts.forEach(card => {
                    const rawCategory = card.getAttribute('data-category') || '';
                    const cardCategory = rawCategory.toLowerCase().trim();

                    if (filterValue === 'all' || cardCategory === filterValue) {
                        card.style.display = '';
                        card.style.opacity = '1';
                        card.style.visibility = 'visible';
                        
                        setTimeout(() => {
                            card.classList.add('filter-visible');
                            card.classList.remove('filter-hidden');
                        }, 10);
                    } else {
                        card.style.display = 'none';
                        card.style.opacity = '0';
                        card.style.visibility = 'hidden';
                        
                        setTimeout(() => {
                            card.classList.remove('filter-visible');
                            card.classList.add('filter-hidden');
                        }, 10);
                    }
                });

                const productGrid = document.querySelector('.product-grid');
                if (productGrid) {
                    productGrid.style.display = 'none';
                    productGrid.offsetHeight;
                    productGrid.style.display = '';
                }
            });
        });

        const allButton = document.querySelector('.filter-btn[data-filter="all"]');
        if (allButton) {
            setTimeout(() => {
                allButton.click();
            }, 100);
        }
    }

    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            const activeFilter = document.querySelector('.filter-btn.active');
            if (activeFilter) {
                const filterValue = activeFilter.getAttribute('data-filter') || '';
                
                allProducts.forEach(card => {
                    const rawCategory = card.getAttribute('data-category') || '';
                    const cardCategory = rawCategory.toLowerCase().trim();
                    
                    if (filterValue === 'all' || cardCategory === filterValue.toLowerCase().trim()) {
                        card.style.display = '';
                        card.style.opacity = '1';
                        card.style.visibility = 'visible';
                    } else {
                        card.style.display = 'none';
                        card.style.opacity = '0';
                        card.style.visibility = 'hidden';
                    }
                });
            }
        }, 250);
    });
});

// ── Profile Page: Toggle Order Details ──────────────────────────────────
function toggleOrderDetails(orderId) {
    // Sanitize orderId to prevent XSS
    const sanitizedId = String(orderId).replace(/[^a-zA-Z0-9_-]/g, '');
    const detailsDiv = document.getElementById('details-' + sanitizedId);
    if (detailsDiv) {
        if (detailsDiv.style.display === 'none' || detailsDiv.style.display === '') {
            detailsDiv.style.display = 'block';
        } else {
            detailsDiv.style.display = 'none';
        }
    }
}

// ── Safe HTML escaping function ─────────────────────────────────────────
function escapeHTML(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}