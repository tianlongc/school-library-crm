import StaffSidebar from '@/Components/Staff/StaffSidebar';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout';
import { BRAND_NAME } from '@/Utils/brand';

export default function StaffLayout({ children, title }) {
    return (
        <WorkspaceLayout
            accountLabel="Staff account"
            eyebrow={BRAND_NAME}
            Sidebar={StaffSidebar}
            title={title}
        >
            {children}
        </WorkspaceLayout>
    );
}
