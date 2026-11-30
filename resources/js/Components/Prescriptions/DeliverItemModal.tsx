import { Button, Label, Modal, ModalBody, ModalFooter, ModalHeader, Spinner } from 'flowbite-react';
import { useEffect, useMemo, useState } from 'react';
import SearchableSelect from '../ui/SearchableSelect';
import { useTranslation } from '../../hooks/useTranslation';
import { PrescriptionItemStock, PrescriptionShowItem } from '../../types/prescription';

interface DeliverItemModalProps {
    open: boolean;
    item: PrescriptionShowItem | null;
    processing: boolean;
    onClose: () => void;
    onConfirm: (batchNumber: string | null) => void;
    mode?: 'item' | 'alternative';
}

function activeStock(item: PrescriptionShowItem | null): PrescriptionItemStock {
    if (!item) {
        return { available: 0, batches: [], requires_batch_select: false };
    }
    if (item.selected_alternative?.stock) {
        return item.selected_alternative.stock;
    }
    return item.stock ?? { available: 0, batches: [], requires_batch_select: false };
}

function parseRequestedUnits(raw: string | number | null | undefined): number {
    const match = String(raw ?? '').match(/\d+/);
    return match ? Number(match[0]) : 0;
}

export default function DeliverItemModal({
    open,
    item,
    processing,
    onClose,
    onConfirm,
    mode = 'item',
}: DeliverItemModalProps) {
    const { t } = useTranslation();
    const stock = useMemo(() => activeStock(item), [item]);
    const [batchNumber, setBatchNumber] = useState('');
    const [error, setError] = useState('');

    useEffect(() => {
        if (!open || !item) {
            return;
        }
        if (stock.batches.length === 1) {
            setBatchNumber(stock.batches[0].batch_number);
        } else {
            setBatchNumber('');
        }
        setError('');
    }, [open, item, stock.batches]);

    const medicineName = item?.selected_alternative?.medicine_name ?? item?.medicine_name ?? '—';
    const amount = item?.selected_alternative?.amount ?? item?.amount ?? '—';
    const requestedUnits = parseRequestedUnits(amount === '—' ? null : amount);
    const requiresBatch = stock.requires_batch_select || stock.batches.length > 1;

    const handleConfirm = () => {
        if (requiresBatch && !batchNumber) {
            setError(t('global.batch_selection_required'));
            return;
        }
        if (stock.available < 1 || (requestedUnits > 0 && stock.available < requestedUnits)) {
            setError(
                t('global.prescription_insufficient_pharmacy_stock', {
                    available: stock.available,
                    requested: Math.max(requestedUnits, 1),
                }),
            );
            return;
        }
        const selectedBatchNumber = batchNumber || stock.batches[0]?.batch_number || null;
        if (selectedBatchNumber) {
            const selectedBatch = stock.batches.find((batch) => batch.batch_number === selectedBatchNumber);
            if (selectedBatch && requestedUnits > 0 && selectedBatch.qty_on_hand < requestedUnits) {
                setError(
                    t('global.prescription_insufficient_pharmacy_stock', {
                        available: selectedBatch.qty_on_hand,
                        requested: requestedUnits,
                    }),
                );
                return;
            }
        }
        onConfirm(selectedBatchNumber);
    };

    return (
        <Modal show={open} onClose={onClose} size="lg">
            <ModalHeader>
                <div className="flex items-center gap-2">
                    <i className="bx bx-package text-emerald-600" />
                    {t('global.deliver_item')}
                </div>
            </ModalHeader>
            <ModalBody className="space-y-4">
                {item && (
                    <>
                        <div className="rounded-xl border border-gray-200 bg-gray-50/80 p-4 dark:border-gray-700 dark:bg-gray-800/40">
                            <div className="text-sm text-gray-500">{t('global.medicine_name')}</div>
                            <div className="mt-1 font-semibold text-gray-900 dark:text-white">{medicineName}</div>
                            <div className="mt-3 grid grid-cols-2 gap-3 text-sm">
                                <div>
                                    <div className="text-gray-500">{t('global.amount')}</div>
                                    <div className="font-medium tabular-nums">{amount}</div>
                                </div>
                                <div>
                                    <div className="text-gray-500">{t('global.available_stock')}</div>
                                    <div
                                        className={`font-semibold tabular-nums ${
                                            stock.available > 0
                                                ? 'text-emerald-700 dark:text-emerald-400'
                                                : 'text-red-600'
                                        }`}
                                    >
                                        {stock.available}
                                    </div>
                                </div>
                            </div>
                            {mode === 'alternative' && (
                                <p className="mt-2 text-xs text-amber-700 dark:text-amber-300">
                                    {t('global.selected_alternative')}
                                </p>
                            )}
                        </div>

                        <div>
                            <Label>{t('global.select_batch')}</Label>
                            {stock.batches.length === 0 ? (
                                <p className="mt-2 text-sm text-red-600">
                                    {t('global.prescription_medicine_not_in_branch_stock')}
                                </p>
                            ) : (
                                <div className="mt-1">
                                    <SearchableSelect
                                        value={batchNumber}
                                        onChange={setBatchNumber}
                                        placeholder={t('global.select_batch')}
                                        required={requiresBatch}
                                        options={stock.batches.map((batch) => ({
                                            value: batch.batch_number,
                                            label: `${batch.batch_number} · ${batch.qty_on_hand}${
                                                batch.expiry_date ? ` · ${batch.expiry_date}` : ''
                                            }`,
                                        }))}
                                    />
                                    {requiresBatch && (
                                        <p className="mt-1 text-xs text-amber-700 dark:text-amber-300">
                                            {t('global.batch_selection_required')}
                                        </p>
                                    )}
                                </div>
                            )}
                        </div>

                        {stock.batches.length > 0 && (
                            <div className="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700">
                                <div className="border-b border-gray-100 bg-gray-50 px-3 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:border-gray-700 dark:bg-gray-800/60">
                                    {t('global.available_batches')}
                                </div>
                                <ul className="divide-y divide-gray-100 dark:divide-gray-700">
                                    {stock.batches.map((batch) => (
                                        <li
                                            key={batch.batch_number}
                                            className={`flex items-center justify-between gap-3 px-3 py-2 text-sm ${
                                                batchNumber === batch.batch_number
                                                    ? 'bg-emerald-50 dark:bg-emerald-950/30'
                                                    : ''
                                            }`}
                                        >
                                            <button
                                                type="button"
                                                className="flex w-full items-center justify-between gap-3 text-start"
                                                onClick={() => setBatchNumber(batch.batch_number)}
                                            >
                                                <span className="font-mono font-medium">{batch.batch_number}</span>
                                                <span className="tabular-nums text-gray-600 dark:text-gray-300">
                                                    {batch.qty_on_hand}
                                                    {batch.expiry_date ? ` · ${batch.expiry_date}` : ''}
                                                </span>
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}

                        {error && <p className="text-sm text-red-600">{error}</p>}
                    </>
                )}
            </ModalBody>
            <ModalFooter>
                <Button color="light" onClick={onClose} disabled={processing}>
                    {t('global.cancel')}
                </Button>
                <Button
                    color="success"
                    onClick={handleConfirm}
                    disabled={processing || !item || stock.batches.length === 0}
                >
                    {processing ? <Spinner size="sm" /> : t('global.deliver_item')}
                </Button>
            </ModalFooter>
        </Modal>
    );
}
