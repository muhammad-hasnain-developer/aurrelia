<?php
/**
 * LUXEHOME - About Us Page
 */
require_once 'includes/config.php';

$pageTitle = 'About Us';
$currentPage = 'about';

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">About Us</span>
        </div>
        <h1 class="page-title">About LUXEHOME</h1>
    </div>
</section>

<!-- About Section -->
<section class="section">
    <div class="container">
        <div class="about-content">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="about-image">
                        <img src="<?php echo ASSETS_URL; ?>/images/about-us.jpg" alt="About LUXEHOME">
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="about-text">
                        <span class="section-subtitle">Our Story</span>
                        <h2>Luxury Living Redefined</h2>
                        <p>Founded in 2020, LUXEHOME was born from a passion for elegant, high-quality home decor and furniture. We believe that your home should be a reflection of your personal style and a sanctuary where you can escape the everyday.</p>
                        <p>Our curated collection features premium pieces from artisans and designers around the world, each selected for their exceptional craftsmanship, timeless design, and attention to detail.</p>
                        <p>From statement furniture to subtle accents, every item in our collection is chosen to help you create a space that is uniquely yours.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Mission & Vision -->
<section class="section section-bg">
    <div class="container">
        <div class="row">
            <div class="col-md-6">
                <div class="mission-card">
                    <i class="fas fa-bullseye"></i>
                    <h3>Our Mission</h3>
                    <p>To provide discerning homeowners with exceptional quality home furnishings that combine timeless elegance with modern functionality, creating spaces that inspire and delight.</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="mission-card">
                    <i class="fas fa-eye"></i>
                    <h3>Our Vision</h3>
                    <p>To become the premier destination for luxury home decor, known for our impeccable taste, exceptional service, and commitment to sustainability and ethical sourcing.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Values -->
<section class="section">
    <div class="container">
        <span class="section-subtitle">What Drives Us</span>
        <h2 class="section-title">Our Core Values</h2>
        
        <div class="values-grid">
            <div class="value-card">
                <i class="fas fa-gem"></i>
                <h4>Quality First</h4>
                <p>We never compromise on quality. Every product meets our rigorous standards for materials, craftsmanship, and durability.</p>
            </div>
            <div class="value-card">
                <i class="fas fa-leaf"></i>
                <h4>Sustainability</h4>
                <p>We're committed to eco-friendly practices, sourcing sustainable materials and minimizing our environmental impact.</p>
            </div>
            <div class="value-card">
                <i class="fas fa-hand-sparkles"></i>
                <h4>Ethical Sourcing</h4>
                <p>We partner with artisans and manufacturers who share our commitment to fair labor practices and ethical production.</p>
            </div>
            <div class="value-card">
                <i class="fas fa-headset"></i>
                <h4>Exceptional Service</h4>
                <p>Our dedicated team is here to ensure your experience with us is seamless, from browsing to delivery and beyond.</p>
            </div>
        </div>
    </div>
</section>

<!-- Team -->
<section class="section section-bg">
    <div class="container">
        <span class="section-subtitle">Meet the Team</span>
        <h2 class="section-title">The People Behind LUXEHOME</h2>
        
        <div class="team-grid">
            <div class="team-card">
                <div class="team-image">
                    <img src="<?php echo ASSETS_URL; ?>/images/team/team-1.jpg" alt="Sophia Anderson">
                </div>
                <h4>Sophia Anderson</h4>
                <span>Founder & Creative Director</span>
                <p>With over 15 years in interior design, Sophia curates our collection with an eye for timeless elegance.</p>
            </div>
            <div class="team-card">
                <div class="team-image">
                    <img src="<?php echo ASSETS_URL; ?>/images/team/team-2.jpg" alt="Marcus Chen">
                </div>
                <h4>Marcus Chen</h4>
                <span>Head of Procurement</span>
                <p>Marcus sources the finest materials and partners with artisans from around the globe.</p>
            </div>
            <div class="team-card">
                <div class="team-image">
                    <img src="<?php echo ASSETS_URL; ?>/images/team/team-3.jpg" alt="Isabella Rossi">
                </div>
                <h4>Isabella Rossi</h4>
                <span>Customer Experience Lead</span>
                <p>Isabella ensures every customer receives the exceptional service they deserve.</p>
            </div>
        </div>
    </div>
</section>

<style>
.about-image img {
    width: 100%;
    height: auto;
}

.about-text {
    padding-left: 50px;
}

.about-text h2 {
    font-size: 2rem;
    margin-bottom: 20px;
}

.about-text p {
    color: var(--color-gray);
    line-height: 1.8;
    margin-bottom: 20px;
}

.mission-card {
    text-align: center;
    padding: 40px;
    background: var(--color-white);
    border: 1px solid var(--color-gray-lighter);
}

.mission-card i {
    font-size: 48px;
    color: var(--color-gold);
    margin-bottom: 20px;
}

.mission-card h3 {
    font-size: 1.25rem;
    margin-bottom: 15px;
}

.mission-card p {
    color: var(--color-gray);
    line-height: 1.6;
}

.values-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 30px;
    margin-top: 40px;
}

.value-card {
    text-align: center;
    padding: 30px;
    background: var(--color-off-white);
}

.value-card i {
    font-size: 36px;
    color: var(--color-gold);
    margin-bottom: 20px;
}

.value-card h4 {
    font-size: 1rem;
    margin-bottom: 12px;
}

.value-card p {
    font-size: 13px;
    color: var(--color-gray);
    line-height: 1.6;
}

.team-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 40px;
    margin-top: 40px;
}

.team-card {
    text-align: center;
}

.team-image {
    width: 200px;
    height: 200px;
    margin: 0 auto 20px;
    border-radius: 50%;
    overflow: hidden;
}

.team-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.team-card h4 {
    font-size: 1.1rem;
    margin-bottom: 5px;
}

.team-card span {
    font-size: 12px;
    color: var(--color-gold);
    display: block;
    margin-bottom: 15px;
}

.team-card p {
    font-size: 13px;
    color: var(--color-gray);
    line-height: 1.6;
    max-width: 250px;
    margin: 0 auto;
}

@media (max-width: 992px) {
    .about-text {
        padding-left: 0;
        margin-top: 40px;
    }
    
    .values-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .team-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 576px) {
    .values-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include 'includes/footer.php'; ?>