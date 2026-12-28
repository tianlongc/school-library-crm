import InertiaButton from '@/Components/InertiaButton';
import PageHeader from '@/Components/PageHeader';
import StaffLayout from '@/Layouts/StaffLayout';
import { jsonRequest } from '@/Utils/jsonRequest';
import { getRequestErrorMessage } from '@/Utils/requestErrorMessage';
import {
    ArrowRightOutlined,
    BarChartOutlined,
    BookOutlined,
    CheckCircleOutlined,
    CheckOutlined,
    MailOutlined,
    PlusOutlined,
    ReadOutlined,
    TeamOutlined,
} from '@ant-design/icons';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { App as AntdApp, Button, Tooltip } from 'antd';
import { useState } from 'react';

const dateFormatter = new Intl.DateTimeFormat('en-MY', {
    dateStyle: 'medium',
});

const dateTimeFormatter = new Intl.DateTimeFormat('en-MY', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

const formatDate = (value) =>
    value ? dateFormatter.format(new Date(value)) : '—';

const formatDateTime = (value) =>
    value ? dateTimeFormatter.format(new Date(value)) : '—';

const pluralize = (count, singular, plural = `${singular}s`) =>
    `${count} ${count === 1 ? singular : plural}`;

function getOverdueDays(dueAt) {
    if (!dueAt) {
        return null;
    }

    const diffMs = Date.now() - new Date(dueAt).getTime();

    if (Number.isNaN(diffMs) || diffMs <= 0) {
        return null;
    }

    return Math.max(1, Math.floor(diffMs / 86_400_000));
}

const activityLabels = {
    issued: { label: 'Issued', className: 'is-issued' },
    returned: { label: 'Returned', className: 'is-returned' },
    renewed: { label: 'Renewed', className: 'is-renewed' },
};

export default function Dashboard({
    attention = { overdue: 0, return_requested: 0 },
    overview = { active: 0, due_today: 0, overdue: 0, return_requested: 0 },
    actionableLoans = { return_requested: [], overdue: [] },
    recentActivity = [],
    libraryOverview = {
        total_titles: 0,
        total_copies: 0,
        available_copies: 0,
        total_members: 0,
        active_members: 0,
        restricted_members: 0,
    },
}) {
    const { auth } = usePage().props;
    const { message, modal } = AntdApp.useApp();

    const defaultTab =
        (attention.return_requested ?? 0) > 0 || (attention.overdue ?? 0) === 0
            ? 'return_requested'
            : 'overdue';

    const [activeQueue, setActiveQueue] = useState(defaultTab);
    const [remindingLoanId, setRemindingLoanId] = useState(null);

    const activeRecords = actionableLoans[activeQueue] ?? [];
    const activeTotalCount =
        activeQueue === 'return_requested'
            ? (attention.return_requested ?? 0)
            : (attention.overdue ?? 0);

    const reloadDashboard = () =>
        router.reload({
            only: [
                'attention',
                'overview',
                'actionableLoans',
                'recentActivity',
                'libraryOverview',
            ],
        });

    const confirmReturn = (loan) => {
        const isReturnRequested = loan.status === 'return_requested';

        modal.confirm({
            title: isReturnRequested
                ? 'Confirm book received?'
                : 'Record this book as returned?',
            content: isReturnRequested
                ? `Confirm staff has physically received ${loan.book.title} from ${loan.member.name}.`
                : `${loan.book.title} will be checked in from ${loan.member.name}.`,
            okText: isReturnRequested ? 'Confirm received' : 'Record return',
            cancelText: 'Cancel',
            async onOk() {
                try {
                    const payload = await jsonRequest({
                        url: route('staff.loans.return', loan.id),
                        method: 'POST',
                    });

                    message.success(payload.message);
                    reloadDashboard();
                } catch (requestError) {
                    message.error(
                        getRequestErrorMessage(
                            requestError,
                            'The return could not be confirmed. Try again.',
                        ),
                    );

                    throw requestError;
                }
            },
        });
    };

    const queueReminder = async (loan) => {
        setRemindingLoanId(loan.id);

        try {
            const payload = await jsonRequest({
                url: route('staff.reports.overdue.reminder', loan.id),
                method: 'POST',
            });

            message.success(payload.message);
            reloadDashboard();
        } catch (requestError) {
            message.error(
                getRequestErrorMessage(
                    requestError,
                    'The overdue reminder could not be queued. Try again.',
                ),
            );
        } finally {
            setRemindingLoanId(null);
        }
    };

    const overviewItems = [
        {
            key: 'active',
            label: 'Active loans',
            value: overview.active,
            note:
                overview.active === 0
                    ? 'No books currently out'
                    : `${pluralize(overview.active, 'book')} in circulation`,
            href: route('staff.loans.index', { status: 'active' }),
            tone: 'neutral',
        },
        {
            key: 'due_today',
            label: 'Due today',
            value: overview.due_today,
            note:
                overview.due_today === 0
                    ? 'Nothing due before midnight'
                    : `${pluralize(overview.due_today, 'loan')} due before midnight`,
            href: route('staff.loans.index', { status: 'active' }),
            tone: overview.due_today > 0 ? 'attention' : 'neutral',
        },
        {
            key: 'overdue',
            label: 'Overdue',
            value: overview.overdue,
            note:
                overview.overdue === 0
                    ? 'All active loans on schedule'
                    : `${pluralize(overview.overdue, 'overdue loan')} to follow up`,
            href: route('staff.loans.index', { status: 'overdue' }),
            tone: overview.overdue > 0 ? 'urgent' : 'neutral',
        },
        {
            key: 'return_requested',
            label: 'Return requests',
            value: overview.return_requested,
            note:
                overview.return_requested === 0
                    ? 'Desk check-in queue clear'
                    : `${pluralize(overview.return_requested, 'return request')} awaiting check-in`,
            href: route('staff.loans.index', { status: 'return_requested' }),
            tone: overview.return_requested > 0 ? 'attention' : 'neutral',
        },
    ];

    const quickShortcuts = [
        {
            key: 'returns',
            label: 'Process returns',
            meta:
                overview.return_requested > 0
                    ? pluralize(overview.return_requested, 'request')
                    : 'View loan desk',
            href: route('staff.loans.index', {
                status:
                    overview.return_requested > 0 ? 'return_requested' : '',
            }),
            icon: <ReadOutlined aria-hidden="true" />,
        },
        {
            key: 'catalogue',
            label: 'Search catalogue',
            meta: pluralize(libraryOverview.total_titles, 'title'),
            href: route('staff.books.index'),
            icon: <BookOutlined aria-hidden="true" />,
        },
        ...(auth.can.viewMembers
            ? [
                  {
                      key: 'members',
                      label: 'Find member',
                      meta: pluralize(libraryOverview.total_members, 'member'),
                      href: route('staff.members.index'),
                      icon: <TeamOutlined aria-hidden="true" />,
                  },
              ]
            : []),
        ...(auth.can.viewReports
            ? [
                  {
                      key: 'overdue-report',
                      label: 'Overdue report',
                      meta:
                          overview.overdue > 0
                              ? `${overview.overdue} to review`
                              : 'Export & reminders',
                      href: route('staff.reports.overdue'),
                      icon: <BarChartOutlined aria-hidden="true" />,
                  },
              ]
            : [
                  {
                      key: 'all-loans',
                      label: 'All loans',
                      meta: 'Full circulation ledger',
                      href: route('staff.loans.index'),
                      icon: <ReadOutlined aria-hidden="true" />,
                  },
              ]),
    ];

    return (
        <StaffLayout title="Desk overview">
            <Head title="Desk overview" />

            <PageHeader
                actions={
                    auth.can.issueLoans ? (
                        <InertiaButton
                            href={route('staff.loans.create')}
                            icon={<PlusOutlined aria-hidden="true" />}
                            type="primary"
                        >
                            Issue book
                        </InertiaButton>
                    ) : undefined
                }
                description="Daily borrowing queues, physical return check-ins, and circulation status."
                title="Circulation desk"
            />

            <section
                className="ws-overview-strip"
                aria-label="Circulation overview"
            >
                {overviewItems.map((item) => (
                    <Link
                        key={item.key}
                        href={item.href}
                        className={`ws-metric-cell is-${item.tone}`}
                        prefetch
                    >
                        <div className="ws-metric-top">
                            <span className="ws-metric-label">
                                {item.label}
                            </span>
                            <ArrowRightOutlined
                                className="ws-metric-arrow"
                                aria-hidden="true"
                            />
                        </div>
                        <span className="ws-metric-value">{item.value}</span>
                        <span className="ws-metric-note">{item.note}</span>
                    </Link>
                ))}
            </section>

            <div className="ws-dashboard-grid">
                <section
                    className="ws-panel ws-attention-panel"
                    aria-label="Needs attention"
                >
                    <div className="ws-panel-header">
                        <div
                            className="ws-filter-tabs"
                            role="tablist"
                            aria-label="Needs attention queues"
                        >
                            <button
                                type="button"
                                role="tab"
                                aria-selected={
                                    activeQueue === 'return_requested'
                                }
                                className={`ws-filter-tab${activeQueue === 'return_requested' ? ' is-active' : ''}`}
                                onClick={() =>
                                    setActiveQueue('return_requested')
                                }
                            >
                                <span>Return requests</span>
                                <span
                                    className={`ws-filter-count${(attention.return_requested ?? 0) > 0 ? ' is-attention' : ''}`}
                                >
                                    {attention.return_requested ?? 0}
                                </span>
                            </button>

                            <button
                                type="button"
                                role="tab"
                                aria-selected={activeQueue === 'overdue'}
                                className={`ws-filter-tab${activeQueue === 'overdue' ? ' is-active' : ''}`}
                                onClick={() => setActiveQueue('overdue')}
                            >
                                <span>Overdue loans</span>
                                <span
                                    className={`ws-filter-count${(attention.overdue ?? 0) > 0 ? ' is-urgent' : ''}`}
                                >
                                    {attention.overdue ?? 0}
                                </span>
                            </button>
                        </div>

                        <Link
                            href={route('staff.loans.index', {
                                status: activeQueue,
                            })}
                            className="ws-panel-link"
                            prefetch
                        >
                            Open full ledger
                        </Link>
                    </div>

                    {activeRecords.length === 0 ? (
                        <div className="ws-queue-empty">
                            <CheckCircleOutlined
                                className="ws-queue-empty-icon"
                                aria-hidden="true"
                            />
                            <p className="ws-queue-empty-title">
                                {activeQueue === 'return_requested'
                                    ? 'No pending return confirmations'
                                    : 'No overdue loans right now'}
                            </p>
                            <p className="ws-queue-empty-copy">
                                {activeQueue === 'return_requested'
                                    ? 'Return requests submitted by members will appear here for physical check-in.'
                                    : 'Every unreturned book without a return request is still within its due date.'}
                            </p>
                        </div>
                    ) : (
                        <div className="ws-queue-list" role="list">
                            {activeRecords.map((loan) => {
                                const isReturnRequested =
                                    loan.status === 'return_requested';
                                const overdueDays = getOverdueDays(loan.due_at);

                                return (
                                    <article
                                        key={loan.id}
                                        role="listitem"
                                        className={`ws-queue-row is-${loan.status}`}
                                    >
                                        <div className="ws-queue-main">
                                            <div className="ws-queue-book">
                                                <span className="ws-cell-primary">
                                                    {loan.book.title}
                                                </span>
                                                <span className="ws-cell-mono">
                                                    ISBN {loan.book.isbn}
                                                </span>
                                            </div>

                                            <div className="ws-queue-member">
                                                <span className="ws-queue-member-name">
                                                    {loan.member.name}
                                                </span>
                                                <span className="ws-cell-mono">
                                                    {loan.member.member_number}
                                                </span>
                                            </div>

                                            <div className="ws-queue-timing">
                                                {isReturnRequested ? (
                                                    <>
                                                        <span className="ws-cell-attention-meta">
                                                            Requested{' '}
                                                            {formatDate(
                                                                loan.return_requested_at,
                                                            )}
                                                        </span>
                                                        <span className="ws-cell-secondary">
                                                            Due{' '}
                                                            {formatDate(
                                                                loan.due_at,
                                                            )}
                                                        </span>
                                                    </>
                                                ) : (
                                                    <>
                                                        <span className="ws-cell-overdue-meta">
                                                            {overdueDays
                                                                ? `${overdueDays}d overdue`
                                                                : 'Overdue'}
                                                        </span>
                                                        <span className="ws-cell-secondary">
                                                            Due{' '}
                                                            {formatDate(
                                                                loan.due_at,
                                                            )}
                                                            {loan.overdue_reminder_last_queued_at
                                                                ? ` · Reminded ${formatDate(loan.overdue_reminder_last_queued_at)}`
                                                                : ''}
                                                        </span>
                                                    </>
                                                )}
                                            </div>
                                        </div>

                                        <div className="ws-queue-actions">
                                            {!isReturnRequested &&
                                            auth.can.sendOverdueReminders ? (
                                                <Tooltip title="Queue overdue reminder email">
                                                    <Button
                                                        size="small"
                                                        className="ws-action-secondary"
                                                        icon={
                                                            <MailOutlined aria-hidden="true" />
                                                        }
                                                        loading={
                                                            remindingLoanId ===
                                                            loan.id
                                                        }
                                                        onClick={() =>
                                                            void queueReminder(
                                                                loan,
                                                            )
                                                        }
                                                    >
                                                        Remind
                                                    </Button>
                                                </Tooltip>
                                            ) : null}

                                            {auth.can.returnLoans ? (
                                                <Button
                                                    size="small"
                                                    type={
                                                        isReturnRequested
                                                            ? 'primary'
                                                            : 'default'
                                                    }
                                                    className={
                                                        isReturnRequested
                                                            ? 'ws-action-confirm'
                                                            : 'ws-action-secondary'
                                                    }
                                                    icon={
                                                        <CheckOutlined aria-hidden="true" />
                                                    }
                                                    onClick={() =>
                                                        confirmReturn(loan)
                                                    }
                                                >
                                                    {isReturnRequested
                                                        ? 'Confirm received'
                                                        : 'Return'}
                                                </Button>
                                            ) : null}
                                        </div>
                                    </article>
                                );
                            })}
                        </div>
                    )}

                    {activeTotalCount > activeRecords.length && (
                        <div className="ws-panel-footer">
                            <Link
                                href={route('staff.loans.index', {
                                    status: activeQueue,
                                })}
                                className="ws-panel-link"
                                prefetch
                            >
                                View all{' '}
                                {activeQueue === 'return_requested'
                                    ? pluralize(
                                          activeTotalCount,
                                          'return request',
                                      )
                                    : pluralize(
                                          activeTotalCount,
                                          'overdue loan',
                                      )}{' '}
                                in Loans
                            </Link>
                        </div>
                    )}
                </section>

                <aside className="ws-dashboard-rail">
                    <section
                        className="ws-panel"
                        aria-label="Quick desk shortcuts"
                    >
                        <div className="ws-rail-header">
                            <h2 className="ws-rail-title">Quick actions</h2>
                        </div>
                        <div className="ws-quick-grid">
                            {quickShortcuts.map((shortcut) => (
                                <Link
                                    key={shortcut.key}
                                    href={shortcut.href}
                                    className="ws-quick-link"
                                    prefetch
                                >
                                    <span className="ws-quick-icon">
                                        {shortcut.icon}
                                    </span>
                                    <span className="ws-quick-copy">
                                        <span className="ws-quick-label">
                                            {shortcut.label}
                                        </span>
                                        <span className="ws-quick-meta">
                                            {shortcut.meta}
                                        </span>
                                    </span>
                                </Link>
                            ))}
                        </div>
                    </section>

                    <section
                        className="ws-panel"
                        aria-label="Recent circulation activity"
                    >
                        <div className="ws-rail-header">
                            <h2 className="ws-rail-title">
                                Recent circulation activity
                            </h2>
                            <Link
                                href={route('staff.loans.index')}
                                className="ws-panel-link"
                                prefetch
                            >
                                All loans
                            </Link>
                        </div>

                        {recentActivity.length === 0 ? (
                            <p className="ws-rail-empty">
                                No circulation activity recorded yet.
                            </p>
                        ) : (
                            <ol className="ws-activity-list">
                                {recentActivity.map((event) => {
                                    const badge =
                                        activityLabels[event.type] ??
                                        activityLabels.issued;

                                    return (
                                        <li
                                            key={event.id}
                                            className="ws-activity-item"
                                        >
                                            <div className="ws-activity-top">
                                                <span
                                                    className={`ws-activity-tag ${badge.className}`}
                                                >
                                                    {badge.label}
                                                </span>
                                                <time
                                                    dateTime={event.occurred_at}
                                                    className="ws-activity-time"
                                                >
                                                    {formatDateTime(
                                                        event.occurred_at,
                                                    )}
                                                </time>
                                            </div>
                                            <p className="ws-activity-book">
                                                {event.book_title}
                                            </p>
                                            <p className="ws-activity-meta">
                                                {event.member_name} (
                                                {event.member_number}) · by{' '}
                                                {event.actor_name}
                                            </p>
                                        </li>
                                    );
                                })}
                            </ol>
                        )}
                    </section>

                    <section
                        className="ws-panel"
                        aria-label="Library overview"
                    >
                        <div className="ws-rail-header">
                            <h2 className="ws-rail-title">Library overview</h2>
                        </div>
                        <dl className="ws-summary-rows">
                            <div className="ws-summary-row">
                                <dt>Catalogue</dt>
                                <dd>
                                    <strong>
                                        {pluralize(
                                            libraryOverview.total_titles,
                                            'title',
                                        )}
                                    </strong>
                                    <span>
                                        {pluralize(
                                            libraryOverview.total_copies,
                                            'copy',
                                            'copies',
                                        )}
                                    </span>
                                </dd>
                            </div>
                            <div className="ws-summary-row">
                                <dt>Available on shelf</dt>
                                <dd>
                                    <strong>
                                        {libraryOverview.available_copies}
                                    </strong>
                                    <span>
                                        of {libraryOverview.total_copies} copies
                                    </span>
                                </dd>
                            </div>
                            <div className="ws-summary-row">
                                <dt>Registered members</dt>
                                <dd>
                                    <strong>
                                        {libraryOverview.active_members} active
                                    </strong>
                                    <span>
                                        {libraryOverview.restricted_members > 0
                                            ? `${libraryOverview.restricted_members} restricted`
                                            : `${libraryOverview.total_members} total`}
                                    </span>
                                </dd>
                            </div>
                        </dl>
                    </section>
                </aside>
            </div>
        </StaffLayout>
    );
}
