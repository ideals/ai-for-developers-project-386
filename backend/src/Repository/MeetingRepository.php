<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Meeting;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Meeting>
 */
final class MeetingRepository extends ServiceEntityRepository
{
    /**
     * Подключает репозиторий к сущности Meeting.
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Meeting::class);
    }

    /**
     * Возвращает встречи любых типов, которые пересекаются с интервалом [from, to) хотя бы частично.
     *
     * @return list<Meeting>
     */
    public function findOverlapping(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        /** @var list<Meeting> $meetings */
        $meetings = $this->createQueryBuilder('meeting')
            ->where('meeting.start < :to')
            ->andWhere('meeting.end > :from')
            ->setParameter('from', $from, 'utc_datetime_immutable')
            ->setParameter('to', $to, 'utc_datetime_immutable')
            ->getQuery()
            ->getResult();

        return $meetings;
    }
}
