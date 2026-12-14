import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
    Alert,
    Badge,
    Button,
    Card,
    Group,
    SimpleGrid,
    Skeleton,
    Stack,
    Text,
    Title,
} from '@mantine/core';
import { getMeetingTypes, type MeetingType } from '../meetingTypes';

type State =
    | { status: 'loading' }
    | { status: 'error' }
    | { status: 'loaded'; meetingTypes: MeetingType[] };

export default function HomePage() {
    const [state, setState] = useState<State>({ status: 'loading' });
    const [attempt, setAttempt] = useState(0);

    useEffect(() => {
        const controller = new AbortController();

        getMeetingTypes(controller.signal)
            .then((meetingTypes) => setState({ status: 'loaded', meetingTypes }))
            .catch((error: unknown) => {
                if (!controller.signal.aborted) {
                    console.error(error);
                    setState({ status: 'error' });
                }
            });

        return () => controller.abort();
    }, [attempt]);

    const retry = () => {
        setState({ status: 'loading' });
        setAttempt((current) => current + 1);
    };

    return (
        <Stack gap="lg">
            <div>
                <Title order={1}>Выберите тип встречи</Title>
                <Text c="dimmed">Затем выберите удобную дату и время.</Text>
            </div>

            {state.status === 'loading' && (
                <SimpleGrid cols={{ base: 1, sm: 2 }} aria-label="Загрузка типов встреч">
                    <Skeleton height={140} radius="md" />
                    <Skeleton height={140} radius="md" />
                </SimpleGrid>
            )}

            {state.status === 'error' && (
                <Alert color="red" title="Не удалось загрузить типы встреч">
                    <Button variant="light" color="red" onClick={retry}>
                        Повторить
                    </Button>
                </Alert>
            )}

            {state.status === 'loaded' &&
                (state.meetingTypes.length === 0 ? (
                    <Text>Владелец ещё не создал типы встреч</Text>
                ) : (
                    <SimpleGrid cols={{ base: 1, sm: 2 }}>
                        {state.meetingTypes.map((meetingType) => (
                            <Card
                                key={meetingType.code}
                                component={Link}
                                to={`/book/${meetingType.code}`}
                                shadow="sm"
                                padding="lg"
                                radius="md"
                                withBorder
                            >
                                <Group justify="space-between" mb="xs" wrap="nowrap" align="flex-start">
                                    <Text fw={500}>{meetingType.title}</Text>
                                    <Badge>{meetingType.durationMinutes} мин</Badge>
                                </Group>
                                <Text size="sm" c="dimmed">
                                    {meetingType.description}
                                </Text>
                            </Card>
                        ))}
                    </SimpleGrid>
                ))}
        </Stack>
    );
}
