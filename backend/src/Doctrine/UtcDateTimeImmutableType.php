<?php

declare(strict_types=1);

namespace App\Doctrine;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\DateTimeImmutableType;

/**
 * Хранит момент времени в UTC независимо от часового пояса PHP.
 * Стандартный тип записывает время в часовом поясе PHP без пометки о нём.
 */
final class UtcDateTimeImmutableType extends DateTimeImmutableType
{
    /**
     * Название типа для сопоставления в атрибутах сущностей.
     */
    public const string NAME = 'utc_datetime_immutable';

    /**
     * Переводит момент времени в UTC перед записью в базу.
     */
    #[\Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value instanceof DateTimeInterface) {
            $value = DateTimeImmutable::createFromInterface($value)->setTimezone(new DateTimeZone('UTC'));
        }

        return parent::convertToDatabaseValue($value, $platform);
    }

    /**
     * Читает значение из базы как время в UTC.
     */
    #[\Override]
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?DateTimeImmutable
    {
        if (null === $value || $value instanceof DateTimeImmutable) {
            return $value;
        }

        $dateTime = DateTimeImmutable::createFromFormat(
            $platform->getDateTimeFormatString(),
            (string) $value,
            new DateTimeZone('UTC'),
        );

        return false === $dateTime ? parent::convertToPHPValue($value, $platform) : $dateTime;
    }
}
