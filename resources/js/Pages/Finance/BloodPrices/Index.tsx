import { Head, useForm } from '@inertiajs/react';
import { Button, Card, Label, TextInput } from 'flowbite-react';
import { FormEvent } from 'react';
import DashboardLayout from '../../../Components/Layout/DashboardLayout';
import { useTranslation } from '../../../hooks/useTranslation';

export default function BloodPricesIndex({
    prices,
    urls,
}: {
    prices: Array<{ component_type: string; unit_price: string }>;
    urls: { index: string; update: string };
}) {
    const { t } = useTranslation();
    const { data, setData, post, processing } = useForm({ prices });

    return (
        <DashboardLayout>
            <Head title={t('global.blood_component_prices')} />
            <div className="mx-auto max-w-lg p-4">
                <Card>
                    <h1 className="mb-4 text-lg font-semibold">{t('global.blood_component_prices')}</h1>
                    <form
                        className="space-y-3"
                        onSubmit={(e: FormEvent) => {
                            e.preventDefault();
                            post(urls.update, { preserveScroll: true });
                        }}
                    >
                        {data.prices.map((row, index) => (
                            <div key={row.component_type}>
                                <Label>{row.component_type}</Label>
                                <TextInput
                                    type="number"
                                    min={0}
                                    step="0.01"
                                    value={row.unit_price}
                                    onChange={(e) => {
                                        const next = [...data.prices];
                                        next[index] = { ...row, unit_price: e.target.value };
                                        setData('prices', next);
                                    }}
                                />
                            </div>
                        ))}
                        <Button type="submit" color="blue" disabled={processing}>
                            {t('global.save')}
                        </Button>
                    </form>
                </Card>
            </div>
        </DashboardLayout>
    );
}