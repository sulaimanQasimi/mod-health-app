import { Link, router } from '@inertiajs/react';
import { Badge } from 'flowbite-react';
import { useState } from 'react';
import InventoryShell from '../../Components/Inventory/InventoryShell';
import { InventoryNavUrls } from '../../Components/Inventory/InventoryModuleNav';
import {
    depotRequestStatusLabel,
    depotStatusBadgeColor,
    depotStockLevelBadgeColor,
    depotStockLevelLabel,
    depotTypeLabel,
    type DepotStockLevel,
} from '../../Components/Depots/depotUi';
import { useTranslation } from '../../hooks/useTranslation';
import { DepotCrudPermissions, DepotDetail } from '../../types/depot';

interface StockPreviewItem {
    id: number;
    name: string | null;
    batch_number: string | null;
    available: number;
    packs: number;
    units: number;
    stock_status: DepotStockLevel | string;
}

interface MovementPreview {
    id: number;
    type: string;
    medicine_name: string | null;
    qty_units: number;
    created_at: string | null;
}

interface TransferPreview {
    id: number;
    request_number: string | null;
    status: string;
    destination: string | null;
}

interface DepotShowPermissions extends DepotCrudPermissions {
    transaction_create: boolean;
    request_create: boolean;
    movement_pharmacy: boolean;
}

function ActionChip({
    href,
    icon,
    label,
    tone = 'default',
}: {
    href: string;
    icon: string;
    label: string;
    tone?: 'default' | 'success' | 'warning' | 'danger';
}) {
    const tones = {
        default:
            'border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700',
        success: 'border-teal-200 bg-teal-50 text-teal-800 hover:bg-teal-100 dark:border-teal-800 dark:bg-teal-900/30 dark:text-teal-200',
        warning: 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
        danger: 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200',
    };

    return (
        <Link
            href={href}
            className={`inline-flex items-center gap-1 rounded border px-2 py-1 text-[11px] font-semibold ${tones[tone]}`}
        >
            <i className={`bx ${icon} text-sm`} />
            {label}
        </Link>
    );
}

export default function ShowDepot({
    depot,
    metrics,
    stockPreview,
    recentTransactions,
    pendingOutgoingRequests,
    permissions,
    inventoryNav,
    urls,
}: {
    depot: DepotDetail;
    metrics: {
        stock_items: number;
        total_quantity: number;
        recent_transactions: number;
        pending_requests: number;
    };
    stockPreview: StockPreviewItem[];
    recentTransactions: MovementPreview[];
    pendingOutgoingRequests: TransferPreview[];
    pendingIncomingRequests?: TransferPreview[];
    permissions: DepotShowPermissions;
    inventoryNav: InventoryNavUrls;
    urls: {
        index: string;
        edit: string;
        destroy: string;
        stock: string;
        transactionCreate: string;
        requestCreate: string;
        depotToPharmacy: string;
    };
}) {
    const { t } = useTranslation();
    const [deleting, setDeleting] = useState(false);

    const metricCards = [
        {
            label: t('global.depot.stock_summary'),
            value: metrics.stock_items,
            icon: 'bx-package',
            hint: t('global.item'),
        },
        {
            label: t('global.quantity'),
            value: metrics.total_quantity,
            icon: 'bx-cube',
            hint: t('global.units'),
        },
        {
            label: t('global.depot.recent_transactions'),
            value: metrics.recent_transactions,
            icon: 'bx-transfer-alt',
            hint: t('global.movement'),
        },
        {
            label: t('global.depot.requests'),
            value: metrics.pending_requests,
            icon: 'bx-git-pull-request',
            hint: t('global.pending'),
        },
    ];

    return (
        <InventoryShell
            title={depot.name}
            active="depots"
            urls={inventoryNav}
            action={
                <div className="flex flex-wrap items-center gap-1">
                    {permissions.request_create && (
                        <ActionChip
                            href={urls.requestCreate}
                            icon="bx-plus"
                            label={t('global.depot.new_request')}
                            tone="success"
                        />
                    )}
                    {permissions.transaction_create && (
                        <ActionChip
                            href={urls.transactionCreate}
                            icon="bx-cart-add"
                            label={t('global.new_purchase')}
                            tone="default"
                        />
                    )}
                    <ActionChip href={urls.stock} icon="bx-list-ul" label={t('global.depot.full_stock')} />
                    {permissions.edit && (
                        <ActionChip href={urls.edit} icon="bx-edit-alt" label={t('global.edit')} tone="warning" />
                    )}
                    {permissions.delete && (
                        <button
                            type="button"
                            disabled={deleting}
                            className="inline-flex items-center gap-1 rounded border border-red-200 bg-red-50 px-2 py-1 text-[11px] font-semibold text-red-700 hover:bg-red-100 disabled:opacity-50 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200"
                            onClick={() => {
                                if (window.confirm(t('global.are_you_sure'))) {
                                    setDeleting(true);
                                    router.delete(urls.destroy, {
                                        onFinish: () => setDeleting(false),
                                    });
                                }
                            }}
                        >
                            <i className="bx bx-trash text-sm" />
                            {t('global.delete')}
                        </button>
                    )}
                    <ActionChip href={urls.index} icon="bx-arrow-back" label={t('global.back')} />
                </div>
            }
        >
            <div className="space-y-2">
                <div className="flex flex-wrap items-center gap-1.5 rounded border border-gray-100 bg-gray-50/80 px-2 py-1.5 dark:border-gray-700 dark:bg-gray-900/30">
                    <span className="inline-flex items-center gap-1 text-xs font-semibold text-gray-800 dark:text-gray-100">
                        <i className="bx bx-store text-teal-600" />
                        {depot.name}
                    </span>
                    {depot.address ? (
                        <span className="inline-flex items-center gap-1 text-[11px] text-gray-500">
                            <i className="bx bx-map" />
                            {depot.address}
                        </span>
                    ) : null}
                    <Badge color={depot.is_active ? 'success' : 'gray'} size="xs">
                        {depot.is_active ? t('global.active') : t('global.inactive')}
                    </Badge>
                    <Badge color={depot.is_base ? 'info' : 'gray'} size="xs">
                        <i className={`bx ${depot.is_base ? 'bx-home' : 'bx-git-branch'} me-0.5`} />
                        {depot.is_base ? t('global.depot.base') : t('global.depot.child')}
                    </Badge>
                    {depot.parent_depot_name ? (
                        <Badge color="gray" size="xs">
                            <i className="bx bx-upvote me-0.5" />
                            {depot.parent_depot_name}
                        </Badge>
                    ) : null}
                </div>

                <dl className="grid grid-cols-2 gap-1 lg:grid-cols-4">
                    {metricCards.map((metric) => (
                        <div
                            key={metric.label}
                            className="flex items-center gap-2 rounded border border-gray-100 bg-white px-2 py-1.5 dark:border-gray-700 dark:bg-gray-800"
                        >
                            <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded bg-teal-600 text-white">
                                <i className={`bx ${metric.icon} text-sm`} />
                            </span>
                            <div className="min-w-0">
                                <dt className="truncate text-[10px] font-medium text-gray-500">{metric.label}</dt>
                                <dd className="text-base font-bold leading-tight text-gray-900 dark:text-white">
                                    {metric.value.toLocaleString()}
                                </dd>
                            </div>
                        </div>
                    ))}
                </dl>

                <div className="grid gap-2 lg:grid-cols-2">
                    <section className="rounded border border-gray-100 bg-white dark:border-gray-700 dark:bg-gray-800">
                        <div className="flex items-center justify-between border-b border-gray-100 px-2 py-1.5 dark:border-gray-700">
                            <h2 className="inline-flex items-center gap-1 text-xs font-semibold text-gray-900 dark:text-white">
                                <i className="bx bx-package text-teal-600" />
                                {t('global.depot.stock_summary')}
                            </h2>
                            <Link href={urls.stock} className="text-[11px] font-semibold text-teal-600 hover:underline">
                                {t('global.view')}
                            </Link>
                        </div>
                        {stockPreview.length > 0 ? (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-[11px]">
                                    <thead className="bg-gray-50 text-[10px] uppercase text-gray-500 dark:bg-gray-900/40">
                                        <tr>
                                            <th className="px-2 py-1 font-medium">{t('global.medicine')}</th>
                                            <th className="px-2 py-1 text-center font-medium">{t('global.quantity')}</th>
                                            <th className="px-2 py-1 font-medium">{t('global.status')}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {stockPreview.map((item) => {
                                            const level = (item.stock_status || 'healthy') as DepotStockLevel;
                                            return (
                                                <tr
                                                    key={item.id}
                                                    className="border-t border-gray-100 dark:border-gray-700"
                                                >
                                                    <td className="px-2 py-1">
                                                        <p className="font-medium text-gray-900 dark:text-white">
                                                            {item.name ?? '—'}
                                                        </p>
                                                        {item.batch_number ? (
                                                            <p className="font-mono text-[10px] text-gray-500">
                                                                {item.batch_number}
                                                            </p>
                                                        ) : null}
                                                    </td>
                                                    <td className="px-2 py-1 text-center font-semibold">
                                                        {item.available.toLocaleString()}
                                                    </td>
                                                    <td className="px-2 py-1">
                                                        <Badge color={depotStockLevelBadgeColor(level)} size="xs">
                                                            {depotStockLevelLabel(level, t)}
                                                        </Badge>
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <p className="px-2 py-3 text-xs text-gray-500">{t('global.no_data_found')}</p>
                        )}
                    </section>

                    <section className="rounded border border-gray-100 bg-white dark:border-gray-700 dark:bg-gray-800">
                        <div className="border-b border-gray-100 px-2 py-1.5 dark:border-gray-700">
                            <h2 className="inline-flex items-center gap-1 text-xs font-semibold text-gray-900 dark:text-white">
                                <i className="bx bx-transfer-alt text-teal-600" />
                                {t('global.depot.recent_transactions')}
                            </h2>
                        </div>
                        {recentTransactions.length > 0 ? (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-[11px]">
                                    <thead className="bg-gray-50 text-[10px] uppercase text-gray-500 dark:bg-gray-900/40">
                                        <tr>
                                            <th className="px-2 py-1 font-medium">{t('global.type')}</th>
                                            <th className="px-2 py-1 font-medium">{t('global.medicine')}</th>
                                            <th className="px-2 py-1 text-center font-medium">{t('global.quantity')}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {recentTransactions.map((tx) => (
                                            <tr
                                                key={tx.id}
                                                className="border-t border-gray-100 dark:border-gray-700"
                                            >
                                                <td className="px-2 py-1">
                                                    <span className="inline-flex items-center gap-1">
                                                        <i className="bx bx-shuffle text-teal-600" />
                                                        {depotTypeLabel(tx.type, t)}
                                                    </span>
                                                </td>
                                                <td className="px-2 py-1 text-gray-600 dark:text-gray-300">
                                                    {tx.medicine_name ?? '—'}
                                                </td>
                                                <td className="px-2 py-1 text-center font-semibold">
                                                    {tx.qty_units.toLocaleString()}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <p className="px-2 py-3 text-xs text-gray-500">{t('global.no_data_found')}</p>
                        )}
                    </section>

                    <section className="rounded border border-gray-100 bg-white lg:col-span-2 dark:border-gray-700 dark:bg-gray-800">
                        <div className="flex items-center justify-between border-b border-gray-100 px-2 py-1.5 dark:border-gray-700">
                            <h2 className="inline-flex items-center gap-1 text-xs font-semibold text-gray-900 dark:text-white">
                                <i className="bx bx-git-pull-request text-teal-600" />
                                {t('global.depot.requests')}
                            </h2>
                            {permissions.request_create && (
                                <Link
                                    href={urls.requestCreate}
                                    className="text-[11px] font-semibold text-teal-600 hover:underline"
                                >
                                    {t('global.depot.new_request')}
                                </Link>
                            )}
                        </div>
                        {pendingOutgoingRequests.length > 0 ? (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-[11px]">
                                    <thead className="bg-gray-50 text-[10px] uppercase text-gray-500 dark:bg-gray-900/40">
                                        <tr>
                                            <th className="px-2 py-1 font-medium">#</th>
                                            <th className="px-2 py-1 font-medium">{t('global.depot.pharmacy')}</th>
                                            <th className="px-2 py-1 font-medium">{t('global.status')}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {pendingOutgoingRequests.map((req) => (
                                            <tr
                                                key={req.id}
                                                className="border-t border-gray-100 dark:border-gray-700"
                                            >
                                                <td className="px-2 py-1 font-medium">
                                                    {req.request_number ?? `#${req.id}`}
                                                </td>
                                                <td className="px-2 py-1 text-gray-600 dark:text-gray-300">
                                                    <span className="inline-flex items-center gap-1">
                                                        <i className="bx bx-map-pin text-teal-600" />
                                                        {req.destination ?? '—'}
                                                    </span>
                                                </td>
                                                <td className="px-2 py-1">
                                                    <Badge color={depotStatusBadgeColor(req.status)} size="xs">
                                                        {depotRequestStatusLabel(req.status, t)}
                                                    </Badge>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <p className="px-2 py-3 text-xs text-gray-500">{t('global.no_data_found')}</p>
                        )}
                    </section>
                </div>

                {depot.users.length > 0 && (
                    <section className="rounded border border-gray-100 bg-white dark:border-gray-700 dark:bg-gray-800">
                        <div className="border-b border-gray-100 px-2 py-1.5 dark:border-gray-700">
                            <h2 className="inline-flex items-center gap-1 text-xs font-semibold text-gray-900 dark:text-white">
                                <i className="bx bx-group text-teal-600" />
                                {t('global.users')}
                            </h2>
                        </div>
                        <div className="grid gap-1 p-1.5 sm:grid-cols-2 lg:grid-cols-3">
                            {depot.users.map((user) => (
                                <div
                                    key={user.id}
                                    className="flex items-center gap-2 rounded border border-gray-100 px-2 py-1.5 dark:border-gray-700"
                                >
                                    <div className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-teal-100 text-xs font-semibold text-teal-700 dark:bg-teal-900/40 dark:text-teal-300">
                                        {user.full_name.charAt(0).toUpperCase()}
                                    </div>
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-xs font-medium text-gray-900 dark:text-white">
                                            {user.full_name}
                                        </p>
                                        <p className="truncate text-[10px] text-gray-500">{user.email}</p>
                                    </div>
                                    <Badge color="info" size="xs">
                                        {user.role}
                                    </Badge>
                                </div>
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </InventoryShell>
    );
}
