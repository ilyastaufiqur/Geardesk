<?php

declare(strict_types=1);

$this->extend('layouts/main');
$this->section('content');
?>
<div class="overview-banner p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge rounded-pill" style="background: var(--brand-gradient); font-size: 11px;">
                    <i class="bi bi-archive me-1"></i>Data Arsip
                </span>
                <span class="text-secondary small tabular-nums">
                    Total <?= (int) $totalArchived ?> data terarsip
                </span>
            </div>
            <h1 class="h5 fw-bold mt-2 mb-1">Data Master Terarsip</h1>
            <p class="text-secondary small mb-0">Menampilkan data yang diarsipkan (soft delete) agar tetap aman dari penghapusan permanen. Anda dapat memulihkan data ke status aktif bila diperlukan.</p>
        </div>
    </div>
</div>

<ul class="nav nav-pills flex-wrap gap-2 mb-4" id="archiveTabs" role="tablist">
    <?php $first = true; ?>
    <?php foreach ($groups as $key => $g) : ?>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $first ? 'active' : '' ?> rounded-pill px-3 d-inline-flex align-items-center gap-2" id="tab-arc-<?= esc($key) ?>" data-bs-toggle="pill" data-bs-target="#pane-arc-<?= esc($key) ?>" type="button" role="tab">
                <span><?= esc($g['label']) ?></span>
                <span class="badge rounded-pill <?= $first ? 'bg-white text-primary' : 'text-bg-light border' ?> tabular-nums"><?= count($g['rows']) ?></span>
            </button>
        </li>
        <?php $first = false; ?>
    <?php endforeach; ?>
</ul>

<div class="tab-content" id="archiveTabsContent">
    <?php $first = true; ?>
    <?php foreach ($groups as $key => $g) : ?>
        <div class="tab-pane fade <?= $first ? 'show active' : '' ?>" id="pane-arc-<?= esc($key) ?>" role="tabpanel">
            <div class="surface-card p-3 p-lg-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0">Arsip <?= esc($g['label']) ?></h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead style="background-color: var(--bg-subtle);">
                            <tr>
                                <th class="py-2 px-3">Kode / ID</th>
                                <th class="py-2 px-3">Nama</th>
                                <th class="py-2 px-3">Keterangan</th>
                                <th class="py-2 px-3">Diarsipkan Pada</th>
                                <th class="py-2 px-3 text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($g['rows'] === []) : ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-secondary small">Tidak ada data <?= esc(strtolower($g['label'])) ?> yang diarsipkan.</td>
                                </tr>
                            <?php else : ?>
                                <?php foreach ($g['rows'] as $row) : ?>
                                    <tr>
                                        <td class="px-3 py-2 fw-semibold tabular-nums"><?= esc((string) ($row['code'] ?? '#' . $row['id'])) ?></td>
                                        <td class="px-3 py-2"><?= esc((string) ($row['name'] ?? '-')) ?></td>
                                        <td class="px-3 py-2 text-secondary small"><?= esc((string) ($row['extra'] ?? '-')) ?></td>
                                        <td class="px-3 py-2 text-secondary small tabular-nums"><?= esc((string) ($row['deleted_at'] ?? '-')) ?></td>
                                        <td class="px-3 py-2 text-end">
                                            <form action="<?= site_url('admin/archives/restore') ?>" method="post" class="d-inline" onsubmit="return confirm('Pulihkan data ini ke daftar aktif?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="entity_type" value="<?= esc($key) ?>">
                                                <input type="hidden" name="entity_id" value="<?= (int) $row['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-success" style="border-radius: 8px;">
                                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Pulihkan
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
        <?php $first = false; ?>
    <?php endforeach; ?>
</div>

<script>
    (function () {
        const key = 'geardesk_archive_active_tab';
        const saved = sessionStorage.getItem(key);
        if (saved) {
            const trigger = document.querySelector('#archiveTabs button[data-bs-target="' + saved + '"]');
            if (trigger && window.bootstrap && bootstrap.Tab) {
                bootstrap.Tab.getOrCreateInstance(trigger).show();
            }
        }
        document.querySelectorAll('#archiveTabs button[data-bs-toggle="pill"]').forEach(function (btn) {
            btn.addEventListener('shown.bs.tab', function (e) {
                const target = e.target.getAttribute('data-bs-target');
                if (target) sessionStorage.setItem(key, target);
            });
        });
    })();
</script>
<?php
$this->endSection();
