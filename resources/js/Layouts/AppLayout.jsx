import { FlashListener } from '@/Components/Toast';
import { useThemeMode } from '@/Providers/AntdProvider';
import {
    ApiOutlined,
    BookOutlined,
    DashboardOutlined,
    FileExcelOutlined,
    MenuFoldOutlined,
    MenuUnfoldOutlined,
    MinusOutlined,
    MoonOutlined,
    SunOutlined,
    SyncOutlined,
    TagsOutlined,
    TeamOutlined,
    UploadOutlined,
    UserOutlined,
} from '@ant-design/icons';
import { Link, usePage } from '@inertiajs/react';
import { Avatar, Button, Dropdown, Grid, Layout, Menu, Space, Tag, Typography, theme } from 'antd';
import { useMemo, useState } from 'react';

const { Header, Sider, Content } = Layout;
const { Text } = Typography;

const SIDER_WIDTH = 240;
const SIDER_COLLAPSED_WIDTH = 80;

const navItems = [
    { href: 'dashboard', label: 'Dashboard', permission: 'payroll.view', icon: <DashboardOutlined /> },
    { href: 'deductions.index', label: 'Deductions', permission: 'deductions.view', icon: <MinusOutlined /> },
    { href: 'deductions.imports.index', label: 'Import History', permission: 'deductions.view', icon: <UploadOutlined /> },
    { href: 'deduction-categories.index', label: 'Categories', permission: 'deductions.view', icon: <TagsOutlined /> },
    { href: 'deduction-reports.index', label: 'Deduction Reports', permission: 'deductions.view', icon: <FileExcelOutlined /> },
    { href: 'payroll-reports.index', label: 'Payroll Reports', permission: 'payroll.view', icon: <BookOutlined /> },
    { href: 'admin.sync.index', label: 'HERO Sync', permission: 'admin.sync', icon: <SyncOutlined /> },
    { href: 'admin.api-keys.index', label: 'API Keys', permission: 'admin.api-keys', icon: <ApiOutlined /> },
    { href: 'admin.users.index', label: 'Users & Roles', permission: 'admin.users', icon: <TeamOutlined /> },
];

export default function AppLayout({ children, title }) {
    const { auth, appName, url } = usePage().props;
    const user = auth?.user;
    const [collapsed, setCollapsed] = useState(false);
    const { isDark, toggleTheme } = useThemeMode();
    const { token } = theme.useToken();
    const screens = Grid.useBreakpoint();
    const isMobile = !screens.lg;
    const siderWidth = isMobile && collapsed ? 0 : collapsed ? SIDER_COLLAPSED_WIDTH : SIDER_WIDTH;

    const canSee = (permission) => {
        if (!permission) return true;
        return user?.permissions?.includes(permission);
    };

    const selectedKey = useMemo(() => {
        const found = navItems.find((item) => {
            const pattern = item.href.replace('.index', '.*');
            return route().current(pattern) || route().current(item.href);
        });
        return found?.href ?? 'dashboard';
    }, [url]);

    const menuItems = navItems
        .filter((item) => canSee(item.permission))
        .map((item) => ({
            key: item.href,
            icon: item.icon,
            label: <Link href={route(item.href)}>{item.label}</Link>,
        }));

    const userMenu = {
        items: [
            { key: 'profile', label: <Link href={route('profile.edit')}>Profile</Link> },
            { type: 'divider' },
            {
                key: 'logout',
                label: (
                    <Link href={route('logout')} method="post" as="button">
                        Logout
                    </Link>
                ),
            },
        ],
    };

    return (
        <>
            <FlashListener />
            <Layout style={{ minHeight: '100vh' }}>
                <Sider
                    collapsible
                    collapsed={collapsed}
                    onCollapse={setCollapsed}
                    breakpoint="lg"
                    theme={isDark ? 'dark' : 'light'}
                    width={SIDER_WIDTH}
                    collapsedWidth={isMobile ? 0 : SIDER_COLLAPSED_WIDTH}
                    style={{
                        overflow: 'auto',
                        height: '100vh',
                        position: 'fixed',
                        left: 0,
                        top: 0,
                        bottom: 0,
                        zIndex: 20,
                    }}
                >
                    <div style={{ padding: collapsed ? '16px 8px' : '16px', textAlign: collapsed ? 'center' : 'left' }}>
                        <Text strong style={{ color: isDark ? '#fff' : token.colorText, fontSize: collapsed ? 12 : 16 }}>
                            {collapsed ? 'EA' : appName}
                        </Text>
                        {!collapsed && (
                            <div>
                                <Text type="secondary" style={{ fontSize: 12 }}>Employee Advance</Text>
                            </div>
                        )}
                    </div>
                    <Menu theme={isDark ? 'dark' : 'light'} mode="inline" selectedKeys={[selectedKey]} items={menuItems} />
                </Sider>
                <Layout
                    style={{
                        marginLeft: siderWidth,
                        transition: 'margin-left 0.2s',
                        minHeight: '100vh',
                    }}
                >
                    <Header
                        style={{
                            padding: '0 24px',
                            background: token.colorBgContainer,
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            borderBottom: `1px solid ${token.colorBorderSecondary}`,
                            position: 'sticky',
                            top: 0,
                            zIndex: 10,
                        }}
                    >
                        <Space>
                            <Button
                                type="text"
                                icon={collapsed ? <MenuUnfoldOutlined /> : <MenuFoldOutlined />}
                                onClick={() => setCollapsed(!collapsed)}
                                className="lg:hidden"
                            />
                            <Text strong style={{ fontSize: 16 }}>{title || appName}</Text>
                        </Space>
                        <Space size="middle">
                            <Button type="text" icon={isDark ? <SunOutlined /> : <MoonOutlined />} onClick={toggleTheme} />
                            <Tag>{user?.project_code || '-'}</Tag>
                            <Tag color="blue">{user?.roles?.[0] || 'user'}</Tag>
                            <Dropdown menu={userMenu} placement="bottomRight">
                                <Space style={{ cursor: 'pointer' }}>
                                    <Avatar size="small" icon={<UserOutlined />} />
                                    <Text>{user?.name}</Text>
                                </Space>
                            </Dropdown>
                        </Space>
                    </Header>
                    <Content style={{ margin: 24, minHeight: 280 }}>{children}</Content>
                </Layout>
            </Layout>
        </>
    );
}
