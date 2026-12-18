import ApplicationLogo from '@/Components/ApplicationLogo';
import { BRAND_NAME } from '@/Utils/brand';
import {
    BarChartOutlined,
    BookOutlined,
    ControlOutlined,
    DashboardOutlined,
    FlagOutlined,
    LayoutOutlined,
    LogoutOutlined,
    ReadOutlined,
    SettingOutlined,
    TagsOutlined,
    TeamOutlined,
    UserSwitchOutlined,
} from '@ant-design/icons';
import { Link, router, usePage } from '@inertiajs/react';
import { Menu, Typography } from 'antd';

export default function StaffSidebar({ onNavigate }) {
    const { auth } = usePage().props;

    const circulationItems = [
        {
            key: 'staff.dashboard',
            label: 'Desk overview',
            icon: <DashboardOutlined aria-hidden="true" />,
            active: 'staff.dashboard',
        },
        ...(auth.can.viewLoans
            ? [
                  {
                      key: 'staff.loans.index',
                      label: 'Loans',
                      icon: <ReadOutlined aria-hidden="true" />,
                      active: 'staff.loans.*',
                  },
              ]
            : []),
        ...(auth.can.viewReports
            ? [
                  {
                      key: 'staff.reports.overdue',
                      label: 'Overdue reports',
                      icon: <BarChartOutlined aria-hidden="true" />,
                      active: 'staff.reports.*',
                  },
              ]
            : []),
    ];

    const catalogueItems = [
        {
            key: 'staff.books.index',
            label: 'Books',
            icon: <BookOutlined aria-hidden="true" />,
            active: 'staff.books.*',
        },
        {
            key: 'staff.categories.index',
            label: 'Categories',
            icon: <TagsOutlined aria-hidden="true" />,
            active: 'staff.categories.*',
        },
        ...(auth.can.viewMembers
            ? [
                  {
                      key: 'staff.members.index',
                      label: 'Members',
                      icon: <TeamOutlined aria-hidden="true" />,
                      active: 'staff.members.*',
                  },
              ]
            : []),
    ];

    const communityItems = auth.can.moderateCommunity
        ? [
              {
                  key: 'staff.community.reports.index',
                  label: 'Community reports',
                  icon: <FlagOutlined aria-hidden="true" />,
                  active: 'staff.community.reports.*',
              },
          ]
        : [];

    const adminItems = [
        ...(auth.can.viewAdminDashboard
            ? [
                  {
                      key: 'admin.dashboard',
                      label: 'User management',
                      icon: <UserSwitchOutlined aria-hidden="true" />,
                      active: 'admin.dashboard',
                  },
              ]
            : []),
        ...(auth.can.manageCirculationSettings
            ? [
                  {
                      key: 'admin.circulation.index',
                      label: 'Circulation rules',
                      icon: <ControlOutlined aria-hidden="true" />,
                      active: 'admin.circulation.*',
                  },
              ]
            : []),
        ...(auth.can.viewCms
            ? [
                  {
                      key: 'admin.cms.index',
                      label: 'Portal CMS',
                      icon: <LayoutOutlined aria-hidden="true" />,
                      active: 'admin.cms.*',
                  },
              ]
            : []),
    ];

    const allNavItems = [
        ...circulationItems,
        ...catalogueItems,
        ...communityItems,
        ...adminItems,
    ];

    const selectedNavigation = allNavItems.find((item) =>
        route().current(item.active),
    );
    const selectedUtility = route().current('profile.*')
        ? ['profile.edit']
        : [];

    const groupedMenuItems = [
        {
            type: 'group',
            key: 'group-circulation',
            label: 'Circulation',
            children: circulationItems.map(({ key, label, icon }) => ({
                key,
                label,
                icon,
            })),
        },
        {
            type: 'group',
            key: 'group-catalogue',
            label: 'Catalogue',
            children: catalogueItems.map(({ key, label, icon }) => ({
                key,
                label,
                icon,
            })),
        },
        ...(communityItems.length > 0
            ? [
                  {
                      type: 'group',
                      key: 'group-community',
                      label: 'Moderation',
                      children: communityItems.map(({ key, label, icon }) => ({
                          key,
                          label,
                          icon,
                      })),
                  },
              ]
            : []),
        ...(adminItems.length > 0
            ? [
                  {
                      type: 'group',
                      key: 'group-admin',
                      label: 'Administration',
                      children: adminItems.map(({ key, label, icon }) => ({
                          key,
                          label,
                          icon,
                      })),
                  },
              ]
            : []),
    ];

    return (
        <div className="staff-sidebar">
            <Link
                href={route('staff.dashboard')}
                className="staff-sidebar-brand"
                onClick={onNavigate}
                aria-label={`${BRAND_NAME} workspace home`}
            >
                <span className="staff-brand-emblem">
                    <ApplicationLogo className="h-4 w-4" />
                </span>
                <span className="min-w-0">
                    <Typography.Text strong className="staff-sidebar-name">
                        {BRAND_NAME}
                    </Typography.Text>
                    <Typography.Text className="staff-sidebar-workspace">
                        Library workspace
                    </Typography.Text>
                </span>
            </Link>

            <Menu
                className="staff-navigation"
                items={groupedMenuItems}
                mode="inline"
                onClick={({ key }) => {
                    router.get(route(key));
                    onNavigate?.();
                }}
                selectedKeys={selectedNavigation ? [selectedNavigation.key] : []}
                theme="light"
            />

            <Menu
                className="staff-utility-navigation"
                items={[
                    {
                        key: 'profile.edit',
                        label: (
                            <Link
                                href={route('profile.edit')}
                                onClick={onNavigate}
                            >
                                Settings
                            </Link>
                        ),
                        icon: <SettingOutlined aria-hidden="true" />,
                    },
                    {
                        key: 'logout',
                        label: 'Log out',
                        icon: <LogoutOutlined aria-hidden="true" />,
                        danger: true,
                    },
                ]}
                mode="inline"
                onClick={({ key }) => {
                    if (key === 'logout') {
                        onNavigate?.();
                        router.post(route('logout'));
                    }
                }}
                selectedKeys={selectedUtility}
                theme="light"
            />
        </div>
    );
}
