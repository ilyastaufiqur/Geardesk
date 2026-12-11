<?php

declare(strict_types=1);

$this->extend('layouts/main');
$this->section('content');
?>
<div class="overview-banner p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <span class="badge rounded-pill" style="background: var(--brand-gradient); font-size: 11px;">
                <i class="bi bi-grid-1x2 me-1"></i>Role: <?= esc(strtoupper($role)) ?>
            </span>
            <h1 class="h5 fw-bold mt-2 mb-1">Ringkasan Operasional Helpdesk &amp; Aset IT</h1>
            <p class="text-secondary small mb-0">Pemantauan tiket aktif, kepatuhan SLA, dan riwayat penanganan real-time.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= site_url('scan') ?>" class="btn btn-light border btn-sm px-3 d-inline-flex align-items-center gap-1" style="border-radius: 10px; min-height: 38px;">
                <i class="bi bi-qr-code-scan"></i><span>Scan QR</span>
            </a>
            <a href="<?= site_url('tickets/create') ?>" class="btn btn-brand-primary btn-sm px-3 d-inline-flex align-items-center gap-1" style="min-height: 38px;">
                <i class="bi bi-plus-lg"></i><span>Buat Tiket</span>
            </a>
        </div>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="surface-card p-3">
            <div class="text-secondary small fw-medium">Tiket Open</div>
            <div class="fs-3 fw-bold mt-1 tabular-nums" style="color: var(--status-info);"><?= (int) $stats['open'] ?></div>
            <div class="text-muted" style="font-size: 11px;">
                <?= $role === 'technician' ? 'Belum ber-PIC: ' . (int) $stats['queue_unclaimed'] : 'Menunggu penanganan' ?>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="surface-card p-3">
            <div class="text-secondary small fw-medium">In Progress &amp; Pending</div>
            <div class="fs-3 fw-bold mt-1 tabular-nums"><?= (int) $stats['in_progress'] + (int) $stats['pending'] ?></div>
            <div class="text-muted" style="font-size: 11px;">
                Progress: <?= (int) $stats['in_progress'] ?> • Pending: <?= (int) $stats['pending'] ?>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="surface-card p-3">
            <div class="text-secondary small fw-medium"><?= $role === 'employee' ? 'Menunggu Konfirmasi' : 'SLA At Risk / Breached' ?></div>
            <?php if ($role === 'employee') : ?>
                <div class="fs-3 fw-bold mt-1 tabular-nums" style="color: var(--status-success);"><?= (int) $stats['resolved'] ?></div>
                <div class="text-muted" style="font-size: 11px;">Closed: <?= (int) $stats['closed'] ?> tiket</div>
            <?php else : ?>
                <div class="fs-3 fw-bold mt-1 tabular-nums" style="color: var(--status-danger);"><?= (int) $stats['sla_breached'] ?></div>
                <div class="text-muted" style="font-size: 11px;">At Risk: <?= (int) $stats['sla_at_risk'] ?> tiket</div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="surface-card p-3">
            <div class="text-secondary small fw-medium"><?= $role === 'admin' ? 'Aset Aktif / Maintenance' : 'Tiket Selesai' ?></div>
            <?php if ($role === 'admin') : ?>
                <div class="fs-3 fw-bold mt-1 tabular-nums"><?= (int) $stats['active_assets'] ?></div>
                <div class="text-muted" style="font-size: 11px;">Maintenance: <?= (int) $stats['maint_assets'] ?> aset</div>
            <?php else : ?>
                <div class="fs-3 fw-bold mt-1 tabular-nums" style="color: var(--status-success);"><?= (int) $stats['resolved'] + (int) $stats['closed'] ?></div>
                <div class="text-muted" style="font-size: 11px;">Resolved: <?= (int) $stats['resolved'] ?> • Closed: <?= (int) $stats['closed'] ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-3 g-lg-4">
    <div class="<?= $role === 'admin' ? 'col-lg-8' : 'col-12' ?>">
        <div class="surface-card overflow-hidden">
            <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
                <h2 class="h6 fw-bold mb-0">Aktivitas Tiket Terbaru</h2>
                <a href="<?= site_url('tickets') ?>" class="small text-decoration-none fw-medium" style="color: var(--brand-primary);">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: var(--bg-subtle);">
                        <tr>
                            <th class="py-2 px-3">No. Tiket</th>
                            <th class="py-2 px-3">Subjek</th>
                            <th class="py-2 px-3">Prioritas</th>
                            <th class="py-2 px-3">Status</th>
                            <th class="py-2 px-3">PIC</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recentTickets === []) : ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-secondary small">Belum ada aktivitas tiket.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($recentTickets as $rt) : ?>
                                <tr>
                                    <td class="px-3 py-2 fw-bold tabular-nums small">
                                        <a href="<?= site_url('tickets/' . (int) $rt['id']) ?>" class="text-decoration-none" style="color: var(--brand-primary);">
                                            <?= esc((string) $rt['ticket_number']) ?>
                                        </a>
                                    </td>
                                    <td class="px-3 py-2 small"><?= esc((string) $rt['subject']) ?></td>
                                    <td class="px-3 py-2 small text-uppercase"><?= esc((string) $rt['priority']) ?></td>
                                    <td class="px-3 py-2 small text-uppercase"><?= esc(str_replace('_', ' ', (string) $rt['status'])) ?></td>
                                    <td class="px-3 py-2 small"><?= esc((string) ($rt['assignee_name'] ?? '-')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if ($role === 'admin') : ?>
        <div class="col-lg-4">
            <div class="surface-card p-3 p-lg-4">
                <h2 class="h6 fw-bold mb-3">10 Aset dengan Tiket Terbanyak</h2>
                <?php if ($topAssets === []) : ?>
                    <div class="text-secondary small">Belum ada data tiket aset.</div>
                <?php else : ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($topAssets as $ta) : ?>
                            <div class="p-2 rounded-3 border d-flex align-items-center justify-content-between gap-2 small" style="background-color: var(--bg-subtle);">
                                <div>
                                    <div class="fw-bold tabular-nums"><?= esc((string) $ta['asset_code']) ?></div>
                                    <div class="text-secondary" style="font-size: 12px;"><?= esc((string) $ta['name']) ?></div>
                                </div>
                                <span class="badge rounded-pill <?= (int) $ta['ticket_count'] >= 3 ? 'text-bg-danger' : 'text-bg-primary' ?> tabular-nums">
                                    <?= (int) $ta['ticket_count'] ?> tiket
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php
$this->endSection();
