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
                    <i class="bi bi-building me-1"></i>Master Organisasi &amp; Kategori
                </span>
                <span class="text-secondary small tabular-nums">
                    <?= count($departments) ?> Dept • <?= count($buildings) ?> Gedung • <?= count($floors) ?> Lantai • <?= count($rooms) ?> Ruangan • <?= count($assetCategories) ?> Kat. Aset • <?= count($ticketCategories ?? []) ?> Kat. Tiket
                </span>
            </div>
            <h1 class="h5 fw-bold mt-2 mb-1">Struktur Organisasi, Lokasi &amp; Kategori</h1>
            <p class="text-secondary small mb-0">Kelola departemen independen, hierarki gedung/lantai/ruangan, kategori aset, dan kategori tiket dengan pengarsipan aman.</p>
        </div>
    </div>
</div>

<ul class="nav nav-pills flex-wrap gap-2 mb-4" id="orgTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active rounded-pill px-3" id="tab-dept" data-bs-toggle="pill" data-bs-target="#pane-dept" type="button" role="tab">Departemen</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-3" id="tab-building" data-bs-toggle="pill" data-bs-target="#pane-building" type="button" role="tab">Gedung</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-3" id="tab-floor" data-bs-toggle="pill" data-bs-target="#pane-floor" type="button" role="tab">Lantai</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-3" id="tab-room" data-bs-toggle="pill" data-bs-target="#pane-room" type="button" role="tab">Ruangan</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-3" id="tab-category" data-bs-toggle="pill" data-bs-target="#pane-category" type="button" role="tab">Kategori Aset</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-3" id="tab-ticket-category" data-bs-toggle="pill" data-bs-target="#pane-ticket-category" type="button" role="tab">Kategori Tiket</button>
    </li>
</ul>

<div class="tab-content" id="orgTabsContent">
    <!-- TAB 1: DEPARTEMEN -->
    <div class="tab-pane fade show active" id="pane-dept" role="tabpanel">
        <div class="surface-card p-3 p-lg-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Daftar Departemen</h2>
                <button class="btn btn-brand-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#createDeptModal">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Departemen
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: var(--bg-subtle);">
                        <tr>
                            <th class="py-2 px-3">Kode</th>
                            <th class="py-2 px-3">Nama Departemen</th>
                            <th class="py-2 px-3">Status</th>
                            <th class="py-2 px-3 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($departments === []) : ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-secondary">Belum ada departemen.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($departments as $d) : ?>
                                <tr>
                                    <td class="px-3 py-2 fw-semibold tabular-nums"><?= esc((string) $d['code']) ?></td>
                                    <td class="px-3 py-2"><?= esc((string) $d['name']) ?></td>
                                    <td class="px-3 py-2">
                                        <span class="badge rounded-pill" style="<?= (int) $d['is_active'] === 1 ? 'background-color: var(--status-success-bg); color: var(--status-success);' : 'background-color: var(--status-danger-bg); color: var(--status-danger);' ?>">
                                            <?= (int) $d['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    </td>
                                    <td class="px-3 py-2 text-end">
                                        <button class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#editDeptModal<?= (int) $d['id'] ?>"><i class="bi bi-pencil"></i></button>
                                        <form action="<?= site_url('admin/organization/departments/' . (int) $d['id'] . '/archive') ?>" method="post" class="d-inline" onsubmit="return confirm('Arsipkan departemen ini?');">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-danger" style="border-radius: 8px;"><i class="bi bi-archive"></i></button>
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

    <!-- TAB 2: GEDUNG -->
    <div class="tab-pane fade" id="pane-building" role="tabpanel">
        <div class="surface-card p-3 p-lg-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Daftar Gedung</h2>
                <button class="btn btn-brand-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#createBuildingModal">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Gedung
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: var(--bg-subtle);">
                        <tr>
                            <th class="py-2 px-3">Kode</th>
                            <th class="py-2 px-3">Nama Gedung</th>
                            <th class="py-2 px-3">Alamat</th>
                            <th class="py-2 px-3 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($buildings === []) : ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-secondary">Belum ada gedung.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($buildings as $b) : ?>
                                <tr>
                                    <td class="px-3 py-2 fw-semibold tabular-nums"><?= esc((string) $b['code']) ?></td>
                                    <td class="px-3 py-2"><?= esc((string) $b['name']) ?></td>
                                    <td class="px-3 py-2 text-secondary small"><?= esc((string) ($b['address'] ?? '-')) ?></td>
                                    <td class="px-3 py-2 text-end">
                                        <button class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#editBuildingModal<?= (int) $b['id'] ?>"><i class="bi bi-pencil"></i></button>
                                        <form action="<?= site_url('admin/organization/buildings/' . (int) $b['id'] . '/archive') ?>" method="post" class="d-inline" onsubmit="return confirm('Arsipkan gedung ini?');">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-danger" style="border-radius: 8px;"><i class="bi bi-archive"></i></button>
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

    <!-- TAB 3: LANTAI -->
    <div class="tab-pane fade" id="pane-floor" role="tabpanel">
        <div class="surface-card p-3 p-lg-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Daftar Lantai</h2>
                <button class="btn btn-brand-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#createFloorModal">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Lantai
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: var(--bg-subtle);">
                        <tr>
                            <th class="py-2 px-3">Gedung</th>
                            <th class="py-2 px-3">Nama Lantai</th>
                            <th class="py-2 px-3">Urutan</th>
                            <th class="py-2 px-3 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($floors === []) : ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-secondary">Belum ada lantai.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($floors as $f) : ?>
                                <tr>
                                    <td class="px-3 py-2 fw-semibold"><?= esc((string) ($f['building_name'] ?? '-')) ?></td>
                                    <td class="px-3 py-2"><?= esc((string) $f['name']) ?></td>
                                    <td class="px-3 py-2 tabular-nums"><?= (int) $f['level_order'] ?></td>
                                    <td class="px-3 py-2 text-end">
                                        <button class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#editFloorModal<?= (int) $f['id'] ?>"><i class="bi bi-pencil"></i></button>
                                        <form action="<?= site_url('admin/organization/floors/' . (int) $f['id'] . '/archive') ?>" method="post" class="d-inline" onsubmit="return confirm('Arsipkan lantai ini?');">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-danger" style="border-radius: 8px;"><i class="bi bi-archive"></i></button>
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

    <!-- TAB 4: RUANGAN -->
    <div class="tab-pane fade" id="pane-room" role="tabpanel">
        <div class="surface-card p-3 p-lg-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Daftar Ruangan</h2>
                <button class="btn btn-brand-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#createRoomModal">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Ruangan
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: var(--bg-subtle);">
                        <tr>
                            <th class="py-2 px-3">Kode</th>
                            <th class="py-2 px-3">Nama Ruangan</th>
                            <th class="py-2 px-3">Lantai &amp; Gedung</th>
                            <th class="py-2 px-3 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($rooms === []) : ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-secondary">Belum ada ruangan.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($rooms as $r) : ?>
                                <tr>
                                    <td class="px-3 py-2 fw-semibold tabular-nums"><?= esc((string) $r['code']) ?></td>
                                    <td class="px-3 py-2"><?= esc((string) $r['name']) ?></td>
                                    <td class="px-3 py-2 text-secondary small"><?= esc((string) ($r['floor_name'] ?? '-')) ?> • <?= esc((string) ($r['building_name'] ?? '-')) ?></td>
                                    <td class="px-3 py-2 text-end">
                                        <button class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#editRoomModal<?= (int) $r['id'] ?>"><i class="bi bi-pencil"></i></button>
                                        <form action="<?= site_url('admin/organization/rooms/' . (int) $r['id'] . '/archive') ?>" method="post" class="d-inline" onsubmit="return confirm('Arsipkan ruangan ini?');">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-danger" style="border-radius: 8px;"><i class="bi bi-archive"></i></button>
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

    <!-- TAB 5: KATEGORI ASET -->
    <div class="tab-pane fade" id="pane-category" role="tabpanel">
        <div class="surface-card p-3 p-lg-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Daftar Kategori Aset</h2>
                <button class="btn btn-brand-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Kategori
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: var(--bg-subtle);">
                        <tr>
                            <th class="py-2 px-3">Kode</th>
                            <th class="py-2 px-3">Nama Kategori</th>
                            <th class="py-2 px-3 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($assetCategories === []) : ?>
                            <tr>
                                <td colspan="3" class="text-center py-4 text-secondary">Belum ada kategori aset.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($assetCategories as $c) : ?>
                                <tr>
                                    <td class="px-3 py-2 fw-semibold tabular-nums"><?= esc((string) $c['code']) ?></td>
                                    <td class="px-3 py-2"><?= esc((string) $c['name']) ?></td>
                                    <td class="px-3 py-2 text-end">
                                        <button class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#editCategoryModal<?= (int) $c['id'] ?>"><i class="bi bi-pencil"></i></button>
                                        <form action="<?= site_url('admin/organization/asset-categories/' . (int) $c['id'] . '/archive') ?>" method="post" class="d-inline" onsubmit="return confirm('Arsipkan kategori aset ini?');">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-danger" style="border-radius: 8px;"><i class="bi bi-archive"></i></button>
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

    <!-- TAB 6: KATEGORI TIKET -->
    <div class="tab-pane fade" id="pane-ticket-category" role="tabpanel">
        <div class="surface-card p-3 p-lg-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Daftar Kategori Tiket</h2>
                <button class="btn btn-brand-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#createTicketCategoryModal">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Kategori Tiket
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: var(--bg-subtle);">
                        <tr>
                            <th class="py-2 px-3">Kode</th>
                            <th class="py-2 px-3">Nama Kategori</th>
                            <th class="py-2 px-3">Deskripsi</th>
                            <th class="py-2 px-3 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ticketCategories)) : ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-secondary">Belum ada kategori tiket.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($ticketCategories as $tc) : ?>
                                <tr>
                                    <td class="px-3 py-2 fw-semibold tabular-nums"><?= esc((string) $tc['code']) ?></td>
                                    <td class="px-3 py-2"><?= esc((string) $tc['name']) ?></td>
                                    <td class="px-3 py-2 text-secondary small"><?= esc((string) ($tc['description'] ?? '-')) ?></td>
                                    <td class="px-3 py-2 text-end">
                                        <button class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#editTicketCategoryModal<?= (int) $tc['id'] ?>"><i class="bi bi-pencil"></i></button>
                                        <form action="<?= site_url('admin/organization/ticket-categories/' . (int) $tc['id'] . '/archive') ?>" method="post" class="d-inline" onsubmit="return confirm('Arsipkan kategori tiket ini?');">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-danger" style="border-radius: 8px;"><i class="bi bi-archive"></i></button>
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

<!-- Modals Tambah -->
<div class="modal fade" id="createDeptModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px;">
            <form action="<?= site_url('admin/organization/departments') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Departemen</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label fw-medium">Kode *</label><input type="text" name="code" class="form-control" style="border-radius: 10px;" required></div>
                    <div class="mb-3"><label class="form-label fw-medium">Nama Departemen *</label><input type="text" name="name" class="form-control" style="border-radius: 10px;" required></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button><button type="submit" class="btn btn-brand-primary px-4">Simpan</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="createBuildingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px;">
            <form action="<?= site_url('admin/organization/buildings') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Gedung</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label fw-medium">Kode *</label><input type="text" name="code" class="form-control" style="border-radius: 10px;" required></div>
                    <div class="mb-3"><label class="form-label fw-medium">Nama Gedung *</label><input type="text" name="name" class="form-control" style="border-radius: 10px;" required></div>
                    <div class="mb-3"><label class="form-label fw-medium">Alamat</label><input type="text" name="address" class="form-control" style="border-radius: 10px;"></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button><button type="submit" class="btn btn-brand-primary px-4">Simpan</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="createFloorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px;">
            <form action="<?= site_url('admin/organization/floors') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Lantai</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label fw-medium">Gedung *</label><select name="building_id" class="form-select" style="border-radius: 10px;" required><?php foreach ($buildings as $b) : ?><option value="<?= (int) $b['id'] ?>"><?= esc((string) $b['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="mb-3"><label class="form-label fw-medium">Nama Lantai *</label><input type="text" name="name" class="form-control" style="border-radius: 10px;" required></div>
                    <div class="mb-3"><label class="form-label fw-medium">Urutan Level *</label><input type="number" name="level_order" value="1" class="form-control" style="border-radius: 10px;" required></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button><button type="submit" class="btn btn-brand-primary px-4">Simpan</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="createRoomModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px;">
            <form action="<?= site_url('admin/organization/rooms') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Ruangan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label fw-medium">Lantai *</label><select name="floor_id" class="form-select" style="border-radius: 10px;" required><?php foreach ($floors as $f) : ?><option value="<?= (int) $f['id'] ?>"><?= esc((string) ($f['building_name'] ?? '')) ?> — <?= esc((string) $f['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="mb-3"><label class="form-label fw-medium">Kode Ruangan *</label><input type="text" name="code" class="form-control" style="border-radius: 10px;" required></div>
                    <div class="mb-3"><label class="form-label fw-medium">Nama Ruangan *</label><input type="text" name="name" class="form-control" style="border-radius: 10px;" required></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button><button type="submit" class="btn btn-brand-primary px-4">Simpan</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="createCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px;">
            <form action="<?= site_url('admin/organization/asset-categories') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Kategori Aset</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label fw-medium">Kode *</label><input type="text" name="code" class="form-control" style="border-radius: 10px;" required></div>
                    <div class="mb-3"><label class="form-label fw-medium">Nama Kategori *</label><input type="text" name="name" class="form-control" style="border-radius: 10px;" required></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button><button type="submit" class="btn btn-brand-primary px-4">Simpan</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="createTicketCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px;">
            <form action="<?= site_url('admin/organization/ticket-categories') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Kategori Tiket</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label fw-medium">Kode *</label><input type="text" name="code" class="form-control" style="border-radius: 10px;" required></div>
                    <div class="mb-3"><label class="form-label fw-medium">Nama Kategori *</label><input type="text" name="name" class="form-control" style="border-radius: 10px;" required></div>
                    <div class="mb-3"><label class="form-label fw-medium">Deskripsi</label><input type="text" name="description" class="form-control" style="border-radius: 10px;"></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button><button type="submit" class="btn btn-brand-primary px-4">Simpan</button></div>
            </form>
        </div>
    </div>
</div>

<!-- Modals Edit -->
<?php foreach ($departments as $d) : ?>
    <div class="modal fade" id="editDeptModal<?= (int) $d['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 18px;">
                <form action="<?= site_url('admin/organization/departments/' . (int) $d['id'] . '/update') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Edit Departemen</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label fw-medium">Kode *</label><input type="text" name="code" value="<?= esc((string) $d['code']) ?>" class="form-control" style="border-radius: 10px;" required></div>
                        <div class="mb-3"><label class="form-label fw-medium">Nama Departemen *</label><input type="text" name="name" value="<?= esc((string) $d['name']) ?>" class="form-control" style="border-radius: 10px;" required></div>
                        <div class="mb-3"><label class="form-label fw-medium">Status</label><select name="is_active" class="form-select" style="border-radius: 10px;">
                                <option value="1" <?= (int) $d['is_active'] === 1 ? 'selected' : '' ?>>Aktif</option>
                                <option value="0" <?= (int) $d['is_active'] === 0 ? 'selected' : '' ?>>Nonaktif</option>
                            </select></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button><button type="submit" class="btn btn-brand-primary px-4">Simpan</button></div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php foreach ($buildings as $b) : ?>
    <div class="modal fade" id="editBuildingModal<?= (int) $b['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 18px;">
                <form action="<?= site_url('admin/organization/buildings/' . (int) $b['id'] . '/update') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Edit Gedung</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label fw-medium">Kode *</label><input type="text" name="code" value="<?= esc((string) $b['code']) ?>" class="form-control" style="border-radius: 10px;" required></div>
                        <div class="mb-3"><label class="form-label fw-medium">Nama Gedung *</label><input type="text" name="name" value="<?= esc((string) $b['name']) ?>" class="form-control" style="border-radius: 10px;" required></div>
                        <div class="mb-3"><label class="form-label fw-medium">Alamat</label><input type="text" name="address" value="<?= esc((string) ($b['address'] ?? '')) ?>" class="form-control" style="border-radius: 10px;"></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button><button type="submit" class="btn btn-brand-primary px-4">Simpan</button></div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php foreach ($floors as $f) : ?>
    <div class="modal fade" id="editFloorModal<?= (int) $f['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 18px;">
                <form action="<?= site_url('admin/organization/floors/' . (int) $f['id'] . '/update') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Edit Lantai</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label fw-medium">Gedung *</label><select name="building_id" class="form-select" style="border-radius: 10px;" required><?php foreach ($buildings as $b) : ?><option value="<?= (int) $b['id'] ?>" <?= (int) $f['building_id'] === (int) $b['id'] ? 'selected' : '' ?>><?= esc((string) $b['name']) ?></option><?php endforeach; ?></select></div>
                        <div class="mb-3"><label class="form-label fw-medium">Nama Lantai *</label><input type="text" name="name" value="<?= esc((string) $f['name']) ?>" class="form-control" style="border-radius: 10px;" required></div>
                        <div class="mb-3"><label class="form-label fw-medium">Urutan Level *</label><input type="number" name="level_order" value="<?= (int) $f['level_order'] ?>" class="form-control" style="border-radius: 10px;" required></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button><button type="submit" class="btn btn-brand-primary px-4">Simpan</button></div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php foreach ($rooms as $r) : ?>
    <div class="modal fade" id="editRoomModal<?= (int) $r['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 18px;">
                <form action="<?= site_url('admin/organization/rooms/' . (int) $r['id'] . '/update') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Edit Ruangan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label fw-medium">Lantai *</label><select name="floor_id" class="form-select" style="border-radius: 10px;" required><?php foreach ($floors as $f) : ?><option value="<?= (int) $f['id'] ?>" <?= (int) $r['floor_id'] === (int) $f['id'] ? 'selected' : '' ?>><?= esc((string) ($f['building_name'] ?? '')) ?> — <?= esc((string) $f['name']) ?></option><?php endforeach; ?></select></div>
                        <div class="mb-3"><label class="form-label fw-medium">Kode Ruangan *</label><input type="text" name="code" value="<?= esc((string) $r['code']) ?>" class="form-control" style="border-radius: 10px;" required></div>
                        <div class="mb-3"><label class="form-label fw-medium">Nama Ruangan *</label><input type="text" name="name" value="<?= esc((string) $r['name']) ?>" class="form-control" style="border-radius: 10px;" required></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button><button type="submit" class="btn btn-brand-primary px-4">Simpan</button></div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php foreach ($assetCategories as $c) : ?>
    <div class="modal fade" id="editCategoryModal<?= (int) $c['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 18px;">
                <form action="<?= site_url('admin/organization/asset-categories/' . (int) $c['id'] . '/update') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Edit Kategori Aset</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label fw-medium">Kode *</label><input type="text" name="code" value="<?= esc((string) $c['code']) ?>" class="form-control" style="border-radius: 10px;" required></div>
                        <div class="mb-3"><label class="form-label fw-medium">Nama Kategori *</label><input type="text" name="name" value="<?= esc((string) $c['name']) ?>" class="form-control" style="border-radius: 10px;" required></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button><button type="submit" class="btn btn-brand-primary px-4">Simpan</button></div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php foreach (($ticketCategories ?? []) as $tc) : ?>
    <div class="modal fade" id="editTicketCategoryModal<?= (int) $tc['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 18px;">
                <form action="<?= site_url('admin/organization/ticket-categories/' . (int) $tc['id'] . '/update') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Edit Kategori Tiket</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label fw-medium">Kode *</label><input type="text" name="code" value="<?= esc((string) $tc['code']) ?>" class="form-control" style="border-radius: 10px;" required></div>
                        <div class="mb-3"><label class="form-label fw-medium">Nama Kategori *</label><input type="text" name="name" value="<?= esc((string) $tc['name']) ?>" class="form-control" style="border-radius: 10px;" required></div>
                        <div class="mb-3"><label class="form-label fw-medium">Deskripsi</label><input type="text" name="description" value="<?= esc((string) ($tc['description'] ?? '')) ?>" class="form-control" style="border-radius: 10px;"></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button><button type="submit" class="btn btn-brand-primary px-4">Simpan</button></div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script>
    (function () {
        const key = 'geardesk_org_active_tab';
        const saved = sessionStorage.getItem(key);
        if (saved) {
            const trigger = document.querySelector('#orgTabs button[data-bs-target="' + saved + '"]');
            if (trigger && window.bootstrap && bootstrap.Tab) {
                bootstrap.Tab.getOrCreateInstance(trigger).show();
            }
        }
        document.querySelectorAll('#orgTabs button[data-bs-toggle="pill"]').forEach(function (btn) {
            btn.addEventListener('shown.bs.tab', function (e) {
                const target = e.target.getAttribute('data-bs-target');
                if (target) sessionStorage.setItem(key, target);
            });
        });
    })();
</script>
<?php
$this->endSection();
