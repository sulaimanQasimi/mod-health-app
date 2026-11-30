import { Head, Link, router } from '@inertiajs/react';
import { Alert, Badge, Button, Label, Spinner, TextInput } from 'flowbite-react';
import { FormEvent, useCallback, useEffect, useMemo, useState } from 'react';
import DashboardLayout from '../../../Components/Layout/DashboardLayout';
import SettingsEmptyState from '../../../Components/Settings/SettingsEmptyState';
import SettingsPagination from '../../../Components/Settings/SettingsPagination';
import SearchableSelect from '../../../Components/ui/SearchableSelect';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../../../Components/ui/Table';
import TableActionButton from '../../../Components/ui/TableActionButton';
import { TableActionsCell } from '../../../Components/ui/TableActions';
import { useTranslation } from '../../../hooks/useTranslation';
import { PaginatedResult } from '../../../types/settings';
import { buildPaginationSummary } from '../../../utils/pagination';

interface InvoiceRow {
    id: number;
    uuid: string;
    patient_name: string;
    source: string | null;
    department_name: string | null;
    status: string;
    total: number | string;
    paid_amount: number | string;
    issued_at: string | null;
    paid_at: string | null;
    show_url: string;
}

type StatusFilter = '' | 'draft' | 'issued' | 'paid' | 'unpaid';

function statusBadgeColor(status: string): 'gray' | 'warning' | 'success' | 'failure' | 'info' {
    if (status === 'paid') return 'success';
    if (status === 'issued') return 'warning';
    if (status === 'cancelled') return 'failure';
    if (status === 'draft') return 'gray';
    return 'info';
}

function toNumber(value: number | string | null | undefined): number {
    const n = typeof value === 'number' ? value : Number(String(value ?? '').replace(/,/g, ''));
    return Number.isFinite(n) ? n : 0;
}

function formatMoney(value: number | string | null | undefined): string {
    return toNumber(value).toLocaleString(undefined, { maximumFractionDigits: 2 });
}

export default function FinanceInvoicesIndex({
    invoices,
    filters: serverFilters,
    stats,
    urls,
    flash,
}: {
    invoices: PaginatedResult<InvoiceRow>;
    filters: { search: string; status: string; per_page: string };
    stats: { draft: number; issued: number; paid: number };
    permissions: { pay: boolean; issue: boolean };
    urls: { index: string };
    flash?: { success?: string | null; error?: string | null };
}) {
    const { t, direction } = useTranslation();
    const [filters, setFilters] = useState(serverFilters);
    const [processing, setProcessing] = useState(false);

    useEffect(() => setFilters(serverFilters), [serverFilters]);

    const applyFilters = useCallback(
        (next: typeof filters) => {
            setProcessing(true);
            router.get(urls.index, Object.fromEntries(Object.entries(next).filter(([, v]) => v !== '')), {
                preserveScroll: true,
                preserveState: true,
                replace: true,
                onFinish: () => setProcessing(false),
            });
        },
        [urls.index],
    );

    const statusLabel = (status: string) => {
        if (status === 'draft') return t('global.invoice_status_draft');
        if (status === 'issued') return t('global.invoice_status_issued');
        if (status === 'paid') return t('global.paid');
        if (status === 'cancelled') return t('global.invoice_status_cancelled');
        return status;
    };

    const setStatusFilter = (status: StatusFilter) => {
        const next = { ...filters, status };
        setFilters(next);
        applyFilters(next);
    };

    const unpaidCount = stats.draft + stats.issued;
    const totalCount = stats.draft + stats.issued + stats.paid;

    const pageTotals = useMemo(() => {
        return invoices.data.reduce(
            (acc, row) => {
                acc.total += toNumber(row.total);
                acc.paid += toNumber(row.paid_amount);
                return acc;
            },
            { total: 0, paid: 0 },
        );
    }, [invoices.data]);

    const chips: Array<{
        key: StatusFilter;
        label: string;
        count: number;
        hint?: string;
        icon: string;
        active: string;
        idle: string;
        countClass: string;
    }> = [
        {
            key: '',
            label: t('global.all'),
            count: totalCount,
            icon: 'bx-grid-alt',
            active: 'border-slate-400 bg-white ring-2 ring-slate-200 dark:border-slate-500 dark:bg-gray-800 dark:ring-slate-700',
            idle: 'border-gray-200 bg-white/70 hover:border-gray-300 dark:border-gray-700 dark:bg-gray-900/50',
            countClass: 'text-gray-900 dark:text-white',
        },
        {
            key: 'unpaid',
            label: t('global.awaiting_payment'),
            count: unpaidCount,
            hint: `${t('global.invoice_status_draft')}: ${stats.draft} · ${t('global.invoice_status_issued')}: ${stats.issued}`,
            icon: 'bx-time-five',
            active: 'border-amber-400 bg-amber-50 ring-2 ring-amber-200 dark:border-amber-700 dark:bg-amber-950/40 dark:ring-amber-900',
            idle: 'border-amber-100 bg-amber-50/60 hover:border-amber-200 dark:border-amber-900/50 dark:bg-amber-950/20',
            countClass: 'text-amber-900 dark:text-amber-100',
        },
        {
            key: 'draft',
            label: t('global.invoice_status_draft'),
            count: stats.draft,
            icon: 'bx-edit-alt',
            active: 'border-gray-400 bg-white ring-2 ring-gray-200 dark:border-gray-500 dark:bg-gray-800',
            idle: 'border-gray-200 bg-white/70 hover:border-gray-300 dark:border-gray-700 dark:bg-gray-900/50',
            countClass: 'text-gray-900 dark:text-white',
        },
        {
            key: 'paid',
            label: t('global.paid'),
            count: stats.paid,
            icon: 'bx-check-circle',
            active: 'border-emerald-400 bg-emerald-50 ring-2 ring-emerald-200 dark:border-emerald-700 dark:bg-emerald-950/40 dark:ring-emerald-900',
            idle: 'border-emerald-100 bg-emerald-50/60 hover:border-emerald-200 dark:border-emerald-900/50 dark:bg-emerald-950/20',
            countClass: 'text-emerald-900 dark:text-emerald-100',
        },
    ];

    return (
        <DashboardLayout>
            <Head title={t('global.finance_invoices')} />
            <div className="mx-auto w-full max-w-[1600px] space-y-5" dir={direction}>
                <section className="overflow-hidden rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-700 text-white shadow-sm dark:border-emerald-900">
                    <div className="flex flex-col gap-6 p-5 sm:p-6 lg:flex-row lg:items-end lg:justify-between">
                        <div className="max-w-2xl">
                            <div className="mb-3 inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-medium backdrop-blur">
                                <i className="bx bx-money text-sm" />
                                {t('global.finance_invoices')}
                            </div>
                            <h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                                {t('global.finance_invoices')}
                            </h1>
                            <p className="mt-2 text-sm text-emerald-50/90">
                                {buildPaginationSummary(invoices.meta, t)}
                            </p>
                        </div>
                        <div className="grid grid-cols-3 gap-3 sm:min-w-[320px]">
                            <div className="rounded-xl bg-white/10 p-3 backdrop-blur">
                                <div className="text-[11px] uppercase tracking-wide text-emerald-100">
                                    {t('global.all')}
                                </div>
                                <div className="mt-1 text-2xl font-semibold tabular-nums">{totalCount}</div>
                            </div>
                            <div className="rounded-xl bg-amber-400/20 p-3 backdrop-blur ring-1 ring-amber-200/30">
                                <div className="text-[11px] uppercase tracking-wide text-amber-50">
                                    {t('global.unpaid')}
                                </div>
                                <div className="mt-1 text-2xl font-semibold tabular-nums">{unpaidCount}</div>
                            </div>
                            <div className="rounded-xl bg-white/10 p-3 backdrop-blur">
                                <div className="text-[11px] uppercase tracking-wide text-emerald-100">
                                    {t('global.paid')}
                                </div>
                                <div className="mt-1 text-2xl font-semibold tabular-nums">{stats.paid}</div>
                            </div>
                        </div>
                    </div>
                </section>

                {flash?.success && (
                    <Alert color="success" onDismiss={() => undefined}>
                        {flash.success}
                    </Alert>
                )}
                {flash?.error && (
                    <Alert color="failure" onDismiss={() => undefined}>
                        {flash.error}
                    </Alert>
                )}

                <section className="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-5">
                    <div className="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        {chips.map((chip) => {
                            const isActive = filters.status === chip.key;
                            return (
                                <button
                                    key={chip.key || 'all'}
                                    type="button"
                                    onClick={() => setStatusFilter(chip.key)}
                                    className={`rounded-2xl border p-4 text-start transition ${
                                        isActive ? chip.active : chip.idle
                                    }`}
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <div className="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                                <i className={`bx ${chip.icon} text-base`} />
                                                {chip.label}
                                            </div>
                                            <div className={`mt-2 text-3xl font-semibold tabular-nums ${chip.countClass}`}>
                                                {chip.count}
                                            </div>
                                            {chip.hint && (
                                                <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                    {chip.hint}
                                                </p>
                                            )}
                                        </div>
                                        {chip.key === 'unpaid' && unpaidCount > 0 && (
                                            <Badge color="warning">{t('global.unpaid')}</Badge>
                                        )}
                                        {chip.key === 'paid' && (
                                            <Badge color="success">{t('global.paid')}</Badge>
                                        )}
                                    </div>
                                </button>
                            );
                        })}
                    </div>

                    <form
                        onSubmit={(event: FormEvent) => {
                            event.preventDefault();
                            applyFilters(filters);
                        }}
                        className="rounded-2xl border border-gray-100 bg-gray-50/80 p-4 dark:border-gray-700 dark:bg-gray-800/40"
                    >
                        <div className="grid gap-4 md:grid-cols-12 md:items-end">
                            <div className="md:col-span-6">
                                <Label htmlFor="finance-search">{t('global.search')}</Label>
                                <TextInput
                                    id="finance-search"
                                    value={filters.search}
                                    onChange={(e) => setFilters({ ...filters, search: e.target.value })}
                                    placeholder={`${t('global.patient_name')} / UUID`}
                                    className="mt-1"
                                />
                            </div>
                            <div className="md:col-span-3">
                                <Label>{t('global.status')}</Label>
                                <div className="mt-1">
                                    <SearchableSelect
                                        value={filters.status}
                                        onChange={(value) => setFilters({ ...filters, status: value })}
                                        placeholder={t('global.all')}
                                    >
                                        <option value="">{t('global.all')}</option>
                                        <option value="unpaid">{t('global.awaiting_payment')}</option>
                                        <option value="draft">{t('global.invoice_status_draft')}</option>
                                        <option value="issued">{t('global.invoice_status_issued')}</option>
                                        <option value="paid">{t('global.paid')}</option>
                                    </SearchableSelect>
                                </div>
                            </div>
                            <div className="flex flex-wrap gap-2 md:col-span-3 md:justify-end">
                                <Button type="submit" color="blue" disabled={processing}>
                                    {processing ? <Spinner size="sm" /> : (
                                        <span className="inline-flex items-center gap-1.5">
                                            <i className="bx bx-filter-alt" />
                                            {t('global.apply_filters')}
                                        </span>
                                    )}
                                </Button>
                                <Button
                                    type="button"
                                    color="light"
                                    disabled={processing}
                                    onClick={() => {
                                        const next = { ...filters, search: '', status: '' };
                                        setFilters(next);
                                        applyFilters(next);
                                    }}
                                >
                                    <i className="bx bx-refresh" />
                                    <span className="ms-1">{t('global.reset')}</span>
                                </Button>
                            </div>
                        </div>
                    </form>

                    {invoices.data.length > 0 ? (
                        <>
                            <div className="mt-4 mb-3 flex flex-wrap items-center justify-between gap-2 text-sm text-gray-500 dark:text-gray-400">
                                <span>{buildPaginationSummary(invoices.meta, t)}</span>
                                <span className="tabular-nums">
                                    {t('global.price')}:{' '}
                                    <strong className="text-gray-800 dark:text-gray-100">
                                        {formatMoney(pageTotals.total)}
                                    </strong>
                                    <span className="mx-2 text-gray-300 dark:text-gray-600">|</span>
                                    {t('global.paid_amount')}:{' '}
                                    <strong className="text-emerald-700 dark:text-emerald-400">
                                        {formatMoney(pageTotals.paid)}
                                    </strong>
                                </span>
                            </div>

                            <div className="overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-700">
                                <div className="overflow-x-auto">
                                    <Table>
                                        <TableHead>
                                            <TableRow variant="header">
                                                <TableHeader>#</TableHeader>
                                                <TableHeader>{t('global.patient_name')}</TableHeader>
                                                <TableHeader>{t('global.department')}</TableHeader>
                                                <TableHeader>{t('global.invoice_source')}</TableHeader>
                                                <TableHeader>{t('global.status')}</TableHeader>
                                                <TableHeader>{t('global.price')}</TableHeader>
                                                <TableHeader>{t('global.paid_amount')}</TableHeader>
                                                <TableHeader>UUID</TableHeader>
                                                <TableHeader align="center">{t('global.actions')}</TableHeader>
                                            </TableRow>
                                        </TableHead>
                                        <TableBody>
                                            {invoices.data.map((item, index) => {
                                                const isPaid = item.status === 'paid';
                                                const remaining = Math.max(
                                                    0,
                                                    toNumber(item.total) - toNumber(item.paid_amount),
                                                );
                                                return (
                                                    <TableRow
                                                        key={item.id}
                                                        className={
                                                            !isPaid
                                                                ? 'bg-amber-50/40 dark:bg-amber-950/10'
                                                                : undefined
                                                        }
                                                    >
                                                        <TableCell>{(invoices.meta.from ?? 1) + index}</TableCell>
                                                        <TableCell>
                                                            <Link
                                                                href={item.show_url}
                                                                className="font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                                                            >
                                                                {item.patient_name || '—'}
                                                            </Link>
                                                            {item.issued_at && (
                                                                <div className="mt-0.5 text-xs text-gray-400">
                                                                    {item.issued_at}
                                                                </div>
                                                            )}
                                                        </TableCell>
                                                        <TableCell muted>{item.department_name ?? '—'}</TableCell>
                                                        <TableCell muted>{item.source ?? '—'}</TableCell>
                                                        <TableCell>
                                                            <div className="flex flex-wrap items-center gap-1.5">
                                                                <Badge color={statusBadgeColor(item.status)}>
                                                                    {statusLabel(item.status)}
                                                                </Badge>
                                                                {!isPaid && (
                                                                    <Badge color="failure">{t('global.unpaid')}</Badge>
                                                                )}
                                                            </div>
                                                        </TableCell>
                                                        <TableCell className="font-semibold tabular-nums">
                                                            {formatMoney(item.total)}
                                                        </TableCell>
                                                        <TableCell>
                                                            <div className="font-medium tabular-nums text-emerald-700 dark:text-emerald-400">
                                                                {formatMoney(item.paid_amount)}
                                                            </div>
                                                            {!isPaid && remaining > 0 && (
                                                                <div className="text-xs tabular-nums text-amber-700 dark:text-amber-300">
                                                                    {formatMoney(remaining)} {t('global.remaining')}
                                                                </div>
                                                            )}
                                                        </TableCell>
                                                        <TableCell className="max-w-[140px] truncate font-mono text-xs text-gray-500">
                                                            {item.uuid}
                                                        </TableCell>
                                                        <TableActionsCell>
                                                            <TableActionButton kind="view" href={item.show_url} />
                                                        </TableActionsCell>
                                                    </TableRow>
                                                );
                                            })}
                                        </TableBody>
                                    </Table>
                                </div>
                            </div>
                            <SettingsPagination links={invoices.links ?? []} />
                        </>
                    ) : (
                        <div className="mt-4">
                            <SettingsEmptyState title={t('global.no_results_found')} />
                        </div>
                    )}
                </section>
            </div>
        </DashboardLayout>
    );
}
