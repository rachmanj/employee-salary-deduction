import './bootstrap';
import '../css/app.css';
import 'antd/dist/reset.css';

import AntdProvider from '@/Providers/AntdProvider';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';

const appName = import.meta.env.VITE_APP_NAME || 'Employee Advance App';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.jsx`,
            import.meta.glob('./Pages/**/*.jsx'),
        ),
    setup({ el, App, props }) {
        createRoot(el).render(
            <AntdProvider>
                <App {...props} />
            </AntdProvider>,
        );
    },
    progress: {
        color: '#1677ff',
    },
});
