<?php

declare(strict_types=1);

$tabTitles = [
    'tickets'     => 'Laporan Tiket Operasional',
    'technicians' => 'Laporan Performa Teknisi',
    'assets'      => 'Laporan Inventaris & Gangguan Aset',
    'audit'       => 'Laporan Jejak Audit Sistem',
];
$reportTitle = $tabTitles[$tab ?? 'tickets'] ?? 'Laporan Operasional GearDesk IT';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($reportTitle) ?> — GearDesk IT</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #0F172A;
            margin: 20px;
        }

        .header {
            border-bottom: 2px solid #0F4C81;
            padding-bottom: 10px;
            margin-bottom: 14px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }

        .header h1 {
            font-size: 16px;
            margin: 0 0 4px 0;
            color: #0F4C81;
        }

        .meta {
            color: #475569;
            font-size: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        th,
        td {
            border: 1px solid #CBD5E1;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background-color: #F1F5F9;
            font-weight: bold;
        }

        .toolbar {
            margin-bottom: 14px;
        }

        @media print {
            .toolbar {
                display: none;
            }

            body {
                margin: 0;
            }
        }
    </style>
</head>

<body>
    <?php if (empty($isPdfExport)) : ?>
    <div class="toolbar">
        <button type="button" onclick="window.print();">Cetak / Simpan sebagai PDF</button>
    </div>
    <?php endif; ?>

    <div class="header">
        <div>
            <h1><?= esc($reportTitle) ?></h1>
            <div class="meta">Periode: <?= esc((string) ($filters['date_from'] ?? '-')) ?> s.d. <?= esc((string) ($filters['date_to'] ?? '-')) ?> • Peran: <?= esc(strtoupper((string) ($role ?? 'employee'))) ?></div>
        </div>
        <div class="meta">Dicetak: <?= esc(date('Y-m-d H:i:s')) ?> WIB</div>
    </div>

    <table>
        <thead>
            <tr>
                <?php foreach (($headers ?? []) as $head) : ?>
                    <th><?= esc((string) $head) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($tableRows)) : ?>
                <tr>
                    <td colspan="<?= max(1, count($headers ?? [])) ?>" style="text-align: center; color: #64748B;">Tidak ada data pada rentang tanggal dan filter yang dipilih.</td>
                </tr>
            <?php else : ?>
                <?php foreach ($tableRows as $line) : ?>
                    <tr>
                        <?php foreach ($line as $cell) : ?>
                            <td><?= esc((string) $cell) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>

</html>