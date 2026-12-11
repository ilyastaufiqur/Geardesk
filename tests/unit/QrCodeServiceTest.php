<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\QrCodeService;
use CodeIgniter\Test\CIUnitTestCase;

final class QrCodeServiceTest extends CIUnitTestCase
{
    public function testSanitizeIntendedUrlAllowsInternalPathAndBlocksOpenRedirect(): void
    {
        $service = new QrCodeService();

        $this->assertSame('/scan/AST-IT-00001', $service->sanitizeIntendedUrl('/scan/AST-IT-00001'));
        $this->assertSame('/scan?code=AST-1', $service->sanitizeIntendedUrl('/scan?code=AST-1'));
        $this->assertNull($service->sanitizeIntendedUrl('https://evil.example.com/phish'));
        $this->assertNull($service->sanitizeIntendedUrl('//evil.example.com/scan/AST-1'));
        $this->assertNull($service->sanitizeIntendedUrl('javascript:alert(1)'));
    }

    public function testBuildScanUrlContainsAssetCodeWithoutSensitiveFields(): void
    {
        $service = new QrCodeService();
        $url     = $service->buildScanUrl('ast-it-00001');

        $this->assertStringEndsWith('/scan/AST-IT-00001', $url);
        $this->assertStringNotContainsString('serial', strtolower($url));
    }

    public function testGenerateQrSvgProducesValidIso18004SvgMarkup(): void
    {
        $service = new QrCodeService();
        $payload = 'https://helpdesk.perusahaan.com/scan/AST-IT-00001';
        $svg     = $service->generateQrSvg($payload, 220);

        $this->assertStringStartsWith('<svg ', $svg);
        $this->assertStringContainsString('viewBox="0 0 220 220"', $svg);
        $this->assertStringContainsString('<rect ', $svg);
        $this->assertStringEndsWith('</svg>', $svg);
    }
}
