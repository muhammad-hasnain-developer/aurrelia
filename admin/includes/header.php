<?php
/**
 * LUXEHOME - Admin Header
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' | Admin' : 'Admin Panel'; ?> | <?php echo SITE_NAME; ?></title>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Custom Admin CSS -->
    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    :root {
        --admin-maroon: #8B1E3F;
        --admin-maroon-dark: #6B1530;
        --admin-maroon-light: #A8244B;
        --admin-gold: #C9A227;
        --admin-gold-light: #E8D5A3;
        --admin-bg: #f8f9fa;
        --admin-card-bg: #ffffff;
        --admin-text: #2D2D2D;
        --admin-text-muted: #6c757d;
        --admin-border: #e9ecef;
        --admin-success: #28a745;
        --admin-info: #17a2b8;
        --admin-warning: #ffc107;
        --admin-danger: #dc3545;
    }

    body {
        font-family: 'Montserrat', 'Poppins', sans-serif;
        font-size: 14px;
        background: var(--admin-bg);
        color: var(--admin-text);
    }

    /* Admin Wrapper */
    .admin-wrapper {
        display: flex;
        min-height: 100vh;
    }

    /* ==========================================
       SIDEBAR - AURELIA THEME
       ========================================== */
    .admin-sidebar {
        width: 280px;
        background: #2D2D2D;
        color: #fff;
        position: fixed;
        height: 100vh;
        overflow-y: auto;
        z-index: 1000;
        box-shadow: 4px 0 20px rgba(0,0,0,0.15);
    }

    .sidebar-header {
        padding: 25px 20px;
        border-bottom: 1px solid rgba(255,255,255,0.1);
        background: var(--admin-maroon);
    }

    .sidebar-header .logo {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 22px;
        font-weight: 600;
        color: #fff;
        text-decoration: none;
    }

    .sidebar-header .logo-icon {
        width: 40px;
        height: 40px;
        background: var(--admin-gold);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #2D2D2D;
        font-size: 20px;
    }

    .sidebar-nav {
        padding: 15px 0;
    }

    .nav-section {
        margin-bottom: 10px;
    }

    .nav-section .section-title {
        padding: 10px 20px;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        color: rgba(255,255,255,0.4);
        font-weight: 600;
    }

    .sidebar-nav a.nav-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 20px;
        margin: 0 10px 4px;
        color: rgba(255,255,255,0.7);
        transition: all 0.3s ease;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 500;
        text-decoration: none;
    }

    .sidebar-nav a.nav-item:hover {
        background: rgba(255,255,255,0.08);
        color: #fff;
    }

    .sidebar-nav a.nav-item.active {
        background: var(--admin-maroon);
        color: #fff;
        box-shadow: 0 4px 15px rgba(139, 30, 63, 0.3);
    }

    .sidebar-nav a.nav-item i {
        width: 20px;
        text-align: center;
        font-size: 16px;
    }

    .sidebar-nav a.nav-item.active i {
        color: var(--admin-gold);
    }

    .notification-badge {
        background: var(--admin-gold);
        color: #2D2D2D;
        padding: 2px 8px;
        border-radius: 10px;
        font-size: 11px;
        font-weight: 600;
        margin-left: auto;
    }
    
    /* ==========================================
       MAIN CONTENT
       ========================================== */
    .admin-main {
        flex: 1;
        margin-left: 280px;
        transition: margin-left 0.3s ease;
    }

    .content-wrapper {
        margin-left: 280px;
        padding: 25px;
        min-height: calc(100vh - 70px);
    }
    
    /* ==========================================
       HEADER - ROYAL MAROON THEME
       ========================================== */
    .admin-header {
        background: var(--admin-maroon);
        color: white;
        padding: 18px 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 4px 15px rgba(139, 30, 63, 0.2);
        position: sticky;
        top: 0;
        z-index: 100;
    }

    .admin-header h1 {
        font-size: 22px;
        font-weight: 600;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .admin-header h1::before {
        content: '\f3cd';
        font-family: 'Font Awesome 5 Free';
        font-weight: 900;
        color: var(--admin-gold);
    }

    .admin-user {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .admin-user span {
        color: rgba(255,255,255,0.9);
        font-weight: 500;
    }

    .admin-header-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .admin-content {
        padding: 25px;
        background: var(--admin-bg);
    }
    
    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    /* ==========================================
       STAT CARDS - MODERN STYLE
       ========================================== */
    .stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 25px;
    }
    .stat-card {
        background: var(--admin-card-bg);
        padding: 24px;
        display: flex;
        align-items: center;
        gap: 18px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        transition: all 0.3s ease;
        border-radius: 12px;
        border: 1px solid var(--admin-border);
        position: relative;
        overflow: hidden;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: var(--admin-maroon);
        transition: width 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 25px rgba(139, 30, 63, 0.12);
    }

    .stat-card:hover::before {
        width: 6px;
    }

    .stat-card.primary::before { background: var(--admin-gold); }
    .stat-card.success::before { background: var(--admin-success); }
    .stat-card.info::before { background: var(--admin-info); }
    .stat-card.warning::before { background: var(--admin-warning); }
    .stat-card.danger::before { background: var(--admin-danger); }

    .stat-icon {
        width: 52px;
        height: 52px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        border-radius: 10px;
        background: #F8E8ED;
        color: var(--admin-maroon);
        box-shadow: 0 2px 8px rgba(139, 30, 63, 0.1);
    }

    .stat-card.primary .stat-icon { background: #fff8e1; color: var(--admin-gold); }
    .stat-card.success .stat-icon { background: #e8f5e9; color: var(--admin-success); }
    .stat-card.info .stat-icon { background: #e3f2fd; color: var(--admin-info); }
    .stat-card.warning .stat-icon { background: #fff3e0; color: #f57c00; }
    .stat-card.danger .stat-icon { background: #ffebee; color: var(--admin-danger); }

    .stat-info {
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .stat-value {
        font-size: 26px;
        font-weight: 700;
        color: var(--admin-text);
        line-height: 1.2;
        font-family: 'Poppins', sans-serif;
    }

    .stat-label {
        font-size: 12px;
        color: var(--admin-text-muted);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-top: 4px;
        font-weight: 500;
    }

    /* ==========================================
       ADMIN CARDS - MODERN STYLE
       ========================================== */
    .admin-card {
        background: var(--admin-card-bg);
        padding: 0;
        margin-bottom: 25px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        border-radius: 12px;
        border: 1px solid var(--admin-border);
        overflow: hidden;
    }

    .admin-card h3 {
        font-size: 16px;
        font-weight: 600;
        color: var(--admin-text);
        padding: 20px 24px;
        margin: 0;
        border-bottom: 1px solid var(--admin-border);
        background: #fafafa;
    }

    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 18px 24px;
        border-bottom: 1px solid var(--admin-border);
        background: #fafafa;
    }

    .card-header h3 {
        margin: 0;
        padding: 0;
        border: none;
        background: none;
        font-size: 16px;
        font-weight: 600;
        color: var(--admin-text);
    }
    
    /* ==========================================
       TABLES - MODERN STYLE
       ========================================== */
    .admin-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }

    .admin-table th,
    .admin-table td {
        padding: 14px 18px;
        text-align: left;
        border-bottom: 1px solid var(--admin-border);
    }

    .admin-table th {
        font-weight: 600;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        background: #f8f9fa;
        color: var(--admin-text-muted);
        white-space: nowrap;
    }

    .admin-table tbody tr:hover {
        background: #f8f9fa;
    }

    .admin-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* ==========================================
       STATUS BADGES - MODERN STYLE
       ========================================== */
    .status-badge {
        padding: 6px 12px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-radius: 20px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .status-badge::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .status-pending { background: #fff8e1; color: #f57c00; }
    .status-processing { background: #e3f2fd; color: #1976d2; }
    .status-shipped { background: #e8eaf6; color: #3f51b5; }
    .status-delivered { background: #e8f5e9; color: #388e3c; }
    .status-cancelled { background: #ffebee; color: #d32f2f; }
    .status-active { background: #e8f5e9; color: #388e3c; }
    .status-inactive { background: #ffebee; color: #d32f2f; }

    .badge {
        padding: 4px 10px;
        font-size: 12px;
        font-weight: 500;
        border-radius: 4px;
        text-decoration: none;
        display: inline-block;
    }
    .badge-success { background: #e8f5e9; color: #388e3c; }
    .badge-danger { background: #ffebee; color: #d32f2f; }
    .badge-info { background: #e3f2fd; color: #1976d2; }
    .badge-warning { background: #fff8e1; color: #f57c00; }

    /* ==========================================
       BUTTONS - ROYAL MAROON THEME
       ========================================== */
    .btn {
        padding: 10px 20px;
        font-size: 13px;
        font-weight: 500;
        letter-spacing: 0.3px;
        transition: all 0.3s ease;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-primary {
        background: var(--admin-maroon);
        color: #fff;
        box-shadow: 0 4px 12px rgba(139, 30, 63, 0.25);
    }

    .btn-primary:hover {
        background: var(--admin-maroon-dark);
        box-shadow: 0 6px 18px rgba(139, 30, 63, 0.35);
        transform: translateY(-1px);
    }

    .btn-outline {
        background: transparent;
        color: var(--admin-maroon);
        border: 1.5px solid var(--admin-maroon);
    }

    .btn-outline:hover {
        background: var(--admin-maroon);
        color: #fff;
    }

    .btn-danger {
        background: #dc3545;
        color: #fff;
    }

    .btn-danger:hover {
        background: #c82333;
    }

    .btn-success {
        background: #28a745;
        color: #fff;
    }

    .btn-sm {
        padding: 6px 14px;
        font-size: 12px;
    }

    .btn-lg {
        padding: 14px 32px;
        font-size: 14px;
    }

    /* ==========================================
       FORMS - MODERN STYLE
       ========================================== */
    .form-group {
        margin-bottom: 22px;
    }

    .form-label {
        display: block;
        font-size: 13px;
        font-weight: 500;
        color: var(--admin-text);
        margin-bottom: 8px;
    }

    .form-label .required {
        color: var(--admin-danger);
        margin-left: 3px;
    }

    .form-control {
        padding: 12px 16px;
        border: 1.5px solid var(--admin-border);
        font-size: 14px;
        border-radius: 8px;
        background: #fff;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        border-color: var(--admin-maroon);
        box-shadow: 0 0 0 4px rgba(139, 30, 63, 0.1);
        outline: none;
    }

    .form-control::placeholder {
        color: #adb5bd;
    }

    select.form-control {
        cursor: pointer;
    }
    
    /* ==========================================
       ALERTS - MODERN STYLE
       ========================================== */
    .alert {
        padding: 16px 20px;
        margin-bottom: 20px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 14px;
    }

    .alert-success { background: #e8f5e9; color: #2e7d32; border-left: 4px solid #4caf50; }
    .alert-danger { background: #ffebee; color: #c62828; border-left: 4px solid #ef5350; }
    .alert-warning { background: #fff8e1; color: #ef6c00; border-left: 4px solid #ffa726; }
    .alert-info { background: #e3f2fd; color: #1565c0; border-left: 4px solid #42a5f5; }

    .alert i {
        font-size: 18px;
    }

    /* ==========================================
       PAGINATION - MODERN STYLE
       ========================================== */
    .pagination {
        display: flex;
        gap: 6px;
        justify-content: center;
        margin-top: 25px;
    }

    .page-link {
        padding: 10px 16px;
        background: #fff;
        border: 1.5px solid var(--admin-border);
        color: var(--admin-text);
        border-radius: 8px;
        transition: all 0.3s ease;
        font-weight: 500;
        text-decoration: none;
    }

    .page-link:hover {
        border-color: var(--admin-maroon);
        color: var(--admin-maroon);
    }

    .page-link.active {
        background: var(--admin-maroon);
        color: #fff;
        border-color: var(--admin-maroon);
    }
    
    /* ==========================================
       SIDEBAR FOOTER & MOBILE TOGGLE
       ========================================== */
    .sidebar-footer {
        padding: 15px 20px;
        border-top: 1px solid rgba(255,255,255,0.1);
        margin-top: auto;
    }

    .view-store {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 16px;
        background: var(--admin-gold);
        border-radius: 8px;
        color: #2D2D2D;
        text-decoration: none;
        margin-bottom: 12px;
        transition: all 0.3s ease;
        font-weight: 500;
        font-size: 13px;
    }

    .view-store:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(201, 162, 39, 0.4);
        color: #2D2D2D;
    }

    .sidebar-user {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 0;
        color: rgba(255,255,255,0.7);
        font-size: 13px;
    }

    .sidebar-user i {
        font-size: 18px;
        color: var(--admin-gold);
    }

    /* Mobile Toggle Button */
    .mobile-toggle, .sidebar-toggle {
        display: none;
        background: none;
        border: none;
        font-size: 24px;
        color: #fff;
        cursor: pointer;
        padding: 8px;
        margin-right: 15px;
        border-radius: 8px;
        transition: background 0.3s;
    }

    .mobile-toggle:hover, .sidebar-toggle:hover {
        background: rgba(255,255,255,0.1);
    }

    /* Mobile Sidebar Header */
    .mobile-sidebar-header {
        display: none;
        padding: 20px;
        border-bottom: 1px solid rgba(255,255,255,0.1);
        margin-bottom: 10px;
    }

    .mobile-sidebar-header .close-sidebar {
        background: none;
        border: none;
        color: #fff;
        font-size: 24px;
        cursor: pointer;
        padding: 5px;
        position: absolute;
        right: 20px;
        top: 20px;
    }

    /* Overlay for mobile sidebar */
    .sidebar-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.5);
        z-index: 999;
    }
    
    .sidebar-overlay.active {
        display: block;
    }
    
    /* Enhanced Mobile Responsive */
    @media (max-width: 1200px) {
        .stats-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }
    
    @media (max-width: 992px) {
        .mobile-toggle, .sidebar-toggle {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.15);
            border-radius: 8px;
        }

        .mobile-sidebar-header {
            display: block;
            position: relative;
        }

        .admin-sidebar {
            transform: translateX(-100%);
            transition: transform 0.3s ease;
            z-index: 1001;
        }

        .admin-sidebar.active {
            transform: translateX(0);
        }

        .admin-main {
            margin-left: 0;
        }

        .content-wrapper {
            margin-left: 0;
            padding: 15px;
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .admin-header h1 {
            font-size: 18px;
        }

        .admin-header-actions .btn span {
            display: none;
        }

        .admin-header-actions .btn i {
            margin: 0;
        }
    }
    
    @media (max-width: 768px) {
        .stats-grid, .stats-row {
            grid-template-columns: repeat(2, 1fr);
        }

        .stat-card {
            padding: 15px;
        }
        
        .stat-icon {
            width: 40px;
            height: 40px;
            font-size: 18px;
        }
        
        .stat-value {
            font-size: 22px;
        }
        
        .admin-table {
            font-size: 13px;
        }
        
        .admin-table th,
        .admin-table td {
            padding: 10px;
        }
        
        .admin-table img {
            width: 40px;
            height: 40px;
        }
        
        .admin-card {
            padding: 20px;
            overflow-x: auto;
        }
        
        /* Better form layouts on mobile */
        .row.g-3 > div {
            margin-bottom: 10px;
        }
        
        /* Stack buttons */
        .admin-header-actions {
            gap: 5px;
        }
        
        .btn {
            padding: 8px 12px;
            font-size: 12px;
        }
    }
    
    @media (max-width: 576px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .admin-header {
            padding: 12px 15px;
            flex-wrap: wrap;
        }
        
        .admin-header h1 {
            font-size: 18px;
            flex: 1;
        }
        
        .admin-content {
            padding: 15px;
        }
        
        /* Table scroll on mobile */
        .table-responsive {
            border: 1px solid #eee;
            border-radius: 8px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        /* Full width buttons on mobile */
        .btn-block-sm {
            width: 100%;
            margin-bottom: 10px;
        }
        
        /* Pagination adjustments */
        .pagination {
            flex-wrap: wrap;
            gap: 3px;
        }
        
        .page-link {
            padding: 8px 12px;
            font-size: 13px;
        }
        
        /* Cards stack better */
        .admin-card .row > div {
            margin-bottom: 15px;
        }
    }
    
    /* Touch-friendly improvements */
    @media (hover: none) and (pointer: coarse) {
        .nav-item,
        .btn,
        .page-link {
            min-height: 44px;
            min-width: 44px;
        }
        
        .form-control {
            font-size: 16px; /* Prevent zoom on iOS */
        }
    }

    /* ==========================================
       MODAL STYLES
       ========================================== */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 1000;
        justify-content: center;
        align-items: center;
    }
    .modal-content {
        background: white;
        border-radius: 8px;
        width: 90%;
        max-width: 600px;
        max-height: 90vh;
        overflow-y: auto;
    }
    .modal-header {
        padding: 20px;
        border-bottom: 1px solid #eee;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .modal-header h3 {
        margin: 0;
        color: var(--admin-maroon);
    }
    .modal-close {
        background: none;
        border: none;
        font-size: 24px;
        color: #999;
        cursor: pointer;
        text-decoration: none;
    }
    .modal-close:hover {
        color: var(--admin-maroon);
    }
    .modal-body {
        padding: 20px;
    }
    .modal-footer {
        padding: 15px 20px;
        border-top: 1px solid #eee;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    .checkbox-label {
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
    }
    .checkbox-label input {
        width: 18px;
        height: 18px;
    }
    </style>
</head>
<body>
    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
