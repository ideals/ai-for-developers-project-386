import { Link, Route, Routes } from 'react-router-dom';
import { Anchor, Button, Container, Group, Stack, useMantineColorScheme } from '@mantine/core';
import HomePage from './pages/HomePage';
import BookingPage from './pages/BookingPage';
import OwnerPage from './pages/OwnerPage';

export default function App() {
    const { toggleColorScheme, colorScheme } = useMantineColorScheme();

    return (
        <Container size="sm" py="xl">
            <Stack gap="xl">
                <Group justify="space-between">
                    <Anchor component={Link} to="/" fw={700} c="inherit" underline="never">
                        Календарь звонков
                    </Anchor>
                    <Group gap="xs">
                        <Button component={Link} to="/owner" variant="subtle">
                            Владелец
                        </Button>
                        <Button variant="default" onClick={() => toggleColorScheme()}>
                            Тема: {colorScheme}
                        </Button>
                    </Group>
                </Group>

                <Routes>
                    <Route path="/" element={<HomePage />} />
                    <Route path="/book/:code" element={<BookingPage />} />
                    <Route path="/owner" element={<OwnerPage />} />
                </Routes>
            </Stack>
        </Container>
    );
}
