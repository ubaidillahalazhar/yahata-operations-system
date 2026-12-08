import { router, useForm } from '@inertiajs/react';
import { Ban, Check, KeyRound, Pencil, Search, ShieldCheck, Trash2, UserPlus, Users } from 'lucide-react';
import { useState } from 'react';
import Modal from '@/Components/Modal';
import Pagination, { fromPaginator } from '@/Components/Pagination';
import { Button, Card, EmptyState, Field, Input, Select, cn } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';

const EMPTY_FORM = {
    nik: '',
    username: '',
    name: '',
    department: '',
    email: '',
    role: 'user',
    modules: [],
    password: '',
    password_confirmation: '',
};

export default function Index({ users, modules = [], filters = {}, currentUserId = null }) {
    const [editing, setEditing] = useState(null);
    const [formOpen, setFormOpen] = useState(false);
    const [resetting, setResetting] = useState(null);
    const [search, setSearch] = useState(filters.search ?? '');

    const form = useForm(EMPTY_FORM);
    const rows = users?.data ?? [];
    const { meta, links } = fromPaginator(users);
    const moduleName = Object.fromEntries(modules.map((module) => [module.code, module.name]));

    const openCreate = () => {
        setEditing(null);
        form.clearErrors();
        form.setData({
            ...EMPTY_FORM,
            modules: modules.filter((module) => module.is_active).map((module) => module.id),
        });
        setFormOpen(true);
    };

    const openEdit = (user) => {
        setEditing(user);
        form.clearErrors();
        form.setData({
            ...EMPTY_FORM,
            nik: user.nik,
            username: user.username ?? '',
            name: user.name,
            department: user.department ?? '',
            email: user.email ?? '',
            role: user.role,
            modules: modules.filter((module) => user.modules.includes(module.code)).map((module) => module.id),
        });
        setFormOpen(true);
    };

    const submit = (e) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => setFormOpen(false) };

        if (editing) {
            form.put(`/admin/users/${editing.id}`, options);
        } else {
            form.post('/admin/users', options);
        }
    };

    const toggleModule = (id) => {
        form.setData(
            'modules',
            form.data.modules.includes(id)
                ? form.data.modules.filter((value) => value !== id)
                : [...form.data.modules, id],
        );
    };

    const applySearch = (e) => {
        e.preventDefault();
        router.get('/admin/users', search ? { search } : {}, { preserveState: true, replace: true });
    };

    const toggleStatus = (user) => {
        const action = user.status === 'active' ? 'menonaktifkan' : 'mengaktifkan kembali';

        if (window.confirm(`Yakin ${action} akun "${user.name}"?`)) {
            router.put(`/admin/users/${user.id}/status`, {}, { preserveScroll: true });
        }
    };

    const destroy = (user) => {
        if (window.confirm(`Hapus akun "${user.name}" (NIK ${user.nik})? Riwayat aksesnya tetap tersimpan.`)) {
            router.delete(`/admin/users/${user.id}`, { preserveScroll: true });
        }
    };

    const isAdminForm = form.data.role === 'admin';

    return (
        <AppLayout
            title="Pengguna & Akses"
            subtitle="Akun login YOS (NIK/username + password) dan modul yang boleh dibuka tiap karyawan"
            actions={
                <Button onClick={openCreate} size="sm">
                    <UserPlus className="size-4" /> Tambah Akun
                </Button>
            }
        >
            <div className="mb-4 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-xs text-blue-900">
                <b>Penting:</b> akses di sini hanya &quot;membuka pintu&quot;. Agar karyawan benar-benar bisa masuk,
                admin tiap modul juga harus punya akun dengan <b>NIK yang sama</b> (role di dalam modul diatur modul itu
                sendiri).
            </div>

            <Card>
                <form
                    onSubmit={applySearch}
                    className="flex flex-wrap items-center gap-2 border-b border-slate-200 px-4 py-3"
                >
                    <div className="relative min-w-60 flex-1">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari NIK, username, nama, atau departemen"
                            className="pl-9"
                        />
                    </div>
                    <Button type="submit" variant="outline" size="md">
                        Cari
                    </Button>
                </form>

                {rows.length === 0 ? (
                    <EmptyState
                        icon={Users}
                        title="Tidak ada akun"
                        description="Tambahkan akun karyawan untuk mulai memakai YOS."
                    />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="bg-slate-800 text-[11px] font-bold tracking-wide text-white uppercase">
                                <tr>
                                    <th className="px-4 py-2.5 text-left">Karyawan</th>
                                    <th className="px-4 py-2.5 text-left">Akses modul</th>
                                    <th className="px-4 py-2.5 text-left">Status</th>
                                    <th className="px-4 py-2.5 text-left">Login terakhir</th>
                                    <th className="px-4 py-2.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {rows.map((user) => (
                                    <tr key={user.id} className="align-top hover:bg-slate-50/80">
                                        <td className="px-4 py-3">
                                            <div className="flex items-center gap-1.5">
                                                <p className="font-bold text-slate-900">{user.name}</p>
                                                {user.role === 'admin' && (
                                                    <span className="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-extrabold text-amber-800 uppercase">
                                                        Admin
                                                    </span>
                                                )}
                                            </div>
                                            <p className="font-mono text-xs text-slate-500">
                                                NIK {user.nik}
                                                {user.username && <> · @{user.username}</>}
                                            </p>
                                            {user.department && (
                                                <p className="text-xs text-slate-500">{user.department}</p>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            {user.role === 'admin' ? (
                                                <span className="inline-flex items-center gap-1 text-xs font-semibold text-slate-600">
                                                    <ShieldCheck className="size-3.5 text-amber-600" /> Semua modul
                                                </span>
                                            ) : user.modules.length === 0 ? (
                                                <span className="text-xs text-slate-400">Belum ada</span>
                                            ) : (
                                                <div className="flex flex-wrap gap-1">
                                                    {user.modules.map((code) => (
                                                        <span
                                                            key={code}
                                                            className="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-700"
                                                        >
                                                            {moduleName[code] ?? code}
                                                        </span>
                                                    ))}
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={cn(
                                                    'inline-flex rounded-full px-2 py-0.5 text-xs font-bold ring-1 ring-inset',
                                                    user.status === 'active'
                                                        ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'
                                                        : 'bg-slate-100 text-slate-600 ring-slate-500/20',
                                                )}
                                            >
                                                {user.status_label}
                                            </span>
                                            {user.must_change_password && (
                                                <p className="mt-1 text-[11px] text-amber-700">Wajib ganti password</p>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-xs whitespace-nowrap text-slate-600">
                                            {user.last_login_at ?? '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex justify-end gap-1">
                                                <IconButton title="Ubah" onClick={() => openEdit(user)}>
                                                    <Pencil className="size-4" />
                                                </IconButton>
                                                <IconButton title="Reset password" onClick={() => setResetting(user)}>
                                                    <KeyRound className="size-4" />
                                                </IconButton>
                                                {user.id !== currentUserId && (
                                                    <>
                                                        <IconButton
                                                            title={
                                                                user.status === 'active' ? 'Nonaktifkan' : 'Aktifkan'
                                                            }
                                                            onClick={() => toggleStatus(user)}
                                                        >
                                                            {user.status === 'active' ? (
                                                                <Ban className="size-4" />
                                                            ) : (
                                                                <Check className="size-4" />
                                                            )}
                                                        </IconButton>
                                                        <IconButton title="Hapus" danger onClick={() => destroy(user)}>
                                                            <Trash2 className="size-4" />
                                                        </IconButton>
                                                    </>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <Pagination meta={meta} links={links} />
            </Card>

            <Modal
                open={formOpen}
                onClose={() => setFormOpen(false)}
                title={editing ? `Ubah Akun ${editing.name}` : 'Tambah Akun YOS'}
                maxWidth="max-w-xl"
            >
                <form onSubmit={submit} className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="NIK" required error={form.errors.nik} hint="Sama persis dengan NIK di modul">
                            <Input
                                value={form.data.nik}
                                onChange={(e) => form.setData('nik', e.target.value)}
                                invalid={Boolean(form.errors.nik)}
                                className="font-mono"
                                placeholder="mis. 90011"
                            />
                        </Field>
                        <Field
                            label="Username"
                            required={!editing}
                            error={form.errors.username}
                            hint="Untuk login selain NIK. Diawali huruf, mis. budi.santoso"
                        >
                            <Input
                                value={form.data.username}
                                onChange={(e) => form.setData('username', e.target.value.toLowerCase())}
                                invalid={Boolean(form.errors.username)}
                                className="font-mono"
                                placeholder="mis. budi.santoso"
                                autoCapitalize="none"
                                autoCorrect="off"
                                spellCheck={false}
                            />
                        </Field>
                        <Field label="Nama lengkap" required error={form.errors.name}>
                            <Input
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                invalid={Boolean(form.errors.name)}
                            />
                        </Field>
                        <Field label="Departemen" error={form.errors.department}>
                            <Input
                                value={form.data.department}
                                onChange={(e) => form.setData('department', e.target.value)}
                                placeholder="mis. Production"
                            />
                        </Field>
                        <Field label="Email" error={form.errors.email} hint="Opsional">
                            <Input
                                type="email"
                                value={form.data.email}
                                onChange={(e) => form.setData('email', e.target.value)}
                                invalid={Boolean(form.errors.email)}
                            />
                        </Field>
                        <Field
                            label="Role di YOS"
                            required
                            error={form.errors.role}
                            hint={
                                isAdminForm
                                    ? 'Kelola akun, modul, dan riwayat akses'
                                    : 'Buka modul sesuai centang di bawah'
                            }
                        >
                            <Select value={form.data.role} onChange={(e) => form.setData('role', e.target.value)}>
                                <option value="user">User</option>
                                <option value="admin">Admin YOS</option>
                            </Select>
                        </Field>
                    </div>

                    <Field
                        label="Boleh membuka modul"
                        error={form.errors.modules}
                        hint={isAdminForm ? 'Admin YOS otomatis bisa membuka semua modul.' : undefined}
                    >
                        <div className="grid gap-2 sm:grid-cols-2">
                            {modules.map((module) => (
                                <label
                                    key={module.id}
                                    className={cn(
                                        'flex items-center gap-2 rounded-lg border px-3 py-2 text-sm',
                                        form.data.modules.includes(module.id)
                                            ? 'border-blue-300 bg-blue-50'
                                            : 'border-slate-200 bg-white',
                                        isAdminForm && 'opacity-60',
                                    )}
                                >
                                    <input
                                        type="checkbox"
                                        checked={isAdminForm || form.data.modules.includes(module.id)}
                                        disabled={isAdminForm}
                                        onChange={() => toggleModule(module.id)}
                                        className="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                    />
                                    <span className="font-semibold text-slate-800">{module.name}</span>
                                    {!module.is_active && (
                                        <span className="text-[11px] text-slate-400">(nonaktif)</span>
                                    )}
                                </label>
                            ))}
                        </div>
                    </Field>

                    {!editing && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Password sementara"
                                required
                                error={form.errors.password}
                                hint="Minimal 8 karakter"
                            >
                                <Input
                                    type="password"
                                    value={form.data.password}
                                    onChange={(e) => form.setData('password', e.target.value)}
                                    invalid={Boolean(form.errors.password)}
                                    autoComplete="new-password"
                                />
                            </Field>
                            <Field label="Ulangi password" required error={form.errors.password_confirmation}>
                                <Input
                                    type="password"
                                    value={form.data.password_confirmation}
                                    onChange={(e) => form.setData('password_confirmation', e.target.value)}
                                    autoComplete="new-password"
                                />
                            </Field>
                            <p className="text-xs text-slate-500 sm:col-span-2">
                                Karyawan wajib mengganti password ini saat login pertama.
                            </p>
                        </div>
                    )}

                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-4">
                        <Button variant="outline" onClick={() => setFormOpen(false)}>
                            Batal
                        </Button>
                        <Button type="submit" loading={form.processing}>
                            {editing ? 'Simpan Perubahan' : 'Buat Akun'}
                        </Button>
                    </div>
                </form>
            </Modal>

            <ResetPasswordModal user={resetting} onClose={() => setResetting(null)} />
        </AppLayout>
    );
}

function ResetPasswordModal({ user, onClose }) {
    const { data, setData, put, processing, errors, reset } = useForm({ password: '', password_confirmation: '' });

    const close = () => {
        reset();
        onClose();
    };

    const submit = (e) => {
        e.preventDefault();
        put(`/admin/users/${user.id}/password`, { preserveScroll: true, onSuccess: close });
    };

    return (
        <Modal
            open={Boolean(user)}
            onClose={close}
            title="Reset Password"
            subtitle={user ? `${user.name} · NIK ${user.nik}` : ''}
        >
            {user && (
                <form onSubmit={submit} className="space-y-4">
                    <Field label="Password sementara baru" required error={errors.password} hint="Minimal 8 karakter">
                        <Input
                            type="password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            invalid={Boolean(errors.password)}
                            autoComplete="new-password"
                        />
                    </Field>
                    <Field label="Ulangi password" required error={errors.password_confirmation}>
                        <Input
                            type="password"
                            value={data.password_confirmation}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            autoComplete="new-password"
                        />
                    </Field>
                    <p className="text-xs text-slate-500">
                        Sampaikan password ini langsung ke karyawan. Ia wajib menggantinya saat login berikutnya.
                    </p>
                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-4">
                        <Button variant="outline" onClick={close}>
                            Batal
                        </Button>
                        <Button type="submit" loading={processing}>
                            <KeyRound className="size-4" /> Reset Password
                        </Button>
                    </div>
                </form>
            )}
        </Modal>
    );
}

function IconButton({ title, danger = false, onClick, children }) {
    return (
        <button
            type="button"
            title={title}
            aria-label={title}
            onClick={onClick}
            className={cn(
                'rounded-md p-1.5 transition',
                danger
                    ? 'text-slate-500 hover:bg-red-50 hover:text-red-700'
                    : 'text-slate-500 hover:bg-slate-100 hover:text-slate-900',
            )}
        >
            {children}
        </button>
    );
}
