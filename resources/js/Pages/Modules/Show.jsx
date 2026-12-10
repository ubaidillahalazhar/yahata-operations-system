import { usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ExternalLink,
    KeyRound,
    LayoutGrid,
    LoaderCircle,
    Maximize2,
    Minimize2,
    PlugZap,
    RotateCw,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Button, Card, cn } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { moduleColor, moduleIcon } from '@/lib/moduleIcons';

/**
- Halaman modul di dalam YOS.
- - SSO siap   → dashboard ASLI modul di iframe (/open/{KODE}?embed=1 → login otomatis).
- - Belum siap → kartu status: apa yang masih harus diisi admin.
 */
export default function ModuleShow({ module, frame_url, dashboard }) {
    if (!frame_url) {
        return (
            <AppLayout title={module.name} subtitle={module.description}>
                <SetupCard module={module} dashboard={dashboard} />
            </AppLayout>
        );
    }

    return <ModuleFrame module={module} frameUrl={frame_url} />;
}

function ModuleFrame({ module, frameUrl }) {
    // Ganti key → iframe dimuat ulang dengan tiket SSO baru.
    const [frameKey, setFrameKey] = useState(0);
    const [loading, setLoading] = useState(true);
    const [isFullscreen, setIsFullscreen] = useState(false);
    const frameContainerRef = useRef(null);

    const Icon = moduleIcon(module.icon);
    const color = moduleColor(module.color);

    const reload = () => {
        setLoading(true);
        setFrameKey((key) => key + 1);
    };

    const toggleFullscreen = async () => {
        const container = frameContainerRef.current;
        if (!container) return;

        try {
            if (!document.fullscreenElement && !document.webkitFullscreenElement) {
                if (container.requestFullscreen) {
                    await container.requestFullscreen();
                } else if (container.webkitRequestFullscreen) {
                    await container.webkitRequestFullscreen();
                }
            } else if (document.exitFullscreen) {
                await document.exitFullscreen();
            } else if (document.webkitExitFullscreen) {
                await document.webkitExitFullscreen();
            }
        } catch {
            // Abaikan jika browser memblokir requestFullscreen
        }
    };

    useEffect(() => {
        const handleFullscreenChange = () => {
            const activeElement = document.fullscreenElement || document.webkitFullscreenElement;
            setIsFullscreen(Boolean(activeElement && activeElement === frameContainerRef.current));
        };

        document.addEventListener('fullscreenchange', handleFullscreenChange);
        document.addEventListener('webkitfullscreenchange', handleFullscreenChange);

        return () => {
            document.removeEventListener('fullscreenchange', handleFullscreenChange);
            document.removeEventListener('webkitfullscreenchange', handleFullscreenChange);
        };
    }, []);

    return (
        <AppLayout
            fullBleed
            title={module.name}
            titleIcon={
                <span className={cn('flex size-8 shrink-0 items-center justify-center rounded-md', color.solid)}>
                    <Icon className="size-4.5" aria-hidden="true" />
                </span>
            }
            actions={
                <>
                    <Button variant="outline" size="sm" onClick={reload} title="Muat ulang halaman modul">
                        <RotateCw className="size-4" /> Muat ulang
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={toggleFullscreen}
                        title={
                            isFullscreen
                                ? 'Keluar dari mode layar penuh (Esc)'
                                : 'Tampilkan layar penuh (cocok untuk TV / monitor andon produksi)'
                        }
                    >
                        {isFullscreen ? (
                            <>
                                <Minimize2 className="size-4" /> Keluar penuh
                            </>
                        ) : (
                            <>
                                <Maximize2 className="size-4" /> Layar penuh
                            </>
                        )}
                    </Button>
                    <Button
                        as="a"
                        href={module.open_url}
                        target="_blank"
                        rel="noopener"
                        variant="outline"
                        size="sm"
                        title={`Buka ${module.name} di tab baru (tampilan penuh)`}
                    >
                        <ExternalLink className="size-4" /> Tab baru
                    </Button>
                </>
            }
        >
            <div ref={frameContainerRef} className="group relative size-full bg-white">
                {loading && (
                    <div className="absolute inset-0 z-10 flex items-center justify-center bg-slate-100">
                        <p className="flex items-center gap-2 text-sm font-semibold text-slate-500">
                            <LoaderCircle className="size-5 animate-spin" /> Membuka {module.name}…
                        </p>
                    </div>
                )}

                {isFullscreen && (
                    <button
                        type="button"
                        onClick={toggleFullscreen}
                        title="Keluar dari mode layar penuh (Esc)"
                        className="fixed top-3 right-3 z-20 inline-flex items-center gap-1.5 rounded-lg border border-slate-700/80 bg-slate-900/80 px-3 py-1.5 text-xs font-semibold text-white opacity-0 shadow-lg backdrop-blur-xs transition-opacity group-hover:opacity-100 hover:bg-slate-900 focus:opacity-100"
                    >
                        <Minimize2 className="size-3.5" /> Keluar Layar Penuh
                    </button>
                )}

                <iframe
                    key={frameKey}
                    src={frameUrl}
                    title={module.name}
                    onLoad={() => setLoading(false)}
                    className="size-full border-0 bg-white"
                    allow="clipboard-write; fullscreen"
                />
            </div>
        </AppLayout>
    );
}

function SetupCard({ module, dashboard }) {
    const { auth } = usePage().props;
    const isAdmin = Boolean(auth?.user?.is_admin);
    const Icon = moduleIcon(module.icon);
    const color = moduleColor(module.color);

    return (
        <Card className="mx-auto max-w-2xl overflow-hidden">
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
                    {module.description && <p className="mt-0.5 text-xs text-slate-500">{module.description}</p>}
                </div>
                <span className="inline-flex h-8 shrink-0 items-center gap-1 rounded-lg border border-dashed border-slate-300 px-2.5 text-xs font-semibold text-slate-400">
                    <KeyRound className="size-3.5" /> SSO belum aktif
                </span>
            </div>

            <div className="space-y-2.5 border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                <Notice
                    icon={KeyRound}
                    title="Masuk otomatis (SSO) belum aktif"
                    text={`${module.sso_env} belum diisi di .env YOS (minimal 32 karakter). Nilainya harus sama persis dengan SSO_SECRET di .env ${module.name}.`}
                />
                <DashboardNotice dashboard={dashboard} />
                <p className="pt-1 text-xs text-slate-500">
                    {isAdmin
                        ? 'Setelah kunci diisi, jalankan ulang YOS. Menu ini akan langsung menampilkan dashboard asli modul.'
                        : 'Hubungi admin YOS untuk mengaktifkan modul ini.'}
                </p>
            </div>
        </Card>
    );
}

function DashboardNotice({ dashboard }) {
    if (dashboard === undefined) {
        return <div className="h-16 animate-pulse rounded-md bg-slate-200/70" aria-label="Memeriksa dashboard" />;
    }

    if (dashboard?.status === 'error') {
        return (
            <Notice icon={AlertTriangle} tone="error" title="Ringkasan tidak dapat dimuat" text={dashboard.message} />
        );
    }

    if (dashboard?.status === 'ok') {
        return <Notice icon={LayoutGrid} title="Dashboard tersambung" text="API ringkasan modul sudah bisa dibaca." />;
    }

    return <Notice icon={PlugZap} title="Dashboard belum tersambung" text={dashboard?.message} />;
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