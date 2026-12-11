<?php

declare(strict_types=1);

$this->extend('layouts/main');
$this->section('content');
?>
<div class="overview-banner p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <span class="badge rounded-pill" style="background: var(--brand-gradient); font-size: 11px;">
                <i class="bi bi-bell me-1"></i>Notifikasi In-App
            </span>
            <h1 class="h5 fw-bold mt-2 mb-1">Pusat Notifikasi Aktivitas</h1>
            <p class="text-secondary small mb-0">Pemberitahuan tiket baru, penugasan PIC, komentar, penyelesaian, dan pembukaan kembali tiket.</p>
        </div>
        <?php if (($unread_notifications_count ?? 0) > 0) : ?>
            <form action="<?= site_url('notifications/mark-all-read') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-brand-primary btn-sm px-3" style="min-height: 38px;">
                    <i class="bi bi-check2-all me-1"></i>Tandai Semua Sudah Dibaca
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="surface-card p-3 p-lg-4">
    <?php if ($notifications === []) : ?>
        <div class="text-center py-5 text-secondary">Belum ada notifikasi in-app.</div>
    <?php else : ?>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($notifications as $n) : ?>
                <?php $isUnread = (int) ($n['is_read'] ?? 0) === 0; ?>
                <div class="p-3 rounded-3 border d-flex flex-wrap align-items-start justify-content-between gap-3" style="background-color: <?= $isUnread ? '#F0F7FF' : 'var(--bg-subtle)' ?>; border-color: <?= $isUnread ? '#BAE6FD' : 'var(--border-subtle)' ?> !important;">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <?php if ($isUnread) : ?>
                                <span class="badge rounded-pill text-bg-primary" style="font-size: 10px;">Baru</span>
                            <?php endif; ?>
                            <span class="fw-bold small"><?= esc((string) $n['title']) ?></span>
                            <span class="text-secondary small tabular-nums">• <?= esc((string) ($n['created_at'] ?? '')) ?></span>
                        </div>
                        <div class="small text-secondary mt-1"><?= esc((string) $n['message']) ?></div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <?php if (!empty($n['link_url'])) : ?>
                            <a href="<?= site_url((string) $n['link_url']) ?>" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;">Buka</a>
                        <?php endif; ?>
                        <?php if ($isUnread) : ?>
                            <form action="<?= site_url('notifications/' . (int) $n['id'] . '/read') ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-light border" style="border-radius: 8px;">Tandai Dibaca</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php
$this->endSection();
