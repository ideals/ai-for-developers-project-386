export interface MeetingType {
    code: string;
    title: string;
    description: string;
    durationMinutes: number;
}

export async function getMeetingTypes(signal?: AbortSignal): Promise<MeetingType[]> {
    const response = await fetch('/api/meeting-types', { signal });
    if (!response.ok) {
        throw new Error(`Не удалось загрузить типы встреч: HTTP ${response.status}`);
    }

    return (await response.json()) as MeetingType[];
}
