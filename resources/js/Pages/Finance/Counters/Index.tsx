import { Head, Link } from '@inertiajs/react';
import { Button, Card } from 'flowbite-react';
import DashboardLayout from '../../../Components/Layout/DashboardLayout';
import SettingsPagination from '../../../Components/Settings/SettingsPagination';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../../../Components/ui/Table';
import { useTranslation } from '../../../hooks/useTranslation';
import { PaginatedResult } from '../../../types/settings';

type Row = {
    id: number;
    name: string;
    code: string;
    is_active: boolean;
    allowed_scopes: string[];
    current_balance: number | string;
    show_url: string;
    edit_url: string;
};

export default function FinanceCountersIndex({
    counters,
    permissions,
    urls,
}: {
    counters: PaginatedResult<Row>;
    scopeOptions: Array<{ value: string; label: string }>;
    permissions: { manage: boolean };
    urls: { index: string; create: string };
}) {
    const { t } = useTranslation();

    return (
        <DashboardLayout>
            <Head title={t('global.finance_counters')} />
            <div className="mx-auto max-w-5xl space-y-4 p-4">
                <Card>
                    <div className="mb-4 flex items-center justify-between gap-3">
                        <h1 className="text-xl font-semibold">{t('global.finance_counters')}</h1>
                        {permissions.manage && (
                            <Button as={Link} href={urls.create} color="blue" size="sm">
                                {t('global.create')}
                            </Button>
                        )}
                    </div>
                    <Table>
                        <TableHead>
                            <TableRow variant="header">
                                <TableHeader>{t('global.name')}</TableHeader>
                                <TableHeader>{t('global.code')}</TableHeader>
                                <TableHeader>{t('global.balance')}</TableHeader>
                                <TableHeader>{t('global.status')}</TableHeader>
                                <TableHeader align="center">{t('global.actions')}</TableHeader>
                            </TableRow>
                        </TableHead>
                        <TableBody>
                            {counters.data.map((row) => (
                                <TableRow key={row.id}>
                                    <TableCell>
                                        <Link href={row.show_url} className="font-medium text-teal-700 hover:underline">
                                            {row.name}
                                        </Link>
                                    </TableCell>
                                    <TableCell>{row.code}</TableCell>
                                    <TableCell>{row.current_balance}</TableCell>
                                    <TableCell>{row.is_active ? t('global.active') : t('global.inactive')}</TableCell>
                                    <TableCell align="center">
                                        {permissions.manage && (
                                            <Link href={row.edit_url} className="text-sm text-teal-600 hover:underline">
                                                {t('global.edit')}
                                            </Link>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                    <SettingsPagination links={counters.links} meta={counters.meta} />
                </Card>
            </div>
        </DashboardLayout>
    );
}