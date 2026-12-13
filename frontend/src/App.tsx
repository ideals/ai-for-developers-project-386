import { useState } from 'react';
import {
    Container,
    Title,
    Text,
    Button,
    Card,
    Group,
    Badge,
    Stack,
    useMantineColorScheme,
} from '@mantine/core';

export default function App() {
    const [count, setCount] = useState(0);
    const { toggleColorScheme, colorScheme } = useMantineColorScheme();

    return (
        <Container size="sm" py="xl">
            <Stack gap="lg">
                <Group justify="space-between">
                    <Title order={2}>Vite + Mantine + Docker</Title>
                    <Button variant="default" onClick={() => toggleColorScheme()}>
                        Тема: {colorScheme}
                    </Button>
                </Group>

                <Card shadow="sm" padding="lg" radius="md" withBorder>
                    <Group justify="space-between" mb="xs">
                        <Text fw={500}>Проверка Hot Reload II</Text>
                        <Badge color="teal">HMR Активен</Badge>
                    </Group>

                    <Text size="sm" c="dimmed" mb="md">
                        Измените этот текст в файле src/App.tsx на вашей машине. Браузер
                        обновится автоматически без перезагрузки контейнера.
                    </Text>

                    <Button fullWidth onClick={() => setCount((c) => c + 1)}>
                        Счетчик кликов: {count}
                    </Button>
                </Card>
            </Stack>
        </Container>
    );
}
