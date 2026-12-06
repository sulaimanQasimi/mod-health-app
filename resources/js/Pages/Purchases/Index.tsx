import { Link, router } from '@inertiajs/react';
import { Badge, Button, TextInput } from 'flowbite-react';
import { FormEvent, useState } from 'react';
import InventoryShell from '../../Components/Inventory/InventoryShell';
import { InventoryNavUrls } from '../../Components/Inventory/InventoryModuleNav';
import SearchableSelect from '../../Components/ui/SearchableSelect';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../../Components/ui/Table';
import SettingsPagination from '../../Components/Settings/SettingsPagination';
import { useTranslation } from '../../hooks/useTranslation';
import { inventoryStatusLabel } from '../../utils/inventoryLabels';

type PurchaseRow = {
    id: number;
    purchase_number: string;
    supplier: string | null;
    purchase_date: string;
    status: string;
    items_count: number;
    depot?: { id: number; name: string } | null;
};

const statusColor = (status: string) => {
    if (status === 'received') return 'success';
    if (status === 'cancelled') return 'failure';
    return 'warning';
};

export default function PurchasesIndex({
    purchases,
    filters: serverFilters,
    depots,
    inventoryNav,
    urls,
}: {
    purchases: { data: PurchaseRow[]; links: any[] };
    filters: { search: string; status: string; depot_id: string; per_page: string };
    depots: Array<{ id: number; name: string }>;
    inventoryNav: InventoryNavUrls;
    urls: { index: string; create: string; show: string };
}) {
    const { t } = useTranslation();
    const [filters, setFilters] = useState(serverFilters);

    const apply = (e?: FormEvent) => {
        e?.preventDefault();
        router.get(urls.index, Object.fromEntries(Object.entries(filters).filter(([, v]) => v !== '')), {
            preserveScroll: true,
            preserveState: true,
        });
    };

    const resetFilters = () => {
        const next = { search: '', status: '', depot_id: '', per_page: filters.per_page || '15' };
        setFilters(next);
        router.get(urls.index, { per_page: next.per_page }, { preserveScroll: true });
    };

    const openShow = (id: number) => {
        router.visit(urls.show.replace('__ID__', String(id)));
    };

    return (
        <InventoryShell
            title={t('global.purchases')}
            active="purchases"
            urls={inventoryNav}
            action={
                <Link
                    href={urls.create}
                    className="inline-flex items-center gap-1.5 rounded-lg bg-teal-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-teal-700"
                >
                    <i className="bx bx-plus text-sm" />
                    {t('global.new_purchase')}
                </Link>
            }
        >
            <div className="min-w-0 max-w-full space-y-3 overflow-x-hidden">
                <form
                    onSubmit={apply}
                    className="min-w-0 max-w-full rounded-xl border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-800"
                >
                    <div className="mb-2 flex min-w-0 items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                        <i className="bx bx-filter-alt shrink-0 text-teal-600" />
                        {t('global.filter')}
                    </div>
                    <div className="grid min-w-0 grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
                        <TextInput
                            sizing="sm"
                            value={filters.search}
                            onChange={(e) => setFilters({ ...filters, search: e.target.value })}
                            placeholder={t('global.search_po_supplier')}
                        />
                        <SearchableSelect
                            value={filters.status}
                            onChange={(v) => setFilters({ ...filters, status: v })}
                            options={[
                                { value: '', label: t('global.all_status') },
                                { value: 'draft', label: t('global.draft') },
                                { value: 'received', label: t('global.received') },
                                { value: 'cancelled', label: t('global.cancelled') },
                            ]}
                        />
                        <SearchableSelect
                            value={filters.depot_id}
                            onChange={(v) => setFilters({ ...filters, depot_id: v })}
                            options={[
                                { value: '', label: t('global.all_depots') },
                                ...depots.map((d) => ({ value: String(d.id), label: d.name })),
                            ]}
                        />
                        <div className="flex gap-1.5">
                            <Button type="submit" size="sm" color="success" className="flex-1">
                                <i className="bx bx-search me-1" />
                                {t('global.filter')}
                            </Button>
                            <Button type="button" size="sm" color="light" onClick={resetFilters}>
                                <i className="bx bx-reset" />
                            </Button>
                        </div>
                    </div>
                </form>

                <div className="min-w-0 max-w-full">
                <Table className="min-w-[640px]">
                    <TableHead>
                        <TableRow>
                            <TableHeader>{t('global.po_number')}</TableHeader>
                            <TableHeader>{t('global.depot.name')}</TableHeader>
                            <TableHeader>{t('global.supplier')}</TableHeader>
                            <TableHeader>{t('global.date')}</TableHeader>
                            <TableHeader>{t('global.items_count')}</TableHeader>
                            <TableHeader>{t('global.status')}</TableHeader>
                            <TableHeader align="center">{t('global.actions')}</TableHeader>
                        </TableRow>
                    </TableHead>
                    <TableBody>
                        {purchases.data.length === 0 ? (
                            <TableRow>
                                <TableCell colSpan={7} className="py-12 text-center">
                                    <div className="mx-auto flex max-w-sm flex-col items-center gap-2">
                                        <span className="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-teal-50 text-teal-600 dark:bg-teal-900/30">
                                            <i className="bx bx-cart text-3xl" />
                                        </span>
                                        <p className="text-sm font-medium text-gray-700 dark:text-gray-200">
                                            {t('global.no_purchases_yet')}
                                        </p>
                                        <Link
                                            href={urls.create}
                                            className="mt-1 inline-flex items-center gap-1 rounded-lg bg-teal-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-700"
                                        >
                                            <i className="bx bx-plus" />
                                            {t('global.new_purchase')}
                                        </Link>
                                    </div>
                                </TableCell>
                            </TableRow>
                        ) : (
                            purchases.data.map((row) => (
                                <TableRow
                                    key={row.id}
                                    className="cursor-pointer"
                                    onClick={() => openShow(row.id)}
                                >
                                    <TableCell className="py-2.5 text-sm font-semibold text-teal-700 dark:text-teal-300">
                                        {row.purchase_number}
                                    </TableCell>
                                    <TableCell className="py-2.5 text-sm">{row.depot?.name ?? '—'}</TableCell>
                                    <TableCell className="py-2.5 text-sm">{row.supplier ?? '—'}</TableCell>
                                    <TableCell className="py-2.5 text-sm tabular-nums">
                                        {String(row.purchase_date).slice(0, 10)}
                                    </TableCell>
                                    <TableCell className="py-2.5 text-sm">
                                        <span className="inline-flex min-w-[1.75rem] justify-center rounded-md bg-gray-100 px-2 py-0.5 text-xs font-semibold tabular-nums dark:bg-gray-700">
                                            {row.items_count}
                                        </span>
                                    </TableCell>
                                    <TableCell className="py-2.5">
                                        <Badge color={statusColor(row.status)} size="xs">
                                            {inventoryStatusLabel(t, row.status)}
                                        </Badge>
                                    </TableCell>
                                    <TableCell
                                        className="py-2.5"
                                        align="center"
                                        onClick={(e) => e.stopPropagation()}
                                    >
                                        <Link
                                            href={urls.show.replace('__ID__', String(row.id))}
                                            className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-teal-600 hover:bg-teal-50 dark:hover:bg-teal-900/30"
                                            title={t('global.open')}
                                        >
                                            <i className="bx bx-show" />
                                        </Link>
                                    </TableCell>
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
                </div>

                <div className="min-w-0 max-w-full overflow-x-auto">
                    <SettingsPagination links={purchases.links ?? []} />
                </div>
            </div>
        </InventoryShell>
    );
}
