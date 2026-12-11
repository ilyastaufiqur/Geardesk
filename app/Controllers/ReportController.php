<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AssignmentService;
use App\Services\ReportService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends BaseController
{
    private ReportService $reportService;
    private AssignmentService $assignmentService;

    public function __construct()
    {
        $this->reportService     = new ReportService();
        $this->assignmentService = new AssignmentService();
    }

    public function index(): string
    {
        $db     = Database::connect();
        $userId = (int) (session()->get('user_id') ?? 0);
        $role   = strtolower((string) (session()->get('user_role') ?? 'employee'));

        $tab     = $this->resolveAllowedTab((string) ($this->request->getGet('tab') ?? 'tickets'), $role);
        $filters = $this->extractFilters();

        $ticketRows = $tab === 'tickets' ? $this->reportService->getTicketReport($filters, $userId, $role) : [];
        $techRows   = $tab === 'technicians' ? $this->reportService->getTechnicianPerformanceReport($filters, $userId, $role) : [];
        $assetRows  = $tab === 'assets' ? $this->reportService->getAssetReport($filters, $role) : [];
        $auditRows  = $tab === 'audit' ? $this->reportService->getAuditReport($filters, $role) : [];

        $categories  = $db->table('ticket_categories')->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResultArray();
        $buildings   = $db->tableExists('buildings') ? $db->table('buildings')->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResultArray() : [];
        $rooms       = $db->tableExists('rooms') ? $db->table('rooms')->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResultArray() : [];
        $technicians = $role === 'admin' ? $this->assignmentService->getActiveTechnicians() : [];
        $actors      = $role === 'admin' && $db->tableExists('users')
            ? $db->table('users')->select('id, name, email')->orderBy('name', 'ASC')->get()->getResultArray()
            : [];

        $unreadNotifications = 0;
        if ($db->tableExists('notifications') && $userId > 0) {
            $unreadNotifications = (int) $db->table('notifications')
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->countAllResults();
        }

        return view('reports/index', [
            'title'                        => 'Laporan & Ekspor — GearDesk IT',
            'page_heading'                 => 'Laporan Operasional & Ekspor',
            'tab'                          => $tab,
            'filters'                      => $filters,
            'ticketRows'                   => $ticketRows,
            'techRows'                     => $techRows,
            'assetRows'                    => $assetRows,
            'auditRows'                    => $auditRows,
            'categories'                   => $categories,
            'buildings'                    => $buildings,
            'rooms'                        => $rooms,
            'technicians'                  => $technicians,
            'actors'                       => $actors,
            'role'                         => $role,
            'unread_notifications_count' => $unreadNotifications,
        ]);
    }

    /**
     * Ekspor XLSX asli (PhpSpreadsheet) sesuai tab aktif, filter, rentang tanggal, dan hak akses role.
     */
    public function exportXlsx(): ResponseInterface
    {
        $userId  = (int) (session()->get('user_id') ?? 0);
        $role    = strtolower((string) (session()->get('user_role') ?? 'employee'));
        $tab     = $this->resolveAllowedTab((string) ($this->request->getGet('tab') ?? 'tickets'), $role);
        $filters = $this->extractFilters();

        [$headers, $tableRows] = $this->buildExportDataset($tab, $filters, $userId, $role);

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan');

        foreach ($headers as $colIdx => $heading) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue($colLetter . '1', $heading);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        if ($headers !== []) {
            $lastCol = Coordinate::stringFromColumnIndex(count($headers));
            $sheet->getStyle('A1:' . $lastCol . '1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F4C81']],
            ]);
        }

        $rowNum = 2;
        foreach ($tableRows as $vals) {
            foreach ($vals as $colIdx => $val) {
                $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValue($colLetter . $rowNum, (string) $val);
            }
            $rowNum++;
        }

        $stream = fopen('php://temp', 'r+b');
        if ($stream === false) {
            return $this->response->setStatusCode(500)->setBody('Gagal membuat stream XLSX.');
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($stream);
        rewind($stream);
        $binary = (string) stream_get_contents($stream);
        fclose($stream);
        $spreadsheet->disconnectWorksheets();

        $safeFrom = preg_replace('/[^0-9-]/', '', (string) $filters['date_from']) ?: date('Y-m-01');
        $safeTo   = preg_replace('/[^0-9-]/', '', (string) $filters['date_to']) ?: date('Y-m-d');
        $filename = sprintf('geardesk-%s-report-%s-sd-%s.xlsx', $tab, $safeFrom, $safeTo);

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody($binary);
    }

    /**
     * Ekspor PDF asli (Dompdf) dengan tab, filter, dan hak akses identik.
     */
    public function exportPdf(): ResponseInterface
    {
        $userId  = (int) (session()->get('user_id') ?? 0);
        $role    = strtolower((string) (session()->get('user_role') ?? 'employee'));
        $tab     = $this->resolveAllowedTab((string) ($this->request->getGet('tab') ?? 'tickets'), $role);
        $filters = $this->extractFilters();

        [$headers, $tableRows] = $this->buildExportDataset($tab, $filters, $userId, $role);
        $rows = $tab === 'tickets' ? $this->reportService->getTicketReport($filters, $userId, $role) : [];

        $html = view('reports/pdf_print', [
            'tab'         => $tab,
            'filters'     => $filters,
            'headers'     => $headers,
            'tableRows'   => $tableRows,
            'rows'        => $rows,
            'role'        => $role,
            'isPdfExport' => true,
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $safeFrom = preg_replace('/[^0-9-]/', '', (string) $filters['date_from']) ?: date('Y-m-01');
        $safeTo   = preg_replace('/[^0-9-]/', '', (string) $filters['date_to']) ?: date('Y-m-d');
        $filename = sprintf('geardesk-%s-report-%s-sd-%s.pdf', $tab, $safeFrom, $safeTo);

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($dompdf->output());
    }

    private function resolveAllowedTab(string $rawTab, string $role): string
    {
        $tab = strtolower(trim($rawTab));
        if (!in_array($tab, ['tickets', 'technicians', 'assets', 'audit'], true)) {
            $tab = 'tickets';
        }
        if ($role === 'employee') {
            return 'tickets';
        }
        if ($role === 'technician' && in_array($tab, ['assets', 'audit'], true)) {
            return 'tickets';
        }

        return $tab;
    }

    /**
     * @return array<string, mixed>
     */
    private function extractFilters(): array
    {
        return [
            'date_from'     => trim((string) ($this->request->getGet('date_from') ?? date('Y-m-01'))),
            'date_to'       => trim((string) ($this->request->getGet('date_to') ?? date('Y-m-d'))),
            'status'        => strtolower(trim((string) ($this->request->getGet('status') ?? ''))),
            'priority'      => strtolower(trim((string) ($this->request->getGet('priority') ?? ''))),
            'category_id'   => (int) ($this->request->getGet('category_id') ?? 0),
            'technician_id' => (int) ($this->request->getGet('technician_id') ?? 0),
            'building_id'   => (int) ($this->request->getGet('building_id') ?? 0),
            'room_id'       => (int) ($this->request->getGet('room_id') ?? 0),
            'actor_id'      => (int) ($this->request->getGet('actor_id') ?? 0),
            'action'        => trim((string) ($this->request->getGet('action') ?? '')),
            'entity_type'   => trim((string) ($this->request->getGet('entity_type') ?? '')),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{0: array<int, string>, 1: array<int, array<int, string>>}
     */
    private function buildExportDataset(string $tab, array $filters, int $userId, string $role): array
    {
        if ($tab === 'technicians') {
            $rows    = $this->reportService->getTechnicianPerformanceReport($filters, $userId, $role);
            $headers = ['Teknisi', 'Ditangani', 'Resolved', 'Breached / Overdue', 'Rata-rata Response (Mnt)', 'Rata-rata Resolution (Mnt)', 'SLA Compliance (%)'];
            $mapped  = [];
            foreach ($rows as $r) {
                $mapped[] = [
                    (string) ($r['technician_name'] ?? '-'),
                    (string) ($r['handled_count'] ?? 0),
                    (string) ($r['resolved_count'] ?? 0),
                    (string) ($r['breached_count'] ?? 0),
                    (string) ($r['avg_response_mins'] ?? 0),
                    (string) ($r['avg_resolution_mins'] ?? 0),
                    (string) ($r['sla_compliance_pct'] ?? 100) . '%',
                ];
            }

            return [$headers, $mapped];
        }

        if ($tab === 'assets') {
            $rows    = $this->reportService->getAssetReport($filters, $role);
            $headers = ['Kode Aset', 'Nama Aset', 'Kategori', 'Gedung', 'Ruangan', 'Kondisi', 'Status', 'Total Tiket', 'Rekomendasi'];
            $mapped  = [];
            foreach ($rows as $r) {
                $mapped[] = [
                    (string) ($r['asset_code'] ?? '-'),
                    (string) ($r['name'] ?? '-'),
                    (string) ($r['category_name'] ?? '-'),
                    (string) ($r['building_name'] ?? '-'),
                    (string) ($r['room_name'] ?? '-'),
                    strtoupper((string) ($r['condition'] ?? '-')),
                    strtoupper((string) ($r['status'] ?? '-')),
                    (string) ($r['ticket_count'] ?? 0),
                    (string) ($r['recommendation'] ?? 'Normal'),
                ];
            }

            return [$headers, $mapped];
        }

        if ($tab === 'audit') {
            $rows    = $this->reportService->getAuditReport($filters, $role);
            $headers = ['Waktu', 'Actor', 'Aksi', 'Entitas', 'ID Entitas', 'Alasan'];
            $mapped  = [];
            foreach ($rows as $r) {
                $mapped[] = [
                    (string) ($r['created_at'] ?? '-'),
                    (string) ($r['actor_name'] ?? 'System'),
                    (string) ($r['action'] ?? '-'),
                    (string) ($r['entity_type'] ?? '-'),
                    (string) ($r['entity_id'] ?? '-'),
                    (string) ($r['reason'] ?? '-'),
                ];
            }

            return [$headers, $mapped];
        }

        $rows    = $this->reportService->getTicketReport($filters, $userId, $role);
        $headers = ['No. Tiket', 'Subjek', 'Kategori', 'Aset', 'Lokasi Snapshot', 'Pelapor', 'PIC Teknisi', 'Prioritas', 'Status', 'SLA Resolution', 'Dibuat'];
        $mapped  = [];
        foreach ($rows as $r) {
            $mapped[] = [
                (string) ($r['ticket_number'] ?? ''),
                (string) ($r['subject'] ?? ''),
                (string) ($r['category_name'] ?? '-'),
                (string) ($r['asset_code'] ?? 'Non-Aset'),
                (string) ($r['location_snapshot_text'] ?? '-'),
                (string) ($r['requester_name'] ?? '-'),
                (string) ($r['technician_name'] ?? '-'),
                strtoupper((string) ($r['priority'] ?? '')),
                strtoupper((string) ($r['status'] ?? '')),
                strtoupper((string) ($r['resolution_status'] ?? '-')),
                (string) ($r['created_at'] ?? ''),
            ];
        }

        return [$headers, $mapped];
    }
}
