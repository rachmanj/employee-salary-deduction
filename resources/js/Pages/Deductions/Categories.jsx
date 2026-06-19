import AppLayout from '@/Layouts/AppLayout';
import ConfirmModal from '@/Components/ConfirmModal';
import { typeTagColor } from '@/utils/format';
import { Head, router, useForm } from '@inertiajs/react';
import { Button, Card, Checkbox, Form, Input, InputNumber, Modal, Select, Space, Table, Tag } from 'antd';
import { useState } from 'react';

export default function Categories({ categories, typeLabels }) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);

    const form = useForm({
        name: '',
        type: 'on_slip',
        sort_order: 0,
        is_active: true,
    });

    const openCreate = () => {
        setEditing(null);
        form.reset();
        setModalOpen(true);
    };

    const openEdit = (category) => {
        setEditing(category);
        form.setData({
            name: category.name,
            type: category.type,
            sort_order: category.sort_order,
            is_active: category.is_active,
        });
        setModalOpen(true);
    };

    const submit = () => {
        if (editing) {
            form.put(route('deduction-categories.update', editing.id), { onSuccess: () => setModalOpen(false) });
        } else {
            form.post(route('deduction-categories.store'), { onSuccess: () => setModalOpen(false) });
        }
    };

    const columns = [
        { title: 'Name', dataIndex: 'name', key: 'name' },
        {
            title: 'Type',
            key: 'type',
            render: (_, record) => <Tag color={typeTagColor[record.type]}>{typeLabels[record.type]}</Tag>,
        },
        { title: 'Order', dataIndex: 'sort_order', key: 'sort_order' },
        {
            title: 'Status',
            dataIndex: 'is_active',
            key: 'is_active',
            render: (v) => (v ? <Tag color="success">Active</Tag> : <Tag>Inactive</Tag>),
        },
        {
            title: 'Actions',
            key: 'actions',
            render: (_, record) => (
                <Space>
                    <Button size="small" onClick={() => openEdit(record)}>Edit</Button>
                    <Button size="small" danger onClick={() => setDeleteTarget(record)}>Delete</Button>
                </Space>
            ),
        },
    ];

    return (
        <AppLayout title="Deduction Categories">
            <Head title="Categories" />

            <Card extra={<Button type="primary" onClick={openCreate}>Add Category</Button>}>
                <Table rowKey="id" columns={columns} dataSource={categories} pagination={false} />
            </Card>

            <Modal
                title={editing ? 'Edit Category' : 'Add Category'}
                open={modalOpen}
                onCancel={() => setModalOpen(false)}
                onOk={submit}
                confirmLoading={form.processing}
                okText="Save"
            >
                <Form layout="vertical" style={{ marginTop: 16 }}>
                    <Form.Item label="Name" required>
                        <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                    </Form.Item>
                    <Form.Item label="Type">
                        <Select
                            value={form.data.type}
                            onChange={(v) => form.setData('type', v)}
                            options={Object.entries(typeLabels).map(([k, v]) => ({ value: k, label: v }))}
                        />
                    </Form.Item>
                    <Form.Item label="Sort order">
                        <InputNumber style={{ width: '100%' }} value={form.data.sort_order} onChange={(v) => form.setData('sort_order', v)} />
                    </Form.Item>
                    {editing && (
                        <Checkbox checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)}>
                            Active
                        </Checkbox>
                    )}
                </Form>
            </Modal>

            <ConfirmModal
                open={!!deleteTarget}
                title="Delete category?"
                message="Categories with deductions may fail to delete."
                confirmLabel="Delete"
                onCancel={() => setDeleteTarget(null)}
                onConfirm={() => router.delete(route('deduction-categories.destroy', deleteTarget.id), { onSuccess: () => setDeleteTarget(null) })}
            />
        </AppLayout>
    );
}
