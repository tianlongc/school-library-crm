import MobileRecord from '@/Components/Tables/MobileRecord';
import ServerDataTable from '@/Components/Tables/ServerDataTable';
import { getSortOrder } from '@/Components/Tables/tableQuery';
import CheckOutlined from '@ant-design/icons/CheckOutlined';
import RedoOutlined from '@ant-design/icons/RedoOutlined';
import { Button, Space, Tooltip, Typography } from 'antd';
import { useMemo } from 'react';

const statusMeta = {
    active: {
        label: 'Active',
        className: 'is-active',
    },
    overdue: {
        label: 'Overdue',
        className: 'is-overdue',
    },
    return_requested: {
        label: 'Return requested',
        className: 'is-return-requested',
    },
    returned: {
        label: 'Returned',
        className: 'is-returned',
    },
};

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

function LoanStatusPill({ status }) {
    const details = statusMeta[status] ?? {
        label: 'Unknown',
        className: 'is-returned',
    };

    return (
        <span className={`ws-status-pill ${details.className}`}>
            <span className="ws-status-dot" aria-hidden="true" />
            <span>{details.label}</span>
        </span>
    );
}

function LoanAction({
    canRenew,
    canReturn,
    loan,
    onRenew,
    onReturn,
    maxRenewals,
    renewalDays,
}) {
    if (loan.returned_at) {
        return <span className="ws-cell-muted">Completed</span>;
    }

    const isReturnRequested = loan.status === 'return_requested';
    const isRenewable =
        canRenew &&
        loan.status === 'active' &&
        (loan.renewal_count ?? 0) < maxRenewals;

    if (!isRenewable && !canReturn) {
        return <span className="ws-cell-muted">—</span>;
    }

    return (
        <Space size={6} wrap className="ws-row-actions">
            {isRenewable ? (
                <Tooltip
                    title={`Extend the current due date by ${renewalDays} days`}
                >
                    <Button
                        aria-label={`Renew ${loan.book.title} for ${loan.member.name}`}
                        className="ws-action-secondary"
                        icon={<RedoOutlined aria-hidden="true" />}
                        onClick={() => onRenew(loan)}
                        size="small"
                    >
                        Renew
                    </Button>
                </Tooltip>
            ) : null}

            {canReturn ? (
                <Tooltip
                    title={
                        isReturnRequested
                            ? 'Confirm the returned book was received'
                            : 'Record this book as returned'
                    }
                >
                    <Button
                        aria-label={
                            isReturnRequested
                                ? `Confirm receipt of ${loan.book.title} from ${loan.member.name}`
                                : `Return ${loan.book.title} from ${loan.member.name}`
                        }
                        className={
                            isReturnRequested
                                ? 'ws-action-confirm'
                                : 'ws-action-secondary'
                        }
                        icon={<CheckOutlined aria-hidden="true" />}
                        onClick={() => onReturn(loan)}
                        size="small"
                        type={isReturnRequested ? 'primary' : 'default'}
                    >
                        {isReturnRequested ? 'Confirm received' : 'Return'}
                    </Button>
                </Tooltip>
            ) : null}
        </Space>
    );
}

export default function LoanTable({
    canRenew,
    canReturn,
    filters,
    loading,
    loans,
    meta,
    onPageChange,
    onRenew,
    onReturn,
    onTableChange,
}) {
    const { max_renewals: maxRenewals, renewal_period_days: renewalDays } =
        meta.circulation_settings;

    const columns = useMemo(
        () => [
            {
                title: 'Member',
                key: 'member_name',
                sorter: true,
                sortOrder: getSortOrder(filters, 'member_name'),
                width: 210,
                render: (_, loan) => (
                    <div className="ws-cell-stack">
                        <span className="ws-cell-primary">
                            {loan.member.name}
                        </span>
                        <span className="ws-cell-mono">
                            {loan.member.member_number}
                        </span>
                    </div>
                ),
            },
            {
                title: 'Book',
                key: 'book_title',
                sorter: true,
                sortOrder: getSortOrder(filters, 'book_title'),
                width: 270,
                render: (_, loan) => (
                    <div className="ws-cell-stack">
                        <span className="ws-cell-primary">
                            {loan.book.title}
                        </span>
                        <span className="ws-cell-mono">
                            ISBN {loan.book.isbn}
                        </span>
                    </div>
                ),
            },
            {
                title: 'Status',
                key: 'status',
                width: 168,
                render: (_, loan) => (
                    <div className="ws-cell-stack">
                        <LoanStatusPill status={loan.status} />
                        {loan.renewal_count > 0 ? (
                            <span className="ws-cell-secondary">
                                Renewed {loan.renewal_count}{' '}
                                {loan.renewal_count === 1 ? 'time' : 'times'}
                            </span>
                        ) : null}
                    </div>
                ),
            },
            {
                title: 'Due date',
                key: 'due_at',
                sorter: true,
                sortOrder: getSortOrder(filters, 'due_at'),
                width: 150,
                render: (_, loan) => {
                    const overdueDays =
                        loan.is_overdue && !loan.returned_at
                            ? getOverdueDays(loan.due_at)
                            : null;

                    return (
                        <div className="ws-cell-stack">
                            <span
                                className={`ws-cell-date${loan.is_overdue && !loan.returned_at ? ' is-overdue' : ''}`}
                            >
                                {formatDate(loan.due_at)}
                            </span>
                            {overdueDays ? (
                                <span className="ws-cell-overdue-meta">
                                    {overdueDays}d overdue
                                </span>
                            ) : (
                                <span className="ws-cell-secondary">
                                    Issued {formatDate(loan.issued_at)}
                                </span>
                            )}
                        </div>
                    );
                },
            },
            {
                title: 'Activity',
                key: 'returned_at',
                sorter: true,
                sortOrder: getSortOrder(filters, 'returned_at'),
                width: 195,
                render: (_, loan) => {
                    if (loan.returned_at) {
                        return (
                            <div className="ws-cell-stack">
                                <span className="ws-cell-date">
                                    {formatDateTime(loan.returned_at)}
                                </span>
                                <span className="ws-cell-secondary">
                                    Returned by{' '}
                                    {loan.returned_by ?? 'Unknown staff'}
                                </span>
                            </div>
                        );
                    }

                    if (loan.return_requested_at) {
                        return (
                            <div className="ws-cell-stack">
                                <span className="ws-cell-date">
                                    {formatDateTime(loan.return_requested_at)}
                                </span>
                                <span className="ws-cell-attention-meta">
                                    Awaiting physical check-in
                                </span>
                            </div>
                        );
                    }

                    return (
                        <div className="ws-cell-stack">
                            <span className="ws-cell-date">
                                {formatDateTime(loan.issued_at)}
                            </span>
                            <span className="ws-cell-secondary">
                                Issued by {loan.issued_by ?? 'Unknown staff'}
                            </span>
                        </div>
                    );
                },
            },
            {
                title: 'Action',
                key: 'action',
                align: 'right',
                fixed: 'right',
                width: 190,
                render: (_, loan) => (
                    <LoanAction
                        maxRenewals={maxRenewals}
                        renewalDays={renewalDays}
                        canRenew={canRenew}
                        canReturn={canReturn}
                        loan={loan}
                        onRenew={onRenew}
                        onReturn={onReturn}
                    />
                ),
            },
        ],
        [canRenew, canReturn, filters, onRenew, onReturn, maxRenewals, renewalDays],
    );

    const isFiltered = Boolean(filters.search?.trim() || filters.status);

    return (
        <ServerDataTable
            columns={columns}
            data={loans}
            mobileSort={filters}
            mobileRenderItem={(loan) => (
                <MobileRecord
                    title={loan.book.title}
                    subtitle={`${loan.member.name} · ${loan.member.member_number}`}
                    status={<LoanStatusPill status={loan.status} />}
                    details={[
                        { label: 'Due', value: formatDate(loan.due_at) },
                        { label: 'Issued', value: formatDateTime(loan.issued_at) },
                        { label: 'ISBN', value: loan.book.isbn },
                        ...(loan.return_requested_at && !loan.returned_at
                            ? [
                                  {
                                      label: 'Return requested',
                                      value: formatDateTime(
                                          loan.return_requested_at,
                                      ),
                                  },
                              ]
                            : []),
                    ]}
                    actions={
                        <LoanAction
                            canRenew={canRenew}
                            canReturn={canReturn}
                            loan={loan}
                            onRenew={onRenew}
                            onReturn={onReturn}
                            maxRenewals={maxRenewals}
                            renewalDays={renewalDays}
                        />
                    }
                />
            )}
            emptyText={
                isFiltered
                    ? 'No loans match these filters.'
                    : 'No loan records were found.'
            }
            loading={loading}
            meta={meta}
            pluralName="loans"
            rowClassName={(loan) => `loan-row loan-row-${loan.status}`}
            scrollX={1160}
            singularName="loan"
            onPageChange={onPageChange}
            onTableChange={onTableChange}
        />
    );
}
