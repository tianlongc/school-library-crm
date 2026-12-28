import CommunityReasonModal from '@/Components/CommunityReasonModal';
import PageHeader from '@/Components/PageHeader';
import StaffLayout from '@/Layouts/StaffLayout';
import { jsonRequest } from '@/Utils/jsonRequest';
import { getRequestErrorMessage } from '@/Utils/requestErrorMessage';
import { Head } from '@inertiajs/react';
import { Alert, App as AntdApp, Button, Card, Pagination, Space, Typography } from 'antd';
import { useState } from 'react';

export default function Reports({ reports }) {
    const { message } = AntdApp.useApp();
    const [queue, setQueue] = useState(reports);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState('');
    const [review, setReview] = useState(null);

    const loadReports = async (page = queue.current_page) => {
        setLoading(true);
        setError('');
        try {
            setQueue(await jsonRequest({
                url: route('staff.community.reports.index'),
                method: 'GET',
                params: { page },
            }));
        } catch (failure) {
            setError(getRequestErrorMessage(failure, 'Reports could not be loaded. Refresh to try again.'));
        } finally {
            setLoading(false);
        }
    };

    const resolveReport = async (note) => {
        await jsonRequest({
            url: route('staff.community.reports.resolve', review.report.id),
            method: 'POST',
            data: { decision: review.decision, note },
        });
        message.success('Report reviewed.');
        const page = queue.data.length === 1 && queue.current_page > 1
            ? queue.current_page - 1 : queue.current_page;
        setQueue((current) => ({
            ...current,
            data: current.data.filter((report) => report.id !== review.report.id),
            total: Math.max(0, current.total - 1),
        }));
        await loadReports(page);
    };

    return (
        <StaffLayout title="Community reports">
            <Head title="Community reports" />
            <PageHeader
                title="Community reports"
                description="Review reported posts and comments. Every decision requires a staff note."
                actions={<Button loading={loading} disabled={!!review} onClick={() => loadReports()}>Refresh reports</Button>}
            />
            {error && <Alert showIcon type="error" title={error} style={{ marginBottom: 16 }} />}
            <div aria-busy={loading}>
                {queue.data.length === 0 && (
                    <Typography.Paragraph>No open reports to review.</Typography.Paragraph>
                )}
                {queue.data.map((report) => (
                    <Card key={report.id} style={{ marginBottom: 16 }}>
                        <Typography.Title level={4}>
                            {report.community_post_comment_id ? 'Comment' : 'Post'} report #{report.id}
                        </Typography.Title>
                        <Typography.Paragraph type="secondary">
                            Reported by {report.reporter?.name ?? 'Deleted account'}
                        </Typography.Paragraph>
                        <Typography.Text strong>Report reason</Typography.Text>
                        <Typography.Paragraph style={{ whiteSpace: 'pre-wrap', overflowWrap: 'anywhere' }}>
                            {report.reason}
                        </Typography.Paragraph>
                        <Typography.Text strong>Reported content</Typography.Text>
                        <Typography.Paragraph style={{ whiteSpace: 'pre-wrap', overflowWrap: 'anywhere' }}>
                            {(report.community_post_comment_id ? report.comment?.body : report.post?.body)
                                ?? 'Content is no longer available.'}
                        </Typography.Paragraph>
                        <Space wrap>
                            <Button danger disabled={loading || !!review} onClick={() => setReview({ report, decision: 'hide' })}>
                                Hide content
                            </Button>
                            <Button disabled={loading || !!review} onClick={() => setReview({ report, decision: 'dismiss' })}>
                                Dismiss report
                            </Button>
                        </Space>
                    </Card>
                ))}
            </div>
            <Pagination
                current={queue.current_page}
                pageSize={queue.per_page}
                total={queue.total}
                showSizeChanger={false}
                disabled={loading || !!review}
                onChange={(page) => loadReports(page)}
            />
            {review && (
                <CommunityReasonModal
                    title={review.decision === 'hide' ? 'Hide reported content?' : 'Dismiss this report?'}
                    submitText={review.decision === 'hide' ? 'Hide content' : 'Dismiss report'}
                    label="Review note"
                    errorField="note"
                    onSubmit={resolveReport}
                    onCancel={() => setReview(null)}
                />
            )}
        </StaffLayout>
    );
}
