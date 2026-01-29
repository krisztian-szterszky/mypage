<!DOCTYPE html>
<html lang="hu">
<head>
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','GTM-5CP722H9');</script>
    <!-- End Google Tag Manager -->

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Szolgáltatási csomagok - Virtuális asszisztencia, webfejlesztés, és egyedi megoldások kisvállalkozásoknak. Átlátható árak, professzionális minőség.">
    <meta name="author" content="Szterszky Krisztián">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://szterszkykrisztian.hu/szolgaltatasok.php">
    <meta property="og:title" content="Szolgáltatások - Szterszky Krisztián">
    <meta property="og:description" content="Virtuális asszisztencia és webfejlesztési szolgáltatások minden igényre. Light, Medium és Premium csomagok.">
    <meta property="og:image" content="https://szterszkykrisztian.hu/images/og-image.jpg">

    <!-- Canonical URL -->
    <link rel="canonical" href="https://szterszkykrisztian.hu/szolgaltatasok.php">

    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="32x32" href="favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">

    <title>Szolgáltatások - Szterszky Krisztián</title>

    <!-- CSS -->
    <link rel="stylesheet" href="style.css?v=1.8">
    <link rel="stylesheet" href="services-packages.css?v=1.6">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

</head>
<body>
    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-5CP722H9"
    height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->

    <!-- Scroll Progress Bar -->
    <div class="scroll-progress-bar"></div>

    <!-- Navigation -->
    <?php include 'includes/navigation.php'; ?>

    <!-- Hero Section -->
    <section class="services-hero">
        <div class="container">
            <h1 class="services-hero-title">Szolgáltatási Csomagok</h1>
            <p class="services-hero-subtitle">Válaszd ki az igényeidhez illő megoldást</p>
            <p class="services-hero-description">
                Átlátható árazás, professzionális minőség, rugalmas csomagok<br>
                <strong>Minden csomag tartalmaz ingyenes konzultációt!</strong>
            </p>
        </div>
    </section>

    <!-- Services Tabs -->
    <section class="services-packages">
        <div class="container">
            <!-- Tab Navigation -->
            <div class="services-tabs">
                <button class="tab-btn active" data-tab="va">
                    <i class="fas fa-user-tie"></i>
                    <span>Virtuális Asszisztencia</span>
                </button>
                <button class="tab-btn" data-tab="wordpress-website">
                    <i class="fas fa-laptop-code"></i>
                    <span>WordPress Weboldal</span>
                </button>
                <button class="tab-btn" data-tab="wordpress-webshop">
                    <i class="fas fa-shopping-cart"></i>
                    <span>WordPress Webshop</span>
                </button>
                <button class="tab-btn" data-tab="landing-page">
                    <i class="fas fa-file-alt"></i>
                    <span>Landing Page</span>
                </button>
                <button class="tab-btn" data-tab="custom-website">
                    <i class="fas fa-code"></i>
                    <span>Egyedi Weboldal</span>
                </button>
            </div>

            <!-- Tab Content -->
            <div id="packages-container">
                <div class="loading-spinner-container">
                    <div class="loading-spinner"></div>
                    <p>Csomagok betöltése...</p>
                </div>
            </div>

            <!-- Comparison Button -->
            <div class="comparison-section">
                <button id="toggle-comparison" class="btn btn-secondary">
                    <i class="fas fa-balance-scale"></i> Csomagok Összehasonlítása
                </button>
            </div>
        </div>
    </section>

    <!-- Comparison Modal -->
    <div id="comparison-modal" class="modal">
        <div class="modal-content comparison-modal-content">
            <span class="modal-close">&times;</span>
            <h2 class="modal-title">Csomagok Összehasonlítása</h2>
            <div id="comparison-container"></div>
        </div>
    </div>

    <!-- Quote Request Modal -->
    <div id="quote-modal" class="modal">
        <div class="modal-content quote-modal-content">
            <span class="modal-close">&times;</span>
            <h2 class="modal-title">Ajánlatkérés</h2>
            <p class="modal-subtitle">Kérem, töltse ki az alábbi űrlapot, és hamarosan felveszem Önnel a kapcsolatot!</p>

            <form id="quote-form" class="quote-form">
                <input type="hidden" id="quote-package-id" name="package_id">
                <input type="hidden" id="quote-package-name" name="package_name">

                <div class="form-group">
                    <label for="quote-package-display">Kiválasztott csomag:</label>
                    <input type="text" id="quote-package-display" readonly class="form-control-readonly">
                </div>

                <div class="form-group">
                    <label for="quote-name">Név <span class="required">*</span></label>
                    <input type="text" id="quote-name" name="name" required class="form-control">
                </div>

                <div class="form-group">
                    <label for="quote-email">Email <span class="required">*</span></label>
                    <input type="email" id="quote-email" name="email" required class="form-control">
                </div>

                <div class="form-group">
                    <label for="quote-phone">Telefonszám</label>
                    <input type="tel" id="quote-phone" name="phone" class="form-control">
                </div>

                <div class="form-group">
                    <label for="quote-company">Cégnév</label>
                    <input type="text" id="quote-company" name="company" class="form-control">
                </div>

                <div class="form-group">
                    <label for="quote-message">Üzenet / Kiegészítő információk</label>
                    <textarea id="quote-message" name="message" rows="5" class="form-control"></textarea>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeQuoteModal()">Mégse</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Ajánlatkérés Küldése
                    </button>
                </div>
            </form>

            <div id="quote-success" class="alert alert-success" style="display: none;">
                <i class="fas fa-check-circle"></i>
                <p><strong>Köszönöm!</strong> Az ajánlatkérését sikeresen elküldtem. Hamarosan felveszem Önnel a kapcsolatot!</p>
            </div>

            <div id="quote-error" class="alert alert-error" style="display: none;">
                <i class="fas fa-exclamation-circle"></i>
                <p>Sajnálom, hiba történt az űrlap elküldése során. Kérem, próbálja újra később.</p>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="script.js"></script>
    <script src="services-packages.js?v=1.0"></script>
</body>
</html>
