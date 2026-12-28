import '../css/app.css';
import '../css/rimbun.css';
import '../css/rimbun-auth.css';
import '../css/rimbun-workspace.css';
import '../css/rimbun-member.css';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { App as AntdApp, ConfigProvider, theme } from 'antd';
import { BRAND_NAME } from './Utils/brand';

const appName = import.meta.env.VITE_APP_NAME || BRAND_NAME;

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.jsx`,
            import.meta.glob('./Pages/**/*.jsx'),
        ),
    setup({ el, App: InertiaApp, props }) {
        const root = createRoot(el);

        root.render(
            <ConfigProvider
                theme={{
                    algorithm: theme.defaultAlgorithm,
                    cssVar: true,
                    token: {
                        colorPrimary: '#1d3b58',
                        colorSuccess: '#1e5631',
                        colorWarning: '#b7742d',
                        colorError: '#c0392b',
                        colorInfo: '#1d3b58',
                        colorText: '#232323',
                        colorBgLayout: '#f6f2e9',
                        borderRadius: 6,
                        fontSize: 14,
                        fontFamily: 'Figtree, system-ui, sans-serif',
                    },
                    components: {
                        Card: {
                            headerFontSize: 14,
                        },
                        Layout: {
                            bodyBg: '#f6f2e9',
                            headerBg: '#f6f2e9',
                            siderBg: '#1e5631',
                        },
                        Menu: {
                            darkItemBg: '#1e5631',
                            darkSubMenuItemBg: '#1e5631',
                            darkItemSelectedBg: '#1d3b58',
                            darkItemHoverBg: '#276a3e',
                            itemBorderRadius: 6,
                            itemHeight: 40,
                        },
                        Table: {
                            cellPaddingBlockMD: 12,
                            cellPaddingInlineMD: 16,
                            headerBg: '#faf6ed',
                        },
                    },
                }}
            >
                <AntdApp>
                    <InertiaApp {...props} />
                </AntdApp>
            </ConfigProvider>,
        );
    },
    progress: {
        color: '#1e5631',
    },
});
