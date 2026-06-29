import AppLayout from '@/Layouts/AppLayout';
import { formatCurrency } from '@/utils/format';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Alert, Button, Card, Col, Form, InputNumber, Row, Select, Space, Table, Tag, Typography, Upload } from 'antd';
import { InboxOutlined } from '@ant-design/icons';
import { useState } from 'react';

const { Text } = Typography;

export default function ImportPage({ categories }) {
    const { flash } = usePage().props;
    const preview = flash?.preview;
    const previewMeta = flash?.previewMeta;
    const [fileList, setFileList] = useState([]);

    const form = useForm({
        file: null,
        deduction_category_id: previewMeta?.deduction_category_id || '',
        period_month: previewMeta?.period_month || new Date().getMonth() + 1,
        period_year: previewMeta?.period_year || new Date().getFullYear(),
    });

    const previewForm = useForm({
        file: null,
        deduction_category_id: form.data.deduction_category_id,
        period_month: form.data.period_month,
        period_year: form.data.period_year,
    });

    const syncFormFields = (field, value) => {
        previewForm.setData(field, value);
        form.setData(field, value);
    };

    const submitPreview = () => {
        previewForm.post(route('deductions.import.preview'), { forceFormData: true });
    };

    const submitUpload = () => {
        form.post(route('deductions.import.store'), { forceFormData: true });
    };

    const previewColumns = [
        { title: 'NIK', dataIndex: 'nik', key: 'nik' },
        { title: 'Employee', dataIndex: 'employee_name', key: 'employee_name', render: (v) => v || '-' },
        {
            title: 'Amount',
            dataIndex: 'amount',
            key: 'amount',
            render: (v, record) => (record.status === 'valid' ? formatCurrency(v) : v ?? '-'),
        },
        {
            title: 'Status',
            dataIndex: 'status',
            key: 'status',
            render: (status, record) => (
                <Space direction="vertical" size={0}>
                    <Tag color={status === 'valid' ? 'green' : 'red'}>{status === 'valid' ? 'Valid' : 'Skipped'}</Tag>
                    {record.reason && <Text type="secondary" style={{ fontSize: 12 }}>{record.reason}</Text>}
                </Space>
            ),
        },
    ];

    return (
        <AppLayout title="Import Deductions">
            <Head title="Import Deductions" />

            <Card style={{ maxWidth: 1200 }}>
                <Space style={{ marginBottom: 16 }}>
                    <Link href={route('deductions.index')}>Back to Deductions</Link>
                    <Link href={route('deductions.imports.index')}>Import History</Link>
                </Space>

                <Form layout="vertical">
                    <Form.Item label="Category" required>
                        <Select
                            placeholder="Select category"
                            value={previewForm.data.deduction_category_id || undefined}
                            onChange={(v) => syncFormFields('deduction_category_id', v)}
                            options={categories.map((c) => ({ value: c.id, label: c.name }))}
                        />
                    </Form.Item>
                    <Row gutter={16}>
                        <Col span={12}>
                            <Form.Item label="Month">
                                <InputNumber
                                    min={1}
                                    max={12}
                                    style={{ width: '100%' }}
                                    value={previewForm.data.period_month}
                                    onChange={(v) => syncFormFields('period_month', v)}
                                />
                            </Form.Item>
                        </Col>
                        <Col span={12}>
                            <Form.Item label="Year">
                                <InputNumber
                                    style={{ width: '100%' }}
                                    value={previewForm.data.period_year}
                                    onChange={(v) => syncFormFields('period_year', v)}
                                />
                            </Form.Item>
                        </Col>
                    </Row>
                    <Form.Item label="Excel file" required extra="Columns: NIK, Amount (optional header row)">
                        <Upload.Dragger
                            accept=".xlsx,.xls,.csv"
                            maxCount={1}
                            fileList={fileList}
                            beforeUpload={(file) => {
                                setFileList([file]);
                                previewForm.setData('file', file);
                                form.setData('file', file);
                                return false;
                            }}
                            onRemove={() => {
                                setFileList([]);
                                previewForm.setData('file', null);
                                form.setData('file', null);
                            }}
                        >
                            <p className="ant-upload-drag-icon"><InboxOutlined /></p>
                            <p className="ant-upload-text">Click or drag deduction file here</p>
                        </Upload.Dragger>
                    </Form.Item>
                    <Button
                        type="primary"
                        onClick={submitPreview}
                        loading={previewForm.processing}
                        disabled={!previewForm.data.file || !previewForm.data.deduction_category_id}
                    >
                        Preview
                    </Button>
                </Form>

                {previewMeta && (
                    <Alert
                        style={{ marginTop: 24 }}
                        type="info"
                        showIcon
                        message={`${previewMeta.valid_count} valid, ${previewMeta.skipped_count} skipped (${previewMeta.total_count} total rows)`}
                        description={`Category: ${previewMeta.category_name} · Period: ${String(previewMeta.period_month).padStart(2, '0')}/${previewMeta.period_year} · File: ${previewMeta.filename}`}
                    />
                )}

                {preview?.length > 0 && (
                    <div style={{ marginTop: 24 }}>
                        <Table
                            rowKey={(record, index) => `${record.nik}-${index}`}
                            columns={previewColumns}
                            dataSource={preview}
                            pagination={{ pageSize: 20 }}
                            scroll={{ x: true }}
                            size="small"
                        />
                        <Space style={{ marginTop: 16 }}>
                            <Button type="primary" onClick={submitUpload} loading={form.processing}>
                                Confirm Import
                            </Button>
                        </Space>
                    </div>
                )}
            </Card>
        </AppLayout>
    );
}
