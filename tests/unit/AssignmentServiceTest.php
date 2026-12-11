<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Seeds\DatabaseSeeder;
use App\Services\AssignmentService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;

final class AssignmentServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testSelfAssignPreventsDoubleClaim(): void
    {
        $db = Database::connect();

        $techRole = $db->table('roles')->where('slug', 'technician')->get()->getRowArray();
        $techRoleId = $techRole !== null ? (int) $techRole['id'] : 2;

        $db->table('users')->insert([
            'email'         => 'tech1_test@geardesk.local',
            'name'          => 'Teknisi Satu',
            'role_id'       => $techRoleId,
            'password_hash' => password_hash('Secret@123', PASSWORD_DEFAULT),
            'is_active'     => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        $tech1Id = (int) $db->insertID();

        $db->table('users')->insert([
            'email'         => 'tech2_test@geardesk.local',
            'name'          => 'Teknisi Dua',
            'role_id'       => $techRoleId,
            'password_hash' => password_hash('Secret@123', PASSWORD_DEFAULT),
            'is_active'     => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        $tech2Id = (int) $db->insertID();

        $cat = $db->table('ticket_categories')->get()->getRowArray();
        $catId = $cat !== null ? (int) $cat['id'] : 1;

        $db->table('tickets')->insert([
            'ticket_number' => 'TKT-TEST-' . uniqid(),
            'requester_id'  => 1,
            'category_id'   => $catId,
            'subject'       => 'Uji Double Claim',
            'description'   => 'Menguji self-assign atomik oleh dua teknisi.',
            'priority'      => 'medium',
            'status'        => 'open',
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        $ticketId = (int) $db->insertID();

        $service = new AssignmentService($db);
        $first   = $service->selfAssign($ticketId, $tech1Id, 'technician');
        $second  = $service->selfAssign($ticketId, $tech2Id, 'technician');

        $this->assertTrue($first['ok']);
        $this->assertFalse($second['ok']);

        $ticket = $db->table('tickets')->where('id', $ticketId)->get()->getRowArray();
        $this->assertSame($tech1Id, (int) $ticket['current_assignee_id']);
        $this->assertSame('in_progress', $ticket['status']);
    }

    public function testTransferRequiresReason(): void
    {
        $service = new AssignmentService();
        $res     = $service->transfer(1, 1, 'admin', 2, '   ');

        $this->assertFalse($res['ok']);
    }
}
