<?php

declare(strict_types=1);

$this->extend('layouts/main');
$this->section('content');
?>
<!-- Header Banner Gradasi IT -->
<div class="overview-banner p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-pill" style="background: var(--brand-gradient); font-size: 11px;">
                    <i class="bi bi-shield-lock me-1"></i>RBAC &amp; Akses
                </span>
                <span class="text-secondary small tabular-nums"><?= count($users) ?> akun terdaftar</span>
            </div>
            <h1 class="h5 fw-bold mt-2 mb-1">Manajemen User &amp; Peran</h1>
            <p class="text-secondary small mb-0">Kelola akun pengguna, role akses, departemen, gedung homebase, dan status aktif akun.</p>
        </div>
        <button type="button" class="btn btn-brand-primary d-inline-flex align-items-center gap-2 px-3" data-bs-toggle="modal" data-bs-target="#createUserModal" style="min-height: 40px;">
            <i class="bi bi-person-plus"></i>
            <span>Tambah User</span>
        </button>
    </div>
</div>

<!-- Tabel Daftar Pengguna -->
<div class="surface-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background-color: var(--bg-subtle);">
                <tr>
                    <th class="py-3 px-3 text-secondary small text-uppercase">NIK / Kode</th>
                    <th class="py-3 px-3 text-secondary small text-uppercase">Nama &amp; Email</th>
                    <th class="py-3 px-3 text-secondary small text-uppercase">Role</th>
                    <th class="py-3 px-3 text-secondary small text-uppercase">Departemen</th>
                    <th class="py-3 px-3 text-secondary small text-uppercase">Homebase Gedung</th>
                    <th class="py-3 px-3 text-secondary small text-uppercase">Status</th>
                    <th class="py-3 px-3 text-secondary small text-uppercase text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users === []) : ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-secondary">Belum ada data pengguna.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($users as $u) : ?>
                        <?php
                        $isActive = (int) ($u['is_active'] ?? 0) === 1;
                        $roleSlug = strtolower((string) ($u['role_slug'] ?? 'employee'));
                        ?>
                        <tr>
                            <td class="px-3 py-3 tabular-nums fw-medium"><?= esc((string) ($u['employee_no'] ?? '-')) ?></td>
                            <td class="px-3 py-3">
                                <div class="fw-semibold"><?= esc((string) $u['name']) ?></div>
                                <div class="text-secondary small"><?= esc((string) $u['email']) ?></div>
                            </td>
                            <td class="px-3 py-3">
                                <?php if ($roleSlug === 'admin') : ?>
                                    <span class="badge rounded-pill text-uppercase" style="background: var(--brand-gradient); font-size: 11px;">Admin</span>
                                <?php elseif ($roleSlug === 'technician') : ?>
                                    <span class="badge rounded-pill text-uppercase" style="background-color: var(--status-info-bg); color: var(--status-info); font-size: 11px;">Technician</span>
                                <?php else : ?>
                                    <span class="badge rounded-pill text-bg-light border text-uppercase" style="font-size: 11px;">Employee</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-3"><?= esc((string) ($u['department_name'] ?? '-')) ?></td>
                            <td class="px-3 py-3"><?= esc((string) ($u['building_name'] ?? '-')) ?></td>
                            <td class="px-3 py-3">
                                <?php if ($isActive) : ?>
                                    <span class="badge rounded-pill px-2 py-1" style="background-color: var(--status-success-bg); color: var(--status-success);">
                                        <i class="bi bi-check-circle me-1"></i>Aktif
                                    </span>
                                <?php else : ?>
                                    <span class="badge rounded-pill px-2 py-1" style="background-color: var(--status-danger-bg); color: var(--status-danger);">
                                        <i class="bi bi-slash-circle me-1"></i>Nonaktif
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-3 text-end">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#editUserModal<?= (int) $u['id'] ?>" title="Edit User">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    <form action="<?= site_url('admin/users/' . (int) $u['id'] . '/toggle-status') ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-warning" style="border-radius: 8px;" title="Ubah Status Aktif">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </button>
                                    </form>

                                    <form action="<?= site_url('admin/users/' . (int) $u['id'] . '/archive') ?>" method="post" class="d-inline" onsubmit="return confirm('Arsipkan akun pengguna ini?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius: 8px;" title="Arsipkan User">
                                            <i class="bi bi-archive"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah User -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px; border: 1px solid var(--border-subtle);">
            <form action="<?= site_url('admin/users') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="createUserModalLabel">Tambah Akun Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" style="border-radius: 10px;" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" style="border-radius: 10px;" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">NIK / Nomor Karyawan</label>
                            <input type="text" name="employee_no" class="form-control" style="border-radius: 10px;">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Password Awal <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="password" class="form-control" style="border-radius: 10px 0 0 10px;" minlength="8" required>
                                <button class="btn btn-outline-secondary toggle-password-btn" type="button" aria-label="Tampilkan atau sembunyikan password" style="border-radius: 0 10px 10px 0;">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Role <span class="text-danger">*</span></label>
                            <select name="role_id" class="form-select" style="border-radius: 10px;" required>
                                <?php foreach ($roles as $r) : ?>
                                    <option value="<?= (int) $r['id'] ?>"><?= esc((string) $r['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Departemen</label>
                            <select name="department_id" class="form-select" style="border-radius: 10px;">
                                <option value="">-- Tidak Diatur --</option>
                                <?php foreach ($departments as $d) : ?>
                                    <option value="<?= (int) $d['id'] ?>"><?= esc((string) $d['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Homebase Gedung</label>
                            <select name="homebase_building_id" class="form-select" style="border-radius: 10px;">
                                <option value="">-- Tidak Diatur --</option>
                                <?php foreach ($buildings as $b) : ?>
                                    <option value="<?= (int) $b['id'] ?>"><?= esc((string) $b['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button>
                    <button type="submit" class="btn btn-brand-primary px-4">Simpan User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit User -->
<?php foreach ($users as $u) : ?>
    <div class="modal fade" id="editUserModal<?= (int) $u['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content" style="border-radius: 18px; border: 1px solid var(--border-subtle);">
                <form action="<?= site_url('admin/users/' . (int) $u['id'] . '/update') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title fw-bold">Edit Pengguna — <?= esc((string) $u['name']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="<?= esc((string) $u['name']) ?>" class="form-control" style="border-radius: 10px;" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" value="<?= esc((string) $u['email']) ?>" class="form-control" style="border-radius: 10px;" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">NIK / Nomor Karyawan</label>
                                <input type="text" name="employee_no" value="<?= esc((string) ($u['employee_no'] ?? '')) ?>" class="form-control" style="border-radius: 10px;">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Password Baru (Opsional)</label>
                                <div class="input-group">
                                    <input type="password" name="password" class="form-control" style="border-radius: 10px 0 0 10px;" minlength="8" placeholder="Kosongkan jika tidak diubah">
                                    <button class="btn btn-outline-secondary toggle-password-btn" type="button" aria-label="Tampilkan atau sembunyikan password" style="border-radius: 0 10px 10px 0;">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium">Role <span class="text-danger">*</span></label>
                                <select name="role_id" class="form-select" style="border-radius: 10px;" required>
                                    <?php foreach ($roles as $r) : ?>
                                        <option value="<?= (int) $r['id'] ?>" <?= (int) $u['role_id'] === (int) $r['id'] ? 'selected' : '' ?>>
                                            <?= esc((string) $r['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium">Departemen</label>
                                <select name="department_id" class="form-select" style="border-radius: 10px;">
                                    <option value="">-- Tidak Diatur --</option>
                                    <?php foreach ($departments as $d) : ?>
                                        <option value="<?= (int) $d['id'] ?>" <?= (int) ($u['department_id'] ?? 0) === (int) $d['id'] ? 'selected' : '' ?>>
                                            <?= esc((string) $d['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium">Homebase Gedung</label>
                                <select name="homebase_building_id" class="form-select" style="border-radius: 10px;">
                                    <option value="">-- Tidak Diatur --</option>
                                    <?php foreach ($buildings as $b) : ?>
                                        <option value="<?= (int) $b['id'] ?>" <?= (int) ($u['homebase_building_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' ?>>
                                            <?= esc((string) $b['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium">Status Akun</label>
                                <select name="is_active" class="form-select" style="border-radius: 10px;">
                                    <option value="1" <?= (int) $u['is_active'] === 1 ? 'selected' : '' ?>>Aktif</option>
                                    <option value="0" <?= (int) $u['is_active'] === 0 ? 'selected' : '' ?>>Nonaktif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button>
                        <button type="submit" class="btn btn-brand-primary px-4">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>
<script>
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.toggle-password-btn');
        if (!btn) return;
        const group = btn.closest('.input-group');
        const input = group ? group.querySelector('input') : null;
        if (!input) return;
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        const icon = btn.querySelector('i');
        if (icon) {
            icon.classList.toggle('bi-eye', !isHidden);
            icon.classList.toggle('bi-eye-slash', isHidden);
        }
    });
</script>
<?php
$this->endSection();
