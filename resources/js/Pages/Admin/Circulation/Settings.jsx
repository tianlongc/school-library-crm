import PageHeader from '@/Components/PageHeader';
import StaffLayout from '@/Layouts/StaffLayout';
import { jsonRequest } from '@/Utils/jsonRequest';
import { getRequestErrorMessage } from '@/Utils/requestErrorMessage';
import { Head } from '@inertiajs/react';
import { Alert, App as AntdApp, Button, Card, Form, InputNumber, Pagination, Typography } from 'antd';
import { useState } from 'react';

const fields = [
    { name: 'max_outstanding_loans', label: 'Maximum outstanding loans', min: 1, max: 1000,
        help: 'Leave blank for no limit. Pending returns count until staff confirms receipt.' },
    { name: 'loan_period_days', label: 'Loan period (days)', min: 1, max: 365,
        help: 'Used for member borrowing and the suggested staff due date. Staff can select another future date.' },
    { name: 'renewal_period_days', label: 'Renewal extension (days)', min: 1, max: 365,
        help: 'Added to the current due date when staff renews an eligible loan.' },
    { name: 'max_renewals', label: 'Maximum renewals per loan', min: 0, max: 20,
        help: 'Set to zero to disable renewals.' },
];

export default function Settings({ settings: initialSettings, history: initialHistory }) {
    const { message } = AntdApp.useApp();
    const [form] = Form.useForm();
    const [settings, setSettings] = useState(initialSettings);
    const [history, setHistory] = useState(initialHistory);
    const [saving, setSaving] = useState(false);
    const [historyLoading, setHistoryLoading] = useState(false);
    const [error, setError] = useState('');
    const [historyError, setHistoryError] = useState('');
    const [conflicted, setConflicted] = useState(false);

    const save = async (values) => {
        if (saving || conflicted) {
            return;
        }
        setSaving(true);
        setError('');
        try {
            const payload = await jsonRequest({
                url: route('admin.circulation.update'), method: 'POST',
                data: { ...values, max_outstanding_loans: values.max_outstanding_loans ?? null, expected_version: settings.version },
            });
            setSettings(payload.settings);
            form.setFieldsValue(payload.settings);
            setHistory(payload.history);
            setHistoryError('');
            message.success(payload.message);
        } catch (failure) {
            if (failure.status === 409) {
                setConflicted(true);
                setError('Another administrator changed these rules. Reload before saving. Your unsaved changes will be lost.');
            } else if (failure.status === 422 && failure.errors) {
                form.setFields(Object.entries(failure.errors).map(([name, errors]) => ({
                    name, errors: Array.isArray(errors) ? errors : [errors],
                })));
            } else {
                setError(getRequestErrorMessage(failure, 'Rules could not be saved. Try again.'));
            }
        } finally {
            setSaving(false);
        }
    };

    const loadHistory = async (page = history.current_page) => {
        setHistoryLoading(true);
        setHistoryError('');
        try {
            setHistory(await jsonRequest({ url: route('admin.circulation.history'), params: { page } }));
        } catch (failure) {
            setHistoryError(getRequestErrorMessage(failure, 'Change history could not be loaded. Try again.'));
        } finally {
            setHistoryLoading(false);
        }
    };

    return (
        <StaffLayout title="Circulation rules">
            <Head title="Circulation rules" />
            <PageHeader title="Circulation rules" description="Set school-wide borrowing and renewal limits. Changes apply to future operations; existing due dates stay unchanged." />
            <Card style={{ maxWidth: 760, marginBottom: 24 }}>
                <Typography.Title level={2}>Borrowing and renewals</Typography.Title>
                {error && <Alert showIcon type="error" title={error} style={{ marginBottom: 16 }}
                    action={conflicted ? <Button onClick={() => window.location.reload()}>Reload rules</Button> : undefined} />}
                <Form form={form} name="circulation-rules" layout="vertical" initialValues={initialSettings}
                    disabled={saving || conflicted} onFinish={save}>
                    {fields.map((field) => (
                        <Form.Item key={field.name} name={field.name} label={field.label} extra={field.help}
                            rules={[{ required: field.name !== 'max_outstanding_loans', type: 'integer', min: field.min, max: field.max,
                                message: `Enter a whole number from ${field.min} to ${field.max}.` }]}>
                            <InputNumber min={field.min} max={field.max} precision={0} style={{ width: '100%' }}
                                placeholder={field.name === 'max_outstanding_loans' ? 'No limit' : undefined} />
                        </Form.Item>
                    ))}
                    <Button type="primary" htmlType="submit" loading={saving} disabled={historyLoading || conflicted}>Save circulation rules</Button>
                </Form>
            </Card>
            <Card style={{ maxWidth: 760 }}>
                <Typography.Title level={2}>Change history</Typography.Title>
                <Button loading={historyLoading} disabled={saving} onClick={() => loadHistory()}>Refresh history</Button>
                {historyError && <Alert showIcon type="error" title={historyError} style={{ marginTop: 16 }} />}
                <div aria-busy={historyLoading}>
                    {history.data.length === 0 && <Typography.Paragraph style={{ marginTop: 16 }}>No rule changes yet. Saved changes will show the administrator, time, and previous values here.</Typography.Paragraph>}
                    {history.data.map((change) => (
                        <div key={change.id} style={{ marginBlock: 24 }}>
                            <Typography.Text strong>Version {change.version} · {change.changed_by?.name ?? 'Deleted account'}</Typography.Text>
                            <Typography.Paragraph type="secondary">
                                {new Intl.DateTimeFormat('en-MY', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(change.created_at))}
                            </Typography.Paragraph>
                            {fields.filter((field) => change.old_values[field.name] !== change.new_values[field.name]).map((field) => (
                                <Typography.Paragraph key={field.name}>
                                    {field.label}: {change.old_values[field.name] ?? 'No limit'} → {change.new_values[field.name] ?? 'No limit'}
                                </Typography.Paragraph>
                            ))}
                        </div>
                    ))}
                </div>
                <Pagination current={history.current_page} pageSize={history.per_page} total={history.total}
                    showSizeChanger={false} disabled={historyLoading || saving} onChange={(page) => loadHistory(page)} />
            </Card>
        </StaffLayout>
    );
}
