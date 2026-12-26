(() => {
    const field = document.getElementById('splat-field');
    const composer = document.getElementById('snowball-form');
    const ball = document.getElementById('snowball-ball');
    const titleInput = document.getElementById('note-title');
    const contentInput = document.getElementById('note-content');
    const snowballHint = document.getElementById('snowball-hint');
    const aimTrajectory = document.getElementById('aim-trajectory');
    const flyingBall = document.getElementById('flying-snowball');
    const burstLayer = document.getElementById('splat-burst-layer');

    const POS_KEY = 'snownotes_positions';
    const PENDING_POS_KEY = 'snownotes_pending_target';

    const loadPositions = () => {
        try {
            return JSON.parse(localStorage.getItem(POS_KEY) || '{}');
        } catch {
            return {};
        }
    };

    const savePositions = (map) => {
        try {
            localStorage.setItem(POS_KEY, JSON.stringify(map));
        } catch {}
    };

    // ===== 1. Раскладка и перетаскивание ледяных заметок на холсте =====
    const isDesktop = () => window.innerWidth > 768;

    const layoutSplats = () => {
        if (!field) return;
        const cards = Array.from(field.querySelectorAll('.snow-splat'));
        if (!cards.length) return;

        if (!isDesktop()) {
            field.classList.remove('is-free-canvas');
            return;
        }

        field.classList.add('is-free-canvas');
        const positions = loadPositions();
        const fieldWidth = field.clientWidth || 1040;
        const cols = Math.max(1, Math.min(3, Math.floor(fieldWidth / 320)));
        const colWidth = fieldWidth / cols;

        // Если был сохранён целевой бросок для самой новой заметки — поместим её туда
        const pendingRaw = localStorage.getItem(PENDING_POS_KEY);
        if (pendingRaw) {
            try {
                const pending = JSON.parse(pendingRaw);
                const newest = cards
                    .filter((card) => !positions[card.dataset.noteId])
                    .sort((a, b) => Number(b.dataset.noteId) - Number(a.dataset.noteId))[0] || cards[0];
                if (newest && !positions[newest.dataset.noteId]) {
                    positions[newest.dataset.noteId] = pending;
                    savePositions(positions);
                }
            } catch {}
            localStorage.removeItem(PENDING_POS_KEY);
        }

        let maxBottom = 440;
        cards.forEach((card, idx) => {
            const id = card.dataset.noteId;
            let pos = positions[id];
            if (!pos) {
                const cardW = card.offsetWidth || 264;
                if (cards.length === 1) {
                    pos = {
                        x: Math.max(20, (fieldWidth - cardW) / 2),
                        y: Math.max(36, Math.min(110, window.innerHeight * 0.11)),
                    };
                } else {
                    const col = idx % cols;
                    const row = Math.floor(idx / cols);
                    const jitterX = ((idx * 37) % 28) - 14;
                    const jitterY = ((idx * 29) % 22) - 11;
                    const x = Math.max(24, Math.min(fieldWidth - cardW - 24, col * colWidth + (colWidth - cardW) / 2 + jitterX));
                    const y = Math.max(20, row * 296 + 28 + jitterY);
                    pos = { x, y };
                }
            }
            card.style.left = `${pos.x}px`;
            card.style.top = `${pos.y}px`;
            maxBottom = Math.max(maxBottom, pos.y + card.offsetHeight + 100);
        });

        field.style.minHeight = `${maxBottom}px`;
    };

    // Перетаскивание заметок по холсту
    if (field) {
        let activeCard = null;
        let offsetX = 0;
        let offsetY = 0;

        field.addEventListener('pointerdown', (e) => {
            if (!isDesktop()) return;
            if (e.target.closest('a, button, form')) return;
            const card = e.target.closest('.snow-splat');
            if (!card) return;

            activeCard = card;
            const rect = card.getBoundingClientRect();
            offsetX = e.clientX - rect.left;
            offsetY = e.clientY - rect.top;
            card.classList.add('is-dragging');
            card.setPointerCapture(e.pointerId);
        });

        field.addEventListener('pointermove', (e) => {
            if (!activeCard) return;
            const fieldRect = field.getBoundingClientRect();
            const x = Math.max(12, Math.min(fieldRect.width - activeCard.offsetWidth - 12, e.clientX - fieldRect.left - offsetX));
            const y = Math.max(12, e.clientY - fieldRect.top - offsetY);
            activeCard.style.left = `${x}px`;
            activeCard.style.top = `${y}px`;
        });

        const endDrag = () => {
            if (!activeCard) return;
            activeCard.classList.remove('is-dragging');
            const positions = loadPositions();
            positions[activeCard.dataset.noteId] = {
                x: parseFloat(activeCard.style.left) || 0,
                y: parseFloat(activeCard.style.top) || 0,
            };
            savePositions(positions);
            activeCard = null;
        };

        field.addEventListener('pointerup', endDrag);
        field.addEventListener('pointercancel', endDrag);
    }

    window.addEventListener('resize', layoutSplats);
    layoutSplats();

    // ===== 2. Фильтр заметок по оттенку =====
    document.querySelectorAll('.filter-chip').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.filter-chip').forEach((b) => b.classList.remove('is-active'));
            btn.classList.add('is-active');
            const filter = btn.dataset.filter;
            document.querySelectorAll('.snow-splat').forEach((card) => {
                const match = filter === 'all' || card.dataset.color === filter;
                card.classList.toggle('is-hidden', !match);
            });
        });
    });

    // ===== 3. Интерактивная стеклянная сфера-композер =====
    if (!composer || !ball || !titleInput) return;

    const expand = () => composer.classList.add('is-expanded');
    const collapseIfEmpty = () => {
        if (!titleInput.value.trim() && !(contentInput?.value.trim())) {
            composer.classList.remove('is-expanded');
        }
    };

    titleInput.addEventListener('focus', expand);
    contentInput?.addEventListener('focus', expand);

    document.addEventListener('click', (e) => {
        if (!composer.contains(e.target)) {
            collapseIfEmpty();
        }
    });

    if (titleInput.value.trim() || contentInput?.value.trim()) {
        expand();
    }

    composer.querySelectorAll('input[name="color"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            ball.dataset.color = radio.value;
        });
    });

    // Эффект разлетающихся снежных комочков при попадании в холст
    const spawnBurst = (x, y) => {
        if (!burstLayer) return;
        for (let i = 0; i < 14; i++) {
            const dot = document.createElement('span');
            dot.className = 'burst-particle';
            const size = 7 + Math.random() * 14;
            const angle = (Math.PI * 2 * i) / 14 + (Math.random() - 0.5) * 0.35;
            const dist = 42 + Math.random() * 78;
            dot.style.width = `${size}px`;
            dot.style.height = `${size}px`;
            dot.style.left = `${x}px`;
            dot.style.top = `${y}px`;
            burstLayer.appendChild(dot);

            dot.animate([
                { transform: 'translate(-50%, -50%) scale(1)', opacity: 1 },
                { transform: `translate(calc(-50% + ${Math.cos(angle) * dist}px), calc(-50% + ${Math.sin(angle) * dist}px)) scale(0.25)`, opacity: 0 },
            ], {
                duration: 480 + Math.random() * 180,
                easing: 'cubic-bezier(0.16, 1, 0.3, 1)',
                fill: 'forwards',
            });

            setTimeout(() => dot.remove(), 700);
        }
    };

    // Вычисление области холста (работает даже когда холст ещё пуст)
    const getFieldMetrics = () => {
        if (field) {
            const r = field.getBoundingClientRect();
            return { left: r.left, top: r.top, width: r.width };
        }
        const canvas = document.getElementById('snow-canvas');
        const canvasRect = canvas ? canvas.getBoundingClientRect() : { left: 0, top: 78, width: window.innerWidth };
        const innerWidth = Math.max(320, Math.min(1280, canvasRect.width - 64));
        return {
            left: canvasRect.left + (canvasRect.width - innerWidth) / 2,
            top: canvasRect.top + 78,
            width: innerWidth,
        };
    };

    // Расчёт точки приземления по направлению (влево / прямо / вправо)
    const computeThrowTarget = ({ direction = null, dx = 0, dy = -60, withJitter = false } = {}) => {
        const fm = getFieldMetrics();
        const cardHalf = 132;
        const minX = fm.left + cardHalf + 16;
        const maxX = Math.max(minX, fm.left + fm.width - cardHalf - 16);

        let targetX;
        if (direction === 'left') {
            const fineShift = Math.max(-36, Math.min(36, (dx + 55) * 0.35));
            const jitterX = withJitter ? (Math.random() - 0.5) * 32 : 0;
            targetX = fm.left + fm.width * 0.17 + fineShift + jitterX;
        } else if (direction === 'right') {
            const fineShift = Math.max(-36, Math.min(36, (dx - 55) * 0.35));
            const jitterX = withJitter ? (Math.random() - 0.5) * 32 : 0;
            targetX = fm.left + fm.width * 0.83 + fineShift + jitterX;
        } else if (direction === 'center') {
            const fineShift = Math.max(-24, Math.min(24, dx * 0.45));
            const jitterX = withJitter ? (Math.random() - 0.5) * 32 : 0;
            targetX = fm.left + fm.width * 0.5 + fineShift + jitterX;
        } else {
            targetX = window.innerWidth * (0.36 + Math.random() * 0.28);
        }

        targetX = Math.max(minX, Math.min(maxX, targetX));

        const pullFactor = Math.max(0, Math.min(1, (-dy - 44) / 56));
        const baseY = direction
            ? window.innerHeight * (0.36 - pullFactor * 0.12)
            : Math.max(160, window.innerHeight * 0.32);
        const jitterY = withJitter ? (Math.random() - 0.5) * 26 : 0;
        const targetY = Math.max(150, Math.min(window.innerHeight * 0.48, baseY + jitterY));

        return { targetX, targetY, fm };
    };

    // Превью траектории полёта при натяжении снежка
    const aimDots = [];
    if (aimTrajectory) {
        for (let i = 0; i < 6; i++) {
            const dot = document.createElement('span');
            dot.className = 'aim-dot';
            const size = 10 - i * 1.1;
            dot.style.width = `${size}px`;
            dot.style.height = `${size}px`;
            aimTrajectory.appendChild(dot);
            aimDots.push(dot);
        }
        const targetRing = document.createElement('span');
        targetRing.className = 'aim-dot aim-dot--target';
        targetRing.style.width = '46px';
        targetRing.style.height = '46px';
        aimTrajectory.appendChild(targetRing);
        aimDots.push(targetRing);
    }

    const updateAimTrajectory = (direction, dx, dy, isReady) => {
        if (!aimTrajectory || !aimDots.length) return;
        const ballRect = ball.getBoundingClientRect();
        const startX = ballRect.left + ballRect.width / 2;
        const startY = ballRect.top + ballRect.height / 2;
        const { targetX, targetY } = computeThrowTarget({ direction, dx, dy, withJitter: false });

        const ctrlX = startX + (targetX - startX) * 0.52;
        const ctrlY = Math.min(startY, targetY) - 90;

        aimDots.forEach((dot, i) => {
            const isRing = i === aimDots.length - 1;
            const t = isRing ? 1 : (i + 1) / (aimDots.length + 0.3);
            const inv = 1 - t;
            const x = inv * inv * startX + 2 * inv * t * ctrlX + t * t * targetX;
            const y = inv * inv * startY + 2 * inv * t * ctrlY + t * t * targetY;
            dot.style.left = `${x}px`;
            dot.style.top = `${y}px`;
            dot.style.opacity = isRing
                ? (isReady ? '0.95' : '0.45')
                : String((isReady ? 0.92 : 0.52) * (1 - t * 0.35));
        });

        aimTrajectory.classList.add('is-visible');
    };

    const hideAimTrajectory = () => {
        aimTrajectory?.classList.remove('is-visible');
    };

    // Анимация броска сферы в холст и отправка формы
    let isThrowing = false;
    const throwSnowball = (throwOptions = {}) => {
        if (isThrowing) return;
        const title = titleInput.value.trim();
        if (!title) {
            expand();
            titleInput.focus();
            ball.animate([
                { transform: 'translateX(0)' },
                { transform: 'translateX(-8px)' },
                { transform: 'translateX(8px)' },
                { transform: 'translateX(0)' },
            ], { duration: 280 });
            return;
        }

        if (contentInput && !contentInput.value.trim()) {
            contentInput.value = title;
        }

        isThrowing = true;
        const ballRect = ball.getBoundingClientRect();
        const startX = ballRect.left + ballRect.width / 2;
        const startY = ballRect.top + ballRect.height / 2;
        const { targetX, targetY, fm } = computeThrowTarget({
            direction: throwOptions.direction ?? null,
            dx: throwOptions.dx ?? 0,
            dy: throwOptions.dy ?? -60,
            withJitter: true,
        });

        if (isDesktop()) {
            localStorage.setItem(PENDING_POS_KEY, JSON.stringify({
                x: Math.max(24, Math.min(fm.width - 284, targetX - fm.left - 132)),
                y: Math.max(24, targetY - fm.top - 132),
            }));
        }

        if (flyingBall) {
            flyingBall.dataset.color = ball.dataset.color || 'blue';
            flyingBall.style.left = `${startX}px`;
            flyingBall.style.top = `${startY}px`;
            flyingBall.style.opacity = '1';

            const midX = startX + (targetX - startX) * 0.52;
            const midY = Math.min(startY, targetY) - 80;

            const anim = flyingBall.animate([
                { left: `${startX}px`, top: `${startY}px`, transform: 'translate(-50%, -50%) scale(1.1)', opacity: 1 },
                { left: `${midX}px`, top: `${midY}px`, transform: 'translate(-50%, -50%) scale(0.85)', opacity: 1 },
                { left: `${targetX}px`, top: `${targetY}px`, transform: 'translate(-50%, -50%) scale(0.55)', opacity: 0.95 },
            ], {
                duration: 400,
                easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                fill: 'forwards',
            });

            anim.onfinish = () => {
                flyingBall.style.opacity = '0';
                spawnBurst(targetX, targetY);
                setTimeout(() => composer.submit(), 180);
            };
        } else {
            composer.submit();
        }
    };

    composer.addEventListener('submit', (e) => {
        e.preventDefault();
        throwSnowball();
    });

    // Жест «потянуть снежок и направить влево, прямо или вправо»
    const defaultHintText = snowballHint ? snowballHint.textContent : 'Потяните ↖ ↑ ↗ или Enter';
    const AIM_SIDE_THRESHOLD = 28;
    const THROW_PULL_DISTANCE = 38;

    let activePointerId = null;
    let dragStartX = null;
    let dragStartY = null;
    let startedOnInput = false;
    let isPullActive = false;
    let currentAim = null;

    const getAimDirection = (dx) => {
        if (dx < -AIM_SIDE_THRESHOLD) return 'left';
        if (dx > AIM_SIDE_THRESHOLD) return 'right';
        return 'center';
    };

    const resetBallDrag = () => {
        if (activePointerId !== null && ball.hasPointerCapture?.(activePointerId)) {
            try { ball.releasePointerCapture(activePointerId); } catch {}
        }
        activePointerId = null;
        dragStartX = null;
        dragStartY = null;
        startedOnInput = false;
        isPullActive = false;
        currentAim = null;
        composer.classList.remove('is-pulling', 'is-ready-to-throw');
        delete composer.dataset.aim;
        ball.style.transform = '';
        if (snowballHint) snowballHint.textContent = defaultHintText;
        hideAimTrajectory();
    };

    ball.addEventListener('pointerdown', (e) => {
        if (e.button !== 0 && e.pointerType === 'mouse') return;
        activePointerId = e.pointerId;
        dragStartX = e.clientX;
        dragStartY = e.clientY;
        startedOnInput = e.target === titleInput;
        isPullActive = !startedOnInput;
        currentAim = null;

        if (isPullActive) {
            composer.classList.add('is-pulling');
            try { ball.setPointerCapture(e.pointerId); } catch {}
        }
    });

    window.addEventListener('pointermove', (e) => {
        if (dragStartY === null || e.pointerId !== activePointerId) return;
        const rawDx = e.clientX - dragStartX;
        const rawDy = e.clientY - dragStartY;

        if (!isPullActive) {
            if (rawDy < -14) {
                isPullActive = true;
                titleInput.blur();
                window.getSelection?.()?.removeAllRanges?.();
                composer.classList.add('is-pulling');
                try { ball.setPointerCapture(e.pointerId); } catch {}
            } else {
                return;
            }
        }

        const dx = Math.max(-110, Math.min(110, rawDx));
        const dy = Math.min(20, Math.max(-96, rawDy));
        const tilt = dx * 0.14;
        ball.style.transform = `translate(${dx}px, ${dy}px) rotate(${tilt}deg) scale(${1 - Math.abs(dy) * 0.0012})`;

        const pullDist = Math.hypot(rawDx, Math.min(0, rawDy));
        const isAiming = rawDy < 24 && (rawDy < -10 || Math.abs(rawDx) > 18);

        if (isAiming) {
            const dir = getAimDirection(rawDx);
            const isReady = pullDist >= THROW_PULL_DISTANCE;
            currentAim = dir;
            composer.dataset.aim = dir;
            composer.classList.toggle('is-ready-to-throw', isReady);

            if (snowballHint) {
                const labels = {
                    left: isReady ? '↖ Отпустите — влево' : '↖ Влево',
                    center: isReady ? '↑ Отпустите — прямо' : '↑ Прямо',
                    right: isReady ? '↗ Отпустите — вправо' : '↗ Вправо',
                };
                snowballHint.textContent = labels[dir];
            }

            updateAimTrajectory(dir, rawDx, Math.min(-44, rawDy), isReady);
        } else {
            currentAim = null;
            delete composer.dataset.aim;
            composer.classList.remove('is-ready-to-throw');
            if (snowballHint) snowballHint.textContent = defaultHintText;
            hideAimTrajectory();
        }
    });

    const releaseBall = (e) => {
        if (dragStartY === null || e.pointerId !== activePointerId) return;
        const rawDx = e.clientX - dragStartX;
        const rawDy = e.clientY - dragStartY;
        const wasPullActive = isPullActive;
        const wasOnInput = startedOnInput;
        const aim = currentAim || getAimDirection(rawDx);
        const pullDist = Math.hypot(rawDx, Math.min(0, rawDy));
        const shouldThrow = wasPullActive && rawDy < 24 && pullDist >= THROW_PULL_DISTANCE;
        const isTap = !wasOnInput && Math.hypot(rawDx, rawDy) < 6;

        resetBallDrag();

        if (shouldThrow) {
            throwSnowball({ direction: aim, dx: rawDx, dy: Math.min(-44, rawDy) });
        } else if (isTap) {
            expand();
            titleInput.focus();
        }
    };

    window.addEventListener('pointerup', releaseBall);
    window.addEventListener('pointercancel', (e) => {
        if (e.pointerId === activePointerId) resetBallDrag();
    });
})();
