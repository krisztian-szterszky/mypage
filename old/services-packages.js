/**
 * Service Packages JavaScript
 * Handles tab switching, package loading, and modals
 */

let currentCategory = 'va';
let allPackages = [];
let selectedPackages = [];
const isEnglishPage = window.location.pathname.includes('/en/');
const apiBase = isEnglishPage ? '../api' : 'api';

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    initializeTabs();
    loadPackages(currentCategory);
    initializeModals();
    initializeComparison();

    // Handle URL hash (e.g., #wordpress-website)
    if (window.location.hash) {
        const hashCategory = window.location.hash.substring(1);
        if (hashCategory) {
            switchTab(hashCategory);
        }
    }
});

// Tab Switching
function initializeTabs() {
    const tabButtons = document.querySelectorAll('.tab-btn');

    tabButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const category = this.getAttribute('data-tab');
            switchTab(category);
        });
    });
}

function switchTab(category) {
    // Update active tab button
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });

    const activeBtn = document.querySelector(`[data-tab="${category}"]`);
    if (activeBtn) {
        activeBtn.classList.add('active');
    }

    // Update URL hash
    window.location.hash = category;

    // Load packages for this category
    currentCategory = category;
    loadPackages(category);

    // Track page view
    if (typeof fbq !== 'undefined') {
        fbq('track', 'ViewContent', {
            content_name: `Services - ${category}`,
            content_category: 'Services'
        });
    }
}

// Load Packages from API
async function loadPackages(category) {
    const container = document.getElementById('packages-container');

    // Show loading
    container.innerHTML = `
        <div class="loading-spinner-container">
            <div class="loading-spinner"></div>
            <p>Csomagok betöltése...</p>
        </div>
    `;

    try {
        const lang = document.documentElement.lang || 'hu';
        // Map category names
        const categoryMap = {
            'va': 'VA',
            'wordpress-website': 'WordPress_Website',
            'wordpress-webshop': 'WordPress_Webshop',
            'landing-page': 'Landing_Page',
            'custom-website': 'Custom_Website'
        };

        const apiCategory = categoryMap[category] || category;

        const response = await fetch(`${apiBase}/packages.php?category=${apiCategory}&lang=${encodeURIComponent(lang)}`);
        const data = await response.json();

        if (data.success && data.packages) {
            allPackages = data.packages;
            renderPackages(data.packages);
        } else {
            showError(data.message || 'Nem sikerült betölteni a csomagokat');
        }
    } catch (error) {
        console.error('Error loading packages:', error);
        showError('Hiba történt a csomagok betöltésekor');
    }
}

// Render Packages
function renderPackages(packages) {
    const container = document.getElementById('packages-container');

    if (!packages || packages.length === 0) {
        container.innerHTML = `
            <div class="no-packages">
                <i class="fas fa-inbox" style="font-size: 4rem; color: var(--light-gray); margin-bottom: 20px;"></i>
                <p style="font-size: 1.2rem; color: var(--secondary-dark);">
                    Ebben a kategóriában jelenleg nincsenek elérhető csomagok.
                </p>
            </div>
        `;
        return;
    }

    // Sort packages by sort_order
    packages.sort((a, b) => a.sort_order - b.sort_order);

    let html = '<div class="packages-grid">';

    packages.forEach(pkg => {
        const isFeatured = pkg.is_featured == 1;
        const hasBadge = pkg.highlight_badge && pkg.highlight_badge !== '0' && pkg.highlight_badge.trim() !== '';

        html += `
            <div class="package-card ${isFeatured ? 'featured' : ''}" data-package-id="${pkg.id}">
                ${hasBadge ? `<div class="package-badge">${pkg.highlight_badge}</div>` : ''}

                <div class="package-header">
                    <div class="package-tier">${pkg.tier}</div>
                    <h3 class="package-title">${pkg.title}</h3>
                    ${pkg.subtitle ? `<p class="package-subtitle">${pkg.subtitle}</p>` : ''}

                    <div class="package-pricing">
                        <div class="package-price">
                            ${formatPrice(pkg.price)}
                            <span class="package-price-unit">${pkg.price_unit || 'Ft'}</span>
                        </div>
                        ${pkg.price_period ? `<div class="package-period">${pkg.price_period}</div>` : ''}
                        ${pkg.hours_included ? `<div class="package-period">${pkg.hours_included} óra/hónap</div>` : ''}
                        ${pkg.project_duration ? `<div class="package-period">Fejlesztési idő: ${pkg.project_duration}</div>` : ''}
                    </div>

                    ${pkg.description ? `<p class="package-description">${pkg.description}</p>` : ''}
                </div>

                <div class="package-features">
                    ${renderFeatures(pkg.features)}
                </div>

                <div class="package-actions">
                    <button class="btn btn-primary" onclick="openQuoteModal(${pkg.id}, '${pkg.title}')">
                        <i class="fas fa-envelope"></i> Ajánlatot kérek
                    </button>
                    <button class="btn btn-secondary" onclick="togglePackageSelection(${pkg.id})">
                        <i class="fas fa-plus-circle"></i> Összehasonlításhoz
                    </button>
                </div>
            </div>
        `;
    });

    html += '</div>';
    container.innerHTML = html;
}

// Render Features
function renderFeatures(features) {
    if (!features || features.length === 0) {
        return '<p style="color: var(--secondary-dark); text-align: center;">Nincsenek részletek</p>';
    }

    // Group features by section
    const sections = {};
    features.forEach(feature => {
        const section = feature.section_name || 'Általános';
        if (!sections[section]) {
            sections[section] = [];
        }
        sections[section].push(feature);
    });

    let html = '';

    Object.keys(sections).forEach(sectionName => {
        html += `<div class="feature-section">`;
        html += `<div class="feature-section-title">${sectionName}</div>`;

        sections[sectionName].forEach(feature => {
            const isIncluded = feature.is_included == 1;
            const icon = isIncluded ? 'fa-check-circle' : 'fa-times-circle';

            html += `
                <div class="feature-item ${!isIncluded ? 'not-included' : ''}">
                    <i class="fas ${icon}"></i>
                    <div class="feature-text">
                        <div class="feature-name">${feature.feature_name}</div>
                        ${feature.feature_value ? `<div class="feature-value">${feature.feature_value}</div>` : ''}
                    </div>
                </div>
            `;
        });

        html += `</div>`;
    });

    return html;
}

// Format Price
function formatPrice(price) {
    return new Intl.NumberFormat('hu-HU', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(price);
}

// Show Error
function showError(message) {
    const container = document.getElementById('packages-container');
    container.innerHTML = `
        <div class="error-message" style="text-align: center; padding: 60px 20px;">
            <i class="fas fa-exclamation-triangle" style="font-size: 4rem; color: #e74c3c; margin-bottom: 20px;"></i>
            <p style="font-size: 1.2rem; color: var(--secondary-dark);">${message}</p>
            <button class="btn btn-primary" onclick="loadPackages(currentCategory)" style="margin-top: 20px;">
                <i class="fas fa-redo"></i> Újrapróbálás
            </button>
        </div>
    `;
}

// Modal Management
function initializeModals() {
    // Close modals when clicking on X or outside
    document.querySelectorAll('.modal-close').forEach(closeBtn => {
        closeBtn.addEventListener('click', function() {
            this.closest('.modal').classList.remove('show');
        });
    });

    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('show');
            }
        });
    });

    // Initialize quote form
    const quoteForm = document.getElementById('quote-form');
    if (quoteForm) {
        quoteForm.addEventListener('submit', handleQuoteSubmit);
    }
}

// Open Quote Modal
function openQuoteModal(packageId, packageName) {
    const modal = document.getElementById('quote-modal');

    // Reset form
    document.getElementById('quote-form').reset();
    document.getElementById('quote-success').style.display = 'none';
    document.getElementById('quote-error').style.display = 'none';

    // Set package info
    document.getElementById('quote-package-id').value = packageId;
    document.getElementById('quote-package-name').value = packageName;
    document.getElementById('quote-package-display').value = packageName;

    // Show modal
    modal.classList.add('show');

    // Track event
    if (typeof fbq !== 'undefined') {
        fbq('track', 'InitiateCheckout', {
            content_name: packageName,
            content_category: currentCategory
        });
    }
}

function closeQuoteModal() {
    document.getElementById('quote-modal').classList.remove('show');
}

// Handle Quote Form Submit
async function handleQuoteSubmit(e) {
    e.preventDefault();

    const form = e.target;
    const formData = new FormData(form);

    // Disable submit button
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Küldés...';

    try {
        const response = await fetch(`${apiBase}/quote-request.php`, {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            // Show success message
            document.getElementById('quote-form').style.display = 'none';
            document.getElementById('quote-success').style.display = 'block';

            // Track conversion
            if (typeof fbq !== 'undefined') {
                fbq('track', 'Lead', {
                    content_name: formData.get('package_name'),
                    content_category: currentCategory
                });
            }

            // Close modal after 3 seconds
            setTimeout(() => {
                closeQuoteModal();
                document.getElementById('quote-form').style.display = 'block';
                document.getElementById('quote-success').style.display = 'none';
            }, 3000);
        } else {
            // Show error message
            document.getElementById('quote-error').style.display = 'block';
            document.getElementById('quote-error').querySelector('p').textContent =
                data.message || 'Hiba történt az űrlap elküldése során.';
        }
    } catch (error) {
        console.error('Error submitting quote:', error);
        document.getElementById('quote-error').style.display = 'block';
    } finally {
        // Re-enable submit button
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    }
}

// Comparison Functionality
function initializeComparison() {
    const toggleBtn = document.getElementById('toggle-comparison');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', openComparisonModal);
    }
}

function togglePackageSelection(packageId) {
    const index = selectedPackages.indexOf(packageId);

    if (index > -1) {
        selectedPackages.splice(index, 1);
    } else {
        if (selectedPackages.length >= 3) {
            alert('Maximum 3 csomagot hasonlíthatsz össze egyszerre!');
            return;
        }
        selectedPackages.push(packageId);
    }

    updateComparisonButtons();
}

function updateComparisonButtons() {
    // Update button text/icon for selected packages
    document.querySelectorAll('.package-card').forEach(card => {
        const packageId = parseInt(card.getAttribute('data-package-id'));
        const btn = card.querySelector('.btn-secondary');

        if (selectedPackages.includes(packageId)) {
            btn.innerHTML = '<i class="fas fa-check-circle"></i> Kiválasztva';
            btn.style.background = 'var(--accent-yellow)';
            btn.style.color = 'var(--primary-dark)';
            btn.style.borderColor = 'var(--accent-yellow)';
        } else {
            btn.innerHTML = '<i class="fas fa-plus-circle"></i> Összehasonlításhoz';
            btn.style.background = '';
            btn.style.color = '';
            btn.style.borderColor = '';
        }
    });
}

function openComparisonModal() {
    if (selectedPackages.length < 2) {
        alert('Kérlek, válassz ki legalább 2 csomagot az összehasonlításhoz!');
        return;
    }

    const modal = document.getElementById('comparison-modal');
    const container = document.getElementById('comparison-container');

    // Get selected package data
    const packagesToCompare = allPackages.filter(pkg => selectedPackages.includes(pkg.id));

    // Render comparison table
    container.innerHTML = renderComparisonTable(packagesToCompare);

    // Show modal
    modal.classList.add('show');
}

function renderComparisonTable(packages) {
    if (packages.length === 0) return '<p>Nincs összehasonlítható csomag.</p>';

    let html = '<div style="overflow-x: auto;"><table class="comparison-table"><thead><tr>';
    html += '<th>Jellemző</th>';

    packages.forEach(pkg => {
        html += `<th>${pkg.title}<br><small style="font-weight: 400;">${formatPrice(pkg.price)} ${pkg.price_unit}</small></th>`;
    });

    html += '</tr></thead><tbody>';

    // Collect all unique features
    const allFeatures = new Set();
    packages.forEach(pkg => {
        if (pkg.features) {
            pkg.features.forEach(f => allFeatures.add(f.feature_name));
        }
    });

    // Render rows for each feature
    allFeatures.forEach(featureName => {
        html += '<tr>';
        html += `<td><strong>${featureName}</strong></td>`;

        packages.forEach(pkg => {
            const feature = pkg.features ? pkg.features.find(f => f.feature_name === featureName) : null;

            if (feature) {
                if (feature.is_included == 1) {
                    const value = feature.feature_value || '';
                    html += `<td><i class="fas fa-check-circle feature-check"></i> ${value}</td>`;
                } else {
                    html += '<td><i class="fas fa-times-circle feature-cross"></i></td>';
                }
            } else {
                html += '<td><i class="fas fa-times-circle feature-cross"></i></td>';
            }
        });

        html += '</tr>';
    });

    html += '</tbody></table></div>';

    return html;
}

// Export functions to global scope
window.openQuoteModal = openQuoteModal;
window.closeQuoteModal = closeQuoteModal;
window.togglePackageSelection = togglePackageSelection;
