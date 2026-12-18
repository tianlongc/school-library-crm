import AccountMenu from '@/Components/AccountMenu';
import ApplicationLogo from '@/Components/ApplicationLogo';
import { BRAND_NAME } from '@/Utils/brand';
import BookOutlined from '@ant-design/icons/BookOutlined';
import HomeOutlined from '@ant-design/icons/HomeOutlined';
import MenuOutlined from '@ant-design/icons/MenuOutlined';
import TeamOutlined from '@ant-design/icons/TeamOutlined';
import UserOutlined from '@ant-design/icons/UserOutlined';
import { Link } from '@inertiajs/react';
import { Button, Drawer, Layout, Typography } from 'antd';
import { useState } from 'react';

const NAV_ITEMS = [
    {
        key: 'member.dashboard',
        label: 'Home',
        routeName: 'member.dashboard',
        icon: HomeOutlined,
    },
    {
        key: 'member.books.index',
        label: 'Catalogue',
        routeName: 'member.books.index',
        icon: BookOutlined,
    },
    {
        key: 'member.community.index',
        label: 'Community',
        routeName: 'member.community.index',
        icon: TeamOutlined,
    },
    {
        key: 'profile.edit',
        label: 'Account',
        routeName: 'profile.edit',
        icon: UserOutlined,
    },
];

export default function MemberLayout({ children, wide = false }) {
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

    const selectedKey = route().current('member.books.*')
        ? 'member.books.index'
        : route().current('member.community.*')
          ? 'member.community.index'
          : route().current('profile.*')
            ? 'profile.edit'
            : 'member.dashboard';

    return (
        <Layout className="member-layout">
            <a href="#main-content" className="ui-skip-link">
                Skip to main content
            </a>

            <Layout.Header className="member-header">
                <div className="member-header-inner">
                    <Button
                        aria-label="Open navigation menu"
                        className="member-mobile-nav-trigger"
                        icon={<MenuOutlined aria-hidden="true" />}
                        onClick={() => setMobileMenuOpen(true)}
                        type="text"
                    />

                    <Link
                        href={route('member.dashboard')}
                        className="member-brand"
                        aria-label={`${BRAND_NAME} student library home`}
                        prefetch
                    >
                        <span className="member-brand-mark">
                            <ApplicationLogo className="h-4 w-4" />
                        </span>
                        <span className="member-brand-copy">
                            <Typography.Text className="member-brand-name">
                                {BRAND_NAME}
                            </Typography.Text>
                            <Typography.Text className="member-brand-label">
                                Student library
                            </Typography.Text>
                        </span>
                    </Link>

                    <nav
                        aria-label="Student library navigation"
                        className="member-nav-links"
                    >
                        {NAV_ITEMS.map(({ key, label, routeName, icon: Icon }) => {
                            const active = selectedKey === key;

                            return (
                                <Link
                                    key={key}
                                    aria-current={active ? 'page' : undefined}
                                    className={`member-nav-link${active ? ' is-active' : ''}`}
                                    href={route(routeName)}
                                    prefetch
                                >
                                    <Icon aria-hidden="true" />
                                    <span>{label}</span>
                                </Link>
                            );
                        })}
                    </nav>

                    <div className="member-account">
                        <AccountMenu label="Student account" />
                    </div>
                </div>
            </Layout.Header>

            <Drawer
                onClose={() => setMobileMenuOpen(false)}
                open={mobileMenuOpen}
                placement="left"
                size={272}
                title={BRAND_NAME}
            >
                <nav
                    aria-label="Mobile student navigation"
                    className="flex flex-col gap-1"
                >
                    {NAV_ITEMS.map(({ key, label, routeName, icon: Icon }) => {
                        const active = selectedKey === key;

                        return (
                            <Link
                                key={key}
                                aria-current={active ? 'page' : undefined}
                                className={`member-nav-link${active ? ' is-active' : ''}`}
                                href={route(routeName)}
                                onClick={() => setMobileMenuOpen(false)}
                                prefetch
                            >
                                <Icon aria-hidden="true" />
                                <span>{label}</span>
                            </Link>
                        );
                    })}
                </nav>
            </Drawer>

            <Layout.Content
                id="main-content"
                tabIndex="-1"
                className={`member-content${wide ? ' member-content-wide' : ''}`}
            >
                {children}
            </Layout.Content>
        </Layout>
    );
}
