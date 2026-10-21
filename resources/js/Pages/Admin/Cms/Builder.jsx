import PageHeader from '@/Components/PageHeader';
import StaffLayout from '@/Layouts/StaffLayout';
import { normalizeCmsDocument } from '@/Utils/cmsPageDocument';
import { jsonRequest } from '@/Utils/jsonRequest';
import { getRequestErrorMessage } from '@/Utils/requestErrorMessage';
import { useCmsContentAutosave } from '@/Utils/useCmsContentAutosave';
import { CheckCircleFilled, CloudSyncOutlined, EyeOutlined } from '@ant-design/icons';
import { Head } from '@inertiajs/react';
import { Alert, App as AntdApp, Button, Flex, Typography } from 'antd';
import { useState } from 'react';
import CmsPageBuilder from './Components/CmsPageBuilder';
import CmsRevisionHistory from './Components/CmsRevisionHistory';

const autosaveLabels = {
    error: { label: 'Autosave failed' },
    idle: { label: 'All changes saved' },
    pending: { label: 'Unsaved changes' },
    saved: { label: 'Draft saved' },
    saving: { label: 'Saving draft…' },
};

export default function Builder({ bookOptions = [], page }) {
    const { message, modal } = AntdApp.useApp();
    const [content, setContent] = useState(() => normalizeCmsDocument(page.draft_content));
    const [publishedContent, setPublishedContent] = useState(() => normalizeCmsDocument(page.published_content));
    const [publishedAt, setPublishedAt] = useState(page.published_at);
    const [publishing, setPublishing] = useState(false);
    const [restoring, setRestoring] = useState(false);
    const [historyOpen, setHistoryOpen] = useState(false);
    const busy = publishing || restoring;
    const { saveNow, status, getVersion, acceptVersion, acceptContent, conflicted, markConflict } = useCmsContentAutosave({
        content, initialVersion: page.version, enabled: page.can_update, paused: busy,
    });
    const autosave = autosaveLabels[status];
    const hasUnpublishedChanges =
        !publishedAt || JSON.stringify(content) !== JSON.stringify(publishedContent);
    const publishedLabel = publishedAt
        ? `Last published ${new Intl.DateTimeFormat('en-MY', {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(new Date(publishedAt))}`
        : 'Not published yet';

    const publish = () => {
        const visibleBlockCount = content.blocks.filter((block) => block.is_visible !== false).length;

        modal.confirm({
            title: 'Publish student portal changes?',
            content: (
                <div>
                    <p>{visibleBlockCount} visible {visibleBlockCount === 1 ? 'block' : 'blocks'} will appear on the student portal.</p>
                    <p>{publishedLabel}</p>
                    <a href={route('admin.cms.preview')} rel="noopener noreferrer" target="_blank">Review draft in a new tab</a>
                </div>
            ),
            okText: 'Publish changes',
            cancelText: 'Keep editing',
            async onOk() {
                setPublishing(true);

                try {
                    await saveNow();
                    const payload = await jsonRequest({
                        url: route('admin.cms.publish'),
                        method: 'POST',
                        data: { expected_version: getVersion() },
                    });
                    acceptVersion(payload.page.version);
                    setPublishedContent(normalizeCmsDocument(payload.page.published_content));
                    setPublishedAt(payload.page.published_at);
                    message.success(payload.message);
                } catch (error) {
                    if (error.status === 409) {
                        markConflict();
                    }
                    message.error(getRequestErrorMessage(error, 'The student portal could not be published.'));
                    throw error;
                } finally {
                    setPublishing(false);
                }
            },
        });
    };

    const restore = async (revision) => {
        setRestoring(true);
        try {
            await saveNow();
            const payload = await jsonRequest({
                url: route('admin.cms.revisions.restore', revision.id),
                method: 'POST',
                data: { expected_version: getVersion() },
            });
            const restoredContent = normalizeCmsDocument(payload.page.draft_content);
            acceptContent(restoredContent, payload.page.version);
            setContent(restoredContent);
            message.success(payload.message);
        } catch (error) {
            if (error.status === 409) {
                markConflict();
            }
            throw error;
        } finally {
            setRestoring(false);
        }
    };

    return (
        <StaffLayout title="Student portal builder">
            <Head title="Student portal builder" />
            <PageHeader
                eyebrow="Content management"
                title="Student portal builder"
                description="Design the editable homepage area while member tools and loan actions stay protected."
                actions={
                    <Flex align="center" gap={8} wrap>
                        <span aria-live="polite" className={`cms-builder-save-status is-${status}`} role="status">
                            {status === 'saved' ? <CheckCircleFilled /> : <CloudSyncOutlined />}
                            {autosave.label}
                        </span>
                        {status === 'error' && !conflicted && !busy && (
                            <Button
                                onClick={() => void saveNow().catch((error) => {
                                    message.error(getRequestErrorMessage(error, 'The draft could not be saved. Try again.'));
                                })}
                                size="small"
                            >
                                Retry save
                            </Button>
                        )}
                        <Typography.Text aria-live="polite" type={hasUnpublishedChanges ? 'warning' : 'secondary'}>
                            {hasUnpublishedChanges ? `Unpublished changes · ${publishedLabel}` : publishedLabel}
                        </Typography.Text>
                        <Button href={route('admin.cms.preview')} icon={<EyeOutlined />} target="_blank">
                            Preview draft
                        </Button>
                        <Button disabled={busy} onClick={() => setHistoryOpen(true)}>Revision history</Button>
                        <Button disabled={busy || conflicted || !hasUnpublishedChanges || !page.can_publish} loading={publishing} onClick={publish} type="primary">
                            Publish
                        </Button>
                    </Flex>
                }
            />
            {conflicted && (
                <Alert showIcon type="warning" title="Another editor changed this page. Reload to load the latest version. Unsaved changes in this tab will be lost."
                    action={<Button onClick={() => window.location.reload()}>Reload page</Button>} style={{ marginBottom: 16 }} />
            )}
            <div inert={busy || conflicted || !page.can_update}>
                <CmsPageBuilder bookOptions={bookOptions} content={content} onBeforeMediaUpload={saveNow} onChange={setContent} />
            </div>
            {historyOpen && (
                <CmsRevisionHistory canRestore={page.can_update && !conflicted && !busy} onRestore={restore} onClose={() => setHistoryOpen(false)} />
            )}
        </StaffLayout>
    );
}
