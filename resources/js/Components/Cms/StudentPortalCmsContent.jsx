import BookCover from '@/Components/Books/BookCover';
import InertiaButton from '@/Components/InertiaButton';
import LeftOutlined from '@ant-design/icons/LeftOutlined';
import NotificationOutlined from '@ant-design/icons/NotificationOutlined';
import RightOutlined from '@ant-design/icons/RightOutlined';
import { Link } from '@inertiajs/react';
import { Button, Carousel, Empty, Typography } from 'antd';

const targetRoutes = {
    account: 'profile.edit',
    catalogue: 'member.books.index',
};

function CmsBlockBody({ body, bodyFormat, className }) {
    if (!body) {
        return null;
    }

    if (bodyFormat === 'html') {
        return (
            <div
                className="cms-portal-section-copy-rich"
                dangerouslySetInnerHTML={{ __html: body }}
            />
        );
    }

    return (
        <Typography.Paragraph className={className}>
            {body}
        </Typography.Paragraph>
    );
}

function HeroBlock({ block }) {
    const hasMedia = Boolean(block.data.media_url);

    return (
        <section className={`cms-portal-hero${hasMedia ? ' has-media' : ''}`}>
            <div className="min-w-0">
                {block.data.eyebrow && (
                    <Typography.Text className="cms-portal-eyebrow">
                        {block.data.eyebrow}
                    </Typography.Text>
                )}
                {block.data.heading && (
                    <Typography.Title level={2} className="cms-portal-hero-title">
                        {block.data.heading}
                    </Typography.Title>
                )}
                <CmsBlockBody
                    body={block.data.body}
                    bodyFormat={block.data.body_format}
                    className="cms-portal-hero-copy"
                />
            </div>

            {hasMedia && (
                <div className="cms-portal-hero-media">
                    <img
                        alt={block.data.heading || 'Library highlight'}
                        loading="lazy"
                        src={block.data.media_url}
                    />
                </div>
            )}
        </section>
    );
}

function AnnouncementBlock({ block }) {
    return (
        <section
            aria-label={block.data.heading || 'Library announcement'}
            className="cms-portal-announcement"
        >
            <span className="cms-portal-announcement-icon" aria-hidden="true">
                <NotificationOutlined />
            </span>
            <div className="min-w-0 flex-1">
                {block.data.heading && (
                    <Typography.Title level={3} className="cms-portal-block-title">
                        {block.data.heading}
                    </Typography.Title>
                )}
                <CmsBlockBody
                    body={block.data.body}
                    bodyFormat={block.data.body_format}
                    className="cms-portal-block-copy"
                />
            </div>
        </section>
    );
}

function BookCarouselArrow({ direction, ...props }) {
    const className = props.className;
    const arrowProps = { ...props };
    const isPrevious = direction === 'previous';

    delete arrowProps.currentSlide;
    delete arrowProps.slideCount;

    return (
        <button
            {...arrowProps}
            aria-label={isPrevious ? 'Previous slide' : 'Next slide'}
            className={['cms-portal-carousel-arrow', className]
                .filter(Boolean)
                .join(' ')}
            type="button"
        >
            {isPrevious ? (
                <LeftOutlined aria-hidden="true" />
            ) : (
                <RightOutlined aria-hidden="true" />
            )}
        </button>
    );
}

function CmsBookCard({ book, interactive }) {
    const categoryName =
        typeof book.category === 'string'
            ? book.category
            : book.category?.name ?? book.category_name ?? null;
    const hasAvailability = typeof book.available_copies === 'number';
    const isAvailable = hasAvailability ? book.available_copies > 0 : null;

    const cardInner = (
        <>
            <div className="cms-portal-book-card-media">
                <BookCover book={book} size="card" />
            </div>
            <div className="cms-portal-book-card-body">
                {categoryName && (
                    <span className="rm-book-card-category">
                        {categoryName}
                    </span>
                )}
                <h3 className="cms-portal-book-card-title">{book.title}</h3>
                <span className="cms-portal-book-card-author">
                    {book.author}
                </span>
                {hasAvailability && (
                    <span
                        className={`rm-book-card-copies mt-1${
                            isAvailable ? ' is-available' : ''
                        }`}
                    >
                        {isAvailable
                            ? `${book.available_copies} available`
                            : 'Unavailable'}
                    </span>
                )}
            </div>
        </>
    );

    if (!interactive) {
        return <div className="cms-portal-book-card">{cardInner}</div>;
    }

    return (
        <Link
            className="cms-portal-book-card"
            href={route('member.books.index', { search: book.title })}
            prefetch
        >
            {cardInner}
        </Link>
    );
}

function BookCollectionBlock({ block, booksById, interactive }) {
    const books = (block.data.book_ids ?? [])
        .map((bookId) => booksById[bookId])
        .filter(Boolean);
    const shouldUseCarousel = books.length > 4;

    const bookGrid = (
        <div className="cms-portal-collection-grid">
            {books.map((book) => (
                <CmsBookCard
                    key={book.id}
                    book={book}
                    interactive={interactive}
                />
            ))}
        </div>
    );

    const bookCarousel = (
        <div
            aria-label={block.data.heading}
            aria-roledescription="carousel"
            className="cms-portal-book-carousel"
            role="region"
        >
            <Carousel
                accessibility
                arrows
                autoplay={false}
                dotPlacement="bottom"
                infinite={false}
                nextArrow={<BookCarouselArrow direction="next" />}
                prevArrow={<BookCarouselArrow direction="previous" />}
                responsive={[
                    {
                        breakpoint: 1024,
                        settings: {
                            slidesToShow: 3,
                            slidesToScroll: 1,
                        },
                    },
                    {
                        breakpoint: 720,
                        settings: {
                            slidesToShow: 2,
                            slidesToScroll: 1,
                        },
                    },
                ]}
                slidesToScroll={1}
                slidesToShow={4}
                swipeToSlide
            >
                {books.map((book, index) => (
                    <div
                        aria-label={`${index + 1} of ${books.length}: ${book.title}`}
                        aria-roledescription="slide"
                        className="cms-portal-book-slide"
                        key={book.id}
                        role="group"
                    >
                        <CmsBookCard book={book} interactive={interactive} />
                    </div>
                ))}
            </Carousel>
        </div>
    );

    return (
        <section className="cms-portal-section">
            <div className="cms-portal-collection-head">
                <div className="min-w-0">
                    {block.data.heading && (
                        <Typography.Title
                            level={2}
                            className="cms-portal-section-title"
                        >
                            {block.data.heading}
                        </Typography.Title>
                    )}
                    {block.data.body && (
                        <Typography.Paragraph className="cms-portal-section-copy">
                            {block.data.body}
                        </Typography.Paragraph>
                    )}
                </div>
                <span className="rm-pill rm-pill-neutral">
                    {books.length} {books.length === 1 ? 'title' : 'titles'}
                </span>
            </div>

            {books.length === 0 ? (
                <div className="rm-surface py-6">
                    <Empty
                        className="cms-portal-empty"
                        description="No books have been selected for this shelf yet."
                        image={Empty.PRESENTED_IMAGE_SIMPLE}
                    />
                </div>
            ) : shouldUseCarousel ? (
                bookCarousel
            ) : (
                bookGrid
            )}
        </section>
    );
}

function ImageBlock({ block }) {
    if (!block.data.media_url) {
        return null;
    }

    return (
        <figure className="cms-portal-image-block">
            <img
                alt={block.data.alt ?? ''}
                loading="lazy"
                src={block.data.media_url}
            />
            {block.data.alt && (
                <figcaption className="cms-portal-image-caption">
                    {block.data.alt}
                </figcaption>
            )}
        </figure>
    );
}

function RichTextBlock({ block }) {
    return (
        <section className="cms-portal-rich-text">
            {block.data.heading && (
                <Typography.Title level={2} className="cms-portal-section-title">
                    {block.data.heading}
                </Typography.Title>
            )}
            <CmsBlockBody
                body={block.data.body}
                bodyFormat={block.data.body_format}
                className="cms-portal-section-copy"
            />
        </section>
    );
}

function CallToActionBlock({ block, interactive }) {
    const routeName = targetRoutes[block.data.target] ?? targetRoutes.catalogue;

    return (
        <section className="cms-portal-cta">
            <div className="min-w-0">
                {block.data.heading && (
                    <Typography.Title level={2} className="cms-portal-cta-title">
                        {block.data.heading}
                    </Typography.Title>
                )}
                {block.data.body && (
                    <Typography.Paragraph className="cms-portal-cta-copy">
                        {block.data.body}
                    </Typography.Paragraph>
                )}
            </div>
            {interactive ? (
                <InertiaButton href={route(routeName)} type="primary">
                    {block.data.label || 'Browse catalogue'}
                </InertiaButton>
            ) : (
                <Button type="primary">
                    {block.data.label || 'Browse catalogue'}
                </Button>
            )}
        </section>
    );
}

const renderers = {
    announcement: AnnouncementBlock,
    book_collection: BookCollectionBlock,
    call_to_action: CallToActionBlock,
    hero: HeroBlock,
    image: ImageBlock,
    rich_text: RichTextBlock,
};

export default function StudentPortalCmsContent({
    books = [],
    content,
    interactive = true,
}) {
    const booksById = Object.fromEntries(books.map((book) => [book.id, book]));
    const visibleBlocks = (
        Array.isArray(content?.blocks) ? content.blocks : []
    ).filter((block) => renderers[block.type] && block.is_visible !== false);

    if (visibleBlocks.length === 0) {
        return null;
    }

    return (
        <div className="cms-portal-stack">
            {visibleBlocks.map((block) => {
                const Block = renderers[block.type];

                return (
                    <Block
                        key={block.id}
                        block={block}
                        booksById={booksById}
                        interactive={interactive}
                    />
                );
            })}
        </div>
    );
}
