import '../css/app.css';
import { createInertiaApp } from '@inertiajs/react';
import { ThemeModeScript, ThemeProvider } from 'flowbite-react';
import 'flowbite';
import { ThemeInit } from '../../.flowbite-react/init';
import { appFlowbiteTheme } from './theme/flowbiteTheme';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    pages: {
        path: './Pages',
        extension: '.tsx',
    },
    title: (title) => (title ? `${title} - ${appName}` : appName),
    progress: {
        color: '#4B5563',
    },
    withApp(app) {
        return (
            <>
                <ThemeModeScript />
                <ThemeInit />
                <ThemeProvider theme={appFlowbiteTheme} root>
                    {app}
                </ThemeProvider>
            </>
        );
    },
});
