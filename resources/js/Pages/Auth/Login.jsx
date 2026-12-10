import { Head, useForm } from '@inertiajs/react';
import { AlertTriangle, Eye, EyeOff, Factory, KeyRound, LogIn, ShieldCheck, Wrench } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import FlashMessages from '@/Components/FlashMessages';
import { Button, Card, Field, Input } from '@/Components/ui';
import logoYahata from '@/assets/logo-yahata.jpeg';

const MODULES = [
    { icon: Factory, label: 'Machine', description: 'Machine Activity' },
    { icon: Wrench, label: 'Tooling', description: 'Tooling Management' },
    { icon: ShieldCheck, label: 'Safety', description: 'Safety Patrol' },
];

const GRID_SIZE = 32;
const DIRS = [
    { dx: 1, dy: 0 },
    { dx: 0, dy: 1 },
    { dx: -1, dy: 0 },
    { dx: 0, dy: -1 },
];

function GridWormsCanvas() {
    const canvasRef = useRef(null);

    useEffect(() => {
        const canvas = canvasRef.current;
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        let width = 0;
        let height = 0;
        let dpr = 1;
        let animationFrameId = 0;
        let lastTime = performance.now();

        const createWorm = () => {
            const cols = Math.max(4, Math.floor(width / GRID_SIZE));
            const rows = Math.max(4, Math.floor(height / GRID_SIZE));
            const col = Math.floor(Math.random() * cols);
            const row = Math.floor(Math.random() * rows);
            const dir = Math.floor(Math.random() * 4);
            const x = col * GRID_SIZE;
            const y = row * GRID_SIZE;

            return {
                x,
                y,
                dir,
                nextX: x + DIRS[dir].dx * GRID_SIZE,
                nextY: y + DIRS[dir].dy * GRID_SIZE,
                corners: [{ x, y }],
                maxLength: GRID_SIZE * (2.4 + Math.random() * 2.4),
                speed: 64 + Math.random() * 52,
                opacity: 0.5 + Math.random() * 0.4,
            };
        };

        let worms = [];

        const resize = () => {
            const parent = canvas.parentElement;
            if (!parent) return;
            width = parent.clientWidth;
            height = parent.clientHeight;
            dpr = Math.min(window.devicePixelRatio || 1, 2);

            canvas.width = Math.floor(width * dpr);
            canvas.height = Math.floor(height * dpr);
            canvas.style.width = `${width}px`;
            canvas.style.height = `${height}px`;

            const targetCount = Math.max(24, Math.min(68, Math.floor((width * height) / 21000)));
            if (worms.length < targetCount) {
                const needed = targetCount - worms.length;
                worms.push(...Array.from({ length: needed }, createWorm));
            } else if (worms.length > targetCount) {
                worms.length = targetCount;
            }
        };

        resize();
        window.addEventListener('resize', resize);

        const pickNextDirection = (worm) => {
            const candidates = [
                worm.dir,
                (worm.dir + 1) % 4,
                (worm.dir + 3) % 4,
            ];

            const valid = candidates.filter((d) => {
                const nx = worm.x + DIRS[d].dx * GRID_SIZE;
                const ny = worm.y + DIRS[d].dy * GRID_SIZE;
                return nx >= -GRID_SIZE && nx <= width + GRID_SIZE && ny >= -GRID_SIZE && ny <= height + GRID_SIZE;
            });

            if (valid.length === 0) {
                return (worm.dir + 2) % 4;
            }

            // Lebih sering berbelok 90 derajat agar tampak menggeliat mengikuti kotak grid
            const turns = valid.filter((d) => d !== worm.dir);
            if (turns.length > 0 && (Math.random() < 0.62 || !valid.includes(worm.dir))) {
                return turns[Math.floor(Math.random() * turns.length)];
            }

            return worm.dir;
        };

        const updateWorm = (worm, dt) => {
            let remainingMove = worm.speed * dt;

            while (remainingMove > 0) {
                const dx = worm.nextX - worm.x;
                const dy = worm.nextY - worm.y;
                const distToNode = Math.hypot(dx, dy);

                if (distToNode <= 0.001) {
                    worm.x = worm.nextX;
                    worm.y = worm.nextY;
                    worm.corners.push({ x: worm.x, y: worm.y });
                    worm.dir = pickNextDirection(worm);
                    worm.nextX = worm.x + DIRS[worm.dir].dx * GRID_SIZE;
                    worm.nextY = worm.y + DIRS[worm.dir].dy * GRID_SIZE;
                    continue;
                }

                if (remainingMove < distToNode) {
                    worm.x += (dx / distToNode) * remainingMove;
                    worm.y += (dy / distToNode) * remainingMove;
                    remainingMove = 0;
                } else {
                    worm.x = worm.nextX;
                    worm.y = worm.nextY;
                    remainingMove -= distToNode;
                    worm.corners.push({ x: worm.x, y: worm.y });
                    worm.dir = pickNextDirection(worm);
                    worm.nextX = worm.x + DIRS[worm.dir].dx * GRID_SIZE;
                    worm.nextY = worm.y + DIRS[worm.dir].dy * GRID_SIZE;
                }
            }

            // Pangkas ekor agar panjang garis putih tetap konsisten dan halus di setiap tikungan
            const poly = [...worm.corners, { x: worm.x, y: worm.y }];
            let accumulated = 0;
            const trimmed = [{ x: worm.x, y: worm.y }];

            for (let i = poly.length - 1; i > 0; i--) {
                const p1 = poly[i];
                const p0 = poly[i - 1];
                const segLen = Math.hypot(p1.x - p0.x, p1.y - p0.y);

                if (accumulated + segLen >= worm.maxLength) {
                    const need = worm.maxLength - accumulated;
                    const ratio = segLen > 0 ? need / segLen : 0;
                    trimmed.unshift({
                        x: p1.x + (p0.x - p1.x) * ratio,
                        y: p1.y + (p0.y - p1.y) * ratio,
                    });
                    break;
                }

                trimmed.unshift(p0);
                accumulated += segLen;
            }

            worm.corners = trimmed.slice(0, -1);
            return trimmed;
        };

        const render = (now) => {
            const dt = Math.min((now - lastTime) / 1000, 0.05);
            lastTime = now;

            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.clearRect(0, 0, width, height);
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';

            for (const worm of worms) {
                const points = updateWorm(worm, dt);
                if (points.length < 2) continue;

                const segCount = points.length - 1;
                for (let i = 0; i < segCount; i++) {
                    const progress = (i + 1) / segCount;
                    const alpha = Math.pow(progress, 1.6) * worm.opacity;

                    ctx.beginPath();
                    ctx.moveTo(points[i].x, points[i].y);
                    ctx.lineTo(points[i + 1].x, points[i + 1].y);
                    ctx.strokeStyle = `rgba(255, 255, 255, ${alpha.toFixed(3)})`;
                    ctx.lineWidth = 1.2 + progress * 0.6;
                    ctx.stroke();
                }

                const head = points[points.length - 1];
                ctx.fillStyle = `rgba(255, 255, 255, ${(worm.opacity * 0.25).toFixed(3)})`;
                ctx.beginPath();
                ctx.arc(head.x, head.y, 3.4, 0, Math.PI * 2);
                ctx.fill();

                ctx.fillStyle = `rgba(255, 255, 255, ${Math.min(1, worm.opacity + 0.15).toFixed(3)})`;
                ctx.beginPath();
                ctx.arc(head.x, head.y, 1.6, 0, Math.PI * 2);
                ctx.fill();
            }

            animationFrameId = window.requestAnimationFrame(render);
        };

        animationFrameId = window.requestAnimationFrame(render);

        return () => {
            window.cancelAnimationFrame(animationFrameId);
            window.removeEventListener('resize', resize);
        };
    }, []);

    return (
        <canvas
            ref={canvasRef}
            aria-hidden="true"
            className="pointer-events-none absolute inset-0 mask-[radial-gradient(ellipse_82%_75%_at_50%_45%,#000_58%,transparent_100%)]"
        />
    );
}

export default function Login() {
    const [showPassword, setShowPassword] = useState(false);
    const [capsLockOn, setCapsLockOn] = useState(false);
    const [mounted, setMounted] = useState(false);

    const { data, setData, post, processing, errors } = useForm({
        login: '',
        password: '',
        remember: false,
    });

    useEffect(() => {
        const frame = window.requestAnimationFrame(() => setMounted(true));
        return () => window.cancelAnimationFrame(frame);
    }, []);

    const handlePasswordKeyState = (e) => {
        if (typeof e.getModifierState === 'function') {
            setCapsLockOn(e.getModifierState('CapsLock'));
        }
    };

    const submit = (e) => {
        e.preventDefault();
        post('/login', { onFinish: () => setData('password', '') });
    };

    return (
        <div className="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-slate-900 px-4 py-10">
            <Head title="Login" />

            {/* Pola grid geometris tipis & garis putih bergerak di sepanjang grid */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 bg-[linear-gradient(to_right,rgba(148,163,184,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(148,163,184,0.06)_1px,transparent_1px)] bg-size-[32px_32px] mask-[radial-gradient(ellipse_82%_75%_at_50%_45%,#000_58%,transparent_100%)]"
            />
            <GridWormsCanvas />
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_50%_20%,rgba(37,99,235,0.24),rgba(14,165,233,0.07)_38%,transparent_70%)]"
            />

            <div
                className={`relative z-10 w-full max-w-md transition-all duration-500 ease-out ${
                    mounted ? 'translate-y-0 opacity-100' : 'translate-y-3 opacity-0'
                }`}
            >
                <div className="mb-6 flex flex-col items-center text-center">
                    <div className="mb-3.5 flex size-15 items-center justify-center overflow-hidden rounded-2xl bg-white p-1.5 shadow-xl ring-1 shadow-blue-950/50 ring-white/25">
                        <img
                            src={logoYahata}
                            alt="Logo PT. Yahata Fastener Indonesia"
                            className="size-full object-contain"
                        />
                    </div>
                    <p className="text-xs font-bold tracking-widest text-blue-400 uppercase">
                        PT. Yahata Fastener Indonesia
                    </p>
                    <h1 className="mt-1 text-2xl font-extrabold tracking-tight text-white">Yahata Operation System</h1>
                    <div className="mt-3.5 flex flex-wrap items-center justify-center gap-2">
                        {MODULES.map(({ icon: Icon, label, description }) => (
                            <span
                                key={label}
                                title={description}
                                className="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-slate-800/75 px-3 py-1 text-[11px] font-semibold text-slate-200 backdrop-blur-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-blue-400/40 hover:bg-slate-800 hover:text-white"
                            >
                                <Icon className="size-3.5 text-blue-400" aria-hidden="true" /> {label}
                            </span>
                        ))}
                    </div>
                </div>

                <FlashMessages />

                <Card className="overflow-hidden border-0 shadow-2xl ring-1 shadow-slate-950/70 ring-white/15">
                    <div
                        className="h-1 bg-linear-to-r from-blue-600 via-cyan-400 to-blue-600"
                        aria-hidden="true"
                    />

                    <div className="p-6 sm:p-7">
                        <div className="mb-5 flex items-center justify-between border-b border-slate-100 pb-3.5">
                            <div>
                                <h2 className="text-base font-extrabold text-slate-900">Masuk ke Portal</h2>
                                <p className="text-xs text-slate-500">Gunakan akun NIK atau username terdaftar</p>
                            </div>
                            <span className="inline-flex items-center gap-1 rounded-md bg-blue-50 px-2 py-1 text-[11px] font-bold text-blue-700 ring-1 ring-blue-200/70">
                                <KeyRound className="size-3" aria-hidden="true" /> SSO Portal
                            </span>
                        </div>

                        <form onSubmit={submit} className="space-y-4">
                            <Field label="NIK / Username" required error={errors.login}>
                                <Input
                                    value={data.login}
                                    onChange={(e) => setData('login', e.target.value)}
                                    invalid={Boolean(errors.login)}
                                    placeholder="NIK atau username"
                                    autoComplete="username"
                                    autoCapitalize="none"
                                    autoCorrect="off"
                                    spellCheck={false}
                                    className="h-12 font-mono text-base tracking-wide placeholder:font-sans placeholder:tracking-normal"
                                    autoFocus
                                />
                            </Field>

                            <Field label="Password" required error={errors.password}>
                                <div className="relative">
                                    <Input
                                        type={showPassword ? 'text' : 'password'}
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                        onKeyDown={handlePasswordKeyState}
                                        onKeyUp={handlePasswordKeyState}
                                        onBlur={() => setCapsLockOn(false)}
                                        invalid={Boolean(errors.password)}
                                        placeholder="Masukkan password"
                                        className="h-12 pr-10 text-base"
                                        autoComplete="current-password"
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setShowPassword((prev) => !prev)}
                                        className="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition-colors hover:text-slate-700"
                                        aria-label={showPassword ? 'Sembunyikan password' : 'Lihat password'}
                                    >
                                        {showPassword ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
                                    </button>
                                </div>
                                {capsLockOn && (
                                    <p className="mt-1.5 inline-flex items-center gap-1 text-xs font-semibold text-amber-600">
                                        <AlertTriangle className="size-3.5 shrink-0" aria-hidden="true" />
                                        Caps Lock aktif
                                    </p>
                                )}
                            </Field>

                            <label className="flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-600 select-none">
                                <input
                                    type="checkbox"
                                    checked={data.remember}
                                    onChange={(e) => setData('remember', e.target.checked)}
                                    className="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                />
                                Ingat saya (hanya di perangkat pribadi, jangan di PC bersama)
                            </label>

                            <Button type="submit" size="lg" className="w-full" loading={processing}>
                                <LogIn className="size-4" /> Masuk
                            </Button>
                        </form>

                        <p className="mt-5 border-t border-slate-200 pt-4 text-center text-xs text-slate-500">
                            Satu login untuk semua sistem. Belum punya akun atau lupa password? Hubungi admin YOS.
                        </p>
                    </div>
                </Card>
            </div>
        </div>
    );
}
