<?php

declare(strict_types=1);

$this->extend('layouts/main');
$this->section('content');
?>
<div class="overview-banner p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <a href="<?= site_url('tickets') ?>" class="text-decoration-none small fw-medium" style="color: var(--brand-primary);">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Tiket
            </a>
            <h1 class="h5 fw-bold mt-2 mb-1">Buat Tiket Gangguan / Dukungan IT</h1>
            <p class="text-secondary small mb-0">Prioritas awal default <strong>Medium</strong>; lampiran maksimal <strong>3 foto</strong> (maks. 2 MB/foto, JPG/JPEG/PNG/WEBP).</p>
        </div>
        <a href="<?= site_url('scan') ?>" class="btn btn-light border d-inline-flex align-items-center gap-2 px-3" style="border-radius: 10px; min-height: 38px;">
            <i class="bi bi-qr-code-scan"></i>
            <span>Scan QR Aset</span>
        </a>
    </div>
</div>

<?php if (!empty($asset_error)) : ?>
    <div class="alert alert-warning d-flex align-items-center gap-2 small" role="alert" style="border-radius: 12px;">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div><?= esc((string) $asset_error) ?></div>
    </div>
<?php endif; ?>

<div class="surface-card p-3 p-lg-4">
    <form action="<?= site_url('tickets') ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="row g-3 g-lg-4">
            <?php if (($role ?? '') === 'admin' && !empty($requester_list)) : ?>
                <div class="col-12">
                    <label for="requester_id" class="form-label fw-medium">Atas Nama Pelapor (Opsional — Khusus Admin)</label>
                    <select id="requester_id" name="requester_id" class="form-select" style="border-radius: 10px; min-height: 42px;">
                        <option value="">-- Diri Sendiri --</option>
                        <?php foreach ($requester_list as $reqUser) : ?>
                            <option value="<?= (int) $reqUser['id'] ?>" <?= (string) old('requester_id') === (string) $reqUser['id'] ? 'selected' : '' ?>>
                                <?= esc((string) $reqUser['name']) ?> (<?= esc((string) $reqUser['email']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-md-6">
                <label for="category_id" class="form-label fw-medium">Kategori Tiket <span class="text-danger">*</span></label>
                <select id="category_id" name="category_id" class="form-select" style="border-radius: 10px; min-height: 42px;" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($categories as $cat) : ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (string) old('category_id') === (string) $cat['id'] ? 'selected' : '' ?>>
                            <?= esc((string) $cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label for="asset_code" class="form-label fw-medium">Aset Terkait (Opsional untuk Insiden Non-Aset)</label>
                <?php $selectedAssetCode = strtoupper(trim((string) (old('asset_code') ?? ($asset_code ?? '')))); ?>
                <select id="asset_code" name="asset_code" class="form-select" style="border-radius: 10px; min-height: 42px;">
                    <option value="">-- Gangguan Non-Aset (Tidak Terkait Perangkat) --</option>
                    <?php foreach (($active_assets ?? []) as $aa) : ?>
                        <?php $aaCode = strtoupper(trim((string) $aa['asset_code'])); ?>
                        <option value="<?= esc($aaCode) ?>" <?= $selectedAssetCode === $aaCode ? 'selected' : '' ?>>
                            <?= esc($aaCode) ?> — <?= esc((string) $aa['name']) ?><?= !empty($aa['room_name']) ? ' (' . esc((string) ($aa['building_name'] ?? '')) . ' • ' . esc((string) $aa['room_name']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ($asset_info !== null) : ?>
                <div class="col-12">
                    <div class="p-3 rounded-3 border" style="background-color: var(--bg-subtle); border-color: var(--border-subtle) !important;">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <span class="badge rounded-pill" style="background: var(--brand-gradient);">Aset Aktif Terhubung</span>
                                <span class="fw-bold ms-2 tabular-nums"><?= esc((string) $asset_info['asset_code']) ?></span>
                                <span>— <?= esc((string) $asset_info['name']) ?></span>
                            </div>
                            <div class="small text-secondary">
                                Snapshot Lokasi: <strong><?= esc((string) ($asset_info['building_name'] ?? '-')) ?> &gt; <?= esc((string) ($asset_info['floor_name'] ?? '-')) ?> &gt; <?= esc((string) ($asset_info['room_name'] ?? '-')) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else : ?>
                <div class="col-md-6 non-asset-location-field">
                    <label for="room_id" class="form-label fw-medium">Lokasi Ruangan (Jika Non-Aset)</label>
                    <select id="room_id" name="room_id" class="form-select" style="border-radius: 10px; min-height: 42px;">
                        <option value="">-- Pilih Ruangan --</option>
                        <?php foreach ($rooms as $r) : ?>
                            <option value="<?= (int) $r['id'] ?>" <?= (string) old('room_id') === (string) $r['id'] ? 'selected' : '' ?>>
                                <?= esc((string) ($r['building_name'] ?? '')) ?> &gt; <?= esc((string) ($r['floor_name'] ?? '')) ?> &gt; <?= esc((string) ($r['name'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 non-asset-location-field">
                    <label for="manual_location" class="form-label fw-medium">Detail Lokasi Tambahan / Snapshot</label>
                    <input type="text" id="manual_location" name="manual_location" value="<?= esc((string) old('manual_location')) ?>" class="form-control" style="border-radius: 10px; min-height: 42px;" placeholder="Contoh: Area resepsionis atau ruang rapat B">
                </div>
            <?php endif; ?>

            <div class="col-12">
                <label for="subject" class="form-label fw-medium">Judul / Subjek Gangguan <span class="text-danger">*</span></label>
                <input type="text" id="subject" name="subject" value="<?= esc((string) old('subject')) ?>" class="form-control" style="border-radius: 10px; min-height: 42px;" placeholder="Ringkas dan jelas, contoh: Printer kasir macet saat cetak struk" required>
            </div>

            <div class="col-12">
                <label for="description" class="form-label fw-medium">Deskripsi Lengkap <span class="text-danger">*</span></label>
                <textarea id="description" name="description" rows="4" class="form-control" style="border-radius: 10px;" placeholder="Jelaskan gejala gangguan, waktu mulai terjadi, pesan error bila ada, dan dampak pekerjaan." required><?= esc((string) old('description')) ?></textarea>
            </div>

            <div class="col-12">
                <label for="attachments" class="form-label fw-medium">Lampiran Foto (Maksimal 3 Foto, Maks. 2 MB per Foto)</label>
                <input type="file" id="attachments" name="attachments[]" class="form-control" style="border-radius: 10px;" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
                <div id="attachmentHelp" class="form-text text-muted">Format yang didukung: JPG, JPEG, PNG, WEBP. File diverifikasi MIME di sisi server.</div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
            <a href="<?= site_url('tickets') ?>" class="btn btn-light border px-4" style="border-radius: 10px; min-height: 42px;">Batal</a>
            <button type="submit" id="submitTicketBtn" class="btn btn-brand-primary px-4" style="min-height: 42px;">
                <i class="bi bi-send me-1"></i>Kirim Tiket
            </button>
        </div>
    </form>
</div>
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<style>
    .ts-wrapper.form-select .ts-control {
        border-radius: 10px;
        min-height: 42px;
        padding-top: 8px;
        padding-bottom: 8px;
        border-color: var(--bs-border-color, #dee2e6);
    }
</style>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
    (function () {
        const assetSelect = document.getElementById('asset_code');
        const locFields = document.querySelectorAll('.non-asset-location-field');
        const toggleLocFields = function () {
            if (!assetSelect || locFields.length === 0) return;
            const hasAsset = assetSelect.value.trim() !== '';
            locFields.forEach(function (el) {
                el.style.display = hasAsset ? 'none' : '';
            });
        };
        if (assetSelect) {
            if (typeof TomSelect !== 'undefined') {
                new TomSelect(assetSelect, {
                    allowEmptyOption: true,
                    create: false,
                    placeholder: '-- Gangguan Non-Aset (Tidak Terkait Perangkat) --',
                    onChange: toggleLocFields
                });
            }
            assetSelect.addEventListener('change', toggleLocFields);
            toggleLocFields();
        }

        const fileInput = document.getElementById('attachments');
        const helpEl = document.getElementById('attachmentHelp');
        const submitBtn = document.getElementById('submitTicketBtn');
        if (fileInput && helpEl) {
            fileInput.addEventListener('change', function () {
                const files = Array.from(fileInput.files || []);
                let warn = '';
                if (files.length > 3) {
                    warn = 'Maksimal hanya 3 foto yang dapat diunggah sekaligus.';
                } else {
                    const oversized = files.find(function (f) { return f.size > 2097152; });
                    if (oversized) {
                        warn = 'File "' + oversized.name + '" melebihi batas 2 MB.';
                    }
                }
                if (warn !== '') {
                    helpEl.textContent = warn;
                    helpEl.classList.remove('text-muted');
                    helpEl.classList.add('text-danger', 'fw-medium');
                    if (submitBtn) submitBtn.disabled = true;
                } else {
                    helpEl.textContent = files.length > 0
                        ? files.length + ' foto siap diunggah (JPG/JPEG/PNG/WEBP).'
                        : 'Format yang didukung: JPG, JPEG, PNG, WEBP. File diverifikasi MIME di sisi server.';
                    helpEl.classList.remove('text-danger', 'fw-medium');
                    helpEl.classList.add('text-muted');
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        }
    })();
</script>
<?php
$this->endSection();
