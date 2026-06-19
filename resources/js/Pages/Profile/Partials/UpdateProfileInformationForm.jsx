import { Link, useForm, usePage } from '@inertiajs/react';
import { Alert, Button, Card, Form, Input, Space, Typography } from 'antd';

const { Title, Text } = Typography;

export default function UpdateProfileInformation({ mustVerifyEmail, status }) {
    const user = usePage().props.auth.user;

    const { data, setData, patch, errors, processing, recentlySuccessful } = useForm({
        name: user.name,
        email: user.email,
    });

    const submit = () => {
        patch(route('profile.update'));
    };

    return (
        <Card>
            <Title level={5} style={{ marginTop: 0 }}>Profile Information</Title>
            <Text type="secondary">Update your account profile information and email address.</Text>

            <Form layout="vertical" style={{ marginTop: 24 }} onFinish={submit} requiredMark={false}>
                <Form.Item
                    label="Name"
                    validateStatus={errors.name ? 'error' : ''}
                    help={errors.name}
                    required
                >
                    <Input
                        value={data.name}
                        autoComplete="name"
                        autoFocus
                        onChange={(e) => setData('name', e.target.value)}
                    />
                </Form.Item>

                <Form.Item
                    label="Email"
                    validateStatus={errors.email ? 'error' : ''}
                    help={errors.email}
                    required
                >
                    <Input
                        type="email"
                        value={data.email}
                        autoComplete="username"
                        onChange={(e) => setData('email', e.target.value)}
                    />
                </Form.Item>

                {mustVerifyEmail && user.email_verified_at === null && (
                    <Alert
                        type="warning"
                        showIcon
                        message={
                            <span>
                                Your email address is unverified.{' '}
                                <Link href={route('verification.send')} method="post" as="button">
                                    Click here to re-send the verification email.
                                </Link>
                            </span>
                        }
                        description={
                            status === 'verification-link-sent'
                                ? 'A new verification link has been sent to your email address.'
                                : undefined
                        }
                        style={{ marginBottom: 24 }}
                    />
                )}

                <Space>
                    <Button type="primary" htmlType="submit" loading={processing}>
                        Save
                    </Button>
                    {recentlySuccessful && <Text type="success">Saved.</Text>}
                </Space>
            </Form>
        </Card>
    );
}
