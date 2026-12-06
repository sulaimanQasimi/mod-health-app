import { Head, Link } from '@inertiajs/react';
import { Button, Card } from 'flowbite-react';
import DashboardLayout from '../../../Components/Layout/DashboardLayout';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../../../Components/ui/Table';
import { useTranslation } from '../../../hooks/useTranslation';

export default function FinanceCounterShow({
    counter,
    entries,
    urls,
}: {
    counter: {
        id: number;
        name: string;
        code: string;
        current_balance: number | string;
        allowed_scopes: string[];
    };
    entries: Array<{
        id: number;
        direction: string;
        amount: number | string;
        notes: string | null;
        created_at: string | null;
        invoice_uuid: string | null;
        billing_scope: string | null;
    }>;
    urls: { index: string; edit: string };
}) {
    const { t } = useTranslation();
    return (
        <DashboardLayout>
            <Head title={counter.name} />
            <div className="mx-auto max-w-4xl space-y-4 p-4">
                <Card>
                    <motion className="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h1 className="text-xl font-semibold">{counter.name}</h1>
                            <p className="text-sm text-gray-500">{counter.code}</p>
                        </div>
                        <Button as={Link} href={urls.edit} size="sm" color="blue">
                            {t('global.edit')}
                        </Button>
                    </motion>
                    <p className="text-sm">
                        {t('global.balance')}: <strong>{counter.current_balance}</strong>
                    </p>
                </Card>
                <Card>
                    <h2 className="mb-3 text-sm font-semibold uppercase text-gray-500">{t('global.history')}</h2>
                    <Table>
                        <TableHead>
                            <TableRow variant="header">
                                <TableHeader>{t('global.when')}</TableHeader>
                                <TableHeader>{t('global.direction')}</TableHeader>
                                <TableHeader>{t('global.amount')}</TableHeader>
                            </TableRow>
                        </TableHead>
                        <TableBody>
                            {entries.map((e) => (
                                <TableRow key={e.id}>
                                    <TableCell>{e.created_at}</TableCell>
                                    <TableCell>{e.direction}</TableCell>
                                    <TableCell>{e.amount}</TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </Card>
                <Link href={urls.index} className="text-sm text-teal-600 hover:underline">
                    {t('global.back')}
                </Link>
            </div>
        </DashboardLayout>
    );
}

function motion({ className, children }: { className?: string; children: React.ReactNode }) {
    return <div className={className}>{children}</div>;
}