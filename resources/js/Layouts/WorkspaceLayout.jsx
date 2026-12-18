import WorkspaceHeader from '@/Components/WorkspaceHeader';
import { Drawer, Layout } from 'antd';
import { useState } from 'react';

export default function WorkspaceLayout({
    accountLabel,
    children,
    eyebrow,
    Sidebar,
    title,
}) {
    const [sidebarOpen, setSidebarOpen] = useState(false);

    return (
        <Layout className="workspace-layout">
            <a href="#main-content" className="ui-skip-link">
                Skip to main content
            </a>

            <Layout.Sider
                className="workspace-sider"
                width={232}
                theme="light"
            >
                <Sidebar />
            </Layout.Sider>

            <Drawer
                className="workspace-drawer"
                closable
                destroyOnHidden
                mask={{ blur: false, closable: true }}
                onClose={() => setSidebarOpen(false)}
                open={sidebarOpen}
                placement="left"
                title="Navigation"
                size="min(16.5rem, 86vw)"
                styles={{ body: { padding: 0 } }}
            >
                <Sidebar onNavigate={() => setSidebarOpen(false)} />
            </Drawer>

            <Layout className="workspace-main-layout">
                <WorkspaceHeader
                    accountLabel={accountLabel}
                    eyebrow={eyebrow}
                    title={title}
                    onMenuClick={() => setSidebarOpen(true)}
                />
                <Layout.Content
                    id="main-content"
                    tabIndex="-1"
                    className="workspace-content"
                >
                    <div className="workspace-content-inner">{children}</div>
                </Layout.Content>
            </Layout>
        </Layout>
    );
}
