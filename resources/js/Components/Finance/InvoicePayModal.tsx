import { Button, Label, Modal, ModalBody, ModalFooter, ModalHeader, Select, Spinner, Textarea } from 'flowbite-react';
import { FormEvent, useEffect, useState } from 'react';
import { useTranslation } from '../../hooks/useTranslation';

export interface InvoicePayTarget {
    id: number;
    patient_name: string;
    total: number | string;
    paid_amount: number | string;
    remaining: number;
    pay_url: string;
}

interface InvoicePayModalProps {
    open: boolean;
    invoice: InvoicePayTarget | null;
    processing: boolean;
    onClose: () => void;
    onConfirm: (payload: { method: string; notes: string }) => void;
}

function formatMoney(value: number | string | null | undefined): string {
    const n = typeof value === 'number' ? value : Number(String(value ?? '').replace(/,/g, ''));
    return (Number.isFinite(n) ? n : 0).toLocaleString(undefined, { maximumFractionDigits: 2 });
}

export default function InvoicePayModal({
    open,
    invoice,
    processing,
    onClose,
    onConfirm,
}: InvoicePayModalProps) {
    const { t } = useTranslation();
    const [method, setMethod] = useState('cash');
    const [notes, setNotes] = useState('');

    useEffect(() => {
        if (!open) {
            return;
        }
        setMethod('cash');
        setNotes('');
    }, [open, invoice?.id]);

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        if (!invoice || processing) {
            return;
        }
        onConfirm({ method, notes });
    };

    return (
        <Modal show={open} onClose={() => !processing && onClose()} size="md" dismissible={!processing}>
            <ModalHeader>
                <span className="inline-flex items-center gap-2">
                    <i className="bx bx-money text-xl text-emerald-600" />
                    {t('global.record_payment')}
                </span>
            </ModalHeader>
            <form onSubmit={handleSubmit}>
                <ModalBody className="space-y-4">
                    {invoice && (
                        <div className="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-teal-50 p-4 dark:border-emerald-900 dark:from-emerald-950/40 dark:to-teal-950/30">
                            <div className="text-xs font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">
                                {t('global.patient_name')}
                            </div>
                            <div className="mt-1 text-lg font-semibold text-gray-900 dark:text-white">
                                {invoice.patient_name || '—'}
                            </div>
                            <div className="mt-3 grid grid-cols-2 gap-2 text-sm">
                                <div className="rounded-xl bg-white/80 px-3 py-2 dark:bg-gray-900/50">
                                    <div className="text-[11px] text-gray-500">{t('global.price')}</div>
                                    <div className="font-semibold tabular-nums">{formatMoney(invoice.total)}</div>
                                </div>
                                <div className="rounded-xl bg-white/80 px-3 py-2 dark:bg-gray-900/50">
                                    <div className="text-[11px] text-gray-500">{t('global.remaining')}</div>
                                    <div className="font-semibold tabular-nums text-amber-700 dark:text-amber-300">
                                        {formatMoney(invoice.remaining)}
                                    </div>
                                </div>
                            </div>
                        </div>
                    )}

                    <div>
                        <Label htmlFor="invoice-pay-method">{t('global.payment_method')}</Label>
                        <Select
                            id="invoice-pay-method"
                            className="mt-1"
                            value={method}
                            onChange={(e) => setMethod(e.target.value)}
                            disabled={processing}
                        >
                            <option value="cash">{t('global.cash')}</option>
                            <option value="card">{t('global.card')}</option>
                            <option value="other">{t('global.other')}</option>
                        </Select>
                    </div>

                    <div>
                        <Label htmlFor="invoice-pay-notes">{t('global.notes')}</Label>
                        <Textarea
                            id="invoice-pay-notes"
                            className="mt-1"
                            rows={3}
                            value={notes}
                            onChange={(e) => setNotes(e.target.value)}
                            disabled={processing}
                        />
                    </div>
                </ModalBody>
                <ModalFooter>
                    <Button type="button" color="light" disabled={processing} onClick={onClose}>
                        {t('global.cancel')}
                    </Button>
                    <Button type="submit" color="success" disabled={processing || !invoice}>
                        {processing ? (
                            <Spinner size="sm" />
                        ) : (
                            <span className="inline-flex items-center gap-1.5">
                                <i className="bx bx-check-circle text-lg" />
                                {t('global.mark_as_paid')}
                            </span>
                        )}
                    </Button>
                </ModalFooter>
            </form>
        </Modal>
    );
}
