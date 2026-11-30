import { Link, router } from '@inertiajs/react';
import { Badge, Button, TextInput } from 'flowbite-react';
import { FormEvent, useCallback, useEffect, useState } from 'react';
import InventoryShell from '../../Components/Inventory/InventoryShell';
import { InventoryNavUrls } from '../../Components/Inventory/InventoryModuleNav';
import SettingsEmptyState from '../../Components/Settings/SettingsEmptyState';
import SettingsPagination from '../../Components/Settings/SettingsPagination';
import SearchableSelect from '../../Components/ui/SearchableSelect';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../../Components/ui/Table';
import { useTranslation } from '../../hooks/useTranslation';
import { OptionItem, PaginatedResult } from '../../types/settings';

interface StockItem {
    id: number;
    medicine_id: number;
    medicine_name: string | null;
    pharmacy_id: number;
    pharmacy_name: string | null;
    batch_number: string;
    qty_on_hand: number;
    qty_sold: number;
    packs: number;
    units: number;
    units_per_pack: number;
    expiry_date: string | null;
    unit_sale_price: number;
    pack_price: number;
    stock_status: 'in_stock' | 'low_stock' | 'out_of_stock' | string;
}

interface StockStats {
    total_items: number;
    total_stock: number;
    total_batches: number;
    total_low_stock: number;
    total_out_of_stock: number;
}

interface StockFilters {
    search: string;
    medicine_id: string;
    pharmacy_id: string;
    stock_status: string;
    batch_number: string;
    per_page: string;
}

const EMPTY_FILTERS: StockFilters = {
    search: '',
    medicine_id: '',
    pharmacy_id: '',
    stock_status: '',
    batch_number: '',
    per_page: '20',
};

function statusBadge(status: string): { color: 'success' | 'warning' | 'failure' | 'gray'; labelKey: string } {
    if (status === 'in_stock') return { color: 'success', labelKey: 'global.in_stock' };
    if (status === 'low_stock') return { color: 'warning', labelKey: 'global.low_stock' };
    if (status === 'out_of_stock') return { color: 'failure', labelKey: 'global.out_of_stock' };
    return { color: 'gray', labelKey: 'global.status' };
}

export default function StockPharmacyFulfillments({
    stockItems,
    stockStats,
    filters: serverFilters,
    filterOptions,
    inventoryNav,
    urls,
}: {
    stockItems: PaginatedResult<StockItem>;
    stockStats: StockStats;
    filters: StockFilters;
    filterOptions: { pharmacies: OptionItem[]; medicines: OptionItem[]; stockStatuses: string[] };
    userPharmacies?: OptionItem[];
    inventoryNav: InventoryNavUrls;
    urls: { index: string; transfers: string; stocks: string; outcomes: string };
}) {
    const { t } = useTranslation();
    const [filters, setFilters] = useState({ ...EMPTY_FILTERS, ...serverFilters });
    const [processing, setProcessing] = useState(false);

    useEffect(() => setFilters({ ...EMPTY_FILTERS, ...serverFilters }), [serverFilters]);

    const applyFilters = useCallback(
        (next: StockFilters) => {
            setProcessing(true);
            router.get(
                urls.index,
                Object.fromEntries(Object.entries(next).filter(([, value]) => value !== '')),
                {
                    preserveScroll: true,
                    preserveState: true,
                    replace: true,
                    onFinish: () => setProcessing(false),
                },
            );
        },
        [urls.index],
    );

    const stats = [
        { label: t('global.medicine'), value: stockStats.total_items, icon: 'bx-capsule' },
        { label: t('global.total_stock') || t('global.stock'), value: stockStats.total_stock, icon: 'bx-package' },
        { label: t('global.batch_number'), value: stockStats.total_batches, icon: 'bx-barcode' },
        { label: t('global.low_stock'), value: stockStats.total_low_stock, icon: 'bx-error' },
        { label: t('global.out_of_stock'), value: stockStats.total_out_of_stock, icon: 'bx-x-circle' },
    ];

    return (
        <InventoryShell
            title={t('global.pharmacy_stock')}
            active="stocks"
            urls={inventoryNav}
            action={
                <div className="flex flex-wrap gap-1">
                    <Link
                        href={urls.transfers}
                        className="inline-flex items-center gap-1 rounded border border-teal-200 bg-teal-50 px-2 py-1 text-[11px] font-semibold text-teal-800 hover:bg-teal-100 dark:border-teal-800 dark:bg-teal-900/30 dark:text-teal-200"
                    >
                        <i className="bx bx-transfer text-sm" />
                        {t('global.transfer')}
                    </Link>
                    <Link
                        href={urls.stocks}
                        className="inline-flex items-center gap-1 rounded border border-gray-200 px-2 py-1 text-[11px] font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200"
                    >
                        <i className="bx bx-list-ul text-sm" />
                        {t('global.stock')}
                    </Link>
                </div>
            }
        >
            <div className="space-y-2">
                <dl className="grid grid-cols-2 gap-1 sm:grid-cols-3 lg:grid-cols-5">
                    {stats.map((stat) => (
                        <div
                            key={stat.label}
                            className="flex items-center gap-2 rounded border border-gray-100 px-2 py-1.5 dark:border-gray-700"
                        >
                            <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded bg-teal-600 text-white">
                                <i className={`bx ${stat.icon} text-sm`} />
                            </span>
                            <div className="min-w-0">
                                <dt className="truncate text-[10px] text-gray-500">{stat.label}</dt>
                                <dd className="text-sm font-bold text-gray-900 dark:text-white">
                                    {stat.value.toLocaleString()}
                                </dd>
                            </div>
                        </div>
                    ))}
                </dl>

                <form
                    onSubmit={(event: FormEvent) => {
                        event.preventDefault();
                        applyFilters(filters);
                    }}
                    className="grid grid-cols-2 items-end gap-1.5 md:grid-cols-6"
                >
                    <TextInput
                        sizing="sm"
                        type="search"
                        value={filters.search}
                        onChange={(e) => setFilters({ ...filters, search: e.target.value })}
                        placeholder={t('global.search')}
                    />
                    <SearchableSelect
                        compact
                        value={filters.pharmacy_id}
                        onChange={(value) => setFilters({ ...filters, pharmacy_id: value })}
                        options={[
                            { value: '', label: t('global.pharmacy') },
                            ...(filterOptions.pharmacies ?? []).map((pharmacy) => ({
                                value: String(pharmacy.id),
                                label: pharmacy.name,
                            })),
                        ]}
                    />
                    <SearchableSelect
                        compact
                        value={filters.medicine_id}
                        onChange={(value) => setFilters({ ...filters, medicine_id: value })}
                        options={[
                            { value: '', label: t('global.medicine') },
                            ...(filterOptions.medicines ?? []).map((medicine) => ({
                                value: String(medicine.id),
                                label: medicine.name,
                            })),
                        ]}
                    />
                    <SearchableSelect
                        compact
                        value={filters.stock_status}
                        onChange={(value) => setFilters({ ...filters, stock_status: value })}
                        options={[
                            { value: '', label: t('global.status') },
                            ...(filterOptions.stockStatuses ?? []).map((status) => ({
                                value: status,
                                label: t(`global.${status}`),
                            })),
                        ]}
                    />
                    <TextInput
                        sizing="sm"
                        value={filters.batch_number}
                        onChange={(e) => setFilters({ ...filters, batch_number: e.target.value })}
                        placeholder={t('global.batch_number')}
                    />
                    <div className="flex gap-1">
                        <Button type="submit" size="xs" color="success" disabled={processing} className="h-8">
                            <i className="bx bx-filter-alt me-1" />
                            {t('global.filter') || t('global.apply_filters')}
                        </Button>
                        <Button
                            type="button"
                            size="xs"
                            color="light"
                            className="h-8"
                            onClick={() => {
                                const next = { ...EMPTY_FILTERS, per_page: filters.per_page };
                                setFilters(next);
                                applyFilters(next);
                            }}
                        >
                            {t('global.clear') || t('global.clear_all')}
                        </Button>
                    </div>
                </form>

                {stockItems.data.length > 0 ? (
                    <Table>
                        <TableHead>
                            <TableRow>
                                <TableHeader>#</TableHeader>
                                <TableHeader>{t('global.medicine')}</TableHeader>
                                <TableHeader>{t('global.pharmacy')}</TableHeader>
                                <TableHeader>{t('global.batch_number')}</TableHeader>
                                <TableHeader>{t('global.on_hand') || t('global.quantity')}</TableHeader>
                                <TableHeader>{t('global.expiry_date')}</TableHeader>
                                <TableHeader>{t('global.unit_sale') || t('global.sale_price')}</TableHeader>
                                <TableHeader>{t('global.status')}</TableHeader>
                            </TableRow>
                        </TableHead>
                        <TableBody>
                            {stockItems.data.map((item, index) => {
                                const badge = statusBadge(item.stock_status);
                                return (
                                    <TableRow key={item.id}>
                                        <TableCell className="py-1.5 text-xs text-gray-500">
                                            {(stockItems.meta.from ?? 1) + index}
                                        </TableCell>
                                        <TableCell className="py-1.5 text-sm font-medium">
                                            {item.medicine_name ?? '—'}
                                        </TableCell>
                                        <TableCell className="py-1.5 text-sm">
                                            {item.pharmacy_name ?? '—'}
                                        </TableCell>
                                        <TableCell className="py-1.5 font-mono text-xs">
                                            {item.batch_number}
                                        </TableCell>
                                        <TableCell className="py-1.5 text-sm">
                                            <span className="font-semibold text-teal-700 dark:text-teal-300">
                                                {item.qty_on_hand.toLocaleString()}
                                            </span>
                                            <span className="ms-1 text-xs text-gray-500">
                                                ({item.packs}p + {item.units}u)
                                            </span>
                                        </TableCell>
                                        <TableCell className="py-1.5 text-sm">
                                            {item.expiry_date ?? '—'}
                                        </TableCell>
                                        <TableCell className="py-1.5 text-sm tabular-nums">
                                            {Number(item.unit_sale_price).toLocaleString()}
                                        </TableCell>
                                        <TableCell className="py-1.5">
                                            <Badge color={badge.color} size="xs">
                                                {t(badge.labelKey)}
                                            </Badge>
                                        </TableCell>
                                    </TableRow>
                                );
                            })}
                        </TableBody>
                    </Table>
                ) : (
                    <SettingsEmptyState message={t('global.no_stock_yet') || t('global.no_results_found')} />
                )}

                <SettingsPagination links={stockItems.links} />
            </div>
        </InventoryShell>
    );
}
