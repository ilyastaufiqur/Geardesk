<?php

declare(strict_types=1);

$this->extend('layouts/main');
$this->section('content');
?>
<style>
    @media print {
        .app-sidebar,
        .app-topbar,
        .mobile-bottom-nav,
        .no-print {
            display: none !important;
        }
        .app-shell {
            padding: 0 !important;
            display: block !important;
        }
        .qr-print-card {
            border: 2px solid #0F172A !important;
            box-shadow: none !important;
            margin: 0 auto !important;
            max-width: 380px !important;
            page-break-inside: avoid;
        }
    }
</style>

<div class="overview-banner p-3 p-lg-4 mb-4 no-print">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <a href="<?= site_url('admin/assets/' . (int) $asset['id']) ?>" class="text-decoration-none small fw-medium" style="color: var(--brand-primary);">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Detail Aset
            </a>
            <h1 class="h5 fw-bold mt-2 mb-1 tabular-nums">Label QR Aset: <?= esc((string) $asset_code) ?></h1>
            <p class="text-secondary small mb-0">QR Code hanya memuat URL lookup kode aset (tanpa data sensitif) dan dapat langsung dicetak atau diunduh sebagai SVG.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" onclick="window.print()" class="btn btn-brand-primary btn-sm px-3 d-inline-flex align-items-center gap-1" style="min-height: 38px;">
                <i class="bi bi-printer"></i><span>Cetak Label QR</span>
            </button>
            <a href="<?= site_url('admin/assets/' . (int) $asset['id'] . '/qr-download') ?>" class="btn btn-light border btn-sm px-3 d-inline-flex align-items-center gap-1" style="border-radius: 10px; min-height: 38px;">
                <i class="bi bi-download"></i><span>Unduh SVG</span>
            </a>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="surface-card p-4 text-center qr-print-card">
            <div class="text-uppercase fw-bold small text-secondary mb-1">GearDesk IT Helpdesk</div>
            <div class="fw-bold fs-5 tabular-nums mb-3" style="color: var(--brand-primary);"><?= esc((string) $asset_code) ?></div>

            <div class="d-inline-block p-3 bg-white border rounded-3 mb-3" style="border-color: var(--border-subtle) !important;">
                <?= $qr_svg ?>
            </div>

            <div class="fw-bold fs-6 mb-1"><?= esc((string) $asset['name']) ?></div>
            <div class="small text-secondary mb-2">
                <?= esc((string) ($asset['category_name'] ?? '-')) ?>
                <?php if (!empty($asset['department_name'])) : ?>
                    • <?= esc((string) $asset['department_name']) ?>
                <?php endif; ?>
            </div>
            <?php if (!empty($asset['building_name']) || !empty($asset['room_name'])) : ?>
                <div class="small fw-medium px-3 py-2 rounded-3 mb-3" style="background-color: var(--bg-subtle);">
                    <?= esc((string) ($asset['building_name'] ?? '-')) ?> &gt;
                    <?= esc((string) ($asset['floor_name'] ?? '-')) ?> &gt;
                    <?= esc((string) ($asset['room_name'] ?? '-')) ?>
                </div>
            <?php endif; ?>

            <div class="small text-muted text-break border-top pt-2" style="font-size: 11px;">
                <?= esc((string) $scan_url) ?>
            </div>
        </div>
    </div>
</div>
<?php
$this->endSection();
