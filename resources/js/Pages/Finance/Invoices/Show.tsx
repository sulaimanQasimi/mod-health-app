import { Head, Link, router, useForm } from '@inertiajs/react';
import { Alert, Badge, Button, Label, Select, Spinner, Textarea } from 'flowbite-react';
import { useEffect, useRef } from 'react';
import FinanceCounterBar, { FinanceCounterPayload } from '../../../Components/Finance/FinanceCounterBar';
import DashboardLayout from '../../../Components/Layout/DashboardLayout';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../../../Components/ui/Table';
import { useTranslation } from '../../../hooks/useTranslation';
import { openReceiptSlip } from '../../../utils/openReceiptSlip';

interface InvoiceShowProps {
    invoice: {
        id: number;
        uuid: string;
        status: string;
        billing_scope_label?: string;
        source: string | null;
        subtotal: number | string;
        total: number | string;
        paid_amount: number | string;
        issued_at: string | null;
        paid_at: string | null;
        patient_name: string;
        patient_phone: string | null;
        department_name: string | null;
        branch_name: string | null;
        items: Array<{
            id: number;
            item_type: string;
            description: string;
            unit_price: number | string;
            quantity: number;
            amount: number | string;
            payment_status: string;
        }>;
        payments: Array<{
            id: number;
            amount: number | string;
            method: string;
            paid_at: string | null;
            paid_by: string;
        }>;
    };
    receiptUrl: string | null;
    permissions: { pay: boolean; issue: boolean };
    financeCounter: FinanceCounterPayload;
    urls: { index: string; issue: string; pay: string; selectCounter: string };
    flash?: { success?: string | null; error?: string | null; receipt_print_url?: string | null };
}

function statusBadgeColor(status: string): 'gray' | 'warning' | 'success' | 'failure' | 'info' {
    if (status === 'paid') return 'success';
    if (status === 'issued') return 'warning';
    if (status === 'cancelled') return 'failure';
    return 'gray';
}

function toNumber(value: number | string | null | undefined): number {
    const n = typeof value === 'number' ? value : Number(String(value ?? '').replace(/,/g, ''));
    return Number.isFinite(n) ? n : 0;
}

function formatMoney(value: number | string | null | undefined): string {
    return toNumber(value).toLocaleString(undefined, { maximumFractionDigits: 2 });
}

export default function FinanceInvoiceShow({
    invoice,
    receiptUrl,
    permissions,
    urls,
    financeCounter,
    flash,
}: InvoiceShowProps) {
    const { t, direction } = useTranslation();
    const payForm = useForm({
        method: 'cash',
        notes: '',
    });
    const openedReceiptUrl = useRef<string | null>(null);

    const isPaid = invoice.status === 'paid';
    const canIssue = permissions.issue && invoice.status === 'draft';
    const canPay = permissions.pay && !isPaid && invoice.status !== 'cancelled';
    const remaining = Math.max(0, toNumber(invoice.total) - toNumber(invoice.paid_amount));
    const unpaidItems = invoice.items.filter((item) => item.payment_status !== 'paid').length;

    useEffect(() => {
        const url = flash?.receipt_print_url ?? null;
        if (!url || openedReceiptUrl.current === url) {
            return;
        }
        openedReceiptUrl.current = url;
        openReceiptSlip(url);
    }, [flash?.receipt_print_url]);

    const statusLabel = (status: string) => {
        if (status === 'draft') return t('global.invoice_status_draft');
        if (status === 'issued') return t('global.invoice_status_issued');
        if (status === 'paid') return t('global.paid');
        if (status === 'cancelled') return t('global.invoice_status_cancelled');
        return status;
    };

    const methodLabel = (method: string) => {
        if (method === 'cash') return t('global.cash');
        if (method === 'card') return t('global.card');
        if (method === 'other') return t('global.other');
        return method;
    };

    const metaCards = [
        { label: t('global.patient_name'), value: invoice.patient_name || '—', icon: 'bx-user' },
        { label: t('global.phone'), value: invoice.patient_phone ?? '—', icon: 'bx-phone' },
        { label: t('global.department'), value: invoice.department_name ?? '—', icon: 'bx-buildings' },
        { label: t('global.branch'), value: invoice.branch_name ?? '—', icon: 'bx-map' },
        { label: t('global.invoice_source'), value: invoice.source ?? '—', icon: 'bx-git-branch' },
        { label: t('global.billing_scope'), value: invoice.billing_scope_label ?? '—', icon: 'bx-layer' },
        { label: t('global.paid_at'), value: invoice.paid_at ?? '—', icon: 'bx-calendar-check' },
    ];

    return (
        <DashboardLayout>
            <Head title={`${t('global.invoice')} ${invoice.uuid}`} />
            <div className="mx-auto w-full max-w-[1600px] space-y-5" dir={direction}>
                <section
                    className={`overflow-hidden rounded-2xl border shadow-sm ${
                        isPaid
                            ? 'border-emerald-200 bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-700'
                            : 'border-amber-200 bg-gradient-to-br from-amber-500 via-orange-500 to-rose-500'
                    } text-white`}
                >
                    <div className="flex flex-col gap-5 p-5 sm:p-6 lg:flex-row lg:items-start lg:justify-between">
                        <div className="min-w-0 flex-1">
                            <div className="mb-3 flex flex-wrap items-center gap-2">
                                <Link
                                    href={urls.index}
                                    className="inline-flex items-center gap-1 rounded-full bg-white/15 px-3 py-1 text-xs font-medium backdrop-blur hover:bg-white/25"
                                >
                                    <i className="bx bx-arrow-back" />
                                    {t('global.back')}
                                </Link>
                                <span className="inline-flex items-center gap-1 rounded-full bg-white/15 px-3 py-1 text-xs font-medium backdrop-blur">
                                    <i className="bx bx-receipt" />
                                    {t('global.invoice')}
                                </span>
                            </div>
                            <h1 className="truncate text-2xl font-semibold tracking-tight sm:text-3xl">
                                {invoice.patient_name || t('global.invoice')}
                            </h1>
                            <p className="mt-2 font-mono text-sm text-white/80" title={invoice.uuid}>
                                {invoice.uuid}
                            </p>
                            <div className="mt-4 flex flex-wrap items-center gap-2">
                                <Badge color={statusBadgeColor(invoice.status)} className="!px-3 !py-1.5">
                                    {statusLabel(invoice.status)}
                                </Badge>
                                {!isPaid && (
                                    <Badge color="failure" className="!px-3 !py-1.5">
                                        {t('global.unpaid')}
                                    </Badge>
                                )}
                                {isPaid && (
                                    <Badge color="success" className="!px-3 !py-1.5">
                                        {t('global.paid')}
                                    </Badge>
                                )}
                                {invoice.issued_at && (
                                    <span className="text-xs text-white/80">
                                        {t('global.invoice_status_issued')}: {invoice.issued_at}
                                    </span>
                                )}
                            </div>
                        </div>

                        <div className="flex w-full flex-col gap-3 sm:max-w-sm">
                            <div className="rounded-2xl bg-white/15 p-4 backdrop-blur">
                                <div className="text-xs uppercase tracking-wide text-white/80">
                                    {t('global.price')}
                                </div>
                                <div className="mt-1 text-3xl font-bold tabular-nums">
                                    {formatMoney(invoice.total)}
                                </div>
                                <div className="mt-3 grid grid-cols-2 gap-2 text-sm">
                                    <div className="rounded-xl bg-black/10 p-2.5">
                                        <div className="text-[11px] text-white/70">{t('global.paid_amount')}</div>
                                        <div className="mt-0.5 font-semibold tabular-nums">
                                            {formatMoney(invoice.paid_amount)}
                                        </div>
                                    </div>
                                    <div className="rounded-xl bg-black/10 p-2.5">
                                        <div className="text-[11px] text-white/70">{t('global.remaining')}</div>
                                        <div className="mt-0.5 font-semibold tabular-nums">
                                            {formatMoney(remaining)}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                {canIssue && (
                                    <Button
                                        color="warning"
                                        className="flex-1"
                                        onClick={() => router.post(urls.issue, {}, { preserveScroll: true })}
                                    >
                                        <i className="bx bx-send" />
                                        <span className="ms-1">{t('global.issue_invoice')}</span>
                                    </Button>
                                )}
                                {receiptUrl && (
                                    <Button
                                        color="light"
                                        className="flex-1"
                                        onClick={() => openReceiptSlip(receiptUrl)}
                                    >
                                        <i className="bx bx-printer" />
                                        <span className="ms-1">{t('global.print_receipt')}</span>
                                    </Button>
                                )}
                            </div>
                        </div>
                    </div>
                </section>

                {flash?.success && (
                    <Alert color="success">{flash.success}</Alert>
                )}
                {flash?.error && (
                    <Alert color="failure">{flash.error}</Alert>
                )}

                <FinanceCounterBar financeCounter={financeCounter} selectUrl={urls.selectCounter} />

                <div className="grid gap-5 xl:grid-cols-12">
                    <div className="space-y-5 xl:col-span-8">
                        <section className="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-5">
                            <h2 className="mb-4 text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                {t('global.patient_name')}
                            </h2>
                            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                {metaCards.map((card) => (
                                    <div
                                        key={card.label}
                                        className="rounded-2xl border border-gray-100 bg-gray-50/80 p-3.5 dark:border-gray-700 dark:bg-gray-800/40"
                                    >
                                        <div className="flex items-center gap-2 text-xs font-semibold uppercase text-gray-500">
                                            <i className={`bx ${card.icon} text-base text-emerald-600 dark:text-emerald-400`} />
                                            {card.label}
                                        </div>
                                        <div className="mt-1.5 text-sm font-medium text-gray-900 dark:text-white">
                                            {card.value}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </section>

                        <section className="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-5">
                            <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                                <h2 className="text-base font-semibold text-gray-900 dark:text-white">
                                    {t('global.invoice_items')}
                                </h2>
                                <div className="flex flex-wrap gap-2 text-xs">
                                    <span className="rounded-full bg-gray-100 px-2.5 py-1 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                        {invoice.items.length} {t('global.invoice_items')}
                                    </span>
                                    {unpaidItems > 0 && (
                                        <span className="rounded-full bg-amber-100 px-2.5 py-1 text-amber-800 dark:bg-amber-950 dark:text-amber-200">
                                            {unpaidItems} {t('global.unpaid')}
                                        </span>
                                    )}
                                </div>
                            </div>
                            <div className="overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-700">
                                <div className="overflow-x-auto">
                                    <Table>
                                        <TableHead>
                                            <TableRow variant="header">
                                                <TableHeader>{t('global.description')}</TableHeader>
                                                <TableHeader>{t('global.price')}</TableHeader>
                                                <TableHeader>{t('global.quantity')}</TableHeader>
                                                <TableHeader>{t('global.amount')}</TableHeader>
                                                <TableHeader>{t('global.status')}</TableHeader>
                                            </TableRow>
                                        </TableHead>
                                        <TableBody>
                                            {invoice.items.map((item) => {
                                                const itemPaid = item.payment_status === 'paid';
                                                return (
                                                    <TableRow
                                                        key={item.id}
                                                        className={
                                                            !itemPaid
                                                                ? 'bg-amber-50/50 dark:bg-amber-950/10'
                                                                : undefined
                                                        }
                                                    >
                                                        <TableCell>
                                                            <div className="font-medium text-gray-900 dark:text-white">
                                                                {item.description}
                                                            </div>
                                                            {item.item_type && (
                                                                <div className="mt-0.5 text-xs text-gray-400">
                                                                    {item.item_type}
                                                                </div>
                                                            )}
                                                        </TableCell>
                                                        <TableCell className="tabular-nums">
                                                            {formatMoney(item.unit_price)}
                                                        </TableCell>
                                                        <TableCell className="tabular-nums">{item.quantity}</TableCell>
                                                        <TableCell className="font-semibold tabular-nums">
                                                            {formatMoney(item.amount)}
                                                        </TableCell>
                                                        <TableCell>
                                                            <Badge color={itemPaid ? 'success' : 'failure'}>
                                                                {itemPaid ? t('global.paid') : t('global.unpaid')}
                                                            </Badge>
                                                        </TableCell>
                                                    </TableRow>
                                                );
                                            })}
                                        </TableBody>
                                    </Table>
                                </div>
                            </div>
                        </section>

                        {invoice.payments.length > 0 && (
                            <section className="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-5">
                                <h2 className="mb-4 text-base font-semibold text-gray-900 dark:text-white">
                                    {t('global.payment_receipt')}
                                </h2>
                                <ol className="space-y-3">
                                    {invoice.payments.map((payment, index) => (
                                        <li
                                            key={payment.id}
                                            className="relative flex gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4 dark:border-emerald-900 dark:bg-emerald-950/20"
                                        >
                                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                                                <i className="bx bx-check text-xl" />
                                            </div>
                                            <div className="min-w-0 flex-1">
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <div className="text-lg font-semibold tabular-nums text-emerald-900 dark:text-emerald-100">
                                                        {formatMoney(payment.amount)}
                                                    </div>
                                                    <Badge color="success">#{index + 1}</Badge>
                                                </div>
                                                <div className="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-gray-600 dark:text-gray-300">
                                                    <span>
                                                        <i className="bx bx-credit-card me-1" />
                                                        {methodLabel(payment.method)}
                                                    </span>
                                                    <span>
                                                        <i className="bx bx-time-five me-1" />
                                                        {payment.paid_at ?? '—'}
                                                    </span>
                                                    <span>
                                                        <i className="bx bx-user me-1" />
                                                        {payment.paid_by || '—'}
                                                    </span>
                                                </div>
                                            </div>
                                        </li>
                                    ))}
                                </ol>
                            </section>
                        )}
                    </div>

                    <aside className="space-y-5 xl:col-span-4 xl:sticky xl:top-4 xl:self-start">
                        <section
                            className={`rounded-2xl border p-5 shadow-sm ${
                                isPaid
                                    ? 'border-emerald-200 bg-emerald-50 dark:border-emerald-900 dark:bg-emerald-950/30'
                                    : 'border-amber-200 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/30'
                            }`}
                        >
                            <div className="flex items-center justify-between gap-2">
                                <h3 className="text-sm font-semibold text-gray-800 dark:text-gray-100">
                                    {t('global.price')}
                                </h3>
                                <Badge color={isPaid ? 'success' : 'failure'}>
                                    {isPaid ? t('global.paid') : t('global.unpaid')}
                                </Badge>
                            </div>
                            <div className="mt-3 text-4xl font-bold tabular-nums text-gray-900 dark:text-white">
                                {formatMoney(invoice.total)}
                            </div>
                            <dl className="mt-4 space-y-2.5 text-sm">
                                <div className="flex items-center justify-between gap-3 rounded-xl bg-white/70 px-3 py-2 dark:bg-gray-900/40">
                                    <dt className="text-gray-500">{t('global.paid_amount')}</dt>
                                    <dd className="font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">
                                        {formatMoney(invoice.paid_amount)}
                                    </dd>
                                </div>
                                <div className="flex items-center justify-between gap-3 rounded-xl bg-white/70 px-3 py-2 dark:bg-gray-900/40">
                                    <dt className="text-gray-500">{t('global.remaining')}</dt>
                                    <dd className="font-semibold tabular-nums text-amber-700 dark:text-amber-300">
                                        {formatMoney(remaining)}
                                    </dd>
                                </div>
                            </dl>
                        </section>

                        {canPay && (
                            <form
                                className="space-y-4 rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm dark:border-emerald-900 dark:bg-gray-900"
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    payForm.transform((data) => ({
                                        ...data,
                                        finance_counter_id: financeCounter.active?.id ?? '',
                                    }));
                                    payForm.post(urls.pay, {
                                        preserveScroll: true,
                                        onSuccess: (page) => {
                                            const printUrl = (
                                                page.props as {
                                                    flash?: { receipt_print_url?: string | null };
                                                }
                                            )?.flash?.receipt_print_url;
                                            if (printUrl) {
                                                openedReceiptUrl.current = printUrl;
                                                openReceiptSlip(printUrl);
                                            }
                                        },
                                    });
                                }}
                            >
                                <div>
                                    <h3 className="text-base font-semibold text-emerald-900 dark:text-emerald-100">
                                        {t('global.record_payment')}
                                    </h3>
                                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                        {t('global.remaining')}:{' '}
                                        <span className="font-semibold tabular-nums text-amber-700 dark:text-amber-300">
                                            {formatMoney(remaining)}
                                        </span>
                                    </p>
                                </div>
                                <div>
                                    <Label htmlFor="payment-method">{t('global.payment_method')}</Label>
                                    <Select
                                        id="payment-method"
                                        className="mt-1"
                                        value={payForm.data.method}
                                        onChange={(e) => payForm.setData('method', e.target.value)}
                                    >
                                        <option value="cash">{t('global.cash')}</option>
                                        <option value="card">{t('global.card')}</option>
                                        <option value="other">{t('global.other')}</option>
                                    </Select>
                                </div>
                                <div>
                                    <Label htmlFor="payment-notes">{t('global.notes')}</Label>
                                    <Textarea
                                        id="payment-notes"
                                        className="mt-1"
                                        rows={3}
                                        value={payForm.data.notes}
                                        onChange={(e) => payForm.setData('notes', e.target.value)}
                                    />
                                </div>
                                <Button
                                    type="submit"
                                    color="success"
                                    className="w-full"
                                    disabled={payForm.processing}
                                >
                                    {payForm.processing ? (
                                        <Spinner size="sm" />
                                    ) : (
                                        <span className="inline-flex items-center gap-2">
                                            <i className="bx bx-check-circle text-lg" />
                                            {t('global.mark_as_paid')}
                                        </span>
                                    )}
                                </Button>
                            </form>
                        )}

                        {isPaid && receiptUrl && (
                            <Button color="blue" className="w-full" onClick={() => openReceiptSlip(receiptUrl)}>
                                <i className="bx bx-printer" />
                                <span className="ms-1">{t('global.print_receipt')}</span>
                            </Button>
                        )}
                    </aside>
                </div>
            </div>
        </DashboardLayout>
    );
}
