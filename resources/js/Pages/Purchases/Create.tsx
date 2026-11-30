import { router, useForm, usePage } from '@inertiajs/react';
import { Button, Label, Modal, ModalBody, ModalFooter, ModalHeader, Spinner, TextInput } from 'flowbite-react';
import { FormEvent, useMemo, useState } from 'react';
import InventoryShell from '../../Components/Inventory/InventoryShell';
import { InventoryNavUrls } from '../../Components/Inventory/InventoryModuleNav';
import SearchableSelect from '../../Components/ui/SearchableSelect';
import { useTranslation } from '../../hooks/useTranslation';
import { SharedPageProps } from '../../types';

type MedicineOption = {
    id: number;
    name: string;
    label: string;
    unit_id: number | null;
    units_per_pack: number;
};

type SupplierOption = { id: number; name: string };
type LookupOption = { id: number; name?: string; type?: string; symbol?: string; ml?: number | null };

type Line = {
    medicine_id: string;
    expiry_date: string;
    packs: string;
    units: string;
    units_per_pack: string;
    unit_sale_price: string;
    pack_price: string;
};

const emptyLine = (): Line => ({
    medicine_id: '',
    expiry_date: '',
    packs: '1',
    units: '0',
    units_per_pack: '1',
    unit_sale_price: '0',
    pack_price: '0',
});

const unitPriceFromPack = (packPrice: number, perUnit: number): string => {
    const upp = Math.max(1, perUnit || 1);
    if (upp <= 1 || packPrice <= 0) {
        return packPrice > 0 ? String(packPrice) : '0';
    }
    return String(Math.round((packPrice / upp) * 100) / 100);
};

export default function CreatePurchase({
    formData,
    inventoryNav,
    urls,
}: {
    formData: {
        depots: Array<{ id: number; name: string }>;
        suppliers: SupplierOption[];
        medicines: MedicineOption[];
        types: LookupOption[];
        gramMls: LookupOption[];
        units: LookupOption[];
    };
    inventoryNav: InventoryNavUrls;
    urls: {
        store: string;
        index: string;
        back: string;
        quickSupplier: string;
        quickMedicine: string;
    };
}) {
    const { t } = useTranslation();
    const { csrfToken } = usePage<SharedPageProps>().props;
    const { data, setData, post, processing, errors } = useForm({
        depot_id: formData.depots[0] ? String(formData.depots[0].id) : '',
        supplier_id: '',
        supplier: '',
        purchase_date: new Date().toISOString().slice(0, 10),
        notes: '',
        items: [emptyLine()] as Line[],
    });

    const [suppliers, setSuppliers] = useState(formData.suppliers);
    const [medicines, setMedicines] = useState(formData.medicines);
    const [supplierModal, setSupplierModal] = useState(false);
    const [medicineModal, setMedicineModal] = useState(false);
    const [modalSaving, setModalSaving] = useState(false);
    const [modalError, setModalError] = useState('');
    const [supplierForm, setSupplierForm] = useState({ name: '', phone: '' });
    const [medicineForm, setMedicineForm] = useState({
        name: '',
        medicine_type_id: '',
        medicine_gram_ml_id: '',
        unit_id: '',
        units_per_pack: '1',
    });
    const [medicineTargetIndex, setMedicineTargetIndex] = useState(0);

    const medicineMap = useMemo(() => {
        const map = new Map<number, MedicineOption>();
        medicines.forEach((m) => map.set(m.id, m));
        return map;
    }, [medicines]);

    const totalUnits = (line: Line) => {
        const upp = Math.max(1, Number(line.units_per_pack) || 1);
        return Math.max(0, Number(line.packs) || 0) * upp + Math.max(0, Number(line.units) || 0);
    };

    const updateLine = (index: number, patch: Partial<Line>) => {
        setData(
            'items',
            data.items.map((line, i) => (i === index ? { ...line, ...patch } : line)),
        );
    };

    const onMedicineChange = (index: number, medicineId: string) => {
        const medicine = medicineMap.get(Number(medicineId));
        const line = data.items[index];
        const upp = Math.max(1, medicine?.units_per_pack ?? 1);
        const packPrice = Number(line.pack_price) || 0;
        updateLine(index, {
            medicine_id: medicineId,
            units_per_pack: String(upp),
            unit_sale_price:
                packPrice > 0 ? unitPriceFromPack(packPrice, upp) : line.unit_sale_price,
        });
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post(urls.store);
    };

    const jsonPost = async (url: string, body: Record<string, unknown>) => {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(body),
        });

        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            const message =
                payload?.message ||
                Object.values(payload?.errors ?? {})
                    .flat()
                    .join(' ') ||
                t('global.error');
            throw new Error(String(message));
        }

        return payload;
    };

    const saveSupplier = async (e: FormEvent) => {
        e.preventDefault();
        setModalSaving(true);
        setModalError('');
        try {
            const payload = await jsonPost(urls.quickSupplier, supplierForm);
            const created = payload.supplier as SupplierOption;
            setSuppliers((prev) => [...prev, created].sort((a, b) => a.name.localeCompare(b.name)));
            setData({
                ...data,
                supplier_id: String(created.id),
                supplier: created.name,
            });
            setSupplierForm({ name: '', phone: '' });
            setSupplierModal(false);
        } catch (err) {
            setModalError(err instanceof Error ? err.message : t('global.error'));
        } finally {
            setModalSaving(false);
        }
    };

    const saveMedicine = async (e: FormEvent) => {
        e.preventDefault();
        setModalSaving(true);
        setModalError('');
        try {
            const payload = await jsonPost(urls.quickMedicine, {
                name: medicineForm.name,
                medicine_type_id: medicineForm.medicine_type_id || null,
                medicine_gram_ml_id: medicineForm.medicine_gram_ml_id || null,
                unit_id: medicineForm.unit_id || null,
                units_per_pack: Number(medicineForm.units_per_pack) || 1,
            });
            const created = payload.medicine as MedicineOption;
            const upp = Math.max(1, created.units_per_pack ?? 1);
            setMedicines((prev) => [...prev, created].sort((a, b) => a.label.localeCompare(b.label)));
            setData({
                ...data,
                items: data.items.map((line, i) => {
                    if (i !== medicineTargetIndex) return line;
                    const packPrice = Number(line.pack_price) || 0;
                    return {
                        ...line,
                        medicine_id: String(created.id),
                        units_per_pack: String(upp),
                        unit_sale_price:
                            packPrice > 0 ? unitPriceFromPack(packPrice, upp) : line.unit_sale_price,
                    };
                }),
            });
            setMedicineForm({
                name: '',
                medicine_type_id: '',
                medicine_gram_ml_id: '',
                unit_id: '',
                units_per_pack: '1',
            });
            setMedicineModal(false);
        } catch (err) {
            setModalError(err instanceof Error ? err.message : t('global.error'));
        } finally {
            setModalSaving(false);
        }
    };

    return (
        <InventoryShell
            title={t('global.new_purchase')}
            active="purchases"
            urls={inventoryNav}
            action={
                <button
                    type="button"
                    onClick={() => router.visit(urls.index)}
                    className="inline-flex items-center gap-1 rounded-md border border-gray-200 px-2 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200"
                >
                    <i className="bx bx-arrow-back" />
                    {t('global.back')}
                </button>
            }
        >
            <form onSubmit={submit} className="space-y-1">
                <div className="grid grid-cols-2 gap-1 lg:grid-cols-4">
                    <div>
                        <Label className="mb-0 block text-[10px] font-medium leading-none text-gray-500">
                            {t('global.depot.name')} *
                        </Label>
                        <SearchableSelect
                            compact
                            value={data.depot_id}
                            onChange={(v) => setData('depot_id', v)}
                            options={formData.depots.map((d) => ({ value: String(d.id), label: d.name }))}
                        />
                        {errors.depot_id && <p className="text-[10px] text-red-600">{errors.depot_id}</p>}
                    </div>

                    <div>
                        <Label className="mb-0 block text-[10px] font-medium leading-none text-gray-500">
                            {t('global.supplier')}
                        </Label>
                        <div className="flex gap-0.5">
                            <div className="min-w-0 flex-1">
                                <SearchableSelect
                                    compact
                                    value={data.supplier_id}
                                    onChange={(v) => {
                                        const s = suppliers.find((x) => String(x.id) === v);
                                        setData({
                                            ...data,
                                            supplier_id: v,
                                            supplier: s?.name ?? '',
                                        });
                                    }}
                                    options={[
                                        { value: '', label: t('global.select_supplier') },
                                        ...suppliers.map((s) => ({ value: String(s.id), label: s.name })),
                                    ]}
                                />
                            </div>
                            <button
                                type="button"
                                title={t('global.add_supplier')}
                                onClick={() => {
                                    setModalError('');
                                    setSupplierModal(true);
                                }}
                                className="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded border border-teal-200 bg-teal-50 text-teal-700 hover:bg-teal-100 dark:border-teal-800 dark:bg-teal-900/30 dark:text-teal-300"
                            >
                                <i className="bx bx-plus text-base" />
                            </button>
                        </div>
                    </div>

                    <div>
                        <Label className="mb-0 block text-[10px] font-medium leading-none text-gray-500">
                            {t('global.date')} *
                        </Label>
                        <TextInput
                            sizing="sm"
                            type="date"
                            className="!py-1 !text-xs"
                            value={data.purchase_date}
                            onChange={(e) => setData('purchase_date', e.target.value)}
                        />
                    </div>

                    <div>
                        <Label className="mb-0 block text-[10px] font-medium leading-none text-gray-500">
                            {t('global.notes')}
                        </Label>
                        <TextInput
                            sizing="sm"
                            className="!py-1 !text-xs"
                            value={data.notes}
                            onChange={(e) => setData('notes', e.target.value)}
                        />
                    </div>
                </div>

                <div className="overflow-x-auto rounded border border-gray-100 dark:border-gray-700">
                    <table className="min-w-full text-left text-[11px]">
                        <thead className="bg-gray-50 text-[10px] uppercase tracking-wide text-gray-500 dark:bg-gray-900/40 dark:text-gray-400">
                            <tr>
                                <th className="px-1 py-1 font-medium">{t('global.medicine')}</th>
                                <th className="w-16 px-1 py-1 font-medium">{t('global.quantity')}</th>
                                <th className="w-14 px-1 py-1 font-medium" title={t('global.units_per_pack')}>
                                    {t('global.units_per_pack')}
                                </th>
                                <th className="w-20 px-1 py-1 font-medium">{t('global.pack_price')}</th>
                                <th className="w-20 px-1 py-1 font-medium">{t('global.unit_sale')}</th>
                                <th className="px-1 py-1 font-medium">{t('global.expiry_date')}</th>
                                <th className="w-12 px-1 py-1 font-medium">{t('global.total')}</th>
                                <th className="w-7 px-1 py-1" />
                            </tr>
                        </thead>
                        <tbody>
                            {data.items.map((line, index) => {
                                const upp = Math.max(1, Number(line.units_per_pack) || 1);

                                return (
                                    <tr key={index} className="border-t border-gray-100 dark:border-gray-700">
                                        <td className="min-w-[180px] px-1 py-0.5">
                                            <div className="flex gap-0.5">
                                                <div className="min-w-0 flex-1">
                                                    <SearchableSelect
                                                        compact
                                                        value={line.medicine_id}
                                                        onChange={(v) => onMedicineChange(index, v)}
                                                        options={medicines.map((m) => ({
                                                            value: String(m.id),
                                                            label: m.label || m.name,
                                                        }))}
                                                    />
                                                </div>
                                                <button
                                                    type="button"
                                                    title={t('global.add_medicine')}
                                                    onClick={() => {
                                                        setMedicineTargetIndex(index);
                                                        setModalError('');
                                                        setMedicineModal(true);
                                                    }}
                                                    className="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded border border-teal-200 bg-teal-50 text-teal-700 hover:bg-teal-100 dark:border-teal-800 dark:bg-teal-900/30 dark:text-teal-300"
                                                >
                                                    <i className="bx bx-plus text-base" />
                                                </button>
                                            </div>
                                            {(errors as any)[`items.${index}.medicine_id`] && (
                                                <p className="text-[10px] text-red-600">
                                                    {(errors as any)[`items.${index}.medicine_id`]}
                                                </p>
                                            )}
                                        </td>
                                        <td className="px-1 py-0.5">
                                            <TextInput
                                                sizing="sm"
                                                type="number"
                                                min={0}
                                                className="!py-1 !text-xs"
                                                value={line.packs}
                                                onChange={(e) =>
                                                    updateLine(index, { packs: e.target.value, units: '0' })
                                                }
                                            />
                                        </td>
                                        <td className="px-1 py-0.5">
                                            <TextInput
                                                sizing="sm"
                                                type="number"
                                                min={1}
                                                className="!py-1 !text-xs"
                                                value={line.units_per_pack}
                                                onChange={(e) => {
                                                    const nextUpp = Math.max(1, Number(e.target.value) || 1);
                                                    const packPrice = Number(line.pack_price) || 0;
                                                    updateLine(index, {
                                                        units_per_pack: e.target.value,
                                                        unit_sale_price:
                                                            packPrice > 0
                                                                ? unitPriceFromPack(packPrice, nextUpp)
                                                                : line.unit_sale_price,
                                                    });
                                                }}
                                            />
                                        </td>
                                        <td className="px-1 py-0.5">
                                            <TextInput
                                                sizing="sm"
                                                type="number"
                                                min={0}
                                                step="0.01"
                                                className="!py-1 !text-xs"
                                                value={line.pack_price}
                                                onChange={(e) => {
                                                    const packPrice = Number(e.target.value) || 0;
                                                    updateLine(index, {
                                                        pack_price: e.target.value,
                                                        unit_sale_price: unitPriceFromPack(packPrice, upp),
                                                    });
                                                }}
                                            />
                                        </td>
                                        <td className="px-1 py-0.5">
                                            <TextInput
                                                sizing="sm"
                                                type="number"
                                                min={0}
                                                step="0.01"
                                                className="!py-1 !text-xs"
                                                value={line.unit_sale_price}
                                                onChange={(e) =>
                                                    updateLine(index, { unit_sale_price: e.target.value })
                                                }
                                            />
                                        </td>
                                        <td className="px-1 py-0.5">
                                            <TextInput
                                                sizing="sm"
                                                type="date"
                                                className="!py-1 !text-xs"
                                                value={line.expiry_date}
                                                onChange={(e) => updateLine(index, { expiry_date: e.target.value })}
                                            />
                                        </td>
                                        <td className="px-1 py-0.5 text-xs font-semibold text-teal-700">
                                            {totalUnits(line)}
                                        </td>
                                        <td className="px-1 py-0.5">
                                            <button
                                                type="button"
                                                className="inline-flex h-6 w-6 items-center justify-center rounded text-red-600 hover:bg-red-50 disabled:opacity-40 dark:hover:bg-red-900/20"
                                                disabled={data.items.length <= 1}
                                                onClick={() =>
                                                    setData(
                                                        'items',
                                                        data.items.filter((_, i) => i !== index),
                                                    )
                                                }
                                                title={t('global.remove')}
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

                <div className="flex flex-wrap items-center gap-1">
                    <Button
                        type="button"
                        size="xs"
                        color="light"
                        onClick={() => setData('items', [...data.items, emptyLine()])}
                    >
                        <i className="bx bx-plus me-1" />
                        {t('global.line')}
                    </Button>
                    <Button type="submit" size="xs" color="success" disabled={processing}>
                        {processing ? <Spinner size="sm" className="me-1" /> : <i className="bx bx-save me-1" />}
                        {t('global.save_draft')}
                    </Button>
                    <span className="text-[10px] text-gray-400">
                        <i className="bx bx-info-circle me-0.5" />
                        {t('global.purchase_draft_hint')}
                    </span>
                </div>
            </form>

            <Modal
                show={supplierModal}
                size="md"
                onClose={() => {
                    if (!modalSaving) setSupplierModal(false);
                }}
            >
                <form onSubmit={saveSupplier}>
                    <ModalHeader>{t('global.add_supplier')}</ModalHeader>
                    <ModalBody className="space-y-1.5 py-2">
                        {modalError && <p className="text-xs text-red-600">{modalError}</p>}
                        <div>
                            <Label className="mb-0 text-[10px]">{t('global.name')} *</Label>
                            <TextInput
                                sizing="sm"
                                className="!py-1 !text-xs"
                                value={supplierForm.name}
                                onChange={(e) => setSupplierForm((s) => ({ ...s, name: e.target.value }))}
                                required
                            />
                        </div>
                        <div>
                            <Label className="mb-0 text-[10px]">{t('global.phone')}</Label>
                            <TextInput
                                sizing="sm"
                                className="!py-1 !text-xs"
                                value={supplierForm.phone}
                                onChange={(e) => setSupplierForm((s) => ({ ...s, phone: e.target.value }))}
                            />
                        </div>
                    </ModalBody>
                    <ModalFooter>
                        <Button type="button" color="light" size="xs" disabled={modalSaving} onClick={() => setSupplierModal(false)}>
                            {t('global.cancel')}
                        </Button>
                        <Button type="submit" color="success" size="xs" disabled={modalSaving}>
                            {modalSaving ? <Spinner size="sm" className="me-1" /> : <i className="bx bx-save me-1" />}
                            {t('global.save')}
                        </Button>
                    </ModalFooter>
                </form>
            </Modal>

            <Modal
                show={medicineModal}
                size="lg"
                onClose={() => {
                    if (!modalSaving) setMedicineModal(false);
                }}
            >
                <form onSubmit={saveMedicine}>
                    <ModalHeader>{t('global.add_medicine')}</ModalHeader>
                    <ModalBody className="space-y-1.5 py-2">
                        {modalError && <p className="text-xs text-red-600">{modalError}</p>}
                        <div>
                            <Label className="mb-0 text-[10px]">{t('global.name')} *</Label>
                            <TextInput
                                sizing="sm"
                                className="!py-1 !text-xs"
                                value={medicineForm.name}
                                onChange={(e) => setMedicineForm((s) => ({ ...s, name: e.target.value }))}
                                required
                            />
                        </div>
                        <div className="grid gap-1.5 sm:grid-cols-2">
                            <div>
                                <Label className="mb-0 text-[10px]">{t('global.medicine_gram_ml')}</Label>
                                <SearchableSelect
                                    compact
                                    value={medicineForm.medicine_gram_ml_id}
                                    onChange={(v) => setMedicineForm((s) => ({ ...s, medicine_gram_ml_id: v }))}
                                    options={[
                                        { value: '', label: t('global.select_gram_ml') },
                                        ...formData.gramMls.map((item) => ({
                                            value: String(item.id),
                                            label: item.name ?? String(item.id),
                                        })),
                                    ]}
                                />
                            </div>
                            <div>
                                <Label className="mb-0 text-[10px]">{t('global.medicine_type')}</Label>
                                <SearchableSelect
                                    compact
                                    value={medicineForm.medicine_type_id}
                                    onChange={(v) => setMedicineForm((s) => ({ ...s, medicine_type_id: v }))}
                                    options={[
                                        { value: '', label: t('global.select_type') },
                                        ...formData.types.map((item) => ({
                                            value: String(item.id),
                                            label: item.type ?? item.name ?? String(item.id),
                                        })),
                                    ]}
                                />
                            </div>
                            <div>
                                <Label className="mb-0 text-[10px]">{t('global.unit')}</Label>
                                <SearchableSelect
                                    compact
                                    value={medicineForm.unit_id}
                                    onChange={(v) => setMedicineForm((s) => ({ ...s, unit_id: v }))}
                                    options={[
                                        { value: '', label: t('global.select_unit') },
                                        ...formData.units.map((item) => ({
                                            value: String(item.id),
                                            label: item.symbol
                                                ? `${item.name} (${item.symbol})`
                                                : (item.name ?? String(item.id)),
                                        })),
                                    ]}
                                />
                            </div>
                            <div>
                                <Label className="mb-0 text-[10px]">{t('global.units_per_pack')}</Label>
                                <TextInput
                                    sizing="sm"
                                    type="number"
                                    min={1}
                                    className="!py-1 !text-xs"
                                    value={medicineForm.units_per_pack}
                                    onChange={(e) =>
                                        setMedicineForm((s) => ({ ...s, units_per_pack: e.target.value }))
                                    }
                                />
                            </div>
                        </div>
                    </ModalBody>
                    <ModalFooter>
                        <Button type="button" color="light" size="xs" disabled={modalSaving} onClick={() => setMedicineModal(false)}>
                            {t('global.cancel')}
                        </Button>
                        <Button type="submit" color="success" size="xs" disabled={modalSaving}>
                            {modalSaving ? <Spinner size="sm" className="me-1" /> : <i className="bx bx-save me-1" />}
                            {t('global.save')}
                        </Button>
                    </ModalFooter>
                </form>
            </Modal>
        </InventoryShell>
    );
}
