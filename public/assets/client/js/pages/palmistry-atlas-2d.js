/**
 * Interactive 2D Palm Atlas — Mây Hẹn The Art of Palmistry
 * Pure Vanilla ES Module, SVG geometry overlay over sanitized palm photo or demo palm,
 * zoom/pan/reset, layer compare, accessible legend & Feature ID sync.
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
            this.tx = Math.max(-180, Math.min(180, e.clientX - this.dragStartX));
            this.ty = Math.max(-180, Math.min(180, e.clientY - this.dragStartY));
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
        this.scale = Math.max(1, Math.min(2.8, Number(nextScale) || 1));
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

        if (this.imgEl) {
            if (!isDemo && imageUrl) {
                this.imgEl.src = imageUrl;
                this.imgEl.style.display = 'block';
            } else {
                this.imgEl.removeAttribute('src');
                this.imgEl.style.display = 'none';
            }
        }

        if (!this.svgEl) return;
        while (this.svgEl.firstChild) {
            this.svgEl.removeChild(this.svgEl.firstChild);
        }

        this.svgEl.setAttribute('viewBox', '0 0 1000 1250');

        // Draw refined anatomical silhouette background ONLY when viewing sample Demo (real analysis overlays directly onto user's sanitized photo)
        if (isDemo) {
            this.drawDemoSilhouette();
        }

        this.lines.forEach((line) => {
            if (line.verification_status !== 'ACCEPTED' || !Array.isArray(line.points) || line.points.length < 2) {
                return;
            }

            const coords = line.points.map((pt) => [
                Math.round(Math.max(0, Math.min(1, Number(pt.x))) * 1000),
                Math.round(Math.max(0, Math.min(1, Number(pt.y))) * 1250),
            ]);

            const d = this.buildSmoothPath(coords);

            // Soft ivory halo under crease for readability over any skin tone
            const halo = document.createElementNS(SVG_NS, 'path');
            halo.setAttribute('d', d);
            halo.setAttribute('fill', 'none');
            halo.setAttribute('stroke', 'rgba(250, 245, 235, 0.72)');
            halo.setAttribute('stroke-width', '14');
            halo.setAttribute('stroke-linecap', 'round');
            halo.setAttribute('pointer-events', 'none');
            this.svgEl.appendChild(halo);

            const path = document.createElementNS(SVG_NS, 'path');
            path.setAttribute('d', d);
            path.setAttribute('class', 'mayhen_palmistry_atlas_path');
            path.setAttribute('stroke', line.color || '#1E4D3B');
            path.setAttribute('stroke-width', '7');
            if (line.dashed) {
                path.setAttribute('stroke-dasharray', '14 10');
            }
            path.dataset.featureId = line.feature_id;
            path.setAttribute('role', 'button');
            path.setAttribute('tabindex', '0');
            path.setAttribute('aria-label', `${line.label} (${line.feature_id})`);

            const handlePick = () => {
                this.selectFeature(line.feature_id, true);
            };
            path.addEventListener('click', handlePick);
            path.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    handlePick();
                }
            });
            this.svgEl.appendChild(path);

            // Compact symbol badge at start anchor (non-overlapping marker)
            const [sx, sy] = coords[0];
            const g = document.createElementNS(SVG_NS, 'g');
            g.dataset.featureId = line.feature_id;
            g.style.cursor = 'pointer';
            g.addEventListener('click', handlePick);

            const circle = document.createElementNS(SVG_NS, 'circle');
            circle.setAttribute('cx', String(sx));
            circle.setAttribute('cy', String(sy));
            circle.setAttribute('r', '18');
            circle.setAttribute('fill', line.color || '#1E4D3B');
            circle.setAttribute('stroke', '#FAF5EB');
            circle.setAttribute('stroke-width', '3');

            const text = document.createElementNS(SVG_NS, 'text');
            text.setAttribute('x', String(sx));
            text.setAttribute('y', String(sy + 6));
            text.setAttribute('text-anchor', 'middle');
            text.setAttribute('fill', '#FAF5EB');
            text.setAttribute('font-size', '18');
            text.setAttribute('font-weight', '700');
            text.textContent = String(line.symbol || '•');

            g.appendChild(circle);
            g.appendChild(text);
            this.svgEl.appendChild(g);
        });

        this.renderLegend();
        this.updateCallout(null);
    }

    drawDemoSilhouette() {
        const handPath = document.createElementNS(SVG_NS, 'path');
        handPath.setAttribute(
            'd',
            'M355 1135 C340 1000 322 925 270 835 C220 750 185 680 182 615 C179 565 215 535 250 560 C282 582 308 638 332 678 L330 330 C330 285 376 280 385 326 L402 525 L430 225 C436 180 486 180 492 225 L504 510 L548 250 C556 205 606 212 606 258 L595 535 L662 340 C674 300 722 315 712 360 L664 600 C705 655 726 765 710 885 C695 995 660 1060 645 1135 Z'
        );
        handPath.setAttribute('fill', '#FAF5EB');
        handPath.setAttribute('stroke', '#CFA860');
        handPath.setAttribute('stroke-width', '5');
        this.svgEl.appendChild(handPath);
    }

    buildSmoothPath(coords) {
        if (coords.length < 2) return '';
        let d = `M ${coords[0][0]} ${coords[0][1]}`;
        for (let i = 1; i < coords.length - 1; i += 1) {
            const mx = Math.round((coords[i][0] + coords[i + 1][0]) / 2);
            const my = Math.round((coords[i][1] + coords[i + 1][1]) / 2);
            d += ` Q ${coords[i][0]} ${coords[i][1]} ${mx} ${my}`;
        }
        const last = coords[coords.length - 1];
        d += ` L ${last[0]} ${last[1]}`;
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
                path.classList.toggle('is-selected', Boolean(featureId && match));
                path.classList.toggle('is-dimmed', Boolean(featureId && !match));
                path.setAttribute('stroke-width', match ? '10' : '7');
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
            this.calloutEl.textContent = 'Chạm vào bất kỳ đường chỉ nào trên bản đồ để xem mô tả ngắn và cuộn tới phần luận giải tương ứng.';
            return;
        }
        this.calloutEl.textContent = `${line.feature_id}: ${line.short_note || line.label}`;
    }
}
