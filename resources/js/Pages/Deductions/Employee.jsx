import AppLayout from '@/Layouts/AppLayout';
import { formatCurrency, typeTagColor } from '@/utils/format';
import { Head } from '@inertiajs/react';
import { Card, Descriptions, Progress, Space, Table, Tag } from 'antd';

export default function Employee({ employee, deductionsByType, typeLabels }) {
    const columns = [
        { title: 'Category', dataIndex: ['category', 'name'], key: 'category' },
        { title: 'Amount', dataIndex: 'amount', key: 'amount', render: (v) => formatCurrency(v) },
        {
            title: 'Progress',
            key: 'progress',
            render: (_, record) => (
                <Space>
                    <Progress percent={Math.round((record.paid_installments / record.total_installments) * 100)} size="small" style={{ width: 120 }} />
                    <span>{record.paid_installments}/{record.total_installments}</span>
                </Space>
            ),
        },
        {
            title: 'Period',
            key: 'period',
            render: (_, record) => `${String(record.period_month).padStart(2, '0')}/${record.period_year}`,
        },
        { title: 'Notes', dataIndex: 'notes', key: 'notes', render: (v) => v || '-' },
    ];

    return (
        <AppLayout title={`Deductions - ${employee.fullname}`}>
            <Head title={`${employee.nik} Deductions`} />

            <Card style={{ marginBottom: 16 }}>
                <Descriptions title={employee.fullname} column={{ xs: 1, sm: 2 }}>
                    <Descriptions.Item label="NIK">{employee.nik}</Descriptions.Item>
                    <Descriptions.Item label="Project">{employee.project_code || '-'}</Descriptions.Item>
                    <Descriptions.Item label="Position">{employee.position_name || '-'}</Descriptions.Item>
                </Descriptions>
            </Card>

            {Object.entries(typeLabels).map(([type, label]) => {
                const items = deductionsByType[type] || [];
                if (!items.length) return null;

                return (
                    <Card key={type} title={<Space><Tag color={typeTagColor[type]}>{label}</Tag></Space>} style={{ marginBottom: 16 }}>
                        <Table rowKey="id" columns={columns} dataSource={items} pagination={false} scroll={{ x: true }} />
                    </Card>
                );
            })}
        </AppLayout>
    );
}
