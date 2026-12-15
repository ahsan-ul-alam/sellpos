/** The colour themes in Settings. Keep in step with Setting::THEMES and app.css. */
export type Theme = {
    id: string;
    name: string;
    note: string;
    /** Preview colours: page, panel, sidebar, accent, text. */
    colors: {
        page: string;
        panel: string;
        side: string;
        accent: string;
        text: string;
    };
};

export const themes: Theme[] = [
    {
        id: 'navy',
        name: 'Navy',
        note: 'Calm blue, easy on the eyes all day',
        colors: {
            page: '#161d2a',
            panel: '#1f2737',
            side: '#111723',
            accent: '#2d6be0',
            text: '#f1f3f7',
        },
    },
    {
        id: 'forest',
        name: 'Forest',
        note: 'Deep green with an emerald accent',
        colors: {
            page: '#0f1815',
            panel: '#17221e',
            side: '#0a110e',
            accent: '#10b981',
            text: '#f0f5f2',
        },
    },
    {
        id: 'ocean',
        name: 'Ocean',
        note: 'Teal waters with a bright cyan accent',
        colors: {
            page: '#0b1c22',
            panel: '#12272f',
            side: '#071419',
            accent: '#06b6d4',
            text: '#eff6f8',
        },
    },
    {
        id: 'espresso',
        name: 'Espresso',
        note: 'Warm coffee browns with orange',
        colors: {
            page: '#1d1814',
            panel: '#29211c',
            side: '#15110e',
            accent: '#f97316',
            text: '#f7f1ea',
        },
    },
    {
        id: 'ruby',
        name: 'Ruby',
        note: 'Charcoal with a bold ruby red',
        colors: {
            page: '#131316',
            panel: '#1c1c20',
            side: '#0c0c0e',
            accent: '#e11d48',
            text: '#f3f3f5',
        },
    },
    {
        id: 'daylight',
        name: 'Daylight',
        note: 'Bright and clean for sunny shops',
        colors: {
            page: '#f6f7f9',
            panel: '#ffffff',
            side: '#ffffff',
            accent: '#2563eb',
            text: '#121722',
        },
    },
];

export function applyTheme(id: string) {
    document.documentElement.dataset.theme = id;
}
