import { Alert } from 'flowbite-react';
import { useTranslation } from '../../hooks/useTranslation';

export type LowStockAlertRow = {
    medicine_id: number;
    medicine_name: string;
    location_type: string;
    location_id: number;
    location_name: string | null;
    total_units: number;
    min_stock_units: number;
};

export default function LowStockAlerts({ alerts }: { alerts: LowStockAlertRow[] }) {
    const { t } = useTranslation();

    if (!alerts.length) {
        return null;
    }

    return (
        <Alert color="warning" className="mb-3">
            <div className="flex items-start gap-2">
                <i className="bx bx-error-circle mt-0.5 text-lg" />
                <div className="min-w-0 flex-1">
                    <p className="font-semibold">{t('global.low_stock_alert')}</p>
                    <ul className="mt-2 list-inside list-disc space-y-1 text-sm">
                        {alerts.map((row) => (
                            <li key={`${row.location_type}-${row.location_id}-${row.medicine_id}`}>
                                <span className="font-medium">{row.medicine_name}</span>
                                {' — '}
                                {row.location_name ?? row.location_type} ({t('global.units')}:{' '}
                                <span className="tabular-nums font-semibold">{row.total_units}</span>
                                {' / '}
                                {t('global.min')}{' '}
                                <span className="tabular-nums">{row.min_stock_units}</span>)
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
        </Alert>
    );
}