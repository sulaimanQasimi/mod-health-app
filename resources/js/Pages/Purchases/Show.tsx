import { router } from '@inertiajs/react';
import { Badge, Button } from 'flowbite-react';
import { useMemo, useState } from 'react';
import InventoryShell from '../../Components/Inventory/InventoryShell';
import { InventoryNavUrls } from '../../Components/Inventory/InventoryModuleNav';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../../Components/ui/Table';
import { useTranslation } from '../../hooks/useTranslation';
import { inventoryStatusLabel } from '../../utils/inventoryLabels';

type PurchaseItem = {
    id: number;
    batch_number: string;
    expiry_date: string | null;
    packs: number;
    units: number;
    qty_units: number;
    units_per_pack: number;
    purchase_price: number;
    company_price: number;
    discount_percent: number;
    unit_sale_price: number;
    pack_price: number;
    medicine?: { id: number; name: string; label?: string } | null;
};

const money = (value: number | null | undefined) => Number(value ?? 0).toFixed(2);

const statusColor = (status: string) => {
    if (status === 'received') return 'success';
    if (status === 'cancelled') return 'failure';
    return 'warning';
};

export default function ShowPurchase({
    purchase,
    inventoryNav,
    urls,
}: {
    purchase: {
        id: number;
        purchase_number: string;
        supplier: string | null;
        purchase_date: string;
        status: string;
        notes: string | null;
        depot?: { id: number; name: string } | null;
        items: PurchaseItem[];
    };
    inventoryNav: InventoryNavUrls;
    urls: { index: string; receive: string; cancel: string };
}) {
    const { t } = useTranslation();
    const isDraft = purchase.status === 'draft';
    const [busy, setBusy] = useState(false);

    const totals = useMemo(() => {
        let units = 0;
        let cost = 0;
        let sale = 0;
        purchase.items.forEach((item) => {
            units += Number(item.qty_units) || 0;
            cost += (Number(item.qty_units) || 0) * (Number(item.purchase_price) || 0);
            sale += (Number(item.qty_units) || 0) * (Number(item.unit_sale_price) || 0);
        });
        return {
            lines: purchase.items.length,
            units,
            cost: Math.round(cost * 100) / 100,
            sale: Math.round(sale * 100) / 100,
        };
    }, [purchase.items]);

    const finalize = () => {
        if (!confirm(t('global.finalize_purchase_confirm'))) return;
        setBusy(true);
        router.post(urls.receive, {}, { onFinish: () => setBusy(false) });
    };

    const cancel = () => {
        if (!confirm(t('global.cancel_purchase_confirm'))) return;
        setBusy(true);
        router.post(urls.cancel, {}, { onFinish: () => setBusy(false) });
    };

    return (
        <InventoryShell
            title={purchase.purchase_number}
            active="purchases"
            urls={inventoryNav}
            action={
                <div className="flex flex-wrap items-center gap-1.5">
                    <Badge color={statusColor(purchase.status)} size="sm">
                        {inventoryStatusLabel(t, purchase.status)}
                    </Badge>
                    {isDraft && (
                        <>
                            <Button size="xs" color="success" disabled={busy} onClick={finalize}>
                                <i className="bx bx-check-circle me-1" />
                                {t('global.finalize')}
                            </Button>
                            <Button size="xs" color="failure" outline disabled={busy} onClick={cancel}>
                                <i className="bx bx-x me-1" />
                                {t('global.cancel')}
                            </Button>
                        </>
                    )}
                    <button
                        type="button"
                        onClick={() => router.visit(urls.index)}
                        className="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200"
                    >
                        <i className="bx bx-arrow-back" />
                        {t('global.back')}
                    </button>
                </div>
            }
        >
            <div className="min-w-0 max-w-full space-y-3 overflow-x-hidden">
                <section className="grid min-w-0 gap-2 sm:grid-cols-2 xl:grid-cols-4">
                    {[
                        {
                            icon: 'bx-store',
                            label: t('global.depot.name'),
                            value: purchase.depot?.name ?? '—',
                        },
                        {
                            icon: 'bx-buildings',
                            label: t('global.supplier'),
                            value: purchase.supplier ?? '—',
                        },
                        {
                            icon: 'bx-calendar',
                            label: t('global.date'),
                            value: String(purchase.purchase_date).slice(0, 10),
                        },
                        {
                            icon: 'bx-note',
                            label: t('global.notes'),
                            value: purchase.notes?.trim() ? purchase.notes : '—',
                        },
                    ].map((card) => (
                        <div
                            key={card.label}
                            className="rounded-xl border border-gray-200 bg-gradient-to-br from-white to-teal-50/50 p-3 shadow-sm dark:border-gray-700 dark:from-gray-800 dark:to-teal-950/20"
                        >
                            <div className="mb-1 flex items-center gap-1.5 text-[11px] font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                <i className={`bx ${card.icon} text-teal-600`} />
                                {card.label}
                            </div>
                            <div className="truncate text-sm font-semibold text-gray-900 dark:text-white">
                                {card.value}
                            </div>
                        </div>
                    ))}
                </section>

                <section className="min-w-0 max-w-full overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div className="flex min-w-0 items-center justify-between gap-2 border-b border-gray-100 bg-gray-50/80 px-3 py-2 dark:border-gray-700 dark:bg-gray-900/40">
                        <div className="flex min-w-0 items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                            <i className="bx bx-package shrink-0 text-teal-600" />
                            <span className="truncate">{t('global.purchase_items')}</span>
                        </div>
                        <span className="shrink-0 rounded-full bg-teal-100 px-2 py-0.5 text-[11px] font-medium text-teal-800 dark:bg-teal-900/40 dark:text-teal-200">
                            {totals.lines}
                        </span>
                    </div>

                    <Table embedded className="min-w-[900px] text-sm">
                        <TableHead>
                            <TableRow>
                                <TableHeader>{t('global.medicine')}</TableHeader>
                                <TableHeader>{t('global.batch_number')}</TableHeader>
                                <TableHeader>{t('global.expiry_date')}</TableHeader>
                                <TableHeader>{t('global.packs')}</TableHeader>
                                <TableHeader>U/P</TableHeader>
                                <TableHeader>{t('global.total')}</TableHeader>
                                <TableHeader>{t('global.finished_price')}</TableHeader>
                                <TableHeader>{t('global.company_price')}</TableHeader>
                                <TableHeader>{t('global.discount_percent')}</TableHeader>
                                <TableHeader>{t('global.unit_sale')}</TableHeader>
                                <TableHeader>{t('global.pack_price')}</TableHeader>
                            </TableRow>
                        </TableHead>
                        <TableBody>
                            {purchase.items.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={11} className="py-10 text-center text-sm text-gray-500">
                                        {t('global.no_item_is_found')}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                purchase.items.map((item) => (
                                    <TableRow key={item.id}>
                                        <TableCell className="max-w-[220px] py-2 text-sm font-medium">
                                            <span className="block truncate" title={item.medicine?.label || item.medicine?.name || undefined}>
                                                {item.medicine?.label || item.medicine?.name || '—'}
                                            </span>
                                        </TableCell>
                                        <TableCell className="py-2 font-mono text-xs">{item.batch_number}</TableCell>
                                        <TableCell className="py-2 text-sm tabular-nums">
                                            {item.expiry_date ? String(item.expiry_date).slice(0, 10) : '—'}
                                        </TableCell>
                                        <TableCell className="py-2 text-sm tabular-nums">{item.packs}</TableCell>
                                        <TableCell className="py-2 text-sm tabular-nums">
                                            {item.units_per_pack}
                                        </TableCell>
                                        <TableCell className="py-2 text-sm font-semibold tabular-nums text-teal-700 dark:text-teal-300">
                                            {item.qty_units}
                                        </TableCell>
                                        <TableCell className="py-2 text-sm tabular-nums">
                                            {money(item.purchase_price)}
                                        </TableCell>
                                        <TableCell className="py-2 text-sm tabular-nums">
                                            {money(item.company_price)}
                                        </TableCell>
                                        <TableCell className="py-2 text-sm tabular-nums">
                                            {money(item.discount_percent)}%
                                        </TableCell>
                                        <TableCell className="py-2 text-sm font-medium tabular-nums text-emerald-700 dark:text-emerald-300">
                                            {money(item.unit_sale_price)}
                                        </TableCell>
                                        <TableCell className="py-2 text-sm tabular-nums">
                                            {item.units_per_pack > 1 ? money(item.pack_price) : '—'}
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>

                    <div className="flex min-w-0 flex-wrap gap-4 border-t border-gray-100 bg-gray-50/90 px-3 py-2.5 text-xs text-gray-600 dark:border-gray-700 dark:bg-gray-900/40 dark:text-gray-300">
                        <span>
                            <strong className="text-gray-900 dark:text-white">{totals.units}</strong>{' '}
                            {t('global.units')}
                        </span>
                        <span>
                            {t('global.finished_price')}:{' '}
                            <strong className="tabular-nums text-amber-700 dark:text-amber-300">
                                {money(totals.cost)}
                            </strong>
                        </span>
                        <span>
                            {t('global.sale_total')}:{' '}
                            <strong className="tabular-nums text-emerald-700 dark:text-emerald-300">
                                {money(totals.sale)}
                            </strong>
                        </span>
                    </div>
                </section>
            </div>
        </InventoryShell>
    );
}
