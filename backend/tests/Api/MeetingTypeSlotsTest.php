<?php

declare(strict_types=1);

namespace App\Tests\Api;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

final class MeetingTypeSlotsTest extends WebTestCase
{
    use ClockSensitiveTrait;

    /**
     * Утром в первый день окна записи гость видит все слоты на 14 дней вперёд, включая сегодня.
     */
    public function testListsSlotsForTheWholeBookingWindow(): void
    {
        // 08:00 по Москве
        self::mockTime('2026-12-14 05:00:00 UTC');
        $client = self::createClient();
        $this->createMeetingType($client, 'half-hour', 30);

        $slots = $this->fetchSlots($client, 'half-hour');

        // 14 дней по 18 слотов: окно 09:00–18:00, шаг 30 минут
        self::assertCount(252, $slots);
        self::assertSame(['start' => '2026-12-14T09:00:00+03:00', 'end' => '2026-12-14T09:30:00+03:00'], $slots[0]);
        self::assertSame(['start' => '2026-12-14T17:30:00+03:00', 'end' => '2026-12-14T18:00:00+03:00'], $slots[17]);
        self::assertSame(['start' => '2026-12-15T09:00:00+03:00', 'end' => '2026-12-15T09:30:00+03:00'], $slots[18]);
        self::assertSame(['start' => '2026-12-27T17:30:00+03:00', 'end' => '2026-12-27T18:00:00+03:00'], $slots[251]);
    }

    /**
     * Для типа на 15 минут слоты идут с шагом 15 минут, последний слот заканчивается ровно в конце окна доступности.
     */
    public function testFifteenMinuteMeetingTypeUsesFifteenMinuteStep(): void
    {
        self::mockTime('2026-12-14 05:00:00 UTC');
        $client = self::createClient();
        $this->createMeetingType($client, 'quarter-hour', 15);

        $slots = $this->fetchSlots($client, 'quarter-hour');

        // 14 дней по 36 слотов
        self::assertCount(504, $slots);
        self::assertSame(['start' => '2026-12-14T09:00:00+03:00', 'end' => '2026-12-14T09:15:00+03:00'], $slots[0]);
        self::assertSame(['start' => '2026-12-14T09:15:00+03:00', 'end' => '2026-12-14T09:30:00+03:00'], $slots[1]);
        self::assertSame(['start' => '2026-12-14T17:45:00+03:00', 'end' => '2026-12-14T18:00:00+03:00'], $slots[35]);
    }

    /**
     * Сегодня гость не видит слоты, которые уже начались. Слот, начинающийся ровно сейчас, тоже считается начавшимся.
     */
    public function testHidesSlotsThatHaveAlreadyStartedToday(): void
    {
        // 12:00 по Москве
        self::mockTime('2026-12-14 09:00:00 UTC');
        $client = self::createClient();
        $this->createMeetingType($client, 'half-hour', 30);

        $slots = $this->fetchSlots($client, 'half-hour');

        // сегодня осталось 12:30–18:00 (11 слотов), остальные 13 дней по 18 слотов
        self::assertCount(11 + 13 * 18, $slots);
        self::assertSame(['start' => '2026-12-14T12:30:00+03:00', 'end' => '2026-12-14T13:00:00+03:00'], $slots[0]);
        self::assertSame(['start' => '2026-12-15T09:00:00+03:00', 'end' => '2026-12-15T09:30:00+03:00'], $slots[11]);
    }

    /**
     * Вечером, после конца окна доступности, сегодня слотов нет, а окно записи всё равно заканчивается через 13 дней.
     */
    public function testHasNoSlotsTodayAfterAvailabilityWindowEnds(): void
    {
        // 19:00 по Москве
        self::mockTime('2026-12-14 16:00:00 UTC');
        $client = self::createClient();
        $this->createMeetingType($client, 'half-hour', 30);

        $slots = $this->fetchSlots($client, 'half-hour');

        self::assertCount(13 * 18, $slots);
        self::assertSame(['start' => '2026-12-15T09:00:00+03:00', 'end' => '2026-12-15T09:30:00+03:00'], $slots[0]);
        self::assertSame(['start' => '2026-12-27T17:30:00+03:00', 'end' => '2026-12-27T18:00:00+03:00'], $slots[233]);
    }

    /**
     * Дни окна записи считаются в часовом поясе владельца: в 22:00 UTC в Москве уже следующий день.
     */
    public function testCountsDaysInOwnerTimezone(): void
    {
        // 01:00 15 декабря по Москве
        self::mockTime('2026-12-14 22:00:00 UTC');
        $client = self::createClient();
        $this->createMeetingType($client, 'half-hour', 30);

        $slots = $this->fetchSlots($client, 'half-hour');

        self::assertCount(252, $slots);
        self::assertSame(['start' => '2026-12-15T09:00:00+03:00', 'end' => '2026-12-15T09:30:00+03:00'], $slots[0]);
        self::assertSame(['start' => '2026-12-28T17:30:00+03:00', 'end' => '2026-12-28T18:00:00+03:00'], $slots[251]);
    }

    /**
     * Для неизвестного кода типа встречи сервис отвечает 404.
     */
    public function testRespondsNotFoundForUnknownCode(): void
    {
        $client = self::createClient();

        $client->jsonRequest('GET', '/api/meeting-types/unknown/slots');

        self::assertResponseStatusCodeSame(404);
    }

    /**
     * Занятое время исчезает из слотов всех типов, если оно пересекается со встречей, а соседние слоты остаются.
     */
    public function testExcludesSlotsOverlappingBookedMeetings(): void
    {
        self::mockTime('2026-12-14 05:00:00 UTC');
        $client = self::createClient();
        $this->createMeetingType($client, 'half-hour', 30);
        $this->createMeetingType($client, 'quarter-hour', 15);
        $client->jsonRequest('POST', '/api/meeting-types/half-hour/meetings', [
            'start' => '2026-12-14T09:00:00+03:00',
            'name' => 'Анна Иванова',
            'email' => 'anna@example.com',
        ]);
        self::assertResponseStatusCodeSame(201);

        $halfHourSlots = $this->fetchSlots($client, 'half-hour');
        $quarterHourSlots = $this->fetchSlots($client, 'quarter-hour');

        self::assertCount(251, $halfHourSlots);
        self::assertSame('2026-12-14T09:30:00+03:00', $halfHourSlots[0]['start']);
        self::assertCount(502, $quarterHourSlots);
        self::assertSame('2026-12-14T09:30:00+03:00', $quarterHourSlots[0]['start']);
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
     * Запрашивает слоты типа встречи и возвращает разобранный JSON-ответ.
     *
     * @return list<array{start: string, end: string}>
     */
    private function fetchSlots(KernelBrowser $client, string $code): array
    {
        $client->jsonRequest('GET', '/api/meeting-types/'.$code.'/slots');
        self::assertResponseIsSuccessful();

        return json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }
}
