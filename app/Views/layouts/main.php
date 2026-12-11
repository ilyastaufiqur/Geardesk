<?php

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token-name" content="<?= esc(csrf_token()) ?>">
    <meta name="csrf-token-value" content="<?= esc(csrf_hash()) ?>">
    <title><?= esc($title ?? 'GearDesk IT Helpdesk') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('favicon.svg?v=2') ?>">
    <link rel="alternate icon" type="image/x-icon" href="<?= base_url('favicon.ico?v=2') ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --brand-primary: #0F4C81;
            --brand-primary-hover: #0B3861;
            --brand-accent: #0284C7;
            --brand-gradient: linear-gradient(135deg, #0F4C81 0%, #0284C7 100%);
            --brand-gradient-soft: linear-gradient(135deg, rgba(15, 76, 129, 0.09) 0%, rgba(2, 132, 199, 0.16) 100%);
            --sidebar-gradient: linear-gradient(180deg, #F8FBFF 0%, #FFFFFF 36%, #EFF6FF 100%);
            --bg-canvas: #EEF3F8;
            --bg-surface: #FFFFFF;
            --bg-subtle: #F1F5F9;
            --border-subtle: #DCE3EC;
            --text-primary: #0F172A;
            --text-secondary: #475569;
            --text-muted: #64748B;
            --status-success: #15803D;
            --status-success-bg: #DCFCE7;
            --status-warning: #B45309;
            --status-warning-bg: #FEF3C7;
            --status-danger: #B91C1C;
            --status-danger-bg: #FEE2E2;
            --status-info: #1D4ED8;
            --status-info-bg: #DBEAFE;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: 14px;
            line-height: 20px;
            color: var(--text-primary);
            background: radial-gradient(circle at 0% 0%, rgba(2, 132, 199, 0.08) 0%, transparent 40%),
                radial-gradient(circle at 100% 0%, rgba(15, 76, 129, 0.08) 0%, transparent 44%),
                var(--bg-canvas);
            min-height: 100vh;
            overflow-x: hidden;
        }

        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }

        /* Shell Wrapper */
        .app-shell {
            display: flex;
            gap: 18px;
            padding: 16px;
            max-width: 1600px;
            margin: 0 auto;
        }

        /* Rounded Floating Sidebar dengan Gradasi Konsep IT */
        .app-sidebar {
            width: 256px;
            min-height: calc(100vh - 32px);
            background: var(--sidebar-gradient);
            border: 1px solid #C7DCF0;
            border-radius: 20px;
            box-shadow: 0 6px 24px rgba(15, 76, 129, 0.06);
            position: sticky;
            top: 16px;
            align-self: flex-start;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .sidebar-scroll-body {
            flex: 1 1 auto;
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
        }

        .sidebar-brand-header {
            padding: 20px 20px 14px;
            background: linear-gradient(135deg, rgba(15, 76, 129, 0.08) 0%, rgba(2, 132, 199, 0.14) 100%);
            border-bottom: 1px solid #D6E4F2;
        }

        .brand-icon-box {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: var(--brand-gradient);
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(15, 76, 129, 0.25);
            flex-shrink: 0;
        }

        .brand-mark {
            color: var(--text-primary);
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        .nav-section-label {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            color: var(--text-muted);
            padding: 12px 20px 6px;
            white-space: nowrap;
        }

        .app-sidebar .nav-link,
        .offcanvas-body .nav-link {
            color: var(--text-secondary);
            font-weight: 500;
            border-radius: 12px;
            margin: 3px 12px;
            padding: 10px 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid transparent;
            transition: background 0.18s ease, color 0.18s ease, border-color 0.18s ease;
            max-width: calc(100% - 24px);
            overflow: hidden;
            white-space: nowrap;
        }

        .app-sidebar .nav-link>span:not(.badge),
        .offcanvas-body .nav-link>span:not(.badge) {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .app-sidebar .nav-link i,
        .offcanvas-body .nav-link i {
            flex-shrink: 0;
        }

        .app-sidebar .nav-link:hover,
        .offcanvas-body .nav-link:hover {
            background: linear-gradient(90deg, rgba(15, 76, 129, 0.08) 0%, rgba(2, 132, 199, 0.14) 100%);
            border-color: rgba(2, 132, 199, 0.22);
            color: var(--brand-primary);
        }

        .app-sidebar .nav-link.active,
        .offcanvas-body .nav-link.active {
            background: var(--brand-gradient);
            color: #FFFFFF;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(15, 76, 129, 0.24);
        }

        .app-sidebar .nav-link.parent-active,
        .offcanvas-body .nav-link.parent-active {
            background: var(--brand-gradient-soft);
            border-color: rgba(2, 132, 199, 0.25);
            color: var(--brand-primary);
            font-weight: 600;
        }

        .nav-collapse-btn .chevron-icon {
            font-size: 12px;
            transition: transform 0.2s ease;
            flex-shrink: 0;
        }

        .nav-collapse-btn[aria-expanded="true"] .chevron-icon {
            transform: rotate(180deg);
        }

        .nav-submenu {
            margin: 4px 12px 8px 24px;
            padding-left: 10px;
            border-left: 2px solid #93C5FD;
            overflow: hidden;
        }

        .nav-sublink {
            display: block;
            padding: 7px 10px;
            margin: 2px 0;
            border-radius: 10px;
            font-size: 13px;
            color: var(--text-secondary);
            text-decoration: none;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: background 0.15s ease, color 0.15s ease;
        }

        .nav-sublink:hover {
            background: linear-gradient(90deg, rgba(15, 76, 129, 0.07) 0%, rgba(2, 132, 199, 0.13) 100%);
            color: var(--brand-primary);
        }

        .nav-sublink.active {
            color: #FFFFFF;
            background: var(--brand-gradient);
            font-weight: 600;
        }

        /* Content Column & Rounded Top Utility Bar */
        .app-main-column {
            flex: 1 1 auto;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .app-topbar {
            background-color: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            padding: 10px 18px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }

        .topbar-chip {
            background-color: var(--bg-subtle);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            padding: 6px 12px;
        }

        .surface-card {
            background-color: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
        }

        .overview-banner {
            background: linear-gradient(125deg, #FFFFFF 0%, #F0F7FF 52%, #E0F2FE 100%);
            border: 1px solid #BAE6FD;
            border-radius: 18px;
            position: relative;
            overflow: hidden;
        }

        .overview-banner::after {
            content: '';
            position: absolute;
            right: -40px;
            top: -40px;
            width: 180px;
            height: 180px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(2, 132, 199, 0.16) 0%, transparent 70%);
            pointer-events: none;
        }

        .kpi-subcard {
            background-color: rgba(255, 255, 255, 0.88);
            border: 1px solid var(--border-subtle);
            border-radius: 14px;
            backdrop-filter: blur(4px);
        }

        .btn-brand-primary {
            background: var(--brand-gradient);
            border: none;
            color: #FFFFFF;
            border-radius: 10px;
            font-weight: 600;
            box-shadow: 0 3px 10px rgba(15, 76, 129, 0.2);
        }

        .btn-brand-primary:hover,
        .btn-brand-primary:focus {
            background: linear-gradient(135deg, #0B3861 0%, #0369A1 100%);
            color: #FFFFFF;
        }

        .mobile-bottom-nav {
            background: var(--sidebar-gradient);
            border-top: 1px solid #C7DCF0;
            border-top-left-radius: 18px;
            border-top-right-radius: 18px;
            box-shadow: 0 -4px 16px rgba(15, 76, 129, 0.08);
            z-index: 1030;
        }

        @media (max-width: 767.98px) {
            .app-shell {
                padding: 12px;
            }

            body {
                padding-bottom: 72px;
            }
        }
    </style>
    <?= $this->renderSection('styles') ?>
</head>

<body>
    <?php
    $session     = session();
    $userRole    = strtolower((string) ($session->get('user_role') ?? 'employee'));
    $userName    = (string) ($session->get('user_name') ?? 'Pengguna');
    $unreadCount = (int) ($unread_notifications_count ?? 0);
    $currentUri  = uri_string();
    ?>
    <a href="#main-content" class="visually-hidden-focusable">Skip to main content</a>

    <div class="app-shell">
        <!-- Floating Rounded Sidebar dengan Gradasi Konsep IT (Desktop) -->
        <aside class="app-sidebar d-none d-lg-flex flex-shrink-0" aria-label="Navigasi utama">
            <div class="sidebar-brand-header d-flex align-items-center gap-2">
                <span class="brand-icon-box">
                    <i class="bi bi-qr-code-scan fs-5"></i>
                </span>
                <div class="overflow-hidden">
                    <div class="brand-mark fs-6 lh-1 text-truncate">GearDesk</div>
                    <div class="text-muted text-truncate" style="font-size: 11px;">IT Helpdesk &amp; Asset QR</div>
                </div>
            </div>
            <div class="sidebar-scroll-body">
                <?= $this->include('partials/sidebar_nav') ?>
            </div>
        </aside>

        <!-- Offcanvas Drawer (Tablet & Mobile) -->
        <div class="offcanvas offcanvas-start" tabindex="-1" id="tabletSidebar" aria-labelledby="tabletSidebarLabel" style="background: var(--sidebar-gradient); border-top-right-radius: 20px; border-bottom-right-radius: 20px;">
            <div class="offcanvas-header sidebar-brand-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="brand-icon-box" style="width: 32px; height: 32px; border-radius: 9px;">
                        <i class="bi bi-qr-code-scan"></i>
                    </span>
                    <h5 class="offcanvas-title brand-mark fs-6 mb-0" id="tabletSidebarLabel">GearDesk IT</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
            </div>
            <div class="offcanvas-body p-0 overflow-x-hidden">
                <?= $this->include('partials/sidebar_nav') ?>
            </div>
        </div>

        <!-- Main Right Area -->
        <div class="app-main-column">
            <header class="app-topbar d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 gap-sm-3">
                    <button class="btn btn-light border d-inline-flex d-lg-none align-items-center justify-content-center" type="button" data-bs-toggle="offcanvas" data-bs-target="#tabletSidebar" aria-label="Buka navigasi" style="border-radius: 10px; width: 38px; height: 38px;">
                        <i class="bi bi-list fs-5"></i>
                    </button>

                    <a href="<?= site_url('dashboard') ?>" class="d-flex d-lg-none text-decoration-none align-items-center gap-2 brand-mark">
                        <span class="brand-icon-box" style="width: 32px; height: 32px; border-radius: 9px;">
                            <i class="bi bi-qr-code-scan"></i>
                        </span>
                        <span>GearDesk</span>
                    </a>

                    <div class="topbar-chip d-none d-md-flex align-items-center gap-2">
                        <span class="fw-semibold" style="font-size: 13px;"><?= esc($page_heading ?? ($title ?? 'Dashboard')) ?></span>
                        <span class="text-secondary small">• <?= esc(date('d M Y')) ?></span>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <a href="<?= site_url('scan') ?>" class="btn btn-sm btn-outline-primary d-none d-sm-inline-flex align-items-center gap-1 px-3" style="border-radius: 10px; min-height: 36px;">
                        <i class="bi bi-upc-scan"></i>
                        <span>Scan QR</span>
                    </a>

                    <a href="<?= site_url('notifications') ?>" class="btn btn-light position-relative border d-inline-flex align-items-center justify-content-center" style="border-color: var(--border-subtle); border-radius: 10px; width: 36px; height: 36px;" aria-label="Notifikasi">
                        <i class="bi bi-bell"></i>
                        <?php if ($unreadCount > 0) : ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger tabular-nums" aria-live="polite">
                                <?= $unreadCount > 99 ? '99+' : $unreadCount ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <div class="dropdown">
                        <button class="btn btn-light border d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="border-color: var(--border-subtle); border-radius: 10px; min-height: 36px;">
                            <i class="bi bi-person-circle text-primary"></i>
                            <span class="d-none d-md-inline fw-medium" style="font-size: 13px;"><?= esc($userName) ?></span>
                            <span class="badge rounded-pill text-bg-primary text-uppercase" style="font-size: 10px; background: var(--brand-gradient);"><?= esc($userRole) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="border-radius: 12px;">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-semibold small"><?= esc($userName) ?></div>
                                <div class="text-secondary small text-capitalize">Role: <?= esc($userRole) ?></div>
                            </li>
                            <li><a class="dropdown-item" href="<?= site_url('dashboard') ?>"><i class="bi bi-grid-1x2 me-2"></i>Dashboard</a></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li class="px-2">
                                <form action="<?= site_url('logout') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="dropdown-item text-danger rounded">
                                        <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <main id="main-content" class="flex-grow-1">
                <?php if (session()->getFlashdata('success')) : ?>
                    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert" style="border-radius: 12px;">
                        <i class="bi bi-check-circle-fill"></i>
                        <div><?= esc(session()->getFlashdata('success')) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('error')) : ?>
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert" style="border-radius: 12px;">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <div><?= esc(session()->getFlashdata('error')) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                <?php endif; ?>

                <?= $this->renderSection('content') ?>
            </main>
        </div>
    </div>

    <nav class="mobile-bottom-nav d-md-none fixed-bottom py-1" aria-label="Navigasi cepat mobile">
        <div class="row g-0 text-center">
            <div class="col">
                <a href="<?= site_url('dashboard') ?>" class="d-flex flex-column align-items-center justify-content-center py-1 text-decoration-none <?= str_starts_with($currentUri, 'dashboard') ? 'fw-semibold text-primary' : 'text-secondary' ?>" style="min-height: 44px;">
                    <i class="bi bi-grid-1x2 fs-5"></i>
                    <span style="font-size: 11px;">Home</span>
                </a>
            </div>
            <div class="col">
                <a href="<?= site_url('scan') ?>" class="d-flex flex-column align-items-center justify-content-center py-1 text-decoration-none <?= str_starts_with($currentUri, 'scan') ? 'fw-semibold text-primary' : 'text-secondary' ?>" style="min-height: 44px;">
                    <i class="bi bi-qr-code-scan fs-5"></i>
                    <span style="font-size: 11px;">Scan QR</span>
                </a>
            </div>
            <div class="col">
                <a href="<?= site_url('tickets') ?>" class="d-flex flex-column align-items-center justify-content-center py-1 text-decoration-none <?= str_starts_with($currentUri, 'tickets') ? 'fw-semibold text-primary' : 'text-secondary' ?>" style="min-height: 44px;">
                    <i class="bi bi-ticket-detailed fs-5"></i>
                    <span style="font-size: 11px;">Tiket</span>
                </a>
            </div>
            <div class="col">
                <button type="button" class="w-100 border-0 bg-transparent d-flex flex-column align-items-center justify-content-center py-1 text-secondary" data-bs-toggle="offcanvas" data-bs-target="#tabletSidebar" style="min-height: 44px;">
                    <i class="bi bi-three-dots fs-5"></i>
                    <span style="font-size: 11px;">Lainnya</span>
                </button>
            </div>
        </div>
    </nav>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const GearDeskHttp = {
            getCsrf() {
                const nameMeta = document.querySelector('meta[name="csrf-token-name"]');
                const valMeta = document.querySelector('meta[name="csrf-token-value"]');
                return {
                    name: nameMeta ? nameMeta.getAttribute('content') : 'csrf_test_name',
                    token: valMeta ? valMeta.getAttribute('content') : ''
                };
            },
            updateCsrfFromResponse(data) {
                if (data && data.csrf_token_name && data.csrf_hash) {
                    const nameMeta = document.querySelector('meta[name="csrf-token-name"]');
                    const valMeta = document.querySelector('meta[name="csrf-token-value"]');
                    if (nameMeta) nameMeta.setAttribute('content', data.csrf_token_name);
                    if (valMeta) valMeta.setAttribute('content', data.csrf_hash);
                }
            },
            async postJson(url, payload = {}) {
                const csrf = this.getCsrf();
                const body = Object.assign({}, payload, {
                    [csrf.name]: csrf.token
                });
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf.token
                    },
                    body: JSON.stringify(body)
                });
                const json = await response.json().catch(() => ({}));
                this.updateCsrfFromResponse(json);
                if (!response.ok) {
                    throw new Error(json.message || 'Terjadi kesalahan pada server.');
                }
                return json;
            }
        };
    </script>
    <?= $this->renderSection('scripts') ?>
</body>

</html>