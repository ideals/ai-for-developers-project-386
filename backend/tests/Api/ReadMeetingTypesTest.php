<?php

declare(strict_types=1);

namespace App\Tests\Api;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ReadMeetingTypesTest extends WebTestCase
{
    private const CONSULTATION = [
        'code' => 'consultation',
        'name' => 'Консультация',
        'description' => 'Короткий созвон по проекту',
        'durationMinutes' => 30,
    ];

    private const INTERVIEW = [
        'code' => 'interview',
        'name' => 'Собеседование',
        'description' => null,
        'durationMinutes' => 60,
    ];

    #[DataProvider('listEndpoints')]
    public function testListsMeetingTypesInCreationOrder(string $url): void
    {
        $client = self::createClient();
        $this->createMeetingType($client, self::INTERVIEW);
        $this->createMeetingType($client, self::CONSULTATION);

        $client->jsonRequest('GET', $url);

        self::assertResponseIsSuccessful();
        self::assertSame(
            [self::INTERVIEW, self::CONSULTATION],
            json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function listEndpoints(): iterable
    {
        yield 'для владельца' => ['/api/owner/meeting-types'];
        yield 'для гостя' => ['/api/meeting-types'];
    }

    public function testShowsMeetingTypeByCode(): void
    {
        $client = self::createClient();
        $this->createMeetingType($client, self::INTERVIEW);
        $this->createMeetingType($client, self::CONSULTATION);

        $client->jsonRequest('GET', '/api/meeting-types/consultation');

        self::assertResponseIsSuccessful();
        self::assertSame(
            self::CONSULTATION,
            json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    public function testRespondsNotFoundForUnknownCode(): void
    {
        $client = self::createClient();

        $client->jsonRequest('GET', '/api/meeting-types/unknown');

        self::assertResponseStatusCodeSame(404);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function createMeetingType(KernelBrowser $client, array $payload): void
    {
        $client->jsonRequest('POST', '/api/owner/meeting-types', $payload);
        self::assertResponseStatusCodeSame(201);
    }
}
