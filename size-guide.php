<?php
/**
 * AURELIA - Size Guide Page
 */
require_once 'includes/config.php';

$pageTitle = 'Size Guide';
$currentPage = 'size-guide';

include 'includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <h1 class="page-title">Size Guide</h1>
        <nav class="breadcrumb">
            <a href="index.php">Home</a>
            <span>/</span>
            <span>Size Guide</span>
        </nav>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="size-guide-intro">
            <h2>Find Your Perfect Fit</h2>
            <p>Size guides for cosmetics, undergarments, and baskets.</p>
        </div>

        <div class="size-guide-cards">
            <div class="size-card">
                <h3><i class="fas fa-female"></i> Bra Sizes</h3>
                <table class="size-table">
                    <tr><th>Band</th><th>Underbust (cm)</th></tr>
                    <tr><td>32</td><td>68-72</td></tr>
                    <tr><td>34</td><td>73-77</td></tr>
                    <tr><td>36</td><td>78-82</td></tr>
                    <tr><td>38</td><td>83-87</td></tr>
                    <tr><td>40</td><td>88-92</td></tr>
                </table>
                <p class="size-note">Cup = Bust - Band (A=1", B=2", C=3", D=4")</p>
            </div>

            <div class="size-card">
                <h3><i class="fas fa-female"></i> Panty Sizes</h3>
                <table class="size-table">
                    <tr><th>Size</th><th>Hip (cm)</th><th>Waist (cm)</th></tr>
                    <tr><td>S</td><td>88-92</td><td>60-66</td></tr>
                    <tr><td>M</td><td>93-97</td><td>67-73</td></tr>
                    <tr><td>L</td><td>98-102</td><td>74-80</td></tr>
                    <tr><td>XL</td><td>103-107</td><td>81-87</td></tr>
                </table>
            </div>

            <div class="size-card">
                <h3><i class="fas fa-box"></i> Basket Sizes</h3>
                <table class="size-table">
                    <tr><th>Size</th><th>Dimensions</th></tr>
                    <tr><td>Small</td><td>20x15x10 cm</td></tr>
                    <tr><td>Medium</td><td>30x22x15 cm</td></tr>
                    <tr><td>Large</td><td>40x30x20 cm</td></tr>
                    <tr><td>X-Large</td><td>50x35x25 cm</td></tr>
                </table>
            </div>
        </div>
    </div>
</section>

<style>
.size-guide-intro { text-align: center; margin-bottom: 50px; }
.size-guide-intro h2 { color: var(--color-primary); margin-bottom: 15px; }
.size-guide-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; }
.size-card { background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
.size-card h3 { color: var(--color-primary); margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
.size-table { width: 100%; border-collapse: collapse; }
.size-table th { background: var(--color-primary); color: #fff; padding: 12px; text-align: left; }
.size-table td { padding: 12px; border-bottom: 1px solid #eee; }
.size-note { font-size: 14px; color: #666; margin-top: 15px; }
</style>

<?php include 'includes/footer.php'; ?>
