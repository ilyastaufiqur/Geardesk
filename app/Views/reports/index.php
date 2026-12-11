<?php

declare(strict_types=1);

$this->extend('layouts/main');
$this->section('content');

$queryParams = http_build_query(array_merge(['tab' => $tab], $filters));
?>
<div class="overview-banner p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <span class="badge rounded-pill" style="background: var(--brand-gradient); font-size: 11px;">
                <i class="bi bi-file-earmark-bar-graph me-1"></i>Laporan &amp; Ekspor
            </span>
            <h1 class="h5 fw-bold mt-2 mb-1">Laporan Operasional Helpdesk &amp; Aset IT</h1>
            <p class="text-secondary small mb-0">Data ekspor XLSX dan PDF mengikuti filter, periode, dan hak akses peran aktif secara identik.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= site_url('reports/export-xlsx?' . $queryParams) ?>" class="btn btn-success btn-sm px-3 d-inline-flex align-items-center gap-1" style="border-radius: 10px; min-height: 38px;">
                <i class="bi bi-file-earmark-excel"></i><span>Ekspor XLSX</span>
            </a>
            <a href="<?= site_url('reports/export-pdf?' . $queryParams) ?>" target="_blank" rel="noopener" class="btn btn-danger btn-sm px-3 d-inline-flex align-items-center gap-1" style="border-radius: 10px; min-height: 38px;">
                <i class="bi bi-file-earmark-pdf"></i><span>Ekspor PDF</span>
            </a>
        </div>
    </div>
</div>

<!-- Tab Jenis Laporan -->
<ul class="nav nav-pills gap-2 mb-4">
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'tickets' ? 'active' : '' ?>" href="<?= site_url('reports?tab=tickets') ?>" style="border-radius: 10px;">Ticket Report</a>
    </li>
    <?php if (in_array($role, ['admin', 'technician'], true)) : ?>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'technicians' ? 'active' : '' ?>" href="<?= site_url('reports?tab=technicians') ?>" style="border-radius: 10px;">Technician Performance</a>
        </li>
    <?php endif; ?>
    <?php if ($role === 'admin') : ?>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'assets' ? 'active' : '' ?>" href="<?= site_url('reports?tab=assets') ?>" style="border-radius: 10px;">Asset Report</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'audit' ? 'active' : '' ?>" href="<?= site_url('reports?tab=audit') ?>" style="border-radius: 10px;">Audit Report</a>
        </li>
    <?php endif; ?>
</ul>

<!-- Filter Form -->
<div class="surface-card p-3 p-lg-4 mb-4">
    <form action="<?= site_url('reports') ?>" method="get" class="row g-3 align-items-end">
        <input type="hidden" name="tab" value="<?= esc($tab) ?>">
        <div class="col-md-2">
            <label class="form-label small fw-medium text-secondary">Dari Tanggal</label>
            <input type="date" name="date_from" value="<?= esc((string) $filters['date_from']) ?>" class="form-control form-control-sm" style="border-radius: 8px;">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-medium text-secondary">Sampai Tanggal</label>
            <input type="date" name="date_to" value="<?= esc((string) $filters['date_to']) ?>" class="form-control form-control-sm" style="border-radius: 8px;">
        </div>
        <?php if ($tab === 'tickets') : ?>
            <div class="col-md-2">
                <label class="form-label small fw-medium text-secondary">Status</label>
                <select name="status" class="form-select form-select-sm" style="border-radius: 8px;">
                    <option value="">Semua</option>
                    <?php foreach (['open', 'in_progress', 'pending', 'resolved', 'closed'] as $st) : ?>
                        <option value="<?= $st ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= strtoupper(str_replace('_', ' ', $st)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-medium text-secondary">Prioritas</label>
                <select name="priority" class="form-select form-select-sm" style="border-radius: 8px;">
                    <option value="">Semua</option>
                    <?php foreach (['critical', 'high', 'medium', 'low'] as $pr) : ?>
                        <option value="<?= $pr ?>" <?= $filters['priority'] === $pr ? 'selected' : '' ?>><?= strtoupper($pr) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-medium text-secondary">Kategori</label>
                <select name="category_id" class="form-select form-select-sm" style="border-radius: 8px;">
                    <option value="">Semua</option>
                    <?php foreach ($categories as $cat) : ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (int) $filters['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>><?= esc((string) $cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-medium text-secondary">Gedung</label>
                <select name="building_id" class="form-select form-select-sm" style="border-radius: 8px;">
                    <option value="">Semua</option>
                    <?php foreach ($buildings as $bld) : ?>
                        <option value="<?= (int) $bld['id'] ?>" <?= (int) $filters['building_id'] === (int) $bld['id'] ? 'selected' : '' ?>><?= esc((string) $bld['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <?php if ($role === 'admin' && in_array($tab, ['tickets', 'technicians'], true)) : ?>
            <div class="col-md-2">
                <label class="form-label small fw-medium text-secondary">Teknisi</label>
                <select name="technician_id" class="form-select form-select-sm" style="border-radius: 8px;">
                    <option value="">Semua</option>
                    <?php foreach ($technicians as $t) : ?>
                        <option value="<?= (int) $t['id'] ?>" <?= (int) $filters['technician_id'] === (int) $t['id'] ? 'selected' : '' ?>><?= esc((string) $t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <?php if ($tab === 'audit' && $role === 'admin') : ?>
            <div class="col-md-3">
                <label class="form-label small fw-medium text-secondary">Aktor</label>
                <select name="actor_id" class="form-select form-select-sm" style="border-radius: 8px;">
                    <option value="">Semua</option>
                    <?php foreach ($actors as $act) : ?>
                        <option value="<?= (int) $act['id'] ?>" <?= (int) $filters['actor_id'] === (int) $act['id'] ? 'selected' : '' ?>><?= esc((string) $act['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium text-secondary">Kata Kunci Aksi</label>
                <input type="text" name="action" value="<?= esc((string) ($filters['action'] ?? '')) ?>" class="form-control form-control-sm" style="border-radius: 8px;" placeholder="mis. ticket.resolved">
            </div>
        <?php endif; ?>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-brand-primary btn-sm flex-grow-1">Terapkan</button>
            <a href="<?= site_url('reports?tab=' . esc($tab)) ?>" class="btn btn-light border btn-sm" style="border-radius: 8px;">Reset</a>
        </div>
    </form>
</div>

<!-- Pratinjau Tabel Laporan -->
<div class="surface-card overflow-hidden">
    <div class="table-responsive">
        <?php if ($tab === 'tickets') : ?>
            <table class="table table-hover align-middle mb-0">
                <thead style="background-color: var(--bg-subtle);">
                    <tr>
                        <th class="py-2 px-3">No. Tiket</th>
                        <th class="py-2 px-3">Subjek &amp; Kategori</th>
                        <th class="py-2 px-3">Aset / Lokasi Snapshot</th>
                        <th class="py-2 px-3">Pelapor &amp; PIC</th>
                        <th class="py-2 px-3">Status</th>
                        <th class="py-2 px-3">SLA Res</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($ticketRows === []) : ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-secondary small">Tidak ada data tiket pada periode dan filter yang dipilih.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($ticketRows as $r) : ?>
                            <tr>
                                <td class="px-3 py-2 fw-bold tabular-nums small"><?= esc((string) $r['ticket_number']) ?></td>
                                <td class="px-3 py-2 small">
                                    <div class="fw-semibold"><?= esc((string) $r['subject']) ?></div>
                                    <div class="text-secondary"><?= esc((string) ($r['category_name'] ?? '-')) ?></div>
                                </td>
                                <td class="px-3 py-2 small">
                                    <div class="fw-semibold tabular-nums"><?= esc((string) ($r['asset_code'] ?? 'Non-Aset')) ?></div>
                                    <div class="text-secondary"><?= esc((string) ($r['location_snapshot_text'] ?? '-')) ?></div>
                                </td>
                                <td class="px-3 py-2 small">
                                    <div>Pelapor: <?= esc((string) ($r['requester_name'] ?? '-')) ?></div>
                                    <div class="text-secondary">PIC: <?= esc((string) ($r['technician_name'] ?? '-')) ?></div>
                                </td>
                                <td class="px-3 py-2 small text-uppercase"><?= esc(str_replace('_', ' ', (string) $r['status'])) ?></td>
                                <td class="px-3 py-2 small text-uppercase"><?= esc(str_replace('_', ' ', (string) ($r['resolution_status'] ?? '-'))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php elseif ($tab === 'technicians') : ?>
            <table class="table table-hover align-middle mb-0">
                <thead style="background-color: var(--bg-subtle);">
                    <tr>
                        <th class="py-2 px-3">Teknisi</th>
                        <th class="py-2 px-3 text-end">Ditangani</th>
                        <th class="py-2 px-3 text-end">Resolved</th>
                        <th class="py-2 px-3 text-end">Breached</th>
                        <th class="py-2 px-3 text-end">Avg Response</th>
                        <th class="py-2 px-3 text-end">Avg Resolution</th>
                        <th class="py-2 px-3 text-end">SLA Compliance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($techRows as $tr) : ?>
                        <tr>
                            <td class="px-3 py-2 fw-semibold small"><?= esc((string) $tr['technician_name']) ?></td>
                            <td class="px-3 py-2 text-end tabular-nums small"><?= (int) $tr['handled_count'] ?></td>
                            <td class="px-3 py-2 text-end tabular-nums small"><?= (int) $tr['resolved_count'] ?></td>
                            <td class="px-3 py-2 text-end tabular-nums small"><?= (int) $tr['breached_count'] ?></td>
                            <td class="px-3 py-2 text-end tabular-nums small"><?= number_format((float) $tr['avg_response_mins'], 1) ?> m</td>
                            <td class="px-3 py-2 text-end tabular-nums small"><?= number_format((float) $tr['avg_resolution_mins'], 1) ?> m</td>
                            <td class="px-3 py-2 text-end fw-bold tabular-nums small"><?= number_format((float) $tr['sla_compliance_pct'], 1) ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif ($tab === 'audit') : ?>
            <table class="table table-hover align-middle mb-0">
                <thead style="background-color: var(--bg-subtle);">
                    <tr>
                        <th class="py-2 px-3">Waktu</th>
                        <th class="py-2 px-3">Aktor</th>
                        <th class="py-2 px-3">Jenis Aksi</th>
                        <th class="py-2 px-3">Entitas</th>
                        <th class="py-2 px-3">Alasan</th>
                        <th class="py-2 px-3">IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($auditRows === []) : ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-secondary small">Tidak ada catatan audit pada periode dan filter yang dipilih.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($auditRows as $al) : ?>
                            <tr>
                                <td class="px-3 py-2 small tabular-nums text-nowrap"><?= esc((string) ($al['created_at'] ?? '-')) ?></td>
                                <td class="px-3 py-2 small fw-semibold"><?= esc((string) ($al['actor_name'] ?? 'Sistem')) ?></td>
                                <td class="px-3 py-2 small"><span class="badge text-bg-light border"><?= esc((string) $al['action']) ?></span></td>
                                <td class="px-3 py-2 small tabular-nums"><?= esc((string) $al['entity_type']) ?> #<?= esc((string) ($al['entity_id'] ?? '-')) ?></td>
                                <td class="px-3 py-2 small"><?= esc((string) ($al['reason'] ?? '-')) ?></td>
                                <td class="px-3 py-2 small tabular-nums text-secondary"><?= esc((string) ($al['ip_address'] ?? '-')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php else : ?>
            <table class="table table-hover align-middle mb-0">
                <thead style="background-color: var(--bg-subtle);">
                    <tr>
                        <th class="py-2 px-3">Kode Aset</th>
                        <th class="py-2 px-3">Nama &amp; Kategori</th>
                        <th class="py-2 px-3">Lokasi</th>
                        <th class="py-2 px-3">Kondisi / Status</th>
                        <th class="py-2 px-3 text-end">Total Tiket</th>
                        <th class="py-2 px-3">Evaluasi &amp; Rekomendasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assetRows as $ar) : ?>
                        <tr>
                            <td class="px-3 py-2 fw-bold tabular-nums small"><?= esc((string) $ar['asset_code']) ?></td>
                            <td class="px-3 py-2 small"><?= esc((string) $ar['name']) ?> (<?= esc((string) ($ar['category_name'] ?? '-')) ?>)</td>
                            <td class="px-3 py-2 small"><?= esc((string) ($ar['building_name'] ?? '')) ?> &gt; <?= esc((string) ($ar['room_name'] ?? '-')) ?></td>
                            <td class="px-3 py-2 small text-uppercase"><?= esc((string) $ar['condition']) ?> / <?= esc((string) $ar['status']) ?></td>
                            <td class="px-3 py-2 text-end fw-bold tabular-nums small"><?= (int) $ar['ticket_count'] ?></td>
                            <td class="px-3 py-2 small"><?= esc((string) $ar['recommendation']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
<?php
$this->endSection();
