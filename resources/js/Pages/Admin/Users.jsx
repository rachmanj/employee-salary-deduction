import AppLayout from '@/Layouts/AppLayout';
import ConfirmModal from '@/Components/ConfirmModal';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Button, Card, Form, Input, Modal, Select, Space, Table, Tag } from 'antd';
import { useMemo, useState } from 'react';

export default function Users({ users, roles, projects }) {
    const { auth } = usePage().props;
    const [createOpen, setCreateOpen] = useState(false);
    const [editTarget, setEditTarget] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);

    const createForm = useForm({
        name: '',
        username: '',
        email: '',
        password: '',
        project_code: '',
        role: roles[0] ?? '',
    });

    const editForm = useForm({
        name: '',
        username: '',
        email: '',
        password: '',
        project_code: '',
        role: '',
    });

    const roleOptions = useMemo(
        () => roles.map((role) => ({ value: role, label: role.replace(/_/g, ' ') })),
        [roles]
    );

    const projectOptions = useMemo(
        () => projects.map((project) => ({
            value: project.project_code,
            label: `${project.project_code} — ${project.project_name}`,
        })),
        [projects]
    );

    const openEdit = (user) => {
        editForm.setData({
            name: user.name,
            username: user.username,
            email: user.email,
            password: '',
            project_code: user.project_code ?? '',
            role: user.roles[0] ?? '',
        });
        setEditTarget(user);
    };

    const submitCreate = () => {
        createForm.post(route('admin.users.store'), {
            onSuccess: () => {
                createForm.reset();
                setCreateOpen(false);
            },
        });
    };

    const submitEdit = () => {
        editForm.put(route('admin.users.update', editTarget.id), {
            onSuccess: () => {
                editForm.reset();
                setEditTarget(null);
            },
        });
    };

    const canEdit = (user) => !user.is_super_admin || auth?.user?.id === user.id;

    const columns = [
        { title: 'Name', dataIndex: 'name', key: 'name' },
        { title: 'Username', dataIndex: 'username', key: 'username' },
        { title: 'Email', dataIndex: 'email', key: 'email', render: (v) => v || '-' },
        { title: 'Project', dataIndex: 'project_code', key: 'project_code', render: (v) => v || '-' },
        {
            title: 'Role',
            dataIndex: 'roles',
            key: 'roles',
            render: (roles) => (
                <Tag color={roles[0] === 'super_admin' ? 'gold' : 'blue'}>
                    {(roles[0] || 'none').replace(/_/g, ' ')}
                </Tag>
            ),
        },
        {
            title: 'Actions',
            key: 'actions',
            render: (_, record) => (
                <Space>
                    {canEdit(record) && (
                        <Button size="small" onClick={() => openEdit(record)}>Edit</Button>
                    )}
                    {!record.is_super_admin && (
                        <Button size="small" danger onClick={() => setDeleteTarget(record)}>Delete</Button>
                    )}
                </Space>
            ),
        },
    ];

    return (
        <AppLayout title="Users & Roles">
            <Head title="Users & Roles" />

            <Card
                title="Users"
                extra={
                    <Button type="primary" onClick={() => setCreateOpen(true)}>
                        Add User
                    </Button>
                }
            >
                <Table rowKey="id" columns={columns} dataSource={users} pagination={false} scroll={{ x: true }} />
            </Card>

            <Modal
                title="Add User"
                open={createOpen}
                onCancel={() => setCreateOpen(false)}
                onOk={submitCreate}
                okText="Create"
                confirmLoading={createForm.processing}
                destroyOnClose
            >
                <Form layout="vertical">
                    <Form.Item label="Name" required>
                        <Input value={createForm.data.name} onChange={(e) => createForm.setData('name', e.target.value)} />
                    </Form.Item>
                    <Form.Item label="Username" required>
                        <Input value={createForm.data.username} onChange={(e) => createForm.setData('username', e.target.value)} />
                    </Form.Item>
                    <Form.Item label="Email">
                        <Input type="email" value={createForm.data.email} onChange={(e) => createForm.setData('email', e.target.value)} placeholder="Optional" />
                    </Form.Item>
                    <Form.Item label="Password" required>
                        <Input.Password value={createForm.data.password} onChange={(e) => createForm.setData('password', e.target.value)} />
                    </Form.Item>
                    <Form.Item label="Project">
                        <Select
                            allowClear
                            showSearch
                            optionFilterProp="label"
                            placeholder="Select project"
                            value={createForm.data.project_code || undefined}
                            options={projectOptions}
                            onChange={(value) => createForm.setData('project_code', value ?? '')}
                            style={{ width: '100%' }}
                        />
                    </Form.Item>
                    <Form.Item label="Role" required>
                        <Select
                            value={createForm.data.role}
                            options={roleOptions}
                            onChange={(value) => createForm.setData('role', value)}
                            style={{ width: '100%' }}
                        />
                    </Form.Item>
                </Form>
            </Modal>

            <Modal
                title={`Edit User — ${editTarget?.name ?? ''}`}
                open={!!editTarget}
                onCancel={() => setEditTarget(null)}
                onOk={submitEdit}
                okText="Save"
                confirmLoading={editForm.processing}
                destroyOnClose
            >
                <Form layout="vertical">
                    <Form.Item label="Name" required>
                        <Input value={editForm.data.name} onChange={(e) => editForm.setData('name', e.target.value)} />
                    </Form.Item>
                    <Form.Item label="Username" required>
                        <Input value={editForm.data.username} onChange={(e) => editForm.setData('username', e.target.value)} />
                    </Form.Item>
                    <Form.Item label="Email">
                        <Input type="email" value={editForm.data.email} onChange={(e) => editForm.setData('email', e.target.value)} placeholder="Optional" />
                    </Form.Item>
                    <Form.Item label="New Password" extra="Leave blank to keep current password">
                        <Input.Password value={editForm.data.password} onChange={(e) => editForm.setData('password', e.target.value)} />
                    </Form.Item>
                    <Form.Item label="Project">
                        <Select
                            allowClear
                            showSearch
                            optionFilterProp="label"
                            placeholder="Select project"
                            value={editForm.data.project_code || undefined}
                            options={projectOptions}
                            onChange={(value) => editForm.setData('project_code', value ?? '')}
                            style={{ width: '100%' }}
                        />
                    </Form.Item>
                    <Form.Item label="Role" required>
                        <Select
                            value={editForm.data.role}
                            options={roleOptions}
                            onChange={(value) => editForm.setData('role', value)}
                            disabled={editTarget?.is_super_admin}
                            style={{ width: '100%' }}
                        />
                    </Form.Item>
                </Form>
            </Modal>

            <ConfirmModal
                open={!!deleteTarget}
                title="Delete user?"
                message={`Remove ${deleteTarget?.name}? This cannot be undone.`}
                confirmLabel="Delete"
                onCancel={() => setDeleteTarget(null)}
                onConfirm={() => router.delete(route('admin.users.destroy', deleteTarget.id), { onSuccess: () => setDeleteTarget(null) })}
            />
        </AppLayout>
    );
}
