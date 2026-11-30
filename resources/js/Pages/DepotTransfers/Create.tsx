import { router, useForm, usePage } from '@inertiajs/react';
import { Button, Label, TextInput } from 'flowbite-react';
import { FormEvent, useCallback, useEffect, useMemo, useState } from 'react';
import InventoryShell from '../../Components/Inventory/InventoryShell';
import { InventoryNavUrls } from '../../Components/Inventory/InventoryModuleNav';
import SearchableSelect from '../../Components/ui/SearchableSelect';
import { useTranslation } from '../../hooks/useTranslation';
import { SharedPageProps } from '../../types';

type MedicineOption = { id: number; name: string; units_per_pack: number; total_qty?: number };

type BatchOption = {
    batch_number: string;
    qty_on_hand: number;
    expiry_date: string | null;
    units_per_pack: number;
};

type Line = {
    medicine_id: string;
    batch_number: string;
    packs: string;
    units: string;
    units_per_pack: string;
};

const emptyLine = (): Line => ({
    medicine_id: '',
    batch_number: '',
    packs: '1',
    units: '0',
    units_per_pack: '1',
});

export default function CreateDepotTransfer({
    formData,
    defaults,
    inventoryNav,
    urls,
}: {
    formData: {
        depots: Array<{ id: number; name: string }>;
        pharmacies: Array<{ id: number; name: string }>;
        medicines: MedicineOption[];
    };
    defaults: { source_depot_id?: string | number | null; pharmacy_id?: string | number | null };
    inventoryNav: InventoryNavUrls;
    urls: {
        store: string;
        index: string;
        back: string;
        availableStock?: string;
        stockMedicines?: string;
    };
}) {
    const { t } = useTranslation();
    const { csrfToken } = usePage<SharedPageProps>().props;
    const { data, setData, post, processing, errors } = useForm({
        source_depot_id: String(defaults.source_depot_id ?? ''),
        pharmacy_id: String(defaults.pharmacy_id ?? ''),
        destination_depot_id: '',
        notes: '',
        items: [emptyLine()] as Line[],
    });

    const [medicines, setMedicines] = useState<MedicineOption[]>(formData.medicines ?? []);
    const [batchesByLine, setBatchesByLine] = useState<Record<number, BatchOption[]>>({});
    const [loadingMeds, setLoadingMeds] = useState(false);
    const [lineErrors, setLineErrors] = useState<Record<number, string>>({});

    const medicineMap = useMemo(() => {
        const map = new Map<number, MedicineOption>();
        medicines.forEach((m) => map.set(m.id, m));
        return map;
    }, [medicines]);

    const totalUnits = (line: Line) => {
        const upp = Math.max(1, Number(line.units_per_pack) || 1);
        return Math.max(0, Number(line.packs) || 0) * upp + Math.max(0, Number(line.units) || 0);
    };

    const batchAvailable = (index: number, batchNumber: string) => {
        const batch = (batchesByLine[index] ?? []).find((b) => b.batch_number === batchNumber);
        return batch?.qty_on_hand ?? 0;
    };

    const updateLine = (index: number, patch: Partial<Line>) => {
        setData(
            'items',
            data.items.map((line, i) => (i === index ? { ...line, ...patch } : line)),
        );
    };

    const clampLineQty = (index: number, line: Line, available: number) => {
        if (available < 1) {
            return { ...line, packs: '0', units: '0' };
        }
        const upp = Math.max(1, Number(line.units_per_pack) || 1);
        let qty = Math.max(0, Number(line.packs) || 0) * upp + Math.max(0, Number(line.units) || 0);
        if (qty > available) {
            qty = available;
            return {
                ...line,
                packs: String(Math.floor(qty / upp)),
                units: String(qty % upp),
            };
        }
        return line;
    };

    const loadMedicines = useCallback(
        async (depotId: string) => {
            if (!depotId || !urls.stockMedicines) {
                setMedicines([]);
                return;
            }
            setLoadingMeds(true);
            try {
                const response = await fetch(
                    `${urls.stockMedicines}?location_type=depot&location_id=${encodeURIComponent(depotId)}`,
                    {
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    },
                );
                const payload = await response.json();
                setMedicines(Array.isArray(payload.medicines) ? payload.medicines : []);
            } catch {
                setMedicines([]);
            } finally {
                setLoadingMeds(false);
            }
        },
        [csrfToken, urls.stockMedicines],
    );

    const loadBatches = useCallback(
        async (index: number, depotId: string, medicineId: string) => {
            if (!depotId || !medicineId || !urls.availableStock) {
                setBatchesByLine((prev) => ({ ...prev, [index]: [] }));
                return;
            }
            try {
                const qs = new URLSearchParams({
                    location_type: 'depot',
                    location_id: depotId,
                    medicine_id: medicineId,
                });
                const response = await fetch(`${urls.availableStock}?${qs.toString()}`, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });
                const payload = await response.json();
                const batches: BatchOption[] = Array.isArray(payload.batches) ? payload.batches : [];
                setBatchesByLine((prev) => ({ ...prev, [index]: batches }));
            } catch {
                setBatchesByLine((prev) => ({ ...prev, [index]: [] }));
            }
        },
        [csrfToken, urls.availableStock],
    );

    useEffect(() => {
        if (data.source_depot_id) {
            void loadMedicines(data.source_depot_id);
        } else {
            setMedicines([]);
        }
    }, [data.source_depot_id, loadMedicines]);

    const onDepotChange = (depotId: string) => {
        setData({
            ...data,
            source_depot_id: depotId,
            items: [emptyLine()],
        });
        setBatchesByLine({});
        setLineErrors({});
    };

    const onMedicineChange = (index: number, medicineId: string) => {
        const medicine = medicineMap.get(Number(medicineId));
        const next = {
            medicine_id: medicineId,
            batch_number: '',
            packs: '1',
            units: '0',
            units_per_pack: String(medicine?.units_per_pack ?? 1),
        };
        updateLine(index, next);
        setLineErrors((prev) => ({ ...prev, [index]: '' }));
        void loadBatches(index, data.source_depot_id, medicineId);
    };

    const onBatchChange = (index: number, batchNumber: string) => {
        const batches = batchesByLine[index] ?? [];
        const batch = batches.find((b) => b.batch_number === batchNumber);
        const available = batch?.qty_on_hand ?? 0;
        const upp = batch?.units_per_pack || Number(data.items[index].units_per_pack) || 1;
        const next = clampLineQty(index, {
            ...data.items[index],
            batch_number: batchNumber,
            units_per_pack: String(upp),
        }, available);
        updateLine(index, next);
        setLineErrors((prev) => ({
            ...prev,
            [index]: available < 1 ? t('global.no_data_found') : '',
        }));
    };

    const onQtyChange = (index: number, field: 'packs' | 'units', value: string) => {
        const line = { ...data.items[index], [field]: value };
        const available = batchAvailable(index, line.batch_number);
        if (!line.batch_number) {
            updateLine(index, line);
            return;
        }
        const clamped = clampLineQty(index, line, available);
        const qty = totalUnits(clamped);
        updateLine(index, clamped);
        setLineErrors((prev) => ({
            ...prev,
            [index]:
                qty > available
                    ? `${t('global.quantity')}: ${qty} > ${available}`
                    : qty < 1
                      ? t('global.quantity')
                      : '',
        }));
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const nextErrors: Record<number, string> = {};
        data.items.forEach((line, index) => {
            if (!line.medicine_id) {
                nextErrors[index] = t('global.medicine');
                return;
            }
            if (!line.batch_number) {
                nextErrors[index] = t('global.batch_number');
                return;
            }
            const available = batchAvailable(index, line.batch_number);
            const qty = totalUnits(line);
            if (qty < 1) {
                nextErrors[index] = t('global.quantity');
            } else if (qty > available) {
                nextErrors[index] = `${t('global.quantity')}: ${qty} > ${available}`;
            }
        });
        setLineErrors(nextErrors);
        if (Object.values(nextErrors).some(Boolean)) {
            return;
        }
        post(urls.store);
    };

    return (
        <InventoryShell title={t('global.new_transfer')} active="transfers" urls={inventoryNav}>
            <form onSubmit={submit} className="space-y-2">
                <div className="grid gap-1.5 md:grid-cols-2">
                    <div>
                        <Label className="mb-0 text-[10px] font-medium text-gray-500">
                            {t('global.from_depot')} *
                        </Label>
                        <SearchableSelect
                            compact
                            value={data.source_depot_id}
                            onChange={onDepotChange}
                            options={formData.depots.map((d) => ({ value: String(d.id), label: d.name }))}
                        />
                        {errors.source_depot_id && (
                            <p className="text-[10px] text-red-600">{errors.source_depot_id}</p>
                        )}
                    </div>
                    <div>
                        <Label className="mb-0 text-[10px] font-medium text-gray-500">
                            {t('global.to_pharmacy')} *
                        </Label>
                        <SearchableSelect
                            compact
                            value={data.pharmacy_id}
                            onChange={(v) => {
                                setData({
                                    ...data,
                                    pharmacy_id: v,
                                    destination_depot_id: '',
                                });
                            }}
                            options={formData.pharmacies.map((p) => ({
                                value: String(p.id),
                                label: p.name,
                            }))}
                        />
                        {errors.pharmacy_id && (
                            <p className="text-[10px] text-red-600">{errors.pharmacy_id}</p>
                        )}
                    </div>
                </div>

                {!data.source_depot_id && (
                    <p className="text-[11px] text-amber-700">{t('global.from_depot')}</p>
                )}
                {data.source_depot_id && !loadingMeds && medicines.length === 0 && (
                    <p className="text-[11px] text-gray-500">{t('global.no_data_found')}</p>
                )}

                <div className="overflow-x-auto rounded border border-gray-100 dark:border-gray-700">
                    <table className="min-w-full text-left text-[11px]">
                        <thead className="bg-gray-50 text-[10px] uppercase text-gray-500 dark:bg-gray-900/40">
                            <tr>
                                <th className="px-1.5 py-1 font-medium">{t('global.medicine')}</th>
                                <th className="px-1.5 py-1 font-medium">{t('global.batch_number')}</th>
                                <th className="w-16 px-1.5 py-1 font-medium">{t('global.packs')}</th>
                                <th className="w-16 px-1.5 py-1 font-medium">{t('global.units')}</th>
                                <th className="w-14 px-1.5 py-1 font-medium">{t('global.total')}</th>
                                <th className="w-16 px-1.5 py-1 font-medium">{t('global.quantity')}</th>
                                <th className="w-8 px-1.5 py-1" />
                            </tr>
                        </thead>
                        <tbody>
                            {data.items.map((line, index) => {
                                const available = batchAvailable(index, line.batch_number);
                                const batches = batchesByLine[index] ?? [];

                                return (
                                    <tr key={index} className="border-t border-gray-100 dark:border-gray-700">
                                        <td className="min-w-[180px] px-1.5 py-0.5">
                                            <SearchableSelect
                                                compact
                                                value={line.medicine_id}
                                                onChange={(v) => onMedicineChange(index, v)}
                                                options={medicines.map((m) => ({
                                                    value: String(m.id),
                                                    label: `${m.name}${m.total_qty != null ? ` (${m.total_qty})` : ''}`,
                                                }))}
                                                disabled={!data.source_depot_id || loadingMeds}
                                            />
                                        </td>
                                        <td className="min-w-[160px] px-1.5 py-0.5">
                                            <SearchableSelect
                                                compact
                                                value={line.batch_number}
                                                onChange={(v) => onBatchChange(index, v)}
                                                options={batches.map((b) => ({
                                                    value: b.batch_number,
                                                    label: `${b.batch_number} · ${b.qty_on_hand}${b.expiry_date ? ` · ${b.expiry_date}` : ''}`,
                                                }))}
                                                disabled={!line.medicine_id || batches.length === 0}
                                            />
                                        </td>
                                        <td className="px-1.5 py-0.5">
                                            <TextInput
                                                sizing="sm"
                                                className="!py-1 !text-xs"
                                                type="number"
                                                min={0}
                                                value={line.packs}
                                                disabled={!line.batch_number}
                                                onChange={(e) => onQtyChange(index, 'packs', e.target.value)}
                                            />
                                        </td>
                                        <td className="px-1.5 py-0.5">
                                            <TextInput
                                                sizing="sm"
                                                className="!py-1 !text-xs"
                                                type="number"
                                                min={0}
                                                value={line.units}
                                                disabled={!line.batch_number}
                                                onChange={(e) => onQtyChange(index, 'units', e.target.value)}
                                            />
                                        </td>
                                        <td className="px-1.5 py-0.5 font-semibold text-teal-700">
                                            {totalUnits(line)}
                                        </td>
                                        <td className="px-1.5 py-0.5 text-gray-500">
                                            {line.batch_number ? available : '—'}
                                        </td>
                                        <td className="px-1.5 py-0.5">
                                            <button
                                                type="button"
                                                className="inline-flex h-6 w-6 items-center justify-center rounded text-red-600 hover:bg-red-50 disabled:opacity-40"
                                                disabled={data.items.length <= 1}
                                                onClick={() => {
                                                    setData(
                                                        'items',
                                                        data.items.filter((_, i) => i !== index),
                                                    );
                                                    setBatchesByLine((prev) => {
                                                        const next: Record<number, BatchOption[]> = {};
                                                        Object.entries(prev).forEach(([key, value]) => {
                                                            const i = Number(key);
                                                            if (i < index) next[i] = value;
                                                            if (i > index) next[i - 1] = value;
                                                        });
                                                        return next;
                                                    });
                                                }}
                                            >
                                                <i className="bx bx-trash text-sm" />
                                            </button>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>

                {data.items.map((_, index) =>
                    lineErrors[index] || (errors as any)[`items.${index}.batch_number`] || (errors as any)[`items.${index}.packs`] ? (
                        <p key={`err-${index}`} className="text-[10px] text-red-600">
                            #{index + 1}:{' '}
                            {lineErrors[index] ||
                                (errors as any)[`items.${index}.batch_number`] ||
                                (errors as any)[`items.${index}.packs`]}
                        </p>
                    ) : null,
                )}

                <div className="flex flex-wrap gap-1">
                    <Button
                        type="button"
                        size="xs"
                        color="light"
                        disabled={!data.source_depot_id || medicines.length === 0}
                        onClick={() => setData('items', [...data.items, emptyLine()])}
                    >
                        <i className="bx bx-plus me-1" />
                        {t('global.add_line')}
                    </Button>
                    <Button type="submit" size="xs" color="success" disabled={processing || !data.source_depot_id}>
                        {t('global.save_transfer')}
                    </Button>
                    <Button type="button" size="xs" color="light" onClick={() => router.visit(urls.index)}>
                        {t('global.cancel')}
                    </Button>
                </div>
            </form>
        </InventoryShell>
    );
}
