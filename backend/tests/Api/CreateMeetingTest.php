<?php

declare(strict_types=1);

namespace App\Tests\Api;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

final class CreateMeetingTest extends WebTestCase
{
    use ClockSensitiveTrait;

    /**
     * Гость записывается на свободный слот и получает данные встречи, email приводится к нижнему регистру.
     */
    public function testGuestBooksFreeSlot(): void
    {
        // 08:00 по Москве
        self::mockTime('2026-12-14 05:00:00 UTC');
        $client = self::createClient();
        $this->createMeetingType($client, 'half-hour', 30);

        $client->jsonRequest('POST', '/api/meeting-types/half-hour/meetings', [
            'start' => '2026-12-14T09:00:00+03:00',
            'name' => 'Анна Иванова',
            'email' => 'Anna@Example.com',
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame([
            'meetingType' => ['code' => 'half-hour', 'name' => 'Тип half-hour'],
            'start' => '2026-12-14T09:00:00+03:00',
            'end' => '2026-12-14T09:30:00+03:00',
            'name' => 'Анна Иванова',
            'email' => 'anna@example.com',
        ], json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * Занятый слот нельзя занять второй раз.
     */
    public function testRejectsSlotThatIsAlreadyBooked(): void
    {
        self::mockTime('2026-12-14 05:00:00 UTC');
        $client = self::createClient();
        $this->createMeetingType($client, 'half-hour', 30);
        $this->bookMeeting($client, 'half-hour', '2026-12-14T09:00:00+03:00');

        $this->bookMeeting($client, 'half-hour', '2026-12-14T09:00:00+03:00');

        self::assertResponseStatusCodeSame(409);
        self::assertSame(
            ['error' => 'slot_taken'],
            json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    /**
     * Встреча одного типа блокирует пересекающееся время для других типов, а соседнее время остаётся свободным.
     */
    public function testMeetingBlocksOverlappingSlotsOfOtherTypes(): void
    {
        self::mockTime('2026-12-14 05:00:00 UTC');
        $client = self::createClient();
        $this->createMeetingType($client, 'half-hour', 30);
        $this->createMeetingType($client, 'quarter-hour', 15);
        $this->bookMeeting($client, 'half-hour', '2026-12-14T09:00:00+03:00');
        self::assertResponseStatusCodeSame(201);

        $this->bookMeeting($client, 'quarter-hour', '2026-12-14T09:00:00+03:00');
        self::assertResponseStatusCodeSame(409);

        $this->bookMeeting($client, 'quarter-hour', '2026-12-14T09:15:00+03:00');
        self::assertResponseStatusCodeSame(409);

        $this->bookMeeting($client, 'quarter-hour', '2026-12-14T09:30:00+03:00');
        self::assertResponseStatusCodeSame(201);
    }

    /**
     * Время, которого нет среди слотов типа, нельзя занять: не из сетки, в прошлом, за окном записи или вне окна доступности.
     */
    #[DataProvider('unavailableStarts')]
    public function testRejectsStartThatIsNotAFreeSlot(string $start): void
    {
        // 12:00 по Москве
        self::mockTime('2026-12-14 09:00:00 UTC');
        $client = self::createClient();
        $this->createMeetingType($client, 'half-hour', 30);

        $this->bookMeeting($client, 'half-hour', $start);

        self::assertResponseStatusCodeSame(409);
        self::assertSame(
            ['error' => 'slot_taken'],
            json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unavailableStarts(): iterable
    {
        yield 'не из сетки слотов' => ['2026-12-14T13:10:00+03:00'];
        yield 'слот уже начался' => ['2026-12-14T12:00:00+03:00'];
        yield 'слот сегодня до окна доступности' => ['2026-12-14T08:30:00+03:00'];
        yield 'слот после окна доступности' => ['2026-12-15T18:00:00+03:00'];
        yield 'слот не помещается в окно доступности' => ['2026-12-15T17:45:00+03:00'];
        yield 'день за окном записи' => ['2026-12-28T09:00:00+03:00'];
    }

    /**
     * Некорректные данные формы отклоняются с ошибкой валидации по названию поля.
     *
     * @param array<string, mixed> $override
     */
    #[DataProvider('invalidFields')]
    public function testRejectsInvalidInput(string $field, array $override): void
    {
        self::mockTime('2026-12-14 05:00:00 UTC');
        $client = self::createClient();
        $this->createMeetingType($client, 'half-hour', 30);

        $client->jsonRequest('POST', '/api/meeting-types/half-hour/meetings', [
            'start' => '2026-12-14T09:00:00+03:00',
            'name' => 'Анна Иванова',
            'email' => 'anna@example.com',
            ...$override,
        ]);

        self::assertResponseStatusCodeSame(422);
        $violations = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['violations'];
        self::assertContains($field, array_column($violations, 'propertyPath'));
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function invalidFields(): iterable
    {
        yield 'пустое имя' => ['name', ['name' => '   ']];
        yield 'имя длиннее 100 символов' => ['name', ['name' => str_repeat('я', 101)]];
        yield 'email без формата' => ['email', ['email' => 'anna']];
        yield 'email длиннее 255 символов' => ['email', ['email' => str_repeat('a', 251).'@b.ru']];
        yield 'начало не в формате даты' => ['start', ['start' => 'завтра утром']];
    }

    /**
     * Для неизвестного кода типа встречи сервис отвечает 404.
     */
    public function testRespondsNotFoundForUnknownCode(): void
    {
        $client = self::createClient();

        $this->bookMeeting($client, 'unknown', '2026-12-14T09:00:00+03:00');

        self::assertResponseStatusCodeSame(404);
    }

    /**
     * Создаёт тип встречи через API владельца.
     */
    private function createMeetingType(KernelBrowser $client, string $code, int $durationMinutes): void
    {
        $client->jsonRequest('POST', '/api/owner/meeting-types', [
            'code' => $code,
            'name' => 'Тип '.$code,
            'description' => null,
            'durationMinutes' => $durationMinutes,
        ]);
        self::assertResponseStatusCodeSame(201);
    }

    /**
     * Отправляет запись гостя на слот и оставляет ответ в клиенте для проверок.
     */
    private function bookMeeting(KernelBrowser $client, string $code, string $start): void
    {
        $client->jsonRequest('POST', '/api/meeting-types/'.$code.'/meetings', [
            'start' => $start,
            'name' => 'Анна Иванова',
            'email' => 'anna@example.com',
        ]);
    }
}
