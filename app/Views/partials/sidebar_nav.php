<?php

declare(strict_types=1);

$session       = session();
$role          = strtolower((string) ($session->get('user_role') ?? 'employee'));
$currentUri    = uri_string();
$isAdminGroup  = str_starts_with($currentUri, 'admin/');
$isTicketGroup = str_starts_with($currentUri, 'tickets');
?>
<nav class="py-3" aria-label="Menu navigasi">
    <div class="nav-section-label">Operasional</div>

    <a class="nav-link <?= str_starts_with($currentUri, 'dashboard') ? 'active' : '' ?>" href="<?= site_url('dashboard') ?>">
        <i class="bi bi-grid-1x2"></i>
        <span>Dashboard</span>
    </a>

    <a class="nav-link <?= str_starts_with($currentUri, 'scan') ? 'active' : '' ?>" href="<?= site_url('scan') ?>">
        <i class="bi bi-qr-code-scan"></i>
        <span>Scan QR Aset</span>
    </a>

    <div>
        <button class="nav-link nav-collapse-btn w-100 text-start <?= $isTicketGroup ? 'parent-active' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#navTicketsSubmenu" aria-expanded="<?= $isTicketGroup ? 'true' : 'false' ?>" aria-controls="navTicketsSubmenu">
            <i class="bi bi-ticket-detailed"></i>
            <span class="flex-grow-1"><?= $role === 'employee' ? 'Tiket Saya' : 'Ticketing' ?></span>
            <i class="bi bi-chevron-down chevron-icon"></i>
        </button>
        <div class="collapse <?= $isTicketGroup ? 'show' : '' ?>" id="navTicketsSubmenu">
            <ul class="nav-submenu list-unstyled mb-1">
                <li>
                    <a class="nav-sublink <?= $currentUri === 'tickets' || (str_starts_with($currentUri, 'tickets/') && $currentUri !== 'tickets/create') ? 'active' : '' ?>" href="<?= site_url('tickets') ?>">
                        <?= $role === 'employee' ? 'Daftar Tiket Saya' : 'Antrean Tiket' ?>
                    </a>
                </li>
                <li>
                    <a class="nav-sublink <?= $currentUri === 'tickets/create' ? 'active' : '' ?>" href="<?= site_url('tickets/create') ?>">
                        Buat Tiket Baru
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <a class="nav-link <?= str_starts_with($currentUri, 'notifications') ? 'active' : '' ?>" href="<?= site_url('notifications') ?>">
        <i class="bi bi-bell"></i>
        <span>Notifikasi</span>
    </a>

    <a class="nav-link <?= str_starts_with($currentUri, 'reports') ? 'active' : '' ?>" href="<?= site_url('reports') ?>">
        <i class="bi bi-bar-chart-line"></i>
        <span>Laporan</span>
    </a>

    <?php if ($role === 'admin') : ?>
        <div class="nav-section-label mt-2">Manajemen &amp; Audit</div>

        <div>
            <button class="nav-link nav-collapse-btn w-100 text-start <?= $isAdminGroup ? 'parent-active' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#navAdminSubmenu" aria-expanded="<?= $isAdminGroup ? 'true' : 'false' ?>" aria-controls="navAdminSubmenu">
                <i class="bi bi-sliders"></i>
                <span class="flex-grow-1">Konfigurasi &amp; Aset</span>
                <i class="bi bi-chevron-down chevron-icon"></i>
            </button>
            <div class="collapse <?= $isAdminGroup ? 'show' : '' ?>" id="navAdminSubmenu">
                <ul class="nav-submenu list-unstyled mb-1">
                    <li>
                        <a class="nav-sublink <?= str_starts_with($currentUri, 'admin/assets') ? 'active' : '' ?>" href="<?= site_url('admin/assets') ?>">
                            Master Aset
                        </a>
                    </li>
                    <li>
                        <a class="nav-sublink <?= str_starts_with($currentUri, 'admin/organization') ? 'active' : '' ?>" href="<?= site_url('admin/organization') ?>">
                            Organisasi &amp; Lokasi
                        </a>
                    </li>
                    <li>
                        <a class="nav-sublink <?= str_starts_with($currentUri, 'admin/users') ? 'active' : '' ?>" href="<?= site_url('admin/users') ?>">
                            Manajemen User
                        </a>
                    </li>
                    <li>
                        <a class="nav-sublink <?= str_starts_with($currentUri, 'admin/sla') ? 'active' : '' ?>" href="<?= site_url('admin/sla') ?>">
                            Konfigurasi SLA
                        </a>
                    </li>
                    <li>
                        <a class="nav-sublink <?= str_starts_with($currentUri, 'admin/audit-logs') ? 'active' : '' ?>" href="<?= site_url('admin/audit-logs') ?>">
                            Audit Log
                        </a>
                    </li>
                    <li>
                        <a class="nav-sublink <?= str_starts_with($currentUri, 'admin/archives') ? 'active' : '' ?>" href="<?= site_url('admin/archives') ?>">
                            Data Arsip
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    <?php endif; ?>
</nav>