import { router } from '@inertiajs/react';
import { Badge, Button } from 'flowbite-react';
import InventoryShell from '../../Components/Inventory/InventoryShell';
import { InventoryNavUrls } from '../../Components/Inventory/InventoryModuleNav';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../../Components/ui/Table';
import { useTranslation } from '../../hooks/useTranslation';
import { inventoryStatusLabel } from '../../utils/inventoryLabels';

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
        items: Array<{
            id: number;
            batch_number: string;
            expiry_date: string | null;
            packs: number;
            units: number;
            qty_units: number;
            units_per_pack: number;
            unit_sale_price: number;
            pack_price: number;
            medicine?: { id: number; name: string; label?: string } | null;
        }>;
    };
    inventoryNav: InventoryNavUrls;
    urls: { index: string; receive: string; cancel: string };
}) {
    const { t } = useTranslation();
    const isDraft = purchase.status === 'draft';

    return (
        <InventoryShell
            title={purchase.purchase_number}
            active="purchases"
            urls={inventoryNav}
            action={
                <div className="flex flex-wrap items-center gap-1.5">
                    <Badge color={purchase.status === 'received' ? 'success' : 'warning'} size="xs">
                        {inventoryStatusLabel(t, purchase.status)}
                    </Badge>
                    {isDraft && (
                        <>
                            <Button
                                size="xs"
                                color="success"
                                onClick={() => {
                                    if (confirm(t('global.finalize_purchase_confirm'))) router.post(urls.receive);
                                }}
                            >
                                <i className="bx bx-check-circle me-1" />
                                {t('global.finalize')}
                            </Button>
                            <Button size="xs" color="failure" outline onClick={() => router.post(urls.cancel)}>
                                <i className="bx bx-x me-1" />
                                {t('global.cancel')}
                            </Button>
                        </>
                    )}
                    <button
                        type="button"
                        onClick={() => router.visit(urls.index)}
                        className="inline-flex items-center gap-1 rounded-md border border-gray-200 px-2 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200"
                    >
                        <i className="bx bx-arrow-back" />
                        {t('global.back')}
                    </button>
                </div>
            }
        >
            <div className="mb-1 grid gap-0.5 text-[11px] text-gray-600 dark:text-gray-300 sm:grid-cols-3">
                <div>
                    <i className="bx bx-store me-1 text-teal-600" />
                    {purchase.depot?.name ?? '—'}
                </div>
                <div>
                    <i className="bx bx-buildings me-1 text-teal-600" />
                    {purchase.supplier ?? '—'}
                </div>
                <div>
                    <i className="bx bx-calendar me-1 text-teal-600" />
                    {String(purchase.purchase_date).slice(0, 10)}
                </div>
            </div>

            <Table>
                <TableHead>
                    <TableRow>
                        <TableHeader>{t('global.medicine')}</TableHeader>
                        <TableHeader>{t('global.batch_number')}</TableHeader>
                        <TableHeader>{t('global.expiry_date')}</TableHeader>
                        <TableHeader>{t('global.packs')}</TableHeader>
                        <TableHeader>{t('global.units')}</TableHeader>
                        <TableHeader>U/P</TableHeader>
                        <TableHeader>{t('global.total')}</TableHeader>
                        <TableHeader>{t('global.unit_sale')}</TableHeader>
                        <TableHeader>{t('global.pack_price')}</TableHeader>
                    </TableRow>
                </TableHead>
                <TableBody>
                    {purchase.items.map((item) => (
                        <TableRow key={item.id}>
                            <TableCell className="py-1 text-sm">
                                {item.medicine?.label || item.medicine?.name}
                            </TableCell>
                            <TableCell className="py-1 font-mono text-sm">{item.batch_number}</TableCell>
                            <TableCell className="py-1 text-sm">
                                {item.expiry_date ? String(item.expiry_date).slice(0, 10) : '—'}
                            </TableCell>
                            <TableCell className="py-1 text-sm">{item.packs}</TableCell>
                            <TableCell className="py-1 text-sm">{item.units}</TableCell>
                            <TableCell className="py-1 text-sm">{item.units_per_pack}</TableCell>
                            <TableCell className="py-1 text-sm font-semibold">{item.qty_units}</TableCell>
                            <TableCell className="py-1 text-sm">{item.unit_sale_price}</TableCell>
                            <TableCell className="py-1 text-sm">
                                {item.units_per_pack > 1 ? item.pack_price : '—'}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </InventoryShell>
    );
}
