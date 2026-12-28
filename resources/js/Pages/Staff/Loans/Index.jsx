import InertiaButton from '@/Components/InertiaButton';
import PageHeader from '@/Components/PageHeader';
import TableSearchInput from '@/Components/Tables/TableSearchInput';
import { useServerTable } from '@/Components/Tables/useServerTable';
import StaffLayout from '@/Layouts/StaffLayout';
import { jsonRequest } from '@/Utils/jsonRequest';
import { getRequestErrorMessage } from '@/Utils/requestErrorMessage';
import PlusOutlined from '@ant-design/icons/PlusOutlined';
import { Head, usePage } from '@inertiajs/react';
import { Alert, App as AntdApp, Button } from 'antd';
import { useEffect } from 'react';
import LoanTable from './Components/LoanTable';

const workflowTabs = [
    { value: '', key: 'all', label: 'All' },
    {
        value: 'return_requested',
        key: 'return_requested',
        label: 'Return requested',
        tone: 'attention',
    },
    { value: 'overdue', key: 'overdue', label: 'Overdue', tone: 'urgent' },
    { value: 'active', key: 'active', label: 'Active' },
    { value: 'returned', key: 'returned', label: 'Returned' },
];

const dateFormatter = new Intl.DateTimeFormat('en-MY', {
    dateStyle: 'medium',
});

const formatDate = (value) =>
    value ? dateFormatter.format(new Date(value)) : '—';

export default function Index({ filters: initialFilters, loans: initialLoans }) {
    const { auth } = usePage().props;
    const { message, modal } = AntdApp.useApp();
    const {
        error,
        failureCount,
        filters,
        handlePageChange,
        handleTableChange,
        loading,
        refresh,
        refreshing,
        refreshSilently,
        resource: loans,
        search,
        setFilter,
        setSearch,
    } = useServerTable({
        initialFilters,
        initialResource: initialLoans,
        queryRouteName: 'staff.loans.query',
    });

    const activeStatus = filters.status ?? '';
    const statusCounts = loans.meta?.status_counts ?? {};

    useEffect(() => {
        const interval = window.setInterval(() => {
            if (!loading && document.visibilityState === 'visible') {
                void refreshSilently();
            }
        }, Math.min(10000 * 2 ** failureCount, 60000));

        return () => window.clearInterval(interval);
    }, [failureCount, loading, refreshSilently]);

    const confirmRenew = (loan) => {
        const rules = loans.meta.circulation_settings;
        modal.confirm({
            title: 'Renew this loan?',
            content: `${loan.book.title} for ${loan.member.name} is currently due ${formatDate(
                loan.due_at,
            )}. Renewal adds ${rules.renewal_period_days} days to the current due date. This loan has used ${loan.renewal_count ?? 0} of ${rules.max_renewals} permitted renewals.`,
            okText: `Renew for ${rules.renewal_period_days} days`,
            cancelText: 'Keep current due date',
            async onOk() {
                try {
                    const payload = await jsonRequest({
                        url: route('staff.loans.renew', loan.id),
                        method: 'POST',
                    });

                    message.success(payload.message);
                    await refresh();
                } catch (requestError) {
                    message.error(
                        getRequestErrorMessage(
                            requestError,
                            'The loan could not be renewed. Try again.',
                        ),
                    );

                    throw requestError;
                }
            },
        });
    };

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
                    await refresh();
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

    return (
        <StaffLayout title="Loans">
            <Head title="Loans" />

            <PageHeader
                actions={
                    auth.can.issueLoans ? (
                        <InertiaButton
                            href={route('staff.loans.create')}
                            icon={<PlusOutlined aria-hidden="true" />}
                            type="primary"
                        >
                            Issue loan
                        </InertiaButton>
                    ) : undefined
                }
                description="Manage active borrowing, overdue follow-ups, and physical return confirmations."
                title="Loans"
            />

            <section
                className="ws-panel loan-ledger-card"
                aria-label="Circulation ledger"
            >
                <div className="ws-toolbar">
                    <div
                        className="ws-filter-tabs"
                        role="tablist"
                        aria-label="Filter loans by workflow state"
                    >
                        {workflowTabs.map((tab) => {
                            const isSelected = activeStatus === tab.value;
                            const count = statusCounts[tab.key];
                            const hasCount = typeof count === 'number';
                            const toneClass =
                                hasCount && count > 0 && tab.tone
                                    ? ` is-${tab.tone}`
                                    : '';

                            return (
                                <button
                                    key={tab.key}
                                    type="button"
                                    role="tab"
                                    aria-selected={isSelected}
                                    className={`ws-filter-tab${isSelected ? ' is-active' : ''}`}
                                    onClick={() => setFilter('status', tab.value)}
                                >
                                    <span>{tab.label}</span>
                                    {hasCount && (
                                        <span
                                            className={`ws-filter-count${toneClass}`}
                                        >
                                            {count}
                                        </span>
                                    )}
                                </button>
                            );
                        })}
                    </div>

                    <div className="ws-toolbar-search">
                        <TableSearchInput
                            ariaLabel="Search loans"
                            onChange={setSearch}
                            placeholder="Search member, book, or ISBN"
                            value={search}
                        />
                    </div>
                </div>

                {error && (
                    <Alert
                        className="loan-ledger-alert"
                        type="warning"
                        showIcon
                        title="Data may be out of date"
                        description="The latest loan records could not be loaded. The last successful results are still shown."
                        action={
                            <Button
                                loading={refreshing}
                                size="small"
                                onClick={() => void refreshSilently()}
                            >
                                Retry
                            </Button>
                        }
                    />
                )}

                <LoanTable
                    canRenew={auth.can.renewLoans}
                    canReturn={auth.can.returnLoans}
                    filters={filters}
                    loading={loading}
                    loans={loans.data}
                    meta={loans.meta}
                    onPageChange={handlePageChange}
                    onRenew={confirmRenew}
                    onReturn={confirmReturn}
                    onTableChange={handleTableChange}
                />
            </section>
        </StaffLayout>
    );
}
