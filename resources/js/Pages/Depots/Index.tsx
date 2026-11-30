import { Link, router } from '@inertiajs/react';
import { Badge } from 'flowbite-react';
import { FormEvent, useCallback, useEffect, useState } from 'react';
import InventoryShell from '../../Components/Inventory/InventoryShell';
import { InventoryNavUrls } from '../../Components/Inventory/InventoryModuleNav';
import SettingsEmptyState from '../../Components/Settings/SettingsEmptyState';
import SettingsPagination from '../../Components/Settings/SettingsPagination';
import SearchableSelect from '../../Components/ui/SearchableSelect';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../../Components/ui/Table';
import TableActionButton from '../../Components/ui/TableActionButton';
import { TableActionsCell } from '../../Components/ui/TableActions';
import { useTranslation } from '../../hooks/useTranslation';
import {
    DepotCrudPermissions,
    DepotListFilters,
    DepotNavPermissions,
    DepotNavUrls,
    PaginatedDepots,
} from '../../types/depot';
import { OptionItem } from '../../types/settings';

const EMPTY_FILTERS: DepotListFilters = {
    search: '',
    parent_depot_id: '',
    is_active: '',
    is_base: '',
    per_page: '15',
};

export default function IndexDepots({
    depots,
    filters: serverFilters,
    filterOptions,
    permissions,
    inventoryNav,
    urls,
}: {
    depots: PaginatedDepots;
    filters: DepotListFilters;
    filterOptions: {
        parentDepots: OptionItem[];
    };
    permissions: DepotCrudPermissions;
    navUrls: DepotNavUrls;
    navPermissions?: DepotNavPermissions;
    inventoryNav: InventoryNavUrls;
    urls: {
        index: string;
        create: string;
        show: string;
        edit: string;
        destroy: string;
    };
}) {
    const { t } = useTranslation();
    const [filters, setFilters] = useState(serverFilters);
    const [processing, setProcessing] = useState(false);
    const [deletingId, setDeletingId] = useState<number | null>(null);

    useEffect(() => setFilters(serverFilters), [serverFilters]);

    const applyFilters = useCallback(
        (next: DepotListFilters) => {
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

    const statusOptions = [
        { value: '', label: t('global.all') },
        { value: '1', label: t('global.active') },
        { value: '0', label: t('global.inactive') },
    ];

    const typeOptions = [
        { value: '', label: t('global.all') },
        { value: '1', label: t('global.depot.base') },
        { value: '0', label: t('global.depot.child') },
    ];

    return (
        <InventoryShell
            title={t('global.depot.list')}
            active="depots"
            urls={inventoryNav}
            action={
                permissions.create ? (
                    <Link
                        href={urls.create}
                        className="inline-flex items-center gap-1 rounded-md bg-teal-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-teal-700"
                    >
                        <i className="bx bx-plus text-sm" />
                        {t('global.depot.create')}
                    </Link>
                ) : undefined
            }
        >
            <form
                onSubmit={(event: FormEvent) => {
                    event.preventDefault();
                    applyFilters(filters);
                }}
                className="mb-3 flex flex-wrap items-end gap-2"
            >
                <div className="min-w-[180px] flex-1">
                    <input
                        type="search"
                        value={filters.search}
                        onChange={(event) => setFilters({ ...filters, search: event.target.value })}
                        placeholder={t('global.search')}
                        className="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    />
                </div>
                <div className="w-[150px]">
                    <SearchableSelect
                        value={filters.is_active}
                        onChange={(value) => setFilters({ ...filters, is_active: value })}
                        options={statusOptions}
                    />
                </div>
                <div className="w-[150px]">
                    <SearchableSelect
                        value={filters.is_base}
                        onChange={(value) => setFilters({ ...filters, is_base: value })}
                        options={typeOptions}
                    />
                </div>
                <div className="w-[180px]">
                    <SearchableSelect
                        value={filters.parent_depot_id}
                        onChange={(value) => setFilters({ ...filters, parent_depot_id: value })}
                        options={[
                            { value: '', label: t('global.depot.parent_depot') },
                            ...filterOptions.parentDepots.map((item) => ({
                                value: String(item.id),
                                label: item.name,
                            })),
                        ]}
                    />
                </div>
                <button
                    type="submit"
                    disabled={processing}
                    className="rounded-md bg-teal-600 px-3 py-2 text-xs font-semibold text-white hover:bg-teal-700 disabled:opacity-60"
                >
                    {t('global.apply_filters')}
                </button>
                <button
                    type="button"
                    className="rounded-md border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700"
                    onClick={() => {
                        const next = { ...EMPTY_FILTERS, per_page: filters.per_page };
                        setFilters(next);
                        applyFilters(next);
                    }}
                >
                    {t('global.clear_all')}
                </button>
            </form>

            {depots.data.length > 0 ? (
                <Table>
                    <TableHead>
                        <TableRow variant="header">
                            <TableHeader>#</TableHeader>
                            <TableHeader>{t('global.depot.name')}</TableHeader>
                            <TableHeader>{t('global.depot.parent_depot')}</TableHeader>
                            <TableHeader>{t('global.status')}</TableHeader>
                            <TableHeader>{t('global.users')}</TableHeader>
                            <TableHeader align="center">{t('global.actions')}</TableHeader>
                        </TableRow>
                    </TableHead>
                    <TableBody>
                        {depots.data.map((depot, index) => (
                            <TableRow key={depot.id}>
                                <TableCell>{(depots.meta.from ?? 1) + index}</TableCell>
                                <TableCell>
                                    <Link
                                        href={`${urls.show}/${depot.id}`}
                                        className="font-medium text-teal-700 hover:underline dark:text-teal-400"
                                    >
                                        {depot.name}
                                    </Link>
                                    {depot.address ? (
                                        <p className="mt-0.5 text-xs text-gray-500">{depot.address}</p>
                                    ) : null}
                                </TableCell>
                                <TableCell muted>{depot.parent_depot_name ?? '—'}</TableCell>
                                <TableCell>
                                    <div className="flex flex-wrap gap-1">
                                        <Badge color={depot.is_active ? 'success' : 'gray'}>
                                            {depot.is_active ? t('global.active') : t('global.inactive')}
                                        </Badge>
                                        {depot.is_base && (
                                            <Badge color="info">{t('global.depot.base')}</Badge>
                                        )}
                                    </div>
                                </TableCell>
                                <TableCell>{depot.users_count}</TableCell>
                                <TableActionsCell>
                                    <TableActionButton
                                        kind="view"
                                        href={`${urls.show}/${depot.id}`}
                                        permission={permissions.view}
                                    />
                                    <TableActionButton
                                        kind="edit"
                                        href={`${urls.edit}/${depot.id}/edit`}
                                        permission={permissions.edit}
                                    />
                                    <TableActionButton
                                        kind="delete"
                                        permission={permissions.delete}
                                        disabled={deletingId === depot.id}
                                        confirm={t('global.are_you_sure')}
                                        onClick={() => {
                                            setDeletingId(depot.id);
                                            router.delete(`${urls.destroy}/${depot.id}`, {
                                                preserveScroll: true,
                                                onFinish: () => setDeletingId(null),
                                            });
                                        }}
                                    />
                                </TableActionsCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            ) : (
                <SettingsEmptyState message={t('global.no_data_found')} />
            )}
            <SettingsPagination links={depots.links} />
        </InventoryShell>
    );
}
