<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="logout-url" content="{{ route('logout') }}">
    <meta name="login-url" content="{{ route('login') }}">

    <title>Radja Blind Van - @yield('title', 'Dashboard')</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('assets/logos/brands/Raja-Fleet-Transparan.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/logos/brands/Raja-Fleet-Transparan.png') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Mobile Responsive CSS -->
    <link rel="stylesheet" href="{{ asset('css/mobile-responsive.css') }}?v=20261208">

    <!-- Flatpickr CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/airbnb.css">

    <!-- Custom CSS -->
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
        }

        .drivvo-sidebar {
            background-color: #2c3e50;
            width: 240px;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1000;
            padding: 0;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            transition: width 0.3s ease;
        }

        .drivvo-sidebar.collapsed {
            width: 70px;
        }

        .drivvo-sidebar.collapsed .brand-text,
        .drivvo-sidebar.collapsed .nav-text,
        .drivvo-sidebar.collapsed .language-label,
        .drivvo-sidebar.collapsed .language-buttons {
            opacity: 0;
            visibility: hidden;
            width: 0;
            overflow: hidden;
        }

        .drivvo-sidebar.collapsed .app-brand-logo {
            max-width: 40px !important;
            max-height: 40px !important;
        }

        .drivvo-sidebar.collapsed .drivvo-nav-item {
            margin: 0 10px 8px 10px;
        }

        .drivvo-sidebar.collapsed .drivvo-nav-link {
            justify-content: center;
            padding: 12px;
            gap: 0;
        }

        .drivvo-sidebar.collapsed .drivvo-nav-link i {
            margin-right: 0;
        }

        .drivvo-sidebar.collapsed .language-switcher {
            padding: 10px;
        }

        .drivvo-sidebar.collapsed .drivvo-brand {
            padding: 20px 10px;
            min-height: 80px;
        }

        .drivvo-brand {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100px;
            text-align: center;
            flex-shrink: 0;
        }

        .app-logo {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .app-logo:hover {
            transform: scale(1.02);
            opacity: 0.9;
        }

        .app-brand-logo {
            max-width: 200px !important;
            max-height: 70px !important;
            width: auto !important;
            height: auto !important;
            object-fit: contain;
            display: block;
            margin: 0 auto;
            filter: brightness(0) invert(1);
        }

        .brand-text {
            display: flex;
            align-items: center;
            color: white;
            font-weight: 600;
            font-size: 16px;
        }

        .brand-text .brand-icon {
            width: 32px;
            height: 32px;
            background: linear-gradient(45deg, #ff6b35, #f7931e);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
        }

        .drivvo-nav {
            padding: 20px 0;
            flex: 1;
            overflow-y: auto;
        }

        .drivvo-nav-item {
            margin: 0 20px 8px 20px;
        }

        .drivvo-nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.2s ease;
            font-weight: 500;
            white-space: nowrap;
            position: relative;
        }

        .drivvo-nav-link:hover {
            background-color: rgba(255,255,255,0.1);
            color: white;
        }

        .drivvo-nav-link.active {
            background-color: rgba(255,255,255,0.15);
            color: white;
        }

        .drivvo-nav-link.btn-highlight-blue {
            background: linear-gradient(135deg, #0d6efd 0%, #0056b3 100%) !important;
            color: #ffffff !important;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.4);
        }

        .drivvo-nav-link.btn-highlight-blue i {
            color: #ffffff !important;
        }

        .drivvo-nav-link.btn-highlight-blue:hover {
            background: linear-gradient(135deg, #0b5ed7 0%, #004494 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 6px 16px rgba(13, 110, 253, 0.55);
            transform: translateY(-1px);
        }

        .drivvo-nav-link.btn-highlight-blue:active {
            transform: translateY(0);
        }

        .drivvo-nav-link i {
            width: 20px;
            min-width: 20px;
            margin-right: 0;
            text-align: center;
            font-size: 16px;
            flex-shrink: 0;
        }

        .drivvo-nav-link .nav-text {
            transition: opacity 0.2s ease, width 0.2s ease;
            white-space: nowrap;
        }

        /* Language Switcher */
        .language-switcher {
            padding: 20px 15px;
            border-top: 1px solid rgba(255,255,255,0.1);
            flex-shrink: 0;
            background-color: #2c3e50;
        }

        .language-label {
            color: rgba(255,255,255,0.5);
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1px;
            margin-bottom: 12px;
        }

        .language-buttons {
            display: flex;
            gap: 8px;
        }

        .lang-btn {
            flex: 1;
            padding: 8px 12px;
            border-radius: 6px;
            text-align: center;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
            transition: all 0.3s ease;
            background: rgba(255,255,255,0.1);
            color: rgba(255,255,255,0.7);
        }

        .lang-btn:hover {
            background: rgba(255,255,255,0.15);
            color: rgba(255,255,255,0.9);
        }

        .lang-btn.active {
            background: #3498db;
            color: white;
        }

        .main-content {
            margin-left: 240px;
            padding: 20px;
            min-height: 100vh;
            background-color: #f8f9fa;
            width: calc(100% - 240px);
            flex: 1 1 auto;
            min-width: 0;
            overflow-x: clip;
            transition: margin-left 0.3s ease, width 0.3s ease;
        }

        .main-content.sidebar-collapsed {
            margin-left: 70px;
            width: calc(100% - 70px);
        }

        /* Sidebar Toggle Button for Desktop */
        .sidebar-toggle-btn {
            position: fixed;
            top: 26px;
            left: 222px;
            z-index: 1005;
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 50%;
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.14);
            transition: left 0.3s ease;
        }

        .sidebar-toggle-btn:hover {
            background: #f8f9fa;
            box-shadow: 0 4px 12px rgba(0,0,0,0.18);
        }

        .sidebar-toggle-btn.collapsed {
            left: 52px;
        }

        .sidebar-toggle-btn i {
            color: #2c3e50;
            font-size: 16px;
            transition: transform 0.3s ease;
        }

        .sidebar-toggle-btn.collapsed i {
            transform: rotate(180deg);
        }

        /* Page Header Styles */
        .page-header {
            background: white;
            padding: 16px 24px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .page-title {
            font-size: 22px;
            font-weight: 700;
            color: #2c3e50;
            margin: 0 0 4px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .page-title i {
            font-size: 20px;
            color: #007bff;
        }

        .page-subtitle {
            font-size: 13px;
            color: #7f8c8d;
            margin: 0;
            font-weight: 400;
        }

        .content-header {
            background-color: white;
            padding: 20px 30px;
            border-bottom: 1px solid #e9ecef;
            margin-bottom: 0;
        }

        .content-body {
            padding: 0;
        }

        .nav-divider {
            height: 1px;
            background-color: rgba(255,255,255,0.1);
            margin: 20px 20px;
        }

        /* Vehicle Modal Styles */
        .vehicle-item {
            display: flex;
            align-items: center;
            padding: 16px 20px;
            text-decoration: none;
            color: inherit;
            border-bottom: 1px solid #f0f0f0;
            transition: background-color 0.2s ease;
        }

        .vehicle-item:hover {
            background-color: rgba(0,123,255,0.05);
            color: inherit;
        }

        .vehicle-item:last-child {
            border-bottom: none;
        }

        .vehicle-logo {
            width: 40px;
            display: flex;
            justify-content: center;
            align-items: center;
            margin-right: 16px;
        }

        .vehicle-info {
            flex: 1;
        }

        .vehicle-name {
            font-weight: 500;
            color: #333;
            font-size: 15px;
            line-height: 1.2;
        }

        .vehicle-indicator {
            width: 32px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .vehicle-indicator i {
            font-size: 18px;
            color: #6c757d;
        }

        /* Brand Logo Styles */
        .brand-logo {
            width: 20px;
            height: 20px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 10px;
            color: white;
            flex-shrink: 0;
        }

        .toyota-logo {
            background: #e60012;
            color: white;
            border-radius: 50%;
        }

        .honda-logo {
            background: #cc0000;
            color: white;
            border-radius: 2px;
            font-weight: 900;
        }

        .daihatsu-logo {
            background: #0066cc;
            color: white;
            border-radius: 3px;
        }

        .mitsubishi-logo {
            background: #dc143c;
            color: white;
            border-radius: 2px;
        }

        .suzuki-logo {
            background: #004cff;
            color: white;
            border-radius: 2px;
            font-weight: 900;
        }

        .nissan-logo {
            background: #c3002f;
            color: white;
            border-radius: 50%;
        }

        .generic-logo {
            background: linear-gradient(135deg, #666666, #888888);
        }

        /* Brand Logo Image Styles */
        .brand-logo-img {
            width: 28px;
            height: 28px;
            object-fit: contain;
            flex-shrink: 0;
        }

        /* Scrollbar Styles */
        .drivvo-sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .drivvo-sidebar::-webkit-scrollbar-track {
            background: rgba(0,0,0,0.1);
        }

        .drivvo-sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.2);
            border-radius: 3px;
        }

        .drivvo-sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.3);
        }

        /* Mobile Menu Toggle Button */
        .mobile-menu-toggle {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1100;
            background: #2c3e50;
            border: none;
            border-radius: 8px;
            padding: 12px 16px;
            color: white;
            font-size: 20px;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }

        .mobile-menu-close {
            display: none;
            position: absolute;
            top: 20px;
            right: 20px;
            background: transparent;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            z-index: 1001;
        }

        /* Mobile Responsive Styles */
        @media (max-width: 768px) {
            .sidebar-toggle-btn {
                display: none;
            }

            .mobile-menu-toggle {
                display: block;
            }

            .drivvo-sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
                width: 280px;
                z-index: 1050;
                height: 100vh;
                overflow-y: auto;
                -webkit-overflow-scrolling: touch;
                padding-bottom: 80px;
            }

            .drivvo-sidebar.active {
                transform: translateX(0);
            }

            .drivvo-nav {
                padding-bottom: 100px !important;
            }

            .drivvo-sidebar.collapsed {
                width: 280px;
            }

            .mobile-menu-close {
                display: block;
            }

            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
                padding-top: 70px;
            }

            .main-content.sidebar-collapsed {
                margin-left: 0;
                width: 100%;
            }

            .page-header {
                padding: 20px 15px;
            }

            .page-title {
                font-size: 24px;
            }

            .page-title i {
                font-size: 22px;
            }

            .page-subtitle {
                font-size: 13px;
            }

            /* User Info Bar Mobile */
            .user-info-bar {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 12px !important;
                padding: 15px !important;
            }

            .user-info-bar .user-details {
                width: 100%;
            }

            .user-info-bar .role-badge {
                align-self: flex-start;
            }

            /* Modal adjustments */
            .modal-dialog {
                margin: 10px;
            }

            /* Sidebar overlay when open */
            .sidebar-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0,0,0,0.5);
                z-index: 1040;
            }

            .sidebar-overlay.active {
                display: block;
            }

            /* Table responsive */
            .table-responsive {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            /* Cards */
            .card {
                margin-bottom: 15px;
            }

            /* Buttons */
            .btn {
                font-size: 14px;
                padding: 8px 16px;
            }

            /* Forms */
            .form-control, .form-select {
                font-size: 14px;
            }
        }

        @media (max-width: 480px) {
            .drivvo-sidebar {
                width: 100%;
                max-width: 280px;
            }

            .main-content {
                padding: 10px;
                padding-top: 65px;
            }

            .page-header {
                padding: 15px 10px;
            }

            .page-title {
                font-size: 20px;
            }

            .page-title i {
                font-size: 18px;
            }

            .user-info-bar {
                padding: 12px !important;
            }

            .user-info-bar .user-avatar {
                width: 36px !important;
                height: 36px !important;
                font-size: 14px !important;
            }

            .user-info-bar .user-name {
                font-size: 14px !important;
            }

            .user-info-bar .user-email {
                font-size: 12px !important;
            }

            .role-badge {
                font-size: 12px !important;
                padding: 5px 12px !important;
            }
        }

        /* Add New Modal Card Hover Effects */
        .add-new-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15) !important;
        }

        .add-new-card:active {
            transform: translateY(-1px);
        }
    </style>


    @stack('styles')
</head>

<body @auth data-user-authenticated="true" @endauth>
    <!-- Desktop Sidebar Toggle Button -->
    <button class="sidebar-toggle-btn" id="sidebarToggleBtn">
        <i class="fas fa-chevron-left"></i>
    </button>

    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" id="mobileMenuToggle">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="d-flex">
        <!-- Sidebar -->
        <div class="drivvo-sidebar">
            <!-- Mobile Close Button -->
            <button class="mobile-menu-close" id="mobileMenuClose">
                <i class="fas fa-times"></i>
            </button>

            <!-- Brand -->
            <div class="drivvo-brand">
                <a href="{{ route('dashboard') }}" class="app-logo" style="text-decoration: none; color: inherit; cursor: pointer;">
                    <img src="{{ asset('assets/logos/brands/Raja-Fleet-Transparan.png') }}"
                         alt="Raja Fleet"
                         class="app-brand-logo"
                         style="filter: brightness(0) invert(1);">
                </a>
            </div>

            <!-- Navigation -->
            <nav class="drivvo-nav">
                <!-- Dashboard -->
                <div class="drivvo-nav-item">
                    <a href="{{ route('dashboard') }}" class="drivvo-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i class="fas fa-tachometer-alt"></i>
                        <span class="nav-text">{{ __('common.dashboard') }}</span>
                    </a>
                </div>

                <!-- History -->
                <div class="drivvo-nav-item">
                    <a href="{{ route('history.index') }}" class="drivvo-nav-link {{ request()->routeIs('history.*') ? 'active' : '' }}">
                        <i class="fas fa-history"></i>
                        <span class="nav-text">{{ __('common.history') }}</span>
                    </a>
                </div>

                @auth
                @if(Auth::user()->canUseAddNew())
                <!-- Tambah Baru -->
                <div class="drivvo-nav-item">
                    <button type="button" class="drivvo-nav-link btn-highlight-blue" onclick="showAddNewModal()" style="width: 100%; text-align: left; border: none; cursor: pointer;">
                        <i class="fas fa-plus-circle"></i>
                        <span class="nav-text">Add New</span>
                    </button>
                </div>
                @endif

                @if(Auth::user()->canViewReminders())
                <!-- Other Menu Items -->
                <div class="drivvo-nav-item">
                    <a href="{{ route('reminders.index') }}" class="drivvo-nav-link {{ request()->routeIs('reminders.*') ? 'active' : '' }}">
                        <i class="fas fa-bell"></i>
                        <span class="nav-text">{{ __('common.reminders') }}</span>
                    </a>
                </div>
                @endif
                @endauth

                @auth
                @if(Auth::user()->canViewReports())
                <div class="drivvo-nav-item">
                    <a href="{{ route('reports.index') }}" class="drivvo-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                        <i class="fas fa-chart-line"></i>
                        <span class="nav-text">{{ __('common.reports') }}</span>
                    </a>
                </div>
                @endif
                @endauth

                <div class="nav-divider"></div>

                <!-- Vehicles & Users -->
                <div class="drivvo-nav-item">
                    <a href="{{ route('vehicles.index') }}" class="drivvo-nav-link {{ request()->routeIs('vehicles.*') ? 'active' : '' }}">
                        <i class="fas fa-car"></i>
                        <span class="nav-text">Kendaraan</span>
                    </a>
                </div>

                @auth
                @if(Auth::user()->canViewCustomers())
                <div class="drivvo-nav-item">
                    <a href="{{ route('customers.index') }}" class="drivvo-nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                        <i class="fas fa-users"></i>
                        <span class="nav-text">Pelanggan</span>
                    </a>
                </div>
                @endif
                @endauth

                <!-- Order List -->
                <div class="drivvo-nav-item">
                    <a href="{{ route('orders.index') }}" class="drivvo-nav-link {{ request()->routeIs('orders.*') ? 'active' : '' }}" title="{{ __('common.order_list') }}">
                        <i class="fas fa-clipboard-list"></i>
                        <span class="nav-text">{{ __('common.order_list') }}</span>
                    </a>
                </div>

                <!-- Lokasi Cabang & Tempat -->
                @auth
                @if(Auth::user()->hasRole(['super_admin', 'admin', 'manager']))
                <div class="drivvo-nav-item">
                    <a href="{{ route('settings.locations') }}" class="drivvo-nav-link {{ request()->routeIs('settings.locations*') ? 'active' : '' }}" title="Lokasi Cabang">
                        <i class="fas fa-map-marker-alt"></i>
                        <span class="nav-text">Lokasi Cabang</span>
                    </a>
                </div>

                <div class="drivvo-nav-item">
                    <a href="{{ route('settings.places') }}" class="drivvo-nav-link {{ request()->routeIs('settings.places*') ? 'active' : '' }}" title="Tempat">
                        <i class="fas fa-store-alt"></i>
                        <span class="nav-text">Tempat</span>
                    </a>
                </div>
                @endif
                @endauth



                <!-- Users (Only for Administrator) -->
                @auth
                @if(Auth::user()->canManageUsers())
                <div class="drivvo-nav-item">
                    <a href="{{ route('users.index') }}" class="drivvo-nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                        <i class="fas fa-user"></i>
                        <span class="nav-text">{{ __('common.users') }}</span>
                    </a>
                </div>
                @endif
                @endauth

                <div class="nav-divider"></div>

                <!-- Settings -->
                @auth
                <div class="drivvo-nav-item">
                    <a href="{{ Auth::user()->canManageVehicles() ? route('settings.index') : route('settings.account') }}" class="drivvo-nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                        <i class="fas fa-cog"></i>
                        <span class="nav-text">{{ Auth::user()->canManageVehicles() ? __('common.settings') : 'Akun Saya' }}</span>
                    </a>
                </div>
                @endauth

                <!-- Logout -->
                <div class="drivvo-nav-item">
                    <button type="button" class="drivvo-nav-link" onclick="showLogoutModal()" style="width: 100%; text-align: left; background: none; border: none; cursor: pointer; color: #ff6b6b;">
                        <i class="fas fa-sign-out-alt" style="color: #ff6b6b;"></i>
                        <span class="nav-text">{{ __('common.logout') }}</span>
                    </button>

                    <!-- Hidden logout form -->
                    <form id="logoutForm" action="{{ route('logout') }}" method="POST" style="display: none;">
                        @csrf
                    </form>
                </div>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- User Info Bar -->
            @auth
            <div class="user-info-bar" style="background: white; padding: 12px 24px; margin-bottom: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center;">
                <div class="user-details" style="display: flex; align-items: center; gap: 12px;">
                    <div class="user-avatar" style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 16px;">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </div>
                    <div>
                        <div class="user-name" style="font-weight: 600; color: #2c3e50; font-size: 15px;">{{ Auth::user()->name }}</div>
                        <div class="user-email" style="font-size: 13px; color: #7f8c8d;">{{ Auth::user()->email }}</div>
                    </div>
                </div>
                <div class="user-info-actions" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <!-- Location Selector (Only for Super Admin) -->
                    @if(Auth::user()->isSuperAdmin())
                    <div class="location-selector" style="display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-map-marker-alt" style="color: #e74c3c;"></i>
                        <select id="locationFilter" class="form-select form-select-sm" style="min-width: 155px; border-radius: 6px; border: 1px solid #ddd; padding: 6px 34px 6px 12px;" onchange="changeLocation(this.value)">
                            @php
                                $locations = \App\Models\Location::active()->get();
                                $selectedLocationId = session('selected_location_id');
                                // Check if location_id in URL parameter (takes priority)
                                if (request()->has('location_id')) {
                                    $selectedLocationId = request()->input('location_id');
                                }
                            @endphp
                            <option value="" {{ empty($selectedLocationId) ? 'selected' : '' }}>Semua Lokasi</option>
                            @foreach($locations as $location)
                                <option value="{{ $location->id }}" {{ $selectedLocationId == $location->id ? 'selected' : '' }}>
                                    {{ $location->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @else
                    <!-- Show current location for staff -->
                    @if(Auth::user()->location)
                    <div class="location-badge" style="padding: 6px 14px; border-radius: 6px; background: #ecf0f1; color: #2c3e50; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 6px;">
                        <i class="fas fa-map-marker-alt" style="color: #e74c3c;"></i>
                        {{ Auth::user()->location->name }}
                    </div>
                    @endif
                    @endif

                    @php
                        $roleColors = [
                            'super_admin' => 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                            'admin' => 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
                            'manager' => 'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
                            'operator' => 'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)',
                            'investor' => 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)',
                        ];
                        $roleNames = [
                            'super_admin' => 'Super Admin',
                            'admin' => 'Admin',
                            'manager' => 'Sales',
                            'operator' => 'Operasional',
                            'investor' => 'Investor',
                        ];
                        $userRole = Auth::user()->role ?? 'operator';
                    @endphp
                    <span class="role-badge" style="padding: 6px 16px; border-radius: 20px; font-size: 13px; font-weight: 600; color: white; background: {{ $roleColors[$userRole] ?? '#999' }}; box-shadow: 0 2px 8px rgba(0,0,0,0.15);">
                        <i class="fas fa-shield-alt"></i> {{ $roleNames[$userRole] ?? 'Pengguna' }}
                    </span>
                </div>
            </div>
            @endauth


            @yield('content')
        </div>
    </div>

    <!-- Vehicle Selection Modal -->
    <div class="modal fade" id="vehicleModal" tabindex="-1" aria-labelledby="vehicleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
            <div class="modal-content">
                <div class="modal-header border-0 pb-2">
                    <h5 class="modal-title fw-semibold" id="vehicleModalLabel">{{ __('common.vehicles') }}</h5>
                    <div class="d-flex align-items-center">
                        <button type="button" class="btn btn-link p-0 me-3" style="text-decoration: none;">
                            <i class="fas fa-search text-primary"></i>
                        </button>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body pt-0">
                    @if(isset($allVehicles))
                        @foreach($allVehicles as $vehicle)
                            <a href="{{ route('dashboard', ['vehicle_id' => $vehicle->id]) }}" class="vehicle-item" onclick="window.location.href=this.href; return false;">
                                <div class="vehicle-logo">
                                    <img src="{{ $vehicle->getBrandLogoUrl() }}"
                                         alt="{{ $vehicle->brand }}"
                                         class="brand-logo-img">
                                </div>
                                <div class="vehicle-info">
                                    <div class="vehicle-name">{{ $vehicle->brand }} {{ $vehicle->model }}</div>
                                </div>
                                <div class="vehicle-indicator">
                                    <i class="fas fa-truck text-muted"></i>
                                </div>
                            </a>
                        @endforeach
                    @endif
                </div>
                <div class="modal-footer border-0 pt-0">
                    <div class="d-grid gap-2 w-100">
                        @if(Auth::user()->canCreateVehicles())
                        <button type="button" class="btn btn-primary" onclick="window.location.href='{{ route('vehicles.create') }}'">
                            {{ __('vehicle.add_vehicle_new') }}
                        </button>
                        @endif
                        @php
                            $currentVehicleId = request()->input('vehicle_id') ?? session('selected_vehicle_id');
                            if (!$currentVehicleId && isset($allVehicles) && $allVehicles->count() > 0) {
                                $currentVehicleId = $allVehicles->first()->id;
                            }
                        @endphp
                        @if($currentVehicleId)
                            <button type="button" class="btn btn-outline-primary" onclick="window.location.href='{{ route('vehicles.show', $currentVehicleId) }}'">
                                {{ __('vehicle.manage_vehicles') }}
                            </button>
                        @else
                            <button type="button" class="btn btn-outline-primary" onclick="window.location.href='{{ route('vehicles.index') }}'">
                                {{ __('vehicle.manage_vehicles') }}
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Logout Confirmation Modal -->
    <div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header" style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; border: none;">
                    <h5 class="modal-title" id="logoutModalLabel">
                        <i class="fas fa-sign-out-alt me-2"></i>
                        Konfirmasi Keluar
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="padding: 30px; text-align: center;">
                    <div style="font-size: 60px; color: #e74c3c; margin-bottom: 20px;">
                        <i class="fas fa-sign-out-alt"></i>
                    </div>
                    <h5 style="margin-bottom: 15px; color: #333;">Apakah Anda yakin ingin keluar?</h5>
                    <p style="color: #666; margin-bottom: 0;">Anda akan keluar dari sistem dan perlu login kembali untuk mengakses dashboard.</p>
                </div>
                <div class="modal-footer" style="border: none; padding: 0 30px 30px; justify-content: center; gap: 10px;">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-width: 120px; padding: 10px 20px;">
                        <i class="fas fa-times me-1"></i>
                        {{ __('common.cancel') }}
                    </button>
                    <button type="button" class="btn btn-danger" onclick="confirmLogout()" style="min-width: 120px; padding: 10px 20px;">
                        <i class="fas fa-sign-out-alt me-1"></i>
                        Ya, Keluar
                    </button>
                </div>
            </div>
        </div>
    </div>

    @auth
    @if(Auth::user()->canUseAddNew())
    <!-- Tambah Baru Modal -->
    <div class="modal fade" id="addNewModal" tabindex="-1" aria-labelledby="addNewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border: none; border-radius: 16px; box-shadow: 0 10px 40px rgba(0,0,0,0.15);">
                <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 16px 16px 0 0; padding: 20px 24px;">
                    <h5 class="modal-title" id="addNewModalLabel">
                        <i class="fas fa-plus-circle me-2"></i>
                        {{ __('common.add_new') }}
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="padding: 30px 24px;">
                    <p class="text-muted mb-4" style="font-size: 14px;">Pilih jenis data yang ingin Anda tambahkan:</p>

                    <div class="row g-3">
                        @if(Auth::user()->canManageIncomes())
                        <!-- Pendapatan (Hijau) -->
                        <div class="col-12">
                            <a href="{{ route('incomes.create') }}" class="add-new-card" style="display: flex; align-items: center; padding: 16px 20px; background: linear-gradient(135deg, #16a34a15 0%, #22c55e15 100%); border: 2px solid #16a34a35; border-radius: 12px; text-decoration: none; transition: all 0.3s ease; position: relative; overflow: hidden;">
                                <div class="add-new-icon" style="width: 50px; height: 50px; background: linear-gradient(135deg, #16a34a 0%, #15803d 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-right: 16px; flex-shrink: 0;">
                                    <i class="fas fa-money-bill-wave" style="font-size: 22px; color: white;"></i>
                                </div>
                                <div class="add-new-content" style="flex: 1;">
                                    <h6 class="mb-1" style="color: #2c3e50; font-weight: 600; font-size: 16px;">{{ __('common.income') }}</h6>
                                    <p class="mb-0" style="color: #7f8c8d; font-size: 13px;">Tambahkan pendapatan baru</p>
                                </div>
                                <div class="add-new-arrow" style="color: #16a34a; font-size: 18px;">
                                    <i class="fas fa-chevron-right"></i>
                                </div>
                            </a>
                        </div>
                        @endif

                        @if(Auth::user()->canManageServices())
                        <!-- Servis (Merah) -->
                        <div class="col-12">
                            <a href="{{ route('maintenances.create') }}" class="add-new-card" style="display: flex; align-items: center; padding: 16px 20px; background: linear-gradient(135deg, #ef444415 0%, #dc262615 100%); border: 2px solid #ef444435; border-radius: 12px; text-decoration: none; transition: all 0.3s ease; position: relative; overflow: hidden;">
                                <div class="add-new-icon" style="width: 50px; height: 50px; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-right: 16px; flex-shrink: 0;">
                                    <i class="fas fa-wrench" style="font-size: 22px; color: white;"></i>
                                </div>
                                <div class="add-new-content" style="flex: 1;">
                                    <h6 class="mb-1" style="color: #2c3e50; font-weight: 600; font-size: 16px;">{{ __('common.service_maintenance') }}</h6>
                                    <p class="mb-0" style="color: #7f8c8d; font-size: 13px;">Tambahkan layanan perawatan kendaraan</p>
                                </div>
                                <div class="add-new-arrow" style="color: #ef4444; font-size: 18px;">
                                    <i class="fas fa-chevron-right"></i>
                                </div>
                            </a>
                        </div>
                        @endif

                        @if(Auth::user()->canManageExpenses())
                        <!-- Pengeluaran (Orange) -->
                        <div class="col-12">
                            <a href="{{ route('expenses.create') }}" class="add-new-card" style="display: flex; align-items: center; padding: 16px 20px; background: linear-gradient(135deg, #f9731615 0%, #fb923c15 100%); border: 2px solid #f9731635; border-radius: 12px; text-decoration: none; transition: all 0.3s ease; position: relative; overflow: hidden;">
                                <div class="add-new-icon" style="width: 50px; height: 50px; background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-right: 16px; flex-shrink: 0;">
                                    <i class="fas fa-receipt" style="font-size: 22px; color: white;"></i>
                                </div>
                                <div class="add-new-content" style="flex: 1;">
                                    <h6 class="mb-1" style="color: #2c3e50; font-weight: 600; font-size: 16px;">{{ __('common.expense') }}</h6>
                                    <p class="mb-0" style="color: #7f8c8d; font-size: 13px;">Tambahkan pengeluaran operasional</p>
                                </div>
                                <div class="add-new-arrow" style="color: #f97316; font-size: 18px;">
                                    <i class="fas fa-chevron-right"></i>
                                </div>
                            </a>
                        </div>
                        @endif

                        @if(Auth::user()->canCreateOrders())
                        <!-- Pesanan/Order (Biru) -->
                        <div class="col-12">
                            <a href="{{ route('orders.create') }}" class="add-new-card" style="display: flex; align-items: center; padding: 16px 20px; background: linear-gradient(135deg, #3b82f615 0%, #2563eb15 100%); border: 2px solid #3b82f635; border-radius: 12px; text-decoration: none; transition: all 0.3s ease; position: relative; overflow: hidden;">
                                <div class="add-new-icon" style="width: 50px; height: 50px; background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-right: 16px; flex-shrink: 0;">
                                    <i class="fas fa-clipboard-list" style="font-size: 22px; color: white;"></i>
                                </div>
                                <div class="add-new-content" style="flex: 1;">
                                    <h6 class="mb-1" style="color: #2c3e50; font-weight: 600; font-size: 16px;">Pesanan/Order</h6>
                                    <p class="mb-0" style="color: #7f8c8d; font-size: 13px;">Buat pesanan sewa baru</p>
                                </div>
                                <div class="add-new-arrow" style="color: #2563eb; font-size: 18px;">
                                    <i class="fas fa-chevron-right"></i>
                                </div>
                            </a>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
    @endauth

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Flatpickr JS -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Get format from server-shared variable (if available) or default
            const dateFormat = "{{ $appDateFormat ?? 'Y-m-d' }}";

            // Convert PHP date format to Flatpickr format if necessary
            // Most PHP tokens d, m, Y, F, M, l, D are supported by Flatpickr directly.

            flatpickr("input[type='date']", {
                altInput: true,
                altFormat: dateFormat,
                dateFormat: "Y-m-d",
                allowInput: true, // Allow manual typing
                theme: "airbnb"
            });

            // Also support dedicated class
            flatpickr(".datepicker", {
                altInput: true,
                altFormat: dateFormat,
                dateFormat: "Y-m-d",
                allowInput: true,
                theme: "airbnb"
            });
        });
    </script>


    <!-- Location Filter Script -->
    <script>
        function changeLocation(locationId) {
            // Show loading indicator
            const select = document.getElementById('locationFilter');
            if (select) {
                select.disabled = true;
                select.style.opacity = '0.6';
            }

            // Build URL with location parameter
            const currentUrl = new URL(window.location.href);

            // Update location parameter
            currentUrl.searchParams.set('location_id', locationId);

            // Redirect to update page
            window.location.href = currentUrl.toString();
        }

        // Preserve location filter on page load
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const locationId = urlParams.get('location_id');
            const select = document.getElementById('locationFilter');

            if (select) {
                // Set selected value based on URL parameter
                if (locationId) {
                    select.value = locationId;
                } else {
                    select.value = ''; // Semua Lokasi
                }
            }
        });
    </script>

    <!-- Logout Modal Script -->
    <script>
        function showLogoutModal() {
            const logoutModal = new bootstrap.Modal(document.getElementById('logoutModal'));
            logoutModal.show();
        }

        function confirmLogout() {
            // Clear localStorage flags to prevent re-login
            localStorage.setItem('shouldBeLoggedIn', 'false');
            sessionStorage.clear();

            // Submit logout form
            document.getElementById('logoutForm').submit();
        }

        function showAddNewModal() {
            const addNewModal = new bootstrap.Modal(document.getElementById('addNewModal'));
            addNewModal.show();
        }

        // Sidebar Toggle and Mobile Menu
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
            const mobileMenuToggle = document.getElementById('mobileMenuToggle');
            const mobileMenuClose = document.getElementById('mobileMenuClose');
            const sidebar = document.querySelector('.drivvo-sidebar');
            const mainContent = document.querySelector('.main-content');
            const overlay = document.getElementById('sidebarOverlay');

            // Load sidebar state from localStorage (for desktop > 1024px)
            const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (sidebarCollapsed && window.innerWidth > 1024) {
                sidebar.classList.add('collapsed');
                mainContent.classList.add('sidebar-collapsed');
                sidebarToggleBtn.classList.add('collapsed');
            }

            // Desktop Sidebar Toggle
            if (sidebarToggleBtn) {
                sidebarToggleBtn.addEventListener('click', function() {
                    sidebar.classList.toggle('collapsed');
                    mainContent.classList.toggle('sidebar-collapsed');
                    sidebarToggleBtn.classList.toggle('collapsed');

                    // Save state to localStorage
                    const isCollapsed = sidebar.classList.contains('collapsed');
                    localStorage.setItem('sidebarCollapsed', isCollapsed);
                });
            }

            // Mobile & Tablet Drawer Menu Functions
            function openSidebar() {
                sidebar.classList.add('active');
                overlay.classList.add('active');
                document.body.style.overflow = 'hidden';
            }

            function closeSidebar() {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                document.body.style.overflow = '';
            }

            if (mobileMenuToggle) {
                mobileMenuToggle.addEventListener('click', openSidebar);
            }

            if (mobileMenuClose) {
                mobileMenuClose.addEventListener('click', closeSidebar);
            }

            if (overlay) {
                overlay.addEventListener('click', closeSidebar);
            }

            // Close sidebar when clicking a link on mobile/tablet
            const sidebarLinks = sidebar.querySelectorAll('.drivvo-nav-link');
            sidebarLinks.forEach(link => {
                link.addEventListener('click', function() {
                    if (window.innerWidth <= 1024) {
                        closeSidebar();
                    }
                });
            });

            // Handle window resize
            let resizeTimer;
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function() {
                    if (window.innerWidth > 1024) {
                        closeSidebar();
                        // Restore collapsed state on desktop
                        const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
                        if (isCollapsed) {
                            sidebar.classList.add('collapsed');
                            mainContent.classList.add('sidebar-collapsed');
                            sidebarToggleBtn.classList.add('collapsed');
                        }
                    } else {
                        // Remove collapsed state on mobile/tablet drawer
                        sidebar.classList.remove('collapsed');
                        mainContent.classList.remove('sidebar-collapsed');
                    }
                }, 250);
            });

            // Tooltip attributes for sidebar items
            const navLinks = sidebar.querySelectorAll('.drivvo-nav-link');
            navLinks.forEach(link => {
                const text = link.querySelector('.nav-text');
                if (text && !link.getAttribute('title')) {
                    link.setAttribute('title', text.textContent.trim());
                }
            });
        });
    </script>

    <!-- Global Search Dropdown Helper -->
    <script>
        // Global function to clear search input
        window.clearSearch = function(inputId, buttonId) {
            const input = document.getElementById(inputId);
            const button = document.getElementById(buttonId);
            if (input) {
                input.value = '';
                input.focus();
                input.dispatchEvent(new Event('input'));
            }
            if (button) {
                button.style.display = 'none';
            }
        };

        // Auto-focus search input when dropdown opens
        document.addEventListener('DOMContentLoaded', function() {
            // Handle all Bootstrap dropdowns
            document.querySelectorAll('[data-bs-toggle="dropdown"]').forEach(function(dropdown) {
                dropdown.addEventListener('shown.bs.dropdown', function() {
                    const dropdownMenu = this.nextElementSibling;
                    if (dropdownMenu) {
                        const searchInput = dropdownMenu.querySelector('input[type="text"], input[type="search"]');
                        if (searchInput) {
                            setTimeout(() => {
                                searchInput.focus();
                            }, 100);
                        }
                    }
                });
            });

            // Handle modal search inputs
            document.querySelectorAll('.modal').forEach(function(modal) {
                modal.addEventListener('shown.bs.modal', function() {
                    const searchInput = this.querySelector('input[id$="SearchInput"], input[id="searchInput"]');
                    if (searchInput) {
                        setTimeout(() => {
                            searchInput.focus();
                        }, 300);
                    }
                });
            });

            // Add clear button functionality to all search inputs
            document.querySelectorAll('input[id$="SearchInput"], input[id="searchInput"]').forEach(function(input) {
                const clearBtn = document.getElementById('clear' + input.id.charAt(0).toUpperCase() + input.id.slice(1).replace('Input', ''));
                if (clearBtn) {
                    input.addEventListener('input', function() {
                        clearBtn.style.display = this.value ? 'block' : 'none';
                    });
                }
            });
        });
    </script>

    <!-- Animated Radial Action Menu Controller -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function closeAllRadialMenus() {
                document.querySelectorAll('.radial-action-wrap.is-open').forEach(function(wrap) {
                    wrap.classList.remove('is-open');
                    const trigger = wrap.querySelector('.radial-trigger-btn');
                    const menu    = wrap.querySelector('.radial-ring-menu');
                    if (trigger) {
                        trigger.setAttribute('aria-expanded', 'false');
                        const icon = trigger.querySelector('i');
                        if (icon) {
                            icon.classList.remove('fa-times');
                            icon.classList.add('fa-ellipsis-v');
                        }
                    }
                    if (menu) {
                        menu.classList.remove('is-open');
                    }
                });
            }

            document.addEventListener('click', function(e) {
                const closedMenu = e.target.closest('.radial-ring-menu:not(.is-open)');
                if (closedMenu) {
                    e.preventDefault();
                    e.stopPropagation();
                    const wrap = closedMenu.closest('.radial-action-wrap');
                    const btn  = wrap ? wrap.querySelector('.radial-trigger-btn') : null;
                    if (btn) btn.click();
                    return;
                }
            }, true);

            document.addEventListener('click', function(e) {
                const trigger = e.target.closest('.radial-trigger-btn');
                if (!trigger) {
                    if (!e.target.closest('.radial-ring-menu')) {
                        closeAllRadialMenus();
                    }
                    return;
                }

                e.preventDefault();
                e.stopPropagation();

                const wrap = trigger.closest('.radial-action-wrap');
                const menu = wrap ? wrap.querySelector('.radial-ring-menu') : null;
                if (!wrap || !menu) return;

                const wasOpen = wrap.classList.contains('is-open');
                closeAllRadialMenus();
                if (wasOpen) return;

                const rect  = trigger.getBoundingClientRect();
                const cx    = rect.left + rect.width / 2;
                const cy    = rect.top + rect.height / 2;
                const items = menu.querySelectorAll('.radial-action-item');
                const count = items.length;

                menu.style.left = cx + 'px';
                menu.style.top  = cy + 'px';

                const pad         = 74;
                const spaceRight  = window.innerWidth - cx;
                const spaceLeft   = cx;
                const spaceTop    = cy;
                const spaceBottom = window.innerHeight - cy;

                let startAngleDeg = -90;
                let sweepDeg      = 360;
                let radius        = count >= 4 ? 50 : 44;
                let haloX         = 0;
                let haloY         = 0;

                if (spaceRight < pad) {
                    if (spaceTop < pad) {
                        startAngleDeg = 105;
                        sweepDeg      = 95;
                        haloX         = -22;
                        haloY         = 18;
                    } else if (spaceBottom < pad) {
                        startAngleDeg = 165;
                        sweepDeg      = 95;
                        haloX         = -22;
                        haloY         = -18;
                    } else {
                        startAngleDeg = 110;
                        sweepDeg      = 140;
                        haloX         = -24;
                    }
                    radius = count >= 4 ? 54 : 46;
                } else if (spaceLeft < pad) {
                    startAngleDeg = -70;
                    sweepDeg      = 140;
                    haloX         = 24;
                    radius        = count >= 4 ? 54 : 46;
                } else if (spaceTop < pad) {
                    startAngleDeg = 15;
                    sweepDeg      = 150;
                    haloY         = 22;
                } else if (spaceBottom < pad) {
                    startAngleDeg = -165;
                    sweepDeg      = 150;
                    haloY         = -22;
                }

                menu.style.setProperty('--halo-x', haloX + 'px');
                menu.style.setProperty('--halo-y', haloY + 'px');

                document.querySelectorAll('.radial-item-btn[title]').forEach(function(btn) {
                    const label = btn.getAttribute('title');
                    if (label) {
                        btn.setAttribute('data-tooltip', label);
                        if (!btn.getAttribute('aria-label')) {
                            btn.setAttribute('aria-label', label);
                        }
                        btn.removeAttribute('title');
                    }
                });

                items.forEach(function(item, idx) {
                    let angleDeg;
                    if (count === 1) {
                        angleDeg = spaceRight < pad ? 180 : -90;
                    } else if (sweepDeg >= 360) {
                        angleDeg = startAngleDeg + (idx * (360 / count));
                    } else {
                        angleDeg = startAngleDeg + (idx * (sweepDeg / (count - 1)));
                    }
                    const rad = (angleDeg * Math.PI) / 180;
                    const tx  = Math.round(Math.cos(rad) * radius);
                    const ty  = Math.round(Math.sin(rad) * radius);
                    item.style.setProperty('--tx', tx + 'px');
                    item.style.setProperty('--ty', ty + 'px');
                    item.style.setProperty('--idx', String(idx));
                    item.classList.toggle('tooltip-bottom', (cy + ty) < 48);
                });

                wrap.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
                const icon = trigger.querySelector('i');
                if (icon) {
                    icon.classList.remove('fa-ellipsis-v');
                    icon.classList.add('fa-times');
                }

                requestAnimationFrame(function() {
                    menu.classList.add('is-open');
                });
            });

            document.addEventListener('click', function(e) {
                const modalBtn = e.target.closest('.radial-item-btn[data-bs-toggle="modal"]');
                if (modalBtn) {
                    setTimeout(closeAllRadialMenus, 40);
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') closeAllRadialMenus();
            });

            window.addEventListener('scroll', closeAllRadialMenus, true);
            window.addEventListener('resize', closeAllRadialMenus);
        });
    </script>

    <!-- shadcn/ui Global AlertDialog Component -->
    <div id="shadcnAlertDialog"
         class="shadcn-dialog-overlay"
         role="alertdialog"
         aria-modal="true"
         aria-labelledby="shadcnDialogTitle"
         aria-describedby="shadcnDialogDesc">
        <div class="shadcn-dialog-panel">
            <div class="shadcn-dialog-header">
                <div id="shadcnDialogIcon" class="shadcn-dialog-icon variant-destructive">
                    <i class="fas fa-trash-alt"></i>
                </div>
                <div class="shadcn-dialog-body">
                    <h2 id="shadcnDialogTitle" class="shadcn-dialog-title">Hapus Data Ini?</h2>
                    <p id="shadcnDialogDesc" class="shadcn-dialog-desc"></p>
                    <div id="shadcnDialogNote" class="shadcn-dialog-note" style="display: none;">
                        <i class="fas fa-info-circle"></i>
                        <span id="shadcnDialogNoteText"></span>
                    </div>
                </div>
            </div>
            <div class="shadcn-dialog-footer">
                <button type="button" id="shadcnDialogCancel" class="shadcn-btn shadcn-btn-outline">Batal</button>
                <button type="button" id="shadcnDialogConfirm" class="shadcn-btn shadcn-btn-destructive">Ya, Hapus</button>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const overlay    = document.getElementById('shadcnAlertDialog');
            const iconBox    = document.getElementById('shadcnDialogIcon');
            const titleEl    = document.getElementById('shadcnDialogTitle');
            const descEl     = document.getElementById('shadcnDialogDesc');
            const noteBox    = document.getElementById('shadcnDialogNote');
            const noteTextEl = document.getElementById('shadcnDialogNoteText');
            const cancelBtn  = document.getElementById('shadcnDialogCancel');
            const confirmBtn = document.getElementById('shadcnDialogConfirm');

            let activeResolver = null;
            let lastFocusedEl  = null;

            function closeDialog(result) {
                if (!overlay || !activeResolver) return;
                const resolve = activeResolver;
                activeResolver = null;
                overlay.classList.remove('is-open');
                document.body.style.overflow = '';
                if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') {
                    lastFocusedEl.focus();
                }
                lastFocusedEl = null;
                resolve(result);
            }

            window.shadcnConfirm = function(options) {
                const opts = typeof options === 'string' ? { description: options } : (options || {});
                const variant     = opts.variant === 'default' ? 'default' : 'destructive';
                const title       = opts.title || (variant === 'destructive' ? 'Konfirmasi Hapus' : 'Konfirmasi Tindakan');
                const description = opts.description || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
                const entity      = opts.entity || '';
                const note        = opts.note || '';
                const cancelText  = opts.cancelText || 'Batal';
                const confirmText = opts.confirmText || (variant === 'destructive' ? 'Ya, Hapus' : 'Lanjutkan');

                if (!overlay) {
                    return Promise.resolve(window.confirm(description));
                }

                // Close any open radial menu before displaying dialog
                document.querySelectorAll('.radial-action-wrap.is-open').forEach(function(wrap) {
                    wrap.classList.remove('is-open');
                    const menu = wrap.querySelector('.radial-ring-menu');
                    if (menu) menu.classList.remove('is-open');
                    const trigger = wrap.querySelector('.radial-trigger-btn');
                    if (trigger) {
                        trigger.setAttribute('aria-expanded', 'false');
                        const i = trigger.querySelector('i');
                        if (i) {
                            i.classList.remove('fa-times');
                            i.classList.add('fa-ellipsis-v');
                        }
                    }
                });

                titleEl.textContent = title;

                // Safely render description + highlighted entity without raw HTML injection
                descEl.textContent = '';
                if (entity && description.includes(':name')) {
                    const parts = description.split(':name');
                    parts.forEach(function(part, idx) {
                        descEl.appendChild(document.createTextNode(part));
                        if (idx < parts.length - 1) {
                            const strong = document.createElement('strong');
                            strong.className = 'shadcn-dialog-entity';
                            strong.textContent = entity;
                            descEl.appendChild(strong);
                        }
                    });
                } else {
                    descEl.appendChild(document.createTextNode(description));
                    if (entity) {
                        descEl.appendChild(document.createTextNode(' '));
                        const strong = document.createElement('strong');
                        strong.className = 'shadcn-dialog-entity';
                        strong.textContent = '"' + entity + '"';
                        descEl.appendChild(strong);
                        descEl.appendChild(document.createTextNode('?'));
                    }
                }

                if (note) {
                    noteTextEl.textContent = note;
                    noteBox.style.display = 'flex';
                } else {
                    noteTextEl.textContent = '';
                    noteBox.style.display = 'none';
                }

                iconBox.className = 'shadcn-dialog-icon variant-' + variant;
                iconBox.innerHTML = variant === 'destructive'
                    ? '<i class="fas fa-trash-alt"></i>'
                    : '<i class="fas fa-check-circle"></i>';

                cancelBtn.textContent = cancelText;
                confirmBtn.textContent = confirmText;
                confirmBtn.className = 'shadcn-btn ' + (variant === 'destructive' ? 'shadcn-btn-destructive' : 'shadcn-btn-primary');

                lastFocusedEl = document.activeElement;
                overlay.classList.add('is-open');
                document.body.style.overflow = 'hidden';

                requestAnimationFrame(function() {
                    // Focus cancel button by default on destructive dialogs (safe UX)
                    (variant === 'destructive' ? cancelBtn : confirmBtn).focus();
                });

                return new Promise(function(resolve) {
                    activeResolver = resolve;
                });
            };

            window.confirmFormSubmit = function(event, options) {
                const form = event.target && event.target.closest ? event.target.closest('form') : event.target;
                if (!form) return true;
                if (form.dataset.shadcnConfirmed === '1') {
                    return true;
                }
                event.preventDefault();
                window.shadcnConfirm(options).then(function(ok) {
                    if (ok) {
                        form.dataset.shadcnConfirmed = '1';
                        HTMLFormElement.prototype.submit.call(form);
                    }
                });
                return false;
            };

            if (cancelBtn) {
                cancelBtn.addEventListener('click', function() { closeDialog(false); });
            }
            if (confirmBtn) {
                confirmBtn.addEventListener('click', function() { closeDialog(true); });
            }
            if (overlay) {
                overlay.addEventListener('click', function(e) {
                    if (e.target === overlay) closeDialog(false);
                });
            }
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && overlay && overlay.classList.contains('is-open')) {
                    e.preventDefault();
                    closeDialog(false);
                }
            });

            // Declarative interceptor for <form data-confirm="...">
            document.addEventListener('submit', function(e) {
                const form = e.target;
                if (!form || !form.dataset || !form.dataset.confirm) return;
                if (form.dataset.shadcnConfirmed === '1') return;

                e.preventDefault();
                window.shadcnConfirm({
                    title: form.dataset.confirmTitle || (form.dataset.confirmVariant === 'default' ? 'Konfirmasi Tindakan' : 'Konfirmasi Hapus'),
                    description: form.dataset.confirm,
                    entity: form.dataset.confirmEntity || '',
                    note: form.dataset.confirmNote || '',
                    confirmText: form.dataset.confirmBtn || (form.dataset.confirmVariant === 'default' ? 'Lanjutkan' : 'Ya, Hapus'),
                    cancelText: form.dataset.confirmCancel || 'Batal',
                    variant: form.dataset.confirmVariant || 'destructive'
                }).then(function(ok) {
                    if (ok) {
                        form.dataset.shadcnConfirmed = '1';
                        HTMLFormElement.prototype.submit.call(form);
                    }
                });
            }, true);
        })();
    </script>

    <!-- Floating Row Hover Mini-Thumbnail Preview Controller -->
    <div id="rowHoverPreviewCard" class="row-hover-preview-card" aria-hidden="true"></div>
    <script>
        (function() {
            const card = document.getElementById('rowHoverPreviewCard');
            if (!card) return;
            const supportsHover = window.matchMedia && window.matchMedia('(hover: hover)').matches;
            if (!supportsHover) return;

            let hoverTimer = null;
            let activeRow = null;

            function hidePreview() {
                clearTimeout(hoverTimer);
                activeRow = null;
                card.classList.remove('is-visible');
            }

            function positionCard(row, clientX) {
                const margin = 12;
                const rect = row.getBoundingClientRect();
                const cardW = card.offsetWidth || 96;
                const cardH = card.offsetHeight || 64;

                let left = clientX + 14;
                if (left + cardW + margin > window.innerWidth) {
                    left = clientX - cardW - 14;
                }
                if (left < margin) left = margin;

                // Anchor strictly above or below the hovered row so table cells remain uncovered
                let top = rect.top - cardH - 6;
                if (top < margin) {
                    top = rect.bottom + 6;
                }
                if (top + cardH + margin > window.innerHeight) {
                    top = window.innerHeight - cardH - margin;
                }

                card.style.left = left + 'px';
                card.style.top = top + 'px';
            }

            function makeThumb(imgUrl, fallbackLogo, initials, isSquare) {
                const box = document.createElement('div');
                box.className = 'rhp-thumb' + (isSquare ? ' is-square' : '');

                if (imgUrl) {
                    const img = document.createElement('img');
                    img.className = 'rhp-cover';
                    img.src = imgUrl;
                    img.alt = '';
                    box.appendChild(img);
                } else if (fallbackLogo) {
                    const logo = document.createElement('img');
                    logo.className = 'rhp-logo-fallback';
                    logo.src = fallbackLogo;
                    logo.alt = '';
                    box.appendChild(logo);
                } else if (initials) {
                    const init = document.createElement('div');
                    init.className = 'rhp-thumb-initials';
                    init.textContent = initials;
                    box.appendChild(init);
                } else {
                    const icon = document.createElement('i');
                    icon.className = 'fas fa-car rhp-thumb-icon';
                    box.appendChild(icon);
                }

                return box;
            }

            function renderPreview(data) {
                card.textContent = '';

                if (data.mode === 'customer') {
                    card.appendChild(makeThumb(data.customerPhoto, null, data.customerInitials || 'P', true));
                    return;
                }

                if (data.mode === 'vehicle') {
                    card.appendChild(makeThumb(data.image, data.fallbackLogo, null, !data.image));
                    return;
                }

                if (data.mode === 'order') {
                    // Vehicle / handover thumbnail + Customer thumbnail
                    card.appendChild(makeThumb(data.image, data.fallbackLogo, null, !data.image));
                    card.appendChild(makeThumb(data.customerPhoto, null, data.customerInitials || 'P', true));
                }
            }

            document.addEventListener('mouseover', function(e) {
                const row = e.target.closest('tr[data-hover-preview]');
                if (!row) {
                    hidePreview();
                    return;
                }

                if (
                    e.target.closest('td.col-actions, .radial-action-wrap, .radial-ring-menu') ||
                    document.querySelector('.radial-action-wrap.is-open, .shadcn-dialog-overlay.is-open')
                ) {
                    hidePreview();
                    return;
                }

                if (row === activeRow) {
                    positionCard(row, e.clientX);
                    return;
                }

                clearTimeout(hoverTimer);
                activeRow = row;
                const cx = e.clientX;

                hoverTimer = setTimeout(function() {
                    if (activeRow !== row) return;
                    try {
                        const data = JSON.parse(row.getAttribute('data-hover-preview') || '{}');
                        renderPreview(data);
                        card.classList.add('is-visible');
                        positionCard(row, cx);
                    } catch (err) {
                        hidePreview();
                    }
                }, 120);
            });

            document.addEventListener('mousemove', function(e) {
                if (!activeRow || !card.classList.contains('is-visible')) return;
                if (e.target.closest('td.col-actions, .radial-action-wrap, .radial-ring-menu')) {
                    hidePreview();
                    return;
                }
                positionCard(activeRow, e.clientX);
            });

            document.addEventListener('mouseout', function(e) {
                if (!activeRow) return;
                const nextRow = e.relatedTarget && e.relatedTarget.closest ? e.relatedTarget.closest('tr[data-hover-preview]') : null;
                if (nextRow !== activeRow) {
                    hidePreview();
                }
            });

            window.addEventListener('scroll', hidePreview, true);
            document.addEventListener('mousedown', hidePreview);
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') hidePreview();
            });
        })();
    </script>

    <!-- Dropdown dengan kolom pencarian: <select data-searchable> -->
    <script src="{{ asset('js/searchable-select.js') }}?v=20261208"></script>

    @stack('scripts')

    <!-- Auto Logout Configuration -->
    @auth
    <script src="{{ asset('js/auto-logout.js') }}?v=2.3.0"></script>
    @endauth

    @include('layouts.currency-script')
</body>
</html>



























