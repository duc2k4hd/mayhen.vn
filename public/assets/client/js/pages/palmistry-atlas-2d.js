/**
 * Interactive 2D Palm Atlas — Mây Hẹn The Art of Palmistry
 * Pure Vanilla ES Module:
 * - Exact 1:1 aspect-ratio alignment between sanitized photo & SVG coordinate space
 * - Smooth Catmull-Rom cubic Bezier curves hugging real CV-snapped palmar creases
 * - Fine-art luminous hairline engraving (translucent outer aura + crisp inner curve + minimal non-intrusive node pin)
 * - Zoom/pan/reset, opacity/visibility toggle, accessible legend & Feature ID sync
 */

const SVG_NS = 'http://www.w3.org/2000/svg';

export class PalmistryAtlas2D {
    constructor(options) {
        this.viewportEl = options.viewportEl;
        this.stageEl = options.stageEl;
        this.imgEl = options.imgEl;
        this.svgEl = options.svgEl;
        this.legendEl = options.legendEl;
        this.calloutEl = options.calloutEl;
        this.onSelectFeature = typeof options.onSelectFeature === 'function' ? options.onSelectFeature : () => {};

        this.scale = 1;
        this.tx = 0;
        this.ty = 0;
        this.isDragging = false;
        this.dragStartX = 0;
        this.dragStartY = 0;
        this.showOverlay = true;
        this.selectedFeatureId = null;
        this.lines = [];

        this.bindEvents();
    }

    bindEvents() {
        if (!this.viewportEl) return;

        this.viewportEl.addEventListener('pointerdown', (e) => {
            if (e.target.closest('[data-feature-id]')) return;
            this.isDragging = true;
            this.dragStartX = e.clientX - this.tx;
            this.dragStartY = e.clientY - this.ty;
            this.viewportEl.setPointerCapture(e.pointerId);
        });

        this.viewportEl.addEventListener('pointermove', (e) => {
            if (!this.isDragging) return;
            this.tx = Math.max(-240, Math.min(240, e.clientX - this.dragStartX));
            this.ty = Math.max(-240, Math.min(240, e.clientY - this.dragStartY));
            this.applyTransform();
        });

        const endDrag = () => {
            this.isDragging = false;
        };
        this.viewportEl.addEventListener('pointerup', endDrag);
        this.viewportEl.addEventListener('pointercancel', endDrag);

        this.viewportEl.addEventListener(
            'wheel',
            (e) => {
                e.preventDefault();
                const delta = e.deltaY < 0 ? 0.16 : -0.16;
                this.setZoom(this.scale + delta);
            },
            { passive: false }
        );
    }

    setZoom(nextScale) {
        this.scale = Math.max(1, Math.min(3.2, Number(nextScale) || 1));
        if (this.scale === 1) {
            this.tx = 0;
            this.ty = 0;
        }
        this.applyTransform();
    }

    resetView() {
        this.scale = 1;
        this.tx = 0;
        this.ty = 0;
        this.applyTransform();
    }

    toggleOverlay(visible) {
        this.showOverlay = Boolean(visible);
        if (this.svgEl) {
            this.svgEl.style.opacity = this.showOverlay ? '1' : '0';
            this.svgEl.style.pointerEvents = this.showOverlay ? 'auto' : 'none';
        }
    }

    applyTransform() {
        if (!this.stageEl) return;
        this.stageEl.style.transform = `translate(${this.tx}px, ${this.ty}px) scale(${this.scale})`;
    }

    render(overlayData, imageUrl, isDemo = false) {
        this.lines = Array.isArray(overlayData?.lines) ? overlayData.lines : [];
        this.selectedFeatureId = null;
        this.resetView();

        const imgW = Math.max(200, Number(overlayData?.image_width) || 800);
        const imgH = Math.max(200, Number(overlayData?.image_height) || 1000);

        // Lock stage aspect ratio 1:1 with the actual photo so normalized [0..1] SVG coords match pixel-for-pixel!
        if (this.stageEl) {
            this.stageEl.style.aspectRatio = `${imgW} / ${imgH}`;
        }

        if (this.imgEl) {
            if (!isDemo && imageUrl) {
                this.imgEl.src = imageUrl;
                this.imgEl.style.display = 'block';
                this.imgEl.onload = () => {
                    if (this.imgEl.naturalWidth > 0 && this.imgEl.naturalHeight > 0 && this.stageEl) {
                        this.stageEl.style.aspectRatio = `${this.imgEl.naturalWidth} / ${this.imgEl.naturalHeight}`;
                    }
                };
            } else {
                this.imgEl.removeAttribute('src');
                this.imgEl.style.display = 'none';
            }
        }

        if (!this.svgEl) return;
        while (this.svgEl.firstChild) {
            this.svgEl.removeChild(this.svgEl.firstChild);
        }

        // Use exact image pixel coordinate space (1:1 mapping with normalized x*imgW, y*imgH)
        this.svgEl.setAttribute('viewBox', `0 0 ${imgW} ${imgH}`);
        this.svgEl.setAttribute('preserveAspectRatio', 'none');

        const baseStroke = Math.max(2.4, Math.min(imgW, imgH) * 0.0042);
        const defs = document.createElementNS(SVG_NS, 'defs');
        const filter = document.createElementNS(SVG_NS, 'filter');
        filter.setAttribute('id', 'mayhenPalmGlow');
        filter.setAttribute('x', '-20%');
        filter.setAttribute('y', '-20%');
        filter.setAttribute('width', '140%');
        filter.setAttribute('height', '140%');
        const blur = document.createElementNS(SVG_NS, 'feGaussianBlur');
        blur.setAttribute('stdDeviation', String((baseStroke * 0.85).toFixed(2)));
        blur.setAttribute('result', 'blur');
        const merge = document.createElementNS(SVG_NS, 'feMerge');
        const m1 = document.createElementNS(SVG_NS, 'feMergeNode');
        m1.setAttribute('in', 'blur');
        const m2 = document.createElementNS(SVG_NS, 'feMergeNode');
        m2.setAttribute('in', 'SourceGraphic');
        merge.appendChild(m1);
        merge.appendChild(m2);
        filter.appendChild(blur);
        filter.appendChild(merge);
        defs.appendChild(filter);
        this.svgEl.appendChild(defs);

        if (isDemo) {
            this.drawDemoSilhouette(imgW, imgH);
        }

        this.lines.forEach((line) => {
            if (line.verification_status !== 'ACCEPTED' || !Array.isArray(line.points) || line.points.length < 2) {
                return;
            }

            const coords = line.points.map((pt) => [
                Math.max(0, Math.min(1, Number(pt.x))) * imgW,
                Math.max(0, Math.min(1, Number(pt.y))) * imgH,
            ]);

            const d = this.buildCatmullRomPath(coords);
            const strokeColor = line.color || '#1E4D3B';

            // 1. Subtle feathered light-gold under-aura (enhances contrast over skin without hiding real crease)
            const aura = document.createElementNS(SVG_NS, 'path');
            aura.setAttribute('d', d);
            aura.setAttribute('fill', 'none');
            aura.setAttribute('stroke', 'rgba(255, 250, 240, 0.52)');
            aura.setAttribute('stroke-width', String((baseStroke * 2.15).toFixed(2)));
            aura.setAttribute('stroke-linecap', 'round');
            aura.setAttribute('stroke-linejoin', 'round');
            aura.setAttribute('pointer-events', 'none');
            aura.dataset.auraFor = line.feature_id;
            this.svgEl.appendChild(aura);

            // 2. Invisible wide hit target for easy touch/click picking
            const hit = document.createElementNS(SVG_NS, 'path');
            hit.setAttribute('d', d);
            hit.setAttribute('fill', 'none');
            hit.setAttribute('stroke', 'transparent');
            hit.setAttribute('stroke-width', String((baseStroke * 5.2).toFixed(2)));
            hit.setAttribute('stroke-linecap', 'round');
            hit.dataset.featureId = line.feature_id;
            hit.style.cursor = 'pointer';

            // 3. Refined luminous engraved main stroke
            const path = document.createElementNS(SVG_NS, 'path');
            path.setAttribute('d', d);
            path.setAttribute('class', 'mayhen_palmistry_atlas_path');
            path.setAttribute('stroke', strokeColor);
            path.setAttribute('stroke-width', String(baseStroke.toFixed(2)));
            path.setAttribute('stroke-opacity', '0.88');
            path.setAttribute('filter', 'url(#mayhenPalmGlow)');
            if (line.dashed) {
                path.setAttribute('stroke-dasharray', `${(baseStroke * 2.4).toFixed(1)} ${(baseStroke * 1.8).toFixed(1)}`);
            }
            path.dataset.featureId = line.feature_id;
            path.dataset.baseStroke = String(baseStroke.toFixed(2));
            path.setAttribute('role', 'button');
            path.setAttribute('tabindex', '0');
            path.setAttribute('aria-label', `${line.label} (${line.feature_id})`);

            const handlePick = () => {
                this.selectFeature(line.feature_id, true);
            };
            hit.addEventListener('click', handlePick);
            path.addEventListener('click', handlePick);
            path.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    handlePick();
                }
            });

            this.svgEl.appendChild(path);
            this.svgEl.appendChild(hit);

            // 4. Delicate fine-art micro pin at start & end (non-intrusive, never covers palm lines)
            const [sx, sy] = coords[0];
            const [ex, ey] = coords[coords.length - 1];
            const pinR = Math.max(4.5, baseStroke * 1.55);

            const endDot = document.createElementNS(SVG_NS, 'circle');
            endDot.setAttribute('cx', ex.toFixed(1));
            endDot.setAttribute('cy', ey.toFixed(1));
            endDot.setAttribute('r', (pinR * 0.55).toFixed(1));
            endDot.setAttribute('fill', '#FAF5EB');
            endDot.setAttribute('stroke', strokeColor);
            endDot.setAttribute('stroke-width', (baseStroke * 0.5).toFixed(1));
            endDot.setAttribute('pointer-events', 'none');
            this.svgEl.appendChild(endDot);

            const g = document.createElementNS(SVG_NS, 'g');
            g.dataset.featureId = line.feature_id;
            g.style.cursor = 'pointer';
            g.addEventListener('click', handlePick);

            const ring = document.createElementNS(SVG_NS, 'circle');
            ring.setAttribute('cx', sx.toFixed(1));
            ring.setAttribute('cy', sy.toFixed(1));
            ring.setAttribute('r', (pinR * 1.45).toFixed(1));
            ring.setAttribute('fill', strokeColor);
            ring.setAttribute('fill-opacity', '0.92');
            ring.setAttribute('stroke', '#FAF5EB');
            ring.setAttribute('stroke-width', (baseStroke * 0.45).toFixed(1));

            const text = document.createElementNS(SVG_NS, 'text');
            text.setAttribute('x', sx.toFixed(1));
            text.setAttribute('y', (sy + pinR * 0.52).toFixed(1));
            text.setAttribute('text-anchor', 'middle');
            text.setAttribute('fill', '#FAF5EB');
            text.setAttribute('font-size', (pinR * 1.45).toFixed(1));
            text.setAttribute('font-weight', '700');
            text.setAttribute('font-family', 'Inter, sans-serif');
            text.textContent = String(line.symbol || '•');

            g.appendChild(ring);
            g.appendChild(text);
            this.svgEl.appendChild(g);
        });

        this.renderLegend();
        this.updateCallout(null);
    }

    drawDemoSilhouette(imgW, imgH) {
        const g = document.createElementNS(SVG_NS, 'g');
        g.setAttribute('transform', `scale(${(imgW / 1000).toFixed(4)}, ${(imgH / 1250).toFixed(4)})`);

        const bgRect = document.createElementNS(SVG_NS, 'rect');
        bgRect.setAttribute('width', '1000');
        bgRect.setAttribute('height', '1250');
        bgRect.setAttribute('fill', '#F6EFE3');
        g.appendChild(bgRect);

        // Sacred geometric golden guidelines
        const circle = document.createElementNS(SVG_NS, 'circle');
        circle.setAttribute('cx', '500');
        circle.setAttribute('cy', '635');
        circle.setAttribute('r', '360');
        circle.setAttribute('fill', 'none');
        circle.setAttribute('stroke', '#CFA860');
        circle.setAttribute('stroke-opacity', '0.28');
        circle.setAttribute('stroke-width', '2');
        circle.setAttribute('stroke-dasharray', '6 8');
        g.appendChild(circle);

        const handPath = document.createElementNS(SVG_NS, 'path');
        handPath.setAttribute(
            'd',
            'M355 1135 C340 1000 322 925 270 835 C220 750 185 680 182 615 C179 565 215 535 250 560 C282 582 308 638 332 678 L330 330 C330 285 376 280 385 326 L402 525 L430 225 C436 180 486 180 492 225 L504 510 L548 250 C556 205 606 212 606 258 L595 535 L662 340 C674 300 722 315 712 360 L664 600 C705 655 726 765 710 885 C695 995 660 1060 645 1135 Z'
        );
        handPath.setAttribute('fill', '#FBF7F0');
        handPath.setAttribute('stroke', '#CFA860');
        handPath.setAttribute('stroke-width', '3.5');
        g.appendChild(handPath);

        this.svgEl.appendChild(g);
    }

    /**
     * Smooth Catmull-Rom to Cubic Bezier SVG path passing EXACTLY through every snapped point.
     */
    buildCatmullRomPath(pts) {
        if (pts.length < 2) return '';
        if (pts.length === 2) {
            return `M ${pts[0][0].toFixed(1)} ${pts[0][1].toFixed(1)} L ${pts[1][0].toFixed(1)} ${pts[1][1].toFixed(1)}`;
        }
        let d = `M ${pts[0][0].toFixed(1)} ${pts[0][1].toFixed(1)}`;
        const tension = 1 / 6;
        for (let i = 0; i < pts.length - 1; i += 1) {
            const p0 = pts[Math.max(0, i - 1)];
            const p1 = pts[i];
            const p2 = pts[i + 1];
            const p3 = pts[Math.min(pts.length - 1, i + 2)];

            const cp1x = p1[0] + (p2[0] - p0[0]) * tension;
            const cp1y = p1[1] + (p2[1] - p0[1]) * tension;
            const cp2x = p2[0] - (p3[0] - p1[0]) * tension;
            const cp2y = p2[1] - (p3[1] - p1[1]) * tension;

            d += ` C ${cp1x.toFixed(1)} ${cp1y.toFixed(1)}, ${cp2x.toFixed(1)} ${cp2y.toFixed(1)}, ${p2[0].toFixed(1)} ${p2[1].toFixed(1)}`;
        }
        return d;
    }

    renderLegend() {
        if (!this.legendEl) return;
        while (this.legendEl.firstChild) {
            this.legendEl.removeChild(this.legendEl.firstChild);
        }

        this.lines.forEach((line) => {
            if (line.verification_status !== 'ACCEPTED') return;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mayhen_palmistry_legend_item';
            btn.dataset.legendFeatureId = line.feature_id;

            const dot = document.createElement('span');
            dot.className = 'mayhen_palmistry_legend_dot';
            dot.style.backgroundColor = line.color || '#1E4D3B';

            const label = document.createElement('span');
            label.textContent = `${line.symbol || '•'} ${line.label}`;

            btn.appendChild(dot);
            btn.appendChild(label);
            btn.addEventListener('click', () => this.selectFeature(line.feature_id, true));
            this.legendEl.appendChild(btn);
        });
    }

    selectFeature(featureId, notifyExternal = false) {
        this.selectedFeatureId = featureId;

        if (this.svgEl) {
            this.svgEl.querySelectorAll('.mayhen_palmistry_atlas_path').forEach((path) => {
                const match = path.dataset.featureId === featureId;
                const base = Number(path.dataset.baseStroke) || 3.5;
                path.classList.toggle('is-selected', Boolean(featureId && match));
                path.classList.toggle('is-dimmed', Boolean(featureId && !match));
                path.setAttribute('stroke-width', (match ? base * 1.65 : base).toFixed(2));
            });
        }

        if (this.legendEl) {
            this.legendEl.querySelectorAll('[data-legend-feature-id]').forEach((btn) => {
                btn.classList.toggle('is-selected', btn.dataset.legendFeatureId === featureId);
            });
        }

        const found = this.lines.find((l) => l.feature_id === featureId) || null;
        this.updateCallout(found);

        if (notifyExternal && found) {
            this.onSelectFeature(found);
        }
    }

    updateCallout(line) {
        if (!this.calloutEl) return;
        if (!line) {
            this.calloutEl.textContent = 'Chạm vào bất kỳ đường chỉ nào trên ảnh hoặc chú giải để đối chiếu vị trí và cuộn tới chương luận giải chi tiết.';
            return;
        }
        this.calloutEl.textContent = `${line.label} (${line.feature_id}) — ${line.short_note || ''}`;
    }
}
