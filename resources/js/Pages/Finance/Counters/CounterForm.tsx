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
            ? data.allowed_scopes.filter((scope) => scope !== value)
            : [...data.allowed_scopes, value];
        setData('allowed_scopes', next);
    };

    return (
        <form
            className="space-y-4"
            onSubmit={(event: FormEvent) => {
                event.preventDefault();
                const options = { preserveScroll: true };
                if (isEdit) put(urls.update, options);
                else post(urls.store, options);
            }}
        >
            <div>
                <Label htmlFor="name">{t('global.name')} *</Label>
                <TextInput
                    id="name"
                    value={data.name}
                    onChange={(event) => setData('name', event.target.value)}
                    required
                />
                {errors.name && <p className="mt-1 text-sm text-red-600">{errors.name}</p>}
            </div>

            <div>
                <Label htmlFor="code">{t('global.code')} *</Label>
                <TextInput
                    id="code"
                    value={data.code}
                    onChange={(event) => setData('code', event.target.value)}
                    required
                />
                {errors.code && <p className="mt-1 text-sm text-red-600">{errors.code}</p>}
            </div>

            <div className="flex items-center gap-2">
                <Checkbox
                    id="is_active"
                    checked={data.is_active}
                    onChange={(event) => setData('is_active', event.target.checked)}
                />
                <Label htmlFor="is_active" className="mb-0">
                    {t('global.active')}
                </Label>
            </div>

            <div>
                <Label className="mb-2 block">{t('global.allowed_scopes')} *</Label>
                <div className="grid gap-3 rounded-lg border border-gray-200 p-4 dark:border-gray-700 sm:grid-cols-2">
                    {scopeOptions.map((option) => (
                        <label
                            key={option.value}
                            className="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200"
                        >
                            <Checkbox
                                checked={data.allowed_scopes.includes(option.value)}
                                onChange={() => toggleScope(option.value)}
                            />
                            <span>{option.label}</span>
                        </label>
                    ))}
                </div>
                {errors.allowed_scopes && <p className="mt-1 text-sm text-red-600">{errors.allowed_scopes}</p>}
            </div>

            <div className="flex justify-end gap-2 border-t pt-4">
                <Button color="light" type="button" as="a" href={urls.back} disabled={processing}>
                    {t('global.cancel')}
                </Button>
                <Button type="submit" color="blue" disabled={processing}>
                    {processing ? <Spinner size="sm" /> : isEdit ? t('global.update') : t('global.create')}
                </Button>
            </div>
        </form>
    );
}
