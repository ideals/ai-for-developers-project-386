<?php

declare(strict_types=1);

namespace App\Tests\Smoke;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Проверяет по HTTP уже запущенное приложение, а не ядро Symfony внутри теста.
 * Адрес задаётся переменной SMOKE_BASE_URL: из контейнера `backend` это http://nginx,
 * с хоста — http://localhost:8080.
 */
#[Group('smoke')]
final class DeploymentTest extends TestCase
{
    public function testApiRespondsWithJson(): void
    {
        [$status, $headers, $body] = $this->get('/api/test');

        self::assertSame(200, $status);
        self::assertStringContainsString('application/json', $headers['content-type'] ?? '');
        self::assertSame(['test' => 1], json_decode($body, true, flags: JSON_THROW_ON_ERROR));
    }

    public function testMeetingTypesAreListed(): void
    {
        [$status, $headers, $body] = $this->get('/api/meeting-types');

        self::assertSame(200, $status);
        self::assertStringContainsString('application/json', $headers['content-type'] ?? '');

        $meetingTypes = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($meetingTypes);
        self::assertNotEmpty($meetingTypes);
        foreach ($meetingTypes as $meetingType) {
            self::assertSame(['code', 'title', 'description', 'durationMinutes'], array_keys($meetingType));
            self::assertIsInt($meetingType['durationMinutes']);
        }
    }

    public function testFrontendServesApplicationShell(): void
    {
        [$status, , $body] = $this->get('/');

        self::assertSame(200, $status);
        self::assertStringContainsString('<div id="root">', $body);
    }

    /**
     * @return array{int, array<string, string>, string}
     */
    private function get(string $path): array
    {
        $baseUrl = rtrim($_SERVER['SMOKE_BASE_URL'] ?? 'http://nginx', '/');
        // Vite отвечает 403 на запросы с неизвестным Host (например, «nginx» внутри сети Docker).
        $context = stream_context_create([
            'http' => ['timeout' => 10, 'ignore_errors' => true, 'header' => "Host: localhost\r\n"],
        ]);

        $body = @file_get_contents($baseUrl.$path, false, $context);
        if (false === $body) {
            self::fail(sprintf('Приложение недоступно по адресу %s%s. Запущены ли контейнеры?', $baseUrl, $path));
        }

        $responseHeaders = $http_response_header ?? [];
        $status = preg_match('{^HTTP/\S+ (\d{3})}', $responseHeaders[0] ?? '', $matches) ? (int) $matches[1] : 0;

        $headers = [];
        foreach (array_slice($responseHeaders, 1) as $line) {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $headers[strtolower($name)] = trim($value);
            }
        }

        return [$status, $headers, $body];
    }
}
