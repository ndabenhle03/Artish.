<?php
session_start();
include 'db.php';

// --- CHANGED: Fetch from the new slider_images table ---
$slider_sql = "SELECT * FROM slider_images ORDER BY created_at DESC";
$slider_result = $conn->query($slider_sql);

$is_admin = isset($_SESSION['email']) && $_SESSION['email'] == 'notthenormalone26@gmail.com';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artish | Luxury Atelier</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    
    <style>
        .slider-container {
            overflow: hidden;
            position: relative;
            width: 100%;
            touch-action: pan-y; /* Allows vertical scrolling, captures horizontal swipes */
        }
        .slider-track {
            display: flex;
            width: 100%;
            cursor: grab;
            will-change: transform;
        }
        .slider-track:active {
            cursor: grabbing;
        }
        .slider-slide {
            flex: 0 0 100%;
            min-width: 100%;
            user-select: none;
        }
        .slider-dot {
            height: 10px;
            width: 10px;
            margin: 0 6px;
            background-color: rgba(255, 255, 255, 0.4);
            border-radius: 50%;
            display: inline-block;
            cursor: pointer;
            border: none;
            padding: 0;
            transition: background-color 0.3s ease, transform 0.3s ease;
        }
        .slider-dot.active {
            background-color: var(--accent-blue, #004e92);
            transform: scale(1.3);
        }
    </style>
</head>
<body>

<header>
    <nav>
        <a href="index.php" class="logo">ARTISH.</a>
        <div class="burger">
            <div class="line1"></div><div class="line2"></div><div class="line3"></div>
        </div>
        <ul class="nav-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="#about">The Atelier</a></li>
            <li><a href="#collection">Collection</a></li>
            <?php if ($is_admin): ?>
                <li><a href="admin.php" style="color: var(--accent-blue);">ADMIN</a></li>
            <?php endif; ?>
            <li><a href="login.php">Login</a></li>
        </ul>
    </nav>
</header>

<main class="hero-section">
    <div class="hero-content">
        <h1 class="main-title">ARTISH.</h1>
        <p class="slogan">NOT THE <span class="blue-accent">NORMAL</span> ART</p>
        <a href="#collection" class="cta-button">EXPLORE</a>
    </div>
</main>

<section id="about" class="about-section">
    <div class="about-wrapper">
        <div class="about-image-container">
            <img src="images/fashion.jpg" alt="" class="about-img">
            <div class="img-accent-box"></div>
        </div>
        <div class="about-text-content">
            <h2 class="section-title-left">THE ATELIER</h2>
            <h3 class="about-subtitle">Precision & Luxury</h3>
            <p class="about-description">
                Our atelier is a sanctuary where geometry meets soul. We curate artifacts 
                that disrupt the ordinary, handcrafted for those who understand that 
                luxury is an experience, not a possession.
            </p>
            <div class="about-features">
                <div class="feature"><span class="feature-num">01.</span><span class="feature-name">Handcrafted</span></div>
                <div class="feature"><span class="feature-num">02.</span><span class="feature-name">Limited</span></div>
                <div class="feature"><span class="feature-num">03.</span><span class="feature-name">Avant-Garde</span></div>
            </div>
        </div>
    </div>
</section>

<section id="collection">
    <h2 class="section-title">THE COLLECTION</h2>
    <div class="featured-slider">
        <div class="slider-container">
            <div class="slider-track" id="sliderTrack">
                <?php if ($slider_result && $slider_result->num_rows > 0): ?>
                    <?php while($slide = $slider_result->fetch_assoc()): ?>
                        <div class="slider-slide">
                            <img src="<?= htmlspecialchars($slide['image_url']) ?>" alt="Advertisement">
                            <div class="slide-content">
                                <?php if(!empty($slide['title'])): ?>
                                    <h2 class="slide-title"><?= htmlspecialchars($slide['title']) ?></h2>
                                <?php endif; ?>
                                <?php if(!empty($slide['subtitle'])): ?>
                                    <p><?= htmlspecialchars($slide['subtitle']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="slider-slide">
                        <img src="images/wolf.jpg" alt="Luxury Item">
                        <div class="slide-content">
                            <h2 class="slide-title">Artisan Series</h2>
                            <p>Handcrafted Elegance</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="slider-nav">
                <button id="prevSlide" class="nav-btn">&#10094;</button>
                <button id="nextSlide" class="nav-btn">&#10095;</button>
            </div>
            <div class="slider-dots" id="sliderDots"></div>
        </div>
    </div>
</section>

<footer>
    <div class="footer-content">
        <div class="footer-column">
            <h4>ARTISH.</h4>
            <p>Redefining luxury through geometric elegance.</p>
        </div>
        <div class="footer-column">
            <h4>DISCOVER</h4>
            <ul>
                <li><a href="public-new-arrivals.php">New Arrivals</a></li>
                <li><a href="public-best-sellers.php">Best Sellers</a></li>
                <li><a href="#about">The Atelier</a></li>
            </ul>
        </div>
        <div class="footer-column">
            <h4>CLIENT CARE</h4>
            <ul>
                <li><a href="public-contact.php">Contact Us</a></li>
                <li><a href="public-shipping-returns.php">Shipping & Returns</a></li>
                <li><a href="public-size-guide.php">Size Guide</a></li>
            </ul>
        </div>
        <div class="footer-column">
            <h4>CONNECT</h4>
            <ul>
                <li><a href="https://www.instagram.com/artish.10" target="_blank" rel="noopener noreferrer">Instagram</a></li>
                <li><a href="https://www.pinterest.com/" target="_blank" rel="noopener noreferrer">Pinterest</a></li>
                <li><a href="public-newsletter.php">Newsletter</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        &copy; 2024 Artish. All Rights Reserved. Not The Normal Art.
    </div>
</footer>

<script src="script.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const track = document.getElementById('sliderTrack');
    if (!track) return;
    
    // Grab original slides before cloning
    const originalSlides = Array.from(track.querySelectorAll('.slider-slide'));
    const nextButton = document.getElementById('nextSlide');
    const prevButton = document.getElementById('prevSlide');
    const dotsNav = document.getElementById('sliderDots');
    
    // Disable slider behavior if there's only 1 image
    if (originalSlides.length <= 1) {
        if(nextButton) nextButton.style.display = 'none';
        if(prevButton) prevButton.style.display = 'none';
        return; 
    }

    // Auto-generate Navigation Dots based on original slide count
    dotsNav.innerHTML = '';
    originalSlides.forEach((_, index) => {
        const dot = document.createElement('button');
        dot.classList.add('slider-dot');
        if (index === 0) dot.classList.add('active');
        // Data-index is offset by 1 because slide 0 is now a clone
        dot.setAttribute('data-index', index + 1); 
        dotsNav.appendChild(dot);
    });

    const dots = Array.from(dotsNav.querySelectorAll('.slider-dot'));

    // --- INFINITE LOOP CLONING ---
    const firstClone = originalSlides[0].cloneNode(true);
    const lastClone = originalSlides[originalSlides.length - 1].cloneNode(true);
    
    firstClone.id = 'first-clone';
    lastClone.id = 'last-clone';

    track.appendChild(firstClone); // Put copy of first at the end
    track.insertBefore(lastClone, originalSlides[0]); // Put copy of last at the beginning

    // Re-select all slides including clones
    const slides = Array.from(track.querySelectorAll('.slider-slide'));
    
    let currentIndex = 1; // Start at index 1 (the first real slide)
    let autoPlayTimer;
    let isDragging = false;
    let isTransitioning = false;
    let startPos = 0;
    let currentTranslate = 0;
    let prevTranslate = 0;

    // Set initial position immediately without animation
    track.style.transform = `translateX(-100%)`;

    // Updates visual state smoothly
    function setPositionByIndex() {
        currentTranslate = currentIndex * -100;
        prevTranslate = currentTranslate;
        track.style.transition = 'transform 0.6s ease-in-out';
        track.style.transform = `translateX(${currentTranslate}%)`;
        
        // Update dots logic
        dots.forEach(dot => dot.classList.remove('active'));
        // Figure out which dot should be active
        let dotIndex = currentIndex - 1;
        if (currentIndex === slides.length - 1) dotIndex = 0; // if on last clone, show first dot
        if (currentIndex === 0) dotIndex = dots.length - 1; // if on first clone, show last dot
        
        if(dots[dotIndex]) dots[dotIndex].classList.add('active');
    }

    // Invisible Jump Logic
    track.addEventListener('transitionend', () => {
        isTransitioning = false;
        if (slides[currentIndex].id === 'first-clone') {
            track.style.transition = 'none';
            currentIndex = 1; // jump to real first slide
            track.style.transform = `translateX(${currentIndex * -100}%)`;
        }
        if (slides[currentIndex].id === 'last-clone') {
            track.style.transition = 'none';
            currentIndex = slides.length - 2; // jump to real last slide
            track.style.transform = `translateX(${currentIndex * -100}%)`;
        }
    });

    function goToNextSlide() {
        if (isTransitioning) return;
        isTransitioning = true;
        currentIndex++;
        setPositionByIndex();
    }

    function goToPrevSlide() {
        if (isTransitioning) return;
        isTransitioning = true;
        currentIndex--;
        setPositionByIndex();
    }

    // Auto Play Logic
    function startAutoPlay() {
        clearInterval(autoPlayTimer); 
        autoPlayTimer = setInterval(() => {
            goToNextSlide();
        }, 6000); 
    }

    function resetAutoPlay() {
        startAutoPlay();
    }

    // Button Clicks
    if (nextButton) nextButton.addEventListener('click', (e) => { 
        e.preventDefault(); 
        goToNextSlide(); 
        resetAutoPlay();
    });
    
    if (prevButton) prevButton.addEventListener('click', (e) => { 
        e.preventDefault(); 
        goToPrevSlide(); 
        resetAutoPlay();
    });

    // Dot Clicks
    dotsNav.addEventListener('click', e => {
        if (e.target.classList.contains('slider-dot')) {
            if (isTransitioning) return;
            currentIndex = parseInt(e.target.getAttribute('data-index'));
            setPositionByIndex();
            resetAutoPlay();
        }
    });

    // Touch & Mouse Drag (Swipe) Handlers
    function getPositionX(event) {
        return event.type.includes('mouse') ? event.pageX : event.touches[0].clientX;
    }

    function touchStart(event) {
        if (isTransitioning) return; // Prevent grabbing during animation snap
        isDragging = true;
        startPos = getPositionX(event);
        clearInterval(autoPlayTimer);
        track.style.transition = 'none'; // Snap instantly to finger/mouse
    }

    function touchMove(event) {
        if (!isDragging) return;
        const currentPosition = getPositionX(event);
        const diff = currentPosition - startPos;
        const diffPercent = (diff / track.clientWidth) * 100;
        track.style.transform = `translateX(${prevTranslate + diffPercent}%)`;
    }

    function touchEnd(event) {
        if (!isDragging) return;
        isDragging = false;
        
        let endPos = startPos;
        if (event.type && event.type.includes('mouse') && event.pageX !== undefined) {
            endPos = event.pageX;
        } else if (event.changedTouches && event.changedTouches.length > 0) {
            endPos = event.changedTouches[0].clientX;
        }

        const movedBy = endPos - startPos;

        if (movedBy < -75) {
            isTransitioning = true;
            currentIndex++;
        } else if (movedBy > 75) {
            isTransitioning = true;
            currentIndex--;
        }

        setPositionByIndex();
        startAutoPlay();
    }

    // Attach dragging events
    track.addEventListener('touchstart', touchStart, {passive: true});
    track.addEventListener('touchmove', touchMove, {passive: true});
    track.addEventListener('touchend', touchEnd);

    track.addEventListener('mousedown', touchStart);
    track.addEventListener('mousemove', touchMove);
    track.addEventListener('mouseup', touchEnd);
    track.addEventListener('mouseleave', (e) => { if (isDragging) touchEnd(e); });

    // Prevent default ghost image drag
    slides.forEach(slide => {
        const img = slide.querySelector('img');
        if(img) img.addEventListener('dragstart', (e) => e.preventDefault());
    });

    // Initialize
    startAutoPlay();
});
</script>
</body>
</html>