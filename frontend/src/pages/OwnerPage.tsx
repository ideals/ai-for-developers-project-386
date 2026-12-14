import { Link } from 'react-router-dom';
import { Anchor, Stack, Text, Title } from '@mantine/core';

export default function OwnerPage() {
    return (
        <Stack gap="xs">
            <Title order={1}>Страница владельца</Title>
            <Text c="dimmed">Типы встреч и предстоящие встречи появятся позже.</Text>
            <Anchor component={Link} to="/">
                К выбору типа встречи
            </Anchor>
        </Stack>
    );
}
