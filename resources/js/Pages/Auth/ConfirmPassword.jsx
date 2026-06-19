import GuestLayout from '@/Layouts/GuestLayout';
import { Head, useForm } from '@inertiajs/react';
import { Button, Form, Input, Typography } from 'antd';

const { Title, Text } = Typography;

export default function ConfirmPassword() {
    const { data, setData, post, processing, errors, reset } = useForm({
        password: '',
    });

    const submit = () => {
        post(route('password.confirm'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <GuestLayout>
            <Head title="Confirm Password" />

            <Title level={4} style={{ marginTop: 0 }}>Confirm password</Title>
            <Text type="secondary">
                This is a secure area. Please confirm your password before continuing.
            </Text>

            <Form layout="vertical" style={{ marginTop: 24 }} onFinish={submit} requiredMark={false}>
                <Form.Item
                    label="Password"
                    validateStatus={errors.password ? 'error' : ''}
                    help={errors.password}
                    required
                >
                    <Input.Password
                        size="large"
                        value={data.password}
                        autoFocus
                        onChange={(e) => setData('password', e.target.value)}
                    />
                </Form.Item>

                <Form.Item style={{ marginBottom: 0, textAlign: 'right' }}>
                    <Button type="primary" htmlType="submit" size="large" loading={processing}>
                        Confirm
                    </Button>
                </Form.Item>
            </Form>
        </GuestLayout>
    );
}
