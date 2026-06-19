import { useForm } from '@inertiajs/react';
import { Button, Card, Form, Input, Modal, Typography } from 'antd';
import { useState } from 'react';

const { Title, Paragraph } = Typography;

export default function DeleteUserForm() {
    const [confirmingUserDeletion, setConfirmingUserDeletion] = useState(false);

    const { data, setData, delete: destroy, processing, reset, errors, clearErrors } = useForm({
        password: '',
    });

    const confirmUserDeletion = () => {
        setConfirmingUserDeletion(true);
    };

    const deleteUser = () => {
        destroy(route('profile.destroy'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
            onFinish: () => reset(),
        });
    };

    const closeModal = () => {
        setConfirmingUserDeletion(false);
        clearErrors();
        reset();
    };

    return (
        <Card>
            <Title level={5} style={{ marginTop: 0 }}>Delete Account</Title>
            <Paragraph type="secondary">
                Once your account is deleted, all of its resources and data will be permanently deleted.
                Before deleting your account, please download any data or information that you wish to retain.
            </Paragraph>

            <Button danger type="primary" onClick={confirmUserDeletion}>
                Delete Account
            </Button>

            <Modal
                title="Delete account"
                open={confirmingUserDeletion}
                onCancel={closeModal}
                onOk={deleteUser}
                okText="Delete Account"
                okButtonProps={{ danger: true, loading: processing }}
                cancelButtonProps={{ disabled: processing }}
            >
                <Paragraph>
                    Are you sure you want to delete your account? Once your account is deleted, all of
                    its resources and data will be permanently deleted. Please enter your password to confirm.
                </Paragraph>

                <Form layout="vertical" requiredMark={false}>
                    <Form.Item
                        validateStatus={errors.password ? 'error' : ''}
                        help={errors.password}
                        required
                    >
                        <Input.Password
                            placeholder="Password"
                            value={data.password}
                            autoFocus
                            onChange={(e) => setData('password', e.target.value)}
                            onPressEnter={deleteUser}
                        />
                    </Form.Item>
                </Form>
            </Modal>
        </Card>
    );
}
