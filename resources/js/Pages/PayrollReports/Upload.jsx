import AppLayout from '@/Layouts/AppLayout';
import PayrollReportGroupedTable from '@/Components/PayrollReportGroupedTable';
import PayrollReportPaymentDetails from '@/Components/PayrollReportPaymentDetails';
import PayrollReportPivotTable from '@/Components/PayrollReportPivotTable';
import { Head, useForm, usePage } from '@inertiajs/react';
import { Alert, Button, Card, Col, Form, InputNumber, Row, Space, Upload } from 'antd';
import { InboxOutlined } from '@ant-design/icons';
import { useState } from 'react';

export default function UploadPage() {
    const { flash } = usePage().props;
    const preview = flash?.preview;
    const previewMeta = flash?.previewMeta;
    const previewPayments = flash?.previewPayments ?? [];
    const previewSummary = flash?.previewSummary ?? null;
    const [fileList, setFileList] = useState([]);

    const form = useForm({
        file: null,
        period_month: previewMeta?.period_month || new Date().getMonth() + 1,
        period_year: previewMeta?.period_year || new Date().getFullYear(),
    });

    const previewForm = useForm({
        file: null,
        period_month: form.data.period_month,
        period_year: form.data.period_year,
    });

    const submitPreview = () => {
        previewForm.post(route('payroll-reports.preview'), { forceFormData: true });
    };

    const submitUpload = () => {
        form.post(route('payroll-reports.store'), { forceFormData: true });
    };

    const isPivotFormat = previewMeta?.report_format === 'klasifikasi_by_project';
    const bankCount = previewPayments.filter((payment) => payment.group === 'bank').length;
    const cashCount = previewPayments.filter((payment) => payment.group === 'cash').length;

    return (
        <AppLayout title="Upload Payroll Report">
            <Head title="Upload Payroll Report" />

            <Card style={{ maxWidth: 1200 }}>
                <Form layout="vertical">
                    <Row gutter={16}>
                        <Col span={12}>
                            <Form.Item label="Month">
                                <InputNumber
                                    min={1}
                                    max={12}
                                    style={{ width: '100%' }}
                                    value={previewForm.data.period_month}
                                    onChange={(v) => {
                                        previewForm.setData('period_month', v);
                                        form.setData('period_month', v);
                                    }}
                                />
                            </Form.Item>
                        </Col>
                        <Col span={12}>
                            <Form.Item label="Year">
                                <InputNumber
                                    style={{ width: '100%' }}
                                    value={previewForm.data.period_year}
                                    onChange={(v) => {
                                        previewForm.setData('period_year', v);
                                        form.setData('period_year', v);
                                    }}
                                />
                            </Form.Item>
                        </Col>
                    </Row>
                    <Form.Item label="Excel file" required>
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
                            <p className="ant-upload-text">Click or drag payroll report file here</p>
                        </Upload.Dragger>
                    </Form.Item>
                    <Button onClick={submitPreview} loading={previewForm.processing}>Preview</Button>
                </Form>

                {preview?.length > 0 && (
                    <div style={{ marginTop: 24 }}>
                        {isPivotFormat ? (
                            <PayrollReportPivotTable lines={preview} />
                        ) : (
                            <PayrollReportGroupedTable lines={preview} />
                        )}

                        {previewPayments.length > 0 && (
                            <div style={{ marginTop: 24 }}>
                                <Alert
                                    type="info"
                                    showIcon
                                    message={`Payment details detected: ${previewPayments.length} items (${bankCount} bank, ${cashCount} cash)`}
                                    style={{ marginBottom: 16 }}
                                />
                                <PayrollReportPaymentDetails
                                    payments={previewPayments}
                                    summary={previewSummary}
                                    compact
                                />
                            </div>
                        )}

                        <Space style={{ marginTop: 16 }}>
                            <Button type="primary" onClick={submitUpload} loading={form.processing}>Confirm Upload</Button>
                        </Space>
                    </div>
                )}
            </Card>
        </AppLayout>
    );
}
