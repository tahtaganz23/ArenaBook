import '../css/app.css';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

const pages = import.meta.glob('./pages/**/*.tsx');

if (document.querySelector('script[data-page="app"]')) {
    createInertiaApp({
        title: (title) => title ? `${title} — ArenaBook` : 'ArenaBook',
        resolve: async (name) => {
            const loadPage = pages[`./pages/${name}.tsx`];
            if (!loadPage) {
                throw new Error(`Unknown Inertia page: ${name}`);
            }

            return await loadPage() as never;
        },
        setup({ el, App, props }) {
            createRoot(el).render(<App {...props} />);
        },
        progress: {
            color: '#16a34a',
        },
    });
}
