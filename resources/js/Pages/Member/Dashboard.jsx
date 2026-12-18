import BookCover from '@/Components/Books/BookCover';
import BookReferenceCard from '@/Components/Books/BookReferenceCard';
import StudentPortalCmsContent from '@/Components/Cms/StudentPortalCmsContent';
import MemberLayout from '@/Layouts/MemberLayout';
import { formatCommunityTimestamp } from '@/Pages/Member/Community/Utils/formatCommunityDate';
import { BRAND_NAME } from '@/Utils/brand';
import { jsonRequest } from '@/Utils/jsonRequest';
import { getRequestErrorMessage } from '@/Utils/requestErrorMessage';
import ArrowRightOutlined from '@ant-design/icons/ArrowRightOutlined';
import SearchOutlined from '@ant-design/icons/SearchOutlined';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { Alert, App as AntdApp, Button, Input, Typography } from 'antd';
import { useState } from 'react';

const LOAN_STATUS_META = {
    active: {
        className: 'rm-pill-available',
        label: 'On loan',
    },
    overdue: {
        className: 'rm-pill-overdue',
        label: 'Overdue',
    },
    return_requested: {
        className: 'rm-pill-pending',
        label: 'Return requested',
    },
};

const MEMBER_STATUS_META = {
    active: {
        className: '',
        label: 'Active',
    },
    suspended: {
        className: 'is-warning',
        label: 'Suspended',
    },
    inactive: {
        className: 'is-muted',
        label: 'Inactive',
    },
};

const dueDateFormatter = new Intl.DateTimeFormat('en-MY', {
    dateStyle: 'medium',
});

export default function Dashboard() {
    const {
        auth,
        borrowingEligibility = null,
        categories = [],
        cmsContent,
        communityHighlights = [],
        currentLoans = [],
        featuredBooks = [],
        homepageBooks = [],
        member,
        trendingBooks = [],
    } = usePage().props;

    const [searchQuery, setSearchQuery] = useState('');
    const [requestingReturnLoanId, setRequestingReturnLoanId] = useState(null);
    const { message, modal } = AntdApp.useApp();

    const canBrowseCatalogue = member.status !== 'inactive';
    const memberStatus = MEMBER_STATUS_META[member.status] ?? {
        className: 'is-muted',
        label: 'Unknown',
    };
    const visibleCmsBlocks = Array.isArray(cmsContent?.blocks)
        ? cmsContent.blocks.filter((block) => block.is_visible !== false)
        : [];
    const hasCmsBookCollection = visibleCmsBlocks.some(
        (block) =>
            block.type === 'book_collection' &&
            Array.isArray(block.data?.book_ids) &&
            block.data.book_ids.length > 0,
    );

    const handleSearchSubmit = (event) => {
        event.preventDefault();

        if (!canBrowseCatalogue) {
            return;
        }

        const trimmed = searchQuery.trim();
        router.get(
            route('member.books.index'),
            trimmed ? { search: trimmed } : {},
        );
    };

    const requestReturn = (loan) => {
        modal.confirm({
            title: 'Request this return?',
            content: `Keep ${loan.book.title} with you until staff receives it. The loan remains active until they confirm the return.`,
            okText: 'Request return',
            cancelText: 'Keep book',
            async onOk() {
                setRequestingReturnLoanId(loan.id);

                try {
                    const payload = await jsonRequest({
                        url: route('member.loans.request-return', loan.id),
                        method: 'POST',
                    });

                    message.success(payload.message);
                    router.reload({
                        only: ['currentLoans', 'borrowingEligibility'],
                    });
                } catch (error) {
                    message.error(
                        getRequestErrorMessage(
                            error,
                            'The return request could not be submitted. Try again.',
                        ),
                    );

                    throw error;
                } finally {
                    setRequestingReturnLoanId(null);
                }
            },
        });
    };

    const restrictionNotice =
        member.status === 'inactive'
            ? {
                  title: 'Membership inactive',
                  description:
                      'You cannot browse or borrow books while your membership is inactive. You can still review and request returns for your current loans.',
              }
            : borrowingEligibility && !borrowingEligibility.eligible
              ? {
                    title: 'Borrowing temporarily restricted',
                    description:
                        borrowingEligibility.message ??
                        'Contact library staff before borrowing another book.',
                }
              : null;

    return (
        <MemberLayout>
            <Head title="Library Home" />

            <section
                aria-label="Library search and member card"
                className="rm-home-hero"
            >
                <div className="rm-home-hero-main">
                    <Typography.Title level={1} className="rm-home-title">
                        Hello, {auth.user.name}
                    </Typography.Title>
                    <p className="rm-home-lead">
                        Search the school catalogue, keep track of your current
                        loans, and see what classmates are reading across{' '}
                        {BRAND_NAME}.
                    </p>

                    {canBrowseCatalogue ? (
                        <form
                            className="rm-home-search"
                            onSubmit={handleSearchSubmit}
                            role="search"
                        >
                            <Input
                                allowClear
                                aria-label="Search the school catalogue"
                                onChange={(event) =>
                                    setSearchQuery(event.target.value)
                                }
                                placeholder="Search by title, author, or ISBN"
                                prefix={<SearchOutlined aria-hidden="true" />}
                                value={searchQuery}
                            />
                            <Button htmlType="submit" type="primary">
                                Search
                            </Button>
                        </form>
                    ) : (
                        <Alert
                            description="Catalogue browsing is unavailable while your membership is inactive."
                            showIcon
                            title="Membership inactive"
                            type="warning"
                        />
                    )}
                </div>

                <aside
                    aria-label="Digital library card"
                    className="rm-library-card"
                >
                    <div className="rm-library-card-top">
                        <span className="rm-library-card-brand">
                            {BRAND_NAME} · Library Card
                        </span>
                        <span
                            className={`rm-library-card-status ${memberStatus.className}`}
                        >
                            {memberStatus.label}
                        </span>
                    </div>

                    <div className="rm-library-card-number" translate="no">
                        {member.member_number}
                    </div>

                    <div className="rm-library-card-bottom">
                        <span className="rm-library-card-holder">
                            {auth.user.name}
                        </span>
                        <span>
                            {currentLoans.length}{' '}
                            {currentLoans.length === 1
                                ? 'active loan'
                                : 'active loans'}
                        </span>
                    </div>
                </aside>
            </section>

            <section
                aria-labelledby="personal-library-heading"
                className="rm-home-section"
            >
                <div className="rm-section-head">
                    <div>
                        <Typography.Title
                            className="rm-section-title"
                            id="personal-library-heading"
                            level={2}
                        >
                            Your current loans
                        </Typography.Title>
                        <p className="rm-section-subtitle">
                            Books checked out to your card and pending return
                            confirmations.
                        </p>
                    </div>
                    {canBrowseCatalogue && (
                        <Link
                            className="rm-section-link"
                            href={route('member.books.index')}
                            prefetch
                        >
                            <span>Open catalogue</span>
                            <ArrowRightOutlined aria-hidden="true" />
                        </Link>
                    )}
                </div>

                {restrictionNotice && (
                    <Alert
                        className="rm-home-notice"
                        description={restrictionNotice.description}
                        showIcon
                        title={restrictionNotice.title}
                        type="warning"
                    />
                )}

                <div className="rm-loan-panel">
                    {currentLoans.length === 0 ? (
                        <div className="rm-loan-empty">
                            <div className="rm-loan-empty-copy">
                                <p>You have no books on loan right now.</p>
                                <span>
                                    Browse the catalogue to borrow your next
                                    read.
                                </span>
                            </div>
                            {canBrowseCatalogue && (
                                <Link href={route('member.books.index')} prefetch>
                                    <Button type="primary">
                                        Browse catalogue
                                    </Button>
                                </Link>
                            )}
                        </div>
                    ) : (
                        currentLoans.map((loan) => {
                            const statusDetails = LOAN_STATUS_META[
                                loan.status
                            ] ?? {
                                className: 'rm-pill-neutral',
                                label: 'Unknown',
                            };
                            const isReturnRequested =
                                loan.status === 'return_requested';

                            return (
                                <article key={loan.id} className="rm-loan-row">
                                    <BookCover
                                        book={loan.book}
                                        decorative
                                        size="sm"
                                    />

                                    <div className="rm-loan-row-main">
                                        <h3 className="rm-loan-row-title">
                                            {loan.book.title}
                                        </h3>
                                        <div className="rm-loan-row-meta">
                                            {loan.book.author
                                                ? `${loan.book.author} · `
                                                : ''}
                                            <span className="rm-mono">
                                                ISBN {loan.book.isbn}
                                            </span>
                                        </div>
                                    </div>

                                    <div className="rm-loan-row-due">
                                        <span
                                            className={`rm-pill ${statusDetails.className}`}
                                        >
                                            {statusDetails.label}
                                        </span>
                                        <span
                                            className={`rm-loan-row-date${
                                                loan.is_overdue
                                                    ? ' is-overdue'
                                                    : ''
                                            }`}
                                        >
                                            Due{' '}
                                            <time dateTime={loan.due_at}>
                                                {dueDateFormatter.format(
                                                    new Date(loan.due_at),
                                                )}
                                            </time>
                                        </span>
                                    </div>

                                    <div className="rm-loan-row-action">
                                        <Button
                                            disabled={isReturnRequested}
                                            loading={
                                                requestingReturnLoanId ===
                                                loan.id
                                            }
                                            onClick={() => requestReturn(loan)}
                                            size="small"
                                        >
                                            {isReturnRequested
                                                ? 'Awaiting staff'
                                                : 'Request return'}
                                        </Button>
                                    </div>
                                </article>
                            );
                        })
                    )}
                </div>
            </section>

            {visibleCmsBlocks.length > 0 && (
                <>
                    <div className="rm-home-divider">
                        <span>From your library</span>
                    </div>
                    <StudentPortalCmsContent
                        books={homepageBooks}
                        content={cmsContent}
                    />
                </>
            )}

            {!hasCmsBookCollection &&
                canBrowseCatalogue &&
                featuredBooks.length > 0 && (
                    <section
                        aria-labelledby="featured-shelves-heading"
                        className="rm-home-section"
                    >
                        <div className="rm-section-head">
                            <div>
                                <Typography.Title
                                    className="rm-section-title"
                                    id="featured-shelves-heading"
                                    level={2}
                                >
                                    On the shelves
                                </Typography.Title>
                                <p className="rm-section-subtitle">
                                    Recent titles available across the school
                                    collection.
                                </p>
                            </div>
                            <Link
                                className="rm-section-link"
                                href={route('member.books.index')}
                                prefetch
                            >
                                <span>View all books</span>
                                <ArrowRightOutlined aria-hidden="true" />
                            </Link>
                        </div>

                        <div className="cms-portal-collection-grid">
                            {featuredBooks.map((book) => (
                                <Link
                                    key={book.id}
                                    className="cms-portal-book-card"
                                    href={route('member.books.index', {
                                        search: book.title,
                                    })}
                                    prefetch
                                >
                                    <div className="cms-portal-book-card-media">
                                        <BookCover book={book} size="card" />
                                    </div>
                                    <div className="cms-portal-book-card-body">
                                        {book.category?.name && (
                                            <span className="rm-book-card-category">
                                                {book.category.name}
                                            </span>
                                        )}
                                        <h3 className="cms-portal-book-card-title">
                                            {book.title}
                                        </h3>
                                        <span className="cms-portal-book-card-author">
                                            {book.author}
                                        </span>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </section>
                )}

            {canBrowseCatalogue && categories.length > 0 && (
                <section
                    aria-labelledby="browse-categories-heading"
                    className="rm-home-section"
                >
                    <div className="rm-section-head">
                        <div>
                            <Typography.Title
                                className="rm-section-title"
                                id="browse-categories-heading"
                                level={2}
                            >
                                Explore by subject
                            </Typography.Title>
                            <p className="rm-section-subtitle">
                                Jump directly to a section of the catalogue.
                            </p>
                        </div>
                    </div>

                    <div className="rm-category-strip">
                        {categories.map((category) => (
                            <Link
                                key={category.id}
                                className="rm-category-chip"
                                href={route('member.books.index', {
                                    category_id: category.id,
                                })}
                                prefetch
                            >
                                <span>{category.name}</span>
                                <span className="rm-category-chip-count">
                                    {category.books_count}
                                </span>
                            </Link>
                        ))}
                    </div>
                </section>
            )}

            {(communityHighlights.length > 0 || trendingBooks.length > 0) && (
                <section
                    aria-labelledby="community-highlights-heading"
                    className="rm-home-section"
                >
                    <div className="rm-section-head">
                        <div>
                            <Typography.Title
                                className="rm-section-title"
                                id="community-highlights-heading"
                                level={2}
                            >
                                Reading community
                            </Typography.Title>
                            <p className="rm-section-subtitle">
                                Recent notes and book recommendations from
                                fellow students.
                            </p>
                        </div>
                        <Link
                            className="rm-section-link"
                            href={route('member.community.index')}
                            prefetch
                        >
                            <span>Visit community</span>
                            <ArrowRightOutlined aria-hidden="true" />
                        </Link>
                    </div>

                    <div className="rm-home-discovery-grid">
                        <div className="rm-community-preview-list">
                            {communityHighlights.length === 0 ? (
                                <div className="rm-loan-empty">
                                    <div className="rm-loan-empty-copy">
                                        <p>No discussions posted yet.</p>
                                        <span>
                                            Start a conversation about a book
                                            you enjoyed.
                                        </span>
                                    </div>
                                </div>
                            ) : (
                                communityHighlights.map((post) => (
                                    <Link
                                        key={post.id}
                                        className="rm-community-preview-item"
                                        href={`${route('member.community.index')}#post-${post.id}`}
                                    >
                                        <div className="rm-community-preview-meta">
                                            <span className="rm-community-preview-author">
                                                {post.author.name}
                                            </span>
                                            <time dateTime={post.created_at}>
                                                {formatCommunityTimestamp(
                                                    post.created_at,
                                                )}
                                            </time>
                                        </div>
                                        <p className="rm-community-preview-body">
                                            {post.body}
                                        </p>
                                        {post.book && (
                                            <BookReferenceCard
                                                book={post.book}
                                                compact
                                            />
                                        )}
                                    </Link>
                                ))
                            )}
                        </div>

                        <div className="rm-sidebar-panel">
                            <h3 className="rm-sidebar-panel-title">
                                Trending this week
                            </h3>
                            {trendingBooks.length === 0 ? (
                                <p className="rm-section-subtitle">
                                    Books discussed in the past seven days will
                                    appear here.
                                </p>
                            ) : (
                                <ol className="rm-trending-list">
                                    {trendingBooks.map((book, index) => (
                                        <li key={book.id}>
                                            <BookReferenceCard
                                                book={book}
                                                compact
                                                href={
                                                    canBrowseCatalogue
                                                        ? route(
                                                              'member.books.index',
                                                              {
                                                                  search: book.title,
                                                              },
                                                          )
                                                        : null
                                                }
                                                meta={`${book.discussionsCount} ${
                                                    book.discussionsCount === 1
                                                        ? 'discussion'
                                                        : 'discussions'
                                                }`}
                                                rank={index + 1}
                                            />
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </div>
                    </div>
                </section>
            )}
        </MemberLayout>
    );
}
