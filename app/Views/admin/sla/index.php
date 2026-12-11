<?php

declare(strict_types=1);

$this->extend('layouts/main');
$this->section('content');

$dayNames = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
    7 => 'Minggu',
];
?>
<div class="overview-banner p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <span class="badge rounded-pill" style="background: var(--brand-gradient); font-size: 11px;">
                <i class="bi bi-clock-history me-1"></i>SLA &amp; Kalender Kerja
            </span>
            <h1 class="h5 fw-bold mt-2 mb-1">Kebijakan SLA &amp; Kalender Kerja Efektif</h1>
            <p class="text-secondary small mb-0">Perubahan kebijakan SLA tersimpan sebagai snapshot pada tiket baru dan tidak mengubah tiket lama yang sudah berjalan.</p>
        </div>
    </div>
</div>

<!-- Kebijakan SLA per Prioritas -->
<div class="surface-card p-3 p-lg-4 mb-4">
    <h2 class="h6 fw-bold mb-3">Target Response &amp; Resolution SLA per Prioritas</h2>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background-color: var(--bg-subtle);">
                <tr>
                    <th class="py-2 px-3">Prioritas</th>
                    <th class="py-2 px-3">Response Target (Menit)</th>
                    <th class="py-2 px-3">Resolution Target (Menit)</th>
                    <th class="py-2 px-3">Ambang At Risk (%)</th>
                    <th class="py-2 px-3 text-end">Simpan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($policies as $pol) : ?>
                    <?php $formId = 'sla-policy-form-' . (int) $pol['id']; ?>
                    <tr>
                        <td class="px-3 py-2 fw-bold text-uppercase">
                            <form id="<?= esc($formId) ?>" action="<?= site_url('admin/sla/policies/' . (int) $pol['id'] . '/update') ?>" method="post" class="d-none">
                                <?= csrf_field() ?>
                            </form>
                            <?= esc((string) $pol['priority']) ?>
                        </td>
                        <td class="px-3 py-2" style="max-width: 150px;">
                            <input type="number" form="<?= esc($formId) ?>" name="response_target_minutes" min="5" value="<?= (int) $pol['response_target_minutes'] ?>" class="form-control form-control-sm tabular-nums" style="border-radius: 8px;" required aria-label="Response Target Menit">
                        </td>
                        <td class="px-3 py-2" style="max-width: 160px;">
                            <input type="number" form="<?= esc($formId) ?>" name="resolution_target_mins" min="15" value="<?= (int) $pol['resolution_target_mins'] ?>" class="form-control form-control-sm tabular-nums" style="border-radius: 8px;" required aria-label="Resolution Target Menit">
                        </td>
                        <td class="px-3 py-2" style="max-width: 130px;">
                            <input type="number" form="<?= esc($formId) ?>" name="at_risk_threshold_pct" min="5" max="90" value="<?= (int) $pol['at_risk_threshold_pct'] ?>" class="form-control form-control-sm tabular-nums" style="border-radius: 8px;" required aria-label="Ambang At Risk Persen">
                        </td>
                        <td class="px-3 py-2 text-end">
                            <button type="submit" form="<?= esc($formId) ?>" class="btn btn-sm btn-brand-primary px-3">Simpan</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="row g-3 g-lg-4">
    <!-- Jam Kerja -->
    <div class="col-lg-6">
        <div class="surface-card p-3 p-lg-4 h-100">
            <h2 class="h6 fw-bold mb-3">Jadwal Jam Kerja &amp; Istirahat</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead style="background-color: var(--bg-subtle);">
                        <tr>
                            <th class="py-2 px-2">Hari</th>
                            <th class="py-2 px-2">Kerja?</th>
                            <th class="py-2 px-2">Jam Kerja</th>
                            <th class="py-2 px-2">Istirahat</th>
                            <th class="py-2 px-2 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($businessHours as $bh) : ?>
                            <?php
                            $dow    = (int) $bh['day_of_week'];
                            $bhForm = 'bhForm' . (int) $bh['id'];
                            ?>
                            <tr>
                                <td class="px-2 py-2 fw-medium">
                                    <?= esc($dayNames[$dow] ?? (string) $dow) ?>
                                    <form id="<?= esc($bhForm) ?>" action="<?= site_url('admin/sla/business-hours/' . (int) $bh['id'] . '/update') ?>" method="post" class="d-none">
                                        <?= csrf_field() ?>
                                    </form>
                                </td>
                                <td class="px-2 py-2">
                                    <select form="<?= esc($bhForm) ?>" name="is_working" class="form-select form-select-sm" style="border-radius: 8px; min-width: 82px;">
                                        <option value="1" <?= (int) ($bh['is_working'] ?? 0) === 1 ? 'selected' : '' ?>>Kerja</option>
                                        <option value="0" <?= (int) ($bh['is_working'] ?? 0) !== 1 ? 'selected' : '' ?>>Libur</option>
                                    </select>
                                </td>
                                <td class="px-2 py-2 small tabular-nums">
                                    <div class="d-flex align-items-center gap-1">
                                        <input type="time" form="<?= esc($bhForm) ?>" name="start_time" value="<?= esc(substr((string) $bh['start_time'], 0, 5)) ?>" class="form-control form-control-sm tabular-nums" style="border-radius: 8px;">
                                        <span>-</span>
                                        <input type="time" form="<?= esc($bhForm) ?>" name="end_time" value="<?= esc(substr((string) $bh['end_time'], 0, 5)) ?>" class="form-control form-control-sm tabular-nums" style="border-radius: 8px;">
                                    </div>
                                </td>
                                <td class="px-2 py-2 small tabular-nums">
                                    <div class="d-flex align-items-center gap-1">
                                        <input type="time" form="<?= esc($bhForm) ?>" name="break_start" value="<?= esc(!empty($bh['break_start']) ? substr((string) $bh['break_start'], 0, 5) : '') ?>" class="form-control form-control-sm tabular-nums" style="border-radius: 8px;">
                                        <span>-</span>
                                        <input type="time" form="<?= esc($bhForm) ?>" name="break_end" value="<?= esc(!empty($bh['break_end']) ? substr((string) $bh['break_end'], 0, 5) : '') ?>" class="form-control form-control-sm tabular-nums" style="border-radius: 8px;">
                                    </div>
                                </td>
                                <td class="px-2 py-2 text-end">
                                    <button type="submit" form="<?= esc($bhForm) ?>" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;">Simpan</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Hari Libur -->
    <div class="col-lg-6">
        <div class="surface-card p-3 p-lg-4 h-100">
            <h2 class="h6 fw-bold mb-3">Kalender Hari Libur Nasional</h2>
            <form action="<?= site_url('admin/sla/holidays') ?>" method="post" class="row g-2 mb-3">
                <?= csrf_field() ?>
                <div class="col-sm-4">
                    <input type="date" name="holiday_date" class="form-control form-control-sm" style="border-radius: 8px;" required>
                </div>
                <div class="col-sm-5">
                    <input type="text" name="name" class="form-control form-control-sm" style="border-radius: 8px;" placeholder="Nama hari libur" required>
                </div>
                <div class="col-sm-3">
                    <button type="submit" class="btn btn-sm btn-brand-primary w-100">Tambah</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead style="background-color: var(--bg-subtle);">
                        <tr>
                            <th class="py-2 px-2">Tanggal</th>
                            <th class="py-2 px-2">Keterangan</th>
                            <th class="py-2 px-2 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($holidays === []) : ?>
                            <tr>
                                <td colspan="3" class="text-center py-3 text-secondary small">Belum ada hari libur terdaftar.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($holidays as $h) : ?>
                                <tr>
                                    <td class="px-2 py-2 small tabular-nums"><?= esc((string) $h['holiday_date']) ?></td>
                                    <td class="px-2 py-2 small"><?= esc((string) $h['name']) ?></td>
                                    <td class="px-2 py-2 text-end">
                                        <form action="<?= site_url('admin/sla/holidays/' . (int) $h['id'] . '/delete') ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" style="border-radius: 6px;">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php
$this->endSection();
