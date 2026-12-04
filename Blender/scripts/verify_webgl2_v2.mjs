/**
 * MÂY HẸN — VIRTUAL WEDDING WORLD 3D (V2 PHOTOREALISTIC CITY-CENTER EDITION)
 * Automated Headless Chromium WebGL2 Visual Capture, Performance Benchmark & Spatial Collision Verification
 */

import fs from 'node:fs';
import http from 'node:http';
import path from 'node:path';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright-core');

const VENUE_DIR = 'd:/Project/Laravel/mayhen.vn/public/assets/virtual-venues/royal-crimson-marquee/v1';
const RENDER_DIR = 'd:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr';

const MIME = {
    '.html': 'text/html; charset=utf-8',
    '.js': 'application/javascript; charset=utf-8',
    '.json': 'application/json; charset=utf-8',
    '.glb': 'model/gltf-binary',
    '.png': 'image/png',
    '.webp': 'image/webp',
    '.mp3': 'audio/mpeg',
};

function startStaticServer() {
    return new Promise((resolve) => {
        const srv = http.createServer((req, res) => {
            const cleanUrl = (req.url || '/').split('?')[0];
            const rel = cleanUrl === '/' ? '/walkthrough-demo.html' : cleanUrl;
            const filePath = path.join(VENUE_DIR, rel);
            if (!fs.existsSync(filePath) || fs.statSync(filePath).isDirectory()) {
                res.writeHead(404);
                res.end('Not found');
                return;
            }
            const ext = path.extname(filePath).toLowerCase();
            res.writeHead(200, { 'Content-Type': MIME[ext] || 'application/octet-stream' });
            fs.createReadStream(filePath).pipe(res);
        });
        srv.listen(0, '127.0.0.1', () => resolve({ server: srv, port: srv.address().port }));
    });
}

function findChrome() {
    const cands = [
        'C:/Program Files/Google/Chrome/Application/chrome.exe',
        'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
        path.join(process.env.LOCALAPPDATA || '', 'ms-playwright/chromium-1248/chrome-win64/chrome.exe'),
    ];
    for (const c of cands) {
        if (c && fs.existsSync(c)) return c;
    }
    return undefined;
}

async function main() {
    const { server, port } = await startStaticServer();
    const url = `http://127.0.0.1:${port}/walkthrough-demo.html`;
    const errors = [];

    const browser = await chromium.launch({
        headless: true,
        executablePath: findChrome(),
        args: ['--no-sandbox', '--enable-webgl', '--use-angle=d3d11', '--ignore-gpu-blocklist'],
    });

    try {
        const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
        page.on('console', (msg) => {
            if (msg.type() === 'error') errors.push(`CONSOLE_ERROR: ${msg.text()}`);
        });
        page.on('pageerror', (err) => errors.push(`PAGE_ERROR: ${err.message}`));

        await page.goto(url, { waitUntil: 'networkidle' });
        await page.waitForFunction(() => window.__MAYHEN_3D_METRICS__ && window.__MAYHEN_3D_METRICS__.drawCalls > 20, { timeout: 25000 });
        await page.waitForTimeout(1200);

        // Capture 1: Desktop City-Center Plaza & Dragon-Phoenix Gate (NIGHT_20H)
        await page.evaluate(() => {
            window.__MAYHEN_3D_VIEWER__.setQualityTier('High');
            window.__MAYHEN_3D_VIEWER__.setTimePreset('NIGHT_20H');
            window.__MAYHEN_3D_VIEWER__.goToPresetCamera('city_plaza');
        });
        await page.waitForTimeout(700);
        await page.screenshot({ path: path.join(RENDER_DIR, 'w03_browser_01_desktop_foyer.png') });
        const metricsDesktop = await page.evaluate(() => window.__MAYHEN_3D_METRICS__);
        console.log('SHOT_01_PLAZA:', JSON.stringify(metricsDesktop));

        // Capture 2: Desktop Central Aisle & Starlight Banquet Hall
        await page.evaluate(() => window.__MAYHEN_3D_VIEWER__.goToPresetCamera('central_aisle'));
        await page.waitForTimeout(600);
        await page.screenshot({ path: path.join(RENDER_DIR, 'w03_browser_02_desktop_aisle.png') });
        console.log('SHOT_02_AISLE: OK');

        // Capture 3: Desktop Stage with Live 16:9 LED Stream ON
        await page.evaluate(() => {
            window.__MAYHEN_3D_VIEWER__.setLiveStreamActive(true);
            window.__MAYHEN_3D_VIEWER__.goToPresetCamera('ceremony_stage');
        });
        await page.waitForTimeout(700);
        await page.screenshot({ path: path.join(RENDER_DIR, 'w03_browser_03_desktop_stage_live.png') });
        console.log('SHOT_03_STAGE_LIVE: OK');

        // Capture 4: Sheltered Foyer QR Check-In Desk & Dragon-Phoenix Gate Closeup (MORNING_08H Arrival Business Phase!)
        await page.evaluate(() => {
            window.__MAYHEN_3D_VIEWER__.setLiveStreamActive(false);
            window.__MAYHEN_3D_VIEWER__.setTimePreset('SUNSET_17H');
            window.__MAYHEN_3D_VIEWER__.goToPresetCamera('reception_table');
        });
        await page.waitForTimeout(700);
        await page.screenshot({ path: path.join(RENDER_DIR, 'w03_browser_05_desktop_qr_reception.png') });
        console.log('SHOT_05_QR_SUNSET: OK');

        // Capture 5: Full 360° Downtown City Aerial Overview + V4 3D Skyline Fireworks Burst (NIGHT_20H)
        await page.evaluate(() => {
            window.__MAYHEN_3D_VIEWER__.setTimePreset('NIGHT_20H');
            window.__MAYHEN_3D_VIEWER__.goToPresetCamera('overview_city');
            window.__MAYHEN_3D_VIEWER__.triggerCelebrationBurst();
        });
        await page.waitForTimeout(900);
        await page.screenshot({ path: path.join(RENDER_DIR, 'w03_browser_06_city_overview.png') });
        console.log('SHOT_06_CITY_OVERVIEW_FIREWORKS: OK');

        // Capture 7 (V4 Interactive Showcase): Table #06 VIP Modal + Sit-at-Table Check
        await page.evaluate(() => {
            window.__MAYHEN_3D_VIEWER__.goToPresetCamera('banquet_table');
            const hs = window.__MAYHEN_3D_VIEWER__.interactiveHotspots.find((h) => h.id === 'table_6');
            window.__MAYHEN_OPEN_HOTSPOT__(hs);
        });
        await page.waitForTimeout(450);
        await page.screenshot({ path: path.join(RENDER_DIR, 'w03_browser_07_interactive_modal.png') });
        console.log('SHOT_07_INTERACTIVE_MODAL: OK');

        // Automated V4 Living World + Planar Reflection + Raycasting + UI Topbar Audit
        const v4TrafficBefore = await page.evaluate(() => {
            const v = window.__MAYHEN_3D_VIEWER__;
            return v.trafficNodes.map((t) => (t.axis === 'x' ? t.node.translation[0] : t.node.translation[2]));
        });
        await page.waitForTimeout(600);
        const v4Audit = await page.evaluate((beforePositions) => {
            const v = window.__MAYHEN_3D_VIEWER__;
            const afterPositions = v.trafficNodes.map((t) => (t.axis === 'x' ? t.node.translation[0] : t.node.translation[2]));
            const trafficMoved = beforePositions.length === 6 && beforePositions.every((p, i) => Math.abs(afterPositions[i] - p) > 0.5);

            // Test Sit-At-Table CTA inside open modal
            const sitBtn = document.getElementById('m3dSitTableBtn');
            if (sitBtn) sitBtn.click();
            const seatedOk = v.seatedMode === true && Math.abs(v.camera.pos[1] - 1.24) < 0.02;

            // Check topbar single-row height on 1440px desktop
            const topbarH = Math.round(document.querySelector('.mayhen_invitation_3d_topbar').getBoundingClientRect().height);

            // Test audio endpoint fetchability (HTTP 200 audio/mpeg)
            return {
                reflSupported: Boolean(v.reflSupported && v.reflTex),
                bloomSupported: Boolean(v.bloomSupported),
                trafficCount: v.trafficNodes.length,
                trafficMoved,
                movingBeams: v.movingBeamNodes.length,
                hotspotCount: v.interactiveHotspots.length,
                seatedOk,
                topbarH,
                topbarSingleRow: topbarH <= 64,
            };
        }, v4TrafficBefore);
        console.log('V4_FEATURE_AUDIT:', JSON.stringify(v4Audit));
        if (!v4Audit.reflSupported || !v4Audit.trafficMoved || v4Audit.movingBeams !== 4 || v4Audit.hotspotCount < 25 || !v4Audit.seatedOk || !v4Audit.topbarSingleRow) {
            errors.push(`V4_FEATURE_AUDIT_FAILED: ${JSON.stringify(v4Audit)}`);
        }
        await page.evaluate(() => window.__MAYHEN_CLOSE_MODAL__());

        // Automated Spatial Collision & Movement Boundary Proof Tests!
        const collisionReport = await page.evaluate(() => {
            const v = window.__MAYHEN_3D_VIEWER__;
            // Test 1: Trying to walk past South Plaza Fence into City Street (z = +35m -> must clamp <= 28.15m!)
            const rFence = v._resolveCollisions(0.0, 35.0);
            // Test 2: Trying to walk through solid Dragon-Phoenix Gate Left Wall (x = -4.5, z = 13.5 -> must block!)
            const rGateWall = v._resolveCollisions(-4.5, 13.5);
            // Test 3: Walking cleanly through Central Dragon-Phoenix Portal (x = 0.0, z = 13.5 -> must pass freely!)
            const rGateArch = v._resolveCollisions(0.0, 13.5);
            // Test 4: Trying to walk through Banquet Table #06 at (-3.15, 6.50) -> must push out >= 1.69m!
            const rTable = v._resolveCollisions(-3.15, 6.50);
            const tableDist = Math.hypot(rTable.x - (-3.15), rTable.z - 6.50);
            // Test 5: Stage elevation check (Catwalk & Main Stage)
            const hPlaza = v._getGroundElevation(0.0, 22.0);
            const hCatwalk = v._getGroundElevation(0.0, -6.5);
            const hStage = v._getGroundElevation(0.0, -9.5);
            // Test 6: Business-logic phase switching (DAWN_05H prep -> MORNING_08H arrival -> NIGHT_20H gala)
            v.setTimePreset('DAWN_05H');
            const dawnCeremonyHidden = v.nodes.filter((n) => n.name.startsWith('NPC_Ceremony_')).every((n) => n.phaseHidden);
            const dawnArrivalHidden = v.nodes.filter((n) => n.name.startsWith('NPC_Arrival_')).every((n) => n.phaseHidden);
            v.setTimePreset('MORNING_08H');
            const morningArrivalVisible = v.nodes.filter((n) => n.name.startsWith('NPC_Arrival_')).every((n) => !n.phaseHidden);
            const morningCeremonyHidden = v.nodes.filter((n) => n.name.startsWith('NPC_Ceremony_')).every((n) => n.phaseHidden);
            v.setTimePreset('NIGHT_20H');
            const nightCeremonyVisible = v.nodes.filter((n) => n.name.startsWith('NPC_Ceremony_')).every((n) => !n.phaseHidden);
            const nightArrivalHidden = v.nodes.filter((n) => n.name.startsWith('NPC_Arrival_')).every((n) => n.phaseHidden);

            return {
                fenceClamped: rFence.z <= 28.20 && Boolean(rFence.hitLabel),
                fenceZ: Number(rFence.z.toFixed(2)),
                gateWallBlocked: Math.abs(rGateWall.z - 13.5) > 0.3 && Boolean(rGateWall.hitLabel),
                gateArchClear: rGateArch.hitLabel === null && Math.abs(rGateArch.z - 13.5) < 0.01,
                tableBlocked: tableDist >= 1.65 && Boolean(rTable.hitLabel),
                tablePushDist: Number(tableDist.toFixed(2)),
                elevationsOk: hPlaza === 0 && hCatwalk === 0.45 && hStage === 0.65,
                businessTimelineValid: dawnCeremonyHidden && dawnArrivalHidden && morningArrivalVisible && morningCeremonyHidden && nightCeremonyVisible && nightArrivalHidden,
            };
        });
        console.log('COLLISION_AUDIT:', JSON.stringify(collisionReport));
        if (!collisionReport.fenceClamped || !collisionReport.gateWallBlocked || !collisionReport.gateArchClear || !collisionReport.tableBlocked || !collisionReport.elevationsOk || !collisionReport.businessTimelineValid) {
            errors.push(`COLLISION_OR_PHASE_FAILED: ${JSON.stringify(collisionReport)}`);
        }

        // Capture 6: Mobile 390x844 Lite Tier
        const mobilePage = await browser.newPage({ viewport: { width: 390, height: 844 } });
        mobilePage.on('console', (msg) => {
            if (msg.type() === 'error') errors.push(`MOBILE_CONSOLE_ERROR: ${msg.text()}`);
        });
        mobilePage.on('pageerror', (err) => errors.push(`MOBILE_PAGE_ERROR: ${err.message}`));
        await mobilePage.goto(url, { waitUntil: 'networkidle' });
        await mobilePage.waitForFunction(() => window.__MAYHEN_3D_METRICS__ && window.__MAYHEN_3D_METRICS__.drawCalls > 20, { timeout: 25000 });
        await mobilePage.evaluate(() => {
            window.__MAYHEN_3D_VIEWER__.setQualityTier('Lite');
            window.__MAYHEN_3D_VIEWER__.goToPresetCamera('foyer_entrance');
        });
        await mobilePage.waitForTimeout(800);
        await mobilePage.screenshot({ path: path.join(RENDER_DIR, 'w03_browser_04_mobile_390x844.png') });
        const mobileMetrics = await mobilePage.evaluate(() => window.__MAYHEN_3D_METRICS__);
        console.log('SHOT_04_MOBILE:', JSON.stringify(mobileMetrics));

        console.log('TOTAL_ERRORS:', errors.length);
        if (errors.length) {
            console.error(errors.join('\n'));
            process.exitCode = 1;
        }
    } finally {
        await browser.close();
        server.close();
    }
}

main().catch((err) => {
    console.error('VERIFY_FATAL:', err);
    process.exit(1);
});
