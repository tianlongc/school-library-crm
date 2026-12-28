import { useState } from 'react';

const CLOTH_TONES = ['forest', 'slate', 'ochre', 'burgundy'];

function pickClothTone(book) {
    const seed = `${book?.id ?? ''}:${book?.title ?? ''}`;
    let hash = 0;

    for (let index = 0; index < seed.length; index += 1) {
        hash = (hash * 31 + seed.charCodeAt(index)) >>> 0;
    }

    return CLOTH_TONES[hash % CLOTH_TONES.length];
}

export default function BookCover({
    book,
    className = '',
    decorative = false,
    size = 'card',
}) {
    const [failedUrl, setFailedUrl] = useState(null);
    const title = book?.title ?? 'Untitled book';
    const author = book?.author ?? '';
    const categoryName =
        typeof book?.category === 'string'
            ? book.category
            : book?.category?.name ?? book?.category_name ?? '';
    const coverUrl = book?.cover_url ?? null;
    const hasCover = Boolean(coverUrl && failedUrl !== coverUrl);
    const tone = pickClothTone(book);
    const isTiny = size === 'xs' || size === 'sm';

    return (
        <div
            aria-hidden={decorative || undefined}
            aria-label={decorative || hasCover ? undefined : `Cover for ${title}`}
            className={[
                'rm-book-cover',
                `is-${size}`,
                hasCover ? 'has-image' : `is-cloth is-tone-${tone}`,
                className,
            ]
                .filter(Boolean)
                .join(' ')}
            role={decorative || hasCover ? undefined : 'img'}
        >
            {hasCover ? (
                <img
                    alt={decorative ? '' : `Cover of ${title}`}
                    className="rm-book-cover-image"
                    decoding="async"
                    loading="lazy"
                    onError={() => setFailedUrl(coverUrl)}
                    src={coverUrl}
                />
            ) : (
                <div className="rm-book-cloth" aria-hidden="true">
                    <span className="rm-book-cloth-spine" />
                    <div className="rm-book-cloth-body">
                        {!isTiny && categoryName && (
                            <span className="rm-book-cloth-category">
                                {categoryName}
                            </span>
                        )}
                        <span className="rm-book-cloth-title">{title}</span>
                        {!isTiny && author && (
                            <span className="rm-book-cloth-author">
                                {author}
                            </span>
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}
