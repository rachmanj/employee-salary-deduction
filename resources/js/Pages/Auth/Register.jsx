import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { Button, Form, Input, Space, Typography } from 'antd';

const { Title, Text } = Typography;

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit = () => {
        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <GuestLayout>
            <Head title="Register" />

            <Title level={4} style={{ marginTop: 0 }}>Create account</Title>
            <Text type="secondary">Register a new user account</Text>

            <Form layout="vertical" style={{ marginTop: 24 }} onFinish={submit} requiredMark={false}>
                <Form.Item
                    label="Name"
                    validateStatus={errors.name ? 'error' : ''}
                    help={errors.name}
                    required
                >
                    <Input
                        size="large"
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
                        size="large"
                        type="email"
                        value={data.email}
                        autoComplete="username"
                        onChange={(e) => setData('email', e.target.value)}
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
                        autoComplete="new-password"
                        onChange={(e) => setData('password', e.target.value)}
                    />
                </Form.Item>

                <Form.Item
                    label="Confirm Password"
                    validateStatus={errors.password_confirmation ? 'error' : ''}
                    help={errors.password_confirmation}
                    required
                >
                    <Input.Password
                        size="large"
                        value={data.password_confirmation}
                        autoComplete="new-password"
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                    />
                </Form.Item>

                <Space style={{ width: '100%', justifyContent: 'space-between' }}>
                    <Link href={route('login')}>
                        <Text type="secondary">Already registered?</Text>
                    </Link>
                    <Button type="primary" htmlType="submit" size="large" loading={processing}>
                        Register
                    </Button>
                </Space>
            </Form>
        </GuestLayout>
    );
}
