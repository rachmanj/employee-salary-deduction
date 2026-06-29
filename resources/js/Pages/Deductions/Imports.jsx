import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { Button, Card, Popconfirm, Space, Table, Tag } from 'antd';

export default function ImportsPage({ imports }) {
    const { auth } = usePage().props;
    const canManage = auth?.user?.permissions?.includes('deductions.manage') || auth?.user?.roles?.includes('admin');

    const columns = [
        {
            title: 'Category',
            key: 'category',
            render: (_, record) => record.category?.name ?? '-',
        },
        {
            title: 'Period',
            key: 'period',
            render: (_, record) => `${String(record.period_month).padStart(2, '0')}/${record.period_year}`,
        },
        { title: 'Imported', dataIndex: 'row_count', key: 'row_count' },
        {
            title: 'Skipped',
            dataIndex: 'skipped_count',
            key: 'skipped_count',
            render: (v) => (v > 0 ? <Tag color="orange">{v}</Tag> : v),
        },
        { title: 'File', dataIndex: 'original_filename', key: 'original_filename', ellipsis: true },
        {
            title: 'Imported By',
            key: 'importer',
            render: (_, record) => record.importer?.name ?? '-',
        },
        {
            title: 'Date',
            dataIndex: 'created_at',
            key: 'created_at',
            render: (v) => new Date(v).toLocaleString(),
        },
        ...(canManage
            ? [{
                title: 'Actions',
                key: 'actions',
                render: (_, record) => (
                    <Popconfirm
                        title="Undo this import?"
                        description="All deductions from this batch will be deleted."
                        okText="Undo"
                        okButtonProps={{ danger: true }}
                        onConfirm={() => router.delete(route('deductions.imports.undo', record.id))}
                    >
                        <Button size="small" danger>Undo</Button>
                    </Popconfirm>
                ),
            }]
            : []),
    ];

    return (
        <AppLayout title="Deduction Import History">
            <Head title="Deduction Import History" />

            <Card
                extra={
                    <Space>
                        <Link href={route('deductions.index')}>Deductions</Link>
                        {canManage && (
                            <Button type="primary" href={route('deductions.import')}>
                                Import Excel
                            </Button>
                        )}
                    </Space>
                }
            >
                <Table
                    rowKey="id"
                    columns={columns}
                    dataSource={imports.data}
                    pagination={{ total: imports.total, pageSize: imports.per_page }}
                    scroll={{ x: true }}
                />
            </Card>
        </AppLayout>
    );
}
