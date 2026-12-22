(() => {
    'use strict';

    const canvas = document.querySelector('.auth-waves');
    if (canvas instanceof HTMLCanvasElement) {
        const context = canvas.getContext('2d', { alpha: true });
        if (context) {
            class Grad {
                constructor(x, y, z) {
                    this.x = x;
                    this.y = y;
                    this.z = z;
                }
                dot2(x, y) {
                    return this.x * x + this.y * y;
                }
            }

            class Noise2D {
                constructor(seed = 318517) {
                    this.grad3 = [
                        new Grad(1, 1, 0), new Grad(-1, 1, 0), new Grad(1, -1, 0), new Grad(-1, -1, 0),
                        new Grad(1, 0, 1), new Grad(-1, 0, 1), new Grad(1, 0, -1), new Grad(-1, 0, -1),
                        new Grad(0, 1, 1), new Grad(0, -1, 1), new Grad(0, 1, -1), new Grad(0, -1, -1),
                    ];
                    this.p = [
                        151, 160, 137, 91, 90, 15, 131, 13, 201, 95, 96, 53, 194, 233, 7, 225,
                        140, 36, 103, 30, 69, 142, 8, 99, 37, 240, 21, 10, 23, 190, 6, 148,
                        247, 120, 234, 75, 0, 26, 197, 62, 94, 252, 219, 203, 117, 35, 11, 32,
                        57, 177, 33, 88, 237, 149, 56, 87, 174, 20, 125, 136, 171, 168, 68, 175,
                        74, 165, 71, 134, 139, 48, 27, 166, 77, 146, 158, 231, 83, 111, 229, 122,
                        60, 211, 133, 230, 220, 105, 92, 41, 55, 46, 245, 40, 244, 102, 143, 54,
                        65, 25, 63, 161, 1, 216, 80, 73, 209, 76, 132, 187, 208, 89, 18, 169,
                        200, 196, 135, 130, 116, 188, 159, 86, 164, 100, 109, 198, 173, 186, 3, 64,
                        52, 217, 226, 250, 124, 123, 5, 202, 38, 147, 118, 126, 255, 82, 85, 212,
                        207, 206, 59, 227, 47, 16, 58, 17, 182, 189, 28, 42, 223, 183, 170, 213,
                        119, 248, 152, 2, 44, 154, 163, 70, 221, 153, 101, 155, 167, 43, 172, 9,
                        129, 22, 39, 253, 19, 98, 108, 110, 79, 113, 224, 232, 178, 185, 112, 104,
                        218, 246, 97, 228, 251, 34, 242, 193, 238, 210, 144, 12, 191, 179, 162, 241,
                        81, 51, 145, 235, 249, 14, 239, 107, 49, 192, 214, 31, 181, 199, 106, 157,
                        184, 84, 204, 176, 115, 121, 50, 45, 127, 4, 150, 254, 138, 236, 205, 93,
                        222, 114, 67, 29, 24, 72, 243, 141, 128, 195, 78, 66, 215, 61, 156, 180,
                    ];
                    this.perm = new Array(512);
                    this.gradP = new Array(512);
                    this.seed(seed);
                }

                seed(seed) {
                    if (seed > 0 && seed < 1) {
                        seed *= 65536;
                    }
                    seed = Math.floor(seed);
                    if (seed < 256) {
                        seed |= seed << 8;
                    }
                    for (let i = 0; i < 256; i += 1) {
                        const v = (i & 1) !== 0
                            ? (this.p[i] ^ (seed & 255))
                            : (this.p[i] ^ ((seed >> 8) & 255));
                        this.perm[i] = this.perm[i + 256] = v;
                        this.gradP[i] = this.gradP[i + 256] = this.grad3[v % 12];
                    }
                }

                perlin2(x, y) {
                    let cellX = Math.floor(x);
                    let cellY = Math.floor(y);
                    const dx = x - cellX;
                    const dy = y - cellY;
                    cellX &= 255;
                    cellY &= 255;

                    const n00 = this.gradP[cellX + this.perm[cellY]].dot2(dx, dy);
                    const n01 = this.gradP[cellX + this.perm[cellY + 1]].dot2(dx, dy - 1);
                    const n10 = this.gradP[cellX + 1 + this.perm[cellY]].dot2(dx - 1, dy);
                    const n11 = this.gradP[cellX + 1 + this.perm[cellY + 1]].dot2(dx - 1, dy - 1);

                    const u = dx * dx * dx * (dx * (dx * 6 - 15) + 10);
                    const v = dy * dy * dy * (dy * (dy * 6 - 15) + 10);
                    const nx0 = n00 + (n10 - n00) * u;
                    const nx1 = n01 + (n11 - n01) * u;
                    return nx0 + (nx1 - nx0) * v;
                }
            }

            const noise = new Noise2D(318517);
            const xGap = 15;
            const yGap = 28;
            const waveSpeedX = 0.008;
            const waveSpeedY = 0.003;
            const waveAmpX = 24;
            const waveAmpY = 12;
            const baseFriction = 0.92;
            const baseTension = 0.004;
            const maxCursorMove = 80;
            const lineColor = 'rgba(157, 190, 230, 0.2)';

            const pointer = {
                x: -10,
                y: 0,
                lastX: 0,
                lastY: 0,
                smoothX: 0,
                smoothY: 0,
                speed: 0,
                smoothSpeed: 0,
                angle: 0,
                initialized: false,
            };

            let width = 0;
            let height = 0;
            let totalColumns = 0;
            let totalRows = 0;
            let gridCount = 0;
            let baseX = new Float32Array(0);
            let baseY = new Float32Array(0);
            let waveX = new Float32Array(0);
            let waveY = new Float32Array(0);
            let cursorX = new Float32Array(0);
            let cursorY = new Float32Array(0);
            let velX = new Float32Array(0);
            let velY = new Float32Array(0);

            let animationFrame = 0;
            let lastFrame = 0;
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

            const resize = () => {
                width = window.innerWidth;
                height = window.innerHeight;
                canvas.width = width;
                canvas.height = height;
                context.strokeStyle = lineColor;
                context.lineWidth = 1;

                totalColumns = Math.ceil((width + 200) / xGap) + 1;
                totalRows = Math.ceil((height + 30) / yGap) + 1;
                gridCount = totalColumns * totalRows;
                const startX = (width - xGap * (totalColumns - 1)) * 0.5;
                const startY = (height - yGap * (totalRows - 1)) * 0.5;

                baseX = new Float32Array(gridCount);
                baseY = new Float32Array(gridCount);
                waveX = new Float32Array(gridCount);
                waveY = new Float32Array(gridCount);
                cursorX = new Float32Array(gridCount);
                cursorY = new Float32Array(gridCount);
                velX = new Float32Array(gridCount);
                velY = new Float32Array(gridCount);

                let idx = 0;
                for (let col = 0; col < totalColumns; col += 1) {
                    const colX = startX + xGap * col;
                    for (let row = 0; row < totalRows; row += 1) {
                        baseX[idx] = colX;
                        baseY[idx] = startY + yGap * row;
                        idx += 1;
                    }
                }
            };

            const movePoints = (timestamp, dt) => {
                const timeOffsetX = timestamp * waveSpeedX;
                const timeOffsetY = timestamp * waveSpeedY;
                const active = pointer.initialized && pointer.smoothSpeed > 0.05;
                const radius = Math.max(150, pointer.smoothSpeed);
                const radiusSq = radius * radius;
                const cosAngle = Math.cos(pointer.angle);
                const sinAngle = Math.sin(pointer.angle);
                const forceBase = radius * pointer.smoothSpeed * 0.0004 * dt;
                const friction = Math.pow(baseFriction, dt);
                const tension = baseTension * dt;
                const posStep = 2 * dt;
                const px = pointer.smoothX;
                const py = pointer.smoothY;

                for (let idx = 0; idx < gridCount; idx += 1) {
                    const bx = baseX[idx];
                    const by = baseY[idx];
                    const flow = noise.perlin2(
                        (bx + timeOffsetX) * 0.002,
                        (by + timeOffsetY) * 0.0015
                    ) * 12;
                    waveX[idx] = Math.cos(flow) * waveAmpX;
                    waveY[idx] = Math.sin(flow) * waveAmpY;

                    let vx = velX[idx];
                    let vy = velY[idx];
                    let cx = cursorX[idx];
                    let cy = cursorY[idx];

                    if (active) {
                        const dx = bx - px;
                        const dy = by - py;
                        const distSq = dx * dx + dy * dy;
                        if (distSq < radiusSq) {
                            const distance = Math.sqrt(distSq);
                            const strength = 1 - distance / radius;
                            const force = Math.cos(distance * 0.001) * strength * forceBase;
                            vx += cosAngle * force;
                            vy += sinAngle * force;
                        }
                    }

                    vx = (vx - cx * tension) * friction;
                    vy = (vy - cy * tension) * friction;

                    cx += vx * posStep;
                    cy += vy * posStep;
                    if (cx > maxCursorMove) cx = maxCursorMove;
                    else if (cx < -maxCursorMove) cx = -maxCursorMove;
                    if (cy > maxCursorMove) cy = maxCursorMove;
                    else if (cy < -maxCursorMove) cy = -maxCursorMove;

                    velX[idx] = vx;
                    velY[idx] = vy;
                    cursorX[idx] = cx;
                    cursorY[idx] = cy;
                }
            };

            const draw = () => {
                context.clearRect(0, 0, width, height);
                context.strokeStyle = lineColor;
                context.lineWidth = 1;
                context.beginPath();

                const lastRow = totalRows - 1;
                let idx = 0;
                for (let col = 0; col < totalColumns; col += 1) {
                    context.moveTo(baseX[idx] + waveX[idx], baseY[idx] + waveY[idx]);
                    idx += 1;
                    for (let row = 1; row < totalRows; row += 1) {
                        if (row !== lastRow) {
                            context.lineTo(
                                baseX[idx] + waveX[idx] + cursorX[idx],
                                baseY[idx] + waveY[idx] + cursorY[idx]
                            );
                        } else {
                            context.lineTo(
                                baseX[idx] + waveX[idx],
                                baseY[idx] + waveY[idx]
                            );
                        }
                        idx += 1;
                    }
                }

                context.stroke();
            };

            const tick = (timestamp) => {
                animationFrame = 0;
                const rawDt = lastFrame > 0 ? (timestamp - lastFrame) / 16.6667 : 1;
                const dt = Math.min(Math.max(rawDt, 0.25), 2);
                lastFrame = timestamp;

                const posLerp = 1 - Math.pow(0.84, dt);
                const spdLerp = 1 - Math.pow(0.88, dt);
                pointer.smoothX += (pointer.x - pointer.smoothX) * posLerp;
                pointer.smoothY += (pointer.y - pointer.smoothY) * posLerp;

                const deltaX = pointer.x - pointer.lastX;
                const deltaY = pointer.y - pointer.lastY;
                const rawDist = Math.hypot(deltaX, deltaY);
                const normalizedSpeed = rawDist / dt;
                pointer.speed = normalizedSpeed;
                pointer.smoothSpeed += (normalizedSpeed - pointer.smoothSpeed) * spdLerp;
                if (pointer.smoothSpeed > 80) {
                    pointer.smoothSpeed = 80;
                }
                pointer.lastX = pointer.x;
                pointer.lastY = pointer.y;
                if (rawDist > 0.05) {
                    pointer.angle = Math.atan2(deltaY, deltaX);
                }

                movePoints(timestamp, dt);
                draw();

                if (!reducedMotion.matches && !document.hidden) {
                    animationFrame = window.requestAnimationFrame(tick);
                }
            };

            const start = () => {
                if (animationFrame === 0) {
                    lastFrame = 0;
                    animationFrame = window.requestAnimationFrame(tick);
                }
            };

            const stop = () => {
                if (animationFrame !== 0) {
                    window.cancelAnimationFrame(animationFrame);
                    animationFrame = 0;
                }
            };

            const updatePointer = (x, y) => {
                pointer.x = x;
                pointer.y = y;
                if (!pointer.initialized) {
                    pointer.smoothX = x;
                    pointer.smoothY = y;
                    pointer.lastX = x;
                    pointer.lastY = y;
                    pointer.initialized = true;
                }
            };

            resize();
            if (reducedMotion.matches) {
                movePoints(0, 1);
                draw();
            } else {
                start();
            }

            window.addEventListener('resize', () => {
                resize();
                if (reducedMotion.matches) {
                    movePoints(performance.now(), 1);
                    draw();
                }
            }, { passive: true });

            window.addEventListener('pointermove', (event) => {
                updatePointer(event.clientX, event.clientY);
            }, { passive: true });

            window.addEventListener('touchmove', (event) => {
                if (event.touches.length > 0) {
                    updatePointer(event.touches[0].clientX, event.touches[0].clientY);
                }
            }, { passive: true });

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    stop();
                } else if (!reducedMotion.matches) {
                    start();
                }
            });

            reducedMotion.addEventListener('change', () => {
                if (reducedMotion.matches) {
                    stop();
                    movePoints(performance.now(), 1);
                    draw();
                } else if (!document.hidden) {
                    start();
                }
            });
        }
    }

    document.addEventListener('click', (event) => {
        const button = event.target instanceof Element
            ? event.target.closest('[data-password-toggle]')
            : null;
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        const input = document.getElementById(button.dataset.passwordToggle || '');
        if (!(input instanceof HTMLInputElement)) {
            return;
        }

        const showPassword = input.type === 'password';
        input.type = showPassword ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(showPassword));
        button.setAttribute('aria-label', showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.submitting === 'true') {
            return;
        }
        form.dataset.submitting = 'true';
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((control) => {
            if (control instanceof HTMLButtonElement || control instanceof HTMLInputElement) {
                control.disabled = true;
            }
        });
    });
})();
