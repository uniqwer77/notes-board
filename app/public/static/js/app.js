(() => {
    // ===== Автоскрытие уведомлений =====
    document.querySelectorAll('[data-auto-dismiss]').forEach((el) => {
        const ms = parseInt(el.dataset.autoDismiss, 10) || 3000;
        setTimeout(() => {
            el.classList.add('toast--hiding');
            setTimeout(() => el.remove(), 400);
        }, ms);
    });

    // ===== Мягкий боке-снегопад на фоне =====
    const canvas = document.getElementById('snowfall-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    let flakes = [];

    const resize = () => {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
        const count = Math.min(72, Math.max(26, Math.floor(window.innerWidth / 24)));
        flakes = Array.from({ length: count }, (_, i) => {
            const isBokeh = i % 4 === 0;
            return {
                x: Math.random() * canvas.width,
                y: Math.random() * canvas.height,
                r: isBokeh ? (Math.random() * 7 + 5) : (Math.random() * 2.6 + 1.1),
                vy: isBokeh ? (Math.random() * 0.28 + 0.12) : (Math.random() * 0.5 + 0.22),
                vx: (Math.random() - 0.5) * 0.28,
                a: isBokeh ? (Math.random() * 0.34 + 0.24) : (Math.random() * 0.52 + 0.32),
                phase: Math.random() * Math.PI * 2,
                bokeh: isBokeh,
            };
        });
    };

    const draw = () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        for (const f of flakes) {
            f.phase += 0.01;
            f.y += f.vy;
            f.x += f.vx + Math.sin(f.phase) * 0.22;

            if (f.y > canvas.height + 16) {
                f.y = -16;
                f.x = Math.random() * canvas.width;
            }
            if (f.x > canvas.width + 16) f.x = -16;
            if (f.x < -16) f.x = canvas.width + 16;

            if (f.bokeh) {
                const grad = ctx.createRadialGradient(f.x, f.y, 0, f.x, f.y, f.r);
                grad.addColorStop(0, `rgba(255, 255, 255, ${f.a})`);
                grad.addColorStop(0.55, `rgba(246, 250, 255, ${f.a * 0.55})`);
                grad.addColorStop(1, 'rgba(255, 255, 255, 0)');
                ctx.beginPath();
                ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                ctx.fillStyle = grad;
                ctx.fill();
            } else {
                ctx.beginPath();
                ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(255, 255, 255, ${f.a})`;
                ctx.fill();
            }
        }
        requestAnimationFrame(draw);
    };

    window.addEventListener('resize', resize);
    resize();
    draw();
})();
