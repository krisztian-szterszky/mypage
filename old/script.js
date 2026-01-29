// ==========================================
// Preferences & Motion
// ==========================================

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// ==========================================
// Loading Screen
// ==========================================

const loadingScreen = document.getElementById('loadingScreen');

// Remove loading overlay immediately to avoid blocking paint
if (loadingScreen) {
    loadingScreen.classList.add('hidden');
    loadingScreen.style.display = 'none';
}

// ==========================================
// Scroll Progress Bar
// ==========================================

const scrollProgressBar = document.getElementById('scrollProgressBar');

function updateScrollProgress() {
    if (!scrollProgressBar) return;

    const windowHeight = window.innerHeight;
    const documentHeight = Math.max(document.documentElement.scrollHeight - windowHeight, 0);
    const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
    const rawPercentage = documentHeight > 0 ? (scrollTop / documentHeight) : 0;
    const clampedPercentage = Math.min(Math.max(rawPercentage, 0), 1);

    scrollProgressBar.style.transform = `scaleX(${clampedPercentage})`;
}

window.addEventListener('scroll', updateScrollProgress);
updateScrollProgress();

// ==========================================
// Animated Lines Background
// ==========================================

function createAnimatedLines() {
    if (prefersReducedMotion) return;
    const enableAmbientLines = false;
    if (!enableAmbientLines) return;

    const linesContainer = document.getElementById('particles');
    if (!linesContainer) return;

    const lineCount = 8;

    for (let i = 0; i < lineCount; i++) {
        const line = document.createElement('div');
        line.classList.add('line');

        // Random vertical position
        const topPosition = (i * 15) - 10;
        line.style.top = topPosition + '%';

        // Random animation duration (8-15 seconds)
        const duration = Math.random() * 7 + 8;
        line.style.animationDuration = duration + 's';

        // Random delay
        const delay = Math.random() * 5;
        line.style.animationDelay = delay + 's';

        // Random opacity
        const opacity = Math.random() * 0.2 + 0.2;
        line.style.opacity = opacity;

        linesContainer.appendChild(line);
    }
}

setTimeout(createAnimatedLines, 100);

// ==========================================
// Parallax Effect for Hero Image
// ==========================================

setTimeout(() => {
    if (prefersReducedMotion) return;

    const heroImage = document.querySelector('.hero-image img');

    if (heroImage) {
        const parallaxSpeed = 0.2;
        const parallaxLimit = 30;

        window.addEventListener('scroll', () => {
            if (window.scrollY < window.innerHeight) {
                const scrolled = window.pageYOffset;
                const offset = Math.min(scrolled * parallaxSpeed, parallaxLimit);
                heroImage.style.transform = `translateY(${offset}px)`;
            }
        });
    }
}, 200);

// ==========================================
// Card Tilt Effect
// ==========================================

const cards = document.querySelectorAll('.service-card, .stat-item');

if (!prefersReducedMotion) {
    cards.forEach(card => {
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;

            const centerX = rect.width / 2;
            const centerY = rect.height / 2;

            const rotateX = (y - centerY) / 12;
            const rotateY = (centerX - x) / 12;

            card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-6px)`;
        });

        card.addEventListener('mouseleave', () => {
            card.style.transform = 'perspective(1000px) rotateX(0) rotateY(0) translateY(0)';
        });
    });
}

// ==========================================
// Section Title Reveal Animation
// ==========================================

const sectionTitles = document.querySelectorAll('.section-title');

// ==========================================
// Smooth Color Transitions Between Sections
// ==========================================

const sections = document.querySelectorAll('.section');
const observerCallbacks = new Map();
const sharedObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        const callbacks = observerCallbacks.get(entry.target);
        if (!callbacks) return;
        callbacks.forEach(callback => callback(entry));
    });
}, {
    rootMargin: '0px 0px -80px 0px',
    threshold: [0, 0.25, 0.5, 0.75, 1]
});

function observeElement(element, callback) {
    if (!element) return;
    const callbacks = observerCallbacks.get(element) || [];
    if (callbacks.length === 0) {
        sharedObserver.observe(element);
    }
    callbacks.push(callback);
    observerCallbacks.set(element, callbacks);
}

function unobserveElement(element) {
    if (!element) return;
    sharedObserver.unobserve(element);
    observerCallbacks.delete(element);
}

sectionTitles.forEach(title => {
    observeElement(title, (entry) => {
        if (entry.intersectionRatio >= 0.5) {
            entry.target.classList.add('reveal');
            unobserveElement(entry.target);
        }
    });
});

sections.forEach(section => {
    observeElement(section, () => {
        section.style.opacity = '1';
        section.classList.add('visible');
        unobserveElement(section);
    });
});

// Hero: statikus tartalom, nincs rotáció/typing

// ==========================================
// Navbar Scroll Effect & Active Link
// ==========================================

const navbar = document.getElementById('navbar');
const navLinks = document.querySelectorAll('.nav-link');
const allSections = document.querySelectorAll('section[id]');
const navMenu = document.querySelector('.nav-menu');
const hamburger = document.querySelector('.hamburger');
const blogLatest = document.getElementById('blogLatest');
const blogPopular = document.getElementById('blogPopular');
const blogLatestImage = document.getElementById('blogLatestImage');
const blogPopularImage = document.getElementById('blogPopularImage');

if (hamburger && navMenu) {
    hamburger.addEventListener('click', () => {
        const isOpen = navMenu.classList.toggle('open');
        hamburger.classList.toggle('active', isOpen);
        hamburger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            navMenu.classList.remove('open');
            hamburger.classList.remove('active');
            hamburger.setAttribute('aria-expanded', 'false');
        });
    });
}

// ==========================================
// Blog teaser loader
// ==========================================

async function loadBlogTeasers() {
    if (!blogLatest || !blogPopular) return;

    try {
        const lang = document.documentElement.lang || 'hu';
        const path = window.location.pathname;
        const apiBase = (path.includes('/blog') || path.includes('/en/')) ? '../api' : 'api';
        const blogBase = path.includes('/blog')
            ? ''
            : (path.includes('/en/') ? '../blog' : 'blog');
        const fallbackImageBase = (path.includes('/blog') || path.includes('/en/')) ? '..' : '.';
        const res = await fetch(`${apiBase}/home_blog.php?lang=${encodeURIComponent(lang)}`);
        if (!res.ok) throw new Error('Blog teasers fetch failed');
        const data = await res.json();

        const formatter = (iso) => {
            if (!iso) return '';
            const d = new Date(iso);
            return d.toLocaleDateString('hu-HU', { year: 'numeric', month: 'short', day: 'numeric' });
        };

    const fillCard = (card, entry) => {
        if (!entry) return;
        const { title, excerpt, slug, published_at, featured_image } = entry;
        card.querySelector('h3').textContent = title || '';
        card.querySelector('p').textContent = excerpt || '';
        card.querySelector('.blog-meta').textContent = published_at ? `Publikálva: ${formatter(published_at)}` : '';
        const link = card.querySelector('a');
        if (link) {
            const base = blogBase ? `${blogBase}/` : '';
            link.href = slug ? `${base}post.php?slug=${encodeURIComponent(slug)}${lang === 'en' ? '&lang=en' : ''}` : `${base}index.php${lang === 'en' ? '?lang=en' : ''}`;
        }

        const imgEl = card.querySelector('img');
        if (imgEl) {
            imgEl.src = featured_image || `${fallbackImageBase}/portfolio-images/portfolio-main.jpg`;
            imgEl.alt = title || 'Blog bejegyzés';
        }
    };

        if (data.latest && data.latest.length) {
            fillCard(blogLatest, data.latest[0]);
        }
        if (data.popular && data.popular.length) {
            fillCard(blogPopular, data.popular[0]);
        }
    } catch (err) {
        console.error('Blog teasers error:', err);
    }
}

document.addEventListener('DOMContentLoaded', loadBlogTeasers);

// Add scroll effect to navbar
window.addEventListener('scroll', () => {
    if (window.scrollY > 100) {
        navbar.style.boxShadow = '0 5px 20px rgba(0, 0, 0, 0.3)';
    } else {
        navbar.style.boxShadow = '0 2px 10px rgba(0, 0, 0, 0.1)';
    }

    // Update active navigation link
    let current = '';
    allSections.forEach(section => {
        const sectionTop = section.offsetTop;
        const sectionHeight = section.clientHeight;
        if (scrollY >= (sectionTop - 200)) {
            current = section.getAttribute('id');
        }
    });

    navLinks.forEach(link => {
        link.classList.remove('active');
        if (link.getAttribute('href').slice(1) === current) {
            link.classList.add('active');
        }
    });
});

// ==========================================
// Smooth Scroll for Navigation Links
// ==========================================

navLinks.forEach(link => {
    link.addEventListener('click', (e) => {
        const targetId = link.getAttribute('href');

        // Only prevent default for anchor links (starting with #)
        if (targetId && targetId.startsWith('#')) {
            e.preventDefault();
            const targetSection = document.querySelector(targetId);

            if (targetSection) {
                const offsetTop = targetSection.offsetTop - 70;
                window.scrollTo({
                    top: offsetTop,
                    behavior: 'smooth'
                });
            }
        }
        // For external links (like blog/index.php), let the browser handle normally
    });
});

// ==========================================
// Portfolio Slider
// ==========================================

const slides = document.querySelectorAll('.slide');
const prevBtn = document.querySelector('.slider-btn.prev');
const nextBtn = document.querySelector('.slider-btn.next');
const dotsContainer = document.querySelector('.slider-dots');

let currentSlide = 0;
let slideInterval = null;

if (slides.length && prevBtn && nextBtn && dotsContainer) {
    slides.forEach((_, index) => {
        const dot = document.createElement('span');
        dot.classList.add('slider-dot');
        if (index === 0) dot.classList.add('active');
        dot.addEventListener('click', () => goToSlide(index));
        dotsContainer.appendChild(dot);
    });

    const dots = document.querySelectorAll('.slider-dot');

    function goToSlide(n) {
        slides[currentSlide].classList.remove('active');
        dots[currentSlide].classList.remove('active');

        currentSlide = (n + slides.length) % slides.length;

        slides[currentSlide].classList.add('active');
        dots[currentSlide].classList.add('active');
    }

    function nextSlide() {
        goToSlide(currentSlide + 1);
    }

    function prevSlide() {
        goToSlide(currentSlide - 1);
    }

    function startSlider() {
        stopSlider();
        slideInterval = setInterval(nextSlide, 6000);
    }

    function stopSlider() {
        if (slideInterval) {
            clearInterval(slideInterval);
            slideInterval = null;
        }
    }

    nextBtn.addEventListener('click', () => {
        stopSlider();
        nextSlide();
        startSlider();
    });

    prevBtn.addEventListener('click', () => {
        stopSlider();
        prevSlide();
        startSlider();
    });

    const sliderContainer = document.querySelector('.portfolio-slider');
    if (sliderContainer) {
        sliderContainer.addEventListener('mouseenter', stopSlider);
        sliderContainer.addEventListener('mouseleave', startSlider);
    }

    startSlider();
}

// ==========================================
// Scroll to Top Button
// ==========================================

const scrollToTopBtn = document.getElementById('scrollToTop');

if (scrollToTopBtn) {
    window.addEventListener('scroll', () => {
        if (window.scrollY > 500) {
            scrollToTopBtn.classList.add('visible');
        } else {
            scrollToTopBtn.classList.remove('visible');
        }
    });

    scrollToTopBtn.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
}

// ==========================================
// Cookie Banner & Settings
// ==========================================

const cookieBanner = document.getElementById('cookieBanner');
const cookieModal = document.getElementById('cookieModal');
const acceptCookiesBtn = document.getElementById('acceptCookies');
const rejectCookiesBtn = document.getElementById('rejectCookies');
const customizeCookiesBtn = document.getElementById('customizeCookies');
const closeCookieModalBtn = document.getElementById('closeCookieModal');
const saveCustomCookiesBtn = document.getElementById('saveCustomCookies');
const acceptAllCookiesBtn = document.getElementById('acceptAllCookies');

// Cookie preferences object
const cookiePreferences = {
    essential: true, // Always true
    analytics: false,
    marketing: false,
    functional: false
};

const consentKey = 'cookieConsentV2';
const prefKey = 'cookiePreferencesV2';
const hasCookieUi = cookieBanner && cookieModal && acceptCookiesBtn && rejectCookiesBtn && customizeCookiesBtn && closeCookieModalBtn && saveCustomCookiesBtn && acceptAllCookiesBtn;

// Check if user has already made a choice
if (hasCookieUi) {
    window.addEventListener('load', () => {
        const cookieConsent = localStorage.getItem(consentKey);
        if (!cookieConsent) {
            setTimeout(() => {
                cookieBanner.classList.add('show');
            }, 1000);
        } else {
            loadCookiePreferences();
            initializeTracking();
        }
    });
}

// Load saved cookie preferences
function loadCookiePreferences() {
    const savedPreferences = localStorage.getItem(prefKey);
    if (savedPreferences) {
        const preferences = JSON.parse(savedPreferences);
        Object.assign(cookiePreferences, preferences);
    }
}

function initializeTracking() {
    loadCookiePreferences();

    console.log('🍪 Cookie beállítások:', cookiePreferences);

    if (cookiePreferences.analytics) {
        console.log('📊 Analytics cookie-k betöltve (nincs aktív analytics szkript)');
    }
    if (cookiePreferences.marketing) {
        console.log('📢 Marketing cookie-k betöltve (nincs aktív marketing szkript)');
    }
    if (cookiePreferences.functional) {
        console.log('⚙️ Funkcionális cookie-k betöltve');
    }
}

// Save cookie preferences
function saveCookiePreferences() {
    localStorage.setItem(prefKey, JSON.stringify(cookiePreferences));
    localStorage.setItem(consentKey, 'customized');
}

if (hasCookieUi) {
    // Accept all cookies
    acceptCookiesBtn.addEventListener('click', () => {
        cookiePreferences.analytics = true;
        cookiePreferences.marketing = true;
        cookiePreferences.functional = true;
        saveCookiePreferences();
        cookieBanner.classList.remove('show');
        initializeTracking();
        console.log('✅ Minden cookie elfogadva');
    });

    // Reject optional cookies (only essential)
    rejectCookiesBtn.addEventListener('click', () => {
        cookiePreferences.analytics = false;
        cookiePreferences.marketing = false;
        cookiePreferences.functional = false;
        saveCookiePreferences();
        cookieBanner.classList.remove('show');
        console.log('✅ Csak szükséges cookiek elfogadva');
    });

    // Open cookie settings modal
    customizeCookiesBtn.addEventListener('click', () => {
        cookieBanner.classList.remove('show');
        openCookieModal();
    });

    // Open modal function
    function openCookieModal() {
        cookieModal.classList.add('show');
        document.body.style.overflow = 'hidden';

        document.getElementById('analyticsCookies').checked = cookiePreferences.analytics;
        document.getElementById('marketingCookies').checked = cookiePreferences.marketing;
        document.getElementById('functionalCookies').checked = cookiePreferences.functional;
    }

    // Close modal function
    function closeCookieModal() {
        cookieModal.classList.remove('show');
        document.body.style.overflow = '';
    }

    closeCookieModalBtn.addEventListener('click', closeCookieModal);

    cookieModal.addEventListener('click', (e) => {
        if (e.target === cookieModal) {
            closeCookieModal();
        }
    });

    // Save custom cookie preferences
    saveCustomCookiesBtn.addEventListener('click', () => {
        cookiePreferences.analytics = document.getElementById('analyticsCookies').checked;
        cookiePreferences.marketing = document.getElementById('marketingCookies').checked;
        cookiePreferences.functional = document.getElementById('functionalCookies').checked;

        saveCookiePreferences();
        closeCookieModal();
        initializeTracking();

        console.log('✅ Egyéni cookie beállítások mentve:', cookiePreferences);
        showCookieMessage('Cookie beállítások sikeresen mentve!');
    });

    // Accept all from modal
    acceptAllCookiesBtn.addEventListener('click', () => {
        cookiePreferences.analytics = true;
        cookiePreferences.marketing = true;
        cookiePreferences.functional = true;

        document.getElementById('analyticsCookies').checked = true;
        document.getElementById('marketingCookies').checked = true;
        document.getElementById('functionalCookies').checked = true;

        saveCookiePreferences();
        closeCookieModal();
        initializeTracking();

        console.log('✅ Minden cookie elfogadva a modal-ból');
        showCookieMessage('Minden cookie elfogadva!');
    });
}

// Show cookie message
function showCookieMessage(message) {
    const messageDiv = document.createElement('div');
    messageDiv.style.cssText = `
        position: fixed;
        bottom: 30px;
        right: 30px;
        background: var(--primary-dark);
        color: var(--white);
        padding: 15px 25px;
        border-radius: 8px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.3);
        z-index: 10001;
        animation: slideInRight 0.5s ease;
    `;
    messageDiv.textContent = message;
    document.body.appendChild(messageDiv);

    setTimeout(() => {
        messageDiv.style.animation = 'slideOutRight 0.5s ease';
        setTimeout(() => messageDiv.remove(), 500);
    }, 3000);
}

if (hasCookieUi) {
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && cookieModal.classList.contains('show')) {
            closeCookieModal();
        }
    });

}

// Always expose a reopen function (even if hasCookieUi was false)
window.reopenCookieSettings = function() {
    if (cookieModal) {
        cookieModal.classList.add('show');
        document.body.style.overflow = 'hidden';
        const analyticsEl = document.getElementById('analyticsCookies');
        const marketingEl = document.getElementById('marketingCookies');
        const functionalEl = document.getElementById('functionalCookies');
        if (analyticsEl) analyticsEl.checked = cookiePreferences.analytics;
        if (marketingEl) marketingEl.checked = cookiePreferences.marketing;
        if (functionalEl) functionalEl.checked = cookiePreferences.functional;
        return true;
    }
    if (cookieBanner) {
        cookieBanner.classList.add('show');
        return true;
    }
    console.warn('Cookie UI not available on this page.');
    return false;
};

// ==========================================
// Contact Form Handler
// ==========================================

const contactForm = document.getElementById('contactForm');
const formMessage = document.getElementById('formMessage');

if (contactForm && formMessage) {
    contactForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const formData = new FormData(contactForm);

        const submitBtn = contactForm.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn.textContent;
        submitBtn.textContent = 'Küldés...';
        submitBtn.disabled = true;

        try {
            const response = await fetch('submit_form.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                formMessage.className = 'success';
                formMessage.textContent = result.message || 'Köszönjük az üzenetet! Hamarosan felvesszük Önnel a kapcsolatot.';
                contactForm.reset();
            } else {
                formMessage.className = 'error';
                formMessage.textContent = result.message || 'Hiba történt az üzenet küldése során. Kérjük, próbálja újra később.';
            }
        } catch (error) {
            formMessage.className = 'error';
            formMessage.textContent = 'Hiba történt az üzenet küldése során. Kérjük, próbálja újra később.';
            console.error('Form submission error:', error);
        } finally {
            submitBtn.textContent = originalBtnText;
            submitBtn.disabled = false;

            setTimeout(() => {
                formMessage.className = '';
                formMessage.textContent = '';
            }, 5000);
        }
    });
}

// ==========================================
// Form Validation
// ==========================================

// Real-time validation for email field
const emailInput = document.getElementById('email');
if (emailInput) {
    emailInput.addEventListener('blur', () => {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(emailInput.value)) {
            emailInput.style.borderColor = '#F44336';
        } else {
            emailInput.style.borderColor = '';
        }
    });
}

// ==========================================
// Intersection Observer for Animations
// ==========================================

const animatedElements = document.querySelectorAll('.service-card, .stat-item, .contact-item');
animatedElements.forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(30px)';
    el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
    observeElement(el, () => {
        el.style.opacity = '1';
        el.style.transform = 'translateY(0)';
        unobserveElement(el);
    });
});

// ==========================================
// Performance Optimization
// ==========================================

// Lazy load images
if ('loading' in HTMLImageElement.prototype) {
    // Modern browsers support native lazy loading, nothing to do
    console.log('Native lazy loading supported');
} else {
    // Fallback for browsers that don't support lazy loading
    const script = document.createElement('script');
    script.src = 'https://cdnjs.cloudflare.com/ajax/libs/lazysizes/5.3.2/lazysizes.min.js';
    document.body.appendChild(script);
}

// ==========================================
// Utility Functions
// ==========================================

// Debounce function for scroll events
function debounce(func, wait = 20, immediate = true) {
    let timeout;
    return function() {
        const context = this, args = arguments;
        const later = function() {
            timeout = null;
            if (!immediate) func.apply(context, args);
        };
        const callNow = immediate && !timeout;
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
        if (callNow) func.apply(context, args);
    };
}

// ==========================================
// Console Welcome Message
// ==========================================

console.log('%c🚀 Szterszky Krisztián - Virtuális Asszisztens & Webfejlesztő', 'color: #F4D740; font-size: 20px; font-weight: bold;');
console.log('%cHa hibát találtál vagy kérdésed van, írj nekünk: info@szterszkykrisztian.hu', 'color: #A9B3B8; font-size: 12px;');

// ==========================================
// Newsletter Form Handler
// ==========================================

// ============================================
// REVIEWS FUNCTIONALITY
// ============================================

// Reviews state
let reviewsOffset = 0;
const reviewsLimit = 5;
let reviewsTotal = 0;

// Initialize reviews on page load
document.addEventListener('DOMContentLoaded', function() {
    initReviews();
});

/**
 * Initialize reviews section
 */
function initReviews() {
    // Check if reviews section exists
    const reviewsSection = document.getElementById('reviews');
    if (!reviewsSection) {
        console.log('Reviews section not found');
        return;
    }

    console.log('Initializing reviews...');

    // Load initial reviews
    loadReviews();

    // Load statistics only if stats elements exist
    if (document.getElementById('averageRating')) {
        loadReviewStats();
    }

    // Setup star rating
    setupStarRating();

    // Setup review form
    setupReviewForm();

    // Setup load more button
    setupLoadMoreButton();

    // Setup character counter
    setupCharacterCounter();
}

/**
 * Load reviews from API
 */
async function loadReviews(append = false) {
    const reviewsList = document.getElementById('reviewsList');

    console.log('Loading reviews...');

    try {
        const url = `reviews/api.php?action=get_reviews&limit=${reviewsLimit}&offset=${reviewsOffset}`;
        console.log('Fetching from:', url);

        const response = await fetch(url);
        console.log('Response status:', response.status);

        const data = await response.json();
        console.log('Response data:', data);

        if (data.success) {
            reviewsTotal = data.total;

            if (!append) {
                reviewsList.innerHTML = '';
            }

            if (data.reviews.length === 0 && reviewsOffset === 0) {
                reviewsList.innerHTML = '<div class="no-reviews"><p>Még nincsenek értékelések. Legyen Ön az első!</p></div>';
                document.getElementById('loadMoreReviews').style.display = 'none';
                return;
            }

            data.reviews.forEach(review => {
                const reviewCard = createReviewCard(review);
                reviewsList.appendChild(reviewCard);
            });

            // Show/hide load more button
            const loadMoreBtn = document.getElementById('loadMoreReviews');
            if (reviewsOffset + reviewsLimit < reviewsTotal) {
                loadMoreBtn.style.display = 'block';
            } else {
                loadMoreBtn.style.display = 'none';
            }
        }
    } catch (error) {
        console.error('Error loading reviews:', error);
        reviewsList.innerHTML = '<div class="no-reviews"><p>Hiba történt az értékelések betöltése során.</p></div>';
    }
}

/**
 * Create review card HTML element
 */
function createReviewCard(review) {
    const card = document.createElement('div');
    card.className = 'review-card';

    // Get initials for avatar
    const initials = getInitials(review.name);

    // Generate stars HTML
    const starsHTML = generateStarsHTML(review.rating);

    // Format date
    const date = formatDate(review.created_at);

    card.innerHTML = `
        <div class="review-header">
            <div class="review-author">
                <div class="review-avatar">${initials}</div>
                <div class="review-author-info">
                    <h4>${escapeHtml(review.name)}</h4>
                    <div class="review-rating">${starsHTML}</div>
                </div>
            </div>
            <div class="review-date">${date}</div>
        </div>
        <div class="review-text">${escapeHtml(review.review_text)}</div>
    `;

    return card;
}

/**
 * Load review statistics
 */
async function loadReviewStats() {
    if (!document.getElementById('averageRating')) return;

    console.log('Loading review stats...');

    try {
        const response = await fetch('reviews/api.php?action=get_stats');
        console.log('Stats response status:', response.status);

        const data = await response.json();
        console.log('Stats data:', data);

        if (data.success) {
            const stats = data.stats;

            // Update average rating
            document.getElementById('averageRating').textContent = stats.average_rating || '0';

            // Update stars
            const starsHTML = generateStarsHTML(Math.round(stats.average_rating));
            document.getElementById('averageStars').innerHTML = starsHTML;

            // Update count
            const countText = stats.total_reviews === 1 ? '1 értékelés' : `${stats.total_reviews} értékelés`;
            document.getElementById('ratingCount').textContent = countText;

            // Update bars
            const total = stats.total_reviews || 1; // Avoid division by zero
            console.log('Total reviews for bars:', total);

            for (let i = 1; i <= 5; i++) {
                const starName = ['one', 'two', 'three', 'four', 'five'][i-1];
                const count = stats[`${starName}_star`] || 0;
                const percentage = (count / total) * 100;

                console.log(`${i} stars: count=${count}, percentage=${percentage}%`);

                const barElement = document.getElementById(`bar${i}`);
                const countElement = document.getElementById(`count${i}`);

                if (barElement) {
                    barElement.style.width = `${percentage}%`;
                    console.log(`Set bar${i} width to ${percentage}%`);
                } else {
                    console.error(`bar${i} element not found`);
                }

                if (countElement) {
                    countElement.textContent = count;
                } else {
                    console.error(`count${i} element not found`);
                }
            }
        }
    } catch (error) {
        console.error('Error loading review stats:', error);
    }
}

/**
 * Setup star rating interaction
 */
function setupStarRating() {
    const starRating = document.getElementById('starRating');
    if (!starRating) {
        console.error('Star rating element not found');
        return;
    }

    const stars = starRating.querySelectorAll('i');
    const ratingInput = document.getElementById('reviewRating');

    console.log('Star rating setup - stars found:', stars.length);

    stars.forEach((star, index) => {
        star.addEventListener('click', function() {
            const rating = index + 1;
            ratingInput.value = rating;

            // Update star display
            stars.forEach((s, i) => {
                if (i < rating) {
                    s.classList.remove('far');
                    s.classList.add('fas', 'active');
                } else {
                    s.classList.remove('fas', 'active');
                    s.classList.add('far');
                }
            });
        });

        // Hover effect
        star.addEventListener('mouseenter', function() {
            const rating = index + 1;
            stars.forEach((s, i) => {
                if (i < rating) {
                    s.classList.remove('far');
                    s.classList.add('fas');
                } else {
                    s.classList.remove('fas');
                    s.classList.add('far');
                }
            });
        });
    });

    // Reset to selected rating on mouse leave
    starRating.addEventListener('mouseleave', function() {
        const currentRating = parseInt(ratingInput.value) || 0;
        stars.forEach((s, i) => {
            if (i < currentRating) {
                s.classList.remove('far');
                s.classList.add('fas', 'active');
            } else {
                s.classList.remove('fas', 'active');
                s.classList.add('far');
            }
        });
    });
}

/**
 * Setup review form submission
 */
function setupReviewForm() {
    const form = document.getElementById('reviewForm');
    const message = document.getElementById('reviewFormMessage');

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        const name = document.getElementById('reviewName').value.trim();
        const rating = parseInt(document.getElementById('reviewRating').value);
        const reviewText = document.getElementById('reviewText').value.trim();

        // Validation
        if (!name || name.length < 2) {
            showMessage(message, 'Kérem adjon meg egy érvényes nevet (min. 2 karakter).', 'error');
            return;
        }

        if (!rating || rating < 1 || rating > 5) {
            showMessage(message, 'Kérem válasszon egy értékelést (1-5 csillag).', 'error');
            return;
        }

        if (!reviewText || reviewText.length < 10) {
            showMessage(message, 'Az értékelés szövege legalább 10 karakter hosszú kell legyen.', 'error');
            return;
        }

        // Disable submit button
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Küldés...';

        try {
            const response = await fetch('reviews/api.php?action=submit_review', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    name: name,
                    rating: rating,
                    review_text: reviewText
                })
            });

            const data = await response.json();

            if (data.success) {
                showMessage(message, data.message, 'success');
                form.reset();

                // Reset star rating
                const stars = document.querySelectorAll('#starRating i');
                stars.forEach(s => {
                    s.classList.remove('fas', 'active');
                    s.classList.add('far');
                });
                document.getElementById('reviewRating').value = '0';

                // Reload reviews after 2 seconds
                setTimeout(() => {
                    reviewsOffset = 0;
                    loadReviews();
                    loadReviewStats();
                }, 2000);
            } else {
                showMessage(message, data.message, 'error');
            }
        } catch (error) {
            console.error('Error submitting review:', error);
            showMessage(message, 'Hiba történt az értékelés küldése során. Kérjük, próbálja újra.', 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = originalBtnText;
        }
    });
}

/**
 * Setup load more button
 */
function setupLoadMoreButton() {
    const loadMoreBtn = document.getElementById('loadMoreReviews');

    loadMoreBtn.addEventListener('click', function() {
        reviewsOffset += reviewsLimit;
        loadReviews(true);
    });
}

/**
 * Setup character counter for review text
 */
function setupCharacterCounter() {
    const reviewText = document.getElementById('reviewText');
    const charCount = document.getElementById('charCount');

    reviewText.addEventListener('input', function() {
        charCount.textContent = this.value.length;

        if (this.value.length > 1000) {
            charCount.style.color = '#ff4757';
        } else {
            charCount.style.color = '';
        }
    });
}

/**
 * Helper function to show message
 */
function showMessage(element, text, type) {
    element.textContent = text;
    element.className = type;

    setTimeout(() => {
        element.className = '';
        element.textContent = '';
    }, 5000);
}

/**
 * Generate stars HTML
 */
function generateStarsHTML(rating) {
    let html = '';
    for (let i = 1; i <= 5; i++) {
        if (i <= rating) {
            html += '<i class="fas fa-star"></i>';
        } else {
            html += '<i class="far fa-star"></i>';
        }
    }
    return html;
}

/**
 * Get initials from name
 */
function getInitials(name) {
    const parts = name.trim().split(' ');
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return name.substring(0, 2).toUpperCase();
}

/**
 * Format date to relative time
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now - date;
    const diffSec = Math.floor(diffMs / 1000);
    const diffMin = Math.floor(diffSec / 60);
    const diffHour = Math.floor(diffMin / 60);
    const diffDay = Math.floor(diffHour / 24);
    const diffWeek = Math.floor(diffDay / 7);
    const diffMonth = Math.floor(diffDay / 30);
    const diffYear = Math.floor(diffDay / 365);

    if (diffSec < 60) return 'Most';
    if (diffMin < 60) return `${diffMin} perce`;
    if (diffHour < 24) return `${diffHour} órája`;
    if (diffDay < 7) return `${diffDay} napja`;
    if (diffWeek < 4) return `${diffWeek} hete`;
    if (diffMonth < 12) return `${diffMonth} hónapja`;
    return `${diffYear} éve`;
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
