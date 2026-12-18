import StudentPortalCmsContent from '@/Components/Cms/StudentPortalCmsContent';
import MemberLayout from '@/Layouts/MemberLayout';
import { BRAND_NAME } from '@/Utils/brand';
import LockOutlined from '@ant-design/icons/LockOutlined';
import SearchOutlined from '@ant-design/icons/SearchOutlined';
import { Head } from '@inertiajs/react';
import { Alert, Button, Input, Typography } from 'antd';

export default function Preview({ content, homepageBooks = [] }) {
    return (
        <MemberLayout>
            <Head title="Draft preview - Student homepage" />
            <Alert
                className="cms-preview-banner"
                description="Only authenticated administrators can see this draft. Students continue seeing the published version until you publish."
                icon={<LockOutlined />}
                showIcon
                title="Private draft preview"
                type="info"
            />

            <section
                aria-label="Preview of student hero and library card"
                className="rm-home-hero"
            >
                <div className="rm-home-hero-main">
                    <Typography.Title level={1} className="rm-home-title">
                        Hello, Student Reader
                    </Typography.Title>
                    <p className="rm-home-lead">
                        Protected application header showing how catalogue
                        search and the member card sit above your CMS sections.
                    </p>
                    <div className="rm-home-search">
                        <Input
                            disabled
                            placeholder="Search by title, author, or ISBN"
                            prefix={<SearchOutlined aria-hidden="true" />}
                        />
                        <Button disabled type="primary">
                            Search
                        </Button>
                    </div>
                </div>

                <aside
                    aria-label="Sample digital library card"
                    className="rm-library-card"
                >
                    <div className="rm-library-card-top">
                        <span className="rm-library-card-brand">
                            {BRAND_NAME} · Library Card
                        </span>
                        <span className="rm-library-card-status">Active</span>
                    </div>
                    <div className="rm-library-card-number" translate="no">
                        RMB-0042
                    </div>
                    <div className="rm-library-card-bottom">
                        <span className="rm-library-card-holder">
                            Student Reader
                        </span>
                        <span>2 active loans</span>
                    </div>
                </aside>
            </section>

            <section className="rm-home-section">
                <div className="rm-section-head">
                    <div>
                        <Typography.Title
                            className="rm-section-title"
                            level={2}
                        >
                            Your current loans
                        </Typography.Title>
                        <p className="rm-section-subtitle">
                            Protected personal circulation area managed by the
                            library system.
                        </p>
                    </div>
                    <span className="rm-pill rm-pill-neutral">Protected</span>
                </div>
                <div className="rm-loan-panel">
                    <div className="rm-loan-empty">
                        <div className="rm-loan-empty-copy">
                            <p>Student loan rows appear here automatically.</p>
                            <span>
                                Due dates, overdue alerts, and return requests
                                stay outside the CMS.
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <div className="cms-preview-editable-label">
                <span>Administrator-configured CMS sections</span>
            </div>

            <StudentPortalCmsContent
                books={homepageBooks}
                content={content}
                interactive={false}
            />
        </MemberLayout>
    );
}
