import AppLayout from '@/Layouts/AppLayout';
import ConfirmModal from '@/Components/ConfirmModal';
import PayrollReportGroupedTable from '@/Components/PayrollReportGroupedTable';
import PayrollReportPaymentDetails from '@/Components/PayrollReportPaymentDetails';
import PayrollReportPivotTable from '@/Components/PayrollReportPivotTable';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { Button, Card, Space, Typography } from 'antd';
import { useState } from 'react';

export default function Show({ report }) {
    const { auth } = usePage().props;
    const canManage = auth?.user?.permissions?.includes('payroll.manage') || auth?.user?.roles?.includes('admin');
    const [confirmOpen, setConfirmOpen] = useState(false);

    const periodLabel = `${String(report.period_month).padStart(2, '0')}/${report.period_year}`;
    const isPivotFormat = report.report_format === 'klasifikasi_by_project';
    const showPaymentDetails = (report.payments?.length ?? 0) > 0 || report.payment_total !== null;
    const paymentSummary = report.payment_total !== null
        ? {
            payment_total: report.payment_total,
            salary_total: report.salary_total,
            payment_difference: report.payment_difference,
        }
        : null;

    return (
        <AppLayout title="Payroll Report Detail">
            <Head title={`Report ${report.period_month}/${report.period_year}`} />

            <Card
                title={report.original_filename}
                extra={
                    <Space>
                        <span>Period: {periodLabel}</span>
                        <Link href={route('payroll-reports.index')}>
                            <Button size="small">Back to list</Button>
                        </Link>
                        {canManage && (
                            <Button size="small" danger onClick={() => setConfirmOpen(true)}>
                                Delete
                            </Button>
                        )}
                    </Space>
                }
            >
                {isPivotFormat ? (
                    <PayrollReportPivotTable lines={report.lines} />
                ) : (
                    <PayrollReportGroupedTable lines={report.lines} />
                )}

                {showPaymentDetails && (
                    <>
                        <Typography.Title level={4} style={{ marginTop: 24 }}>
                            Payment Details
                        </Typography.Title>
                        <PayrollReportPaymentDetails
                            payments={report.payments ?? []}
                            summary={paymentSummary}
                        />
                    </>
                )}
            </Card>

            <ConfirmModal
                open={confirmOpen}
                title="Delete payroll report?"
                message={`This will permanently delete the report for ${periodLabel} (${report.original_filename}) and remove it from the dashboard.`}
                confirmLabel="Delete"
                onCancel={() => setConfirmOpen(false)}
                onConfirm={() =>
                    router.delete(route('payroll-reports.destroy', report.id), {
                        onSuccess: () => setConfirmOpen(false),
                    })
                }
            />
        </AppLayout>
    );
}
