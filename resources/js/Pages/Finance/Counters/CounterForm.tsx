import { useForm } from '@inertiajs/react';
import { Button, Checkbox, Label, Spinner, TextInput } from 'flowbite-react';
import { FormEvent } from 'react';
import { useTranslation } from '../../../hooks/useTranslation';

export default function CounterForm({
    mode,
    counter,
    scopeOptions,
    urls,
}: {
    mode: 'create' | 'edit';
    counter?: { name: string; code: string; is_active: boolean; allowed_scopes: string[] };
    scopeOptions: Array<{ value: string; label: string }>;
    urls: { store: string; update: string; back: string };
}) {
    const { t } = useTranslation();
    const isEdit = mode === 'edit';
    const { data, setData, post, put, processing, errors } = useForm({
        name: counter?.name ?? '',
        code: counter?.code ?? '',
        is_active: counter?.is_active ?? true,
        allowed_scopes: counter?.allowed_scopes ?? [],
    });

    const toggleScope = (value: string) => {
        const next = data.allowed_scopes.includes(value)
            ? data.allowed_scopes.filter((s) => s !== value)
            : [...data.allowed_scopes, value];
        setData('allowed_scopes', next);
    };

    return (
        <form
            className="space-y-4"
            onSubmit={(e: FormEvent) => {
                e.preventDefault();
                const opts = { preserveScroll: true };
                if (isEdit) put(urls.update, opts);
                else post(urls.store, opts);
            }}
        >
            <div>
                <Label>{t('global.name')} *</Label>
                <TextInput value={data.name} onChange={(e) => setData('name', e.target.value)} required />
                {errors.name && <p className="text-sm text-red-600">{errors.name}</p>}
            </div>
            <div>
                <Label>{t('global.code')} *</Label>
                <TextInput value={data.code} onChange={(e) => setData('code', e.target.value)} required />
                {errors.code && <p className="text-sm text-red-600">{errors.code}</p>}
            </div>
            <div className="flex items-center gap-2">
                <Checkbox checked={data.is_active} onChange={(e) => setData('is_active', e.target.checked)} />
                <span className="text-sm">{t('global.active')}</span>
            </div>
            <div>
                <Label className="mb-2 block">{t('global.allowed_scopes')} *</Label>
                <div className="grid gap-2 sm:grid-cols-2">
                    {scopeOptions.map((opt) => (
                        <label key={opt.value} className="flex items-center gap-2 text-sm">
                            <Checkbox
                                checked={data.allowed_scopes.includes(opt.value)}
                                onChange={() => toggleScope(opt.value)}
                            />
                            {opt.label}
                        </label>
                    ))}
                </div>
                {errors.allowed_scopes && <p className="text-sm text-red-600">{errors.allowed_scopes}</p>}
            </div>
            <div className="flex justify-end gap-2 border-t pt-4">
                <Button color="light" href={urls.back} as="a">
                    {t('global.cancel')}
                </Button>
                <Button type="submit" color="blue" disabled={processing}>
                    {processing ? <Spinner size="sm" /> : isEdit ? t('global.update') : t('global.create')}
                </Button>
            </div>
        </form>
    );
}