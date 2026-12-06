import { Link } from '@inertiajs/react';
import { Badge } from 'flowbite-react';
import { useEffect, useState } from 'react';
import { useTranslation } from '../../hooks/useTranslation';

type BillingInvoice = {
    id: number;
    uuid: string;
    billing_scope: string;
    billing_scope_label: string;
    status: string;
    total: number | string;
    can_pay_at_counter: boolean;
    show_url: string;
};

export default function PatientBillingSummary({ summaryUrl }: { summaryUrl: string }) {
    const { t } = useTranslation();
    const [loading, setLoading] = useState(true);
    const [invoices, setInvoices] = useState<BillingInvoice[]>([]);

    useEffect(() => {
        let cancelled = false;
        setLoading(true);
        fetch(summaryUrl, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
            .then((r) => r.json())
            .then((body) => {
                if (!cancelled && body?.data?.invoices) {
                    setInvoices(body.data.invoices);
                }
            })
            .finally(() => {
                if (!cancelled) setLoading(false);
            });
        return () => {
            cancelled = true;
        };
    }, [summaryUrl]);

    if (loading) {
        return <p className="text-xs text-gray-500">{t('global.loading')}</p>;
    }

    if (invoices.length === 0) {
        return <p className="text-xs text-gray-500">{t('global.no_records_yet')}</p>;
    }

    return (
        <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            {invoices.map((inv) => (
                <Link
                    key={inv.id}
                    href={inv.show_url}
                    className="rounded-xl border border-gray-200 bg-white p-3 shadow-sm transition hover:border-teal-300 dark:border-gray-700 dark:bg-gray-800"
                >
                    <div className="flex items-start justify-between gap-2">
                        <div className="text-sm font-semibold">{inv.billing_scope_label}</div>
                        <Badge color={inv.status === 'paid' ? 'success' : 'warning'}>{inv.status}</Badge>
                    </div>
                    <div className="mt-2 text-lg font-bold tabular-nums">{inv.total}</div>
                    {inv.can_pay_at_counter && (
                        <div className="mt-1 text-[11px] text-teal-700">{t('global.pay_at_this_counter')}</div>
                    )}
                </Link>
            ))}
        </div>
    );
}