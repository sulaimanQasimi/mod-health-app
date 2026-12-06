import { Head } from '@inertiajs/react';
import { Card } from 'flowbite-react';
import CounterForm from './CounterForm';
import DashboardLayout from '../../../Components/Layout/DashboardLayout';
import { useTranslation } from '../../../hooks/useTranslation';

export default function FinanceCounterEdit({
    counter,
    scopeOptions,
    urls,
}: {
    counter: { name: string; code: string; is_active: boolean; allowed_scopes: string[] };
    scopeOptions: Array<{ value: string; label: string }>;
    urls: { index: string; store: string; back: string; update: string };
}) {
    const { t } = useTranslation();
    return (
        <DashboardLayout>
            <Head title={t('global.finance_counters')} />
            <div className="mx-auto max-w-lg p-4">
                <Card>
                    <h1 className="mb-4 text-lg font-semibold">{t('global.edit')}</h1>
                    <CounterForm mode="edit" counter={counter} scopeOptions={scopeOptions} urls={urls} />
                </Card>
            </div>
        </DashboardLayout>
    );
}