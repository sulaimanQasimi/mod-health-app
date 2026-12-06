import { Link } from '@inertiajs/react';
import { useTranslation } from '../../hooks/useTranslation';

export type InventoryNavKey =
    | 'medicines'
    | 'purchases'
    | 'suppliers'
    | 'stocks'
    | 'movements'
    | 'transfers'
    | 'depots'
    | 'tools';

export type InventoryNavUrls = Record<InventoryNavKey, string>;

const TABS: Array<{ key: InventoryNavKey; labelKey: string; icon: string }> = [
    { key: 'medicines', labelKey: 'global.medicine', icon: 'bx-capsule' },
    { key: 'purchases', labelKey: 'global.purchase', icon: 'bx-cart' },
    { key: 'suppliers', labelKey: 'global.supplier', icon: 'bx-buildings' },
    { key: 'stocks', labelKey: 'global.stock', icon: 'bx-package' },
    { key: 'movements', labelKey: 'global.movement', icon: 'bx-transfer-alt' },
    { key: 'transfers', labelKey: 'global.transfer', icon: 'bx-git-pull-request' },
    { key: 'depots', labelKey: 'global.depots', icon: 'bx-store' },
    { key: 'tools', labelKey: 'global.tools', icon: 'bx-wrench' },
];

export default function InventoryModuleNav({
    active,
    urls,
}: {
    active: InventoryNavKey;
    urls: InventoryNavUrls;
}) {
    const { t } = useTranslation();

    return (
        <nav className="-mx-0.5 min-w-0 max-w-full overflow-x-auto overscroll-x-contain px-0.5 [scrollbar-width:thin]">
            <div className="flex w-max min-w-0 items-stretch gap-0.5">
                {TABS.map((tab) => {
                    const isActive = active === tab.key;
                    return (
                        <Link
                            key={tab.key}
                            href={urls[tab.key]}
                            preserveScroll
                            className={`inline-flex items-center gap-1 rounded px-2 py-1 text-[11px] font-semibold transition sm:text-xs ${
                                isActive
                                    ? 'bg-teal-600 text-white'
                                    : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700/70'
                            }`}
                        >
                            <i className={`bx ${tab.icon} text-sm ${isActive ? 'text-white' : 'text-teal-600'}`} />
                            <span>{t(tab.labelKey)}</span>
                        </Link>
                    );
                })}
            </div>
        </nav>
    );
}
