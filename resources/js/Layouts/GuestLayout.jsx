import ApplicationLogo from '@/Components/ApplicationLogo';
import { Link, usePage } from '@inertiajs/react';
import { Card, Typography, theme } from 'antd';

const { Title, Text } = Typography;

export default function GuestLayout({ children }) {
    const { appName } = usePage().props;
    const { token } = theme.useToken();

    return (
        <div
            style={{
                minHeight: '100vh',
                display: 'flex',
                flexDirection: 'column',
                alignItems: 'center',
                justifyContent: 'center',
                padding: 24,
                background: token.colorBgLayout,
            }}
        >
            <div style={{ textAlign: 'center', marginBottom: 24 }}>
                <Link href="/">
                    <ApplicationLogo
                        className="h-16 w-16 mx-auto fill-current"
                        style={{ color: token.colorTextSecondary }}
                    />
                </Link>
                <Title level={3} style={{ marginTop: 16, marginBottom: 0, color: token.colorText }}>
                    {appName}
                </Title>
                <Text type="secondary">Employee Advance App</Text>
            </div>
            <Card style={{ width: '100%', maxWidth: 420 }}>{children}</Card>
        </div>
    );
}
