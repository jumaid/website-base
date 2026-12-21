export type Appearance = 'light' | 'dark' | 'system';
export type ResolvedAppearance = 'light' | 'dark';

export type AppVariant = 'header' | 'sidebar';

export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
};

export type WorkflowTone = 'default' | 'secondary' | 'outline' | 'destructive';

export type ValueLabelOption = { value: string; label: string };
