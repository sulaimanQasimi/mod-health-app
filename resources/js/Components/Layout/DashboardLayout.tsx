import { usePage } from '@inertiajs/react';
import { ReactNode, useEffect, useState } from 'react';
import { useDisableBrowserBack } from '../../hooks/useDisableBrowserBack';
import { SharedPageProps } from '../../types';
import Navbar from './Navbar';
import Sidebar from './Sidebar';

interface DashboardLayoutProps {
    children: ReactNode;
}

function mergeClasses(...classes: (string | false | null | undefined)[]) {
    return classes.filter(Boolean).join(' ');
}

export default function DashboardLayout({ children }: DashboardLayoutProps) {
    const { direction } = usePage<SharedPageProps>().props;
    const { url } = usePage();
    const [sidebarOpen, setSidebarOpen] = useState(false);
    const [sidebarCollapsed, setSidebarCollapsed] = useState(() => {
        try {
            return localStorage.getItem('react-layout-collapsed') === 'true';
        } catch {
            return false;
        }
    });
    const isRtl = direction === 'rtl';

    useDisableBrowserBack(true);

    useEffect(() => {
        document.documentElement.setAttribute('dir', direction);
        document.body.setAttribute('dir', direction);
    }, [direction]);

    useEffect(() => {
        setSidebarOpen(false);
    }, [url]);

    useEffect(() => {
        const mediaQuery = window.matchMedia('(min-width: 1024px)');

        const handleViewportChange = () => {
            if (mediaQuery.matches) {
                setSidebarOpen(false);
            }
        };

        mediaQuery.addEventListener('change', handleViewportChange);

        return () => mediaQuery.removeEventListener('change', handleViewportChange);
    }, []);

    useEffect(() => {
        document.body.style.overflow = sidebarOpen ? 'hidden' : '';

        return () => {
            document.body.style.overflow = '';
        };
    }, [sidebarOpen]);

    const closeSidebar = () => setSidebarOpen(false);
    const toggleSidebar = () => setSidebarOpen((open) => !open);
    const toggleSidebarCollapsed = () => {
        setSidebarCollapsed((collapsed) => {
            const next = !collapsed;

            try {
                localStorage.setItem('react-layout-collapsed', String(next));
            } catch {
                // Ignore storage errors.
            }

            return next;
        });
    };

    return (
        <div className="min-h-screen overflow-x-hidden bg-gray-50 dark:bg-gray-900">
            {sidebarOpen && (
                <button
                    type="button"
                    className="fixed inset-0 z-30 bg-black/50 lg:hidden"
                    aria-label="Close menu"
                    onClick={closeSidebar}
                />
            )}

            <Sidebar
                isOpen={sidebarOpen}
                onClose={closeSidebar}
                isCollapsed={sidebarCollapsed}
                onCollapseToggle={toggleSidebarCollapsed}
                isRtl={isRtl}
            />

            <div
                className={mergeClasses(
                    'flex min-h-screen w-full min-w-0 max-w-full flex-col transition-[padding] duration-300 ease-in-out',
                    sidebarCollapsed
                        ? isRtl
                            ? 'lg:pr-[5.25rem]'
                            : 'lg:pl-[5.25rem]'
                        : isRtl
                          ? 'lg:pr-[16.25rem]'
                          : 'lg:pl-[16.25rem]',
                )}
            >
                <Navbar onMenuToggle={toggleSidebar} sidebarOpen={sidebarOpen} />
                <main className="min-w-0 max-w-full flex-1 overflow-x-hidden p-2 sm:p-3">{children}</main>
            </div>
        </div>
    );
}
