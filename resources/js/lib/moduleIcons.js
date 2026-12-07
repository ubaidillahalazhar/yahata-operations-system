import {
    Activity,
    Boxes,
    ClipboardCheck,
    Cog,
    Factory,
    Gauge,
    HardHat,
    LayoutGrid,
    ShieldCheck,
    Wrench,
} from 'lucide-react';

/** Harus sama dengan Module::ICONS di app/Models/Module.php. */
export const MODULE_ICONS = {
    LayoutGrid,
    Wrench,
    Factory,
    Cog,
    Activity,
    Gauge,
    ShieldCheck,
    HardHat,
    ClipboardCheck,
    Boxes,
};

export function moduleIcon(name) {
    return MODULE_ICONS[name] ?? LayoutGrid;
}

/**
 * Warna aksen modul. Ditulis lengkap (bukan dirangkai) agar Tailwind ikut membuat kelasnya.
 * Harus sama dengan Module::COLORS.
 */
export const MODULE_COLORS = {
    blue: { label: 'Biru', solid: 'bg-blue-600 text-white', soft: 'bg-blue-50 text-blue-700', bar: 'bg-blue-600' },
    emerald: {
        label: 'Hijau',
        solid: 'bg-emerald-600 text-white',
        soft: 'bg-emerald-50 text-emerald-700',
        bar: 'bg-emerald-600',
    },
    amber: {
        label: 'Kuning',
        solid: 'bg-amber-500 text-white',
        soft: 'bg-amber-50 text-amber-800',
        bar: 'bg-amber-500',
    },
    red: { label: 'Merah', solid: 'bg-red-600 text-white', soft: 'bg-red-50 text-red-700', bar: 'bg-red-600' },
    violet: {
        label: 'Ungu',
        solid: 'bg-violet-600 text-white',
        soft: 'bg-violet-50 text-violet-700',
        bar: 'bg-violet-600',
    },
    slate: {
        label: 'Abu-abu',
        solid: 'bg-slate-700 text-white',
        soft: 'bg-slate-100 text-slate-700',
        bar: 'bg-slate-700',
    },
};

export function moduleColor(name) {
    return MODULE_COLORS[name] ?? MODULE_COLORS.blue;
}

/** Warna angka KPI (tone dari server: blue | red | amber | emerald | slate). */
export const KPI_TONES = {
    blue: { border: 'border-l-blue-600', value: 'text-slate-900' },
    red: { border: 'border-l-red-600', value: 'text-red-700' },
    amber: { border: 'border-l-amber-400', value: 'text-amber-700' },
    emerald: { border: 'border-l-emerald-600', value: 'text-emerald-700' },
    slate: { border: 'border-l-slate-400', value: 'text-slate-900' },
};
