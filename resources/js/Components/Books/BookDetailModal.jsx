import { Alert, Button, Modal, Tag, Typography } from 'antd';
import BookCover from './BookCover';

export default function BookDetailModal({
    book,
    borrowing = false,
    borrowingEligibility,
    canBorrowBooks = false,
    circulationSettings,
    onBorrow,
    onClose,
    open,
}) {
    if (!book) {
        return null;
    }

    const isAvailable = (book.available_copies ?? 0) > 0;
    const isEligible = Boolean(
        canBorrowBooks && borrowingEligibility?.eligible,
    );
    const canBorrow = isEligible && isAvailable && !book.has_active_loan;
    const loanDays = circulationSettings?.loan_period_days ?? 14;
    const eligibilityMessage = !canBorrowBooks
        ? 'Your account does not currently have borrowing access.'
        : borrowingEligibility?.message ?? null;

    let actionLabel = 'Borrow book';

    if (book.has_active_loan) {
        actionLabel = 'Currently borrowed';
    } else if (!isAvailable) {
        actionLabel = 'All copies on loan';
    } else if (!isEligible) {
        actionLabel = 'Borrowing paused';
    }

    return (
        <Modal
            destroyOnHidden
            footer={null}
            onCancel={onClose}
            open={open}
            title={null}
            width={680}
            className="rm-book-modal"
        >
            <div className="rm-book-modal-body">
                <div className="rm-book-modal-cover-col">
                    <BookCover book={book} size="detail" />
                </div>

                <div className="rm-book-modal-info">
                    <div className="rm-book-modal-badges">
                        {book.category?.name && (
                            <span className="rm-pill rm-pill-neutral">
                                {book.category.name}
                            </span>
                        )}
                        <span
                            className={`rm-pill ${
                                isAvailable
                                    ? 'rm-pill-available'
                                    : 'rm-pill-unavailable'
                            }`}
                        >
                            {isAvailable
                                ? `${book.available_copies} of ${book.total_copies} on shelf`
                                : `0 of ${book.total_copies} on shelf`}
                        </span>
                        {book.has_active_loan && (
                            <Tag color="processing" className="!m-0">
                                On your loans
                            </Tag>
                        )}
                    </div>

                    <Typography.Title level={2} className="rm-book-modal-title">
                        {book.title}
                    </Typography.Title>
                    <Typography.Text className="rm-book-modal-author">
                        by {book.author}
                    </Typography.Text>

                    <div className="rm-book-modal-synopsis">
                        <span className="rm-field-label">About this book</span>
                        <Typography.Paragraph className="rm-book-modal-description">
                            {book.description ||
                                'No synopsis has been added for this edition yet.'}
                        </Typography.Paragraph>
                    </div>

                    <dl className="rm-book-modal-meta">
                        {book.isbn && (
                            <div>
                                <dt>ISBN</dt>
                                <dd className="rm-mono">{book.isbn}</dd>
                            </div>
                        )}
                        <div>
                            <dt>Copies</dt>
                            <dd>
                                {book.available_copies ?? 0} available /{' '}
                                {book.total_copies}{' '}
                                {book.total_copies === 1 ? 'copy' : 'copies'}
                            </dd>
                        </div>
                        <div>
                            <dt>Loan period</dt>
                            <dd>{loanDays} days</dd>
                        </div>
                    </dl>

                    {eligibilityMessage && !book.has_active_loan && (
                        <Alert
                            className="rm-book-modal-alert"
                            description={eligibilityMessage}
                            showIcon
                            title="Borrowing is currently restricted"
                            type="warning"
                        />
                    )}

                    <div className="rm-book-modal-actions">
                        <Button onClick={onClose}>Close</Button>
                        {onBorrow && (
                            <Button
                                disabled={!canBorrow}
                                loading={borrowing}
                                onClick={() => onBorrow(book)}
                                type="primary"
                            >
                                {actionLabel}
                            </Button>
                        )}
                    </div>
                </div>
            </div>
        </Modal>
    );
}
