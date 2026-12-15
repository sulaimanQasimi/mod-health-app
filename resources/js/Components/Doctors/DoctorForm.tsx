import { useForm } from '@inertiajs/react';
import { Button, Checkbox, Label, Spinner, TextInput, Textarea } from 'flowbite-react';
import { FormEvent, useMemo } from 'react';
import SearchableSelect from '../ui/SearchableSelect';
import { useTranslation } from '../../hooks/useTranslation';
import {
    DoctorFormData,
    DoctorFormUrls,
    DoctorFormValues,
    DoctorOperationFeeLine,
} from '../../types/doctor';

interface DoctorFormProps {
    mode: 'create' | 'edit';
    formData: DoctorFormData;
    urls: DoctorFormUrls;
    doctor?: DoctorFormValues;
}

export default function DoctorForm({ mode, formData, urls, doctor }: DoctorFormProps) {
    const { t } = useTranslation();
    const isEdit = mode === 'edit';

    const { data, setData, post, put, processing, errors } = useForm({
        name: doctor?.name ?? '',
        father_name: doctor?.father_name ?? '',
        gender: doctor?.gender ?? '',
        contact_number: doctor?.contact_number ?? '',
        address: doctor?.address ?? '',
        specialization: doctor?.specialization ?? '',
        qualification: doctor?.qualification ?? '',
        room_no: doctor?.room_no ?? '',
        opd_fee: doctor?.opd_fee ?? '',
        operation_fees: (doctor?.operation_fees ?? []) as DoctorOperationFeeLine[],
        join_date: doctor?.join_date ?? '',
        department_id: doctor?.department_id ?? '',
        user_id: doctor?.user_id ?? '',
        active_status: doctor?.active_status ?? true,
        is_dentist: doctor?.is_dentist ?? false,
        is_nephrologist: doctor?.is_nephrologist ?? false,
        is_eye_doctor: doctor?.is_eye_doctor ?? false,
    });

    const departmentOptions = useMemo(
        () =>
            formData.departments.map((department) => ({
                value: String(department.id),
                label: department.name,
            })),
        [formData.departments],
    );

    const operationTypeOptions = useMemo(() => {
        const departmentId = data.department_id ? Number(data.department_id) : null;
        return (formData.operationTypes ?? [])
            .filter((type) => !departmentId || !type.department_id || type.department_id === departmentId)
            .map((type) => ({
                value: String(type.id),
                label: type.name,
            }));
    }, [data.department_id, formData.operationTypes]);

    const userOptions = useMemo(
        () =>
            formData.doctorUsers.map((user) => ({
                value: String(user.id),
                label: `${user.name}${user.last_name ? ` ${user.last_name}` : ''} (${user.email})`,
            })),
        [formData.doctorUsers],
    );

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
        };

        if (isEdit) {
            put(urls.update, options);
            return;
        }

        post(urls.store, options);
    };

    return (
        <form onSubmit={handleSubmit} className="space-y-6">
            <div className="grid gap-4 md:grid-cols-2">
                <div>
                    <Label htmlFor="name">
                        {t('global.name')} <span className="text-red-500">*</span>
                    </Label>
                    <TextInput
                        id="name"
                        value={data.name}
                        onChange={(event) => setData('name', event.target.value)}
                        color={errors.name ? 'failure' : undefined}
                        required
                    />
                    {errors.name && <p className="mt-1 text-sm text-red-600">{errors.name}</p>}
                </div>

                <div>
                    <Label htmlFor="father_name">{t('global.father_name')}</Label>
                    <TextInput
                        id="father_name"
                        value={data.father_name}
                        onChange={(event) => setData('father_name', event.target.value)}
                        placeholder={t('global.enter_father_name')}
                        color={errors.father_name ? 'failure' : undefined}
                    />
                    {errors.father_name && (
                        <p className="mt-1 text-sm text-red-600">{errors.father_name}</p>
                    )}
                </div>

                <div>
                    <Label htmlFor="gender">
                        {t('global.gender')} <span className="text-red-500">*</span>
                    </Label>
                    <SearchableSelect
                        value={data.gender}
                        onChange={(value) => setData('gender', value)}
                        options={formData.genders.map((gender) => ({
                            value: gender.value,
                            label: t(gender.label_key),
                        }))}
                        placeholder={t('global.select')}
                    />
                    {errors.gender && <p className="mt-1 text-sm text-red-600">{errors.gender}</p>}
                </div>

                <div>
                    <Label htmlFor="contact_number">
                        {t('global.contact_number')} <span className="text-red-500">*</span>
                    </Label>
                    <TextInput
                        id="contact_number"
                        value={data.contact_number}
                        onChange={(event) => setData('contact_number', event.target.value)}
                        placeholder={t('global.phone')}
                        color={errors.contact_number ? 'failure' : undefined}
                        required
                    />
                    {errors.contact_number && (
                        <p className="mt-1 text-sm text-red-600">{errors.contact_number}</p>
                    )}
                </div>

                <div className="md:col-span-2">
                    <Label htmlFor="address">{t('global.address')}</Label>
                    <Textarea
                        id="address"
                        rows={3}
                        value={data.address}
                        onChange={(event) => setData('address', event.target.value)}
                        placeholder={t('global.enter_full_address')}
                        color={errors.address ? 'failure' : undefined}
                    />
                    {errors.address && <p className="mt-1 text-sm text-red-600">{errors.address}</p>}
                </div>

                <div>
                    <Label htmlFor="specialization">{t('global.specialization')}</Label>
                    <TextInput
                        id="specialization"
                        value={data.specialization}
                        onChange={(event) => setData('specialization', event.target.value)}
                        placeholder={t('global.example_specialization')}
                        color={errors.specialization ? 'failure' : undefined}
                    />
                    {errors.specialization && (
                        <p className="mt-1 text-sm text-red-600">{errors.specialization}</p>
                    )}
                </div>

                <div>
                    <Label htmlFor="qualification">{t('global.qualification')}</Label>
                    <TextInput
                        id="qualification"
                        value={data.qualification}
                        onChange={(event) => setData('qualification', event.target.value)}
                        placeholder={t('global.example_qualification')}
                        color={errors.qualification ? 'failure' : undefined}
                    />
                    {errors.qualification && (
                        <p className="mt-1 text-sm text-red-600">{errors.qualification}</p>
                    )}
                </div>

                <div>
                    <Label htmlFor="room_no">{t('global.room_no')}</Label>
                    <TextInput
                        id="room_no"
                        value={data.room_no}
                        onChange={(event) => setData('room_no', event.target.value)}
                        placeholder={t('global.room_number')}
                        color={errors.room_no ? 'failure' : undefined}
                    />
                    {errors.room_no && <p className="mt-1 text-sm text-red-600">{errors.room_no}</p>}
                </div>

                <div>
                    <Label htmlFor="join_date">{t('global.join_date')}</Label>
                    <TextInput
                        id="join_date"
                        value={data.join_date}
                        onChange={(event) => setData('join_date', event.target.value)}
                        placeholder="1403/01/01"
                        color={errors.join_date ? 'failure' : undefined}
                    />
                    {errors.join_date && (
                        <p className="mt-1 text-sm text-red-600">{errors.join_date}</p>
                    )}
                </div>

                <div>
                    <Label htmlFor="department_id">
                        {t('global.department')} <span className="text-red-500">*</span>
                    </Label>
                    <SearchableSelect
                        value={data.department_id}
                        onChange={(value) => setData('department_id', value)}
                        options={departmentOptions}
                        placeholder={t('global.select')}
                    />
                    {errors.department_id && (
                        <p className="mt-1 text-sm text-red-600">{errors.department_id}</p>
                    )}
                </div>

                <div>
                    <Label htmlFor="opd_fee">{t('global.opd_fee')}</Label>
                    <TextInput
                        id="opd_fee"
                        type="number"
                        min={0}
                        step="0.01"
                        inputMode="decimal"
                        value={data.opd_fee}
                        onChange={(event) => {
                            const value = event.target.value;
                            if (value === '' || value === '.') {
                                setData('opd_fee', value);
                                return;
                            }
                            const parsed = Number(value);
                            if (Number.isNaN(parsed)) {
                                setData('opd_fee', '');
                                return;
                            }
                            setData('opd_fee', parsed < 0 ? '0' : value);
                        }}
                        onKeyDown={(event) => {
                            if (event.key === '-' || event.key === 'e' || event.key === 'E' || event.key === '+') {
                                event.preventDefault();
                            }
                        }}
                        color={errors.opd_fee ? 'failure' : undefined}
                    />
                    {errors.opd_fee && <p className="mt-1 text-sm text-red-600">{errors.opd_fee}</p>}
                </div>

                <div>
                    <Label htmlFor="user_id">{t('global.user')}</Label>
                    <SearchableSelect
                        value={data.user_id}
                        onChange={(value) => setData('user_id', value)}
                        options={userOptions}
                        placeholder={t('global.select')}
                    />
                    {errors.user_id && <p className="mt-1 text-sm text-red-600">{errors.user_id}</p>}
                </div>
            </div>

            <div className="rounded-xl border border-gray-100 bg-gray-50/60 p-4 dark:border-gray-700 dark:bg-gray-800/40">
                <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <p className="text-sm font-semibold text-gray-900 dark:text-white">
                        {t('global.operation_type_fees')}
                    </p>
                    <Button
                        type="button"
                        size="xs"
                        color="light"
                        onClick={() =>
                            setData('operation_fees', [
                                ...data.operation_fees,
                                { operation_type_id: '', fee: '' },
                            ])
                        }
                    >
                        <i className="bx bx-plus me-1" />
                        {t('global.add_line')}
                    </Button>
                </div>
                {data.operation_fees.length === 0 ? (
                    <p className="text-xs text-gray-500 dark:text-gray-400">{t('global.no_operation_fees')}</p>
                ) : (
                    <div className="space-y-3">
                        {data.operation_fees.map((line, index) => (
                            <div key={index} className="grid gap-3 md:grid-cols-[1fr_12rem_auto]">
                                <div>
                                    <Label className="text-xs">{t('global.operation_type')}</Label>
                                    <SearchableSelect
                                        value={line.operation_type_id}
                                        onChange={(value) => {
                                            const next = [...data.operation_fees];
                                            next[index] = { ...next[index], operation_type_id: value };
                                            setData('operation_fees', next);
                                        }}
                                        options={operationTypeOptions}
                                        placeholder={t('global.select')}
                                    />
                                </div>
                                <div>
                                    <Label className="text-xs">{t('global.fee')}</Label>
                                    <TextInput
                                        type="number"
                                        min={0}
                                        step="0.01"
                                        value={line.fee}
                                        onChange={(event) => {
                                            const next = [...data.operation_fees];
                                            next[index] = { ...next[index], fee: event.target.value };
                                            setData('operation_fees', next);
                                        }}
                                    />
                                </div>
                                <div className="flex items-end">
                                    <Button
                                        type="button"
                                        color="light"
                                        size="sm"
                                        onClick={() =>
                                            setData(
                                                'operation_fees',
                                                data.operation_fees.filter((_, i) => i !== index),
                                            )
                                        }
                                    >
                                        <i className="bx bx-trash text-red-600" />
                                    </Button>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div className="flex items-center gap-2">
                    <Checkbox
                        id="active_status"
                        checked={data.active_status}
                        onChange={(event) => setData('active_status', event.target.checked)}
                    />
                    <Label htmlFor="active_status">{t('global.active_status')}</Label>
                </div>
                <div className="flex items-center gap-2">
                    <Checkbox
                        id="is_dentist"
                        checked={data.is_dentist}
                        onChange={(event) => setData('is_dentist', event.target.checked)}
                    />
                    <Label htmlFor="is_dentist">{t('global.is_dentist')}</Label>
                </div>
                <div className="flex items-center gap-2">
                    <Checkbox
                        id="is_nephrologist"
                        checked={data.is_nephrologist}
                        onChange={(event) => setData('is_nephrologist', event.target.checked)}
                    />
                    <Label htmlFor="is_nephrologist">
                        {t('global.is_nephrologist') || t('global.nephrology')}
                    </Label>
                </div>
                <div className="flex items-center gap-2">
                    <Checkbox
                        id="is_eye_doctor"
                        checked={data.is_eye_doctor}
                        onChange={(event) => setData('is_eye_doctor', event.target.checked)}
                    />
                    <Label htmlFor="is_eye_doctor">{t('global.is_eye_doctor')}</Label>
                </div>
            </div>

            <div className="flex flex-wrap justify-end gap-2 border-t border-gray-200 pt-6 dark:border-gray-700">
                <Button
                    color="light"
                    type="button"
                    as="a"
                    href={processing ? undefined : urls.back}
                    className={processing ? 'pointer-events-none opacity-50' : undefined}
                >
                    {t('global.cancel')}
                </Button>
                <Button type="submit" color="blue" disabled={processing}>
                    {processing ? (
                        <Spinner size="sm" />
                    ) : isEdit ? (
                        t('global.update')
                    ) : (
                        t('global.create')
                    )}
                </Button>
            </div>
        </form>
    );
}
