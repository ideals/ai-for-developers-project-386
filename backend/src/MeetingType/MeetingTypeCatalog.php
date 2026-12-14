<?php

declare(strict_types=1);

namespace App\MeetingType;

final class MeetingTypeCatalog
{
    /**
     * Тестовые данные: типов встреч в БД пока нет.
     *
     * @return list<MeetingType>
     */
    public function all(): array
    {
        return [
            new MeetingType(
                code: 'intro',
                title: 'Знакомство',
                description: 'Короткий звонок, чтобы познакомиться и обсудить задачу.',
                durationMinutes: 15,
            ),
            new MeetingType(
                code: 'consultation',
                title: 'Консультация',
                description: 'Разбор вашего вопроса и рекомендации по следующим шагам.',
                durationMinutes: 30,
            ),
            new MeetingType(
                code: 'project-review',
                title: 'Разбор проекта',
                description: 'Подробный обзор проекта: код, архитектура, план доработок.',
                durationMinutes: 60,
            ),
        ];
    }
}
