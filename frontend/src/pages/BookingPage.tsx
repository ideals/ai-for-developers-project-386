import { Link, useParams } from 'react-router-dom';
import { Anchor, Stack, Text, Title } from '@mantine/core';

export default function BookingPage() {
    const { code } = useParams();

    return (
        <Stack gap="xs">
            <Title order={1}>Запись на встречу</Title>
            <Text c="dimmed">Тип встречи: {code}. Страница записи появится позже.</Text>
            <Anchor component={Link} to="/">
                К выбору типа встречи
            </Anchor>
        </Stack>
    );
}
