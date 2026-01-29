// ==========================================
// Cart Functionality
// ==========================================

let cartCount = 3;

document.querySelectorAll('.btn-cart').forEach(btn => {
    btn.addEventListener('click', function() {
        cartCount++;
        document.querySelector('.cart-badge').textContent = cartCount;

        // Animation
        const cartBadge = document.querySelector('.cart-badge');
        cartBadge.style.transform = 'scale(1.3)';
        setTimeout(() => {
            cartBadge.style.transform = 'scale(1)';
        }, 200);

        // Show notification
        showNotification('Termék hozzáadva a kosárhoz!');
    });
});

// ==========================================
// Filter Buttons
// ==========================================

document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        // Remove active class from all buttons
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));

        // Add active class to clicked button
        this.classList.add('active');

        // Filter animation
        const products = document.querySelectorAll('.product-card');
        products.forEach((product, index) => {
            product.style.opacity = '0';
            product.style.transform = 'translateY(20px)';

            setTimeout(() => {
                product.style.opacity = '1';
                product.style.transform = 'translateY(0)';
            }, index * 50);
        });
    });
});

// ==========================================
// Product Actions (Wishlist & Quick View)
// ==========================================

document.querySelectorAll('.action-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.stopPropagation();

        const icon = this.querySelector('i');
        if (icon.classList.contains('fa-heart')) {
            // Toggle heart icon
            if (icon.classList.contains('fas')) {
                icon.classList.remove('fas');
                icon.classList.add('far');
                showNotification('Eltávolítva a kedvencekből');
            } else {
                icon.classList.remove('far');
                icon.classList.add('fas');
                showNotification('Hozzáadva a kedvencekhez!');
            }
        } else if (icon.classList.contains('fa-eye')) {
            showNotification('Gyors nézet megnyitása...');
        }
    });
});

// ==========================================
// Search Functionality
// ==========================================

const searchInput = document.querySelector('.search-bar input');
const searchBtn = document.querySelector('.search-bar button');

searchBtn.addEventListener('click', () => {
    const query = searchInput.value.trim();
    if (query) {
        showNotification(`Keresés: "${query}"`);
        searchInput.value = '';
    }
});

searchInput.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') {
        searchBtn.click();
    }
});

// ==========================================
// Category Cards Click
// ==========================================

document.querySelectorAll('.category-card').forEach(card => {
    card.addEventListener('click', function() {
        const categoryName = this.querySelector('h3').textContent;
        showNotification(`${categoryName} kategória betöltése...`);
    });
});

// ==========================================
// Notification System
// ==========================================

function showNotification(message) {
    // Remove existing notification
    const existingNotification = document.querySelector('.notification');
    if (existingNotification) {
        existingNotification.remove();
    }

    // Create notification
    const notification = document.createElement('div');
    notification.className = 'notification';
    notification.textContent = message;
    notification.style.cssText = `
        position: fixed;
        bottom: 30px;
        right: 30px;
        background: var(--bg-dark);
        color: white;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        z-index: 1000;
        animation: slideIn 0.3s ease;
    `;

    document.body.appendChild(notification);

    // Remove after 3 seconds
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// ==========================================
// Scroll Animations
// ==========================================

const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

// Observe product cards
document.querySelectorAll('.product-card, .category-card, .feature-card').forEach((card, index) => {
    card.style.opacity = '0';
    card.style.transform = 'translateY(30px)';
    card.style.transition = `opacity 0.6s ease ${index * 0.05}s, transform 0.6s ease ${index * 0.05}s`;
    observer.observe(card);
});

// ==========================================
// Sticky Header Enhancement
// ==========================================

let lastScroll = 0;
const header = document.querySelector('.header');

window.addEventListener('scroll', () => {
    const currentScroll = window.pageYOffset;

    if (currentScroll > lastScroll && currentScroll > 100) {
        // Scrolling down
        header.style.transform = 'translateY(-100%)';
    } else {
        // Scrolling up
        header.style.transform = 'translateY(0)';
    }

    lastScroll = currentScroll;
});

// ==========================================
// Add CSS animations dynamically
// ==========================================

const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(400px);
            opacity: 0;
        }
    }

    .header {
        transition: transform 0.3s ease;
    }

    .cart-badge {
        transition: transform 0.2s ease;
    }
`;
document.head.appendChild(style);

// ==========================================
// Console Message
// ==========================================

console.log('%c🛒 TechStore E-commerce Demo', 'color: #2563eb; font-size: 20px; font-weight: bold;');
console.log('%cKészítette: Szterszky Krisztián - Webfejlesztő', 'color: #666; font-size: 12px;');
console.log('%cTeljes funkcionalitással rendelkező webshop prototípus', 'color: #999; font-size: 11px;');
