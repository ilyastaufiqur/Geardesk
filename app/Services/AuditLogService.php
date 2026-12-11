<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\ConnectionInterface;
use Config\Database;

class AuditLogService
{
    private ConnectionInterface $db;

    public function __construct(?ConnectionInterface $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Mencatat jejak audit penting tanpa menyimpan data sensitif (password, token, rahasia).
     *
     * @param array<string, mixed>|null $beforePayload
     * @param array<string, mixed>|null $afterPayload
     */
    public function record(
        ?int $actorUserId,
        string $action,
        string $entityType,
        string|int|null $entityId = null,
        ?array $beforePayload = null,
        ?array $afterPayload = null,
        ?string $reason = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        if (!$this->db->tableExists('activity_logs')) {
            return false;
        }

        $sanitizedBefore = $beforePayload !== null ? $this->sanitizePayload($beforePayload) : null;
        $sanitizedAfter  = $afterPayload !== null ? $this->sanitizePayload($afterPayload) : null;

        $resolvedIp = $ipAddress;
        $resolvedUa = $userAgent;
        if ($resolvedIp === null || $resolvedUa === null) {
            try {
                $request = service('request');
                if ($resolvedIp === null && method_exists($request, 'getIPAddress')) {
                    $resolvedIp = (string) $request->getIPAddress();
                }
                if ($resolvedUa === null && method_exists($request, 'getUserAgent')) {
                    $resolvedUa = substr((string) $request->getUserAgent()->getAgentString(), 0, 255);
                }
            } catch (\Throwable) {
                // Abaikan bila dijalankan di konteks CLI tanpa HTTP request
            }
        }

        $data = [
            'actor_user_id'  => $actorUserId,
            'action'         => substr(trim($action), 0, 80),
            'entity_type'    => substr(trim($entityType), 0, 80),
            'entity_id'      => $entityId !== null ? substr((string) $entityId, 0, 80) : null,
            'before_payload' => $sanitizedBefore !== null ? json_encode($sanitizedBefore, JSON_UNESCAPED_UNICODE) : null,
            'after_payload'  => $sanitizedAfter !== null ? json_encode($sanitizedAfter, JSON_UNESCAPED_UNICODE) : null,
            'reason'         => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
            'ip_address'     => $resolvedIp !== null ? substr($resolvedIp, 0, 45) : null,
            'user_agent'     => $resolvedUa !== null ? substr($resolvedUa, 0, 255) : null,
            'created_at'     => date('Y-m-d H:i:s'),
        ];

        return (bool) $this->db->table('activity_logs')->insert($data);
    }

    /**
     * Menghapus field sensitif sebelum payload audit serialisasi JSON.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function sanitizePayload(array $payload): array
    {
        $forbiddenKeys = [
            'password',
            'password_hash',
            'token',
            'csrf_token',
            'secret',
            'api_key',
            'session_id',
        ];

        $clean = [];
        foreach ($payload as $key => $value) {
            $lowerKey = strtolower((string) $key);
            if (in_array($lowerKey, $forbiddenKeys, true)) {
                continue;
            }
            if (is_array($value)) {
                $clean[$key] = $this->sanitizePayload($value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
