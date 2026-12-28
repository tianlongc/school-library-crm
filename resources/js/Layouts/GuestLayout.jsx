import ApplicationLogo from '@/Components/ApplicationLogo';
import { Link } from '@inertiajs/react';

const SPECIMEN_ROWS = [
    {
        date: '14/08/2026',
        callNo: 'FIC 823.9',
        dueDate: '28/08/2026',
        status: 'RETURNED',
    },
    {
        date: '02/09/2026',
        callNo: 'SCI 530.1',
        dueDate: '16/09/2026',
        status: 'ACTIVE',
    },
];

function BackArrowIcon() {
    return (
        <svg
            width="15"
            height="15"
            viewBox="0 0 16 16"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <path
                d="M12.5 8H3.5M3.5 8L7.25 4.25M3.5 8L7.25 11.75"
                stroke="currentColor"
                strokeWidth="1.6"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </svg>
    );
}

export default function GuestLayout({
    children,
    title = 'Rimbun',
    description = 'Sign in to open your school library workspace.',
    footer = null,
}) {
    return (
        <div className="rimbun-auth-shell">
            <a href="#guest-content" className="ui-skip-link">
                Skip to form
            </a>

            <div className="rimbun-auth-top-stripe" aria-hidden="true" />

            <header className="rimbun-auth-mobile-bar">
                <Link
                    href="/"
                    className="rimbun-auth-mobile-brand"
                    aria-label="Rimbun home"
                    prefetch
                >
                    <ApplicationLogo className="h-7 w-7 shrink-0 text-white" />
                    <span>
                        <span className="rimbun-auth-mobile-brand-name">
                            Rimbun
                        </span>
                        <span className="rimbun-auth-mobile-brand-sub">
                            School Library
                        </span>
                    </span>
                </Link>

                <Link
                    href="/"
                    className="rimbun-auth-mobile-home"
                    prefetch
                >
                    Home
                </Link>
            </header>

            <div className="rimbun-auth-frame">
                <aside className="rimbun-auth-spine">
                    <Link
                        href="/"
                        className="rimbun-auth-brand"
                        aria-label="Rimbun home"
                        prefetch
                    >
                        <ApplicationLogo className="h-11 w-11 shrink-0 text-white" />
                        <span>
                            <span className="rimbun-auth-brand-name">
                                Rimbun
                            </span>
                            <span className="rimbun-auth-brand-sub">
                                School Library
                            </span>
                        </span>
                    </Link>

                    <div className="rimbun-auth-spine-body">
                        <h2 className="rimbun-auth-spine-heading">
                            One library desk for every reader.
                        </h2>
                        <p className="rimbun-auth-spine-copy">
                            Members and library staff sign in through this same
                            entry. Your library role determines your workspace.
                        </p>

                        <div
                            className="rimbun-auth-specimen"
                            aria-hidden="true"
                        >
                            <div className="rimbun-auth-specimen-head">
                                <span className="rimbun-auth-specimen-title">
                                    RIMBUN BORROWER CARD &middot; ACTIVE MEMBER &middot; SELF-BORROW &amp; RETURNS
                                </span>
                                <span className="rimbun-auth-specimen-seal" />
                            </div>

                            <div className="rimbun-auth-specimen-rule" />

                            <table className="rimbun-auth-specimen-table">
                                <thead>
                                    <tr>
                                        <th scope="col">DATE</th>
                                        <th scope="col">CALL NO.</th>
                                        <th scope="col">DUE DATE</th>
                                        <th scope="col">STATUS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {SPECIMEN_ROWS.map((row) => (
                                        <tr key={row.callNo}>
                                            <td>{row.date}</td>
                                            <td>{row.callNo}</td>
                                            <td>{row.dueDate}</td>
                                            <td>{row.status}</td>
                                        </tr>
                                    ))}
                                    <tr className="rimbun-auth-specimen-blank">
                                        <td />
                                        <td />
                                        <td />
                                        <td />
                                    </tr>
                                    <tr className="rimbun-auth-specimen-blank">
                                        <td />
                                        <td />
                                        <td />
                                        <td />
                                    </tr>
                                    <tr className="rimbun-auth-specimen-blank">
                                        <td />
                                        <td />
                                        <td />
                                        <td />
                                    </tr>
                                </tbody>
                            </table>

                            <span className="rimbun-auth-specimen-stamp">
                                VERIFIED ACCESS
                            </span>
                        </div>
                    </div>

                    <Link
                        href="/"
                        className="rimbun-auth-back-link"
                        prefetch
                    >
                        <BackArrowIcon />
                        <span>Back to Rimbun home</span>
                    </Link>
                </aside>

                <main
                    id="guest-content"
                    tabIndex="-1"
                    className="rimbun-auth-main"
                >
                    <div className="rimbun-auth-sheet">
                        <header className="rimbun-auth-sheet-header">
                            <h1 className="rimbun-auth-sheet-title">{title}</h1>
                            {description && (
                                <p className="rimbun-auth-sheet-description">
                                    {description}
                                </p>
                            )}
                        </header>

                        {children}

                        {footer && (
                            <footer className="rimbun-auth-sheet-footer">
                                {footer}
                            </footer>
                        )}
                    </div>
                </main>
            </div>
        </div>
    );
}
