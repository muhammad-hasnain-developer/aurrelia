/**
 * LUXEHOME - Main JavaScript
 * Premium Home & Decorative Products Store
 */

document.addEventListener('DOMContentLoaded', function() {
    // Smooth refresh / transition
    document.body.classList.remove('fade-out');

    // Initialize all components
    initHeader();
    initHeroSlider();
    initSearchOverlay();
    initMobileMenu();
    initCart();
    initWishlist();
    initQuickView();
    initProductGallery();
    initQuantitySelector();
    initCountdown();
    initTestimonialsSlider();
    initLazyLoad();
    initAnimations();
    initLiveSearch();
    initFilters();
    initProductCards();
});

window.addEventListener('beforeunload', function() {
    document.body.classList.add('fade-out');
});

/**
 * Header Scroll Effect
 */
function initHeader() {
    const header = document.querySelector('.header');
    if (!header) return;

    window.addEventListener('scroll', function() {
        if (window.scrollY > 100) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
    });
}

/**
 * Hero Slider
 */
function initHeroSlider() {
    const slider = document.querySelector('.hero-slider');
    if (!slider) return;

    const slides = slider.querySelectorAll('.hero-slide');
    const dots = slider.querySelectorAll('.hero-slider-dot');
    const prevBtn = slider.querySelector('.hero-slider-arrow.prev');
    const nextBtn = slider.querySelector('.hero-slider-arrow.next');

    if (!slides.length) return;

    if (slides.length === 1) {
        // Disable slider controls for single slide and keep always visible
        dots.forEach(dot => dot.style.display = 'none');
        if (prevBtn) prevBtn.classList.remove('hidden');
        if (nextBtn) nextBtn.classList.remove('hidden');
    }

    let currentSlide = 0;
    let slideInterval;
    let isPaused = false;

    function showSlide(index) {
        if (index < 0 || index >= slides.length) return;

        slides.forEach((slide, i) => {
            slide.classList.toggle('active', i === index);
            if (dots[i]) {
                dots[i].classList.toggle('active', i === index);
            }
        });

        currentSlide = index;
    }

    function nextSlide() {
        const next = (currentSlide + 1) % slides.length;
        showSlide(next);
    }

    function prevSlide() {
        const prev = (currentSlide - 1 + slides.length) % slides.length;
        showSlide(prev);
    }

    function startAutoplay() {
        if (slideInterval || isPaused || slides.length <= 1) return;
        slideInterval = setInterval(nextSlide, 5000);
    }

    function stopAutoplay() {
        if (slideInterval) {
            clearInterval(slideInterval);
            slideInterval = null;
        }
    }

    function pauseAutoplay() {
        isPaused = true;
        stopAutoplay();
    }

    function resumeAutoplay() {
        if (!isPaused) return;
        isPaused = false;
        startAutoplay();
    }

    // Start with first slide
    showSlide(0);

    // Event listeners
    if (prevBtn) prevBtn.addEventListener('click', () => {
        stopAutoplay();
        prevSlide();
        startAutoplay();
    });

    if (nextBtn) nextBtn.addEventListener('click', () => {
        stopAutoplay();
        nextSlide();
        startAutoplay();
    });

    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            stopAutoplay();
            showSlide(index);
            startAutoplay();
        });
    });

    // Non-stop continuous slider - never pause
    // Removed mouseenter/mouseleave and visibilitychange listeners

    document.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight') {
            stopAutoplay(); nextSlide(); startAutoplay();
        }
        if (e.key === 'ArrowLeft') {
            stopAutoplay(); prevSlide(); startAutoplay();
        }
    });

    // Start autoplay
    startAutoplay();
}

/**
 * Search Overlay
 */
function initSearchOverlay() {
    const searchToggle = document.querySelector('.search-toggle');
    const searchOverlay = document.querySelector('.search-overlay');
    const searchClose = document.querySelector('.search-overlay-close');

    if (searchToggle) searchToggle.addEventListener('click', () => {
        if (searchOverlay) searchOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';
        setTimeout(() => {
            var input = searchOverlay ? searchOverlay.querySelector('input') : null;
            if (input) input.focus();
        }, 300);
    });

    if (searchClose) searchClose.addEventListener('click', closeSearchOverlay);
    
    if (searchOverlay) searchOverlay.addEventListener('click', (e) => {
        if (e.target === searchOverlay) {
            closeSearchOverlay();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && searchOverlay && searchOverlay.classList.contains('active')) {
            closeSearchOverlay();
        }
    });

    function closeSearchOverlay() {
        if (searchOverlay) searchOverlay.classList.remove('active');
        document.body.style.overflow = '';
    }
}

/**
 * Mobile Menu
 */
function initMobileMenu() {
    const menuToggle = document.querySelector('.mobile-menu-toggle');
    const mobileMenu = document.querySelector('.mobile-menu');
    const menuClose = document.querySelector('.mobile-menu-close');

    if (menuToggle) menuToggle.addEventListener('click', () => {
        if (mobileMenu) mobileMenu.classList.add('active');
        document.body.style.overflow = 'hidden';
    });

    if (menuClose) menuClose.addEventListener('click', () => {
        if (mobileMenu) mobileMenu.classList.remove('active');
        document.body.style.overflow = '';
    });
}

/**
 * Cart Functionality
 */
function initCart() {
    console.log('initCart called');
    // Use event delegation for add to cart
    document.addEventListener('click', function(e) {
        // Check for both .add-to-cart (cards) and .add-to-cart-btn (product page)
        const cartBtn = e.target.closest('.add-to-cart') || e.target.closest('.add-to-cart-btn');
        console.log('Click detected, cartBtn:', cartBtn);
        if (cartBtn) {
            console.log('Add to cart clicked, productId:', cartBtn.dataset.productId);
            e.preventDefault();
            e.stopPropagation();
            const productId = cartBtn.dataset.productId;
            
            // Get quantity from product page quantity selector if available
            let quantity = cartBtn.dataset.quantity || 1;
            const qtyInput = document.querySelector('.quantity-selector input[name="quantity"]');
            if (qtyInput) {
                quantity = qtyInput.value || 1;
            }
            
            if (!productId) {
                console.error('No product ID found for add to cart');
                return;
            }
            
            addToCart(productId, quantity, cartBtn);
        }
    });

    // Remove from cart (keep existing implementation for cart page)
    document.querySelectorAll('.remove-from-cart').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const itemId = this.dataset.itemId;
            removeFromCart(itemId);
        });
    });
}

function addToCart(productId, quantity, btn) {
    var originalText = '';
    if (btn) {
        originalText = btn.innerHTML;
        // Instant visual feedback - no spinner delay
        btn.innerHTML = '<i class="fas fa-check"></i> Added';
        btn.style.background = 'var(--color-gold)';
    }
    
    // Optimistic UI update - show success immediately
    var currentCount = parseInt(document.querySelector('.cart-count')?.textContent || '0');
    updateCartCount(currentCount + parseInt(quantity));
    showNotification('Product added to cart!', 'success');
    
    fetch('ajax/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=add&product_id=' + productId + '&quantity=' + quantity
    })
    .then(function(response) {
        return response.json();
    })
    .then(function(data) {
        if (data.success) {
            // Update with actual server count
            updateCartCount(data.cart_count);
        } else {
            // Revert on failure
            showNotification(data.message || 'Failed to add product', 'error');
            updateCartCount(currentCount);
        }
    })
    .catch(function(error) {
        console.error('Cart error:', error);
        showNotification('Error occurred. Please try again.', 'error');
        updateCartCount(currentCount);
    })
    .finally(function() {
        // Reset button quickly (300ms instead of 1000ms)
        if (btn) {
            setTimeout(function() {
                btn.innerHTML = originalText;
                btn.style.background = '';
            }, 300);
        }
    });
}

function removeFromCart(itemId) {
    fetch('ajax/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=remove&item_id=${itemId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCartCount(data.cart_count);
            var cartItem = document.querySelector(`[data-cart-item="${itemId}"]`);
            if (cartItem) cartItem.remove();
            updateCartTotals(data.subtotal, data.total);
            showNotification('Product removed from cart', 'success');
            
            // If no items left, reload page to show empty cart
            if (data.cart_count === 0) {
                location.reload();
            }
        } else {
            showNotification(data.message || 'Failed to remove item', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred. Please try again.', 'error');
    });
}

function updateCartQty(cartId, change) {
    const input = document.getElementById(`qty-${cartId}`);
    if (!input) return;
    
    const currentVal = parseInt(input.value) || 1;
    const newVal = currentVal + change;
    const maxVal = parseInt(input.max) || 999;
    
    if (newVal < 1 || newVal > maxVal) return;
    
    // Update input value immediately (optimistic UI)
    input.value = newVal;
    
    // Get cart item row for price calculations
    const cartItem = document.querySelector(`[data-cart-item="${cartId}"]`);
    const priceEl = cartItem ? cartItem.querySelector('.price-col .sale-price, .price-col') : null;
    const totalEl = cartItem ? cartItem.querySelector('.total-col') : null;
    
    // Calculate and update line total immediately
    if (priceEl && totalEl) {
        const priceText = priceEl.textContent || priceEl.innerText || '';
        const price = parseFloat(priceText.replace(/[^0-9.]/g, '')) || 0;
        const newTotal = price * newVal;
        totalEl.textContent = formatPrice(newTotal);
    }
    
    // Send AJAX request to update server
    const formData = new FormData();
    formData.append('cart_id', cartId);
    formData.append('quantity', newVal);
    formData.append('update_quantity', '1');
    
    fetch('cart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(() => {
        // Update cart totals via separate AJAX call
        return fetch('ajax/cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=get_totals'
        });
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update cart totals on page
            const subtotalEl = document.querySelector('.cart-subtotal');
            const totalEl = document.querySelector('.cart-total');
            const cartCountEl = document.querySelector('.cart-count');
            
            if (subtotalEl && data.subtotal) subtotalEl.textContent = formatPrice(data.subtotal);
            if (totalEl && data.total) totalEl.textContent = formatPrice(data.total);
            if (cartCountEl && data.cart_count !== undefined) {
                cartCountEl.textContent = data.cart_count;
                cartCountEl.style.display = data.cart_count > 0 ? 'flex' : 'none';
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        // Revert on error
        input.value = currentVal;
        showNotification('Failed to update quantity', 'error');
    });
}

function updateCartCount(count) {
    document.querySelectorAll('.cart-count').forEach(el => {
        el.textContent = count;
        el.style.display = count > 0 ? 'flex' : 'none';
    });
}

function updateCartTotals(subtotal, total) {
    var subtotalEl = document.querySelector('.cart-subtotal');
    var totalEl = document.querySelector('.cart-total');
    if (subtotalEl) subtotalEl.textContent = formatPrice(subtotal);
    if (totalEl) totalEl.textContent = formatPrice(total);
}

/**
 * Wishlist Functionality
 */
function initWishlist() {
    // Use event delegation for better reliability
    document.addEventListener('click', function(e) {
        const wishlistBtn = e.target.closest('.add-to-wishlist');
        if (wishlistBtn) {
            // If it's a link with href, allow navigation
            if (wishlistBtn.hasAttribute('href') && wishlistBtn.getAttribute('href') !== '#') {
                return; // Allow default navigation
            }
            
            e.preventDefault();
            e.stopPropagation();
            const productId = wishlistBtn.dataset.productId;
            
            if (!productId) {
                console.error('No product ID found for wishlist');
                return;
            }
            
            toggleWishlist(productId, wishlistBtn);
        }
    });
}

function toggleWishlist(productId, btn) {
    // Show loading state
    const originalHTML = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    btn.disabled = true;
    
    fetch('ajax/wishlist.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=toggle&product_id=${productId}`
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            updateWishlistCount(data.wishlist_count);
            
            if (data.action === 'added') {
                btn.classList.add('active');
                btn.innerHTML = '<i class="fas fa-heart"></i>';
                showNotification('Added to wishlist!', 'success');
            } else {
                btn.classList.remove('active');
                btn.innerHTML = '<i class="far fa-heart"></i>';
                showNotification('Removed from wishlist', 'info');
            }
        } else if (data.login_required) {
            btn.innerHTML = originalHTML;
            showNotification(data.message || 'Please login to use wishlist', 'info');
            setTimeout(() => {
                window.location.href = 'login.php';
            }, 2000);
        } else {
            btn.innerHTML = originalHTML;
            showNotification(data.message || 'Failed to update wishlist', 'error');
        }
    })
    .catch(error => {
        console.error('Wishlist error:', error);
        btn.innerHTML = originalHTML;
        btn.disabled = false;
        showNotification('An error occurred. Please try again.', 'error');
    })
    .finally(() => {
        btn.disabled = false;
    });
}

function updateWishlistCount(count) {
    document.querySelectorAll('.wishlist-count').forEach(el => {
        el.textContent = count;
        el.style.display = count > 0 ? 'flex' : 'none';
    });
}

/**
 * Quick View Modal
 */
function initQuickView() {
    // Use event delegation for better reliability
    document.addEventListener('click', function(e) {
        const quickViewBtn = e.target.closest('.quick-view-btn');
        if (quickViewBtn) {
            // If it's a link with href, allow navigation
            if (quickViewBtn.hasAttribute('href') && quickViewBtn.getAttribute('href') !== '#') {
                return; // Allow default navigation
            }
            
            e.preventDefault();
            e.stopPropagation();
            const productId = quickViewBtn.dataset.productId;
            
            if (!productId) {
                console.error('No product ID found for quick view');
                return;
            }
            
            openQuickView(productId);
        }
    });
}

function openQuickView(productId) {
    // Show loading
    showNotification('Loading product details...', 'info');
    
    fetch(`ajax/quickview.php?id=${productId}`)
    .then(response => {
        if (!response.ok) {
            throw new Error('Failed to load product details');
        }
        return response.text();
    })
    .then(html => {
        const modal = document.createElement('div');
        modal.className = 'quick-view-modal';
        modal.innerHTML = `
            <div class="quick-view-overlay"></div>
            <div class="quick-view-content">
                <button class="quick-view-close">&times;</button>
                ${html}
            </div>
        `;
        
        document.body.appendChild(modal);
        document.body.style.overflow = 'hidden';
        
        // Close modal events
        const closeModal = () => {
            modal.remove();
            document.body.style.overflow = '';
        };
        
        if (modal) {
            var closeBtn = modal.querySelector('.quick-view-close');
            var overlay = modal.querySelector('.quick-view-overlay');
            if (closeBtn) closeBtn.addEventListener('click', closeModal);
            if (overlay) overlay.addEventListener('click', closeModal);
            
            // ESC key to close
            const handleEscape = (e) => {
                if (e.key === 'Escape') {
                    closeModal();
                    document.removeEventListener('keydown', handleEscape);
                }
            };
            document.addEventListener('keydown', handleEscape);
        }
    })
    .catch(error => {
        console.error('Quick view error:', error);
        showNotification('Failed to load product details. Please try again.', 'error');
    });
}

/**
 * Product Gallery
 */
function initProductGallery() {
    const mainImage = document.querySelector('.product-main-image');
    const thumbnails = document.querySelectorAll('.product-thumbnail');

    thumbnails.forEach(thumb => {
        thumb.addEventListener('click', function() {
            const imageUrl = this.dataset.image;
            mainImage.src = imageUrl;
            
            thumbnails.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
        });
    });

    // Image zoom
    const zoomContainer = document.querySelector('.product-image-zoom');
    if (zoomContainer && mainImage) {
        zoomContainer.addEventListener('mousemove', function(e) {
            const rect = this.getBoundingClientRect();
            const x = (e.clientX - rect.left) / rect.width * 100;
            const y = (e.clientY - rect.top) / rect.height * 100;
            
            mainImage.style.transformOrigin = `${x}% ${y}%`;
            mainImage.style.transform = 'scale(2)';
        });

        zoomContainer.addEventListener('mouseleave', function() {
            mainImage.style.transform = 'scale(1)';
        });
    }
}

/**
 * Quantity Selector
 */
function initQuantitySelector() {
    document.querySelectorAll('.quantity-selector').forEach(selector => {
        const input = selector.querySelector('input');
        const decreaseBtn = selector.querySelector('.quantity-decrease');
        const increaseBtn = selector.querySelector('.quantity-increase');

        if (decreaseBtn) decreaseBtn.addEventListener('click', () => {
            const currentVal = parseInt(input.value) || 1;
            if (currentVal > 1) {
                input.value = currentVal - 1;
                input.dispatchEvent(new Event('change'));
            }
        });

        if (increaseBtn) increaseBtn.addEventListener('click', () => {
            const currentVal = parseInt(input.value) || 1;
            const maxVal = parseInt(input.max) || 99;
            if (currentVal < maxVal) {
                input.value = currentVal + 1;
                input.dispatchEvent(new Event('change'));
            }
        });
    });
}

/**
 * Countdown Timer
 */
function initCountdown() {
    document.querySelectorAll('.countdown').forEach(countdown => {
        const endDate = new Date(countdown.dataset.end).getTime();
        
        function updateCountdown() {
            const now = new Date().getTime();
            const distance = endDate - now;

            if (distance < 0) {
                countdown.innerHTML = '<div class="countdown-ended">Offer Ended</div>';
                return;
            }

            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            countdown.querySelector('.days .number').textContent = String(days).padStart(2, '0');
            countdown.querySelector('.hours .number').textContent = String(hours).padStart(2, '0');
            countdown.querySelector('.minutes .number').textContent = String(minutes).padStart(2, '0');
            countdown.querySelector('.seconds .number').textContent = String(seconds).padStart(2, '0');
        }

        updateCountdown();
        setInterval(updateCountdown, 1000);
    });
}

/**
 * Testimonials Slider
 */
function initTestimonialsSlider() {
    const slider = document.querySelector('.testimonials-slider');
    if (!slider) return;

    const slides = slider.querySelectorAll('.testimonial-card');
    let currentSlide = 0;

    function showSlide(index) {
        slides.forEach((slide, i) => {
            slide.style.display = i === index ? 'block' : 'none';
        });
    }

    showSlide(0);

    setInterval(() => {
        currentSlide = (currentSlide + 1) % slides.length;
        showSlide(currentSlide);
    }, 5000);
}

/**
 * Lazy Loading
 */
function initLazyLoad() {
    const lazyImages = document.querySelectorAll('img[data-src]');
    
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.removeAttribute('data-src');
                observer.unobserve(img);
            }
        });
    });

    lazyImages.forEach(img => imageObserver.observe(img));
}

/**
 * Scroll Animations
 */
function initAnimations() {
    const animatedElements = document.querySelectorAll('[data-aos]');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const delay = entry.target.dataset.aosDelay || 0;
                setTimeout(() => {
                    entry.target.classList.add('aos-animate');
                }, delay);
            }
        });
    }, { threshold: 0.1 });

    animatedElements.forEach(el => observer.observe(el));
}

/**
 * Live Search
 */
function initLiveSearch() {
    const searchInput = document.querySelector('.live-search-input');
    const searchResults = document.querySelector('.live-search-results');
    let searchTimeout;

    if (searchInput) searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();

        if (query.length < 2) {
            searchResults.innerHTML = '';
            searchResults.classList.remove('active');
            return;
        }

        searchTimeout = setTimeout(() => {
            fetch(`ajax/search.php?q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                displaySearchResults(data, searchResults);
            })
            .catch(error => console.error('Error:', error));
        }, 300);
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.live-search-container')) {
            if (searchResults) searchResults.classList.remove('active');
        }
    });
}

function displaySearchResults(results, container) {
    if (results.length === 0) {
        container.innerHTML = '<div class="search-no-results">No products found</div>';
    } else {
        container.innerHTML = results.map(product => `
            <a href="product.php?slug=${product.slug}" class="search-result-item">
                <img src="uploads/products/${product.featured_image}" alt="${product.name}">
                <div class="search-result-info">
                    <h4>${product.name}</h4>
                    <span class="price">${formatPrice(product.price)}</span>
                </div>
            </a>
        `).join('');
    }
    container.classList.add('active');
}

/**
 * Shop Filters
 */
function initFilters() {
    const filterForm = document.querySelector('.filter-form');
    
    if (filterForm) filterForm.addEventListener('change', function() {
        applyFilters();
    });

    // Price range slider
    const priceSlider = document.querySelector('.price-range-slider');
    if (priceSlider) {
        const minPrice = parseInt(priceSlider.dataset.min);
        const maxPrice = parseInt(priceSlider.dataset.max);
        
        // Simple range implementation
        const minInput = document.querySelector('.price-min');
        const maxInput = document.querySelector('.price-max');
        
        if (minInput) minInput.addEventListener('change', applyFilters);
        if (maxInput) maxInput.addEventListener('change', applyFilters);
    }
}

function applyFilters() {
    const form = document.querySelector('.filter-form');
    const formData = new FormData(form);
    const params = new URLSearchParams();

    formData.forEach((value, key) => {
        if (value) params.append(key, value);
    });

    fetch(`ajax/products.php?${params.toString()}`)
    .then(response => response.text())
    .then(html => {
        document.querySelector('.products-grid').innerHTML = html;
        initCart();
        initWishlist();
    })
    .catch(error => console.error('Error:', error));
}

/**
 * Utility Functions
 */
function formatPrice(price) {
    return '$' + parseFloat(price).toFixed(2);
}

function showNotification(message, type) {
    type = type || 'info';
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <span class="notification-message">${message}</span>
        <button class="notification-close">&times;</button>
    `;

    document.body.appendChild(notification);

    // Animate in
    setTimeout(() => notification.classList.add('show'), 10);

    // Auto remove
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }, 3000);

    // Close button
    var closeBtn = notification.querySelector('.notification-close');
    if (closeBtn) closeBtn.addEventListener('click', () => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    });
}

function showPopupAlert(options) {
    const { title = 'Notice', message = '', type = 'info', autoClose = false, delay = 3000 } = options || {};
    const existing = document.querySelector('.popup-alert-overlay');
    if (existing) existing.remove();

    const overlay = document.createElement('div');
    overlay.className = 'popup-alert-overlay';
    overlay.innerHTML = `
        <div class="popup-alert popup-${type}">
            <button class="popup-alert-close" aria-label="Close">&times;</button>
            <h3>${title}</h3>
            <p>${message}</p>
            <button class="popup-alert-ok">OK</button>
        </div>
    `;

    document.body.appendChild(overlay);
    setTimeout(() => overlay.classList.add('show'), 10);

    const closePopup = () => {
        overlay.classList.remove('show');
        setTimeout(() => overlay.remove(), 300);
    };

    overlay.querySelector('.popup-alert-close').addEventListener('click', closePopup);
    overlay.querySelector('.popup-alert-ok').addEventListener('click', closePopup);

    if (autoClose) {
        setTimeout(closePopup, delay);
    }
}

/**
 * AJAX Form Submissions
 */
document.querySelectorAll('form[data-ajax]').forEach(form => {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        var submitBtn = this.querySelector('[type="submit"]');
        var originalText = submitBtn ? submitBtn.textContent : '';
        
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Processing...';
        }

        fetch(this.action, {
            method: this.method || 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message || 'Success!', 'success');
                if (data.redirect) {
                    setTimeout(() => window.location.href = data.redirect, 1000);
                }
            } else {
                showNotification(data.message || 'An error occurred', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred', 'error');
        })
        .finally(() => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
        });
    });
});

/**
 * Newsletter Form
 */
var newsletterForm = document.querySelector('.newsletter-form');
if (newsletterForm) newsletterForm.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Subscribing...';
    submitBtn.disabled = true;
    
    const name = this.querySelector('input[name="name"]').value;
    const email = this.querySelector('input[type="email"]').value;
    
    fetch('ajax/newsletter.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `email=${encodeURIComponent(email)}&name=${encodeURIComponent(name)}`
    })
    .then(response => response.json())
    .then(data => {
        showNotification(data.message, data.success ? 'success' : 'error');
        if (data.success) {
            this.reset();
        }
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred. Please try again.', 'error');
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
});

/**
 * Mobile Enhancements
 */
function initMobileEnhancements() {
    // Close mobile menu when clicking outside
    document.addEventListener('click', function(e) {
        const mobileMenu = document.querySelector('.mobile-menu');
        const menuToggle = document.querySelector('.mobile-menu-toggle');
        
        if (mobileMenu && mobileMenu.classList.contains('active') && 
            !mobileMenu.contains(e.target) && 
            !menuToggle.contains(e.target)) {
            mobileMenu.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
    
    // Prevent zoom on input focus for iOS
    const inputs = document.querySelectorAll('input, select, textarea');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.setAttribute('autocomplete', 'off');
        });
    });
    
    // Add swipe to close mobile menu
    let startX = 0;
    let startY = 0;
    
    document.addEventListener('touchstart', function(e) {
        startX = e.touches[0].clientX;
        startY = e.touches[0].clientY;
    });
    
    document.addEventListener('touchend', function(e) {
        if (!document.querySelector('.mobile-menu.active')) return;
        
        const endX = e.changedTouches[0].clientX;
        const endY = e.changedTouches[0].clientY;
        const diffX = startX - endX;
        const diffY = startY - endY;
        
        // Swipe left to close menu
        if (Math.abs(diffX) > Math.abs(diffY) && diffX > 50) {
            const mobileMenu = document.querySelector('.mobile-menu');
            mobileMenu.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
    
    // Improve scroll performance on mobile
    let scrollTimer;
    window.addEventListener('scroll', function() {
        clearTimeout(scrollTimer);
        document.body.classList.add('scrolling');
        
        scrollTimer = setTimeout(function() {
            document.body.classList.remove('scrolling');
        }, 100);
    });
    
    // Add loading states for better UX
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            }
        });
    });
}

/**
 * Performance Optimizations
 */
function initPerformanceOptimizations() {
    // Lazy load images
    const images = document.querySelectorAll('img[data-src]');
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.classList.remove('lazy');
                observer.unobserve(img);
            }
        });
    });
    
    images.forEach(img => imageObserver.observe(img));
    
    // Debounce scroll events
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    // Optimize resize events
    window.addEventListener('resize', debounce(function() {
        // Handle resize events
        const vh = window.innerHeight * 0.01;
        document.documentElement.style.setProperty('--vh', `${vh}px`);
    }, 250));
}

// Initialize mobile enhancements
document.addEventListener('DOMContentLoaded', function() {
    initMobileEnhancements();
    initPerformanceOptimizations();
});

/**
 * Product Cards Functionality
 */
function initProductCards() {
    // Make product cards clickable (go to product detail)
    document.addEventListener('click', function(e) {
        // Don't navigate if clicking on add to cart button
        if (e.target.closest('.add-to-cart')) {
            e.preventDefault();
            return;
        }
        
        const productCard = e.target.closest('.product-card');
        if (productCard && !e.target.closest('.product-card-actions') && !e.target.closest('.product-card-quickview')) {
            // Find the product link
            const productLink = productCard.querySelector('.product-card-title a');
            if (productLink) {
                window.location.href = productLink.href;
            }
        }
    });
}

/**
 * Notification System
 */
function showNotification(message, type = 'info') {
    // Remove existing notifications
    const existingNotifications = document.querySelectorAll('.notification');
    existingNotifications.forEach(notification => notification.remove());

    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    
    // Set icon based on type
    let icon = 'fas fa-info-circle';
    if (type === 'success') icon = 'fas fa-check-circle';
    if (type === 'error') icon = 'fas fa-exclamation-circle';
    if (type === 'warning') icon = 'fas fa-exclamation-triangle';
    
    notification.innerHTML = `
        <div class="notification-content">
            <i class="${icon}"></i>
            <span>${message}</span>
        </div>
        <button class="notification-close">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    // Add to page
    document.body.appendChild(notification);
    
    // Show notification
    setTimeout(() => notification.classList.add('show'), 100);
    
    // Auto hide after 5 seconds
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }, 5000);
    
    // Close button functionality
    const closeBtn = notification.querySelector('.notification-close');
    closeBtn.addEventListener('click', () => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    });
}
