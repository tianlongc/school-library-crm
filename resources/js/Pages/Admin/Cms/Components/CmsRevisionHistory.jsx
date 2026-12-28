import { jsonRequest } from '@/Utils/jsonRequest';
import { getRequestErrorMessage } from '@/Utils/requestErrorMessage';
import { Alert, App as AntdApp, Button, Modal, Pagination, Typography } from 'antd';
import { useEffect, useState } from 'react';

export default function CmsRevisionHistory({ canRestore, onRestore, onClose }) {
    const { modal } = AntdApp.useApp();
    const [history, setHistory] = useState({ data: [], current_page: 1, total: 0, per_page: 20 });
    const [loading, setLoading] = useState(true);
    const [restoring, setRestoring] = useState(false);
    const [error, setError] = useState('');

    const load = async (page = 1) => {
        setLoading(true);
        setError('');
        try {
            setHistory(await jsonRequest({ url: route('admin.cms.revisions.index'), params: { page } }));
        } catch (failure) {
            setError(getRequestErrorMessage(failure, 'Revision history could not be loaded. Try again.'));
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => { void load(); }, []);

    const restore = (revision) => {
        modal.confirm({
            title: `Restore version ${revision.version} to the draft?`,
            content: 'Your current draft will be saved in history first. Review the restored draft before publishing it.',
            okText: 'Restore draft',
            async onOk() {
                setRestoring(true);
                setError('');
                try {
                    await onRestore(revision);
                    onClose();
                } catch (failure) {
                    setError(getRequestErrorMessage(failure, 'This revision could not be restored. Try again.'));
                    throw failure;
                } finally {
                    setRestoring(false);
                }
            },
        });
    };

    return (
        <Modal open title="Revision history" footer={null} onCancel={onClose} closable={!restoring}
            keyboard={!restoring} mask={{ closable: !restoring }}>
            {error && <Alert showIcon type="error" title={error} style={{ marginBottom: 16 }} />}
            <Button loading={loading} disabled={restoring} onClick={() => load(history.current_page)}>Refresh history</Button>
            <div aria-busy={loading}>
                {!loading && !error && history.data.length === 0 && <Typography.Paragraph>No previous revisions yet.</Typography.Paragraph>}
                {history.data.map((revision) => (
                    <div key={revision.id} style={{ marginBlock: 16 }}>
                        <Typography.Text strong>Version {revision.version} · {revision.kind}</Typography.Text>
                        <Typography.Paragraph type="secondary">
                            {new Intl.DateTimeFormat('en-MY', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(revision.created_at))}
                        </Typography.Paragraph>
                        <Button disabled={!canRestore || loading || restoring} onClick={() => restore(revision)}>Restore to draft</Button>
                    </div>
                ))}
            </div>
            <Pagination current={history.current_page} pageSize={history.per_page} total={history.total}
                showSizeChanger={false} disabled={loading || restoring} onChange={(page) => load(page)} />
        </Modal>
    );
}
