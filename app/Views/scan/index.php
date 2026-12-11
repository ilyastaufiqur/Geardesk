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
                    <i class="bi bi-qr-code-scan me-1"></i>QR Asset Lookup
                </span>
                <span class="text-secondary small">Kamera browser &amp; fallback kode manual</span>
            </div>
            <h1 class="h5 fw-bold mt-2 mb-1">Pemindaian QR Code &amp; Pencarian Aset</h1>
            <p class="text-secondary small mb-0">Arahkan kamera ke label QR pada aset IT atau masukkan kode aset secara manual untuk membuat tiket.</p>
        </div>
        <a href="<?= site_url('tickets/create') ?>" class="btn btn-light border d-inline-flex align-items-center gap-2 px-3" style="border-radius: 10px; min-height: 40px;">
            <i class="bi bi-plus-circle"></i>
            <span>Buat Tiket Non-Aset</span>
        </a>
    </div>
</div>

<div class="row g-3 g-lg-4">
    <!-- Kolom Kiri: Kamera html5-qrcode & Input Manual -->
    <div class="col-lg-6">
        <div class="surface-card p-3 p-lg-4 mb-4">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                <h2 class="h6 fw-bold mb-0">Pemindai Kamera Browser</h2>
                <div class="d-flex gap-2">
                    <button type="button" id="btnStartScanner" class="btn btn-sm btn-brand-primary px-3" style="min-height: 36px;">
                        <i class="bi bi-camera-video me-1"></i>Aktifkan Kamera
                    </button>
                    <button type="button" id="btnStopScanner" class="btn btn-sm btn-light border d-none" style="border-radius: 10px; min-height: 36px;">
                        <i class="bi bi-stop-circle me-1"></i>Stop
                    </button>
                </div>
            </div>

            <div id="qrReaderBox" class="rounded-3 border d-flex flex-column align-items-center justify-content-center text-center p-4" style="min-height: 240px; background-color: var(--bg-subtle); border-color: var(--border-subtle) !important;">
                <div id="qr-reader" class="w-100" style="max-width: 420px;"></div>
                <div id="qrPlaceholderHint">
                    <i class="bi bi-qr-code fs-1 text-primary d-block mb-2"></i>
                    <div class="fw-semibold small">Kamera belum aktif</div>
                    <div class="text-secondary small mt-1">Tekan <strong>Aktifkan Kamera</strong> untuk memindai label QR aset secara langsung.</div>
                </div>
            </div>

            <div id="qrScannerNotice" class="alert alert-warning small mt-3 mb-0 d-none" role="alert" style="border-radius: 12px;"></div>
        </div>

        <div class="surface-card p-3 p-lg-4">
            <h2 class="h6 fw-bold mb-2">Input Kode Aset Manual</h2>
            <p class="text-secondary small mb-3">Gunakan jalur ini jika kamera perangkat tidak tersedia, izin kamera ditolak, atau label QR sulit dibaca.</p>
            <form action="<?= site_url('scan/lookup') ?>" method="post" class="row g-2">
                <?= csrf_field() ?>
                <div class="col-sm-8">
                    <label for="manualAssetCode" class="visually-hidden">Kode Aset</label>
                    <input type="text" id="manualAssetCode" name="asset_code" value="<?= esc((string) ($query_code ?? '')) ?>" class="form-control text-uppercase tabular-nums" style="border-radius: 10px; min-height: 42px;" placeholder="Contoh: AST-IT-00001" required>
                </div>
                <div class="col-sm-4">
                    <button type="submit" class="btn btn-brand-primary w-100" style="min-height: 42px;">
                        <i class="bi bi-search me-1"></i>Cari Aset
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Kolom Kanan: Hasil Validasi Aset -->
    <div class="col-lg-6">
        <div class="surface-card p-3 p-lg-4 h-100">
            <h2 class="h6 fw-bold mb-3">Status Validasi Aset</h2>

            <?php if ($lookup_result === null) : ?>
                <div class="p-4 rounded-3 border text-center" style="background-color: var(--bg-subtle); border-color: var(--border-subtle) !important;">
                    <i class="bi bi-upc-scan fs-2 text-secondary d-block mb-2"></i>
                    <div class="fw-semibold">Menunggu Pemindaian atau Input Kode</div>
                    <div class="text-secondary small mt-1">Hasil verifikasi aset aktif dan lokasi fisik saat ini akan tampil di panel ini.</div>
                </div>
            <?php elseif (!$lookup_result['eligible']) : ?>
                <div class="alert alert-danger d-flex align-items-start gap-2 small" role="alert" style="border-radius: 12px;">
                    <i class="bi bi-exclamation-octagon-fill fs-5 mt-0.5"></i>
                    <div>
                        <div class="fw-semibold mb-1">Aset Tidak Dapat Diproses via QR</div>
                        <div><?= esc((string) $lookup_result['reason']) ?></div>
                    </div>
                </div>
                <a href="<?= site_url('tickets/create') ?>" class="btn btn-brand-primary px-4" style="min-height: 42px;">
                    <i class="bi bi-ticket-detailed me-1"></i>Buat Tiket Manual / Non-Aset
                </a>
            <?php else : ?>
                <?php $asset = $lookup_result['asset']; ?>
                <div class="alert alert-success d-flex align-items-center gap-2 small mb-3" role="alert" style="border-radius: 12px;">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div><?= esc((string) $lookup_result['reason']) ?></div>
                </div>

                <div class="p-3 rounded-3 border mb-3" style="background-color: var(--bg-subtle); border-color: var(--border-subtle) !important;">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <span class="fw-bold fs-6 tabular-nums" style="color: var(--brand-primary);"><?= esc((string) $asset['asset_code']) ?></span>
                        <span class="badge rounded-pill text-uppercase" style="background-color: var(--status-success-bg); color: var(--status-success);">
                            <?= esc((string) $asset['status']) ?>
                        </span>
                    </div>
                    <div class="fw-bold fs-6 mb-2"><?= esc((string) $asset['name']) ?></div>

                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary">Kategori</dt>
                        <dd class="col-7 fw-medium"><?= esc((string) ($asset['category_name'] ?? '-')) ?></dd>

                        <dt class="col-5 text-secondary">Brand / Model</dt>
                        <dd class="col-7"><?= esc((string) ($asset['brand'] ?? '-')) ?> / <?= esc((string) ($asset['model'] ?? '-')) ?></dd>

                        <dt class="col-5 text-secondary">Kondisi</dt>
                        <dd class="col-7 text-capitalize"><?= esc((string) ($asset['condition'] ?? '-')) ?></dd>

                        <dt class="col-5 text-secondary">Departemen</dt>
                        <dd class="col-7"><?= esc((string) ($asset['department_name'] ?? '-')) ?></dd>

                        <dt class="col-5 text-secondary">Lokasi Ruangan</dt>
                        <dd class="col-7 fw-semibold">
                            <?= esc((string) ($asset['room_name'] ?? 'Belum ditempatkan')) ?>
                            <?php if (!empty($asset['floor_name']) || !empty($asset['building_name'])) : ?>
                                <div class="text-secondary fw-normal"><?= esc((string) ($asset['floor_name'] ?? '-')) ?> • <?= esc((string) ($asset['building_name'] ?? '-')) ?></div>
                            <?php endif; ?>
                        </dd>
                    </dl>
                </div>

                <a href="<?= site_url('tickets/create?asset_code=' . rawurlencode((string) $asset['asset_code'])) ?>" class="btn btn-brand-primary w-100 d-inline-flex align-items-center justify-content-center gap-2" style="min-height: 44px;">
                    <i class="bi bi-wrench-adjustable"></i>
                    <span>Lanjutkan Buat Tiket untuk Aset Ini</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
$this->endSection();

$this->section('scripts');
?>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    (() => {
        const startBtn = document.getElementById('btnStartScanner');
        const stopBtn = document.getElementById('btnStopScanner');
        const hintBox = document.getElementById('qrPlaceholderHint');
        const notice = document.getElementById('qrScannerNotice');
        const manualIn = document.getElementById('manualAssetCode');

        if (!startBtn || !stopBtn) return;

        let scannerInstance = null;

        const showNotice = (msg) => {
            if (!notice) return;
            notice.textContent = msg;
            notice.classList.remove('d-none');
        };

        const extractAssetCodeFromText = (decodedText) => {
            const raw = String(decodedText || '').trim();
            const match = raw.match(/\/scan\/([^/?#]+)/i);
            if (match && match[1]) {
                return decodeURIComponent(match[1]).toUpperCase();
            }
            return raw.toUpperCase();
        };

        const stopScanner = async () => {
            if (scannerInstance) {
                try {
                    await scannerInstance.stop();
                    await scannerInstance.clear();
                } catch (e) {
                    // Abaikan jika sudah berhenti
                }
                scannerInstance = null;
            }
            startBtn.classList.remove('d-none');
            stopBtn.classList.add('d-none');
            if (hintBox) hintBox.classList.remove('d-none');
        };

        startBtn.addEventListener('click', async () => {
            if (typeof Html5Qrcode === 'undefined') {
                showNotice('Library pemindai kamera tidak dapat dimuat. Silakan gunakan input kode aset manual di bawah.');
                if (manualIn) manualIn.focus();
                return;
            }

            if (notice) notice.classList.add('d-none');

            try {
                scannerInstance = new Html5Qrcode('qr-reader');
                if (hintBox) hintBox.classList.add('d-none');
                startBtn.classList.add('d-none');
                stopBtn.classList.remove('d-none');

                await scannerInstance.start({
                        facingMode: 'environment'
                    }, {
                        fps: 10,
                        qrbox: {
                            width: 220,
                            height: 220
                        }
                    },
                    async (decodedText) => {
                            const code = extractAssetCodeFromText(decodedText);
                            await stopScanner();
                            if (code) {
                                window.location.href = '<?= rtrim(site_url('scan'), '/') ?>/' + encodeURIComponent(code);
                            }
                        },
                        () => {}
                );
            } catch (err) {
                await stopScanner();
                showNotice('Akses kamera ditolak atau tidak tersedia pada perangkat ini. Silakan masukkan kode aset secara manual.');
                if (manualIn) manualIn.focus();
            }
        });

        stopBtn.addEventListener('click', stopScanner);
        window.addEventListener('beforeunload', stopScanner);
    })();
</script>
<?php
$this->endSection();
