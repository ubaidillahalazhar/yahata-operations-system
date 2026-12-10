import { Head, Link, router, usePage } from '@inertiajs/react';
import { History, KeyRound, LayoutGrid, LogOut, Menu, PanelLeftClose, PanelLeftOpen, Users, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import FlashMessages from '@/Components/FlashMessages';
import { cn } from '@/Components/ui';
import logoYahata from '@/assets/logo-yahata.jpeg';
import { moduleIcon } from '@/lib/moduleIcons';

const SIDEBAR_STORAGE_KEY = 'yos:sidebar-hidden';

const ADMIN_SECTION = {
    title: 'Admin YOS',
    adminOnly: true,
    items: [
        {
            href: '/admin/users',
            label: 'Pengguna & Akses',
            icon: Users,
            isActive: (path) => path.startsWith('/admin/users'),
        },
        {
            href: '/admin/modules',
            label: 'Modul',
            icon: LayoutGrid,
            isActive: (path) => path.startsWith('/admin/modules'),
        },
        {
            href: '/admin/access-logs',
            label: 'Riwayat Akses',
            icon: History,
            isActive: (path) => path.startsWith('/admin/access-logs'),
        },
    ],
};

/** Menu PORTAL = satu item per modul (dari server: props.nav_modules). */
function portalSection(navModules = []) {
    return {
        title: 'Portal',
        items: navModules.map((module) => ({
            href: `/m/${module.code}`,
            label: module.name,
            icon: moduleIcon(module.icon),
            badge: module.ready ? null : 'Belum aktif',
            isActive: (path) => path === `/m/${module.code}`,
        })),
    };
}

/** fullBleed = isi halaman memenuhi sisa layar tanpa padding (dipakai iframe modul). */
export default function AppLayout({ title, titleIcon, subtitle, actions, fullBleed = false, children }) {
    const { url, props } = usePage();
    const path = url.split('?')[0];
    const [navOpen, setNavOpen] = useState(false);
    const [sidebarHidden, setSidebarHidden] = useState(() => {
        try {
            return window.localStorage.getItem(SIDEBAR_STORAGE_KEY) === '1';
        } catch {
            return false;
        }
    });

    const company = props.app?.company ?? 'PT. Yahata Fastener Indonesia';
    const authUser = props.auth?.user ?? null;
    const isAdmin = Boolean(authUser?.is_admin);
    const navModules = props.nav_modules ?? [];
    const sections = [portalSection(navModules), ...(isAdmin ? [ADMIN_SECTION] : [])].filter(
        (section) => section.items.length > 0,
    );

    const showQuickSwitcher = sidebarHidden && navModules.length > 1;

    const toggleSidebar = () => {
        setSidebarHidden((prev) => {
            const next = !prev;
            try {
                window.localStorage.setItem(SIDEBAR_STORAGE_KEY, next ? '1' : '0');
            } catch {
                // Abaikan jika localStorage tidak tersedia
            }

            return next;
        });
    };

    useEffect(() => setNavOpen(false), [url]);

    return (
        <div className="min-h-screen bg-slate-100 text-slate-900">
            <Head title={title} />

            {/* Top bar mobile */}
            <div className="sticky top-0 z-40 flex h-14 items-center justify-between bg-slate-900 px-4 text-white lg:hidden">
                <Brand compact />
                <button
                    type="button"
                    onClick={() => setNavOpen(true)}
                    className="rounded-md p-2 hover:bg-slate-800"
                    aria-label="Buka menu"
                >
                    <Menu className="size-5" />
                </button>
            </div>

            {navOpen && (
                <div
                    className="fixed inset-0 z-40 bg-slate-950/60 lg:hidden"
                    onClick={() => setNavOpen(false)}
                    aria-hidden="true"
                />
            )}

            <aside
                className={cn(
                    'fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-slate-900 text-slate-300 transition-transform duration-200',
                    navOpen ? 'translate-x-0' : '-translate-x-full',
                    sidebarHidden ? 'lg:-translate-x-full' : 'lg:translate-x-0',
                )}
            >
                <div className="flex h-16 items-center justify-between border-b border-slate-800 px-4">
                    <Brand />
                    <button
                        type="button"
                        onClick={() => setNavOpen(false)}
                        className="rounded-md p-1.5 hover:bg-slate-800 lg:hidden"
                        aria-label="Tutup menu"
                    >
                        <X className="size-5" />
                    </button>
                </div>

                <nav className="flex-1 space-y-6 overflow-y-auto px-3 py-5">
                    {sections.map((section) => (
                        <div key={section.title}>
                            <p className="mb-2 px-3 text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                {section.title}
                            </p>
                            <ul className="space-y-1">
                                {section.items.map(({ href, label, icon: Icon, badge, isActive }) => (
                                    <li key={href}>
                                        <Link
                                            href={href}
                                            className={cn(
                                                'flex items-center gap-3 rounded-md px-3 py-2 text-sm font-semibold transition-colors',
                                                isActive(path)
                                                    ? 'bg-blue-600 text-white shadow'
                                                    : 'hover:bg-slate-800 hover:text-white',
                                            )}
                                        >
                                            <Icon className="size-4.5 shrink-0" aria-hidden="true" />
                                            <span className="min-w-0 flex-1 truncate" title={label}>
                                                {label}
                                            </span>
                                            {badge && (
                                                <span className="shrink-0 rounded bg-slate-800 px-1.5 py-0.5 text-[10px] font-bold text-slate-400">
                                                    {badge}
                                                </span>
                                            )}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </nav>

                {authUser && (
                    <div className="border-t border-slate-800 bg-slate-950/40 px-4 py-3.5">
                        <div className="flex items-center gap-1.5">
                            <p className="truncate text-xs font-bold text-white" title={authUser.name}>
                                {authUser.name}
                            </p>
                            {isAdmin && (
                                <span className="shrink-0 rounded bg-amber-500/20 px-1.5 py-0.5 text-[10px] font-extrabold text-amber-300 uppercase">
                                    Admin
                                </span>
                            )}
                        </div>
                        <p className="truncate font-mono text-[11px] text-slate-400">NIK {authUser.nik}</p>
                        <div className="mt-2.5 flex gap-2">
                            <Link
                                href="/account/password"
                                className="flex flex-1 items-center justify-center gap-1 rounded-md border border-slate-700 px-2.5 py-1.5 text-xs font-semibold text-slate-300 transition hover:bg-slate-800 hover:text-white"
                            >
                                <KeyRound className="size-3.5" /> Password
                            </Link>
                            <button
                                type="button"
                                onClick={() => router.post('/logout')}
                                title="Keluar dari YOS"
                                className="flex flex-1 items-center justify-center gap-1 rounded-md border border-slate-700 px-2.5 py-1.5 text-xs font-semibold text-slate-300 transition hover:border-red-500/50 hover:bg-red-950/50 hover:text-red-300"
                            >
                                <LogOut className="size-3.5" /> Keluar
                            </button>
                        </div>
                    </div>
                )}

                <div className="border-t border-slate-800 px-5 py-4 text-xs text-slate-500">
                    <p className="font-semibold text-slate-400">{company}</p>
                    <p>Yahata Operation System</p>
                </div>
            </aside>

            <div
                className={cn(
                    'transition-[padding] duration-200',
                    !sidebarHidden && 'lg:pl-64',
                    fullBleed && 'flex h-[calc(100dvh-3.5rem)] flex-col lg:h-dvh',
                )}
            >
                <header className="shrink-0 border-b border-slate-200 bg-white">
                    <div
                        className={cn(
                            'flex flex-wrap items-center justify-between gap-4 px-4 sm:px-6 lg:px-8',
                            fullBleed ? 'py-2.5' : 'py-4',
                        )}
                    >
                        <div className="flex min-w-0 items-center gap-3">
                            <button
                                type="button"
                                onClick={toggleSidebar}
                                title={sidebarHidden ? 'Tampilkan sidebar' : 'Sembunyikan sidebar'}
                                aria-label={sidebarHidden ? 'Tampilkan sidebar' : 'Sembunyikan sidebar'}
                                aria-pressed={sidebarHidden}
                                className="hidden size-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 shadow-2xs transition hover:bg-slate-50 hover:text-slate-900 lg:inline-flex"
                            >
                                {sidebarHidden ? (
                                    <PanelLeftOpen className="size-4" />
                                ) : (
                                    <PanelLeftClose className="size-4" />
                                )}
                            </button>
                            <div className="min-w-0">
                                <h1 className="flex items-center gap-2.5 text-xl font-extrabold tracking-tight text-slate-900">
                                    {titleIcon}
                                    <span className="truncate">{title}</span>
                                </h1>
                                {subtitle && <p className="mt-0.5 text-sm text-slate-500">{subtitle}</p>}
                            </div>
                        </div>

                        <div className="flex min-w-0 items-center gap-3">
                            {showQuickSwitcher && (
                                <QuickModuleSwitcher modules={navModules} currentPath={path} />
                            )}
                            {actions && <div className="flex shrink-0 flex-wrap items-center gap-2">{actions}</div>}
                        </div>
                    </div>
                </header>

                {fullBleed ? (
                    <main className="flex min-h-0 flex-1 flex-col">
                        <FlashMessages className="mx-4 mt-3 mb-3 sm:mx-6 lg:mx-8" />
                        <div className="relative min-h-0 flex-1">{children}</div>
                    </main>
                ) : (
                    <main className="px-4 py-6 sm:px-6 lg:px-8">
                        <FlashMessages />
                        {children}
                    </main>
                )}
            </div>
        </div>
    );
}

/** Pill switcher ringkas untuk pindah modul dalam 1 klik saat sidebar disembunyikan. */
function QuickModuleSwitcher({ modules, currentPath }) {
    return (
        <nav
            aria-label="Pindah modul cepat"
            className="hidden max-w-xl items-center gap-1 overflow-x-auto rounded-lg border border-slate-200 bg-slate-100/80 p-1 lg:flex"
        >
            {modules.map((module) => {
                const Icon = moduleIcon(module.icon);
                const href = `/m/${module.code}`;
                const active = currentPath === href;

                return (
                    <Link
                        key={module.code}
                        href={href}
                        title={module.ready ? module.name : `${module.name} (Belum aktif)`}
                        className={cn(
                            'inline-flex shrink-0 items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-semibold transition-all',
                            active
                                ? 'bg-blue-600 text-white shadow-2xs'
                                : 'text-slate-600 hover:bg-white hover:text-slate-900',
                            !module.ready && !active && 'opacity-65',
                        )}
                    >
                        <Icon className="size-3.5 shrink-0" aria-hidden="true" />
                        <span className="max-w-36 truncate">{module.name}</span>
                    </Link>
                );
            })}
        </nav>
    );
}

function Brand({ compact = false }) {
    return (
        <Link href="/" className="flex items-center gap-3">
            <span className="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-white p-1 shadow-xs">
                <img src={logoYahata} alt="Yahata" className="size-full object-contain" />
            </span>
            <span className="leading-tight">
                <span className="block text-sm font-extrabold tracking-wider text-white">YOS</span>
                {!compact && (
                    <span className="block text-[11px] font-medium text-slate-400">Yahata Operation System</span>
                )}
            </span>
        </Link>
    );
}