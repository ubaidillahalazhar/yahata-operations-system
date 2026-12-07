import { router, usePage, usePoll } from '@inertiajs/react';
import {
    AlertTriangle,
    ExternalLink,
    KeyRound,
    LayoutGrid,
    Lock,
    PlugZap,
    RefreshCw,
    TriangleAlert,
} from 'lucide-react';
import { useState } from 'react';
import { Button, Card, EmptyState, cn } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { formatInt } from '@/lib/format';
import { KPI_TONES, moduleColor, moduleIcon } from '@/lib/moduleIcons';

/** Angka dashboard diperbarui otomatis tiap 5 menit (memakai cache server, tidak membebani modul). */
const AUTO_REFRESH_MS = 5 * 60 * 1000;

export default function Portal({ modules = [], dashboards }) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [refreshing, setRefreshing] = useState(false);
    const loaded = dashboards !== undefined;

    usePoll(AUTO_REFRESH_MS, { only: ['dashboards'] });

    const refresh = () => {
        router.reload({
            only: ['dashboards'],
            headers: { 'X-YOS-Fresh': '1' },
            onStart: () => setRefreshing(true),
            onFinish: () => setRefreshing(false),
        });
    };

    const attention = loaded
        ? modules
              .map((module) => ({ module, count: dashboards?.[module.code]?.attention ?? 0 }))
              .filter(({ count }) => count > 0)
        : [];

    return (
        <AppLayout
            title="Beranda"
            subtitle={user ? `Selamat datang, ${user.name}` : undefined}
            actions={
                modules.length > 0 && (
                    <Button variant="outline" size="sm" onClick={refresh} loading={refreshing} disabled={!loaded}>
                        {!refreshing && <RefreshCw className="size-4" />} Perbarui angka
                    </Button>
                )
            }
        >
            {modules.length === 0 ? (
                <Card>
                    <EmptyState
                        icon={Lock}
                        title="Belum ada modul yang bisa Anda buka"
                        description="Minta admin YOS memberi akses modul ke akun Anda (menu Pengguna & Akses)."
                    />
                </Card>
            ) : (
                <>
                    {attention.length > 0 && (
                        <div className="mb-5 flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                            <TriangleAlert className="mt-0.5 size-5 shrink-0 text-red-600" aria-hidden="true" />
                            <p>
                                <b>Perlu perhatian: </b>
                                {attention
                                    .map(({ module, count }) => `${module.name} (${count} angka merah)`)
                                    .join(' · ')}
                            </p>
                        </div>
                    )}

                    <div className="grid items-start gap-5 md:grid-cols-2 2xl:grid-cols-3">
                        {modules.map((module) => (
                            <ModulePanel
                                key={module.code}
                                module={module}
                                dashboard={dashboards?.[module.code]}
                                loaded={loaded}
                            />
                        ))}
                    </div>
                </>
            )}
        </AppLayout>
    );
}

function ModulePanel({ module, dashboard, loaded }) {
    const Icon = moduleIcon(module.icon);
    const color = moduleColor(module.color);

    return (
        <Card className="flex flex-col overflow-hidden">
            <div className={cn('h-1.5', color.bar)} aria-hidden="true" />

            <div className="flex items-start gap-3 px-5 pt-4 pb-3">
                <span className={cn('flex size-11 shrink-0 items-center justify-center rounded-lg', color.solid)}>
                    <Icon className="size-6" aria-hidden="true" />
                </span>
                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                        <h2 className="text-base leading-tight font-extrabold text-slate-900">{module.name}</h2>
                        <span className="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-500">
                            {module.code}
                        </span>
                    </div>
                    {module.description && (
                        <p className="mt-0.5 line-clamp-2 text-xs text-slate-500">{module.description}</p>
                    )}
                </div>
                {module.sso_ready ? (
                    <Button
                        as="a"
                        href={module.open_url}
                        target="_blank"
                        rel="noopener"
                        size="sm"
                        className="shrink-0"
                        title={`Buka ${module.name} di tab baru (langsung masuk)`}
                    >
                        Buka <ExternalLink className="size-3.5" />
                    </Button>
                ) : (
                    <span
                        className="inline-flex h-8 shrink-0 items-center gap-1 rounded-lg border border-dashed border-slate-300 px-2.5 text-xs font-semibold text-slate-400"
                        title="Admin belum mengisi kunci SSO modul ini di .env YOS"
                    >
                        <KeyRound className="size-3.5" /> SSO belum aktif
                    </span>
                )}
            </div>

            <div className="flex-1 border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                {!loaded ? <KpiSkeleton /> : <DashboardBody dashboard={dashboard} />}
            </div>

            {loaded && dashboard?.fetched_at && dashboard.status === 'ok' && (
                <p className="border-t border-slate-100 px-5 py-2 text-[11px] text-slate-400">
                    Angka per {formatTime(dashboard.fetched_at)}
                </p>
            )}
        </Card>
    );
}

function DashboardBody({ dashboard }) {
    if (!dashboard) {
        return <Notice icon={LayoutGrid} text="Ringkasan belum tersedia." />;
    }

    if (dashboard.status === 'error') {
        return (
            <Notice icon={AlertTriangle} tone="error" title="Ringkasan tidak dapat dimuat" text={dashboard.message} />
        );
    }

    if (dashboard.status !== 'ok') {
        return <Notice icon={PlugZap} title="Dashboard belum tersambung" text={dashboard.message} />;
    }

    if (dashboard.kpis.length === 0) {
        return <Notice icon={LayoutGrid} text={dashboard.message ?? 'Belum ada angka ringkasan.'} />;
    }

    return (
        <div className="grid grid-cols-2 gap-2.5">
            {dashboard.kpis.map((kpi) => (
                <KpiTile key={kpi.key} kpi={kpi} />
            ))}
        </div>
    );
}

function KpiTile({ kpi }) {
    const tone = KPI_TONES[kpi.tone] ?? KPI_TONES.slate;
    const value = typeof kpi.value === 'number' ? formatInt(kpi.value) : kpi.value;

    return (
        <div className={cn('rounded-md border border-l-4 border-slate-200 bg-white px-3 py-2.5', tone.border)}>
            <p className="truncate text-[11px] font-bold tracking-wide text-slate-500 uppercase" title={kpi.label}>
                {kpi.label}
            </p>
            <p className={cn('mt-0.5 text-2xl font-extrabold tabular-nums', tone.value)}>{value}</p>
            {kpi.hint && (
                <p className="mt-0.5 truncate text-[11px] text-slate-500" title={kpi.hint}>
                    {kpi.hint}
                </p>
            )}
        </div>
    );
}

function Notice({ icon: Icon, title, text, tone = 'muted' }) {
    return (
        <div
            className={cn(
                'flex items-start gap-2.5 rounded-md px-3 py-3 text-xs',
                tone === 'error' ? 'bg-red-50 text-red-800' : 'bg-white text-slate-600 ring-1 ring-slate-200',
            )}
        >
            <Icon className={cn('mt-0.5 size-4 shrink-0', tone === 'error' ? 'text-red-600' : 'text-slate-400')} />
            <div>
                {title && <p className="font-bold">{title}</p>}
                {text && <p className={cn(title && 'mt-0.5')}>{text}</p>}
            </div>
        </div>
    );
}

function KpiSkeleton() {
    return (
        <div className="grid grid-cols-2 gap-2.5" aria-label="Memuat ringkasan">
            {[0, 1, 2, 3].map((item) => (
                <div key={item} className="h-[74px] animate-pulse rounded-md bg-slate-200/70" />
            ))}
        </div>
    );
}

function formatTime(iso) {
    const date = new Date(iso);

    return Number.isNaN(date.getTime())
        ? '—'
        : date.toLocaleString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
}
