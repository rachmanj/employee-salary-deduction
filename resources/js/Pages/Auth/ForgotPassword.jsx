import GuestLayout from '@/Layouts/GuestLayout';
import { Head, useForm } from '@inertiajs/react';
import { Alert, Button, Form, Input, Typography } from 'antd';

const { Title, Text } = Typography;

export default function ForgotPassword({ status }) {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    const submit = () => {
        post(route('password.email'));
    };

    return (
        <GuestLayout>
            <Head title="Forgot Password" />

            <Title level={4} style={{ marginTop: 0 }}>Forgot password</Title>
            <Text type="secondary">
                Enter your email and we will send you a password reset link.
            </Text>

            {status && <Alert type="success" message={status} showIcon style={{ marginTop: 16 }} />}

            <Form layout="vertical" style={{ marginTop: 24 }} onFinish={submit} requiredMark={false}>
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
                        autoFocus
                        onChange={(e) => setData('email', e.target.value)}
                    />
                </Form.Item>

                <Form.Item style={{ marginBottom: 0, textAlign: 'right' }}>
                    <Button type="primary" htmlType="submit" size="large" loading={processing}>
                        Email Password Reset Link
                    </Button>
                </Form.Item>
            </Form>
        </GuestLayout>
    );
}
