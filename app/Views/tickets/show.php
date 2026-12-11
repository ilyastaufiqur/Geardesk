<?php

declare(strict_types=1);

$this->extend('layouts/main');
$this->section('content');

$status         = (string) ($ticket['status'] ?? 'open');
$priority       = (string) ($ticket['priority'] ?? 'medium');
$picId          = $ticket['current_assignee_id'] !== null ? (int) $ticket['current_assignee_id'] : null;
$requesterId    = (int) ($ticket['requester_id'] ?? 0);
$currentUserId  = (int) ($user_id ?? 0);
$isAssignee     = $role === 'technician' && $picId === $currentUserId;
$isOwner        = $role === 'employee' && $requesterId === $currentUserId;
$canSelfAssign  = $role === 'technician' && $status === 'open' && $picId === null;
$canAdminAssign = $role === 'admin' && in_array($status, ['open', 'in_progress'], true);
$canTransfer    = ($role === 'admin' || $isAssignee) && in_array($status, ['open', 'in_progress', 'pending'], true);
$canResolve     = $isAssignee && $status === 'in_progress';
$canConfirm     = $isOwner && $status === 'resolved';
$canReopen      = $isOwner && $status === 'resolved' && (int) ($ticket['reopen_count'] ?? 0) < 1
    && (empty($ticket['confirmation_deadline_at']) || strtotime((string) $ticket['confirmation_deadline_at']) >= time());
?>
<div class="overview-banner p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
        <div>
            <a href="<?= site_url('tickets') ?>" class="text-decoration-none small fw-medium" style="color: var(--brand-primary);">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Tiket
            </a>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                <span class="fw-bold fs-6 tabular-nums"><?= esc((string) $ticket['ticket_number']) ?></span>
                <span class="badge rounded-pill text-uppercase" style="background: var(--brand-gradient);"><?= esc(str_replace('_', ' ', $status)) ?></span>
                <span class="badge rounded-pill text-uppercase text-bg-light border"><?= esc($priority) ?></span>
            </div>
            <h1 class="h5 fw-bold mt-2 mb-1"><?= esc((string) $ticket['subject']) ?></h1>
            <p class="text-secondary small mb-0">
                Kategori: <strong><?= esc((string) ($ticket['category_name'] ?? '-')) ?></strong> •
                Pelapor: <strong><?= esc((string) ($ticket['requester_name'] ?? '-')) ?></strong> •
                Dibuat: <span class="tabular-nums"><?= esc((string) ($ticket['created_at'] ?? '-')) ?></span>
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <?php if ($canSelfAssign) : ?>
                <form action="<?= site_url('tickets/' . (int) $ticket['id'] . '/self-assign') ?>" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-brand-primary btn-sm px-3" style="min-height: 36px;">
                        <i class="bi bi-person-check me-1"></i>Ambil Tiket
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($canAdminAssign) : ?>
                <button type="button" class="btn btn-brand-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#assignModal" style="min-height: 36px;">
                    <i class="bi bi-person-plus me-1"></i>Assign PIC
                </button>
            <?php endif; ?>

            <?php if ($canTransfer) : ?>
                <button type="button" class="btn btn-light border btn-sm px-3" data-bs-toggle="modal" data-bs-target="#transferModal" style="border-radius: 10px; min-height: 36px;">
                    <i class="bi bi-arrow-left-right me-1"></i>Transfer PIC
                </button>
            <?php endif; ?>

            <?php if (in_array($role, ['admin', 'technician'], true) && !in_array($status, ['resolved', 'closed'], true)) : ?>
                <button type="button" class="btn btn-light border btn-sm px-3" data-bs-toggle="modal" data-bs-target="#priorityModal" style="border-radius: 10px; min-height: 36px;">
                    <i class="bi bi-sliders me-1"></i>Ubah Prioritas
                </button>
            <?php endif; ?>

            <?php if ($isAssignee && $status === 'in_progress') : ?>
                <button type="button" class="btn btn-outline-warning btn-sm px-3" data-bs-toggle="modal" data-bs-target="#pendingModal" style="border-radius: 10px; min-height: 36px;">
                    <i class="bi bi-pause-circle me-1"></i>Tandai Pending
                </button>
            <?php endif; ?>

            <?php if ($isAssignee && $status === 'pending') : ?>
                <form action="<?= site_url('tickets/' . (int) $ticket['id'] . '/resume') ?>" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-brand-primary btn-sm px-3" style="min-height: 36px;">
                        <i class="bi bi-play-circle me-1"></i>Lanjutkan Tiket
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($canResolve) : ?>
                <button type="button" class="btn btn-success btn-sm px-3" data-bs-toggle="modal" data-bs-target="#resolveModal" style="border-radius: 10px; min-height: 36px;">
                    <i class="bi bi-check-circle me-1"></i>Tandai Resolved
                </button>
            <?php endif; ?>

            <?php if ($canConfirm) : ?>
                <form action="<?= site_url('tickets/' . (int) $ticket['id'] . '/confirm') ?>" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-success btn-sm px-3" style="border-radius: 10px; min-height: 36px;">
                        <i class="bi bi-check2-circle me-1"></i>Konfirmasi Selesai
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($canReopen) : ?>
                <button type="button" class="btn btn-outline-danger btn-sm px-3" data-bs-toggle="modal" data-bs-target="#reopenModal" style="border-radius: 10px; min-height: 36px;">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reopen Tiket
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($status === 'resolved') : ?>
    <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2 small mb-4" style="border-radius: 12px;">
        <div>
            <i class="bi bi-info-circle-fill me-1"></i>
            Tiket telah ditandai <strong>Resolved</strong>. Batas konfirmasi 2 hari kerja efektif:
            <strong class="tabular-nums"><?= esc((string) ($ticket['confirmation_deadline_at'] ?? '-')) ?></strong>
            (jika melewati batas waktu tanpa konfirmasi, tiket ditutup otomatis).
        </div>
        <span class="badge text-bg-light border">Reopen terpakai: <?= (int) ($ticket['reopen_count'] ?? 0) ?>/1</span>
    </div>
<?php endif; ?>

<div class="row g-3 g-lg-4">
    <!-- Kolom Kiri (65%) -->
    <div class="col-lg-8">
        <div class="surface-card p-3 p-lg-4 mb-4">
            <h2 class="h6 fw-bold mb-2">Deskripsi Gangguan</h2>
            <p class="mb-0" style="white-space: pre-line;"><?= esc((string) $ticket['description']) ?></p>

            <?php if ($attachments !== []) : ?>
                <hr class="my-3">
                <h3 class="small fw-bold text-uppercase text-secondary mb-3">Lampiran Foto (<?= count($attachments) ?>/3)</h3>
                <div class="row g-3">
                    <?php foreach ($attachments as $att) : ?>
                        <div class="col-sm-4">
                            <div class="border rounded-3 p-2 h-100 d-flex flex-column justify-content-between" style="border-color: var(--border-subtle) !important;">
                                <a href="<?= site_url('attachments/' . (int) $att['id']) ?>" target="_blank" rel="noopener" class="d-block mb-2">
                                    <img src="<?= site_url('attachments/' . (int) $att['id']) ?>" alt="<?= esc((string) $att['original_name']) ?>" class="img-fluid rounded-2 w-100" style="height: 140px; object-fit: cover;">
                                </a>
                                <div class="small text-truncate fw-medium" title="<?= esc((string) $att['original_name']) ?>">
                                    <?= esc((string) $att['original_name']) ?>
                                </div>
                                <div class="text-muted" style="font-size: 11px;">
                                    <?= number_format(((int) $att['file_size']) / 1024, 1) ?> KB
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Riwayat Resolusi Multi-Episode -->
        <?php if (!empty($resolutions)) : ?>
            <div class="surface-card p-3 p-lg-4 mb-4">
                <h2 class="h6 fw-bold mb-3">Dokumentasi Penyelesaian (<?= count($resolutions) ?> Episode)</h2>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($resolutions as $res) : ?>
                        <div class="p-3 rounded-3 border" style="background-color: #F0FDF4; border-color: #BBF7D0 !important;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <span class="badge rounded-pill text-bg-success">Episode Resolusi #<?= (int) $res['episode_number'] ?></span>
                                <span class="small text-secondary tabular-nums">
                                    Oleh <strong><?= esc((string) ($res['resolver_name'] ?? '-')) ?></strong> • <?= esc((string) $res['resolved_at']) ?>
                                </span>
                            </div>
                            <div class="small mb-1"><strong>Diagnosis:</strong> <?= esc((string) $res['diagnosis']) ?></div>
                            <div class="small mb-1"><strong>Tindakan:</strong> <?= esc((string) $res['action_taken']) ?></div>
                            <div class="small mb-0"><strong>Solusi:</strong> <?= esc((string) $res['solution']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Komentar -->
        <div class="surface-card p-3 p-lg-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Komentar &amp; Diskusi (<?= count($comments) ?>)</h2>

            <?php if ($comments === []) : ?>
                <div class="text-secondary small mb-3">Belum ada komentar pada tiket ini.</div>
            <?php else : ?>
                <div class="d-flex flex-column gap-3 mb-4">
                    <?php foreach ($comments as $c) : ?>
                        <div class="p-3 rounded-3 border" style="background-color: var(--bg-subtle); border-color: var(--border-subtle) !important;">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <div>
                                    <span class="fw-semibold small"><?= esc((string) ($c['author_name'] ?? 'Pengguna')) ?></span>
                                    <span class="badge rounded-pill text-bg-light border text-uppercase ms-1" style="font-size: 10px;"><?= esc((string) ($c['author_role'] ?? '')) ?></span>
                                </div>
                                <span class="text-secondary small tabular-nums"><?= esc((string) ($c['created_at'] ?? '')) ?></span>
                            </div>
                            <div class="small" style="white-space: pre-line;"><?= esc((string) $c['body']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="<?= site_url('tickets/' . (int) $ticket['id'] . '/comments') ?>" method="post">
                <?= csrf_field() ?>
                <label for="commentBody" class="form-label fw-medium small">Tambah Komentar</label>
                <textarea id="commentBody" name="body" rows="3" class="form-control mb-2" style="border-radius: 10px;" placeholder="Tulis pembaruan progres, klarifikasi masalah, atau catatan tindak lanjut..." required></textarea>
                <button type="submit" class="btn btn-brand-primary btn-sm px-4" style="min-height: 38px;">
                    <i class="bi bi-chat-left-text me-1"></i>Kirim Komentar
                </button>
            </form>
        </div>

        <!-- Histori Status & Prioritas -->
        <div class="surface-card p-3 p-lg-4">
            <h2 class="h6 fw-bold mb-3">Histori Status &amp; Prioritas</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead style="background-color: var(--bg-subtle);">
                        <tr>
                            <th class="py-2 px-2">Waktu</th>
                            <th class="py-2 px-2">Perubahan</th>
                            <th class="py-2 px-2">Alasan</th>
                            <th class="py-2 px-2">Aktor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($priorityHistories as $ph) : ?>
                            <tr>
                                <td class="px-2 py-2 small tabular-nums"><?= esc((string) $ph['created_at']) ?></td>
                                <td class="px-2 py-2 small">Prioritas: <strong><?= esc(strtoupper((string) $ph['from_priority'])) ?></strong> &rarr; <strong><?= esc(strtoupper((string) $ph['to_priority'])) ?></strong></td>
                                <td class="px-2 py-2 small"><?= esc((string) $ph['reason']) ?></td>
                                <td class="px-2 py-2 small"><?= esc((string) ($ph['actor_name'] ?? '-')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php foreach ($statusHistories as $sh) : ?>
                            <tr>
                                <td class="px-2 py-2 small tabular-nums"><?= esc((string) $sh['created_at']) ?></td>
                                <td class="px-2 py-2 small">Status: <strong><?= esc((string) ($sh['from_status'] ?? 'BARU')) ?></strong> &rarr; <strong><?= esc((string) $sh['to_status']) ?></strong></td>
                                <td class="px-2 py-2 small"><?= esc((string) ($sh['reason'] ?? '-')) ?></td>
                                <td class="px-2 py-2 small"><?= esc((string) ($sh['actor_name'] ?? 'Sistem')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan (35%): SLA Tracker, Aset & PIC -->
    <div class="col-lg-4">
        <?php if (!empty($slaSummary)) : ?>
            <div class="surface-card p-3 p-lg-4 mb-4">
                <h2 class="h6 fw-bold mb-3">Pelacakan SLA (Jam Kerja Efektif)</h2>
                <div class="p-2 rounded-3 border mb-2 small" style="background-color: var(--bg-subtle);">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">Response SLA</span>
                        <span class="badge rounded-pill text-uppercase text-bg-light border"><?= esc(str_replace('_', ' ', (string) $slaSummary['response_status'])) ?></span>
                    </div>
                    <div class="text-secondary mt-1 tabular-nums" style="font-size: 12px;">
                        Target: <?= (int) $slaSummary['response_target_minutes'] ?>m • Terpakai: <?= (int) $slaSummary['response_elapsed_minutes'] ?>m
                    </div>
                </div>
                <div class="p-2 rounded-3 border small" style="background-color: var(--bg-subtle);">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">Resolution SLA <?= !empty($slaSummary['is_paused']) ? '(Paused)' : '' ?></span>
                        <span class="badge rounded-pill text-uppercase text-bg-light border"><?= esc(str_replace('_', ' ', (string) $slaSummary['resolution_status'])) ?></span>
                    </div>
                    <div class="text-secondary mt-1 tabular-nums" style="font-size: 12px;">
                        Target: <?= (int) $slaSummary['resolution_target_mins'] ?>m • Sisa: <?= (int) $slaSummary['resolution_remaining_mins'] ?>m
                    </div>
                    <div class="text-secondary tabular-nums" style="font-size: 11px;">
                        Deadline: <?= esc((string) ($slaSummary['resolution_deadline_at'] ?? '-')) ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="surface-card p-3 p-lg-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Aset &amp; Location Snapshot</h2>
            <dl class="row small mb-0">
                <dt class="col-5 text-secondary">Aset Terkait</dt>
                <dd class="col-7 fw-semibold tabular-nums">
                    <?php if (!empty($ticket['asset_code'])) : ?>
                        <?= esc((string) $ticket['asset_code']) ?> — <?= esc((string) ($ticket['asset_name'] ?? '')) ?>
                    <?php else : ?>
                        <span class="text-muted">Non-Aset</span>
                    <?php endif; ?>
                </dd>

                <dt class="col-5 text-secondary">Lokasi Snapshot</dt>
                <dd class="col-7 fw-semibold"><?= esc((string) ($ticket['location_snapshot_text'] ?? '-')) ?></dd>

                <dt class="col-5 text-secondary">PIC Aktif</dt>
                <dd class="col-7 fw-medium"><?= !empty($ticket['assignee_name']) ? esc((string) $ticket['assignee_name']) : '<span class="text-muted">Belum di-assign</span>' ?></dd>
            </dl>
        </div>

        <div class="surface-card p-3 p-lg-4">
            <h2 class="h6 fw-bold mb-3">Riwayat Penugasan PIC</h2>
            <?php if ($assignmentHistories === []) : ?>
                <div class="text-secondary small">Belum ada riwayat penugasan PIC.</div>
            <?php else : ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($assignmentHistories as $ah) : ?>
                        <div class="p-2 rounded-3 border small" style="background-color: var(--bg-subtle); border-color: var(--border-subtle) !important;">
                            <div class="d-flex align-items-center justify-content-between gap-1">
                                <span class="fw-semibold"><?= esc((string) ($ah['technician_name'] ?? 'Teknisi')) ?></span>
                                <span class="badge rounded-pill <?= (int) ($ah['is_active'] ?? 0) === 1 ? 'text-bg-primary' : 'text-bg-light border' ?>" style="font-size: 10px;">
                                    <?= (int) ($ah['is_active'] ?? 0) === 1 ? 'PIC Aktif' : 'Selesai' ?>
                                </span>
                            </div>
                            <div class="text-secondary mt-1" style="font-size: 11px;">
                                Oleh: <?= esc((string) ($ah['assigned_by_name'] ?? '-')) ?> • <span class="tabular-nums"><?= esc((string) $ah['assigned_at']) ?></span>
                            </div>
                            <?php if (!empty($ah['reason'])) : ?>
                                <div class="mt-1" style="font-size: 12px;"><?= esc((string) $ah['reason']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Assign PIC (Admin) -->
<?php if ($canAdminAssign) : ?>
    <div class="modal fade" id="assignModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 18px;">
                <form action="<?= site_url('tickets/' . (int) $ticket['id'] . '/assign') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Assign PIC Teknisi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-medium">Pilih Teknisi Aktif *</label>
                            <select name="technician_id" class="form-select" style="border-radius: 10px;" required>
                                <option value="">-- Pilih Teknisi --</option>
                                <?php foreach ($technicians as $tech) : ?>
                                    <option value="<?= (int) $tech['id'] ?>" <?= $picId === (int) $tech['id'] ? 'selected' : '' ?>>
                                        <?= esc((string) $tech['name']) ?> (<?= esc((string) ($tech['department_name'] ?? 'IT')) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button>
                        <button type="submit" class="btn btn-brand-primary px-4">Tetapkan PIC</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Transfer PIC -->
<?php if ($canTransfer) : ?>
    <div class="modal fade" id="transferModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 18px;">
                <form action="<?= site_url('tickets/' . (int) $ticket['id'] . '/transfer') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Transfer PIC Tiket</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-medium">Teknisi Tujuan *</label>
                            <select name="to_technician_id" class="form-select" style="border-radius: 10px;" required>
                                <option value="">-- Pilih Teknisi Tujuan --</option>
                                <?php foreach ($technicians as $tech) : ?>
                                    <?php if ((int) $tech['id'] === $picId) {
                                        continue;
                                    } ?>
                                    <option value="<?= (int) $tech['id'] ?>">
                                        <?= esc((string) $tech['name']) ?> (<?= esc((string) ($tech['department_name'] ?? 'IT')) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Alasan Transfer *</label>
                            <input type="text" name="reason" class="form-control" style="border-radius: 10px;" required placeholder="Wajib diisi">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button>
                        <button type="submit" class="btn btn-brand-primary px-4">Transfer PIC</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Ubah Prioritas -->
<?php if (in_array($role, ['admin', 'technician'], true) && !in_array($status, ['resolved', 'closed'], true)) : ?>
    <div class="modal fade" id="priorityModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 18px;">
                <form action="<?= site_url('tickets/' . (int) $ticket['id'] . '/priority') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Ubah Prioritas Tiket</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-medium">Prioritas Baru *</label>
                            <select name="priority" class="form-select" style="border-radius: 10px;" required>
                                <?php foreach (['critical' => 'Critical', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low'] as $pv => $pl) : ?>
                                    <option value="<?= $pv ?>" <?= $priority === $pv ? 'selected' : '' ?>><?= $pl ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Alasan Perubahan Prioritas *</label>
                            <input type="text" name="reason" class="form-control" style="border-radius: 10px;" required placeholder="Wajib diisi">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button>
                        <button type="submit" class="btn btn-brand-primary px-4">Simpan Prioritas</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Tandai Pending -->
<?php if ($isAssignee && $status === 'in_progress') : ?>
    <div class="modal fade" id="pendingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 18px;">
                <form action="<?= site_url('tickets/' . (int) $ticket['id'] . '/pending') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Tandai Tiket Pending</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning small" style="border-radius: 10px;">Menandai tiket <strong>Pending</strong> menjeda perhitungan Resolution SLA hingga dilanjutkan.</div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Alasan Pending *</label>
                            <input type="text" name="reason" class="form-control" style="border-radius: 10px;" required placeholder="Wajib diisi">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button>
                        <button type="submit" class="btn btn-brand-primary px-4">Simpan Pending</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Resolve Tiket -->
<?php if ($canResolve) : ?>
    <div class="modal fade" id="resolveModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="border-radius: 18px;">
                <form action="<?= site_url('tickets/' . (int) $ticket['id'] . '/resolve') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Selesaikan Tiket (Resolve)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-medium">Diagnosis Akar Masalah *</label>
                            <textarea name="diagnosis" rows="2" class="form-control" style="border-radius: 10px;" required placeholder="Penyebab teknis gangguan yang ditemukan"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Tindakan Perbaikan yang Dilakukan *</label>
                            <textarea name="action_taken" rows="2" class="form-control" style="border-radius: 10px;" required placeholder="Langkah-langkah perbaikan atau konfigurasi yang dikerjakan"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Solusi Akhir &amp; Verifikasi *</label>
                            <textarea name="solution" rows="2" class="form-control" style="border-radius: 10px;" required placeholder="Hasil akhir yang memastikan perangkat/layanan kembali normal"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button>
                        <button type="submit" class="btn btn-success px-4">Simpan &amp; Tandai Resolved</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Reopen Tiket -->
<?php if ($canReopen) : ?>
    <div class="modal fade" id="reopenModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 18px;">
                <form action="<?= site_url('tickets/' . (int) $ticket['id'] . '/reopen') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Ajukan Reopen Tiket</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning small" style="border-radius: 10px;">Reopen hanya dapat dilakukan <strong>1 kali</strong> dalam batas 2 hari kerja efektif dan akan melanjutkan sisa waktu SLA sebelumnya.</div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Alasan Pembukaan Kembali (Reopen) *</label>
                            <textarea name="reason" rows="3" class="form-control" style="border-radius: 10px;" required placeholder="Jelaskan kendala yang masih muncul setelah perbaikan"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button>
                        <button type="submit" class="btn btn-danger px-4">Kirim Reopen</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php
$this->endSection();
