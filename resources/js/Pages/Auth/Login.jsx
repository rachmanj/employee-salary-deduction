import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { Alert, Button, Checkbox, Form, Input, Space, Typography } from 'antd';

const { Title, Text } = Typography;

export default function Login({ status, canResetPassword }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        login: '',
        password: '',
        remember: false,
    });

    const submit = () => {
        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <GuestLayout>
            <Head title="Log in" />

            <Title level={4} style={{ marginTop: 0 }}>Sign in</Title>
            <Text type="secondary">Use your username or email address</Text>

            {status && <Alert type="success" message={status} showIcon style={{ marginTop: 16 }} />}

            <Form layout="vertical" style={{ marginTop: 24 }} onFinish={submit} requiredMark={false}>
                <Form.Item
                    label="Username or Email"
                    validateStatus={errors.login ? 'error' : ''}
                    help={errors.login}
                    required
                >
                    <Input
                        size="large"
                        value={data.login}
                        autoComplete="username"
                        autoFocus
                        onChange={(e) => setData('login', e.target.value)}
                    />
                </Form.Item>

                <Form.Item
                    label="Password"
                    validateStatus={errors.password ? 'error' : ''}
                    help={errors.password}
                    required
                >
                    <Input.Password
                        size="large"
                        value={data.password}
                        autoComplete="current-password"
                        onChange={(e) => setData('password', e.target.value)}
                    />
                </Form.Item>

                <Form.Item>
                    <Checkbox checked={data.remember} onChange={(e) => setData('remember', e.target.checked)}>
                        Remember me
                    </Checkbox>
                </Form.Item>

                <Space style={{ width: '100%', justifyContent: 'space-between' }}>
                    {canResetPassword && (
                        <Link href={route('password.request')}>
                            <Text type="secondary">Forgot password?</Text>
                        </Link>
                    )}
                    <Button type="primary" htmlType="submit" size="large" loading={processing}>
                        Log in
                    </Button>
                </Space>
            </Form>
        </GuestLayout>
    );
}
