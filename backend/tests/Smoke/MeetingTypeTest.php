<?php

declare(strict_types=1);

namespace App\Tests\Smoke;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Проходит весь путь через nginx и реальную БД: миграции должны быть применены в окружении dev.
 * Каждый запуск создаёт тип с новым кодом, поэтому повторные запуски не конфликтуют.
 */
#[Group('smoke')]
final class MeetingTypeTest extends TestCase
{
    /**
     * Созданный тип встречи сразу доступен гостю по коду.
     */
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
     * Слоты созданного типа отдаются списком {start, end}, и все они начинаются в будущем.
     */
    public function testMeetingTypeSlotsAreInTheFuture(): void
    {
        $code = 'smoke-'.bin2hex(random_bytes(4));
        $this->request('POST', '/api/owner/meeting-types', [
            'code' => $code,
            'name' => 'Смоук-тест',
            'description' => null,
            'durationMinutes' => 30,
        ]);

        [$status, $slots] = $this->request('GET', '/api/meeting-types/'.$code.'/slots');

        self::assertSame(200, $status);
        self::assertNotEmpty($slots);
        foreach ($slots as $slot) {
            self::assertSame(['start', 'end'], array_keys($slot));
            self::assertGreaterThan(new DateTimeImmutable('now'), new DateTimeImmutable($slot['start']));
            self::assertGreaterThan(new DateTimeImmutable($slot['start']), new DateTimeImmutable($slot['end']));
        }
    }

    /**
     * Запись на слот занимает его: слот пропадает из списка, а повторная запись отвечает 409.
     * Берём последний слот окна записи, чтобы смоук-встречи не занимали ближайшее время владельца.
     */
    public function testBookedSlotIsNoLongerAvailable(): void
    {
        $code = 'smoke-'.bin2hex(random_bytes(4));
        $this->request('POST', '/api/owner/meeting-types', [
            'code' => $code,
            'name' => 'Смоук-тест',
            'description' => null,
            'durationMinutes' => 30,
        ]);
        [, $slots] = $this->request('GET', '/api/meeting-types/'.$code.'/slots');
        $slot = $slots[array_key_last($slots)];
        $guest = ['start' => $slot['start'], 'name' => 'Смоук Гость', 'email' => 'smoke@example.com'];

        [$firstStatus, $meeting] = $this->request('POST', '/api/meeting-types/'.$code.'/meetings', $guest);
        [, $slotsAfter] = $this->request('GET', '/api/meeting-types/'.$code.'/slots');
        [$secondStatus, $error] = $this->request('POST', '/api/meeting-types/'.$code.'/meetings', $guest);

        self::assertSame(201, $firstStatus);
        self::assertSame($slot['start'], $meeting['start']);
        self::assertNotContains($slot, $slotsAfter);
        self::assertSame(409, $secondStatus);
        self::assertSame(['error' => 'slot_taken'], $error);
    }

    /**
     * Отправляет HTTP-запрос к запущенному приложению и возвращает код ответа с разобранным JSON.
     *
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
