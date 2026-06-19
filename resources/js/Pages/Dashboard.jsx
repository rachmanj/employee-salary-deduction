import AppLayout from '@/Layouts/AppLayout';
import { formatCurrency } from '@/utils/format';
import { Head, router } from '@inertiajs/react';
import {
    Button,
    Card,
    Checkbox,
    Col,
    InputNumber,
    Row,
    Select,
    Space,
    Statistic,
    Table,
    Tabs,
} from 'antd';
import { useEffect, useMemo, useState } from 'react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Legend,
    Line,
    LineChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

const PROJECT_LINE_COLORS = [
    '#52c41a',
    '#fa8c16',
    '#eb2f96',
    '#722ed1',
    '#13c2c2',
    '#faad14',
    '#2f54eb',
    '#a0d911',
];

const formatCount = (value) => Number(value || 0).toLocaleString('id-ID');

const monthLabel = (monthNumber) =>
    monthNumber ? new Date(2000, monthNumber - 1, 1).toLocaleString('en-US', { month: 'short' }) : '';

const OPTIONAL_COLUMNS = [
    { key: 'salary', label: 'Salary' },
    { key: 'compensation', label: 'Compensation' },
    { key: 'tax', label: 'Tax' },
];

export default function Dashboard({
    year,
    month,
    projectMonthlyTotals,
    projectMonthlyEmployeeCounts,
    trackedProjectCodes,
    projectBreakdown,
    stats,
    selectedReport,
}) {
    const [filters, setFilters] = useState({ year, month, projects: [] });
    const [activeTab, setActiveTab] = useState('yearly');
    const [tableProjectFilter, setTableProjectFilter] = useState([]);
    const [visibleOptionalColumns, setVisibleOptionalColumns] = useState(['salary', 'compensation', 'tax']);

    useEffect(() => {
        setTableProjectFilter([]);
    }, [selectedReport?.id]);

    const applyFilters = () => {
        router.get(route('dashboard'), filters, { preserveState: true });
    };

    const reportProjectOptions = useMemo(() => {
        if (!selectedReport?.lines) {
            return [];
        }

        return [...new Set(selectedReport.lines.map((line) => line.project_code).filter(Boolean))]
            .sort()
            .map((code) => ({ value: code, label: code }));
    }, [selectedReport?.lines]);

    const filteredReportLines = useMemo(() => {
        if (!selectedReport?.lines) {
            return [];
        }

        if (tableProjectFilter.length === 0) {
            return selectedReport.lines;
        }

        return selectedReport.lines.filter((line) => tableProjectFilter.includes(line.project_code));
    }, [selectedReport?.lines, tableProjectFilter]);

    const lineColumns = useMemo(() => {
        const columns = [
            { title: 'Project', dataIndex: 'project_code', key: 'project_code' },
            { title: 'Classification', dataIndex: 'classification', key: 'classification' },
            { title: 'Jumlah', dataIndex: 'employee_count', key: 'employee_count', align: 'right', render: (v) => formatCount(v) },
        ];

        if (visibleOptionalColumns.includes('salary')) {
            columns.push({ title: 'Salary', dataIndex: 'salary', key: 'salary', align: 'right', render: (v) => formatCurrency(v) });
        }
        if (visibleOptionalColumns.includes('compensation')) {
            columns.push({ title: 'Compensation', dataIndex: 'compensation', key: 'compensation', align: 'right', render: (v) => formatCurrency(v) });
        }
        if (visibleOptionalColumns.includes('tax')) {
            columns.push({ title: 'Tax', dataIndex: 'tax', key: 'tax', align: 'right', render: (v) => formatCurrency(v) });
        }

        columns.push({ title: 'Total', dataIndex: 'total', key: 'total', align: 'right', render: (v) => formatCurrency(v) });

        return columns;
    }, [visibleOptionalColumns]);

    const selectedMonthLabel = month ? `${monthLabel(month)} ${year}` : 'Latest';

    const yearlyStats = (
        <Row gutter={[16, 16]} style={{ marginBottom: 24 }}>
            <Col xs={24} sm={12} lg={8}>
                <Card>
                    <Statistic title={`YTD Total (${year})`} value={formatCurrency(stats.ytdTotal)} />
                </Card>
            </Col>
            <Col xs={24} sm={12} lg={8}>
                <Card>
                    <Statistic title={`Reports ${year}`} value={stats.reportCount} />
                </Card>
            </Col>
            <Col xs={24} sm={12} lg={8}>
                <Card>
                    <Statistic title="Projects" value={stats.projectCount} />
                </Card>
            </Col>
        </Row>
    );

    const monthlyStats = (
        <Row gutter={[16, 16]} style={{ marginBottom: 24 }}>
            <Col xs={24} sm={12} lg={8}>
                <Card>
                    <Statistic title={`Total (${selectedMonthLabel})`} value={formatCurrency(stats.selectedMonthTotal)} />
                </Card>
            </Col>
            <Col xs={24} sm={12} lg={8}>
                <Card>
                    <Statistic title={`Jumlah Karyawan (${selectedMonthLabel})`} value={formatCount(stats.selectedMonthEmployeeCount)} />
                </Card>
            </Col>
            <Col xs={24} sm={12} lg={8}>
                <Card>
                    <Statistic title="Projects in Report" value={projectBreakdown.length} />
                </Card>
            </Col>
        </Row>
    );

    const yearlyCharts = (
        <>
            <Row gutter={[16, 16]} style={{ marginBottom: 24 }}>
                <Col xs={24} xl={12}>
                    <Card title={`Monthly Salary Total (${year})`}>
                        <div style={{ height: 288 }}>
                            <ResponsiveContainer width="100%" height="100%">
                                <LineChart data={projectMonthlyTotals}>
                                    <CartesianGrid strokeDasharray="3 3" />
                                    <XAxis dataKey="label" />
                                    <YAxis tickFormatter={(v) => `${(v / 1e9).toFixed(1)}B`} />
                                    <Tooltip formatter={(v) => formatCurrency(v)} />
                                    <Legend />
                                    <Line type="monotone" dataKey="total" stroke="#1677ff" name="Total" strokeWidth={3} dot={{ r: 4 }} activeDot={{ r: 6 }} />
                                    {trackedProjectCodes.map((projectCode, index) => (
                                        <Line
                                            key={projectCode}
                                            type="monotone"
                                            dataKey={projectCode}
                                            stroke={PROJECT_LINE_COLORS[index % PROJECT_LINE_COLORS.length]}
                                            name={projectCode}
                                            strokeWidth={2}
                                            dot={{ r: 3 }}
                                            activeDot={{ r: 5 }}
                                        />
                                    ))}
                                </LineChart>
                            </ResponsiveContainer>
                        </div>
                    </Card>
                </Col>
                <Col xs={24} xl={12}>
                    <Card title={`Monthly Jumlah Karyawan (${year})`}>
                        <div style={{ height: 288 }}>
                            <ResponsiveContainer width="100%" height="100%">
                                <LineChart data={projectMonthlyEmployeeCounts}>
                                    <CartesianGrid strokeDasharray="3 3" />
                                    <XAxis dataKey="label" />
                                    <YAxis tickFormatter={(v) => formatCount(v)} />
                                    <Tooltip formatter={(v) => formatCount(v)} />
                                    <Legend />
                                    <Line type="monotone" dataKey="total" stroke="#1677ff" name="Total" strokeWidth={3} dot={{ r: 4 }} activeDot={{ r: 6 }} />
                                    {trackedProjectCodes.map((projectCode, index) => (
                                        <Line
                                            key={`emp-${projectCode}`}
                                            type="monotone"
                                            dataKey={projectCode}
                                            stroke={PROJECT_LINE_COLORS[index % PROJECT_LINE_COLORS.length]}
                                            name={projectCode}
                                            strokeWidth={2}
                                            dot={{ r: 3 }}
                                            activeDot={{ r: 5 }}
                                        />
                                    ))}
                                </LineChart>
                            </ResponsiveContainer>
                        </div>
                    </Card>
                </Col>
            </Row>
        </>
    );

    const monthlyCharts = (
        <>
            <Row gutter={[16, 16]} style={{ marginBottom: 24 }}>
                <Col xs={24} xl={12}>
                    <Card title={`Per-Project Breakdown (${selectedMonthLabel})`}>
                        <div style={{ height: 288 }}>
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={projectBreakdown}>
                                    <CartesianGrid strokeDasharray="3 3" />
                                    <XAxis dataKey="project_code" />
                                    <YAxis tickFormatter={(v) => `${(v / 1e9).toFixed(1)}B`} />
                                    <Tooltip formatter={(v) => formatCurrency(v)} />
                                    <Legend />
                                    <Bar dataKey="salary" fill="#52c41a" name="Salary" />
                                    <Bar dataKey="total" fill="#1677ff" name="Total" />
                                </BarChart>
                            </ResponsiveContainer>
                        </div>
                    </Card>
                </Col>
                <Col xs={24} xl={12}>
                    <Card title={`Per-Project Jumlah Karyawan (${selectedMonthLabel})`}>
                        <div style={{ height: 288 }}>
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={projectBreakdown}>
                                    <CartesianGrid strokeDasharray="3 3" />
                                    <XAxis dataKey="project_code" />
                                    <YAxis tickFormatter={(v) => formatCount(v)} />
                                    <Tooltip formatter={(v) => formatCount(v)} />
                                    <Legend />
                                    <Bar dataKey="employee_count" fill="#722ed1" name="Jumlah Karyawan" />
                                </BarChart>
                            </ResponsiveContainer>
                        </div>
                    </Card>
                </Col>
            </Row>

            {selectedReport && (
                <Card
                    title={`Report ${selectedReport.period_month}/${selectedReport.period_year}`}
                    extra={
                        <Space wrap>
                            <Select
                                allowClear
                                mode="multiple"
                                placeholder="Filter by project"
                                style={{ minWidth: 200 }}
                                value={tableProjectFilter}
                                onChange={setTableProjectFilter}
                                options={reportProjectOptions}
                                maxTagCount="responsive"
                            />
                            <Checkbox.Group
                                value={visibleOptionalColumns}
                                onChange={setVisibleOptionalColumns}
                                options={OPTIONAL_COLUMNS.map((col) => ({ label: col.label, value: col.key }))}
                            />
                        </Space>
                    }
                >
                    <Table
                        rowKey="id"
                        columns={lineColumns}
                        dataSource={filteredReportLines}
                        pagination={{ pageSize: 20, showSizeChanger: true, showTotal: (total) => `${total} rows` }}
                        scroll={{ x: true }}
                    />
                </Card>
            )}
        </>
    );

    return (
        <AppLayout title="Dashboard">
            <Head title="Dashboard" />

            <Card style={{ marginBottom: 24 }}>
                <Space wrap align="end">
                    <div>
                        <div style={{ marginBottom: 4 }}>Year</div>
                        <InputNumber
                            value={filters.year}
                            onChange={(v) => setFilters({ ...filters, year: v })}
                            style={{ width: 120 }}
                        />
                    </div>
                    {activeTab === 'monthly' && (
                        <div>
                            <div style={{ marginBottom: 4 }}>Month</div>
                            <Select
                                allowClear
                                placeholder="Latest"
                                style={{ width: 120 }}
                                value={filters.month || undefined}
                                onChange={(v) => setFilters({ ...filters, month: v || null })}
                                options={Array.from({ length: 12 }, (_, i) => ({
                                    value: i + 1,
                                    label: String(i + 1),
                                }))}
                            />
                        </div>
                    )}
                    <Button type="primary" onClick={applyFilters}>
                        Apply
                    </Button>
                </Space>
            </Card>

            <Tabs
                activeKey={activeTab}
                onChange={setActiveTab}
                items={[
                    {
                        key: 'yearly',
                        label: 'Yearly',
                        children: (
                            <>
                                {yearlyStats}
                                {yearlyCharts}
                            </>
                        ),
                    },
                    {
                        key: 'monthly',
                        label: 'Monthly',
                        children: (
                            <>
                                {monthlyStats}
                                {monthlyCharts}
                            </>
                        ),
                    },
                ]}
            />
        </AppLayout>
    );
}
