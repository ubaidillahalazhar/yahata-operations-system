import { router, useForm } from '@inertiajs/react';
import { CheckCircle2, CircleSlash, Info, Pencil, Plug, Plus, Trash2, Users, XCircle } from 'lucide-react';
import { useState } from 'react';
import Modal from '@/Components/Modal';
import { Button, Card, EmptyState, Field, Input, Select, Textarea, cn } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { MODULE_COLORS, moduleColor, moduleIcon } from '@/lib/moduleIcons';

export default function Index({ modules = [], icons = [], colors = [], defaults = {} }) {
    const [editing, setEditing] = useState(null);
    const [formOpen, setFormOpen] = useState(false);
    const [testing, setTesting] = useState(null);

    const emptyForm = {
        code: '',
        name: '',
        description: '',
        app_url: 'http://',
        sso_path: defaults.sso_path ?? '/sso#tiket={tiket}',
        dashboard_path: defaults.dashboard_path ?? '',
        icon: icons[0] ?? 'LayoutGrid',
        color: colors[0] ?? 'blue',
        sort_order: (modules.length + 1) * 10,
        is_active: true,
    };

    const form = useForm(emptyForm);

    const openCreate = () => {
        setEditing(null);
        form.clearErrors();
        form.setData(emptyForm);
        setFormOpen(true);
    };

    const openEdit = (module) => {
        setEditing(module);
        form.clearErrors();
        form.setData({
            code: module.code,
            name: module.name,
            description: module.description ?? '',
            app_url: module.app_url,
            sso_path: module.sso_path,
            dashboard_path: module.dashboard_path ?? '',
            icon: module.icon,
            color: module.color,
            sort_order: module.sort_order,
            is_active: module.is_active,
        });
        setFormOpen(true);
    };

    const submit = (e) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => setFormOpen(false) };

        if (editing) {
            form.put(`/admin/modules/${editing.code}`, options);
        } else {
            form.post('/admin/modules', options);
        }
    };

    const testConnection = (module) => {
        router.post(
            `/admin/modules/${module.code}/test`,
            {},
            { preserveScroll: true, onStart: () => setTesting(module.code), onFinish: () => setTesting(null) },
        );
    };

    const destroy = (module) => {
        if (window.confirm(`Hapus modul ${module.name} dari YOS? Akses user ke modul ini ikut hilang.`)) {
            router.delete(`/admin/modules/${module.code}`, { preserveScroll: true });
        }
    };

    const PreviewIcon = moduleIcon(form.data.icon);

    return (
        <AppLayout
            title="Modul"
            subtitle="Sistem yang tergabung di YOS: alamat, pintu SSO, dan API ringkasan dashboard"
            actions={
                <Button onClick={openCreate} size="sm">
                    <Plus className="size-4" /> Tambah Modul
                </Button>
            }
        >
            <div className="mb-5 flex gap-3 rounded-lg border border-slate-200 bg-white px-4 py-3 text-xs text-slate-600 shadow-sm">
                <Info className="mt-0.5 size-4 shrink-0 text-blue-600" />
                <div className="space-y-1">
                    <p>
                        Kunci rahasia <b>tidak</b> disimpan di halaman ini. Isi di file <code>.env</code> YOS per kode
                        modul, lalu jalankan <code>php artisan config:clear</code>:
                    </p>
                    <p className="font-mono text-[11px] text-slate-700">
                        SSO_SECRET_&lt;KODE&gt; = SSO_SECRET modul · API_KEY_&lt;KODE&gt; = SUPERAPPS_API_KEY modul
                    </p>
                    <p>
                        Buat kunci acak dengan <code>php artisan yos:kunci</code>. Panduan lengkap:{' '}
                        <code>docs/INTEGRASI-MODUL.md</code>.
                    </p>
                </div>
            </div>

            {modules.length === 0 ? (
                <Card>
                    <EmptyState
                        icon={Plug}
                        title="Belum ada modul"
                        description="Tambahkan Machine Activity, Tooling, dan Safety Patrol."
                    />
                </Card>
            ) : (
                <div className="grid gap-5 lg:grid-cols-2">
                    {modules.map((module) => (
                        <ModuleCard
                            key={module.id}
                            module={module}
                            testing={testing === module.code}
                            onEdit={() => openEdit(module)}
                            onTest={() => testConnection(module)}
                            onDelete={() => destroy(module)}
                        />
                    ))}
                </div>
            )}

            <Modal
                open={formOpen}
                onClose={() => setFormOpen(false)}
                title={editing ? `Ubah Modul ${editing.name}` : 'Tambah Modul'}
                maxWidth="max-w-2xl"
            >
                <form onSubmit={submit} className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field
                            label="Kode"
                            required
                            error={form.errors.code}
                            hint={editing ? 'Kode tidak bisa diubah' : 'Huruf besar, mis. TOOLING'}
                        >
                            <Input
                                value={form.data.code}
                                onChange={(e) =>
                                    form.setData('code', e.target.value.toUpperCase().replace(/[^A-Z0-9_]/g, ''))
                                }
                                disabled={Boolean(editing)}
                                invalid={Boolean(form.errors.code)}
                                className="font-mono"
                                maxLength={30}
                            />
                        </Field>
                        <Field label="Nama modul" required error={form.errors.name} className="sm:col-span-2">
                            <Input
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                invalid={Boolean(form.errors.name)}
                                placeholder="mis. Safety Patrol"
                            />
                        </Field>
                    </div>

                    <Field label="Deskripsi singkat" error={form.errors.description}>
                        <Textarea
                            rows={2}
                            value={form.data.description}
                            onChange={(e) => form.setData('description', e.target.value)}
                            maxLength={255}
                        />
                    </Field>

                    <Field
                        label="Alamat web modul"
                        required
                        error={form.errors.app_url}
                        hint="Sama dengan APP_URL di .env modul, mis. http://192.168.1.10:8000"
                    >
                        <Input
                            value={form.data.app_url}
                            onChange={(e) => form.setData('app_url', e.target.value)}
                            invalid={Boolean(form.errors.app_url)}
                            className="font-mono"
                        />
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Path SSO"
                            required
                            error={form.errors.sso_path}
                            hint="{tiket} diganti tiket asli saat tombol Buka diklik"
                        >
                            <Input
                                value={form.data.sso_path}
                                onChange={(e) => form.setData('sso_path', e.target.value)}
                                invalid={Boolean(form.errors.sso_path)}
                                className="font-mono"
                            />
                        </Field>
                        <Field
                            label="Path API ringkasan"
                            error={form.errors.dashboard_path}
                            hint="Kosongkan bila modul belum punya API ringkasan"
                        >
                            <Input
                                value={form.data.dashboard_path}
                                onChange={(e) => form.setData('dashboard_path', e.target.value)}
                                invalid={Boolean(form.errors.dashboard_path)}
                                className="font-mono"
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-4">
                        <Field label="Ikon" error={form.errors.icon}>
                            <Select value={form.data.icon} onChange={(e) => form.setData('icon', e.target.value)}>
                                {icons.map((icon) => (
                                    <option key={icon} value={icon}>
                                        {icon}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Field label="Warna" error={form.errors.color}>
                            <Select value={form.data.color} onChange={(e) => form.setData('color', e.target.value)}>
                                {colors.map((color) => (
                                    <option key={color} value={color}>
                                        {MODULE_COLORS[color]?.label ?? color}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Field label="Urutan" error={form.errors.sort_order}>
                            <Input
                                type="number"
                                min={0}
                                max={999}
                                value={form.data.sort_order}
                                onChange={(e) => form.setData('sort_order', e.target.value)}
                            />
                        </Field>
                        <Field label="Pratinjau">
                            <span
                                className={cn(
                                    'flex size-10 items-center justify-center rounded-lg',
                                    moduleColor(form.data.color).solid,
                                )}
                            >
                                <PreviewIcon className="size-5" />
                            </span>
                        </Field>
                    </div>

                    <label className="flex items-center gap-2 text-sm font-semibold text-slate-700">
                        <input
                            type="checkbox"
                            checked={form.data.is_active}
                            onChange={(e) => form.setData('is_active', e.target.checked)}
                            className="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        />
                        Modul aktif (tampil di beranda)
                    </label>

                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-4">
                        <Button variant="outline" onClick={() => setFormOpen(false)}>
                            Batal
                        </Button>
                        <Button type="submit" loading={form.processing}>
                            {editing ? 'Simpan Perubahan' : 'Tambah Modul'}
                        </Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}

function ModuleCard({ module, testing, onEdit, onTest, onDelete }) {
    const Icon = moduleIcon(module.icon);
    const color = moduleColor(module.color);

    return (
        <Card className={cn('overflow-hidden', !module.is_active && 'opacity-70')}>
            <div className="flex items-start gap-3 px-5 pt-4 pb-3">
                <span className={cn('flex size-11 shrink-0 items-center justify-center rounded-lg', color.solid)}>
                    <Icon className="size-6" />
                </span>
                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <h2 className="text-base font-extrabold text-slate-900">{module.name}</h2>
                        <span className="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-500">
                            {module.code}
                        </span>
                        {!module.is_active && (
                            <span className="inline-flex items-center gap-1 rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-bold text-slate-600 uppercase">
                                <CircleSlash className="size-3" /> Nonaktif
                            </span>
                        )}
                    </div>
                    {module.description && <p className="mt-0.5 text-xs text-slate-500">{module.description}</p>}
                    <p className="mt-1 inline-flex items-center gap-1 text-xs text-slate-500">
                        <Users className="size-3.5" /> {module.users_count} user diberi akses (admin selalu bisa)
                    </p>
                </div>
            </div>

            <dl className="space-y-2 border-t border-slate-100 bg-slate-50/60 px-5 py-4 text-xs">
                <Row label="Alamat">
                    <span className="font-mono break-all text-slate-800">{module.app_url}</span>
                </Row>
                <Row label="Pintu SSO">
                    <KeyStatus ok={module.sso_configured} env={module.sso_env} />
                    <p className="mt-0.5 font-mono break-all text-slate-500">{module.example_launch_url}</p>
                </Row>
                <Row label="API ringkasan">
                    {module.dashboard_url ? (
                        <>
                            <KeyStatus ok={module.api_configured} env={module.api_env} />
                            <p className="mt-0.5 font-mono break-all text-slate-500">{module.dashboard_url}</p>
                        </>
                    ) : (
                        <span className="text-slate-400">Tidak dipakai</span>
                    )}
                </Row>
            </dl>

            <div className="flex flex-wrap justify-end gap-2 border-t border-slate-100 px-5 py-3">
                <Button
                    variant="ghost"
                    size="sm"
                    onClick={onDelete}
                    className="mr-auto text-red-600 hover:bg-red-50 hover:text-red-700"
                >
                    <Trash2 className="size-4" /> Hapus
                </Button>
                {module.dashboard_url && (
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={onTest}
                        loading={testing}
                        disabled={!module.api_configured}
                    >
                        {!testing && <Plug className="size-4" />} Tes koneksi
                    </Button>
                )}
                <Button variant="dark" size="sm" onClick={onEdit}>
                    <Pencil className="size-4" /> Ubah
                </Button>
            </div>
        </Card>
    );
}

function Row({ label, children }) {
    return (
        <div className="grid grid-cols-[96px_1fr] gap-2">
            <dt className="font-bold text-slate-500">{label}</dt>
            <dd className="min-w-0">{children}</dd>
        </div>
    );
}

function KeyStatus({ ok, env }) {
    return ok ? (
        <span className="inline-flex items-center gap-1 font-semibold text-emerald-700">
            <CheckCircle2 className="size-3.5" /> {env} terisi
        </span>
    ) : (
        <span className="inline-flex items-center gap-1 font-semibold text-red-700">
            <XCircle className="size-3.5" /> {env} belum diisi di .env YOS
        </span>
    );
}
