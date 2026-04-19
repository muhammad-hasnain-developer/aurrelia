<?php
/**
 * AURELIA - Header Template
 * Cosmetics, Undergarments & Baskets Store
 */
require_once 'config.php';

// Get cart and wishlist counts
$cartCount = getCartCount();
$wishlistCount = getWishlistCount();

// Get categories for mega menu
$db->query("SELECT * FROM categories WHERE parent_id IS NULL AND is_active = 1 ORDER BY sort_order");
$mainCategories = $db->resultSet();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <meta name="theme-color" content="#8B1E3F">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="format-detection" content="telephone=no">
    
    <!-- Performance: DNS Prefetch -->
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    <link rel="dns-prefetch" href="https://fonts.gstatic.com">
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">
    
    <!-- Preconnect to critical domains -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <meta name="description" content="<?php echo getSetting('meta_description'); ?>">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' | ' . SITE_NAME : getSetting('meta_title'); ?></title>
    
    <!-- Critical CSS Inline (Load fast) -->
    <style>
        /* Critical CSS for above-the-fold content */
        *,*::before,*::after{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;font-family:'Poppins',sans-serif;line-height:1.5}a{text-decoration:none}
    </style>
    
    <!-- Normal CSS Loading - Fast & Reliable -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS - Local file loads faster -->
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/style.css">
    
    <?php if (isset($extraCSS)): ?>
    <?php echo $extraCSS; ?>
    <?php endif; ?>
</head>
<body>
    <!-- Skip to main content -->
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <!-- Search Overlay -->
    <div class="search-overlay">
        <button class="search-overlay-close"><i class="fas fa-times"></i></button>
        <div class="search-overlay-content">
            <form class="search-overlay-form" action="shop.php" method="GET">
                <input type="text" name="search" placeholder="Search for products..." autocomplete="off">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
        </div>
    </div>

    <!-- Header -->
    <header class="header">
        <!-- Header Top -->
        <div class="header-top">
            <div class="container">
                <div class="header-top-content">
                    <div class="header-top-left">
                        <span><i class="fas fa-phone"></i> <?php echo getSetting('site_phone'); ?></span>
                        <span><i class="fas fa-envelope"></i> <?php echo getSetting('site_email'); ?></span>
                    </div>
                    <div class="header-top-right">
                        <?php if (isLoggedIn()): ?>
                            <?php if (isAdmin()): ?>
                                <a href="admin/" class="admin-link"><i class="fas fa-cog"></i> Admin Dashboard</a>
                            <?php endif; ?>
                            <a href="account.php">My Account</a>
                            <a href="logout.php">Logout</a>
                        <?php else: ?>
                            <a href="login.php">Login</a>
                            <a href="register.php">Register</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Header Main -->
        <div class="header-main">
            <div class="container">
                <div class="header-content">
                    <!-- Logo -->
                    <a href="index.php" class="logo"><?php echo SITE_NAME; ?></a>
                    
                    <!-- Main Navigation -->
                    <nav class="main-nav">
                        <ul>
                            <li><a href="index.php" class="<?php echo $currentPage === 'home' ? 'active' : ''; ?>">Home</a></li>
                            <li class="has-mega-menu">
                                <a href="shop.php?category=cosmetics" class="<?php echo $currentPage === 'cosmetics' ? 'active' : ''; ?>">Cosmetics <i class="fas fa-chevron-down" style="font-size: 10px;"></i></a>
                                <!-- Mega Menu for Cosmetics -->
                                <div class="mega-menu">
                                    <div class="container">
                                        <div class="mega-menu-content">
                                            <div class="mega-menu-column">
                                                <h4>Makeup</h4>
                                                <ul>
                                                    <li><a href="shop.php?category=makeup">All Makeup</a></li>
                                                    <li><a href="shop.php?search=lipstick">Lipsticks</a></li>
                                                    <li><a href="shop.php?search=foundation">Foundations</a></li>
                                                    <li><a href="shop.php?search=eyeshadow">Eye Products</a></li>
                                                </ul>
                                            </div>
                                            <div class="mega-menu-column">
                                                <h4>Skincare</h4>
                                                <ul>
                                                    <li><a href="shop.php?category=skincare">All Skincare</a></li>
                                                    <li><a href="shop.php?search=face+wash">Face Wash</a></li>
                                                    <li><a href="shop.php?search=serum">Serums</a></li>
                                                    <li><a href="shop.php?search=cream">Creams</a></li>
                                                </ul>
                                            </div>
                                            <div class="mega-menu-column">
                                                <h4>Other</h4>
                                                <ul>
                                                    <li><a href="shop.php?category=hair-care">Hair Care</a></li>
                                                    <li><a href="shop.php?category=fragrances">Fragrances</a></li>
                                                </ul>
                                            </div>
                                            <div class="mega-menu-column">
                                                <div class="mega-menu-featured">
                                                    <img src="<?php echo ASSETS_URL; ?>/images/mega-cosmetics.jpg" alt="Cosmetics" onerror="this.src='<?php echo ASSETS_URL; ?>/images/placeholder.jpg'">
                                                    <div class="mega-menu-featured-content">
                                                        <h5>New Arrivals</h5>
                                                        <span>Shop Now</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                            <li class="has-mega-menu">
                                <a href="shop.php?category=undergarments" class="<?php echo $currentPage === 'undergarments' ? 'active' : ''; ?>">Undergarments <i class="fas fa-chevron-down" style="font-size: 10px;"></i></a>
                                <div class="mega-menu">
                                    <div class="container">
                                        <div class="mega-menu-content">
                                            <div class="mega-menu-column">
                                                <h4>Bras</h4>
                                                <ul>
                                                    <li><a href="shop.php?category=bras">All Bras</a></li>
                                                    <li><a href="shop.php?search=t-shirt+bra">T-Shirt Bras</a></li>
                                                    <li><a href="shop.php?search=push+up">Push Up</a></li>
                                                    <li><a href="shop.php?search=sports+bra">Sports Bras</a></li>
                                                </ul>
                                            </div>
                                            <div class="mega-menu-column">
                                                <h4>Panties</h4>
                                                <ul>
                                                    <li><a href="shop.php?category=panties">All Panties</a></li>
                                                    <li><a href="shop.php?search=bikini">Bikini</a></li>
                                                    <li><a href="shop.php?search=hipster">Hipster</a></li>
                                                    <li><a href="shop.php?search=thong">Thongs</a></li>
                                                </ul>
                                            </div>
                                            <div class="mega-menu-column">
                                                <h4>Sets & More</h4>
                                                <ul>
                                                    <li><a href="shop.php?category=lingerie-sets">Lingerie Sets</a></li>
                                                    <li><a href="shop.php?category=shapewear">Shapewear</a></li>
                                                </ul>
                                            </div>
                                            <div class="mega-menu-column">
                                                <div class="mega-menu-featured">
                                                    <img src="<?php echo ASSETS_URL; ?>/images/mega-undergarments.jpg" alt="Undergarments" onerror="this.src='<?php echo ASSETS_URL; ?>/images/placeholder.jpg'">
                                                    <div class="mega-menu-featured-content">
                                                        <h5>Elegance</h5>
                                                        <span>Shop Now</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                            <li><a href="shop.php?category=baskets" class="<?php echo $currentPage === 'baskets' ? 'active' : ''; ?>">Baskets</a></li>
                            <li><a href="shop.php?collection=new" class="<?php echo $currentPage === 'new' ? 'active' : ''; ?>">New</a></li>
                            <li><a href="contact.php" class="<?php echo $currentPage === 'contact' ? 'active' : ''; ?>">Contact</a></li>
                        </ul>
                    </nav>
                    
                    <!-- Header Actions -->
                    <div class="header-actions">
                        <a href="#" class="header-action search-toggle">
                            <i class="fas fa-search"></i>
                        </a>
                        <a href="wishlist.php" class="header-action">
                            <i class="far fa-heart"></i>
                            <?php if ($wishlistCount > 0): ?>
                            <span class="badge wishlist-count"><?php echo $wishlistCount; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="cart.php" class="header-action">
                            <i class="fas fa-shopping-bag"></i>
                            <span class="badge cart-count" style="<?php echo $cartCount > 0 ? '' : 'display:none;'; ?>"><?php echo $cartCount; ?></span>
                        </a>
                        <?php if (isLoggedIn()): ?>
                        <a href="account.php" class="header-action">
                            <i class="far fa-user"></i>
                        </a>
                        <?php endif; ?>
                        <button class="header-action mobile-menu-toggle d-lg-none">
                            <i class="fas fa-bars"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Mobile Menu -->
    <div class="mobile-menu">
        <button class="mobile-menu-close"><i class="fas fa-times"></i></button>
        <div class="mobile-menu-content">
            <nav class="mobile-nav">
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="shop.php?category=cosmetics">Cosmetics</a></li>
                    <li><a href="shop.php?category=undergarments">Undergarments</a></li>
                    <li><a href="shop.php?category=baskets">Baskets</a></li>
                    <li><a href="shop.php?collection=new">New Arrivals</a></li>
                    <li><a href="shop.php?collection=featured">Featured</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </nav>
        </div>
    </div>

    <!-- Spacer for fixed header -->
    <div style="height: 140px;"></div>

    <!-- Flash Messages -->
    <div class="container mt-3">
        <?php displayFlashMessage(); ?>
    </div>
