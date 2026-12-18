import MemberLayout from '@/Layouts/MemberLayout';
import { isCancelledRequest, jsonRequest } from '@/Utils/jsonRequest';
import { getRequestErrorMessage } from '@/Utils/requestErrorMessage';
import { Head, router } from '@inertiajs/react';
import {
    Alert,
    Button,
    Divider,
    Empty,
    FloatButton,
    Select,
    Skeleton,
    Typography,
} from 'antd';
import { useCallback, useEffect, useRef, useState } from 'react';
import CommunityCategoryNav from './Components/CommunityCategoryNav';
import CommunityFeed from './Components/CommunityFeed';
import CommunityGuidelinesCard from './Components/CommunityGuidelinesCard';
import CreatePostCard from './Components/CreatePostCard';
import TrendingBooksCard from './Components/TrendingBooksCard';

const COMMUNITY_PAGE_SIZE = 10;

export default function Index({
    initialPosts,
    bookOptions,
    categoryOptions,
    selectedCategoryId,
    trendingBooks,
}) {
    const [posts, setPosts] = useState(initialPosts.data ?? []);
    const [nextCursor, setNextCursor] = useState(
        initialPosts.meta?.next_cursor ?? null,
    );
    const [loadingMore, setLoadingMore] = useState(false);
    const [loadError, setLoadError] = useState('');
    const [failedCursor, setFailedCursor] = useState(null);

    const sentinelRef = useRef(null);
    const loadingRef = useRef(false);
    const abortControllerRef = useRef(null);

    const selectedCategoryLabel =
        categoryOptions.find(
            (category) => category.value === selectedCategoryId,
        )?.label ?? null;

    useEffect(() => {
        setPosts(initialPosts.data ?? []);
        setNextCursor(initialPosts.meta?.next_cursor ?? null);
        setLoadError('');
        setFailedCursor(null);
    }, [initialPosts]);

    const loadMore = useCallback(
        async (cursor = nextCursor) => {
            if (!cursor || loadingRef.current) {
                return;
            }

            const abortController = new AbortController();
            abortControllerRef.current = abortController;

            loadingRef.current = true;
            setLoadingMore(true);
            setLoadError('');

            try {
                const payload = await jsonRequest({
                    url: route('member.community.feed'),
                    method: 'POST',
                    data: {
                        cursor,
                        per_page: COMMUNITY_PAGE_SIZE,
                        category_id: selectedCategoryId ?? null,
                    },
                    signal: abortController.signal,
                });

                if (abortController.signal.aborted) {
                    return;
                }

                setPosts((current) => {
                    const knownIds = new Set(current.map((post) => post.id));
                    const additions = (payload.data ?? []).filter(
                        (post) => !knownIds.has(post.id),
                    );

                    return [...current, ...additions];
                });

                setNextCursor(payload.meta?.next_cursor ?? null);
                setFailedCursor(null);
            } catch (error) {
                if (!isCancelledRequest(error)) {
                    setFailedCursor(cursor);
                    setLoadError(
                        getRequestErrorMessage(
                            error,
                            'Community posts could not be loaded. Try again.',
                        ),
                    );
                }
            } finally {
                if (abortControllerRef.current === abortController) {
                    abortControllerRef.current = null;
                    loadingRef.current = false;
                    setLoadingMore(false);
                }
            }
        },
        [nextCursor, selectedCategoryId],
    );

    const handleCategoryChange = useCallback((categoryId) => {
        abortControllerRef.current?.abort();
        abortControllerRef.current = null;
        loadingRef.current = true;

        setNextCursor(null);
        setLoadingMore(false);
        setLoadError('');
        setFailedCursor(null);

        router.get(
            route('member.community.index'),
            categoryId === undefined || categoryId === null
                ? {}
                : { category_id: categoryId },
            {
                preserveScroll: true,
                preserveState: false,
                onFinish: () => {
                    loadingRef.current = false;
                },
            },
        );
    }, []);

    useEffect(() => {
        if (!nextCursor || loadingMore || loadError || !sentinelRef.current) {
            return;
        }

        const observer = new IntersectionObserver(
            ([entry]) => {
                if (entry.isIntersecting) {
                    void loadMore(nextCursor);
                }
            },
            { rootMargin: '300px 0px' },
        );

        observer.observe(sentinelRef.current);

        return () => observer.disconnect();
    }, [loadError, loadMore, loadingMore, nextCursor]);

    useEffect(
        () => () => {
            abortControllerRef.current?.abort();
            abortControllerRef.current = null;
            loadingRef.current = false;
        },
        [],
    );

    const handlePostCreated = useCallback((newPost) => {
        if (!newPost) {
            return;
        }

        setPosts((current) => [
            newPost,
            ...current.filter((post) => post.id !== newPost.id),
        ]);
    }, []);

    const handlePostDeleted = useCallback((deletedPost) => {
        setPosts((current) =>
            current.filter((post) => post.id !== deletedPost.id),
        );
    }, []);

    return (
        <MemberLayout wide>
            <Head title="Reading Community" />

            <div className="rm-community-shell">
                <header className="rm-community-header">
                    <Typography.Title level={1} className="rm-home-title">
                        Reading community
                    </Typography.Title>
                    <p className="rm-home-lead !mb-0">
                        Share book notes, recommend a title to classmates, or
                        ask what to read next.
                    </p>
                </header>

                <section
                    aria-label="Community discussions"
                    className="rm-community-feed-col"
                >
                    <div className="hidden md:block">
                        <CommunityCategoryNav
                            categoryOptions={categoryOptions}
                            selectedCategoryId={selectedCategoryId}
                            onChange={handleCategoryChange}
                        />
                    </div>

                    <label className="block space-y-1.5 md:hidden">
                        <span className="rm-field-label">Subject</span>
                        <Select
                            aria-label="Filter community posts by subject"
                            allowClear
                            className="w-full"
                            onChange={handleCategoryChange}
                            options={categoryOptions}
                            placeholder="All subjects"
                            value={selectedCategoryId ?? undefined}
                        />
                    </label>

                    <CreatePostCard
                        bookOptions={bookOptions}
                        onCreated={handlePostCreated}
                    />

                    {posts.length === 0 ? (
                        loadError ? (
                            <Alert
                                type="error"
                                showIcon
                                title="Posts could not be loaded"
                                description={loadError}
                                action={
                                    <Button
                                        onClick={() => loadMore(failedCursor)}
                                    >
                                        Retry
                                    </Button>
                                }
                            />
                        ) : (
                            <div className="rm-surface px-6 py-12">
                                <Empty
                                    description={
                                        selectedCategoryLabel
                                            ? `No discussions tagged under ${selectedCategoryLabel} yet.`
                                            : 'No discussions yet. Share a book note or recommendation to start.'
                                    }
                                    image={Empty.PRESENTED_IMAGE_SIMPLE}
                                >
                                    {selectedCategoryId && (
                                        <Button
                                            onClick={() =>
                                                handleCategoryChange(null)
                                            }
                                        >
                                            View all subjects
                                        </Button>
                                    )}
                                </Empty>
                            </div>
                        )
                    ) : (
                        <>
                            <CommunityFeed
                                bookOptions={bookOptions}
                                posts={posts}
                                onDeleted={handlePostDeleted}
                            />

                            {nextCursor && (
                                <div ref={sentinelRef} aria-hidden="true" />
                            )}

                            {loadingMore && (
                                <div
                                    className="rm-post-card"
                                    role="status"
                                    aria-live="polite"
                                >
                                    <span className="sr-only">
                                        Loading more posts
                                    </span>
                                    <Skeleton
                                        active
                                        avatar
                                        paragraph={{ rows: 2 }}
                                    />
                                </div>
                            )}

                            {loadError && (
                                <Alert
                                    type="error"
                                    showIcon
                                    title="Posts could not be loaded"
                                    description={loadError}
                                    action={
                                        <Button
                                            disabled={loadingMore}
                                            onClick={() =>
                                                loadMore(failedCursor)
                                            }
                                        >
                                            Retry
                                        </Button>
                                    }
                                />
                            )}

                            {!nextCursor && !loadingMore && !loadError && (
                                <Divider plain className="!my-2 !text-xs">
                                    You have reached the end of the reading feed
                                </Divider>
                            )}
                        </>
                    )}
                </section>

                <aside className="rm-community-sidebar">
                    <TrendingBooksCard books={trendingBooks} />
                    <CommunityGuidelinesCard />
                </aside>
            </div>

            <FloatButton.BackTop
                aria-label="Back to top"
                tooltip="Back to top"
                visibilityHeight={600}
                style={{
                    bottom: 'calc(env(safe-area-inset-bottom, 0px) + 24px)',
                    insetInlineEnd: 24,
                }}
            />
        </MemberLayout>
    );
}
