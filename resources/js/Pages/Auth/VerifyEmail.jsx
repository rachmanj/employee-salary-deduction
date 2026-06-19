import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { Alert, Button, Space, Typography } from 'antd';

const { Title, Text } = Typography;

export default function VerifyEmail({ status }) {
    const { post, processing } = useForm({});

    const submit = () => {
        post(route('verification.send'));
    };

    return (
        <GuestLayout>
            <Head title="Email Verification" />

            <Title level={4} style={{ marginTop: 0 }}>Verify email</Title>
            <Text type="secondary">
                Thanks for signing up! Before getting started, verify your email address by clicking
                the link we sent you. If you did not receive the email, we will gladly send another.
            </Text>

            {status === 'verification-link-sent' && (
                <Alert
                    type="success"
                    message="A new verification link has been sent to the email address you provided during registration."
                    showIcon
                    style={{ marginTop: 16 }}
                />
            )}

            <Space style={{ marginTop: 24, width: '100%', justifyContent: 'space-between' }}>
                <Button type="primary" loading={processing} onClick={submit}>
                    Resend Verification Email
                </Button>
                <Link href={route('logout')} method="post" as="button">
                    <Button type="link">Log Out</Button>
                </Link>
            </Space>
        </GuestLayout>
    );
}
