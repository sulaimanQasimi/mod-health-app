import { Head, Link, router } from '@inertiajs/react';
import { Badge, Button, Card } from 'flowbite-react';
import DashboardLayout from '../../Components/Layout/DashboardLayout';
import PatientBillingSummary from '../../Components/Finance/PatientBillingSummary';
import { useTranslation } from '../../hooks/useTranslation';

export default function HospitalizationBilling({
    hospitalization,
    invoices,
    urls,
}: {
    hospitalization: {
        id: number;
        patient_name: string | null;
        room_name: string | null;
        daily_rate: number | string | null;
    };
    invoices: Array<{
        id: number;
        billing_scope_label: string;
        status: string;
        total: number | string;
        show_url: string;
    }>;
    urls: { show: string; syncRoom: string; billingSummary: string };
}) {
    const { t } = useTranslation();

    return (
        <DashboardLayout>
            <Head title={t('global.hospitalization_billing')} />
            <div className="mx-auto max-w-4xl space-y-4 p-4">
                <Card>
                    <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h1 className="text-xl font-semibold">{t('global.hospitalization_billing')}</h1>
                            <p className="text-sm text-gray-600">
                                {hospitalization.patient_name} · {hospitalization.room_name ?? '—'}
                            </p>
                            {hospitalization.daily_rate != null && (
                                <p className="text-xs text-gray-500">
                                    {t('global.daily_rate')}: {hospitalization.daily_rate}
                                </p>
                            )}
                        </div>
                        <Button
                            size="sm"
                            color="teal"
                            onClick={() => router.post(urls.syncRoom, {}, { preserveScroll: true })}
                        >
                            {t('global.sync_room_charges')}
                        </Button>
                    </div>
                    <PatientBillingSummary summaryUrl={urls.billingSummary} />
                </Card>
                <Card>
                    <h2 className="mb-3 text-sm font-semibold">{t('global.invoice')}</h2>
                    <ul className="space-y-2">
                        {invoices.map((inv) => (
                            <li key={inv.id} className="flex items-center justify-between gap-2 rounded-lg border p-2">
                                <div>
                                    <div className="font-medium">{inv.billing_scope_label}</div>
                                    <div className="text-sm tabular-nums">{inv.total}</div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <Badge color={inv.status === 'paid' ? 'success' : 'warning'}>{inv.status}</Badge>
                                    <Link href={inv.show_url} className="text-sm text-teal-600 hover:underline">
                                        {t('global.open')}
                                    </Link>
                                </div>
                            </li>
                        ))}
                    </ul>
                </Card>
                <Link href={urls.show} className="text-sm text-teal-600 hover:underline">
                    {t('global.back')}
                </Link>
            </div>
        </DashboardLayout>
    );
}