import AppLayout from '@/Layouts/AppLayout';
import { Head } from '@inertiajs/react';
import { Space } from 'antd';
import DeleteUserForm from './Partials/DeleteUserForm';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';

export default function Edit({ mustVerifyEmail, status }) {
    return (
        <AppLayout title="Profile">
            <Head title="Profile" />

            <Space direction="vertical" size="large" style={{ width: '100%', maxWidth: 640 }}>
                <UpdateProfileInformationForm mustVerifyEmail={mustVerifyEmail} status={status} />
                <UpdatePasswordForm />
                <DeleteUserForm />
            </Space>
        </AppLayout>
    );
}
