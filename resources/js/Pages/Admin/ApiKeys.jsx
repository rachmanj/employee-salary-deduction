import AppLayout from '@/Layouts/AppLayout';
import ConfirmModal from '@/Components/ConfirmModal';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Alert, Button, Card, DatePicker, Form, Input, Space, Table, Tag } from 'antd';
import { useState } from 'react';

export default function ApiKeys({ apiKeys }) {
    const { flash } = usePage().props;
    const [deleteTarget, setDeleteTarget] = useState(null);
    const form = useForm({ name: '', expires_at: '' });

    const submit = () => {
        form.post(route('admin.api-keys.store'), { onSuccess: () => form.reset() });
    };

    const columns = [
        { title: 'Name', dataIndex: 'name', key: 'name' },
        {
            title: 'Status',
            dataIndex: 'is_active',
            key: 'is_active',
            render: (v) => (v ? <Tag color="success">Active</Tag> : <Tag>Revoked</Tag>),
        },
        {
            title: 'Last Used',
            dataIndex: 'last_used_at',
            key: 'last_used_at',
            render: (v) => (v ? new Date(v).toLocaleString() : 'Never'),
        },
        {
            title: 'Expires',
            dataIndex: 'expires_at',
            key: 'expires_at',
            render: (v) => (v ? new Date(v).toLocaleString() : '-'),
        },
        {
            title: 'Actions',
            key: 'actions',
            render: (_, record) => (
                <Space>
                    <Button size="small" onClick={() => router.patch(route('admin.api-keys.update', record.id), { is_active: !record.is_active })}>
                        {record.is_active ? 'Revoke' : 'Activate'}
                    </Button>
                    <Button size="small" danger onClick={() => setDeleteTarget(record)}>Delete</Button>
                </Space>
            ),
        },
    ];

    return (
        <AppLayout title="API Keys">
            <Head title="API Keys" />

            {flash?.plain_key && (
                <Alert
                    type="warning"
                    showIcon
                    style={{ marginBottom: 16 }}
                    message="Copy this key now — it will not be shown again"
                    description={<code style={{ wordBreak: 'break-all' }}>{flash.plain_key}</code>}
                />
            )}

            <Card title="Generate API Key" style={{ marginBottom: 24, maxWidth: 480 }}>
                <Form layout="vertical" onFinish={submit}>
                    <Form.Item label="Key name" required>
                        <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} placeholder="Integration name" />
                    </Form.Item>
                    <Form.Item label="Expires at (optional)">
                        <DatePicker
                            showTime
                            style={{ width: '100%' }}
                            onChange={(_, dateString) => form.setData('expires_at', dateString)}
                        />
                    </Form.Item>
                    <Button type="primary" htmlType="submit" loading={form.processing}>Generate</Button>
                </Form>
            </Card>

            <Card title="API Keys">
                <Table rowKey="id" columns={columns} dataSource={apiKeys} pagination={false} scroll={{ x: true }} />
            </Card>

            <ConfirmModal
                open={!!deleteTarget}
                title="Delete API key?"
                message="External apps using this key will lose access."
                confirmLabel="Delete"
                onCancel={() => setDeleteTarget(null)}
                onConfirm={() => router.delete(route('admin.api-keys.destroy', deleteTarget.id), { onSuccess: () => setDeleteTarget(null) })}
            />
        </AppLayout>
    );
}
