# LUXEHOME - Premium E-Commerce Platform

A fully functional, production-ready e-commerce website for Home & Decorative Products with a modern, luxury sharp-edge design aesthetic.

![LUXEHOME Banner](assets/images/banner-1.jpg)

## Features

### Frontend
- **Home Page**: Hero slider, featured categories, trending products, new arrivals, best sellers, testimonials, newsletter, Instagram feed
- **Shop Page**: Product grid with advanced filters (price, category, color, material, ratings) and sorting options
- **Product Details**: Image gallery with zoom, product description, specifications, reviews & ratings, related products
- **Cart System**: Dynamic cart update with AJAX, quantity change, coupon system
- **Checkout System**: Guest checkout, address form, multiple payment options (COD, Bank Transfer, Stripe, PayPal)
- **User Dashboard**: Profile management, order history, wishlist, address book

### Admin Dashboard
- **Dashboard Overview**: Total sales, orders, customers, revenue charts
- **Product Management**: Add/edit/delete products, upload multiple images, categories & subcategories, stock management
- **Order Management**: Order status tracking (Pending, Processing, Shipped, Delivered), invoice generation
- **User Management**: Customers list, block/activate users
- **Marketing System**: Discount coupons, promo codes, email newsletter
- **Review System**: Approve/delete reviews
- **Reports & Analytics**: Sales reports, monthly earnings, product performance

### Advanced Features
- Live search (AJAX)
- Wishlist system
- Recently viewed products
- SEO optimized URLs
- Lazy loading for images
- Mobile responsive design
- Secure login with bcrypt hashing
- CSRF protection
- Admin role system

## Technology Stack

- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Libraries**: Font Awesome, Chart.js

## Design Philosophy

- **Sharp edges**: No border-radius on any elements
- **Color palette**: Black, White, Beige, Gold tones
- **Typography**: Cormorant Garamond (headings), Montserrat (body)
- **Luxury feel**: Minimal, elegant, premium aesthetic

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Composer (optional)

### Step 1: Clone/Download
```bash
cd /var/www/html
git clone <repository-url> luxehome
```

### Step 2: Create Database
```sql
CREATE DATABASE luxehome CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Step 3: Import Database Schema
```bash
mysql -u root -p luxehome < database.sql
```

### Step 4: Configure Database Connection
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'luxehome');
```

### Step 5: Set Permissions
```bash
chmod -R 755 uploads/
chmod -R 755 assets/images/
```

### Step 6: Access Website
- Frontend: `http://localhost/luxehome/`
- Admin Panel: `http://localhost/luxehome/admin/`

**Default Admin Credentials:**
- Email: admin@luxehome.com
- Password: admin123

## Directory Structure

```
luxehome/
├── admin/                  # Admin panel
│   ├── includes/          # Admin header, sidebar, footer
│   ├── index.php          # Admin dashboard
│   ├── products.php       # Product management
│   ├── orders.php         # Order management
│   └── ...
├── ajax/                  # AJAX handlers
│   ├── cart.php
│   ├── wishlist.php
│   ├── search.php
│   └── newsletter.php
├── assets/                # Frontend assets
│   ├── css/              # Stylesheets
│   ├── js/               # JavaScript files
│   └── images/           # Images
├── includes/              # Core PHP files
│   ├── config.php        # Database config & functions
│   ├── header.php        # Site header
│   └── footer.php        # Site footer
├── uploads/               # User uploads
│   ├── products/         # Product images
│   └── banners/          # Banner images
├── database.sql           # Database schema
├── index.php             # Home page
├── shop.php              # Shop page
├── product.php           # Product details
├── cart.php              # Shopping cart
├── checkout.php          # Checkout
├── login.php             # User login
├── register.php          # User registration
├── account.php           # User account
└── wishlist.php          # User wishlist
```

## Configuration Options

### Site Settings
Edit in `settings` database table or admin panel:
- Site name and tagline
- Contact information
- Social media links
- Currency settings
- Shipping rates
- Tax rates

### Payment Methods
Available payment options:
- Cash on Delivery (COD)
- Bank Transfer
- Stripe (Credit/Debit cards)
- PayPal

## Security Features

- Password hashing with bcrypt
- CSRF token protection
- SQL injection prevention (prepared statements)
- XSS protection (output escaping)
- Session security
- Admin role verification

## Customization

### Colors
Edit CSS variables in `assets/css/style.css`:
```css
:root {
    --color-black: #000000;
    --color-white: #FFFFFF;
    --color-cream: #F5F0E8;
    --color-beige: #E8E0D5;
    --color-gold: #C9A962;
    --color-charcoal: #1A1A1A;
}
```

### Fonts
Google Fonts are loaded in the header. Change by editing:
```html
<link href="https://fonts.googleapis.com/css2?family=..." rel="stylesheet">
```

## API Endpoints

### Cart AJAX
- `POST /ajax/cart.php` - Add/Update/Remove cart items
- Parameters: `action`, `product_id`, `quantity`

### Wishlist AJAX
- `POST /ajax/wishlist.php` - Toggle wishlist items
- Parameters: `action`, `product_id`

### Search AJAX
- `GET /ajax/search.php?q=query` - Live product search

### Newsletter AJAX
- `POST /ajax/newsletter.php` - Subscribe to newsletter
- Parameters: `email`

## Troubleshooting

### Common Issues

1. **Database connection failed**
   - Check database credentials in `includes/config.php`
   - Ensure MySQL is running

2. **Images not uploading**
   - Check `uploads/` directory permissions (755)
   - Verify PHP `upload_max_filesize` setting

3. **404 errors on pages**
   - Ensure `.htaccess` is configured for URL rewriting
   - Check Apache `mod_rewrite` is enabled

4. **Session issues**
   - Verify PHP `session.save_path` is writable
   - Check browser cookies are enabled

## License

This project is licensed under the MIT License.

## Support

For support and customization services, contact:
- Email: support@luxehome.com
- Website: https://luxehome.com

## Credits

- Design & Development: LUXEHOME Team
- Images: AI-generated and stock photos
- Icons: Font Awesome
- Charts: Chart.js

---

**Thank you for choosing LUXEHOME!**
