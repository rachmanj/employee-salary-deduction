import AppLayout from '@/Layouts/AppLayout';
import ConfirmModal from '@/Components/ConfirmModal';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { Button, Card, Space, Table } from 'antd';
import { useState } from 'react';

export default function Index({ reports }) {
    const { auth } = usePage().props;
    const canManage = auth?.user?.permissions?.includes('payroll.manage') || auth?.user?.roles?.includes('admin');
    const [deleteTarget, setDeleteTarget] = useState(null);

    const periodLabel = (record) =>
        `${String(record.period_month).padStart(2, '0')}/${record.period_year}`;

    const columns = [
        {
            title: 'Period',
            key: 'period',
            render: (_, record) => periodLabel(record),
        },
        { title: 'Filename', dataIndex: 'original_filename', key: 'original_filename' },
        { title: 'Uploaded By', dataIndex: ['uploader', 'name'], key: 'uploader', render: (v) => v || '-' },
        {
            title: 'Uploaded At',
            dataIndex: 'uploaded_at',
            key: 'uploaded_at',
            render: (v) => new Date(v).toLocaleString(),
        },
        {
            title: 'Actions',
            key: 'actions',
            render: (_, record) => (
                <Space>
                    <Link href={route('payroll-reports.show', record.id)}>
                        <Button size="small">View</Button>
                    </Link>
                    {canManage && (
                        <Button size="small" danger onClick={() => setDeleteTarget(record)}>
                            Delete
                        </Button>
                    )}
                </Space>
            ),
        },
    ];

    return (
        <AppLayout title="Payroll Reports">
            <Head title="Payroll Reports" />

            <Card extra={<Link href={route('payroll-reports.create')}><Button type="primary">Upload Report</Button></Link>}>
                <Table rowKey="id" columns={columns} dataSource={reports.data} pagination={{ total: reports.total, pageSize: reports.per_page }} />
            </Card>

            <ConfirmModal
                open={!!deleteTarget}
                title="Delete payroll report?"
                message={
                    deleteTarget
                        ? `This will permanently delete the report for ${periodLabel(deleteTarget)} (${deleteTarget.original_filename}) and remove it from the dashboard.`
                        : ''
                }
                confirmLabel="Delete"
                onCancel={() => setDeleteTarget(null)}
                onConfirm={() =>
                    router.delete(route('payroll-reports.destroy', deleteTarget.id), {
                        onSuccess: () => setDeleteTarget(null),
                    })
                }
            />
        </AppLayout>
    );
}
