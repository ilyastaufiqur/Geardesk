<?php

declare(strict_types=1);

$this->extend('layouts/main');
$this->section('content');
?>
<div class="overview-banner p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-pill" style="background: var(--brand-gradient); font-size: 11px;">
                    <i class="bi bi-ticket-detailed me-1"></i>Ticketing &amp; Assignment
                </span>
                <span class="text-secondary small tabular-nums"><?= count($tickets) ?> tiket tampil</span>
            </div>
            <h1 class="h5 fw-bold mt-2 mb-1"><?= $role === 'employee' ? 'Daftar Tiket Saya' : 'Antrean & Daftar Tiket' ?></h1>
            <p class="text-secondary small mb-0">
                <?= $role === 'employee'
                    ? 'Pantau status tiket, tanggapan teknisi, dan konfirmasi penyelesaian tiket Anda.'
                    : 'Kelola antrean tiket masuk, ambil tiket Open yang belum ber-PIC, dan pantau progres penugasan.' ?>
            </p>
        </div>
        <a href="<?= site_url('tickets/create') ?>" class="btn btn-brand-primary d-inline-flex align-items-center gap-2 px-3" style="min-height: 40px;">
            <i class="bi bi-plus-lg"></i>
            <span>Buat Tiket</span>
        </a>
    </div>
</div>

<!-- Filter Bar -->
<div class="surface-card p-3 p-lg-4 mb-4">
    <form action="<?= site_url('tickets') ?>" method="get" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-medium text-secondary">Cari Nomor Tiket / Subjek / Kode Aset</label>
            <input type="text" name="q" value="<?= esc((string) ($filters['q'] ?? '')) ?>" class="form-control" style="border-radius: 10px;" placeholder="TKT-20261208-... atau AST-IT-...">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-medium text-secondary">Status</label>
            <select name="status" class="form-select" style="border-radius: 10px;">
                <option value="">Semua Status</option>
                <?php foreach (['open' => 'Open', 'in_progress' => 'In Progress', 'pending' => 'Pending', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $stVal => $stLbl) : ?>
                    <option value="<?= $stVal ?>" <?= ($filters['status'] ?? '') === $stVal ? 'selected' : '' ?>><?= $stLbl ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-medium text-secondary">Prioritas</label>
            <select name="priority" class="form-select" style="border-radius: 10px;">
                <option value="">Semua Prioritas</option>
                <?php foreach (['critical' => 'Critical', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low'] as $prVal => $prLbl) : ?>
                    <option value="<?= $prVal ?>" <?= ($filters['priority'] ?? '') === $prVal ? 'selected' : '' ?>><?= $prLbl ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-medium text-secondary">Kategori</label>
            <select name="category_id" class="form-select" style="border-radius: 10px;">
                <option value="">Semua Kategori</option>
                <?php foreach ($categories as $cat) : ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= (int) ($filters['category_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>>
                        <?= esc((string) $cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-brand-primary flex-grow-1" style="min-height: 38px;">Filter</button>
            <a href="<?= site_url('tickets') ?>" class="btn btn-light border" style="border-radius: 10px;">Reset</a>
        </div>
    </form>
</div>

<!-- Tabel Tiket -->
<div class="surface-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background-color: var(--bg-subtle);">
                <tr>
                    <th class="py-3 px-3">No. Tiket</th>
                    <th class="py-3 px-3">Subjek &amp; Kategori</th>
                    <th class="py-3 px-3">Aset &amp; Lokasi Snapshot</th>
                    <th class="py-3 px-3">Prioritas</th>
                    <th class="py-3 px-3">Status</th>
                    <th class="py-3 px-3">PIC Aktif</th>
                    <th class="py-3 px-3 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($tickets === []) : ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-secondary">Belum ada tiket yang sesuai dengan filter.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($tickets as $t) : ?>
                        <?php
                        $st = (string) ($t['status'] ?? 'open');
                        $pr = (string) ($t['priority'] ?? 'medium');
                        $hasPic = !empty($t['current_assignee_id']);
                        $canClaim = $role === 'technician' && $st === 'open' && !$hasPic;
                        $stStyle = match ($st) {
                            'resolved', 'closed' => 'background-color: var(--status-success-bg); color: var(--status-success);',
                            'pending'            => 'background-color: var(--status-warning-bg); color: var(--status-warning);',
                            default              => 'background-color: var(--status-info-bg); color: var(--status-info);',
                        };
                        $prStyle = match ($pr) {
                            'critical'         => 'background-color: var(--status-danger-bg); color: var(--status-danger);',
                            'high', 'medium'   => 'background-color: var(--status-warning-bg); color: var(--status-warning);',
                            default            => 'background-color: var(--bg-subtle); color: var(--text-secondary);',
                        };
                        ?>
                        <tr>
                            <td class="px-3 py-3 fw-bold tabular-nums">
                                <a href="<?= site_url('tickets/' . (int) $t['id']) ?>" class="text-decoration-none" style="color: var(--brand-primary);">
                                    <?= esc((string) $t['ticket_number']) ?>
                                </a>
                            </td>
                            <td class="px-3 py-3">
                                <div class="fw-semibold"><?= esc((string) $t['subject']) ?></div>
                                <div class="text-secondary small"><?= esc((string) ($t['category_name'] ?? '-')) ?> • <?= esc((string) ($t['requester_name'] ?? '-')) ?></div>
                            </td>
                            <td class="px-3 py-3 small">
                                <?php if (!empty($t['asset_code'])) : ?>
                                    <div class="fw-semibold tabular-nums"><?= esc((string) $t['asset_code']) ?></div>
                                <?php else : ?>
                                    <div class="text-muted">Non-Aset</div>
                                <?php endif; ?>
                                <div class="text-secondary"><?= esc((string) ($t['location_snapshot_text'] ?? '-')) ?></div>
                            </td>
                            <td class="px-3 py-3">
                                <span class="badge rounded-pill text-uppercase" style="<?= $prStyle ?> font-size: 11px;"><?= esc($pr) ?></span>
                            </td>
                            <td class="px-3 py-3">
                                <span class="badge rounded-pill text-uppercase" style="<?= $stStyle ?> font-size: 11px;"><?= esc(str_replace('_', ' ', $st)) ?></span>
                            </td>
                            <td class="px-3 py-3 small">
                                <?= !empty($t['assignee_name']) ? esc((string) $t['assignee_name']) : '<span class="text-muted">Belum di-assign</span>' ?>
                            </td>
                            <td class="px-3 py-3 text-end">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <?php if ($canClaim) : ?>
                                        <form action="<?= site_url('tickets/' . (int) $t['id'] . '/self-assign') ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="redirect_to" value="index">
                                            <button type="submit" class="btn btn-sm btn-brand-primary px-2" style="min-height: 32px;">
                                                Ambil Tiket
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="<?= site_url('tickets/' . (int) $t['id']) ?>" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;">
                                        <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$this->endSection();
