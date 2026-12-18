import { Link } from '@inertiajs/react';
import { Breadcrumb, Flex, Typography } from 'antd';

export default function PageHeader({
    title,
    description,
    breadcrumbs = [],
    actions,
    className = '',
}) {
    const breadcrumbItems = breadcrumbs.map((item) => ({
        title: item.href ? <Link href={item.href}>{item.label}</Link> : item.label,
    }));

    return (
        <header className={`app-page-header ${className}`.trim()}>
            <div className="min-w-0">
                {breadcrumbs.length > 0 && (
                    <Breadcrumb className="app-breadcrumb" items={breadcrumbItems} />
                )}
                <Typography.Title level={1} className="app-page-title">
                    {title}
                </Typography.Title>
                {description && (
                    <Typography.Paragraph type="secondary" className="app-page-description">
                        {description}
                    </Typography.Paragraph>
                )}
            </div>
            {actions && (
                <Flex className="app-page-actions" wrap gap={8}>
                    {actions}
                </Flex>
            )}
        </header>
    );
}
