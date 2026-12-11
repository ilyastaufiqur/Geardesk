<?php

declare(strict_types=1);

$this->extend('layouts/main');
$this->section('content');
?>
<div class="overview-banner p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <span class="badge rounded-pill" style="background: var(--brand-gradient); font-size: 11px;">
                <i class="bi bi-shield-check me-1"></i>Audit Trail (Immutable)
            </span>
            <h1 class="h5 fw-bold mt-2 mb-1">Jejak Aktivitas Sistem</h1>
            <p class="text-secondary small mb-0">Menampilkan maksimal 200 catatan perubahan terbaru. Catatan audit tidak dapat diubah atau dihapus melalui antarmuka operasional.</p>
        </div>
    </div>
</div>

<div class="surface-card p-3 p-lg-4 mb-4">
    <form action="<?= site_url('admin/audit-logs') ?>" method="get" class="row g-3 align-items-end">
        <div class="col-md-2">
            <label class="form-label small fw-medium text-secondary">Dari Tanggal</label>
            <input type="date" name="date_from" value="<?= esc((string) $filters['date_from']) ?>" class="form-control form-control-sm" style="border-radius: 8px;">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-medium text-secondary">Sampai Tanggal</label>
            <input type="date" name="date_to" value="<?= esc((string) $filters['date_to']) ?>" class="form-control form-control-sm" style="border-radius: 8px;">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-medium text-secondary">Aktor</label>
            <select name="actor_id" class="form-select form-select-sm" style="border-radius: 8px;">
                <option value="">Semua</option>
                <?php foreach ($actors as $act) : ?>
                    <option value="<?= (int) $act['id'] ?>" <?= (int) $filters['actor_id'] === (int) $act['id'] ? 'selected' : '' ?>><?= esc((string) $act['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-medium text-secondary">Entitas</label>
            <select name="entity_type" class="form-select form-select-sm" style="border-radius: 8px;">
                <option value="">Semua</option>
                <?php foreach ($entityTypes as $et) : ?>
                    <option value="<?= esc((string) $et['entity_type']) ?>" <?= $filters['entity_type'] === (string) $et['entity_type'] ? 'selected' : '' ?>><?= esc((string) $et['entity_type']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-medium text-secondary">Kata Kunci Aksi</label>
            <input type="text" name="action" value="<?= esc((string) $filters['action']) ?>" class="form-control form-control-sm" style="border-radius: 8px;" placeholder="mis. user.updated">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-brand-primary btn-sm flex-grow-1">Filter</button>
            <a href="<?= site_url('admin/audit-logs') ?>" class="btn btn-light border btn-sm" style="border-radius: 8px;">Reset</a>
        </div>
    </form>
</div>

<div class="surface-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background-color: var(--bg-subtle);">
                <tr>
                    <th class="py-2 px-3">Waktu</th>
                    <th class="py-2 px-3">Aktor</th>
                    <th class="py-2 px-3">Aksi</th>
                    <th class="py-2 px-3">Entitas</th>
                    <th class="py-2 px-3">Alasan &amp; Perubahan</th>
                    <th class="py-2 px-3">IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($logs === []) : ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-secondary small">Belum ada rekaman audit yang sesuai filter.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($logs as $log) : ?>
                        <tr>
                            <td class="px-3 py-2 small tabular-nums text-nowrap"><?= esc((string) ($log['created_at'] ?? '-')) ?></td>
                            <td class="px-3 py-2 small">
                                <div class="fw-semibold"><?= esc((string) ($log['actor_name'] ?? 'Sistem')) ?></div>
                                <?php if (!empty($log['actor_email'])) : ?>
                                    <div class="text-secondary" style="font-size: 11px;"><?= esc((string) $log['actor_email']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2 small"><span class="badge text-bg-light border"><?= esc((string) $log['action']) ?></span></td>
                            <td class="px-3 py-2 small tabular-nums"><?= esc((string) $log['entity_type']) ?> #<?= esc((string) ($log['entity_id'] ?? '-')) ?></td>
                            <td class="px-3 py-2 small">
                                <?php if (!empty($log['reason'])) : ?>
                                    <div class="fw-medium"><?= esc((string) $log['reason']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($log['after_payload'])) : ?>
                                    <div class="text-secondary text-truncate" style="max-width: 340px; font-size: 11px;" title="<?= esc((string) $log['after_payload']) ?>">
                                        <?= esc((string) $log['after_payload']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2 small tabular-nums text-secondary"><?= esc((string) ($log['ip_address'] ?? '-')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$this->endSection();
