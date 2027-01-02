<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\WebAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Adressen des Feldtyps URL (B-254): nur http und https, sonst nie ein Link. */
class WebAddressTest extends TestCase
{
    #[DataProvider('allowed')]
    public function test_web_addresses_are_allowed(string $value): void
    {
        $this->assertNull(WebAddress::problem($value));
        $this->assertSame($value, WebAddress::href($value));
    }

    /** @return array<string, array{string}> */
    public static function allowed(): array
    {
        return [
            'https' => ['https://example.com'],
            'http mit Port' => ['http://intranet:8080/akten'],
            'Schema gross geschrieben' => ['HTTPS://example.com/'],
            'Umlaute' => ['https://münchen.example/straße?ort=zürich#übersicht'],
            'SharePoint' => ['https://firma.sharepoint.com/:f:/r/sites/P/Doc%20A?csf=1&web=1&e=abc'],
            'E-Mail-Adresse in der Abfrage' => ['https://example.com/suche?an=a@example.com'],
        ];
    }

    #[DataProvider('rejected')]
    public function test_everything_else_is_rejected_and_never_a_link(string $value, string $problem): void
    {
        $this->assertSame($problem, WebAddress::problem($value));
        $this->assertNull(WebAddress::href($value));
    }

    /** @return array<string, array{string, string}> */
    public static function rejected(): array
    {
        return [
            'javascript' => ['javascript:alert(1)', 'scheme'],
            'javascript mit Host' => ['javascript://example.com/%0aalert(1)', 'scheme'],
            'javascript mit Umbruch' => ["java\nscript:alert(1)", 'scheme'],
            'javascript mit führendem Leerzeichen' => [' javascript:alert(1)', 'scheme'],
            'data' => ['data:text/html,<script>alert(1)</script>', 'scheme'],
            'mailto' => ['mailto:a@example.com', 'scheme'],
            'ohne Schema' => ['www.example.com', 'scheme'],
            'file' => ['file:///srv/akten', 'local'],
            'UNC' => ['\\\\server\\freigabe', 'local'],
            'Laufwerk' => ['P:\\Projekte', 'local'],
            'Leerzeichen' => ['https://example.com/Freigegebene Dokumente', 'spaces'],
            'Umbruch am Ende' => ["https://example.com\n", 'spaces'],
            'unsichtbares Zeichen' => ["https://exam\u{200B}ple.com", 'spaces'],
            'ungültiges UTF-8' => ["https://example.com/\xFF", 'spaces'],
            'Benutzer und Passwort' => ['https://anna:geheim@example.com/', 'credentials'],
            'täuschender Name' => ['https://firma.example@fremd.example/', 'credentials'],
            'ohne Host' => ['https://', 'invalid'],
            'Anführungszeichen' => ['https://example.com/"onclick="alert(1)', 'invalid'],
        ];
    }
}
