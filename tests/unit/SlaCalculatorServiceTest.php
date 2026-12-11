<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Seeds\DatabaseSeeder;
use App\Services\SlaCalculatorService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use DateTimeImmutable;
use DateTimeZone;

final class SlaCalculatorServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testFridayAfternoonRollsOverToMondayMorningSkippingWeekendAndBreak(): void
    {
        $service = new SlaCalculatorService();
        $tz      = new DateTimeZone('Asia/Jakarta');

        // Jumat 2026-12-11 pukul 16:00 -> sisa 1 jam Jumat (16:00-17:00), lalu Senin 2026-12-14 08:00-09:00 = 120 menit
        $start    = new DateTimeImmutable('2026-12-11 16:00:00', $tz);
        $deadline = $service->addBusinessMinutes($start, 120);

        $this->assertSame('2026-12-14 09:00:00', $deadline->format('Y-m-d H:i:s'));
    }

    public function testBusinessMinutesExcludesLunchBreak(): void
    {
        $service = new SlaCalculatorService();
        $tz      = new DateTimeZone('Asia/Jakarta');

        // Senin 11:30 s.d. 13:30 (2 jam kalender) -> 30m (11:30-12:00) + 0m istirahat (12:00-13:00) + 30m (13:00-13:30) = 60 menit kerja
        $a = new DateTimeImmutable('2026-12-14 11:30:00', $tz);
        $b = new DateTimeImmutable('2026-12-14 13:30:00', $tz);

        $this->assertSame(60, $service->calculateBusinessMinutesBetween($a, $b));
    }

    public function testNationalHolidayIsExcludedFromBusinessMinutes(): void
    {
        $service = new SlaCalculatorService();
        $tz      = new DateTimeZone('Asia/Jakarta');

        // 2026-12-25 (Jumat Natal terdaftar di business_holidays)
        // Kamis 2026-12-24 pukul 16:00 + 120m -> 60m Kamis (16:00-17:00), skip Jumat Natal + Sabtu/Minggu, lanjut Senin 2026-12-28 08:00-09:00
        $start    = new DateTimeImmutable('2026-12-24 16:00:00', $tz);
        $deadline = $service->addBusinessMinutes($start, 120);

        $this->assertSame('2026-12-28 09:00:00', $deadline->format('Y-m-d H:i:s'));
    }

    public function testConfirmationDeadlineCountsTwoEffectiveBusinessDays(): void
    {
        $service  = new SlaCalculatorService();
        $deadline = $service->calculateConfirmationDeadline('2026-12-10 10:00:00');

        // Kamis 10:00 + 2 hari kerja efektif (16 jam kerja) -> Senin 2026-12-14 10:00:00
        $this->assertSame('2026-12-14 10:00:00', $deadline);
    }

    public function testPriorityChangeRecalculatesRemainingFromNewTargetMinusActiveElapsed(): void
    {
        $db      = $this->db;
        $service = new SlaCalculatorService($db);

        $cat = $db->table('ticket_categories')->get()->getRowArray();
        $db->table('tickets')->insert([
            'ticket_number'          => 'TKT-SLA-' . uniqid(),
            'requester_id'           => 1,
            'category_id'            => $cat !== null ? (int) $cat['id'] : 1,
            'subject'                => 'Uji Recalc Prioritas',
            'description'            => 'Menguji perubahan prioritas Medium ke High setelah 180 menit aktif.',
            'priority'               => 'medium',
            'status'                 => 'in_progress',
            'location_snapshot_text' => 'Gedung A',
            'created_at'             => '2026-12-07 08:00:00',
            'updated_at'             => '2026-12-07 08:00:00',
        ]);
        $ticketId = (int) $db->insertID();

        $service->initializeForTicket($ticketId, 'medium', '2026-12-07 08:00:00');
        // 08:00 s.d. 11:00 = 180 menit kerja aktif
        $service->recalculateOnPriorityChange($ticketId, 'high', '2026-12-07 11:00:00');

        $tracking = $db->table('ticket_sla_tracking')->where('ticket_id', $ticketId)->get()->getRowArray();
        $this->assertNotNull($tracking);
        $this->assertSame(480, (int) $tracking['resolution_target_mins']);
        $this->assertSame(180, (int) $tracking['resolution_elapsed_mins']);
        $this->assertSame(300, (int) $tracking['resolution_remaining_mins']);
    }
}
