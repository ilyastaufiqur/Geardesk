<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Seeds\DatabaseSeeder;
use App\Services\AssignmentService;
use App\Services\TicketService;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class TicketServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;
    protected $seedOnce    = false;

    private function ensureFixtures(): array
    {
        $db  = $this->db;
        $now = date('Y-m-d H:i:s');

        $emp = $db->table('users')->where('email', 'karyawan@geardesk.local')->get()->getRowArray();
        if ($emp === null) {
            $empRole = $db->table('roles')->where('slug', 'employee')->get()->getRowArray();
            $db->table('users')->insert([
                'employee_no'   => 'EMP-TEST-01',
                'name'          => 'Karyawan Uji',
                'email'         => 'karyawan@geardesk.local',
                'password_hash' => password_hash('Secret@123', PASSWORD_DEFAULT),
                'role_id'       => $empRole !== null ? (int) $empRole['id'] : 3,
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $emp = $db->table('users')->where('email', 'karyawan@geardesk.local')->get()->getRowArray();
        }

        $tech = $db->table('users')->where('email', 'teknisi@geardesk.local')->get()->getRowArray();
        if ($tech === null) {
            $techRole = $db->table('roles')->where('slug', 'technician')->get()->getRowArray();
            $db->table('users')->insert([
                'employee_no'   => 'TECH-TEST-01',
                'name'          => 'Teknisi Uji',
                'email'         => 'teknisi@geardesk.local',
                'password_hash' => password_hash('Secret@123', PASSWORD_DEFAULT),
                'role_id'       => $techRole !== null ? (int) $techRole['id'] : 2,
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $tech = $db->table('users')->where('email', 'teknisi@geardesk.local')->get()->getRowArray();
        }

        $asset = $db->table('assets')->where('asset_code', 'AST-IT-00001')->get()->getRowArray();
        if ($asset === null) {
            $db->table('departments')->insert(['code' => 'IT-TEST', 'name' => 'IT Dept', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $deptId = (int) $db->insertID();
            $db->table('buildings')->insert(['code' => 'BLD-T1', 'name' => 'Gedung A', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $bldId = (int) $db->insertID();
            $db->table('floors')->insert(['building_id' => $bldId, 'name' => 'Lantai 1', 'level_order' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $flrId = (int) $db->insertID();
            $db->table('rooms')->insert(['floor_id' => $flrId, 'code' => 'R-101', 'name' => 'Ruang IT', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $roomId = (int) $db->insertID();
            $db->table('asset_categories')->insert(['code' => 'LPT', 'name' => 'Laptop', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $assetCatId = (int) $db->insertID();

            $db->table('assets')->insert([
                'asset_code'    => 'AST-IT-00001',
                'name'          => 'Laptop Uji Dell',
                'category_id'   => $assetCatId,
                'brand'         => 'Dell',
                'model'         => 'Latitude 5430',
                'serial_number' => 'SN-TEST-0001',
                'condition'     => 'good',
                'status'        => 'active',
                'room_id'       => $roomId,
                'department_id' => $deptId,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        $cat = $db->table('ticket_categories')->where('is_active', 1)->get()->getRowArray();

        return [$emp, $tech, $cat];
    }

    public function testCreateResolveConfirmAndReopenLimitLifecycle(): void
    {
        $db = $this->db;

        [$emp, $tech, $cat] = $this->ensureFixtures();

        $this->assertNotNull($emp);
        $this->assertNotNull($tech);
        $this->assertNotNull($cat);

        $empId  = (int) $emp['id'];
        $techId = (int) $tech['id'];
        $catId  = (int) $cat['id'];

        $ticketService     = new TicketService($db);
        $assignmentService = new AssignmentService($db);

        // 1. Create ticket with asset_code AST-IT-00001 (stores snapshot + SLA tracking)
        $created = $ticketService->createTicket($empId, $emp['department_id'] !== null ? (int) $emp['department_id'] : null, [
            'category_id' => $catId,
            'asset_code'  => 'AST-IT-00001',
            'subject'     => 'Uji Lifecycle Tiket QR',
            'description' => 'Pengujian pembuatan, self-assign, resolve, reopen 1x, dan confirm.',
        ]);

        $this->assertTrue($created['ok'], $created['message']);
        $this->assertNotNull($created['ticket_id']);
        $ticketId = (int) $created['ticket_id'];

        // 2. Self-assign
        $assignRes = $assignmentService->selfAssign($ticketId, $techId, 'technician');
        $this->assertTrue($assignRes['ok'], $assignRes['message']);

        // 3. Pending requires reason
        $badPending = $ticketService->markPending($ticketId, $techId, 'technician', '   ');
        $this->assertFalse($badPending['ok']);

        $okPending = $ticketService->markPending($ticketId, $techId, 'technician', 'Menunggu sparepart');
        $this->assertTrue($okPending['ok'], $okPending['message']);

        $okResume = $ticketService->resumeFromPending($ticketId, $techId, 'technician');
        $this->assertTrue($okResume['ok'], $okResume['message']);

        // 4. Resolve Episode #1
        $res1 = $ticketService->resolveTicket($ticketId, $techId, 'technician', 'Diag 1', 'Action 1', 'Solution 1');
        $this->assertTrue($res1['ok'], $res1['message']);

        // 5. Reopen 1x
        $reopen1 = $ticketService->reopenTicket($ticketId, $empId, 'employee', 'Masalah masih muncul');
        $this->assertTrue($reopen1['ok'], $reopen1['message']);

        // 6. Resolve Episode #2 (must preserve Episode #1)
        $res2 = $ticketService->resolveTicket($ticketId, $techId, 'technician', 'Diag 2', 'Action 2', 'Solution 2');
        $this->assertTrue($res2['ok'], $res2['message']);

        $episodes = $db->table('ticket_resolutions')->where('ticket_id', $ticketId)->orderBy('episode_number', 'ASC')->get()->getResultArray();
        $this->assertCount(2, $episodes);
        $this->assertSame(1, (int) $episodes[0]['episode_number']);
        $this->assertSame(2, (int) $episodes[1]['episode_number']);

        // 7. Second Reopen must be rejected (max 1x)
        $reopen2 = $ticketService->reopenTicket($ticketId, $empId, 'employee', 'Coba reopen kedua kali');
        $this->assertFalse($reopen2['ok']);

        // 8. Confirm Resolved -> Closed
        $confirm = $ticketService->confirmResolved($ticketId, $empId, 'employee');
        $this->assertTrue($confirm['ok'], $confirm['message']);

        $ticketRow = $db->table('tickets')->where('id', $ticketId)->get()->getRowArray();
        $this->assertNotNull($ticketRow);
        $this->assertSame('closed', $ticketRow['status']);
        $this->assertNotEmpty($ticketRow['first_responded_at']);

        // 9. Verify audit trail recorded key actions
        $auditCount = $db->table('activity_logs')
            ->where('entity_type', 'tickets')
            ->where('entity_id', (string) $ticketId)
            ->countAllResults();
        $this->assertGreaterThanOrEqual(5, $auditCount);
    }

    public function testAutoCloseExpiredTicketsIsIdempotent(): void
    {
        $db = $this->db;

        [$emp, $tech, $cat] = $this->ensureFixtures();

        $this->assertNotNull($emp);
        $this->assertNotNull($tech);
        $this->assertNotNull($cat);

        $ticketService     = new TicketService($db);
        $assignmentService = new AssignmentService($db);

        $created = $ticketService->createTicket((int) $emp['id'], $emp['department_id'] !== null ? (int) $emp['department_id'] : null, [
            'category_id' => (int) $cat['id'],
            'subject'     => 'Uji Auto Close Idempoten',
            'description' => 'Memastikan scheduler auto-close menutup tiket tepat sekali.',
        ]);
        $this->assertTrue($created['ok'], $created['message']);
        $this->assertNotNull($created['ticket_id']);
        $ticketId = (int) $created['ticket_id'];

        $assignRes = $assignmentService->selfAssign($ticketId, (int) $tech['id'], 'technician');
        $this->assertTrue($assignRes['ok'], $assignRes['message']);

        $resolveRes = $ticketService->resolveTicket($ticketId, (int) $tech['id'], 'technician', 'Diag', 'Act', 'Sol');
        $this->assertTrue($resolveRes['ok'], $resolveRes['message']);

        // Paksa deadline konfirmasi menjadi masa lalu
        $db->table('tickets')->where('id', $ticketId)->update([
            'confirmation_deadline_at' => '2026-12-01 09:00:00',
        ]);

        $firstRun  = $ticketService->autoCloseExpiredTickets('2026-12-08 10:00:00');
        $secondRun = $ticketService->autoCloseExpiredTickets('2026-12-08 10:05:00');

        $this->assertSame(1, $firstRun);
        $this->assertSame(0, $secondRun);

        $row = $db->table('tickets')->where('id', $ticketId)->get()->getRowArray();
        $this->assertNotNull($row);
        $this->assertSame('closed', $row['status']);
    }

    public function testTicketOwnershipEnforcedForEmployees(): void
    {
        $service = new TicketService($this->db);
        $ticket  = ['requester_id' => 10];

        $this->assertTrue($service->canViewTicket($ticket, 10, 'employee'));
        $this->assertFalse($service->canViewTicket($ticket, 99, 'employee'));
        $this->assertTrue($service->canViewTicket($ticket, 99, 'technician'));
        $this->assertTrue($service->canViewTicket($ticket, 99, 'admin'));
    }

    public function testAttachmentValidationRejectsExcessCountInvalidMimeAndOversize(): void
    {
        $db = $this->db;
        [$emp, , $cat] = $this->ensureFixtures();
        $ticketService = new TicketService($db);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $tmpFiles = [];
        $makeFakeUpload = static function (string $content, string $clientName, string $mime, ?int $overrideSize = null) use (&$tmpFiles): UploadedFile {
            $tmp = tempnam(sys_get_temp_dir(), 'gd_att_');
            file_put_contents($tmp, $content);
            $tmpFiles[] = $tmp;
            $size       = $overrideSize ?? strlen($content);

            return new class($tmp, $clientName, $mime, $size, UPLOAD_ERR_OK) extends UploadedFile {
                public function isValid(): bool
                {
                    return $this->error === UPLOAD_ERR_OK && is_file($this->path);
                }

                public function move(string $targetPath, ?string $name = null, bool $overwrite = false)
                {
                    $target = rtrim($targetPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ($name ?? $this->getName());
                    return @copy($this->path, $target);
                }
            };
        };

        try {
            // 1. > 3 files rejected
            $fourFiles = [
                $makeFakeUpload((string) $pngBytes, '1.png', 'image/png'),
                $makeFakeUpload((string) $pngBytes, '2.png', 'image/png'),
                $makeFakeUpload((string) $pngBytes, '3.png', 'image/png'),
                $makeFakeUpload((string) $pngBytes, '4.png', 'image/png'),
            ];
            $resCount = $ticketService->createTicket((int) $emp['id'], null, [
                'category_id' => (int) $cat['id'],
                'subject'     => 'Uji 4 Lampiran',
                'description' => 'Harus ditolak karena melebihi 3 foto.',
            ], $fourFiles);
            $this->assertFalse($resCount['ok']);
            $this->assertStringContainsString('Maksimal', $resCount['message']);

            // 2. Invalid MIME (plain text disguised as .png) rejected
            $badMime = [$makeFakeUpload('not-an-image-payload', 'evil.png', 'image/png')];
            $resMime = $ticketService->createTicket((int) $emp['id'], null, [
                'category_id' => (int) $cat['id'],
                'subject'     => 'Uji MIME Palsu',
                'description' => 'Harus ditolak karena MIME bukan gambar.',
            ], $badMime);
            $this->assertFalse($resMime['ok']);
            $this->assertStringContainsString('tidak diizinkan', $resMime['message']);

            // 3. > 2 MB rejected
            $oversize = [$makeFakeUpload((string) $pngBytes, 'huge.png', 'image/png', 2097153)];
            $resSize  = $ticketService->createTicket((int) $emp['id'], null, [
                'category_id' => (int) $cat['id'],
                'subject'     => 'Uji Ukuran Besar',
                'description' => 'Harus ditolak karena melebihi 2 MB.',
            ], $oversize);
            $this->assertFalse($resSize['ok']);
            $this->assertStringContainsString('2 MB', $resSize['message']);

            // 4. Valid 1 PNG accepted and stored non-public with random filename
            $validFile = [$makeFakeUpload((string) $pngBytes, '../../hack.png', 'image/png')];
            $resOk     = $ticketService->createTicket((int) $emp['id'], null, [
                'category_id' => (int) $cat['id'],
                'subject'     => 'Uji Lampiran Valid',
                'description' => 'Harus berhasil menyimpan lampiran PNG.',
            ], $validFile);
            $this->assertTrue($resOk['ok'], $resOk['message']);

            $attRow = $db->table('ticket_attachments')->where('ticket_id', (int) $resOk['ticket_id'])->get()->getRowArray();
            $this->assertNotNull($attRow);
            $this->assertStringEndsWith('.png', (string) $attRow['stored_name']);
            $this->assertNotSame('hack.png', (string) $attRow['stored_name']);

            $storedPath = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tickets' . DIRECTORY_SEPARATOR . basename((string) $attRow['stored_name']);
            $this->assertFileExists($storedPath);
            @unlink($storedPath);
        } finally {
            foreach ($tmpFiles as $f) {
                if (is_file($f)) {
                    @unlink($f);
                }
            }
        }
    }
}
