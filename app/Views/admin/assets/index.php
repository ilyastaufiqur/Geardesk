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
                    <i class="bi bi-pc-display me-1"></i>Inventaris Aset IT
                </span>
                <span class="text-secondary small tabular-nums"><?= count($assets) ?> aset tampil</span>
            </div>
            <h1 class="h5 fw-bold mt-2 mb-1">Master Aset IT</h1>
            <p class="text-secondary small mb-0">Kelola kode aset unik, kategori, kondisi, status, ruangan saat ini, dan departemen pemilik.</p>
        </div>
        <button type="button" class="btn btn-brand-primary d-inline-flex align-items-center gap-2 px-3" data-bs-toggle="modal" data-bs-target="#createAssetModal" style="min-height: 40px;">
            <i class="bi bi-plus-lg"></i>
            <span>Tambah Aset</span>
        </button>
    </div>
</div>

<!-- Filter Aset -->
<div class="surface-card p-3 p-lg-4 mb-4">
    <form action="<?= site_url('admin/assets') ?>" method="get" class="row g-3 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-medium text-secondary">Cari Kode / Nama / Serial</label>
            <input type="text" name="q" value="<?= esc((string) ($filters['q'] ?? '')) ?>" class="form-control" style="border-radius: 10px;" placeholder="Contoh: AST-IT-00001 atau ThinkPad">
        </div>
        <div class="col-md-3">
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
        <div class="col-md-2">
            <label class="form-label small fw-medium text-secondary">Status</label>
            <select name="status" class="form-select" style="border-radius: 10px;">
                <option value="">Semua Status</option>
                <?php foreach (['active' => 'Active', 'maintenance' => 'Maintenance', 'inactive' => 'Inactive', 'disposed' => 'Disposed'] as $stVal => $stLabel) : ?>
                    <option value="<?= $stVal ?>" <?= ($filters['status'] ?? '') === $stVal ? 'selected' : '' ?>><?= $stLabel ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-brand-primary flex-grow-1" style="min-height: 38px;">Filter</button>
            <a href="<?= site_url('admin/assets') ?>" class="btn btn-light border" style="border-radius: 10px;">Reset</a>
        </div>
    </form>
</div>

<!-- Tabel Master Aset -->
<div class="surface-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background-color: var(--bg-subtle);">
                <tr>
                    <th class="py-3 px-3">Kode Aset</th>
                    <th class="py-3 px-3">Nama &amp; Kategori</th>
                    <th class="py-3 px-3">Lokasi Ruangan</th>
                    <th class="py-3 px-3">Departemen</th>
                    <th class="py-3 px-3">Kondisi</th>
                    <th class="py-3 px-3">Status</th>
                    <th class="py-3 px-3 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($assets === []) : ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-secondary">Belum ada data aset yang sesuai.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($assets as $a) : ?>
                        <?php
                        $st   = (string) ($a['status'] ?? 'active');
                        $cond = (string) ($a['condition'] ?? 'good');
                        $stBadge = match ($st) {
                            'active'      => 'background-color: var(--status-success-bg); color: var(--status-success);',
                            'maintenance' => 'background-color: var(--status-warning-bg); color: var(--status-warning);',
                            default       => 'background-color: var(--status-danger-bg); color: var(--status-danger);',
                        };
                        $condBadge = match ($cond) {
                            'good', 'fair' => 'background-color: var(--status-info-bg); color: var(--status-info);',
                            default        => 'background-color: var(--status-danger-bg); color: var(--status-danger);',
                        };
                        ?>
                        <tr>
                            <td class="px-3 py-3 fw-bold tabular-nums">
                                <a href="<?= site_url('admin/assets/' . (int) $a['id']) ?>" class="text-decoration-none" style="color: var(--brand-primary);">
                                    <?= esc((string) $a['asset_code']) ?>
                                </a>
                            </td>
                            <td class="px-3 py-3">
                                <div class="fw-semibold"><?= esc((string) $a['name']) ?></div>
                                <div class="text-secondary small"><?= esc((string) ($a['category_name'] ?? '-')) ?></div>
                            </td>
                            <td class="px-3 py-3 small">
                                <?php if (!empty($a['room_name'])) : ?>
                                    <div class="fw-medium"><?= esc((string) $a['room_name']) ?></div>
                                    <div class="text-secondary"><?= esc((string) ($a['floor_name'] ?? '')) ?> • <?= esc((string) ($a['building_name'] ?? '')) ?></div>
                                <?php else : ?>
                                    <span class="text-muted">Belum ditempatkan</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-3 small"><?= esc((string) ($a['department_name'] ?? '-')) ?></td>
                            <td class="px-3 py-3">
                                <span class="badge rounded-pill text-capitalize" style="<?= $condBadge ?>"><?= esc($cond) ?></span>
                            </td>
                            <td class="px-3 py-3">
                                <span class="badge rounded-pill text-capitalize" style="<?= $stBadge ?>"><?= esc($st) ?></span>
                            </td>
                            <td class="px-3 py-3 text-end">
                                <a href="<?= site_url('admin/assets/' . (int) $a['id']) ?>" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;" title="Detail &amp; Riwayat">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <form action="<?= site_url('admin/assets/' . (int) $a['id'] . '/archive') ?>" method="post" class="d-inline" onsubmit="return confirm('Arsipkan aset ini?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius: 8px;" title="Arsipkan Aset">
                                        <i class="bi bi-archive"></i>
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

<!-- Modal Tambah Aset -->
<div class="modal fade" id="createAssetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px;">
            <form action="<?= site_url('admin/assets') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Master Aset</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Kode Aset Unik *</label>
                            <input type="text" name="asset_code" class="form-control" style="border-radius: 10px;" placeholder="AST-IT-00001" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Nama Aset *</label>
                            <input type="text" name="name" class="form-control" style="border-radius: 10px;" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Kategori Aset *</label>
                            <select name="category_id" class="form-select" style="border-radius: 10px;" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($categories as $cat) : ?>
                                    <option value="<?= (int) $cat['id'] ?>"><?= esc((string) $cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Departemen Pemilik</label>
                            <select name="department_id" class="form-select" style="border-radius: 10px;">
                                <option value="">-- Tidak Diatur --</option>
                                <?php foreach ($departments as $d) : ?>
                                    <option value="<?= (int) $d['id'] ?>"><?= esc((string) $d['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Ruangan Saat Ini</label>
                            <select name="room_id" class="form-select" style="border-radius: 10px;">
                                <option value="">-- Belum Ditempatkan --</option>
                                <?php foreach ($rooms as $r) : ?>
                                    <option value="<?= (int) $r['id'] ?>"><?= esc((string) ($r['building_name'] ?? '')) ?> • <?= esc((string) ($r['floor_name'] ?? '')) ?> — <?= esc((string) $r['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Kondisi *</label>
                            <select name="condition" class="form-select" style="border-radius: 10px;" required>
                                <option value="good">Good</option>
                                <option value="fair">Fair</option>
                                <option value="poor">Poor</option>
                                <option value="damaged">Damaged</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Status *</label>
                            <select name="status" class="form-select" style="border-radius: 10px;" required>
                                <option value="active">Active</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="inactive">Inactive</option>
                                <option value="disposed">Disposed</option>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label fw-medium">Brand</label><input type="text" name="brand" class="form-control" style="border-radius: 10px;"></div>
                        <div class="col-md-4"><label class="form-label fw-medium">Model</label><input type="text" name="model" class="form-control" style="border-radius: 10px;"></div>
                        <div class="col-md-4"><label class="form-label fw-medium">Serial Number</label><input type="text" name="serial_number" class="form-control" style="border-radius: 10px;"></div>
                        <div class="col-md-6"><label class="form-label fw-medium">Tanggal Pembelian</label><input type="date" name="purchase_date" class="form-control" style="border-radius: 10px;"></div>
                        <div class="col-md-6"><label class="form-label fw-medium">Akhir Garansi</label><input type="date" name="warranty_expiry_date" class="form-control" style="border-radius: 10px;"></div>
                        <div class="col-12"><label class="form-label fw-medium">Catatan / Deskripsi</label><textarea name="description" rows="2" class="form-control" style="border-radius: 10px;"></textarea></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button><button type="submit" class="btn btn-brand-primary px-4">Simpan Aset</button></div>
            </form>
        </div>
    </div>
</div>
<?php
$this->endSection();
