import { router } from '@inertiajs/react';
import { Badge, Button } from 'flowbite-react';
import InventoryShell from '../../Components/Inventory/InventoryShell';
import { InventoryNavUrls } from '../../Components/Inventory/InventoryModuleNav';
import { useTranslation } from '../../hooks/useTranslation';
import { inventoryStatusLabel } from '../../utils/inventoryLabels';

export default function ShowDepotTransfer({
    transfer,
    inventoryNav,
    urls,
}: {
    transfer: {
        id: number;
        request_number: string;
        status: string;
        source_depot?: { id: number; name: string } | null;
        pharmacy?: { id: number; name: string } | null;
        destination_depot?: { id: number; name: string } | null;
        items: Array<{
            id: number;
            batch_number: string | null;
            packs: number;
            units: number;
            qty_units: number;
            medicine?: { id: number; name: string } | null;
        }>;
    };
    inventoryNav: InventoryNavUrls;
    urls: {
        index: string;
        submit: string;
        approve: string;
        reject: string;
        fulfill: string;
        cancel: string;
    };
}) {
    const { t } = useTranslation();
    const status = transfer.status;
    const canMoveStock = status === 'pending' || status === 'approved';

    return (
        <InventoryShell
            title={transfer.request_number}
            active="transfers"
            urls={inventoryNav}
            action={
                <div className="flex flex-wrap items-center gap-1">
                    <Badge
                        color={
                            status === 'fulfilled'
                                ? 'success'
                                : status === 'approved' || status === 'pending'
                                  ? 'warning'
                                  : status === 'rejected' || status === 'cancelled'
                                    ? 'failure'
                                    : 'purple'
                        }
                        size="xs"
                    >
                        {inventoryStatusLabel(t, status)}
                    </Badge>
                    {status === 'draft' && (
                        <Button size="xs" color="purple" onClick={() => router.post(urls.submit)}>
                            <i className="bx bx-send me-1" />
                            {t('global.submit')}
                        </Button>
                    )}
                    {status === 'pending' && (
                        <>
                            <Button
                                size="xs"
                                color="success"
                                onClick={() => {
                                    if (confirm(t('global.fulfill_transfer_confirm') || t('global.are_you_sure'))) {
                                        router.post(urls.approve);
                                    }
                                }}
                            >
                                <i className="bx bx-check-circle me-1" />
                                {t('global.approve')}
                            </Button>
                            <Button size="xs" color="failure" outline onClick={() => router.post(urls.reject)}>
                                <i className="bx bx-x me-1" />
                                {t('global.reject')}
                            </Button>
                        </>
                    )}
                    {status === 'approved' && (
                        <Button
                            size="xs"
                            color="success"
                            onClick={() => {
                                if (confirm(t('global.fulfill_transfer_confirm') || t('global.are_you_sure'))) {
                                    router.post(urls.fulfill);
                                }
                            }}
                        >
                            <i className="bx bx-transfer me-1" />
                            {t('global.fulfill')}
                        </Button>
                    )}
                    {['draft', 'pending', 'approved'].includes(status) && (
                        <Button size="xs" color="light" onClick={() => router.post(urls.cancel)}>
                            {t('global.cancel')}
                        </Button>
                    )}
                    <Button size="xs" color="light" onClick={() => router.visit(urls.index)}>
                        <i className="bx bx-arrow-back me-1" />
                        {t('global.back')}
                    </Button>
                </div>
            }
        >
            <div className="mb-1.5 space-y-1">
                <div className="text-xs text-gray-600 dark:text-gray-300">
                    <i className="bx bx-right-arrow-alt me-1 text-teal-600" />
                    {transfer.source_depot?.name ?? t('global.depot.name')} →{' '}
                    {transfer.pharmacy?.name ?? transfer.destination_depot?.name ?? t('global.destination')}
                </div>
                {status === 'approved' && (
                    <p className="rounded border border-amber-200 bg-amber-50 px-2 py-1 text-[11px] text-amber-800 dark:border-amber-800 dark:bg-amber-900/30 dark:text-amber-200">
                        <i className="bx bx-info-circle me-1" />
                        {t('global.fulfill')} — {t('global.depot.stock_summary')}
                    </p>
                )}
                {canMoveStock && status === 'pending' && (
                    <p className="text-[11px] text-gray-500">
                        <i className="bx bx-info-circle me-1 text-teal-600" />
                        {t('global.approve')} → {t('global.depot.stock_summary')}
                    </p>
                )}
            </div>

            <div className="overflow-x-auto rounded border border-gray-100 dark:border-gray-700">
                <table className="min-w-full text-left text-[11px]">
                    <thead className="bg-gray-50 text-[10px] uppercase text-gray-500 dark:bg-gray-900/40">
                        <tr>
                            <th className="px-2 py-1 font-medium">{t('global.medicine')}</th>
                            <th className="px-2 py-1 font-medium">{t('global.batch_number')}</th>
                            <th className="px-2 py-1 font-medium">{t('global.packs')}</th>
                            <th className="px-2 py-1 font-medium">{t('global.units')}</th>
                            <th className="px-2 py-1 font-medium">{t('global.total')}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {transfer.items.map((item) => (
                            <tr key={item.id} className="border-t border-gray-100 dark:border-gray-700">
                                <td className="px-2 py-1 font-medium">{item.medicine?.name}</td>
                                <td className="px-2 py-1 font-mono">{item.batch_number ?? t('global.fefo')}</td>
                                <td className="px-2 py-1">{item.packs}</td>
                                <td className="px-2 py-1">{item.units}</td>
                                <td className="px-2 py-1 font-semibold text-teal-700">{item.qty_units}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </InventoryShell>
    );
}
