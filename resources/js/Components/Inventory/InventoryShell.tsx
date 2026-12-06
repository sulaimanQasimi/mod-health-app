import { Head } from '@inertiajs/react';
import { ReactNode } from 'react';
import DashboardLayout from '../Layout/DashboardLayout';
import { useTranslation } from '../../hooks/useTranslation';
import InventoryModuleNav, { InventoryNavKey, InventoryNavUrls } from './InventoryModuleNav';

export default function InventoryShell({
    title,
    active,
    urls,
    action,
    children,
}: {
    title: string;
    active: InventoryNavKey;
    urls: InventoryNavUrls;
    action?: ReactNode;
    children: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <DashboardLayout>
            <Head title={title} />
            {/* Cancel DashboardLayout main padding for a full-page inventory workspace */}
            <div className="-m-2 flex min-h-[calc(100vh-3.5rem)] min-w-0 max-w-full flex-col overflow-x-hidden sm:-m-3">
                <div className="flex min-w-0 flex-wrap items-center justify-between gap-1 border-b border-gray-200 bg-white px-2 py-1.5 dark:border-gray-700 dark:bg-gray-800">
                    <div className="flex min-w-0 flex-1 items-center gap-1.5">
                        <span className="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-teal-600 text-white">
                            <i className="bx bx-store-alt text-base" />
                        </span>
                        <div className="min-w-0">
                            <h1 className="truncate text-sm font-semibold text-gray-900 dark:text-white">
                                {t('global.inventory')}
                                <span className="mx-1 font-normal text-gray-400">/</span>
                                <span className="font-medium text-teal-700 dark:text-teal-400">{title}</span>
                            </h1>
                        </div>
                    </div>
                    {action ? (
                        <div className="flex max-w-full flex-wrap items-center justify-end gap-1">{action}</div>
                    ) : null}
                </div>

                <div className="min-w-0 border-b border-gray-200 bg-white px-1 py-1 dark:border-gray-700 dark:bg-gray-800">
                    <InventoryModuleNav active={active} urls={urls} />
                </div>

                <div className="min-w-0 max-w-full flex-1 overflow-x-hidden bg-white p-1.5 dark:bg-gray-800 sm:p-2">
                    <div className="min-w-0 max-w-full">{children}</div>
                </div>
            </div>
        </DashboardLayout>
    );
}
