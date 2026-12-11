<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\AuditLogService;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class SlaController extends BaseController
{
    public function index(): string
    {
        $db     = Database::connect();
        $userId = (int) (session()->get('user_id') ?? 0);

        $policies      = $db->tableExists('sla_policies') ? $db->table('sla_policies')->orderBy('id', 'ASC')->get()->getResultArray() : [];
        $businessHours = $db->tableExists('business_hours') ? $db->table('business_hours')->where('scope', 'global')->orderBy('day_of_week', 'ASC')->get()->getResultArray() : [];
        $holidays      = $db->tableExists('business_holidays') ? $db->table('business_holidays')->where('scope', 'global')->orderBy('holiday_date', 'ASC')->get()->getResultArray() : [];

        $unreadNotifications = 0;
        if ($db->tableExists('notifications') && $userId > 0) {
            $unreadNotifications = (int) $db->table('notifications')
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->countAllResults();
        }

        return view('admin/sla/index', [
            'title'                        => 'Konfigurasi SLA & Kalender Kerja — GearDesk IT',
            'page_heading'                 => 'Kebijakan SLA & Kalender Kerja Efektif',
            'policies'                     => $policies,
            'businessHours'                => $businessHours,
            'holidays'                     => $holidays,
            'unread_notifications_count' => $unreadNotifications,
        ]);
    }

    public function updatePolicy(int $id): RedirectResponse
    {
        if (!$this->validate([
            'response_target_minutes' => 'required|integer|greater_than_equal_to[5]',
            'resolution_target_mins'  => 'required|integer|greater_than_equal_to[15]',
            'at_risk_threshold_pct'   => 'required|integer|greater_than_equal_to[5]|less_than_equal_to[90]',
        ])) {
            return redirect()->to(site_url('admin/sla'))->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db     = Database::connect();
        $policy = $db->table('sla_policies')->where('id', $id)->get()->getRowArray();
        if ($policy === null) {
            return redirect()->to(site_url('admin/sla'))->with('error', 'Kebijakan SLA tidak ditemukan.');
        }

        $respMins = (int) $this->request->getPost('response_target_minutes');
        $resMins  = (int) $this->request->getPost('resolution_target_mins');
        $riskPct  = (int) $this->request->getPost('at_risk_threshold_pct');
        $actorId  = session()->get('user_id') !== null ? (int) session()->get('user_id') : null;

        $db->transStart();
        $db->table('sla_policies')->where('id', $id)->update([
            'response_target_minutes' => $respMins,
            'resolution_target_mins'  => $resMins,
            'at_risk_threshold_pct'   => $riskPct,
            'updated_at'              => date('Y-m-d H:i:s'),
        ]);

        (new AuditLogService($db))->record(
            $actorId,
            'sla.policy_updated',
            'sla_policies',
            (string) $id,
            [
                'priority'                => $policy['priority'],
                'response_target_minutes' => (int) $policy['response_target_minutes'],
                'resolution_target_mins'  => (int) $policy['resolution_target_mins'],
                'at_risk_threshold_pct'   => (int) $policy['at_risk_threshold_pct'],
            ],
            [
                'priority'                => $policy['priority'],
                'response_target_minutes' => $respMins,
                'resolution_target_mins'  => $resMins,
                'at_risk_threshold_pct'   => $riskPct,
            ],
            'Pembaruan target kebijakan SLA oleh Admin (berlaku untuk tiket baru)'
        );
        $db->transComplete();

        return redirect()->to(site_url('admin/sla'))->with('success', 'Kebijakan SLA berhasil diperbarui (berlaku untuk tiket baru).');
    }

    public function updateBusinessHour(int $id): RedirectResponse
    {
        $db = Database::connect();
        $bh = $db->table('business_hours')->where('id', $id)->get()->getRowArray();
        if ($bh === null) {
            return redirect()->to(site_url('admin/sla'))->with('error', 'Jadwal jam kerja tidak ditemukan.');
        }

        $isWorking  = $this->request->getPost('is_working') === '1' ? 1 : 0;
        $startTime  = trim((string) ($this->request->getPost('start_time') ?? '08:00'));
        $endTime    = trim((string) ($this->request->getPost('end_time') ?? '17:00'));
        $breakStart = trim((string) ($this->request->getPost('break_start') ?? ''));
        $breakEnd   = trim((string) ($this->request->getPost('break_end') ?? ''));

        $normalizeTime = static function (string $t): ?string {
            if ($t === '') {
                return null;
            }
            if (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $t) !== 1) {
                return null;
            }
            return strlen($t) === 5 ? $t . ':00' : $t;
        };

        $normStart    = $normalizeTime($startTime) ?? '08:00:00';
        $normEnd      = $normalizeTime($endTime) ?? '17:00:00';
        $normBrkStart = $normalizeTime($breakStart);
        $normBrkEnd   = $normalizeTime($breakEnd);

        if ($isWorking === 1 && strtotime($normEnd) <= strtotime($normStart)) {
            return redirect()->to(site_url('admin/sla'))->with('error', 'Jam selesai kerja harus lebih besar dari jam mulai.');
        }

        $actorId = session()->get('user_id') !== null ? (int) session()->get('user_id') : null;
        $db->transStart();
        $db->table('business_hours')->where('id', $id)->update([
            'is_working'  => $isWorking,
            'start_time'  => $normStart,
            'end_time'    => $normEnd,
            'break_start' => $normBrkStart,
            'break_end'   => $normBrkEnd,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        (new AuditLogService($db))->record(
            $actorId,
            'sla.business_hour_updated',
            'business_hours',
            (string) $id,
            [
                'day_of_week' => (int) $bh['day_of_week'],
                'is_working'  => (int) $bh['is_working'],
                'start_time'  => $bh['start_time'],
                'end_time'    => $bh['end_time'],
                'break_start' => $bh['break_start'],
                'break_end'   => $bh['break_end'],
            ],
            [
                'day_of_week' => (int) $bh['day_of_week'],
                'is_working'  => $isWorking,
                'start_time'  => $normStart,
                'end_time'    => $normEnd,
                'break_start' => $normBrkStart,
                'break_end'   => $normBrkEnd,
            ],
            'Pembaruan jadwal jam kerja / istirahat SLA'
        );
        $db->transComplete();

        return redirect()->to(site_url('admin/sla'))->with('success', 'Jadwal jam kerja berhasil diperbarui.');
    }

    public function addHoliday(): RedirectResponse
    {
        if (!$this->validate([
            'holiday_date' => 'required|valid_date[Y-m-d]',
            'name'         => 'required|min_length[2]|max_length[150]',
        ])) {
            return redirect()->to(site_url('admin/sla'))->with('error', implode(' ', $this->validator->getErrors()));
        }

        $date = trim((string) $this->request->getPost('holiday_date'));
        $name = trim((string) $this->request->getPost('name'));

        $db     = Database::connect();
        $exists = $db->table('business_holidays')->where(['scope' => 'global', 'holiday_date' => $date])->get()->getRowArray();
        if ($exists !== null) {
            return redirect()->to(site_url('admin/sla'))->with('error', 'Tanggal hari libur tersebut sudah terdaftar.');
        }

        $now     = date('Y-m-d H:i:s');
        $actorId = session()->get('user_id') !== null ? (int) session()->get('user_id') : null;

        $db->transStart();
        $db->table('business_holidays')->insert([
            'scope'        => 'global',
            'holiday_date' => $date,
            'name'         => $name,
            'created_by'   => $actorId,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        $newId = (int) $db->insertID();

        (new AuditLogService($db))->record(
            $actorId,
            'sla.holiday_added',
            'business_holidays',
            (string) $newId,
            null,
            ['scope' => 'global', 'holiday_date' => $date, 'name' => $name],
            'Penambahan hari libur nasional ke kalender SLA'
        );
        $db->transComplete();

        return redirect()->to(site_url('admin/sla'))->with('success', 'Hari libur nasional berhasil ditambahkan.');
    }

    public function deleteHoliday(int $id): RedirectResponse
    {
        $db      = Database::connect();
        $holiday = $db->table('business_holidays')->where('id', $id)->get()->getRowArray();
        if ($holiday === null) {
            return redirect()->to(site_url('admin/sla'))->with('error', 'Hari libur tidak ditemukan.');
        }

        $actorId = session()->get('user_id') !== null ? (int) session()->get('user_id') : null;

        $db->transStart();
        $db->table('business_holidays')->where('id', $id)->delete();
        (new AuditLogService($db))->record(
            $actorId,
            'sla.holiday_deleted',
            'business_holidays',
            (string) $id,
            ['holiday_date' => $holiday['holiday_date'], 'name' => $holiday['name']],
            null,
            'Penghapusan hari libur dari kalender SLA'
        );
        $db->transComplete();

        return redirect()->to(site_url('admin/sla'))->with('success', 'Hari libur dihapus dari kalender.');
    }
}
