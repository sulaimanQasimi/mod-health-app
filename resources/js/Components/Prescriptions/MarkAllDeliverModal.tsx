import { Button, Label, Modal, ModalBody, ModalFooter, ModalHeader, Spinner } from 'flowbite-react';
import { useEffect, useMemo, useState } from 'react';
import SearchableSelect from '../ui/SearchableSelect';
import { useTranslation } from '../../hooks/useTranslation';
import { PrescriptionShowItem } from '../../types/prescription';

interface MarkAllDeliverModalProps {
    open: boolean;
    items: PrescriptionShowItem[];
    processing: boolean;
    onClose: () => void;
    onConfirm: (payload: Array<{ id: number; batch_number: string | null }>) => void;
}

function pendingItems(items: PrescriptionShowItem[]): PrescriptionShowItem[] {
    return items.filter((item) => {
        if (item.selected_alternative) {
            return !item.selected_alternative.is_delivered;
        }
        return !item.is_delivered;
    });
}

function stockFor(item: PrescriptionShowItem) {
    return item.selected_alternative?.stock ?? item.stock;
}

function parseRequestedUnits(raw: string | number | null | undefined): number {
    const match = String(raw ?? '').match(/\d+/);
    return match ? Number(match[0]) : 0;
}

export default function MarkAllDeliverModal({
    open,
    items,
    processing,
    onClose,
    onConfirm,
}: MarkAllDeliverModalProps) {
    const { t } = useTranslation();
    const pending = useMemo(() => pendingItems(items), [items]);
    const [batches, setBatches] = useState<Record<number, string>>({});
    const [error, setError] = useState('');

    useEffect(() => {
        if (!open) {
            return;
        }
        const next: Record<number, string> = {};
        pending.forEach((item) => {
            const stock = stockFor(item);
            if (stock.batches.length === 1) {
                next[item.id] = stock.batches[0].batch_number;
            }
        });
        setBatches(next);
        setError('');
    }, [open, pending]);

    const handleConfirm = () => {
        for (const item of pending) {
            const stock = stockFor(item);
            const amount = item.selected_alternative?.amount ?? item.amount;
            const requestedUnits = parseRequestedUnits(amount);
            const name = item.selected_alternative?.medicine_name ?? item.medicine_name;

            if (stock.batches.length > 1 && !batches[item.id]) {
                setError(t('global.batch_selection_required'));
                return;
            }
            if (stock.available < 1 || stock.batches.length === 0) {
                setError(`${name}: ${t('global.prescription_medicine_not_in_branch_stock')}`);
                return;
            }
            if (requestedUnits > 0 && stock.available < requestedUnits) {
                setError(
                    `${name}: ${t('global.prescription_insufficient_pharmacy_stock', {
                        available: stock.available,
                        requested: requestedUnits,
                    })}`,
                );
                return;
            }

            const selectedBatchNumber = batches[item.id] || stock.batches[0]?.batch_number || null;
            if (selectedBatchNumber && requestedUnits > 0) {
                const selectedBatch = stock.batches.find((batch) => batch.batch_number === selectedBatchNumber);
                if (selectedBatch && selectedBatch.qty_on_hand < requestedUnits) {
                    setError(
                        `${name}: ${t('global.prescription_insufficient_pharmacy_stock', {
                            available: selectedBatch.qty_on_hand,
                            requested: requestedUnits,
                        })}`,
                    );
                    return;
                }
            }
        }

        onConfirm(
            pending.map((item) => ({
                id: item.id,
                batch_number: batches[item.id] || stockFor(item).batches[0]?.batch_number || null,
            })),
        );
    };

    return (
        <Modal show={open} onClose={onClose} size="3xl">
            <ModalHeader>
                <div className="flex items-center gap-2">
                    <i className="bx bx-check-double text-emerald-600" />
                    {t('global.mark_delivered')}
                </div>
            </ModalHeader>
            <ModalBody className="space-y-4">
                {pending.length === 0 ? (
                    <p className="text-sm text-gray-500">{t('global.no_item_is_found')}</p>
                ) : (
                    pending.map((item) => {
                        const stock = stockFor(item);
                        const name = item.selected_alternative?.medicine_name ?? item.medicine_name;
                        return (
                            <div
                                key={item.id}
                                className="rounded-xl border border-gray-200 p-4 dark:border-gray-700"
                            >
                                <div className="mb-3 flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div className="font-semibold text-gray-900 dark:text-white">{name}</div>
                                        <div className="mt-1 text-sm text-gray-500">
                                            {t('global.amount')}: {item.selected_alternative?.amount ?? item.amount}
                                            {' · '}
                                            {t('global.available_stock')}: {stock.available}
                                        </div>
                                    </div>
                                </div>
                                <Label>{t('global.select_batch')}</Label>
                                <div className="mt-1">
                                    <SearchableSelect
                                        value={batches[item.id] ?? ''}
                                        onChange={(value) =>
                                            setBatches((current) => ({ ...current, [item.id]: value }))
                                        }
                                        placeholder={t('global.select_batch')}
                                        required={stock.batches.length > 1}
                                        options={stock.batches.map((batch) => ({
                                            value: batch.batch_number,
                                            label: `${batch.batch_number} · ${batch.qty_on_hand}${
                                                batch.expiry_date ? ` · ${batch.expiry_date}` : ''
                                            }`,
                                        }))}
                                    />
                                </div>
                            </div>
                        );
                    })
                )}
                {error && <p className="text-sm text-red-600">{error}</p>}
            </ModalBody>
            <ModalFooter>
                <Button color="light" onClick={onClose} disabled={processing}>
                    {t('global.cancel')}
                </Button>
                <Button color="success" onClick={handleConfirm} disabled={processing || pending.length === 0}>
                    {processing ? <Spinner size="sm" /> : t('global.mark_delivered')}
                </Button>
            </ModalFooter>
        </Modal>
    );
}
