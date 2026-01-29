<nav class="navbar" id="navbar">
    <div class="container">
        <ul class="nav-menu" id="nav-menu">
            <li><a href="index.html#hero" class="nav-link">Főoldal</a></li>
            <li><a href="index.html#about" class="nav-link">Rólam</a></li>
            <li><a href="index.html#services" class="nav-link">Szolgáltatások</a></li>
            <li><a href="szolgaltatasok.php" class="nav-link active">Csomagok</a></li>
            <li><a href="index.html#portfolio" class="nav-link">Portfólió</a></li>
            <li><a href="index.html#reviews" class="nav-link">Értékelések</a></li>
            <li><a href="blog/index.php" class="nav-link">Blog</a></li>
            <li><a href="index.html#appointments" class="nav-link">Időpontfoglalás</a></li>
            <li><a href="index.html#contact" class="nav-link">Kapcsolat</a></li>
        </ul>
        <div class="hamburger" id="hamburger">
            <span></span>
            <span></span>
            <span></span>
        </div>
    </div>
</nav>

<script>
// Hamburger menu toggle
document.addEventListener('DOMContentLoaded', function() {
    const hamburger = document.getElementById('hamburger');
    const navMenu = document.getElementById('nav-menu');

    if (hamburger) {
        hamburger.addEventListener('click', function() {
            navMenu.classList.toggle('active');
            hamburger.classList.toggle('active');
        });
    }

    // Close menu when clicking on a link
    const navLinks = document.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            navMenu.classList.remove('active');
            hamburger.classList.remove('active');
        });
    });
});
</script>
