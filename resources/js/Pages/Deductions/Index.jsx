import AppLayout from '@/Layouts/AppLayout';
import ConfirmModal from '@/Components/ConfirmModal';
import { formatCurrency, typeTagColor } from '@/utils/format';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Button, Card, Col, Form, Input, InputNumber, Modal, Progress, Row, Select, Space, Table, Tag, Typography, theme } from 'antd';
import { useMemo, useState } from 'react';

const { Text } = Typography;

export default function Index({ deductions, categories, typeLabels, filters, employees }) {
    const { auth } = usePage().props;
    const canManage = auth?.user?.permissions?.includes('deductions.manage') || auth?.user?.roles?.includes('admin');
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [filterForm] = Form.useForm();
    const { token } = theme.useToken();

    const employeeOptions = useMemo(
        () =>
            employees.map((e) => ({
                value: e.id,
                label: `${e.nik} - ${e.fullname}`,
                nik: e.nik,
                fullname: e.fullname,
                project_code: e.project_code,
                department_name: e.department_name,
            })),
        [employees],
    );

    const resolveEmployee = (option) =>
        employeeOptions.find((e) => e.value === option.value) ?? option;

    const renderEmployeeRow = (option) => {
        const employee = resolveEmployee(option);

        return (
            <div
                style={{
                    display: 'grid',
                    gridTemplateColumns: '72px 1fr 72px 1fr',
                    gap: 8,
                    alignItems: 'center',
                }}
            >
                <Text type="secondary">{employee.nik}</Text>
                <Text ellipsis>{employee.fullname}</Text>
                <Text type="secondary">{employee.project_code || '-'}</Text>
                <Text type="secondary" ellipsis>
                    {employee.department_name || '-'}
                </Text>
            </div>
        );
    };

    const form = useForm({
        employee_id: '',
        deduction_category_id: '',
        amount: '',
        total_installments: 1,
        paid_installments: 0,
        period_month: new Date().getMonth() + 1,
        period_year: new Date().getFullYear(),
        notes: '',
    });

    const openCreate = () => {
        setEditing(null);
        form.reset();
        setModalOpen(true);
    };

    const openEdit = (deduction) => {
        setEditing(deduction);
        form.setData({
            employee_id: deduction.employee_id,
            deduction_category_id: deduction.deduction_category_id,
            amount: deduction.amount,
            total_installments: deduction.total_installments,
            paid_installments: deduction.paid_installments,
            period_month: deduction.period_month,
            period_year: deduction.period_year,
            notes: deduction.notes || '',
        });
        setModalOpen(true);
    };

    const submit = () => {
        if (editing) {
            form.put(route('deductions.update', editing.id), { onSuccess: () => setModalOpen(false) });
        } else {
            form.post(route('deductions.store'), { onSuccess: () => setModalOpen(false) });
        }
    };

    const applyFilters = (values) => {
        router.get(route('deductions.index'), values, { preserveState: true });
    };

    const columns = [
        {
            title: 'NIK',
            dataIndex: ['employee', 'nik'],
            key: 'nik',
            render: (nik) => <Link href={route('employees.deductions', nik)}>{nik}</Link>,
        },
        { title: 'Employee', dataIndex: ['employee', 'fullname'], key: 'fullname' },
        {
            title: 'Category',
            key: 'category',
            render: (_, record) => (
                <Tag color={typeTagColor[record.category.type]}>{record.category.name}</Tag>
            ),
        },
        { title: 'Amount', dataIndex: 'amount', key: 'amount', render: (v) => formatCurrency(v) },
        {
            title: 'Installments',
            key: 'installments',
            render: (_, record) => (
                <Space>
                    <Progress
                        percent={Math.round((record.paid_installments / record.total_installments) * 100)}
                        size="small"
                        style={{ width: 100 }}
                    />
                    <span>{record.paid_installments}/{record.total_installments}</span>
                </Space>
            ),
        },
        {
            title: 'Period',
            key: 'period',
            render: (_, record) => `${String(record.period_month).padStart(2, '0')}/${record.period_year}`,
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
        <AppLayout title="Deductions">
            <Head title="Deductions" />

            <Card style={{ marginBottom: 16 }}>
                <Form form={filterForm} layout="inline" onFinish={applyFilters} initialValues={filters}>
                    <Form.Item name="nik"><Input placeholder="NIK" allowClear /></Form.Item>
                    <Form.Item name="search"><Input placeholder="Name" allowClear /></Form.Item>
                    <Form.Item name="type">
                        <Select placeholder="All types" allowClear style={{ width: 160 }}
                            options={Object.entries(typeLabels).map(([k, v]) => ({ value: k, label: v }))}
                        />
                    </Form.Item>
                    <Form.Item><Button type="primary" htmlType="submit">Filter</Button></Form.Item>
                </Form>
            </Card>

            <Card
                extra={
                    <Space>
                        <Button href={route('deductions.export', filters)}>Export Excel</Button>
                        <Button href={route('deductions.imports.index')}>Import History</Button>
                        {canManage && <Button href={route('deductions.import')}>Import Excel</Button>}
                        {canManage && <Button type="primary" onClick={openCreate}>Add Deduction</Button>}
                    </Space>
                }
            >
                <Table rowKey="id" columns={columns} dataSource={deductions.data} pagination={{ total: deductions.total, pageSize: deductions.per_page }} scroll={{ x: true }} />
            </Card>

            <Modal
                title={editing ? 'Edit Deduction' : 'Add Deduction'}
                open={modalOpen}
                onCancel={() => setModalOpen(false)}
                onOk={submit}
                confirmLoading={form.processing}
                okText="Save"
                width={640}
            >
                <Form layout="vertical" style={{ marginTop: 16 }}>
                    <Form.Item label="Employee" required>
                        <Select
                            showSearch
                            value={form.data.employee_id || undefined}
                            onChange={(v) => form.setData('employee_id', v)}
                            options={employeeOptions}
                            placeholder="Select employee"
                            popupMatchSelectWidth={560}
                            listHeight={320}
                            filterOption={(input, option) => {
                                const employee = resolveEmployee(option);
                                const q = input.toLowerCase();
                                return [
                                    employee.label,
                                    employee.nik,
                                    employee.fullname,
                                    employee.project_code,
                                    employee.department_name,
                                ]
                                    .filter(Boolean)
                                    .some((value) => value.toLowerCase().includes(q));
                            }}
                            optionRender={renderEmployeeRow}
                            labelRender={(option) => {
                                const employee = resolveEmployee(option);
                                return `${employee.nik} - ${employee.fullname} (${employee.project_code || '-'})`;
                            }}
                            dropdownRender={(menu) => (
                                <>
                                    <div
                                        style={{
                                            display: 'grid',
                                            gridTemplateColumns: '72px 1fr 72px 1fr',
                                            gap: 8,
                                            padding: '8px 12px',
                                            fontWeight: 600,
                                            borderBottom: `1px solid ${token.colorBorderSecondary}`,
                                        }}
                                    >
                                        <span>NIK</span>
                                        <span>Name</span>
                                        <span>Project</span>
                                        <span>Department</span>
                                    </div>
                                    {menu}
                                </>
                            )}
                        />
                    </Form.Item>
                    <Form.Item label="Category" required>
                        <Select
                            value={form.data.deduction_category_id || undefined}
                            onChange={(v) => form.setData('deduction_category_id', v)}
                            options={categories.map((c) => ({ value: c.id, label: c.name }))}
                            placeholder="Select category"
                        />
                    </Form.Item>
                    <Form.Item label="Amount" required>
                        <InputNumber style={{ width: '100%' }} value={form.data.amount} onChange={(v) => form.setData('amount', v)} />
                    </Form.Item>
                    <Row gutter={12}>
                        <Col span={12}>
                            <Form.Item label="Total installments">
                                <InputNumber style={{ width: '100%' }} value={form.data.total_installments} onChange={(v) => form.setData('total_installments', v)} />
                            </Form.Item>
                        </Col>
                        <Col span={12}>
                            <Form.Item label="Paid">
                                <InputNumber style={{ width: '100%' }} value={form.data.paid_installments} onChange={(v) => form.setData('paid_installments', v)} />
                            </Form.Item>
                        </Col>
                    </Row>
                    <Row gutter={12}>
                        <Col span={12}>
                            <Form.Item label="Month">
                                <InputNumber style={{ width: '100%' }} min={1} max={12} value={form.data.period_month} onChange={(v) => form.setData('period_month', v)} />
                            </Form.Item>
                        </Col>
                        <Col span={12}>
                            <Form.Item label="Year">
                                <InputNumber style={{ width: '100%' }} value={form.data.period_year} onChange={(v) => form.setData('period_year', v)} />
                            </Form.Item>
                        </Col>
                    </Row>
                    <Form.Item label="Notes">
                        <Input.TextArea rows={2} value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} />
                    </Form.Item>
                </Form>
            </Modal>

            <ConfirmModal
                open={!!deleteTarget}
                title="Delete deduction?"
                message="This action cannot be undone."
                confirmLabel="Delete"
                onCancel={() => setDeleteTarget(null)}
                onConfirm={() => router.delete(route('deductions.destroy', deleteTarget.id), { onSuccess: () => setDeleteTarget(null) })}
            />
        </AppLayout>
    );
}
