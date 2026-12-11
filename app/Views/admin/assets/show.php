<?php

declare(strict_types=1);

$this->extend('layouts/main');
$this->section('content');
?>
<div class="overview-banner p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <a href="<?= site_url('admin/assets') ?>" class="text-decoration-none small fw-medium" style="color: var(--brand-primary);">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Master Aset
            </a>
            <h1 class="h5 fw-bold mt-2 mb-1 tabular-nums"><?= esc((string) $asset['asset_code']) ?> — <?= esc((string) $asset['name']) ?></h1>
            <p class="text-secondary small mb-0">
                Kategori: <strong><?= esc((string) ($asset['category_name'] ?? '-')) ?></strong> •
                Departemen: <strong><?= esc((string) ($asset['department_name'] ?? '-')) ?></strong>
            </p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-brand-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#moveRoomModal" style="min-height: 38px;">
                <i class="bi bi-arrow-left-right me-1"></i>Pindah Ruangan
            </button>
            <button type="button" class="btn btn-light border btn-sm px-3" data-bs-toggle="modal" data-bs-target="#editAssetModal" style="border-radius: 10px; min-height: 38px;">
                <i class="bi bi-pencil me-1"></i>Edit Aset
            </button>
        </div>
    </div>
</div>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-lg-6">
        <div class="surface-card p-3 p-lg-4 h-100">
            <h2 class="h6 fw-bold mb-3">Identitas &amp; Status Aset</h2>
            <dl class="row small mb-0">
                <dt class="col-sm-5 text-secondary">Kode Aset</dt>
                <dd class="col-sm-7 fw-semibold tabular-nums"><?= esc((string) $asset['asset_code']) ?></dd>
                <dt class="col-sm-5 text-secondary">Status</dt>
                <dd class="col-sm-7 text-capitalize fw-semibold"><?= esc((string) $asset['status']) ?></dd>
                <dt class="col-sm-5 text-secondary">Kondisi</dt>
                <dd class="col-sm-7 text-capitalize"><?= esc((string) $asset['condition']) ?></dd>
                <dt class="col-sm-5 text-secondary">Brand / Model</dt>
                <dd class="col-sm-7"><?= esc((string) ($asset['brand'] ?? '-')) ?> / <?= esc((string) ($asset['model'] ?? '-')) ?></dd>
                <dt class="col-sm-5 text-secondary">Serial Number</dt>
                <dd class="col-sm-7 tabular-nums"><?= esc((string) ($asset['serial_number'] ?? '-')) ?></dd>
                <dt class="col-sm-5 text-secondary">Pembelian / Garansi</dt>
                <dd class="col-sm-7 tabular-nums"><?= esc((string) ($asset['purchase_date'] ?? '-')) ?> s/d <?= esc((string) ($asset['warranty_expiry_date'] ?? '-')) ?></dd>
            </dl>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="surface-card p-3 p-lg-4 h-100">
            <h2 class="h6 fw-bold mb-3">Lokasi Fisik Saat Ini</h2>
            <?php if (!empty($asset['room_name'])) : ?>
                <div class="p-3 rounded-3 border mb-3" style="background-color: var(--bg-subtle); border-color: var(--border-subtle) !important;">
                    <div class="fw-bold"><?= esc((string) $asset['room_name']) ?> <span class="text-secondary small">(<?= esc((string) ($asset['room_code'] ?? '')) ?>)</span></div>
                    <div class="text-secondary small mt-1"><?= esc((string) ($asset['floor_name'] ?? '-')) ?> • <?= esc((string) ($asset['building_name'] ?? '-')) ?></div>
                </div>
            <?php else : ?>
                <div class="alert alert-light border small">Aset belum ditempatkan pada ruangan tertentu.</div>
            <?php endif; ?>
            <div class="text-secondary small">Catatan: perubahan lokasi aset tidak mengubah snapshot lokasi pada tiket yang sudah tercatat sebelumnya.</div>
        </div>
    </div>
</div>

<!-- Histori Perpindahan Ruangan -->
<div class="surface-card p-3 p-lg-4 mb-4">
    <h2 class="h6 fw-bold mb-3">Histori Perpindahan Ruangan</h2>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background-color: var(--bg-subtle);">
                <tr>
                    <th class="py-2 px-3">Waktu</th>
                    <th class="py-2 px-3">Dari Ruangan</th>
                    <th class="py-2 px-3">Ke Ruangan</th>
                    <th class="py-2 px-3">Alasan</th>
                    <th class="py-2 px-3">Petugas</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($locationHistories === []) : ?>
                    <tr>
                        <td colspan="5" class="text-center py-4 text-secondary">Belum ada histori perpindahan ruangan.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($locationHistories as $h) : ?>
                        <tr>
                            <td class="px-3 py-2 small tabular-nums"><?= esc((string) $h['moved_at']) ?></td>
                            <td class="px-3 py-2 small"><?= esc((string) ($h['from_room_name'] ?? 'Awal / Tidak Ada')) ?></td>
                            <td class="px-3 py-2 small fw-semibold"><?= esc((string) ($h['to_room_name'] ?? 'Tidak Ditempatkan')) ?></td>
                            <td class="px-3 py-2 small"><?= esc((string) ($h['reason'] ?? '-')) ?></td>
                            <td class="px-3 py-2 small"><?= esc((string) ($h['actor_name'] ?? '-')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Histori Perbaikan Aset -->
<div class="surface-card p-3 p-lg-4">
    <h2 class="h6 fw-bold mb-3">Histori Perbaikan Aset (Tiket Resolved / Closed)</h2>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background-color: var(--bg-subtle);">
                <tr>
                    <th class="py-2 px-3">No. Tiket</th>
                    <th class="py-2 px-3">Subjek &amp; Kategori</th>
                    <th class="py-2 px-3">Diagnosis / Tindakan / Solusi</th>
                    <th class="py-2 px-3">Tanggal Selesai</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($repairHistories === []) : ?>
                    <tr>
                        <td colspan="4" class="text-center py-4 text-secondary">Belum ada histori perbaikan aset.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($repairHistories as $rep) : ?>
                        <tr>
                            <td class="px-3 py-2 fw-semibold tabular-nums"><?= esc((string) $rep['ticket_number']) ?></td>
                            <td class="px-3 py-2 small">
                                <div class="fw-semibold"><?= esc((string) $rep['subject']) ?></div>
                                <div class="text-secondary"><?= esc((string) ($rep['category_name'] ?? '-')) ?></div>
                            </td>
                            <td class="px-3 py-2 small">
                                <?php if (!empty($rep['solution']) || !empty($rep['diagnosis'])) : ?>
                                    <div><strong>Diagnosis:</strong> <?= esc((string) ($rep['diagnosis'] ?? '-')) ?></div>
                                    <div><strong>Tindakan:</strong> <?= esc((string) ($rep['action_taken'] ?? '-')) ?></div>
                                    <div><strong>Solusi:</strong> <?= esc((string) ($rep['solution'] ?? '-')) ?></div>
                                <?php else : ?>
                                    <span class="text-muted">Menunggu detail episode resolusi</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2 small tabular-nums"><?= esc((string) ($rep['resolved_at'] ?? $rep['created_at'] ?? '-')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Pindah Ruangan -->
<div class="modal fade" id="moveRoomModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px;">
            <form action="<?= site_url('admin/assets/' . (int) $asset['id'] . '/move-room') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Pindah Ruangan Aset</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Ruangan Tujuan</label>
                        <select name="to_room_id" class="form-select" style="border-radius: 10px;">
                            <option value="">-- Lepas Penempatan Ruangan --</option>
                            <?php foreach ($rooms as $r) : ?>
                                <option value="<?= (int) $r['id'] ?>" <?= (int) ($asset['room_id'] ?? 0) === (int) $r['id'] ? 'selected' : '' ?>>
                                    <?= esc((string) ($r['building_name'] ?? '')) ?> • <?= esc((string) ($r['floor_name'] ?? '')) ?> — <?= esc((string) $r['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Alasan Perpindahan *</label>
                        <input type="text" name="reason" class="form-control" style="border-radius: 10px;" required placeholder="Contoh: Relokasi meja kerja tim operasional">
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button><button type="submit" class="btn btn-brand-primary px-4">Simpan Perpindahan</button></div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Aset -->
<div class="modal fade" id="editAssetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px;">
            <form action="<?= site_url('admin/assets/' . (int) $asset['id'] . '/update') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Master Aset</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label fw-medium">Kode Aset *</label><input type="text" name="asset_code" value="<?= esc((string) $asset['asset_code']) ?>" class="form-control" style="border-radius: 10px;" required></div>
                        <div class="col-md-6"><label class="form-label fw-medium">Nama Aset *</label><input type="text" name="name" value="<?= esc((string) $asset['name']) ?>" class="form-control" style="border-radius: 10px;" required></div>
                        <div class="col-md-4"><label class="form-label fw-medium">Kondisi *</label><select name="condition" class="form-select" style="border-radius: 10px;">
                                <option value="good" <?= $asset['condition'] === 'good' ? 'selected' : '' ?>>Good</option>
                                <option value="fair" <?= $asset['condition'] === 'fair' ? 'selected' : '' ?>>Fair</option>
                                <option value="poor" <?= $asset['condition'] === 'poor' ? 'selected' : '' ?>>Poor</option>
                                <option value="damaged" <?= $asset['condition'] === 'damaged' ? 'selected' : '' ?>>Damaged</option>
                            </select></div>
                        <div class="col-md-4"><label class="form-label fw-medium">Status *</label><select name="status" class="form-select" style="border-radius: 10px;">
                                <option value="active" <?= $asset['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="maintenance" <?= $asset['status'] === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                <option value="inactive" <?= $asset['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                <option value="disposed" <?= $asset['status'] === 'disposed' ? 'selected' : '' ?>>Disposed</option>
                            </select></div>
                        <div class="col-md-4"><label class="form-label fw-medium">Brand</label><input type="text" name="brand" value="<?= esc((string) ($asset['brand'] ?? '')) ?>" class="form-control" style="border-radius: 10px;"></div>
                        <div class="col-md-6"><label class="form-label fw-medium">Model</label><input type="text" name="model" value="<?= esc((string) ($asset['model'] ?? '')) ?>" class="form-control" style="border-radius: 10px;"></div>
                        <div class="col-md-6"><label class="form-label fw-medium">Serial Number</label><input type="text" name="serial_number" value="<?= esc((string) ($asset['serial_number'] ?? '')) ?>" class="form-control" style="border-radius: 10px;"></div>
                        <input type="hidden" name="category_id" value="<?= (int) $asset['category_id'] ?>">
                        <input type="hidden" name="department_id" value="<?= esc((string) ($asset['department_id'] ?? '')) ?>">
                        <div class="col-12"><label class="form-label fw-medium">Deskripsi</label><textarea name="description" rows="2" class="form-control" style="border-radius: 10px;"><?= esc((string) ($asset['description'] ?? '')) ?></textarea></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button><button type="submit" class="btn btn-brand-primary px-4">Simpan Perubahan</button></div>
            </form>
        </div>
    </div>
</div>
<?php
$this->endSection();
