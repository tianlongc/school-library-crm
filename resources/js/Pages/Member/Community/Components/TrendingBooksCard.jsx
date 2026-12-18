import BookReferenceCard from '@/Components/Books/BookReferenceCard';

export default function TrendingBooksCard({ books = [] }) {
    return (
        <section
            aria-labelledby="community-trending-title"
            className="rm-sidebar-panel"
        >
            <h2
                id="community-trending-title"
                className="rm-sidebar-panel-title"
            >
                Trending this week
            </h2>

            {books.length === 0 ? (
                <p className="rm-section-subtitle">
                    No books have recent discussions yet.
                </p>
            ) : (
                <ol className="rm-trending-list">
                    {books.map((book, index) => (
                        <li key={book.id}>
                            <BookReferenceCard
                                book={book}
                                compact
                                href={route('member.books.index', {
                                    search: book.title,
                                })}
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
        </section>
    );
}
