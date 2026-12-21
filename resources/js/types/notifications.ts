export type NotificationChannel = 'push' | 'mail';

export type NotificationItem = {
    id: string;
    type: string;
    type_name: string;
    title: string;
    body: string;
    url: string | null;
    read_at: string | null;
    created_at: string | null;
};

export type NotificationSettingRow = {
    key: string;
    name: string;
    description: string;
    channels: Record<
        NotificationChannel,
        { available: boolean; enabled: boolean; locked: boolean }
    >;
};

export type SharedNotifications = {
    unread: number;
    recent: NotificationItem[];
} | null;

export type SharedPush = {
    vapidPublicKey: string | null;
    subscribeUrl: string;
};
