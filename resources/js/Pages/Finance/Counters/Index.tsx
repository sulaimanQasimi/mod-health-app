import { Head, Link } from '@inertiajs/react';
import { Button, Card } from 'flowbite-react';
import DashboardLayout from '../../../Components/Layout/DashboardLayout';
import SettingsEmptyState from '../../../Components/Settings/SettingsEmptyState';
import SettingsPageHeader from '../../../Components/Settings/SettingsPageHeader';
import SettingsPagination from '../../../Components/Settings/SettingsPagination';
import TableActionButton from '../../../Components/ui/TableActionButton';
import { TableActionsCell } from '../../../Components/ui/TableActions';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../../../Components/ui/Table';
import { useTranslation } from '../../../hooks/useTranslation';
import { PaginatedResult } from '../../../types/settings';
import { buildPaginationSummary } from '../../../utils/pagination';
import { SETTINGS_INDEX_WIDTH } from '../../../utils/settingsUi';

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
    const summaryLabel = buildPaginationSummary(counters.meta, t);

    return (
        <DashboardLayout>
            <Head title={t('global.finance_counters')} />
            <div className={`mx-auto ${SETTINGS_INDEX_WIDTH.simple}`}>
                <Card className="shadow-sm">
                    <SettingsPageHeader
                        title={t('global.finance_counters')}
                        subtitle={summaryLabel}
                        icon="bx-calculator"
                        accent="from-emerald-500 to-teal-600"
                        backLabel={t('global.back')}
                        action={
                            permissions.manage ? (
                                <Button color="blue" as={Link} href={urls.create}>
                                    <i className="bx bx-plus me-2 text-lg" />
                                    {t('global.create')}
                                </Button>
                            ) : undefined
                        }
                    />

                    {counters.data.length > 0 ? (
                        <Table>
                            <TableHead>
                                <TableRow variant="header">
                                    <TableHeader>#</TableHeader>
                                    <TableHeader>{t('global.name')}</TableHeader>
                                    <TableHeader>{t('global.code')}</TableHeader>
                                    <TableHeader>{t('global.balance')}</TableHeader>
                                    <TableHeader>{t('global.status')}</TableHeader>
                                    <TableHeader align="center">{t('global.actions')}</TableHeader>
                                </TableRow>
                            </TableHead>
                            <TableBody>
                                {counters.data.map((row, index) => (
                                    <TableRow key={row.id}>
                                        <TableCell>{(counters.meta.from ?? 1) + index}</TableCell>
                                        <TableCell>
                                            <Link href={row.show_url} className="font-medium text-blue-600 hover:underline">
                                                {row.name}
                                            </Link>
                                        </TableCell>
                                        <TableCell muted>{row.code}</TableCell>
                                        <TableCell>{row.current_balance}</TableCell>
                                        <TableCell muted>
                                            {row.is_active ? t('global.active') : t('global.inactive')}
                                        </TableCell>
                                        <TableActionsCell>
                                            <TableActionButton kind="view" href={row.show_url} />
                                            <TableActionButton
                                                kind="edit"
                                                href={row.edit_url}
                                                permission={permissions.manage}
                                            />
                                        </TableActionsCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    ) : (
                        <SettingsEmptyState />
                    )}

                    <SettingsPagination links={counters.links} />
                </Card>
            </div>
        </DashboardLayout>
    );
}
