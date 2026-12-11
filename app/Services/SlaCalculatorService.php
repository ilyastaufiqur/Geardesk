<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\ConnectionInterface;
use Config\Database;
use DateTimeImmutable;
use DateTimeZone;

class SlaCalculatorService
{
    private ConnectionInterface $db;

    public function __construct(?ConnectionInterface $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Menginisialisasi tracking dan snapshot kebijakan SLA saat tiket dibuat.
     */
    public function initializeForTicket(int $ticketId, string $priority, string $createdAtStr): void
    {
        if (!$this->db->tableExists('ticket_sla_tracking')) {
            return;
        }

        $existing = $this->db->table('ticket_sla_tracking')->where('ticket_id', $ticketId)->get()->getRowArray();
        if ($existing !== null) {
            return;
        }

        $policy = $this->getPolicyByPriority($priority);
        $tz     = $this->getTimezone();
        $start  = $this->parseDateTime($createdAtStr, $tz);

        $respTarget = (int) ($policy['response_target_minutes'] ?? 120);
        $resTarget  = (int) ($policy['resolution_target_mins'] ?? 960);
        $riskPct    = (int) ($policy['at_risk_threshold_pct'] ?? 25);

        $respDeadline = $this->addBusinessMinutes($start, $respTarget);
        $resDeadline  = $this->addBusinessMinutes($start, $resTarget);

        $snapshot = json_encode([
            'priority'                => strtolower($priority),
            'policy_id'               => $policy['id'] ?? null,
            'policy_name'             => $policy['name'] ?? 'Default SLA',
            'response_target_minutes' => $respTarget,
            'resolution_target_mins'  => $resTarget,
            'at_risk_threshold_pct'   => $riskPct,
            'timezone'                => $tz->getName(),
            'captured_at'             => $start->format('Y-m-d H:i:s'),
        ], JSON_UNESCAPED_UNICODE);

        $now = date('Y-m-d H:i:s');

        $this->db->table('ticket_sla_tracking')->insert([
            'ticket_id'                 => $ticketId,
            'policy_id'                 => $policy['id'] ?? null,
            'policy_snapshot'           => $snapshot,
            'response_target_minutes'   => $respTarget,
            'response_elapsed_minutes'  => 0,
            'response_remaining_mins'   => $respTarget,
            'response_deadline_at'      => $respDeadline->format('Y-m-d H:i:s'),
            'response_met_at'           => null,
            'response_status'           => 'on_track',
            'resolution_target_mins'    => $resTarget,
            'resolution_elapsed_mins'   => 0,
            'resolution_remaining_mins' => $resTarget,
            'resolution_deadline_at'    => $resDeadline->format('Y-m-d H:i:s'),
            'resolution_met_at'         => null,
            'resolution_status'         => 'on_track',
            'at_risk_threshold_pct'     => $riskPct,
            'paused_at'                 => null,
            'created_at'                => $now,
            'updated_at'                => $now,
        ]);
    }

    /**
     * Menghitung batas waktu konfirmasi N hari kerja efektif (default 2 hari = 16 jam kerja = 960 menit) sejak Resolved.
     */
    public function calculateConfirmationDeadline(string $resolvedAtStr): string
    {
        $tz    = $this->getTimezone();
        $start = $this->parseDateTime($resolvedAtStr, $tz);
        $days  = 2;

        if ($this->db->tableExists('system_settings')) {
            $setting = $this->db->table('system_settings')
                ->where('setting_key', 'auto_close_business_days')
                ->get()
                ->getRowArray();
            if ($setting !== null && (int) ($setting['setting_value'] ?? 0) > 0) {
                $days = (int) $setting['setting_value'];
            }
        }

        return $this->addBusinessMinutes($start, $days * 480)->format('Y-m-d H:i:s');
    }

    /**
     * Menandai Response SLA terpenuhi saat respons/tindakan teknisi pertama tercatat.
     */
    public function markResponseMet(int $ticketId, string $respondedAtStr): void
    {
        if (!$this->db->tableExists('ticket_sla_tracking')) {
            return;
        }

        $ticket   = $this->db->table('tickets')->where('id', $ticketId)->get()->getRowArray();
        $tracking = $this->db->table('ticket_sla_tracking')->where('ticket_id', $ticketId)->get()->getRowArray();
        if ($ticket === null || $tracking === null) {
            return;
        }

        if (!empty($tracking['response_met_at'])) {
            return;
        }

        $tz        = $this->getTimezone();
        $createdAt = $this->parseDateTime((string) $ticket['created_at'], $tz);
        $metAt     = $this->parseDateTime($respondedAtStr, $tz);

        $target  = (int) ($tracking['response_target_minutes'] ?? 120);
        $elapsed = max(0, $this->calculateBusinessMinutesBetween($createdAt, $metAt));
        $rem     = $target - $elapsed;

        $this->db->table('ticket_sla_tracking')->where('ticket_id', $ticketId)->update([
            'response_elapsed_minutes' => $elapsed,
            'response_remaining_mins'  => $rem,
            'response_met_at'          => $metAt->format('Y-m-d H:i:s'),
            'response_status'          => $rem >= 0 ? 'met' : 'breached',
            'updated_at'               => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Mencatat pemenuhan/berhentinya Resolution SLA saat tiket diselesaikan (Resolved).
     */
    public function markResolutionMet(int $ticketId, string $resolvedAtStr): void
    {
        if (!$this->db->tableExists('ticket_sla_tracking')) {
            return;
        }

        $ticket   = $this->db->table('tickets')->where('id', $ticketId)->get()->getRowArray();
        $tracking = $this->db->table('ticket_sla_tracking')->where('ticket_id', $ticketId)->get()->getRowArray();
        if ($ticket === null || $tracking === null) {
            return;
        }

        $tz         = $this->getTimezone();
        $resolvedAt = $this->parseDateTime($resolvedAtStr, $tz);
        $target     = (int) ($tracking['resolution_target_mins'] ?? 960);
        $elapsed    = $this->computeResolutionElapsedMinutes($ticket, $tracking, $resolvedAt);
        $rem        = $target - $elapsed;

        $this->db->table('ticket_sla_tracking')->where('ticket_id', $ticketId)->update([
            'resolution_elapsed_mins'   => $elapsed,
            'resolution_remaining_mins' => $rem,
            'resolution_met_at'         => $resolvedAt->format('Y-m-d H:i:s'),
            'resolution_status'         => $rem >= 0 ? 'met' : 'breached',
            'paused_at'                 => null,
            'updated_at'                => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Melanjutkan sisa Resolution SLA saat tiket di-Reopen (tidak mereset target ke penuh).
     */
    public function reopenResolution(int $ticketId, string $reopenedAtStr): void
    {
        if (!$this->db->tableExists('ticket_sla_tracking')) {
            return;
        }

        $ticket   = $this->db->table('tickets')->where('id', $ticketId)->get()->getRowArray();
        $tracking = $this->db->table('ticket_sla_tracking')->where('ticket_id', $ticketId)->get()->getRowArray();
        if ($ticket === null || $tracking === null) {
            return;
        }

        $tz         = $this->getTimezone();
        $reopenedAt = $this->parseDateTime($reopenedAtStr, $tz);

        // Waktu antara Resolved hingga Reopened dianggap jeda non-aktif sehingga tidak memakan sisa SLA
        if (!empty($ticket['resolved_at']) && $this->db->tableExists('ticket_sla_pauses')) {
            $resDt      = $this->parseDateTime((string) $ticket['resolved_at'], $tz);
            $pausedMins = max(0, (int) floor(($reopenedAt->getTimestamp() - $resDt->getTimestamp()) / 60));
            $this->db->table('ticket_sla_pauses')->insert([
                'ticket_id'      => $ticketId,
                'paused_at'      => $resDt->format('Y-m-d H:i:s'),
                'resumed_at'     => $reopenedAt->format('Y-m-d H:i:s'),
                'paused_minutes' => $pausedMins,
                'reason'         => 'Jeda menunggu konfirmasi sebelum Reopen',
                'created_at'     => $reopenedAt->format('Y-m-d H:i:s'),
            ]);
        }

        $elapsed     = (int) ($tracking['resolution_elapsed_mins'] ?? 0);
        $target      = (int) ($tracking['resolution_target_mins'] ?? 960);
        $rem         = $target - $elapsed;
        $newDeadline = $this->addBusinessMinutes($reopenedAt, max(0, $rem));
        $status      = $this->evaluateStatus($rem, $target, (int) ($tracking['at_risk_threshold_pct'] ?? 25), false);

        $this->db->table('ticket_sla_tracking')->where('ticket_id', $ticketId)->update([
            'resolution_remaining_mins' => $rem,
            'resolution_deadline_at'    => $newDeadline->format('Y-m-d H:i:s'),
            'resolution_met_at'         => null,
            'resolution_status'         => $status,
            'paused_at'                 => null,
            'updated_at'                => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Menjeda Resolution SLA saat tiket masuk status Pending dan mencatat interval pause.
     */
    public function pauseResolution(int $ticketId, string $pausedAtStr, string $reason): void
    {
        if (!$this->db->tableExists('ticket_sla_tracking')) {
            return;
        }

        $ticket   = $this->db->table('tickets')->where('id', $ticketId)->get()->getRowArray();
        $tracking = $this->db->table('ticket_sla_tracking')->where('ticket_id', $ticketId)->get()->getRowArray();
        if ($ticket === null || $tracking === null) {
            return;
        }

        $tz       = $this->getTimezone();
        $pausedAt = $this->parseDateTime($pausedAtStr, $tz);
        $nowStr   = $pausedAt->format('Y-m-d H:i:s');

        $elapsed = $this->computeResolutionElapsedMinutes($ticket, $tracking, $pausedAt);
        $target  = (int) ($tracking['resolution_target_mins'] ?? 960);
        $rem     = $target - $elapsed;

        if ($this->db->tableExists('ticket_sla_pauses')) {
            $this->db->table('ticket_sla_pauses')->insert([
                'ticket_id'      => $ticketId,
                'paused_at'      => $nowStr,
                'resumed_at'     => null,
                'paused_minutes' => 0,
                'reason'         => $reason,
                'created_at'     => $nowStr,
            ]);
        }

        $this->db->table('ticket_sla_tracking')->where('ticket_id', $ticketId)->update([
            'resolution_elapsed_mins'   => $elapsed,
            'resolution_remaining_mins' => $rem,
            'paused_at'                 => $nowStr,
            'updated_at'                => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Melanjutkan Resolution SLA setelah keluar dari Pending dan menghitung ulang deadline dengan sisa waktu.
     */
    public function resumeResolution(int $ticketId, string $resumedAtStr): void
    {
        if (!$this->db->tableExists('ticket_sla_tracking')) {
            return;
        }

        $tracking = $this->db->table('ticket_sla_tracking')->where('ticket_id', $ticketId)->get()->getRowArray();
        if ($tracking === null) {
            return;
        }

        $tz         = $this->getTimezone();
        $resumedAt  = $this->parseDateTime($resumedAtStr, $tz);
        $resumedStr = $resumedAt->format('Y-m-d H:i:s');

        if ($this->db->tableExists('ticket_sla_pauses')) {
            $openPause = $this->db->table('ticket_sla_pauses')
                ->where('ticket_id', $ticketId)
                ->where('resumed_at', null)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();

            if ($openPause !== null) {
                $pausedDt   = $this->parseDateTime((string) $openPause['paused_at'], $tz);
                $pausedMins = max(0, (int) floor(($resumedAt->getTimestamp() - $pausedDt->getTimestamp()) / 60));
                $this->db->table('ticket_sla_pauses')->where('id', (int) $openPause['id'])->update([
                    'resumed_at'     => $resumedStr,
                    'paused_minutes' => $pausedMins,
                ]);
            }
        }

        $elapsed     = (int) ($tracking['resolution_elapsed_mins'] ?? 0);
        $target      = (int) ($tracking['resolution_target_mins'] ?? 960);
        $rem         = $target - $elapsed;
        $newDeadline = $this->addBusinessMinutes($resumedAt, max(0, $rem));
        $status      = $this->evaluateStatus($rem, $target, (int) ($tracking['at_risk_threshold_pct'] ?? 25), false);

        $this->db->table('ticket_sla_tracking')->where('ticket_id', $ticketId)->update([
            'resolution_remaining_mins' => $rem,
            'resolution_deadline_at'    => $newDeadline->format('Y-m-d H:i:s'),
            'resolution_status'         => $status,
            'paused_at'                 => null,
            'updated_at'                => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Menghitung ulang deadline SLA saat prioritas berubah: target baru dikurangi elapsed aktif yang sudah terpakai.
     */
    public function recalculateOnPriorityChange(int $ticketId, string $newPriority, string $changedAtStr): void
    {
        if (!$this->db->tableExists('ticket_sla_tracking')) {
            return;
        }

        $ticket = $this->db->table('tickets')->where('id', $ticketId)->get()->getRowArray();
        if ($ticket === null) {
            return;
        }

        $tracking = $this->db->table('ticket_sla_tracking')->where('ticket_id', $ticketId)->get()->getRowArray();
        if ($tracking === null) {
            $this->initializeForTicket($ticketId, $newPriority, (string) $ticket['created_at']);
            return;
        }

        $policy    = $this->getPolicyByPriority($newPriority);
        $tz        = $this->getTimezone();
        $changedAt = $this->parseDateTime($changedAtStr, $tz);
        $createdAt = $this->parseDateTime((string) $ticket['created_at'], $tz);

        $newRespTarget = (int) ($policy['response_target_minutes'] ?? 120);
        $newResTarget  = (int) ($policy['resolution_target_mins'] ?? 960);
        $riskPct       = (int) ($policy['at_risk_threshold_pct'] ?? 25);

        $respMet = !empty($tracking['response_met_at']);
        if (!$respMet) {
            $respElapsed  = max(0, $this->calculateBusinessMinutesBetween($createdAt, $changedAt));
            $respRem      = $newRespTarget - $respElapsed;
            $respDeadline = $this->addBusinessMinutes($changedAt, max(0, $respRem));
            $respStatus   = $this->evaluateStatus($respRem, $newRespTarget, $riskPct, false);
        } else {
            $respElapsed  = (int) ($tracking['response_elapsed_minutes'] ?? 0);
            $respRem      = $newRespTarget - $respElapsed;
            $respDeadline = $this->parseDateTime((string) $tracking['response_deadline_at'], $tz);
            $respStatus   = $respRem >= 0 ? 'met' : 'breached';
        }

        $resMet   = !empty($tracking['resolution_met_at']) || in_array(strtolower((string) ($ticket['status'] ?? '')), ['resolved', 'closed'], true);
        $isPaused = strtolower((string) ($ticket['status'] ?? '')) === 'pending' || !empty($tracking['paused_at']);
        if (!$resMet) {
            $resElapsed = $this->computeResolutionElapsedMinutes($ticket, $tracking, $changedAt);
            $resRem     = $newResTarget - $resElapsed;
            if ($isPaused) {
                $resDeadline = !empty($tracking['resolution_deadline_at'])
                    ? $this->parseDateTime((string) $tracking['resolution_deadline_at'], $tz)
                    : $this->addBusinessMinutes($changedAt, max(0, $resRem));
            } else {
                $resDeadline = $this->addBusinessMinutes($changedAt, max(0, $resRem));
            }
            $resStatus = $this->evaluateStatus($resRem, $newResTarget, $riskPct, false);
        } else {
            $resElapsed  = (int) ($tracking['resolution_elapsed_mins'] ?? 0);
            $resRem      = $newResTarget - $resElapsed;
            $resDeadline = $this->parseDateTime((string) $tracking['resolution_deadline_at'], $tz);
            $resStatus   = $resRem >= 0 ? 'met' : 'breached';
        }

        $this->db->table('ticket_sla_tracking')->where('ticket_id', $ticketId)->update([
            'policy_id'                 => $policy['id'] ?? null,
            'response_target_minutes'   => $newRespTarget,
            'response_elapsed_minutes'  => $respElapsed,
            'response_remaining_mins'   => $respRem,
            'response_deadline_at'      => $respDeadline->format('Y-m-d H:i:s'),
            'response_status'           => $respStatus,
            'resolution_target_mins'    => $newResTarget,
            'resolution_elapsed_mins'   => $resElapsed,
            'resolution_remaining_mins' => $resRem,
            'resolution_deadline_at'    => $resDeadline->format('Y-m-d H:i:s'),
            'resolution_status'         => $resStatus,
            'at_risk_threshold_pct'     => $riskPct,
            'updated_at'                => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Menghitung dan mengembalikan status SLA terkini (terpisah Response & Resolution).
     *
     * @return array<string, mixed>|null
     */
    public function evaluateTicketSla(int $ticketId, ?DateTimeImmutable $asOf = null): ?array
    {
        if (!$this->db->tableExists('ticket_sla_tracking')) {
            return null;
        }

        $ticket   = $this->db->table('tickets')->where('id', $ticketId)->get()->getRowArray();
        $tracking = $this->db->table('ticket_sla_tracking')->where('ticket_id', $ticketId)->get()->getRowArray();
        if ($ticket === null || $tracking === null) {
            return null;
        }

        $tz        = $this->getTimezone();
        $now       = $asOf ?? new DateTimeImmutable('now', $tz);
        $createdAt = $this->parseDateTime((string) $ticket['created_at'], $tz);
        $status    = strtolower((string) ($ticket['status'] ?? 'open'));
        $riskPct   = (int) ($tracking['at_risk_threshold_pct'] ?? 25);

        $respTarget = (int) ($tracking['response_target_minutes'] ?? 120);
        if (!empty($tracking['response_met_at'])) {
            $respElapsed = (int) ($tracking['response_elapsed_minutes'] ?? 0);
            $respRem     = $respTarget - $respElapsed;
            $respStatus  = $respRem >= 0 ? 'met' : 'breached';
        } else {
            $respElapsed = max(0, $this->calculateBusinessMinutesBetween($createdAt, $now));
            $respRem     = $respTarget - $respElapsed;
            $respStatus  = $this->evaluateStatus($respRem, $respTarget, $riskPct, false);
        }

        $resTarget = (int) ($tracking['resolution_target_mins'] ?? 960);
        $isDone    = in_array($status, ['resolved', 'closed'], true);
        if ($isDone && !empty($tracking['resolution_met_at'])) {
            $resElapsed = (int) ($tracking['resolution_elapsed_mins'] ?? 0);
            $resRem     = $resTarget - $resElapsed;
            $resStatus  = $resRem >= 0 ? 'met' : 'breached';
        } else {
            $resElapsed = $this->computeResolutionElapsedMinutes($ticket, $tracking, $now);
            $resRem     = $resTarget - $resElapsed;
            $resStatus  = $this->evaluateStatus($resRem, $resTarget, $riskPct, $isDone);
        }

        return [
            'response_target_minutes'   => $respTarget,
            'response_elapsed_minutes'  => $respElapsed,
            'response_remaining_mins'   => $respRem,
            'response_deadline_at'      => $tracking['response_deadline_at'] ?? null,
            'response_met_at'           => $tracking['response_met_at'] ?? null,
            'response_status'           => $respStatus,
            'resolution_target_mins'    => $resTarget,
            'resolution_elapsed_mins'   => $resElapsed,
            'resolution_remaining_mins' => $resRem,
            'resolution_deadline_at'    => $tracking['resolution_deadline_at'] ?? null,
            'resolution_met_at'         => $tracking['resolution_met_at'] ?? null,
            'resolution_status'         => $resStatus,
            'is_paused'                 => $status === 'pending',
            'at_risk_threshold_pct'     => $riskPct,
        ];
    }

    public function addBusinessMinutes(DateTimeImmutable $start, int $minutes): DateTimeImmutable
    {
        if ($minutes <= 0) {
            return $start;
        }

        $tz        = $this->getTimezone();
        $current   = $start->setTimezone($tz);
        $remaining = $minutes;
        $safety    = 0;

        while ($remaining > 0 && $safety < 730) {
            $safety++;
            $window = $this->getDayWorkingWindow($current);
            if ($window === null) {
                $current = $current->modify('+1 day')->setTime(0, 0, 0);
                continue;
            }

            [$winStart, $winEnd, $brkStart, $brkEnd] = $window;

            if ($current < $winStart) {
                $current = $winStart;
            }

            if ($current >= $winEnd) {
                $current = $current->modify('+1 day')->setTime(0, 0, 0);
                continue;
            }

            if ($brkStart !== null && $brkEnd !== null && $current >= $brkStart && $current < $brkEnd) {
                $current = $brkEnd;
                continue;
            }

            $segmentEnd = $winEnd;
            if ($brkStart !== null && $current < $brkStart && $brkStart < $segmentEnd) {
                $segmentEnd = $brkStart;
            }

            $availableMins = (int) floor(($segmentEnd->getTimestamp() - $current->getTimestamp()) / 60);
            if ($availableMins <= 0) {
                $current = $current->modify('+1 minute');
                continue;
            }

            if ($remaining <= $availableMins) {
                return $current->modify('+' . $remaining . ' minutes');
            }

            $remaining -= $availableMins;
            $current = $segmentEnd;
        }

        return $current;
    }

    public function calculateBusinessMinutesBetween(DateTimeImmutable $start, DateTimeImmutable $end): int
    {
        $tz = $this->getTimezone();
        $a  = $start->setTimezone($tz);
        $b  = $end->setTimezone($tz);

        if ($b <= $a) {
            return 0;
        }

        $totalMins = 0;
        $cursor    = $a;
        $safety    = 0;

        while ($cursor < $b && $safety < 730) {
            $safety++;
            $window = $this->getDayWorkingWindow($cursor);
            if ($window === null) {
                $cursor = $cursor->modify('+1 day')->setTime(0, 0, 0);
                continue;
            }

            [$winStart, $winEnd, $brkStart, $brkEnd] = $window;
            $dayNext = $cursor->modify('+1 day')->setTime(0, 0, 0);
            $segEnd  = $b < $dayNext ? $b : $dayNext;

            $totalMins += $this->overlapMinutes($cursor, $segEnd, $winStart, $winEnd, $brkStart, $brkEnd);
            $cursor = $dayNext;
        }

        return $totalMins;
    }

    /**
     * @param array<string, mixed> $ticket
     * @param array<string, mixed> $tracking
     */
    private function computeResolutionElapsedMinutes(array $ticket, array $tracking, DateTimeImmutable $asOf): int
    {
        $tz           = $this->getTimezone();
        $createdAt    = $this->parseDateTime((string) $ticket['created_at'], $tz);
        $effectiveEnd = $asOf;

        if (!empty($tracking['paused_at'])) {
            $pausedDt = $this->parseDateTime((string) $tracking['paused_at'], $tz);
            if ($pausedDt < $effectiveEnd) {
                $effectiveEnd = $pausedDt;
            }
        }

        $grossBusinessMins  = max(0, $this->calculateBusinessMinutesBetween($createdAt, $effectiveEnd));
        $pausedBusinessMins = 0;

        if ($this->db->tableExists('ticket_sla_pauses')) {
            $pauses = $this->db->table('ticket_sla_pauses')
                ->where('ticket_id', (int) $ticket['id'])
                ->where('resumed_at IS NOT NULL', null, false)
                ->get()
                ->getResultArray();

            foreach ($pauses as $p) {
                $pStart = $this->parseDateTime((string) $p['paused_at'], $tz);
                $pEnd   = $this->parseDateTime((string) $p['resumed_at'], $tz);
                if ($pEnd > $effectiveEnd) {
                    $pEnd = $effectiveEnd;
                }
                if ($pEnd > $pStart) {
                    $pausedBusinessMins += $this->calculateBusinessMinutesBetween($pStart, $pEnd);
                }
            }
        }

        return max(0, $grossBusinessMins - $pausedBusinessMins);
    }

    private function overlapMinutes(
        DateTimeImmutable $a,
        DateTimeImmutable $b,
        DateTimeImmutable $winStart,
        DateTimeImmutable $winEnd,
        ?DateTimeImmutable $brkStart,
        ?DateTimeImmutable $brkEnd
    ): int {
        $start = $a > $winStart ? $a : $winStart;
        $end   = $b < $winEnd ? $b : $winEnd;
        if ($end <= $start) {
            return 0;
        }

        $mins = (int) floor(($end->getTimestamp() - $start->getTimestamp()) / 60);

        if ($brkStart !== null && $brkEnd !== null && $brkEnd > $brkStart) {
            $bStart = $start > $brkStart ? $start : $brkStart;
            $bEnd   = $end < $brkEnd ? $end : $brkEnd;
            if ($bEnd > $bStart) {
                $mins -= (int) floor(($bEnd->getTimestamp() - $bStart->getTimestamp()) / 60);
            }
        }

        return max(0, $mins);
    }

    /**
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable, 2: ?DateTimeImmutable, 3: ?DateTimeImmutable}|null
     */
    private function getDayWorkingWindow(DateTimeImmutable $dt): ?array
    {
        $dateStr = $dt->format('Y-m-d');
        if ($this->db->tableExists('business_holidays')) {
            $holiday = $this->db->table('business_holidays')
                ->where('scope', 'global')
                ->where('holiday_date', $dateStr)
                ->get()
                ->getRowArray();
            if ($holiday !== null) {
                return null;
            }
        }

        $dow = (int) $dt->format('N');
        if ($this->db->tableExists('business_hours')) {
            $bh = $this->db->table('business_hours')
                ->where('scope', 'global')
                ->where('day_of_week', $dow)
                ->get()
                ->getRowArray();
            if ($bh !== null) {
                if ((int) ($bh['is_working'] ?? 0) !== 1) {
                    return null;
                }
                $winStart = $this->atTime($dt, (string) ($bh['start_time'] ?? '08:00:00'));
                $winEnd   = $this->atTime($dt, (string) ($bh['end_time'] ?? '17:00:00'));
                $brkStart = !empty($bh['break_start']) ? $this->atTime($dt, (string) ($bh['break_start'])) : null;
                $brkEnd   = !empty($bh['break_end']) ? $this->atTime($dt, (string) ($bh['break_end'])) : null;

                return [$winStart, $winEnd, $brkStart, $brkEnd];
            }
        }

        if ($dow > 5) {
            return null;
        }

        return [
            $this->atTime($dt, '08:00:00'),
            $this->atTime($dt, '17:00:00'),
            $this->atTime($dt, '12:00:00'),
            $this->atTime($dt, '13:00:00'),
        ];
    }

    private function atTime(DateTimeImmutable $day, string $hms): DateTimeImmutable
    {
        $parts = explode(':', $hms);
        $h     = (int) ($parts[0] ?? 8);
        $m     = (int) ($parts[1] ?? 0);
        $s     = (int) ($parts[2] ?? 0);

        return $day->setTime($h, $m, $s);
    }

    private function evaluateStatus(int $remainingMins, int $targetMins, int $riskPct, bool $isMet): string
    {
        if ($isMet) {
            return $remainingMins >= 0 ? 'met' : 'breached';
        }

        if ($remainingMins < 0) {
            return 'breached';
        }

        if ($targetMins > 0) {
            $thresholdMins = (int) ceil(($targetMins * max(1, $riskPct)) / 100);
            if ($remainingMins <= $thresholdMins) {
                return 'at_risk';
            }
        }

        return 'on_track';
    }

    /**
     * @return array<string, mixed>
     */
    private function getPolicyByPriority(string $priority): array
    {
        $prio = strtolower(trim($priority));
        if ($this->db->tableExists('sla_policies')) {
            $row = $this->db->table('sla_policies')->where('priority', $prio)->get()->getRowArray();
            if ($row !== null) {
                return $row;
            }
        }

        return match ($prio) {
            'critical' => ['id' => null, 'name' => 'SLA Critical', 'response_target_minutes' => 30, 'resolution_target_mins' => 240, 'at_risk_threshold_pct' => 25],
            'high'     => ['id' => null, 'name' => 'SLA High', 'response_target_minutes' => 60, 'resolution_target_mins' => 480, 'at_risk_threshold_pct' => 25],
            'low'      => ['id' => null, 'name' => 'SLA Low', 'response_target_minutes' => 240, 'resolution_target_mins' => 1440, 'at_risk_threshold_pct' => 25],
            default    => ['id' => null, 'name' => 'SLA Medium', 'response_target_minutes' => 120, 'resolution_target_mins' => 960, 'at_risk_threshold_pct' => 25],
        };
    }

    private function getTimezone(): DateTimeZone
    {
        if ($this->db->tableExists('business_hours')) {
            $row = $this->db->table('business_hours')->select('timezone')->where('timezone IS NOT NULL', null, false)->get()->getRowArray();
            if ($row !== null && !empty($row['timezone'])) {
                try {
                    return new DateTimeZone((string) $row['timezone']);
                } catch (\Throwable) {
                }
            }
        }

        return new DateTimeZone('Asia/Jakarta');
    }

    private function parseDateTime(string $value, DateTimeZone $tz): DateTimeImmutable
    {
        try {
            return (new DateTimeImmutable($value, $tz))->setTimezone($tz);
        } catch (\Throwable) {
            return new DateTimeImmutable('now', $tz);
        }
    }
}
