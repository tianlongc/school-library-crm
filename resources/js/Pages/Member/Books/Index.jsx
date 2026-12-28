import BookCover from '@/Components/Books/BookCover';
import BookDetailModal from '@/Components/Books/BookDetailModal';
import { SEARCH_DEBOUNCE_MS } from '@/Components/Tables/tableQuery';
import MemberLayout from '@/Layouts/MemberLayout';
import { jsonRequest } from '@/Utils/jsonRequest';
import { getRequestErrorMessage } from '@/Utils/requestErrorMessage';
import SearchOutlined from '@ant-design/icons/SearchOutlined';
import { Head, router, usePage } from '@inertiajs/react';
import {
    Alert,
    App as AntdApp,
    Button,
    Empty,
    Flex,
    Input,
    Pagination,
    Segmented,
    Select,
    Spin,
    Typography,
} from 'antd';
import { useCallback, useEffect, useRef, useState } from 'react';

const AVAILABILITY_OPTIONS = [
    { label: 'All books', value: 'all' },
    { label: 'Available now', value: 'available' },
];

const SORT_OPTIONS = [
    { label: 'Newest added', value: 'newest' },
    { label: 'Title A–Z', value: 'title' },
    { label: 'Author A–Z', value: 'author' },
];

export default function Index({
    books,
    borrowingEligibility,
    categoryOptions = [],
    circulationSettings,
    filters,
}) {
    const { auth } = usePage().props;
    const [search, setSearch] = useState(filters.search ?? '');
    const [loading, setLoading] = useState(false);
    const [borrowingBookId, setBorrowingBookId] = useState(null);
    const [selectedBookId, setSelectedBookId] = useState(null);
    const cancelTokenRef = useRef(null);
    const { message, modal } = AntdApp.useApp();

    const activeCategoryId = filters.category_id ?? null;
    const activeAvailability = filters.availability ?? 'all';
    const activeSort = filters.sort ?? 'newest';
    const canBorrowBooks = Boolean(auth.can.borrowBooks);
    const isEligibleToBorrow = Boolean(
        canBorrowBooks && borrowingEligibility?.eligible,
    );
    const eligibilityMessage = !canBorrowBooks
        ? 'Your account does not currently have borrowing access. You can still browse the catalogue.'
        : borrowingEligibility?.message ?? null;
    const resultCount = books.meta.total;
    const hasActiveFilters = Boolean(
        (filters.search ?? '').trim() ||
            activeCategoryId !== null ||
            activeAvailability !== 'all' ||
            activeSort !== 'newest',
    );
    const selectedBook =
        selectedBookId === null
            ? null
            : books.data.find((book) => book.id === selectedBookId) ?? null;

    const visitCatalogue = useCallback(
        ({
            availability = activeAvailability,
            categoryId = activeCategoryId,
            page,
            search: nextSearch = filters.search ?? '',
            sort = activeSort,
        } = {}) => {
            const previousCancelToken = cancelTokenRef.current;
            cancelTokenRef.current = null;
            previousCancelToken?.cancel();

            const parameters = {};
            const normalizedSearch = nextSearch.trim();
            let currentCancelToken = null;

            if (normalizedSearch) {
                parameters.search = normalizedSearch;
            }

            if (categoryId !== null && categoryId !== undefined) {
                parameters.category_id = categoryId;
            }

            if (availability && availability !== 'all') {
                parameters.availability = availability;
            }

            if (sort && sort !== 'newest') {
                parameters.sort = sort;
            }

            if (page && page > 1) {
                parameters.page = page;
            }

            router.get(route('member.books.index'), parameters, {
                only: [
                    'books',
                    'filters',
                    'borrowingEligibility',
                    'circulationSettings',
                ],
                onCancelToken: (cancelToken) => {
                    currentCancelToken = cancelToken;
                    cancelTokenRef.current = cancelToken;
                },
                onFinish: () => {
                    if (cancelTokenRef.current !== currentCancelToken) {
                        return;
                    }

                    cancelTokenRef.current = null;
                    setLoading(false);
                },
                onStart: () => setLoading(true),
                preserveScroll: true,
                preserveState: true,
                replace: true,
            });
        },
        [activeAvailability, activeCategoryId, activeSort, filters.search],
    );

    useEffect(() => {
        setSearch(filters.search ?? '');
    }, [filters.search]);

    useEffect(() => {
        const normalizedSearch = search.trim();

        if (normalizedSearch === (filters.search ?? '')) {
            return undefined;
        }

        const timeout = window.setTimeout(() => {
            visitCatalogue({
                page: 1,
                search: normalizedSearch,
            });
        }, SEARCH_DEBOUNCE_MS);

        return () => window.clearTimeout(timeout);
    }, [filters.search, search, visitCatalogue]);

    useEffect(
        () => () => {
            const activeCancelToken = cancelTokenRef.current;
            cancelTokenRef.current = null;
            activeCancelToken?.cancel();
        },
        [],
    );

    const confirmBorrow = (book) => {
        modal.confirm({
            title: 'Borrow this book?',
            content: `${book.title} will be due in ${circulationSettings.loan_period_days} days.`,
            okText: 'Borrow book',
            cancelText: 'Cancel',
            async onOk() {
                setBorrowingBookId(book.id);

                try {
                    const payload = await jsonRequest({
                        url: route('member.books.borrow', book.id),
                        method: 'POST',
                    });

                    message.success(payload.message);
                    router.reload({
                        only: [
                            'books',
                            'borrowingEligibility',
                            'circulationSettings',
                        ],
                    });
                } catch (error) {
                    message.error(
                        getRequestErrorMessage(
                            error,
                            'The book could not be borrowed. Try again.',
                        ),
                    );

                    throw error;
                } finally {
                    setBorrowingBookId(null);
                }
            },
        });
    };

    const resetFilters = () => {
        setSearch('');
        visitCatalogue({
            availability: 'all',
            categoryId: null,
            page: 1,
            search: '',
            sort: 'newest',
        });
    };

    return (
        <MemberLayout>
            <Head title="Catalogue" />

            <header className="rm-catalogue-header">
                <Typography.Title level={1} className="rm-home-title">
                    Catalogue
                </Typography.Title>
                <p className="rm-home-lead !mb-0">
                    Explore the school collection by cover, subject, or
                    availability. Select any title to read its synopsis and copy
                    details.
                </p>

                <div className="rm-catalogue-toolbar">
                    <Input
                        allowClear
                        aria-busy={loading}
                        aria-label="Search the member catalogue"
                        autoComplete="off"
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Search by title, author, or ISBN"
                        prefix={<SearchOutlined aria-hidden="true" />}
                        suffix={loading ? <Spin size="small" /> : null}
                        value={search}
                    />

                    <Select
                        allowClear
                        aria-label="Filter by subject"
                        onChange={(value) =>
                            visitCatalogue({
                                categoryId: value ?? null,
                                page: 1,
                            })
                        }
                        options={categoryOptions}
                        placeholder="All subjects"
                        showSearch={{ optionFilterProp: 'label' }}
                        value={activeCategoryId ?? undefined}
                    />

                    <Segmented
                        aria-label="Filter by copy availability"
                        onChange={(value) =>
                            visitCatalogue({
                                availability: value,
                                page: 1,
                            })
                        }
                        options={AVAILABILITY_OPTIONS}
                        value={activeAvailability}
                    />

                    <Select
                        aria-label="Sort books"
                        onChange={(value) =>
                            visitCatalogue({
                                page: 1,
                                sort: value,
                            })
                        }
                        options={SORT_OPTIONS}
                        value={activeSort}
                    />
                </div>
            </header>

            {eligibilityMessage && (
                <Alert
                    className="mt-5"
                    description={`${eligibilityMessage} You can continue browsing available titles below.`}
                    showIcon
                    title="Borrowing currently paused"
                    type="warning"
                />
            )}

            <div className="rm-catalogue-meta-bar">
                <span aria-atomic="true" aria-live="polite">
                    {resultCount} {resultCount === 1 ? 'book' : 'books'}{' '}
                    {hasActiveFilters ? 'matching filters' : 'in the catalogue'}
                </span>

                {hasActiveFilters && (
                    <Button
                        onClick={resetFilters}
                        size="small"
                        type="link"
                    >
                        Reset filters
                    </Button>
                )}
            </div>

            {books.data.length === 0 ? (
                <div className="rm-surface px-6 py-12">
                    <Empty
                        description={
                            hasActiveFilters
                                ? 'No books match your current search or filters.'
                                : 'No books are available in the catalogue yet.'
                        }
                        image={Empty.PRESENTED_IMAGE_SIMPLE}
                    >
                        {hasActiveFilters && (
                            <Button onClick={resetFilters}>
                                Show all books
                            </Button>
                        )}
                    </Empty>
                </div>
            ) : (
                <div className="rm-book-grid">
                    {books.data.map((book) => {
                        const isAvailable = book.available_copies > 0;
                        const canBorrow =
                            isEligibleToBorrow &&
                            isAvailable &&
                            !book.has_active_loan;

                        let borrowLabel = 'Borrow';

                        if (book.has_active_loan) {
                            borrowLabel = 'Borrowed';
                        } else if (!isAvailable) {
                            borrowLabel = 'On loan';
                        } else if (!isEligibleToBorrow) {
                            borrowLabel = 'Details';
                        }

                        return (
                            <article key={book.id} className="rm-book-card">
                                <button
                                    aria-label={`View details for ${book.title}`}
                                    className="rm-book-card-trigger"
                                    onClick={() => setSelectedBookId(book.id)}
                                    type="button"
                                >
                                    <div className="rm-book-card-media">
                                        {book.has_active_loan && (
                                            <span className="rm-pill rm-pill-available rm-book-card-status-badge">
                                                Your loan
                                            </span>
                                        )}
                                        <BookCover book={book} size="card" />
                                    </div>

                                    <div className="rm-book-card-body">
                                        {book.category?.name && (
                                            <span className="rm-book-card-category">
                                                {book.category.name}
                                            </span>
                                        )}
                                        <h2 className="rm-book-card-title">
                                            {book.title}
                                        </h2>
                                        <span className="rm-book-card-author">
                                            {book.author}
                                        </span>
                                    </div>
                                </button>

                                <div className="rm-book-card-footer">
                                    <span
                                        className={`rm-book-card-copies${
                                            isAvailable ? ' is-available' : ''
                                        }`}
                                    >
                                        {isAvailable
                                            ? `${book.available_copies} available`
                                            : 'Unavailable'}
                                    </span>

                                    {canBorrow ? (
                                        <Button
                                            loading={
                                                borrowingBookId === book.id
                                            }
                                            onClick={() => confirmBorrow(book)}
                                            size="small"
                                            type="primary"
                                        >
                                            {borrowLabel}
                                        </Button>
                                    ) : (
                                        <Button
                                            onClick={() =>
                                                setSelectedBookId(book.id)
                                            }
                                            size="small"
                                            type="default"
                                        >
                                            {borrowLabel}
                                        </Button>
                                    )}
                                </div>
                            </article>
                        );
                    })}
                </div>
            )}

            {books.meta.last_page > 1 && (
                <Flex className="mt-8" justify="center">
                    <Pagination
                        current={books.meta.current_page}
                        onChange={(page) => visitCatalogue({ page })}
                        pageSize={books.meta.per_page}
                        showSizeChanger={false}
                        total={books.meta.total}
                    />
                </Flex>
            )}

            <BookDetailModal
                book={selectedBook}
                borrowing={
                    selectedBook !== null &&
                    borrowingBookId === selectedBook.id
                }
                borrowingEligibility={borrowingEligibility}
                canBorrowBooks={canBorrowBooks}
                circulationSettings={circulationSettings}
                onBorrow={(book) => confirmBorrow(book)}
                onClose={() => setSelectedBookId(null)}
                open={selectedBook !== null}
            />
        </MemberLayout>
    );
}
