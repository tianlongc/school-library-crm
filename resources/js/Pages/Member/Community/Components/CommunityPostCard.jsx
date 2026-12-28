import BookReferenceCard from '@/Components/Books/BookReferenceCard';
import CommunityReasonModal from '@/Components/CommunityReasonModal';
import { jsonRequest } from '@/Utils/jsonRequest';
import { getRequestErrorMessage } from '@/Utils/requestErrorMessage';
import { EllipsisOutlined } from '@ant-design/icons';
import {
    App as AntdApp,
    Avatar,
    Button,
    Dropdown,
    Image,
    Tag,
    Typography,
} from 'antd';
import { useEffect, useState } from 'react';
import {
    formatCommunityDate,
    formatCommunityTimestamp,
} from '../Utils/formatCommunityDate';
import CommunityPostActionBar from './CommunityPostActionBar';
import EditCommunityPostModal from './EditCommunityPostModal';

export default function CommunityPostCard({ bookOptions, post, onDeleted }) {
    const { message, modal } = AntdApp.useApp();

    const [currentPost, setCurrentPost] = useState(post);
    const [deleting, setDeleting] = useState(false);
    const [editing, setEditing] = useState(false);
    const [reportTarget, setReportTarget] = useState(null);

    useEffect(() => {
        setCurrentPost(post);
    }, [post]);

    const reportPost = async (reason, commentId = null) => {
        await jsonRequest({
            url: route('member.community.posts.report', currentPost.id),
            method: 'POST',
            data: {
                reason,
                comment_id: commentId,
            },
        });

        message.success('Report submitted for staff review.');
    };

    const deletePost = async () => {
        setDeleting(true);

        try {
            const payload = await jsonRequest({
                url: route('member.community.posts.destroy', currentPost.id),
                method: 'POST',
            });

            message.success(payload.message ?? 'Post deleted successfully.');

            await onDeleted?.(currentPost);
        } catch (error) {
            message.error(
                getRequestErrorMessage(
                    error,
                    'The post could not be deleted. Try again.',
                ),
            );
        } finally {
            setDeleting(false);
        }
    };

    const handlePostAction = ({ key }) => {
        if (key === 'report') {
            setReportTarget({ commentId: null });

            return;
        }

        if (key === 'edit') {
            setEditing(true);

            return;
        }

        if (key === 'delete') {
            modal.confirm({
                title: 'Delete this post?',
                content: 'This action cannot be undone.',
                okText: 'Delete',
                cancelText: 'Cancel',
                okButtonProps: {
                    danger: true,
                },
                onOk: deletePost,
            });
        }
    };

    const postActionItems = [
        currentPost.can?.comment && {
            key: 'report',
            label: 'Report post',
        },
        currentPost.can?.update && {
            key: 'edit',
            label: 'Edit post',
        },
        currentPost.can?.delete && {
            key: 'delete',
            danger: true,
            label: 'Delete post',
        },
    ].filter(Boolean);

    const handlePostSaved = async (updatedPost) => {
        setCurrentPost((current) => ({
            ...current,
            ...updatedPost,
            comments_count:
                updatedPost.comments_count ?? current.comments_count,
            likes_count: updatedPost.likes_count ?? current.likes_count,
            shares_count: updatedPost.shares_count ?? current.shares_count,
            liked_by_me: updatedPost.liked_by_me ?? current.liked_by_me,
            can: {
                ...current.can,
                ...updatedPost.can,
            },
        }));
        setEditing(false);
        message.success('Post updated successfully.');
    };

    const isEdited =
        currentPost.updated_at &&
        new Date(currentPost.updated_at).getTime() >
            new Date(currentPost.created_at).getTime();

    return (
        <article id={`post-${post.id}`} className="rm-post-card">
            <div className="rm-post-header">
                <div className="rm-post-author-row">
                    <Avatar className="rm-post-avatar" size={34}>
                        {currentPost.author.name.charAt(0).toUpperCase()}
                    </Avatar>

                    <div className="rm-post-author-meta">
                        <span className="rm-post-author-name">
                            {currentPost.author.name}
                        </span>
                        <span className="rm-post-timestamp">
                            <time
                                dateTime={currentPost.created_at}
                                title={formatCommunityDate(
                                    currentPost.created_at,
                                )}
                            >
                                {formatCommunityTimestamp(
                                    currentPost.created_at,
                                )}
                            </time>
                        </span>
                        {isEdited && (
                            <Tag
                                className="!m-0 !text-[11px]"
                                color="default"
                                title={formatCommunityDate(
                                    currentPost.updated_at,
                                )}
                            >
                                Edited
                            </Tag>
                        )}
                    </div>
                </div>

                {postActionItems.length > 0 && (
                    <Dropdown
                        menu={{
                            items: postActionItems,
                            onClick: handlePostAction,
                        }}
                        placement="bottomRight"
                        trigger={['click']}
                    >
                        <Button
                            type="text"
                            size="small"
                            loading={deleting}
                            icon={<EllipsisOutlined aria-hidden="true" />}
                            aria-label="Post options"
                        />
                    </Dropdown>
                )}
            </div>

            <Typography.Paragraph className="rm-post-body">
                {currentPost.body}
            </Typography.Paragraph>

            {currentPost.images?.length > 0 && (
                <Image.PreviewGroup>
                    <div
                        className={`rm-post-images ${
                            currentPost.images.length === 1
                                ? 'is-single'
                                : 'is-multi'
                        }`}
                    >
                        {currentPost.images.map((image, index) => (
                            <Image
                                key={image.uuid}
                                alt={`Image ${index + 1} shared by ${currentPost.author.name}`}
                                classNames={{
                                    root: 'block aspect-[16/10] overflow-hidden rounded-md border border-[var(--rm-border)]',
                                    image: 'h-full w-full object-cover',
                                }}
                                preview={{
                                    mask: 'Open image',
                                }}
                                src={image.url}
                                styles={{
                                    root: { width: '100%' },
                                    image: { height: '100%' },
                                }}
                                width="100%"
                            />
                        ))}
                    </div>
                </Image.PreviewGroup>
            )}

            {currentPost.book && (
                <div className="rm-post-book-wrap">
                    <BookReferenceCard
                        book={currentPost.book}
                        href={route('member.books.index', {
                            search: currentPost.book.title,
                        })}
                    />
                </div>
            )}

            <CommunityPostActionBar
                post={currentPost}
                onReportComment={(comment) =>
                    setReportTarget({ commentId: comment.id })
                }
            />

            <EditCommunityPostModal
                bookOptions={bookOptions}
                open={editing}
                post={currentPost}
                onCancel={() => setEditing(false)}
                onSaved={handlePostSaved}
            />
            {reportTarget && (
                <CommunityReasonModal
                    title={
                        reportTarget.commentId
                            ? 'Report comment'
                            : 'Report post'
                    }
                    submitText="Submit report"
                    onSubmit={(reason) =>
                        reportPost(reason, reportTarget.commentId)
                    }
                    onCancel={() => setReportTarget(null)}
                />
            )}
        </article>
    );
}
