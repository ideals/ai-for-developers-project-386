<?php

declare(strict_types=1);

namespace App\Tests\Api;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CreateMeetingTypeTest extends WebTestCase
{
    public function testOwnerCreatesMeetingType(): void
    {
        $client = self::createClient();

        $client->jsonRequest('POST', '/api/owner/meeting-types', [
            'code' => 'consultation',
            'name' => 'Консультация',
            'description' => 'Короткий созвон по проекту',
            'durationMinutes' => 30,
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame([
            'code' => 'consultation',
            'name' => 'Консультация',
            'description' => 'Короткий созвон по проекту',
            'durationMinutes' => 30,
        ], json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR));
    }

    public function testRejectsCodeThatIsAlreadyTaken(): void
    {
        $client = self::createClient();
        $payload = [
            'code' => 'consultation',
            'name' => 'Консультация',
            'description' => null,
            'durationMinutes' => 30,
        ];
        $client->jsonRequest('POST', '/api/owner/meeting-types', $payload);

        $client->jsonRequest('POST', '/api/owner/meeting-types', [...$payload, 'name' => 'Другое название']);

        self::assertResponseStatusCodeSame(409);
        self::assertSame(
            ['error' => 'code_taken'],
            json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @param array<string, mixed> $override
     */
    #[DataProvider('invalidFields')]
    public function testRejectsInvalidInput(string $field, array $override): void
    {
        $client = self::createClient();

        $client->jsonRequest('POST', '/api/owner/meeting-types', [
            'code' => 'consultation',
            'name' => 'Консультация',
            'description' => null,
            'durationMinutes' => 30,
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
        yield 'пустой код' => ['code', ['code' => '']];
        yield 'код с заглавными буквами' => ['code', ['code' => 'Consultation']];
        yield 'код с кириллицей' => ['code', ['code' => 'встреча']];
        yield 'код длиннее 40 символов' => ['code', ['code' => str_repeat('a', 41)]];
        yield 'пустое название' => ['name', ['name' => '   ']];
        yield 'название длиннее 100 символов' => ['name', ['name' => str_repeat('я', 101)]];
        yield 'описание длиннее 500 символов' => ['description', ['description' => str_repeat('я', 501)]];
        yield 'длительность меньше 5 минут' => ['durationMinutes', ['durationMinutes' => 4]];
        yield 'длительность больше 540 минут' => ['durationMinutes', ['durationMinutes' => 541]];
    }
}
