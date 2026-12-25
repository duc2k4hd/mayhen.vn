/**
 * Chỉ tải ảnh bề mặt của vật đang thấy. Trong lúc chờ, vật hiện bằng màu trung bình của ảnh đó.
 * Vật ngoài khung hình hoặc sau tường chưa được tải cho tới khi khách đi tới hoặc quay sang.
 */
import { LoadQueue } from './mayhen-load-queue.js?v=20261225b';

export class TextureStream {
    /** @param {(blob: Blob) => Promise<ImageBitmap>} decode */
    constructor(gl, decode) {
        this.gl = gl;
        this.decode = decode;
        this.waiting = new Map(); // texture -> địa chỉ, chưa ai cần tới
        this.queue = new LoadQueue(6);
        this.pending = 0;
        this.hidden = new Set(); // ảnh tạm trong suốt nên không thể tự dò xem có thấy được không
        this.probes = [];
        this.probeFrame = 0;
        this.aniso = gl.getExtension('EXT_texture_filter_anisotropic');
        this.maxAniso = this.aniso ? Math.min(8, gl.getParameter(this.aniso.MAX_TEXTURE_MAX_ANISOTROPY_EXT)) : 0;
    }

    /** Tạo texture tạm một điểm ảnh; ảnh thật được nạp vào chính texture này khi cần. */
    create(url, placeholder) {
        const gl = this.gl;
        const texture = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, texture);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, 1, 1, 0, gl.RGBA, gl.UNSIGNED_BYTE, new Uint8Array(placeholder || [255, 255, 255, 255]));
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
        this.waiting.set(texture, url);
        if (placeholder?.[3] === 0) this.hidden.add(texture);
        return texture;
    }

    /** Chất liệu còn ảnh chưa tải và cần dò xem có lộ ra trong khung hình không. */
    needsProbe(material) {
        if (material.texturesRequested || !this.waiting.size) return false;
        const hasWaiting = [material.baseTex, material.emissiveTex, material.normalTex, material.mrTex].some((texture) => this.waiting.has(texture));
        if (!hasWaiting) material.texturesRequested = true;
        return hasWaiting && !this.hidden.has(material.baseTex);
    }

    /**
     * Khi khung hình đã đủ tường và đồ vật, vẽ lại (không ra màu) các vật chưa có ảnh để hỏi GPU
     * xem chúng có điểm ảnh nào lộ ra không. Lộ ra mới tải ảnh.
     */
    probe(items, draw) {
        const gl = this.gl;
        this.probes = this.probes.filter(({ query, material }) => {
            if (!gl.getQueryParameter(query, gl.QUERY_RESULT_AVAILABLE)) return true;
            if (gl.getQueryParameter(query, gl.QUERY_RESULT)) this.request(material);
            gl.deleteQuery(query);
            return false;
        });
        if (!items.length || this.probes.length || ++this.probeFrame % 8 !== 0) return;

        const byMaterial = new Map();
        for (const item of items) {
            if (!byMaterial.has(item.mat)) byMaterial.set(item.mat, []);
            byMaterial.get(item.mat).push(item);
        }
        gl.colorMask(false, false, false, false);
        gl.depthMask(false);
        gl.depthFunc(gl.LEQUAL);
        for (const [material, group] of byMaterial) {
            const query = gl.createQuery();
            gl.beginQuery(gl.ANY_SAMPLES_PASSED, query);
            group.forEach(draw);
            gl.endQuery(gl.ANY_SAMPLES_PASSED);
            this.probes.push({ query, material });
        }
        gl.depthFunc(gl.LESS);
        gl.depthMask(true);
        gl.colorMask(true, true, true, true);
    }

    /** Tải ảnh của chất liệu này. */
    request(material) {
        if (material.texturesRequested || !this.waiting.size) return;
        material.texturesRequested = true;
        for (const texture of [material.baseTex, material.emissiveTex, material.normalTex, material.mrTex]) {
            const url = texture && this.waiting.get(texture);
            if (!url) continue;
            this.waiting.delete(texture);
            this.pending++;
            this.queue.add(url, () => this._load(texture, url)).catch(() => {
                // Lỗi mạng: giữ màu tạm và cho phép thử lại ở lần vẽ sau.
                this.waiting.set(texture, url);
                setTimeout(() => { material.texturesRequested = false; }, 4000);
            }).finally(() => { this.pending--; });
        }
    }

    async _load(texture, url) {
        const response = await fetch(url);
        if (!response.ok) throw new Error(`HTTP_${response.status}`);
        const bitmap = await this.decode(await response.blob());
        await this.queue.uploadSlot();
        const gl = this.gl;
        gl.activeTexture(gl.TEXTURE0);
        const bound = gl.getParameter(gl.TEXTURE_BINDING_2D);
        gl.bindTexture(gl.TEXTURE_2D, texture);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, bitmap);
        gl.generateMipmap(gl.TEXTURE_2D);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.REPEAT);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.REPEAT);
        if (this.maxAniso > 1) gl.texParameterf(gl.TEXTURE_2D, this.aniso.TEXTURE_MAX_ANISOTROPY_EXT, this.maxAniso);
        gl.bindTexture(gl.TEXTURE_2D, bound);
        bitmap.close();
    }
}
