import { useEffect, useMemo, useState } from 'react';
import { useTranslation } from '../../hooks/useTranslation';
import { DoctorOption, NamedOption, PatientCreateUrls } from '../../types/patient';
import { FormField, GridDivider } from './ui/FormField';
import SearchableSelect from '../ui/SearchableSelect';

interface AppointmentSectionProps {
    departments: NamedOption[];
    urls: PatientCreateUrls;
    values: {
        appointment_department_id: string;
        appointment_doctor_id: string;
    };
    onChange: (field: string, value: string) => void;
    errors: Record<string, string>;
}

export default function AppointmentSection({
    departments,
    urls,
    values,
    onChange,
    errors,
}: AppointmentSectionProps) {
    const { t } = useTranslation();
    const [doctors, setDoctors] = useState<DoctorOption[]>([]);
    const [loadingDoctors, setLoadingDoctors] = useState(false);

    const selectedDoctor = useMemo(
        () => doctors.find((doctor) => String(doctor.id) === String(values.appointment_doctor_id)),
        [doctors, values.appointment_doctor_id],
    );

    useEffect(() => {
        const departmentId = values.appointment_department_id;

        if (!departmentId) {
            setDoctors([]);
            return;
        }

        const url = `${urls.doctorsByDepartment}/${departmentId}`;

        setLoadingDoctors(true);
        fetch(url, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then((response) => response.json())
            .then((payload) => {
                setDoctors(payload.doctors ?? []);
            })
            .catch(() => {
                setDoctors([]);
            })
            .finally(() => {
                setLoadingDoctors(false);
            });
    }, [urls.doctorsByDepartment, values.appointment_department_id]);

    return (
        <>
            <GridDivider title={t('global.create_appointment')} />
            <FormField
                label={t('global.department')}
                error={errors.appointment_department_id}
                compact
                className="lg:col-span-2"
            >
                <SearchableSelect
                    id="appointment_department_id"
                    compact
                    value={values.appointment_department_id}
                    onChange={(value) => onChange('appointment_department_id', value)}
                    placeholder={t('global.select_department')}
                >
                    <option value="">{t('global.select_department')}</option>
                    {departments.map((department) => (
                        <option key={department.id} value={department.id}>
                            {department.name}
                        </option>
                    ))}
                </SearchableSelect>
            </FormField>
            <FormField label={t('global.doctor')} error={errors.appointment_doctor_id} compact className="lg:col-span-2">
                <SearchableSelect
                    id="appointment_doctor_id"
                    compact
                    value={values.appointment_doctor_id}
                    disabled={!values.appointment_department_id || loadingDoctors}
                    onChange={(value) => onChange('appointment_doctor_id', value)}
                    placeholder={loadingDoctors ? `${t('global.loading')}...` : t('global.select_doctor')}
                >
                    <option value="">
                        {loadingDoctors ? `${t('global.loading')}...` : t('global.select_doctor')}
                    </option>
                    {doctors.map((doctor) => (
                        <option key={doctor.id} value={doctor.id}>
                            {doctor.name}
                            {doctor.opd_fee !== null && doctor.opd_fee !== undefined && doctor.opd_fee !== ''
                                ? ` (${t('global.opd_fee')}: ${doctor.opd_fee})`
                                : ''}
                        </option>
                    ))}
                </SearchableSelect>
            </FormField>
            {values.appointment_doctor_id && (
                <FormField label={t('global.price')} compact className="lg:col-span-2">
                    <input
                        type="text"
                        readOnly
                        className="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                        value={String(selectedDoctor?.price ?? 0)}
                        placeholder="—"
                    />
                </FormField>
            )}
        </>
    );
}