import { router } from '@inertiajs/react';
import { Filter, History, X } from 'lucide-react';
import { useState } from 'react';
import Pagination, { fromPaginator } from '@/Components/Pagination';
import { Button, Card, EmptyState, Field, Input, Select, cn } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';

const EVENT_STYLES = {
    login: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    logout: 'bg-slate-100 text-slate-600 ring-slate-500/20',
    login_failed: 'bg-red-50 text-red-700 ring-red-600/20',
    open_module: 'bg-blue-50 text-blue-700 ring-blue-600/20',
    open_module_denied: 'bg-amber-50 text-amber-800 ring-amber-600/20',
};

const EMPTY_FILTERS = { event: '', module: '', date_from: '', date_to: '', search: '' };

export default function Index({ logs, filters = {}, events = [], modules = [] }) {
    const [values, setValues] = useState({ ...EMPTY_FILTERS, ...filters });
    const rows = logs?.data ?? [];
    const { meta, links } = fromPaginator(logs);
    const hasFilter = Object.values(filters ?? {}).some(Boolean);

    const set = (key) => (e) => setValues((prev) => ({ ...prev, [key]: e.target.value }));

    const apply = (e) => {
        e.preventDefault();
        const query = Object.fromEntries(Object.entries(values).filter(([, value]) => value));
        router.get('/admin/access-logs', query, { preserveState: true, replace: true });
    };

    const clear = () => {
        setValues(EMPTY_FILTERS);
        router.get('/admin/access-logs', {}, { replace: true });
    };

    return (
        <AppLayout
            title="Riwayat Akses"
            subtitle="Login, keluar, dan buka modul lewat SSO. Password & tiket tidak pernah dicatat."
        >
            <Card>
                <form
                    onSubmit={apply}
                    className="grid gap-3 border-b border-slate-200 px-4 py-4 sm:grid-cols-2 lg:grid-cols-6"
                >
                    <Field label="Kejadian">
                        <Select value={values.event} onChange={set('event')}>
                            <option value="">Semua</option>
                            {events.map((event) => (
                                <option key={event.value} value={event.value}>
                                    {event.label}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    <Field label="Modul">
                        <Select value={values.module} onChange={set('module')}>
                            <option value="">Semua</option>
                            {modules.map((module) => (
                                <option key={module.code} value={module.code}>
                                    {module.name}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    <Field label="Dari tanggal">
                        <Input type="date" value={values.date_from} onChange={set('date_from')} />
                    </Field>
                    <Field label="Sampai tanggal">
                        <Input type="date" value={values.date_to} onChange={set('date_to')} />
                    </Field>
                    <Field label="Cari">
                        <Input value={values.search} onChange={set('search')} placeholder="NIK, nama, IP" />
                    </Field>
                    <div className="flex items-end gap-2">
                        <Button type="submit" className="flex-1">
                            <Filter className="size-4" /> Terapkan
                        </Button>
                        {hasFilter && (
                            <Button variant="outline" onClick={clear} title="Hapus filter">
                                <X className="size-4" />
                            </Button>
                        )}
                    </div>
                </form>

                {rows.length === 0 ? (
                    <EmptyState
                        icon={History}
                        title="Belum ada riwayat"
                        description="Riwayat muncul setelah ada yang login atau membuka modul."
                    />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="bg-slate-800 text-[11px] font-bold tracking-wide text-white uppercase">
                                <tr>
                                    <th className="px-4 py-2.5 text-left">Waktu</th>
                                    <th className="px-4 py-2.5 text-left">Kejadian</th>
                                    <th className="px-4 py-2.5 text-left">Karyawan</th>
                                    <th className="px-4 py-2.5 text-left">Modul</th>
                                    <th className="px-4 py-2.5 text-left">IP</th>
                                    <th className="px-4 py-2.5 text-left">Catatan</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {rows.map((log) => (
                                    <tr key={log.id} className="align-top hover:bg-slate-50/80">
                                        <td className="px-4 py-2.5 font-mono text-xs whitespace-nowrap text-slate-600">
                                            {log.created_at}
                                        </td>
                                        <td className="px-4 py-2.5">
                                            <span
                                                className={cn(
                                                    'inline-flex rounded-full px-2 py-0.5 text-xs font-bold whitespace-nowrap ring-1 ring-inset',
                                                    EVENT_STYLES[log.event] ?? EVENT_STYLES.logout,
                                                )}
                                            >
                                                {log.event_label}
                                            </span>
                                        </td>
                                        <td className="px-4 py-2.5">
                                            <p className="font-semibold text-slate-900">{log.user ?? '—'}</p>
                                            {log.nik && (
                                                <p className="font-mono text-xs text-slate-500">NIK {log.nik}</p>
                                            )}
                                        </td>
                                        <td className="px-4 py-2.5 text-slate-700">{log.module ?? '—'}</td>
                                        <td
                                            className="px-4 py-2.5 font-mono text-xs text-slate-600"
                                            title={log.user_agent ?? ''}
                                        >
                                            {log.ip_address ?? '—'}
                                        </td>
                                        <td className="px-4 py-2.5 text-xs text-slate-600">{log.note ?? ''}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <Pagination meta={meta} links={links} />
            </Card>
        </AppLayout>
    );
}
