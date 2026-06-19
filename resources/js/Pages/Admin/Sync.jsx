import AppLayout from '@/Layouts/AppLayout';
import { Head, router } from '@inertiajs/react';
import { Alert, App, Button, Card, Col, Input, Row, Space, Table, Tabs, Tag, Typography } from 'antd';
import { useState } from 'react';

const { Text } = Typography;

const resourceCards = [
    { key: 'employees', label: 'Employees' },
    { key: 'projects', label: 'Projects' },
    { key: 'departments', label: 'Departments' },
];

const formatSyncedAt = (value) => (value ? new Date(value).toLocaleString() : '-');

export default function Sync({
    employeeCount,
    projectCount,
    departmentCount,
    lastSync,
    logs,
    heroConfigured,
    filters = {},
    employees,
    projects,
    departments,
}) {
    const { message } = App.useApp();
    const [syncing, setSyncing] = useState(null);
    const [activeTab, setActiveTab] = useState(filters.tab || 'employees');

    const counts = {
        employees: employeeCount,
        projects: projectCount,
        departments: departmentCount,
    };

    const sync = (resource = null) => {
        setSyncing(resource ?? 'all');
        router.post(
            route('admin.sync.store'),
            { resource },
            {
                preserveScroll: true,
                onSuccess: (page) => {
                    const flash = page.props.flash;
                    if (flash?.error) {
                        message.error(flash.error);
                    } else if (flash?.success) {
                        message.success(flash.success);
                    }
                },
                onError: (errors) => {
                    const text = errors.resource || errors.message || 'Sync request failed.';
                    message.error(text);
                },
                onFinish: () => setSyncing(null),
            },
        );
    };

    const navigate = (params) => {
        router.get(
            route('admin.sync.index'),
            { ...filters, tab: activeTab, ...params },
            { preserveState: true, preserveScroll: true },
        );
    };

    const paginationConfig = (paginator, pageParam) => ({
        current: paginator.current_page,
        pageSize: paginator.per_page,
        total: paginator.total,
        showSizeChanger: false,
        onChange: (page) => navigate({ [pageParam]: page }),
    });

    const logColumns = [
        { title: 'Resource', dataIndex: 'resource', key: 'resource' },
        {
            title: 'Status',
            dataIndex: 'status',
            key: 'status',
            render: (status) => (
                <Tag color={status === 'success' ? 'success' : status === 'failed' ? 'error' : 'processing'}>
                    {status}
                </Tag>
            ),
        },
        { title: 'Records', dataIndex: 'records_synced', key: 'records_synced' },
        { title: 'Message', dataIndex: 'message', key: 'message', ellipsis: true },
        {
            title: 'Finished',
            dataIndex: 'finished_at',
            key: 'finished_at',
            render: formatSyncedAt,
        },
    ];

    const employeeColumns = [
        { title: 'NIK', dataIndex: 'nik', key: 'nik' },
        { title: 'Full Name', dataIndex: 'fullname', key: 'fullname' },
        { title: 'Position', dataIndex: 'position_name', key: 'position_name', render: (v) => v || '-' },
        { title: 'Department', dataIndex: 'department_name', key: 'department_name', render: (v) => v || '-' },
        { title: 'Project Code', dataIndex: 'project_code', key: 'project_code', render: (v) => v || '-' },
        {
            title: 'Status',
            dataIndex: 'is_active',
            key: 'is_active',
            render: (active) => <Tag color={active ? 'success' : 'default'}>{active ? 'Active' : 'Inactive'}</Tag>,
        },
        {
            title: 'Last Synced',
            dataIndex: 'synced_at',
            key: 'synced_at',
            render: formatSyncedAt,
        },
    ];

    const projectColumns = [
        { title: 'Code', dataIndex: 'project_code', key: 'project_code' },
        { title: 'Name', dataIndex: 'project_name', key: 'project_name' },
        {
            title: 'Status',
            dataIndex: 'project_status',
            key: 'project_status',
            render: (active) => <Tag color={active ? 'success' : 'default'}>{active ? 'Active' : 'Inactive'}</Tag>,
        },
        {
            title: 'Last Synced',
            dataIndex: 'synced_at',
            key: 'synced_at',
            render: formatSyncedAt,
        },
    ];

    const departmentColumns = [
        { title: 'Name', dataIndex: 'department_name', key: 'department_name' },
        {
            title: 'Status',
            dataIndex: 'department_status',
            key: 'department_status',
            render: (active) => <Tag color={active ? 'success' : 'default'}>{active ? 'Active' : 'Inactive'}</Tag>,
        },
        {
            title: 'Last Synced',
            dataIndex: 'synced_at',
            key: 'synced_at',
            render: formatSyncedAt,
        },
    ];

    const tabItems = [
        {
            key: 'employees',
            label: `Employees (${employeeCount})`,
            children: (
                <Space direction="vertical" size="middle" style={{ width: '100%' }}>
                    <Input.Search
                        allowClear
                        placeholder="Search by NIK or name"
                        defaultValue={filters.emp_search || ''}
                        onSearch={(value) => navigate({ emp_search: value || undefined, emp_page: 1 })}
                        style={{ maxWidth: 320 }}
                    />
                    <Table
                        rowKey="id"
                        size="small"
                        columns={employeeColumns}
                        dataSource={employees.data}
                        pagination={paginationConfig(employees, 'emp_page')}
                        scroll={{ x: true }}
                    />
                </Space>
            ),
        },
        {
            key: 'projects',
            label: `Projects (${projectCount})`,
            children: (
                <Table
                    rowKey="id"
                    size="small"
                    columns={projectColumns}
                    dataSource={projects.data}
                    pagination={paginationConfig(projects, 'proj_page')}
                    scroll={{ x: true }}
                />
            ),
        },
        {
            key: 'departments',
            label: `Departments (${departmentCount})`,
            children: (
                <Table
                    rowKey="id"
                    size="small"
                    columns={departmentColumns}
                    dataSource={departments.data}
                    pagination={paginationConfig(departments, 'dept_page')}
                    scroll={{ x: true }}
                />
            ),
        },
    ];

    return (
        <AppLayout title="HERO Sync">
            <Head title="HERO Sync" />

            {!heroConfigured && (
                <Alert
                    type="warning"
                    showIcon
                    message="HERO API is not configured"
                    description="Set HERO_API_URL and HERO_API_KEY in your .env file, then try again."
                    style={{ marginBottom: 24 }}
                />
            )}

            <Row gutter={[16, 16]} style={{ marginBottom: 24 }}>
                {resourceCards.map(({ key, label }) => (
                    <Col xs={24} md={8} key={key}>
                        <Card
                            title={label}
                            actions={[
                                <Button
                                    type="primary"
                                    key="sync"
                                    htmlType="button"
                                    loading={syncing === key}
                                    disabled={syncing !== null && syncing !== key}
                                    onClick={() => sync(key)}
                                >
                                    Sync Now
                                </Button>,
                            ]}
                        >
                            <p>
                                Records: <Text strong>{counts[key]}</Text>
                            </p>
                            <Text type="secondary">
                                Last sync:{' '}
                                {lastSync[key]?.finished_at
                                    ? new Date(lastSync[key].finished_at).toLocaleString()
                                    : 'Never'}
                            </Text>
                        </Card>
                    </Col>
                ))}
            </Row>

            <Space style={{ marginBottom: 16 }}>
                <Button
                    htmlType="button"
                    onClick={() => sync()}
                    loading={syncing === 'all'}
                    disabled={syncing !== null && syncing !== 'all'}
                >
                    Sync All
                </Button>
            </Space>

            <Card title="Recent Logs" style={{ marginBottom: 24 }}>
                <Table rowKey="id" columns={logColumns} dataSource={logs} pagination={false} scroll={{ x: true }} />
            </Card>

            <Card title="Synced Data">
                <Tabs
                    activeKey={activeTab}
                    items={tabItems}
                    onChange={(key) => {
                        setActiveTab(key);
                        navigate({ tab: key });
                    }}
                />
            </Card>
        </AppLayout>
    );
}
