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
    batch_number: string;
    expiry_date: string;
    packs: string;
    units: string;
    units_per_pack: string;
    purchase_price: string;
    company_price: string;
    discount_percent: string;
    unit_sale_price: string;
    pack_price: string;
};

const emptyLine = (): Line => ({
    medicine_id: '',
    batch_number: '',
    expiry_date: '',
    packs: '1',
    units: '0',
    units_per_pack: '1',
    purchase_price: '0',
    company_price: '0',
    discount_percent: '0',
    unit_sale_price: '0',
    pack_price: '0',
});

const roundMoney = (value: number): number => Math.round(value * 100) / 100;

const num = (value: string | number | null | undefined): number => {
    const n = Number(value);
    return Number.isFinite(n) ? n : 0;
};

/** Company price is per unit; sale unit = company after discount %, pack = unit × UPP. */
const saleFromCompany = (companyPrice: number, discountPercent: number, unitsPerPack: number) => {
    const discount = Math.min(100, Math.max(0, discountPercent || 0));
    const upp = Math.max(1, unitsPerPack || 1);
    const saleUnit = roundMoney(Math.max(0, companyPrice) * (1 - discount / 100));
    return {
        unit_sale_price: String(saleUnit),
        pack_price: String(roundMoney(saleUnit * upp)),
    };
};

const moneyInputClass =
    'w-full min-w-[4.5rem] rounded-md border border-gray-200 bg-white px-2 py-1.5 text-xs tabular-nums text-gray-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-gray-600 dark:bg-gray-900 dark:text-white';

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
    const { data, setData, post, processing, errors, clearErrors, transform } = useForm({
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
    const [formError, setFormError] = useState('');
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
        const upp = Math.max(1, num(line.units_per_pack) || 1);
        return Math.max(0, num(line.packs)) * upp + Math.max(0, num(line.units));
    };

    const totals = useMemo(() => {
        let lines = 0;
        let units = 0;
        let cost = 0;
        let sale = 0;
        data.items.forEach((line) => {
            const qty = totalUnits(line);
            if (!line.medicine_id && qty <= 0) {
                return;
            }
            lines += 1;
            units += qty;
            cost += qty * num(line.purchase_price);
            sale += qty * num(line.unit_sale_price);
        });
        return {
            lines,
            units,
            cost: roundMoney(cost),
            sale: roundMoney(sale),
        };
    }, [data.items]);

    const setItems = (items: Line[]) => setData('items', items);

    const updateLine = (index: number, patch: Partial<Line>) => {
        setItems(data.items.map((line, i) => (i === index ? { ...line, ...patch } : line)));
    };

    const onMedicineChange = (index: number, medicineId: string) => {
        const medicine = medicineMap.get(Number(medicineId));
        const line = data.items[index];
        const upp = Math.max(1, medicine?.units_per_pack ?? 1);
        const companyPrice = num(line.company_price);
        const discount = num(line.discount_percent);
        updateLine(index, {
            medicine_id: medicineId,
            units_per_pack: String(upp),
            ...(companyPrice > 0
                ? saleFromCompany(companyPrice, discount, upp)
                : {
                      pack_price: String(roundMoney(num(line.unit_sale_price) * upp)),
                  }),
        });
    };

    const applyCompanyPricing = (
        index: number,
        patch: Partial<Pick<Line, 'company_price' | 'discount_percent' | 'units_per_pack'>>,
    ) => {
        const line = data.items[index];
        const next = { ...line, ...patch };
        const upp = Math.max(1, num(next.units_per_pack) || 1);
        const companyPrice = num(next.company_price);
        const discount = num(next.discount_percent);
        updateLine(index, {
            ...patch,
            units_per_pack: String(upp),
            ...(companyPrice > 0
                ? saleFromCompany(companyPrice, discount, upp)
                : {
                      pack_price: String(roundMoney(num(next.unit_sale_price) * upp)),
                  }),
        });
    };

    const onUnitSaleChange = (index: number, value: string) => {
        const line = data.items[index];
        const upp = Math.max(1, num(line.units_per_pack) || 1);
        updateLine(index, {
            unit_sale_price: value,
            pack_price: String(roundMoney(num(value) * upp)),
        });
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        setFormError('');
        clearErrors();

        if (!data.depot_id) {
            setFormError(t('global.depot.name'));
            return;
        }

        const validItems = data.items.filter((line) => line.medicine_id && totalUnits(line) > 0);
        if (validItems.length === 0) {
            setFormError(t('global.purchase_items_required'));
            return;
        }

        const missingBatch = validItems.find((line) => !line.batch_number.trim());
        if (missingBatch) {
            setFormError(t('global.batch_number_required'));
            return;
        }

        setData('items', validItems);
        transform((current) => ({ ...current, items: validItems }));
        post(urls.store, {
            preserveScroll: true,
            onFinish: () => transform((current) => current),
        });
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
            setItems(
                data.items.map((line, i) => {
                    if (i !== medicineTargetIndex) return line;
                    const companyPrice = num(line.company_price);
                    const discount = num(line.discount_percent);
                    const priced =
                        companyPrice > 0
                            ? saleFromCompany(companyPrice, discount, upp)
                            : {
                                  pack_price: String(roundMoney(num(line.unit_sale_price) * upp)),
                              };
                    return {
                        ...line,
                        medicine_id: String(created.id),
                        units_per_pack: String(upp),
                        ...priced,
                    };
                }),
            );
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

    const fieldError = (key: string) => (errors as Record<string, string>)[key];

    return (
        <InventoryShell
            title={t('global.new_purchase')}
            active="purchases"
            urls={inventoryNav}
            action={
                <button
                    type="button"
                    onClick={() => router.visit(urls.index)}
                    className="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                >
                    <i className="bx bx-arrow-back" />
                    {t('global.back')}
                </button>
            }
        >
            <form onSubmit={submit} className="min-w-0 max-w-full space-y-3 overflow-x-hidden">
                {(formError || errors.items) && (
                    <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-300">
                        {formError || String(errors.items)}
                    </div>
                )}

                <section className="min-w-0 max-w-full rounded-xl border border-gray-200 bg-gradient-to-br from-white to-teal-50/40 p-3 shadow-sm dark:border-gray-700 dark:from-gray-800 dark:to-teal-950/20">
                    <div className="mb-2 flex min-w-0 items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                        <span className="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-teal-600 text-white">
                            <i className="bx bx-file" />
                        </span>
                        <span className="truncate">{t('global.purchase_details')}</span>
                    </div>
                    <div className="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div>
                            <Label className="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">
                                {t('global.depot.name')} *
                            </Label>
                            <SearchableSelect
                                value={data.depot_id}
                                onChange={(v) => setData('depot_id', v)}
                                options={formData.depots.map((d) => ({ value: String(d.id), label: d.name }))}
                            />
                            {fieldError('depot_id') && (
                                <p className="mt-1 text-xs text-red-600">{fieldError('depot_id')}</p>
                            )}
                        </div>

                        <div>
                            <Label className="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">
                                {t('global.supplier')}
                            </Label>
                            <div className="flex min-w-0 gap-1.5">
                                <div className="min-w-0 flex-1 overflow-hidden">
                                    <SearchableSelect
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
                                    className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-teal-200 bg-teal-50 text-teal-700 transition hover:bg-teal-100 dark:border-teal-800 dark:bg-teal-900/30 dark:text-teal-300"
                                >
                                    <i className="bx bx-plus text-lg" />
                                </button>
                            </div>
                        </div>

                        <div>
                            <Label className="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">
                                {t('global.date')} *
                            </Label>
                            <TextInput
                                sizing="sm"
                                type="date"
                                value={data.purchase_date}
                                onChange={(e) => setData('purchase_date', e.target.value)}
                            />
                        </div>

                        <div>
                            <Label className="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">
                                {t('global.notes')}
                            </Label>
                            <TextInput
                                sizing="sm"
                                value={data.notes}
                                onChange={(e) => setData('notes', e.target.value)}
                                placeholder={t('global.notes')}
                            />
                        </div>
                    </div>
                </section>

                <section className="min-w-0 max-w-full overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div className="flex min-w-0 flex-wrap items-center justify-between gap-2 border-b border-gray-100 bg-gray-50/80 px-3 py-2 dark:border-gray-700 dark:bg-gray-900/40">
                        <div className="flex min-w-0 items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                            <i className="bx bx-package shrink-0 text-teal-600" />
                            <span className="truncate">{t('global.purchase_items')}</span>
                            <span className="shrink-0 rounded-full bg-teal-100 px-2 py-0.5 text-[11px] font-medium text-teal-800 dark:bg-teal-900/40 dark:text-teal-200">
                                {data.items.length}
                            </span>
                        </div>
                        <Button
                            type="button"
                            size="xs"
                            color="light"
                            className="shrink-0"
                            onClick={() => setItems([...data.items, emptyLine()])}
                        >
                            <i className="bx bx-plus me-1" />
                            {t('global.add_line')}
                        </Button>
                    </div>

                    <div className="min-w-0 max-w-full overflow-x-auto overscroll-x-contain [scrollbar-width:thin]">
                        <table className="w-full min-w-[1080px] border-collapse text-left text-xs">
                            <thead className="sticky top-0 z-10 bg-white text-[11px] uppercase tracking-wide text-gray-500 shadow-sm dark:bg-gray-800 dark:text-gray-400">
                                <tr>
                                    <th className="px-2 py-2.5 font-semibold">#</th>
                                    <th className="min-w-[160px] px-2 py-2.5 font-semibold">{t('global.medicine')}</th>
                                    <th className="min-w-[7rem] px-2 py-2.5 font-semibold">{t('global.batch_number')} *</th>
                                    <th className="w-20 px-2 py-2.5 font-semibold">{t('global.packs')}</th>
                                    <th className="w-16 px-2 py-2.5 font-semibold" title={t('global.units_per_pack')}>
                                        U/P
                                    </th>
                                    <th className="w-24 px-2 py-2.5 font-semibold text-amber-700 dark:text-amber-400">
                                        {t('global.finished_price')}
                                    </th>
                                    <th className="w-24 px-2 py-2.5 font-semibold text-sky-700 dark:text-sky-400">
                                        {t('global.company_price')}
                                    </th>
                                    <th className="w-20 px-2 py-2.5 font-semibold">{t('global.discount_percent')}</th>
                                    <th className="w-24 px-2 py-2.5 font-semibold text-emerald-700 dark:text-emerald-400">
                                        {t('global.unit_sale')}
                                    </th>
                                    <th className="w-24 px-2 py-2.5 font-semibold text-emerald-700 dark:text-emerald-400">
                                        {t('global.pack_price')}
                                    </th>
                                    <th className="w-32 px-2 py-2.5 font-semibold">{t('global.expiry_date')}</th>
                                    <th className="w-16 px-2 py-2.5 font-semibold">{t('global.total')}</th>
                                    <th className="w-10 px-2 py-2.5" />
                                </tr>
                            </thead>
                            <tbody>
                                {data.items.map((line, index) => {
                                    const qty = totalUnits(line);
                                    const companyDriven = num(line.company_price) > 0;

                                    return (
                                        <tr
                                            key={index}
                                            className="border-t border-gray-100 align-top odd:bg-gray-50/40 dark:border-gray-700 dark:odd:bg-gray-900/20"
                                        >
                                            <td className="px-2 py-2 text-gray-400">{index + 1}</td>
                                            <td className="max-w-[220px] px-2 py-2">
                                                <div className="flex min-w-0 gap-1">
                                                    <div className="min-w-0 flex-1 overflow-hidden">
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
                                                        className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-teal-200 bg-teal-50 text-teal-700 hover:bg-teal-100 dark:border-teal-800 dark:bg-teal-900/30 dark:text-teal-300"
                                                    >
                                                        <i className="bx bx-plus" />
                                                    </button>
                                                </div>
                                                {fieldError(`items.${index}.medicine_id`) && (
                                                    <p className="mt-1 text-[11px] text-red-600">
                                                        {fieldError(`items.${index}.medicine_id`)}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-2 py-2">
                                                <input
                                                    type="text"
                                                    required
                                                    className={`${moneyInputClass} font-mono`}
                                                    value={line.batch_number}
                                                    onChange={(e) =>
                                                        updateLine(index, { batch_number: e.target.value })
                                                    }
                                                    placeholder={t('global.batch_number')}
                                                />
                                                {fieldError(`items.${index}.batch_number`) && (
                                                    <p className="mt-1 text-[11px] text-red-600">
                                                        {fieldError(`items.${index}.batch_number`)}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-2 py-2">
                                                <input
                                                    type="number"
                                                    min={0}
                                                    className={moneyInputClass}
                                                    value={line.packs}
                                                    onChange={(e) =>
                                                        updateLine(index, { packs: e.target.value, units: '0' })
                                                    }
                                                />
                                            </td>
                                            <td className="px-2 py-2">
                                                <input
                                                    type="number"
                                                    min={1}
                                                    className={moneyInputClass}
                                                    value={line.units_per_pack}
                                                    onChange={(e) =>
                                                        applyCompanyPricing(index, {
                                                            units_per_pack: e.target.value,
                                                        })
                                                    }
                                                />
                                            </td>
                                            <td className="px-2 py-2">
                                                <input
                                                    type="number"
                                                    min={0}
                                                    step="0.01"
                                                    className={moneyInputClass}
                                                    value={line.purchase_price}
                                                    onChange={(e) =>
                                                        updateLine(index, { purchase_price: e.target.value })
                                                    }
                                                />
                                            </td>
                                            <td className="px-2 py-2">
                                                <input
                                                    type="number"
                                                    min={0}
                                                    step="0.01"
                                                    className={moneyInputClass}
                                                    value={line.company_price}
                                                    onChange={(e) =>
                                                        applyCompanyPricing(index, {
                                                            company_price: e.target.value,
                                                        })
                                                    }
                                                />
                                            </td>
                                            <td className="px-2 py-2">
                                                <input
                                                    type="number"
                                                    min={0}
                                                    max={100}
                                                    step="0.01"
                                                    className={moneyInputClass}
                                                    value={line.discount_percent}
                                                    onChange={(e) =>
                                                        applyCompanyPricing(index, {
                                                            discount_percent: e.target.value,
                                                        })
                                                    }
                                                />
                                            </td>
                                            <td className="px-2 py-2">
                                                <input
                                                    type="number"
                                                    min={0}
                                                    step="0.01"
                                                    className={`${moneyInputClass} ${companyDriven ? 'bg-emerald-50/80 dark:bg-emerald-950/20' : ''}`}
                                                    value={line.unit_sale_price}
                                                    onChange={(e) => onUnitSaleChange(index, e.target.value)}
                                                    title={
                                                        companyDriven
                                                            ? t('global.sale_auto_from_company')
                                                            : undefined
                                                    }
                                                />
                                            </td>
                                            <td className="px-2 py-2">
                                                <input
                                                    type="number"
                                                    min={0}
                                                    step="0.01"
                                                    readOnly
                                                    className={`${moneyInputClass} cursor-default bg-gray-50 text-gray-600 dark:bg-gray-900/60 dark:text-gray-300`}
                                                    value={line.pack_price}
                                                    title={t('global.pack_price_auto')}
                                                />
                                            </td>
                                            <td className="px-2 py-2">
                                                <input
                                                    type="date"
                                                    className={moneyInputClass}
                                                    value={line.expiry_date}
                                                    onChange={(e) =>
                                                        updateLine(index, { expiry_date: e.target.value })
                                                    }
                                                />
                                            </td>
                                            <td className="px-2 py-2">
                                                <span className="inline-flex min-w-[2rem] justify-center rounded-md bg-teal-50 px-2 py-1 text-xs font-semibold tabular-nums text-teal-800 dark:bg-teal-900/30 dark:text-teal-200">
                                                    {qty}
                                                </span>
                                            </td>
                                            <td className="px-2 py-2">
                                                <button
                                                    type="button"
                                                    className="inline-flex h-8 w-8 items-center justify-center rounded-md text-red-600 hover:bg-red-50 disabled:opacity-40 dark:hover:bg-red-900/20"
                                                    disabled={data.items.length <= 1}
                                                    onClick={() =>
                                                        setItems(data.items.filter((_, i) => i !== index))
                                                    }
                                                    title={t('global.remove')}
                                                >
                                                    <i className="bx bx-trash" />
                                                </button>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>

                    <div className="flex min-w-0 flex-wrap items-center justify-between gap-3 border-t border-gray-100 bg-gray-50/90 px-3 py-2.5 dark:border-gray-700 dark:bg-gray-900/40">
                        <div className="flex min-w-0 flex-wrap gap-3 text-xs text-gray-600 dark:text-gray-300">
                            <span>
                                <strong className="text-gray-900 dark:text-white">{totals.lines}</strong>{' '}
                                {t('global.lines')}
                            </span>
                            <span>
                                <strong className="text-gray-900 dark:text-white">{totals.units}</strong>{' '}
                                {t('global.units')}
                            </span>
                            <span>
                                {t('global.finished_price')}:{' '}
                                <strong className="tabular-nums text-amber-700 dark:text-amber-300">
                                    {totals.cost.toFixed(2)}
                                </strong>
                            </span>
                            <span>
                                {t('global.sale_total')}:{' '}
                                <strong className="tabular-nums text-emerald-700 dark:text-emerald-300">
                                    {totals.sale.toFixed(2)}
                                </strong>
                            </span>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <p className="hidden text-[11px] text-gray-400 sm:block">
                                <i className="bx bx-info-circle me-0.5" />
                                {t('global.purchase_draft_hint')}
                            </p>
                            <Button type="submit" size="sm" color="success" disabled={processing}>
                                {processing ? (
                                    <Spinner size="sm" className="me-1" />
                                ) : (
                                    <i className="bx bx-save me-1" />
                                )}
                                {t('global.save_draft')}
                            </Button>
                        </div>
                    </div>
                </section>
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
                    <ModalBody className="space-y-3">
                        {modalError && <p className="text-sm text-red-600">{modalError}</p>}
                        <div>
                            <Label className="mb-1 text-xs">{t('global.name')} *</Label>
                            <TextInput
                                sizing="sm"
                                value={supplierForm.name}
                                onChange={(e) => setSupplierForm((s) => ({ ...s, name: e.target.value }))}
                                required
                            />
                        </div>
                        <div>
                            <Label className="mb-1 text-xs">{t('global.phone')}</Label>
                            <TextInput
                                sizing="sm"
                                value={supplierForm.phone}
                                onChange={(e) => setSupplierForm((s) => ({ ...s, phone: e.target.value }))}
                            />
                        </div>
                    </ModalBody>
                    <ModalFooter>
                        <Button
                            type="button"
                            color="light"
                            size="sm"
                            disabled={modalSaving}
                            onClick={() => setSupplierModal(false)}
                        >
                            {t('global.cancel')}
                        </Button>
                        <Button type="submit" color="success" size="sm" disabled={modalSaving}>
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
                    <ModalBody className="space-y-3">
                        {modalError && <p className="text-sm text-red-600">{modalError}</p>}
                        <div>
                            <Label className="mb-1 text-xs">{t('global.name')} *</Label>
                            <TextInput
                                sizing="sm"
                                value={medicineForm.name}
                                onChange={(e) => setMedicineForm((s) => ({ ...s, name: e.target.value }))}
                                required
                            />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <Label className="mb-1 text-xs">{t('global.medicine_gram_ml')}</Label>
                                <SearchableSelect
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
                                <Label className="mb-1 text-xs">{t('global.medicine_type')}</Label>
                                <SearchableSelect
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
                                <Label className="mb-1 text-xs">{t('global.unit')}</Label>
                                <SearchableSelect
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
                                <Label className="mb-1 text-xs">{t('global.units_per_pack')}</Label>
                                <TextInput
                                    sizing="sm"
                                    type="number"
                                    min={1}
                                    value={medicineForm.units_per_pack}
                                    onChange={(e) =>
                                        setMedicineForm((s) => ({ ...s, units_per_pack: e.target.value }))
                                    }
                                />
                            </div>
                        </div>
                    </ModalBody>
                    <ModalFooter>
                        <Button
                            type="button"
                            color="light"
                            size="sm"
                            disabled={modalSaving}
                            onClick={() => setMedicineModal(false)}
                        >
                            {t('global.cancel')}
                        </Button>
                        <Button type="submit" color="success" size="sm" disabled={modalSaving}>
                            {modalSaving ? <Spinner size="sm" className="me-1" /> : <i className="bx bx-save me-1" />}
                            {t('global.save')}
                        </Button>
                    </ModalFooter>
                </form>
            </Modal>
        </InventoryShell>
    );
}
