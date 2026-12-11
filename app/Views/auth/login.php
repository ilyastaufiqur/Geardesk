<?php

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Masuk — GearDesk IT Helpdesk') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('favicon.svg?v=2') ?>">
    <link rel="alternate icon" type="image/x-icon" href="<?= base_url('favicon.ico?v=2') ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --brand-primary: #0F4C81;
            --brand-primary-hover: #0B3861;
            --brand-accent: #0284C7;
            --brand-gradient: linear-gradient(135deg, #0F4C81 0%, #0284C7 100%);
            --bg-canvas: #EEF3F8;
            --bg-surface: #FFFFFF;
            --border-subtle: #DCE3EC;
            --text-primary: #0F172A;
            --text-secondary: #475569;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: 14px;
            background: radial-gradient(circle at 12% 15%, rgba(2, 132, 199, 0.12) 0%, transparent 42%),
                radial-gradient(circle at 88% 85%, rgba(15, 76, 129, 0.12) 0%, transparent 45%),
                var(--bg-canvas);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .login-card {
            width: 100%;
            max-width: 430px;
            background-color: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
        }

        .brand-icon-box {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: var(--brand-gradient);
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(15, 76, 129, 0.25);
        }

        .form-control-modern {
            border-radius: 10px;
            min-height: 44px;
            border-color: var(--border-subtle);
        }

        .form-control-modern:focus {
            border-color: var(--brand-accent);
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.14);
        }

        .btn-brand {
            background: var(--brand-gradient);
            border: none;
            color: #FFFFFF;
            font-weight: 600;
            border-radius: 10px;
            min-height: 44px;
            box-shadow: 0 4px 12px rgba(15, 76, 129, 0.22);
        }

        .btn-brand:hover,
        .btn-brand:focus {
            background: linear-gradient(135deg, #0B3861 0%, #0369A1 100%);
            color: #FFFFFF;
        }
    </style>
</head>

<body>
    <div class="login-card p-4 p-sm-5">
        <div class="d-flex align-items-center gap-3 mb-4">
            <span class="brand-icon-box">
                <i class="bi bi-qr-code-scan fs-5"></i>
            </span>
            <div>
                <div class="fw-bold fs-5 lh-1" style="letter-spacing: -0.02em;">GearDesk</div>
                <div class="small text-secondary mt-1">IT Helpdesk &amp; Asset QR System</div>
            </div>
        </div>

        <h1 class="h5 fw-bold mb-1">Masuk ke Akun Anda</h1>
        <p class="text-secondary small mb-4">Gunakan akun internal perusahaan untuk melaporkan gangguan atau mengelola tiket.</p>

        <?php if (session()->getFlashdata('error')) : ?>
            <div class="alert alert-danger d-flex align-items-start gap-2 small" role="alert" style="border-radius: 12px;">
                <i class="bi bi-exclamation-triangle-fill mt-0.5"></i>
                <div><?= esc(session()->getFlashdata('error')) ?></div>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('success')) : ?>
            <div class="alert alert-success d-flex align-items-start gap-2 small" role="alert" style="border-radius: 12px;">
                <i class="bi bi-check-circle-fill mt-0.5"></i>
                <div><?= esc(session()->getFlashdata('success')) ?></div>
            </div>
        <?php endif; ?>

        <form action="<?= site_url('login') ?>" method="post" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="email" class="form-label fw-medium">Email Perusahaan</label>
                <input type="email" id="email" name="email" value="<?= esc(old('email') ?? '') ?>" class="form-control form-control-modern" placeholder="nama@perusahaan.com" required autofocus>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label fw-medium">Password</label>
                <div class="input-group">
                    <input type="password" id="password" name="password" class="form-control form-control-modern" style="border-radius: 12px 0 0 12px;" placeholder="Masukkan password" required>
                    <button class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center" type="button" id="toggleLoginPassword" aria-label="Tampilkan atau sembunyikan password" style="border-radius: 0 12px 12px 0; border-color: var(--border-subtle); background-color: #FFFFFF; color: var(--text-secondary); min-width: 46px;">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-brand w-100">
                Masuk ke Dashboard
            </button>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const btn = document.getElementById('toggleLoginPassword');
            const input = document.getElementById('password');
            if (!btn || !input) return;
            btn.addEventListener('click', function () {
                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.classList.toggle('bi-eye', !isHidden);
                    icon.classList.toggle('bi-eye-slash', isHidden);
                }
            });
        })();
    </script>
</body>

</html>