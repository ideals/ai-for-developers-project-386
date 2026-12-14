<?php

declare(strict_types=1);

namespace App\Tests\Smoke;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Проходит весь путь через nginx и реальную БД: миграции должны быть применены в окружении dev.
 * Каждый запуск создаёт тип с новым кодом, поэтому повторные запуски не конфликтуют.
 */
#[Group('smoke')]
final class MeetingTypeTest extends TestCase
{
    public function testCreatedMeetingTypeIsAvailableByCode(): void
    {
        $meetingType = [
            'code' => 'smoke-'.bin2hex(random_bytes(4)),
            'name' => 'Смоук-тест',
            'description' => null,
            'durationMinutes' => 30,
        ];

        [$createStatus] = $this->request('POST', '/api/owner/meeting-types', $meetingType);
        [$showStatus, $shown] = $this->request('GET', '/api/meeting-types/'.$meetingType['code']);

        self::assertSame(201, $createStatus);
        self::assertSame(200, $showStatus);
        self::assertSame($meetingType, $shown);
    }

    /**
     * @param array<string, mixed>|null $payload
     *
     * @return array{int, mixed}
     */
    private function request(string $method, string $path, ?array $payload = null): array
    {
        $baseUrl = rtrim($_SERVER['SMOKE_BASE_URL'] ?? 'http://nginx', '/');
        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'timeout' => 10,
                'ignore_errors' => true,
                'header' => "Host: localhost\r\nContent-Type: application/json\r\nAccept: application/json\r\n",
                'content' => null === $payload ? '' : json_encode($payload, JSON_THROW_ON_ERROR),
            ],
        ]);

        $body = @file_get_contents($baseUrl.$path, false, $context);
        if (false === $body) {
            self::fail(sprintf('Приложение недоступно по адресу %s%s. Запущены ли контейнеры?', $baseUrl, $path));
        }

        $status = preg_match('{^HTTP/\S+ (\d{3})}', $http_response_header[0] ?? '', $matches) ? (int) $matches[1] : 0;

        return [$status, json_decode($body, true)];
    }
}
