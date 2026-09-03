import { formatCurrency } from '@/utils/format';
import { Descriptions, Table, Typography } from 'antd';

const bankColumns = [
    {
        title: 'Bank',
        dataIndex: 'label',
        key: 'label',
        render: (value, record) => (
            <Typography.Text strong={record.is_total}>
                {record.is_total ? 'Total' : value}
            </Typography.Text>
        ),
    },
    {
        title: 'Account Number',
        dataIndex: 'account_number',
        key: 'account_number',
        render: (value, record) => (
            <Typography.Text strong={record.is_total}>
                {record.is_total ? formatCurrency(record.amount) : value}
            </Typography.Text>
        ),
    },
];

const cashColumns = [
    {
        title: 'Item',
        dataIndex: 'label',
        key: 'label',
        render: (value, record) => (
            <Typography.Text strong={record.is_total}>
                {record.is_total ? 'Subtotal' : value}
            </Typography.Text>
        ),
    },
    {
        title: 'Amount',
        dataIndex: 'amount',
        key: 'amount',
        align: 'right',
        render: (value, record) => (
            <Typography.Text strong={record.is_total}>
                {formatCurrency(value)}
            </Typography.Text>
        ),
    },
];

export default function PayrollReportPaymentDetails({ payments = [], summary = null, compact = false }) {
    const bankPayments = payments.filter((payment) => payment.group === 'bank');
    const cashPayments = payments.filter((payment) => payment.group === 'cash');
    const hasSummary = summary && (
        summary.payment_total !== null && summary.payment_total !== undefined
    );

    if (!payments.length && !hasSummary) {
        return null;
    }

    const titleStyle = compact ? { marginBottom: 8, marginTop: 0 } : { marginTop: 24 };

    return (
        <div>
            {bankPayments.length > 0 && (
                <>
                    <Typography.Title level={compact ? 5 : 4} style={titleStyle}>
                        Via Bank Transfer
                    </Typography.Title>
                    <Table
                        size="small"
                        pagination={false}
                        dataSource={bankPayments}
                        columns={bankColumns}
                        rowKey={(record, index) => `bank-${index}`}
                        style={{ marginBottom: compact ? 12 : 16 }}
                    />
                </>
            )}

            {cashPayments.length > 0 && (
                <>
                    <Typography.Title level={compact ? 5 : 4} style={titleStyle}>
                        Via Cash
                    </Typography.Title>
                    <Table
                        size="small"
                        pagination={false}
                        dataSource={cashPayments}
                        columns={cashColumns}
                        rowKey={(record, index) => `cash-${index}`}
                        style={{ marginBottom: compact ? 12 : 16 }}
                    />
                </>
            )}

            {hasSummary && (
                <Descriptions
                    size="small"
                    column={compact ? 1 : 3}
                    bordered={!compact}
                    style={{ marginTop: compact ? 8 : 0 }}
                >
                    <Descriptions.Item label="Total Payment">
                        {formatCurrency(summary.payment_total)}
                    </Descriptions.Item>
                    <Descriptions.Item label="Total Salary">
                        {formatCurrency(summary.salary_total)}
                    </Descriptions.Item>
                    <Descriptions.Item label="Difference">
                        {formatCurrency(summary.payment_difference)}
                    </Descriptions.Item>
                </Descriptions>
            )}
        </div>
    );
}
