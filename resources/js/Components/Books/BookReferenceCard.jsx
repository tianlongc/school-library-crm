import { Link } from '@inertiajs/react';
import BookCover from './BookCover';

export default function BookReferenceCard({
    book,
    compact = false,
    href = null,
    meta = null,
    rank = null,
}) {
    if (!book) {
        return null;
    }

    const categoryName =
        typeof book.category === 'string'
            ? book.category
            : book.category?.name ?? book.category_name ?? null;

    const inner = (
        <>
            {rank !== null && (
                <span aria-hidden="true" className="rm-book-ref-rank">
                    {rank}
                </span>
            )}
            <BookCover
                book={book}
                decorative
                size={compact ? 'xs' : 'sm'}
            />
            <div className="rm-book-ref-copy">
                <span className="rm-book-ref-title">{book.title}</span>
                {book.author && (
                    <span className="rm-book-ref-author">{book.author}</span>
                )}
                {(meta || categoryName) && (
                    <span className="rm-book-ref-meta">
                        {meta ?? categoryName}
                    </span>
                )}
            </div>
        </>
    );

    const classes = [
        'rm-book-ref',
        compact ? 'is-compact' : '',
        href ? 'is-interactive' : '',
    ]
        .filter(Boolean)
        .join(' ');

    if (href) {
        return (
            <Link className={classes} href={href} prefetch>
                {inner}
            </Link>
        );
    }

    return <div className={classes}>{inner}</div>;
}
