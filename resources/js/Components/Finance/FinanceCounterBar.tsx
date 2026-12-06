import { router } from '@inertiajs/react';
import { Label, Select } from 'flowbite-react';
import { FormEvent, useState } from 'react';
import { useTranslation } from '../../hooks/useTranslation';

export type FinanceCounterPayload = {
    active: {
        id: number;
        name: string;
        code: string;
        current_balance: number | string;
        allowed_scopes?: string[];
    } | null;
    options: Array<{ id: number; name: string; code: string; current_balance: number | string }>;
};

export default function FinanceCounterBar({
    financeCounter,
    selectUrl,
}: {
    financeCounter: FinanceCounterPayload;
    selectUrl: string;
}) {
    const { t } = useTranslation();
    const [counterId, setCounterId] = useState(
        financeCounter.active ? String(financeCounter.active.id) : '',
    );

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (!counterId) return;
        router.post(selectUrl, { finance_counter_id: counterId }, { preserveScroll: true });
    };

    if (financeCounter.options.length === 0) {
        return (
            <div className="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100">
                {t('global.finance_counter_not_configured')}
            </div>
        );
    }

    return (
        <form
            onSubmit={submit}
            className="flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-800"
        >
            <div className="min-w-[200px] flex-1">
                <Label className="mb-1">{t('global.finance_counter')}</Label>
                <Select value={counterId} onChange={(e) => setCounterId(e.target.value)} sizing="sm">
                    <option value="">{t('global.select')}</option>
                    {financeCounter.options.map((c) => (
                        <option key={c.id} value={String(c.id)}>
                            {c.name} ({c.code})
                        </option>
                    ))}
                </Select>
            </div>
            {financeCounter.active && (
                <div className="text-sm">
                    <div className="text-[11px] uppercase text-gray-500">{t('global.balance')}</div>
                    <div className="font-semibold tabular-nums">{financeCounter.active.current_balance}</div>
                </div>
            )}
            <button
                type="submit"
                className="rounded-lg bg-teal-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-700"
            >
                {t('global.finance_counter_activate')}
            </button>
        </form>
    );
}