import { useForm } from '@inertiajs/react';
import { Button, Card, Form, Input, Space, Typography } from 'antd';
import { useRef } from 'react';

const { Title, Text } = Typography;

export default function UpdatePasswordForm() {
    const passwordInput = useRef(null);
    const currentPasswordInput = useRef(null);

    const { data, setData, errors, put, reset, processing, recentlySuccessful } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const updatePassword = () => {
        put(route('password.update'), {
            preserveScroll: true,
            onSuccess: () => reset(),
            onError: (errors) => {
                if (errors.password) {
                    reset('password', 'password_confirmation');
                    passwordInput.current?.focus();
                }

                if (errors.current_password) {
                    reset('current_password');
                    currentPasswordInput.current?.focus();
                }
            },
        });
    };

    return (
        <Card>
            <Title level={5} style={{ marginTop: 0 }}>Update Password</Title>
            <Text type="secondary">
                Ensure your account is using a long, random password to stay secure.
            </Text>

            <Form layout="vertical" style={{ marginTop: 24 }} onFinish={updatePassword} requiredMark={false}>
                <Form.Item
                    label="Current Password"
                    validateStatus={errors.current_password ? 'error' : ''}
                    help={errors.current_password}
                    required
                >
                    <Input.Password
                        ref={currentPasswordInput}
                        value={data.current_password}
                        autoComplete="current-password"
                        onChange={(e) => setData('current_password', e.target.value)}
                    />
                </Form.Item>

                <Form.Item
                    label="New Password"
                    validateStatus={errors.password ? 'error' : ''}
                    help={errors.password}
                    required
                >
                    <Input.Password
                        ref={passwordInput}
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
                        value={data.password_confirmation}
                        autoComplete="new-password"
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                    />
                </Form.Item>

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
