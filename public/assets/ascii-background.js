'use strict';

(() => {
    const canvas = document.querySelector('.ascii-background');
    const context = canvas?.getContext('2d');
    if (!context) return;

    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    const finePointer = matchMedia('(hover: hover) and (pointer: fine)');
    const forcedColors = matchMedia('(forced-colors: active)');
    const palette = getComputedStyle(document.documentElement);
    const cream = palette.getPropertyValue('--text').trim();
    const accent = palette.getPropertyValue('--accent').trim();
    const glyphs = '.:-+*#@';
    const dither = [0, 0.5, 0.75, 0.25];
    const frameInterval = 1000 / 24;
    const cellLimit = 3200;
    const pointerRadius = 144;
    let cells = [];
    let width = 0;
    let height = 0;
    let spacing = 0;
    let ratio = 1;
    let pointer = null;
    let frame = null;
    let lastDraw = 0;
    let time = 0;

    function prepareGrid() {
        width = canvas.clientWidth;
        height = canvas.clientHeight;
        if (width === 0 || height === 0) return;

        ratio = Math.min(devicePixelRatio || 1, 1.5);
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
        spacing = Math.max(15, Math.ceil(Math.sqrt(width * height / cellLimit)));
        const columns = Math.floor(width / spacing);
        const rows = Math.floor(height / spacing);
        const offsetX = (width - columns * spacing) / 2;
        const offsetY = (height - rows * spacing) / 2;
        cells = [];

        for (let row = 0; row < rows; row++) {
            for (let column = 0; column < columns; column++) {
                const x = offsetX + (column + 0.5) * spacing;
                const y = offsetY + (row + 0.5) * spacing;
                const hash = Math.imul(column + 1, 73856093) ^ Math.imul(row + 1, 19349663);
                cells.push({
                    x,
                    y,
                    u: x / width,
                    v: y / height,
                    grain: ((hash ^ (hash >>> 7)) & 255) / 255,
                    threshold: dither[(row % 2) * 2 + column % 2],
                });
            }
        }
    }

    function draw() {
        context.setTransform(1, 0, 0, 1, 0, 0);
        context.clearRect(0, 0, canvas.width, canvas.height);
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        context.font = Math.round(spacing * 0.73) + 'px monospace';
        context.textAlign = 'center';
        context.textBaseline = 'middle';

        for (const { x, y, u, v, grain, threshold } of cells) {
            const far = Math.sin(u * 7.4 + v * 10.5 + time * 0.31);
            const near = Math.cos(u * 13 - v * 9 + far * 0.85 - time * 0.43);
            const edge = Math.pow(Math.abs(u - 0.5) * 2, 1.4);
            const pixels = 0.5 + far * 0.28 + near * 0.12;
            let density = 0.30 + near * 0.23 + far * 0.15 + edge * 0.13 + (grain - 0.5) * 0.14;

            if (pointer !== null) {
                const dx = x - pointer.x;
                const dy = y - pointer.y;
                const distanceSquared = dx * dx + dy * dy;
                if (distanceSquared < pointerRadius * pointerRadius) {
                    const falloff = 1 - distanceSquared / (pointerRadius * pointerRadius);
                    density += falloff * falloff * 0.24;
                }
            }

            const tinted = near > 0.45 && grain > 0.72;
            context.fillStyle = tinted ? accent : cream;
            if (pixels > threshold + 0.27) {
                context.globalAlpha = 0.045 + pixels * 0.08;
                const size = Math.max(1, Math.round(spacing * 0.15));
                context.fillRect(Math.round(x - spacing * 0.35), Math.round(y + spacing * 0.28), size, size);
            }

            if (density > 0.23 + threshold * 0.13) {
                const index = Math.min(glyphs.length - 1, Math.floor(Math.max(0, density - 0.15) * 8));
                context.globalAlpha = Math.min(0.31, 0.045 + density * 0.27);
                context.fillText(glyphs[index], x, y);
            }
        }

        context.globalAlpha = 1;
    }

    function tick(now) {
        if (now - lastDraw >= frameInterval) {
            time += lastDraw === 0 ? 0 : Math.min(now - lastDraw, 100) / 1000;
            lastDraw = now;
            draw();
        }
        frame = requestAnimationFrame(tick);
    }

    function refresh() {
        if (frame !== null) {
            cancelAnimationFrame(frame);
            frame = null;
        }
        lastDraw = 0;
        if (document.hidden || forcedColors.matches) return;

        prepareGrid();
        const animate = finePointer.matches && !reducedMotion.matches;
        if (!animate) {
            pointer = null;
            time = 0;
        }
        draw();
        if (animate) frame = requestAnimationFrame(tick);
    }

    addEventListener('pointermove', (event) => {
        if (frame !== null && event.pointerType === 'mouse') {
            pointer = { x: event.clientX, y: event.clientY };
        }
    }, { passive: true });
    document.documentElement.addEventListener('pointerleave', () => { pointer = null; });
    addEventListener('resize', refresh, { passive: true });
    document.addEventListener('visibilitychange', refresh);
    for (const preference of [reducedMotion, finePointer, forcedColors]) {
        preference.addEventListener('change', refresh);
    }

    refresh();
})();
