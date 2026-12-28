import ApplicationLogo from '@/Components/ApplicationLogo';
import InertiaButton from '@/Components/InertiaButton';
import { BRAND_NAME, BRAND_SUBTITLE, BRAND_TAGLINE } from '@/Utils/brand';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import MarqueeModule from 'react-fast-marquee';

const Marquee = MarqueeModule.default ?? MarqueeModule;

const marqueeAnnouncements = [
    'Live school catalogue & copy availability',
    'Digital library cards for every member',
    'Self-service borrowing & return requests',
    'Desk return confirmation & overdue reminders',
    'Student reading community & trending books',
    'School-wide circulation rules & portal CMS',
];

function usePrefersReducedMotion() {
    const [prefersReducedMotion, setPrefersReducedMotion] = useState(false);

    useEffect(() => {
        const mediaQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
        const update = () => setPrefersReducedMotion(mediaQuery.matches);

        update();
        mediaQuery.addEventListener?.('change', update);

        return () => mediaQuery.removeEventListener?.('change', update);
    }, []);

    return prefersReducedMotion;
}

function AnnouncementMarqueeBar() {
    const prefersReducedMotion = usePrefersReducedMotion();

    return (
        <section
            className="rimbun-marquee-bar"
            aria-label="Rimbun library announcements"
        >
            {prefersReducedMotion ? (
                <ul className="rimbun-marquee-static">
                    {marqueeAnnouncements.map((item) => (
                        <li key={item} className="rimbun-marquee-item">
                            <span>{item}</span>
                        </li>
                    ))}
                </ul>
            ) : (
                <>
                    <div aria-hidden="true">
                        <Marquee
                            autoFill
                            gradient={false}
                            pauseOnHover
                            speed={32}
                        >
                            {marqueeAnnouncements.map((item) => (
                                <span
                                    key={item}
                                    className="rimbun-marquee-item"
                                >
                                    <span>{item}</span>
                                    <span
                                        className="rimbun-marquee-sep"
                                        aria-hidden="true"
                                    >
                                        &middot;
                                    </span>
                                </span>
                            ))}
                        </Marquee>
                    </div>
                    <ul className="sr-only">
                        {marqueeAnnouncements.map((item) => (
                            <li key={item}>{item}</li>
                        ))}
                    </ul>
                </>
            )}
        </section>
    );
}

const communityFeatures = [
    'Book recommendations',
    'Peer comments & likes',
    'Category filters',
    'Trending titles',
];

const staffDeskFeatures = [
    'Loan issuance & renewals',
    'Desk return confirmation',
    'Overdue email reminders',
    'Circulation rules & portal CMS',
];

const workspaceRoles = [
    {
        title: 'Students',
        description:
            'Browse live catalogue availability, show your digital library card, track active due dates, request returns, and join the reading community.',
    },
    {
        title: 'Librarians',
        description:
            'Maintain books, copies, and categories, issue and renew loans, confirm physical returns at the desk, moderate community reports, and queue overdue reminders.',
    },
    {
        title: 'Administrators',
        description:
            'Assign student, librarian, and administrator roles, configure circulation limits and renewal rules, and edit, preview, and publish the student portal homepage.',
    },
];

function formatDueDate(isoDate) {
    if (!isoDate) {
        return null;
    }

    const parsed = new Date(isoDate);

    if (Number.isNaN(parsed.getTime())) {
        return null;
    }

    const parts = new Intl.DateTimeFormat('en-GB', {
        day: '2-digit',
        month: 'short',
    }).formatToParts(parsed);

    const day = parts.find((part) => part.type === 'day')?.value;
    const month = parts.find((part) => part.type === 'month')?.value;

    if (!day || !month) {
        return null;
    }

    return `${day} ${month}`.toUpperCase();
}

function getAvailabilityStamp(book) {
    const availableCopies = Number(book.available_copies ?? 0);

    if (availableCopies > 0) {
        const copyWord = availableCopies === 1 ? 'COPY' : 'COPIES';

        return {
            available: true,
            label: `AVAILABLE · ${availableCopies} ${copyWord}`,
        };
    }

    const dueLabel = formatDueDate(book.next_due_at);

    return {
        available: false,
        label: dueLabel ? `ON LOAN · DUE ${dueLabel}` : 'ON LOAN',
    };
}

function BookShelfSlot({ book, index }) {
    const stamp = getAvailabilityStamp(book);
    const categoryLabel = (book.category_name || 'GENERAL').toUpperCase();
    const isbnLabel = book.isbn || 'CATALOGUED';
    const coverAlt = book.author
        ? `${book.title} by ${book.author}`
        : book.title;

    return (
        <article className="rimbun-shelf-slot">
            <div className="rimbun-book-figure">
                {book.cover_url ? (
                    <div className="rimbun-book-cover">
                        <img
                            src={book.cover_url}
                            alt={coverAlt}
                            className="rimbun-book-cover-img"
                            loading="eager"
                        />
                        <span
                            className="rimbun-book-spine-crease"
                            aria-hidden="true"
                        />
                    </div>
                ) : (
                    <div
                        className={`rimbun-book-cover rimbun-book-cloth rimbun-book-cloth-${index % 4}`}
                        role="img"
                        aria-label={coverAlt}
                    >
                        <span
                            className="rimbun-book-spine-crease"
                            aria-hidden="true"
                        />
                        <div className="rimbun-book-cloth-frame">
                            <span className="rimbun-book-cloth-title">
                                {book.title}
                            </span>
                            {book.author && (
                                <span className="rimbun-book-cloth-author">
                                    {book.author}
                                </span>
                            )}
                        </div>
                    </div>
                )}
            </div>

            <div className="rimbun-shelf-ledge-mobile" aria-hidden="true">
                <img
                    src="/images/rimbun/plates/shelf-ledge.png"
                    alt=""
                    className="rimbun-shelf-ledge-img"
                    width="1680"
                    height="144"
                />
            </div>

            <div className="rimbun-due-slip">
                <div className="rimbun-slip-header">
                    <p className="rimbun-slip-category" title={categoryLabel}>
                        {categoryLabel}
                    </p>
                    <p className="rimbun-slip-isbn" title={isbnLabel}>
                        {isbnLabel}
                    </p>
                </div>

                <div className="rimbun-slip-book-meta">
                    <h3 className="rimbun-slip-title" title={book.title}>
                        {book.title}
                    </h3>
                    {book.author && (
                        <p className="rimbun-slip-author" title={book.author}>
                            {book.author}
                        </p>
                    )}
                </div>

                <div className="rimbun-slip-stamp-row">
                    <span
                        className={`rimbun-stamp ${stamp.available ? 'is-available' : 'is-on-loan'}`}
                    >
                        {stamp.label}
                    </span>
                </div>
            </div>
        </article>
    );
}

export default function Welcome({
    auth = {},
    canLogin = true,
    canRegister = false,
    featuredBooks = [],
    catalogueStats = {},
}) {
    const isAuthenticated = Boolean(auth?.user);
    const shelfBooks = Array.isArray(featuredBooks)
        ? featuredBooks.slice(0, 4)
        : [];
    const totalBooks = Number(catalogueStats?.total_books ?? 0);
    const availableBooks = Number(catalogueStats?.available_books ?? 0);
    const totalCategories = Number(catalogueStats?.total_categories ?? 0);

    return (
        <>
            <Head>
                <title>{`${BRAND_NAME} ${BRAND_SUBTITLE}`}</title>
                <meta
                    name="description"
                    content="Browse live school books, show your digital library card, join the reading community, and confirm returns at the desk."
                    head-key="description"
                />
            </Head>

            <div className="rimbun-welcome">
                <a href="#main-content" className="ui-skip-link">
                    Skip to main content
                </a>

                <div className="rimbun-binding-stripe" aria-hidden="true" />

                <header className="rimbun-header">
                    <div className="rimbun-header-inner">
                        <Link
                            href="/"
                            className="rimbun-brand-link"
                            aria-label={`${BRAND_NAME} ${BRAND_SUBTITLE} home`}
                            prefetch
                        >
                            <ApplicationLogo className="rimbun-brand-emblem" />
                            <span className="rimbun-brand-wordmark">
                                {BRAND_NAME}
                            </span>
                        </Link>

                        <nav
                            className="rimbun-nav"
                            aria-label="Primary navigation"
                        >
                            <a href="#catalogue" className="rimbun-nav-link">
                                Catalogue
                            </a>
                            <span
                                className="rimbun-nav-dot"
                                aria-hidden="true"
                            >
                                &middot;
                            </span>
                            <a href="#community" className="rimbun-nav-link">
                                Community
                            </a>
                            <span
                                className="rimbun-nav-dot"
                                aria-hidden="true"
                            >
                                &middot;
                            </span>
                            <a href="#for-schools" className="rimbun-nav-link">
                                For Schools
                            </a>
                        </nav>

                        <div
                            className="rimbun-header-actions"
                            aria-label="Account actions"
                        >
                            {isAuthenticated ? (
                                <InertiaButton
                                    href={route('dashboard')}
                                    type="primary"
                                    className="rimbun-header-primary-btn"
                                >
                                    Open dashboard
                                </InertiaButton>
                            ) : (
                                <>
                                    {canLogin && (
                                        <InertiaButton
                                            href={route('login')}
                                            type="text"
                                            className="rimbun-header-signin-btn"
                                        >
                                            Sign in
                                        </InertiaButton>
                                    )}
                                    {canRegister && (
                                        <InertiaButton
                                            href={route('register')}
                                            type="primary"
                                            className="rimbun-header-primary-btn"
                                        >
                                            Create account
                                        </InertiaButton>
                                    )}
                                </>
                            )}
                        </div>
                    </div>
                </header>

                <main id="main-content" tabIndex="-1">
                    <section
                        className="rimbun-masthead"
                        aria-labelledby="welcome-title"
                    >
                        <div className="rimbun-masthead-grid">
                            <div className="rimbun-masthead-copy">
                                <h1
                                    id="welcome-title"
                                    className="rimbun-masthead-title"
                                >
                                    {BRAND_TAGLINE}
                                </h1>
                                <p className="rimbun-masthead-lede">
                                    Browse live school books, show your digital
                                    library card, join the reading community,
                                    and confirm returns at the desk.
                                </p>
                            </div>

                            <div className="rimbun-masthead-entry">
                                <dl
                                    className="rimbun-register-ledger"
                                    aria-label="Live catalogue summary"
                                >
                                    <div className="rimbun-register-cell">
                                        <dt className="rimbun-register-label">
                                            Titles
                                        </dt>
                                        <dd className="rimbun-register-value">
                                            {totalBooks}
                                        </dd>
                                    </div>
                                    <div className="rimbun-register-cell">
                                        <dt className="rimbun-register-label">
                                            On shelf
                                        </dt>
                                        <dd className="rimbun-register-value">
                                            {availableBooks}
                                        </dd>
                                    </div>
                                    <div className="rimbun-register-cell">
                                        <dt className="rimbun-register-label">
                                            Categories
                                        </dt>
                                        <dd className="rimbun-register-value">
                                            {totalCategories}
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        </div>
                    </section>

                    <AnnouncementMarqueeBar />

                    <section
                        id="catalogue"
                        className="rimbun-shelf-section"
                        aria-labelledby="catalogue-heading"
                    >
                        <h2 id="catalogue-heading" className="sr-only">
                            Featured library shelf
                        </h2>

                        {shelfBooks.length > 0 ? (
                            <div className="rimbun-shelf-stage">
                                <div
                                    className="rimbun-shelf-ledge-desktop"
                                    aria-hidden="true"
                                >
                                    <img
                                        src="/images/rimbun/plates/shelf-ledge.png"
                                        alt=""
                                        className="rimbun-shelf-ledge-img"
                                        width="1680"
                                        height="144"
                                    />
                                </div>

                                <div
                                    className="rimbun-shelf-grid"
                                    data-count={shelfBooks.length}
                                >
                                    {shelfBooks.map((book, index) => (
                                        <BookShelfSlot
                                            key={book.id}
                                            book={book}
                                            index={index}
                                        />
                                    ))}
                                </div>
                            </div>
                        ) : (
                            <div className="rimbun-shelf-empty">
                                <img
                                    src="/images/rimbun/plates/shelf-ledge.png"
                                    alt=""
                                    aria-hidden="true"
                                    className="rimbun-shelf-ledge-img"
                                    width="1680"
                                    height="144"
                                />
                                <div className="rimbun-shelf-empty-slip">
                                    <p className="rimbun-shelf-empty-title">
                                        Shelf catalogue is empty
                                    </p>
                                    <p className="rimbun-shelf-empty-copy">
                                        Titles added to the {BRAND_NAME}{' '}
                                        catalogue appear here with live shelf
                                        availability and due dates.
                                    </p>
                                </div>
                            </div>
                        )}
                    </section>

                    <section
                        className="rimbun-capabilities-band"
                        aria-label="Library workspace capabilities"
                    >
                        <div className="rimbun-capabilities-grid">
                            <div
                                id="community"
                                className="rimbun-capability-col"
                            >
                                <h2 className="rimbun-capability-heading">
                                    Student Reading Community
                                </h2>
                                <p className="rimbun-capability-copy">
                                    Share book recommendations with classmates,
                                    comment on and like peer posts, filter
                                    discussions by category, and follow trending
                                    titles across the school.
                                </p>
                                <ul className="rimbun-capability-list">
                                    {communityFeatures.map((feature) => (
                                        <li
                                            key={feature}
                                            className="rimbun-capability-tag"
                                        >
                                            {feature}
                                        </li>
                                    ))}
                                </ul>
                            </div>

                            <div
                                id="for-schools"
                                className="rimbun-capability-col"
                            >
                                <h2 className="rimbun-capability-heading">
                                    Staff Circulation Desk
                                </h2>
                                <p className="rimbun-capability-copy">
                                    Issue and renew loans, confirm physical
                                    returns before closing loans, queue overdue
                                    email reminders, configure circulation
                                    rules, and publish the student portal
                                    homepage.
                                </p>
                                <ul className="rimbun-capability-list">
                                    {staffDeskFeatures.map((feature) => (
                                        <li
                                            key={feature}
                                            className="rimbun-capability-tag"
                                        >
                                            {feature}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        </div>
                    </section>

                    <section
                        className="rimbun-roles-band"
                        aria-labelledby="roles-heading"
                    >
                        <h2 id="roles-heading" className="sr-only">
                            Roles in {BRAND_NAME}
                        </h2>
                        <div className="rimbun-roles-grid">
                            {workspaceRoles.map((role) => (
                                <article
                                    key={role.title}
                                    className="rimbun-role-col"
                                >
                                    <h3 className="rimbun-role-heading">
                                        {role.title}
                                    </h3>
                                    <p className="rimbun-role-copy">
                                        {role.description}
                                    </p>
                                </article>
                            ))}
                        </div>
                    </section>
                </main>

                <footer className="rimbun-footer">
                    <div className="rimbun-footer-inner">
                        <p className="rimbun-footer-brand">
                            <strong>
                                {BRAND_NAME} {BRAND_SUBTITLE}
                            </strong>
                            <span aria-hidden="true">&middot;</span>
                            <span>{BRAND_TAGLINE}</span>
                        </p>
                        <p className="rimbun-footer-copy">
                            &copy; {new Date().getFullYear()} {BRAND_NAME}
                        </p>
                    </div>
                </footer>
            </div>
        </>
    );
}
