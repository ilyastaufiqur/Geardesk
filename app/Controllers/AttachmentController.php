<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\TicketService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class AttachmentController extends BaseController
{
    public function view(int $attachmentId): ResponseInterface|RedirectResponse
    {
        $db     = Database::connect();
        $userId = (int) (session()->get('user_id') ?? 0);
        $role   = strtolower((string) (session()->get('user_role') ?? 'employee'));

        $attachment = $db->table('ticket_attachments AS ta')
            ->select('ta.*, t.requester_id, t.current_assignee_id')
            ->join('tickets AS t', 't.id = ta.ticket_id', 'inner')
            ->where('ta.id', $attachmentId)
            ->get()
            ->getRowArray();

        if ($attachment === null) {
            return redirect()->to(site_url('tickets'))->with('error', 'Lampiran tidak ditemukan.');
        }

        $ticketService = new TicketService($db);
        if (!$ticketService->canViewTicket($attachment, $userId, $role)) {
            return redirect()->to(site_url('tickets'))->with('error', 'Anda tidak memiliki hak akses terhadap lampiran ini.');
        }

        $storedName = basename((string) $attachment['stored_name']);
        $filePath   = rtrim(WRITEPATH, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'uploads'
            . DIRECTORY_SEPARATOR . 'tickets'
            . DIRECTORY_SEPARATOR . $storedName;

        if (!is_file($filePath)) {
            return redirect()->to(site_url('tickets/' . (int) $attachment['ticket_id']))->with('error', 'Berkas lampiran tidak ditemukan di server.');
        }

        $mime     = (string) ($attachment['mime_type'] ?? 'application/octet-stream');
        $download = $this->request->getGet('download') === '1';
        $disp     = $download ? 'attachment' : 'inline';
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($attachment['original_name'] ?? $storedName)) ?? $storedName;

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', $disp . '; filename="' . $safeName . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($filePath));
    }
}
