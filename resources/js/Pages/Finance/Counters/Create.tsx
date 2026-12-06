import { Head } from '@inertiajs/react';
import { Card } from 'flowbite-react';
import CounterForm from './CounterForm';
import DashboardLayout from '../../../Components/Layout/DashboardLayout';
import { useTranslation } from '../../../hooks/useTranslation';

export default function FinanceCounterCreate({
    scopeOptions,
    urls,
}: {
    scopeOptions: Array<{ value: string; label: string }>;
    urls: { index: string; store: string; back: string; update: string };
}) {
    const { t } = useTranslation();
    return (
        <DashboardLayout>
            <Head title={t('global.finance_counters')} />
            <div className="mx-auto max-w-lg p-4">
                <Card>
                    <h1 className="mb-4 text-lg font-semibold">{t('global.create')}</h1>
                    <CounterForm mode="create" scopeOptions={scopeOptions} urls={urls} />
                </Card>
            </div>
        </DashboardLayout>
    );
}