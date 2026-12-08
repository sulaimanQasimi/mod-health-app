import { Head } from '@inertiajs/react';
import { Card } from 'flowbite-react';
import CounterForm from './CounterForm';
import DashboardLayout from '../../../Components/Layout/DashboardLayout';
import SettingsPageHeader from '../../../Components/Settings/SettingsPageHeader';
import { useTranslation } from '../../../hooks/useTranslation';
import { SETTINGS_FORM_WIDTH } from '../../../utils/settingsUi';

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
            <div className={`mx-auto ${SETTINGS_FORM_WIDTH}`}>
                <Card className="shadow-sm">
                    <SettingsPageHeader
                        title={t('global.create')}
                        subtitle={t('global.finance_counters')}
                        icon="bx-calculator"
                        accent="from-emerald-500 to-teal-600"
                        backHref={urls.back}
                        backLabel={t('global.back')}
                    />
                    <CounterForm mode="create" scopeOptions={scopeOptions} urls={urls} />
                </Card>
            </div>
        </DashboardLayout>
    );
}
