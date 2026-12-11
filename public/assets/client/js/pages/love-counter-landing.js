/* ==========================================================================
   TRANG SEO ĐẾM NGÀY YÊU ONLINE (/dem-ngay-yeu) — TÍNH NHANH NGÀY YÊU
   Pure Vanilla JS ES Module
   ========================================================================== */

const MILESTONE_STEPS = [
    { days: 100, title: 'Kỷ niệm 100 ngày' },
    { days: 200, title: 'Kỷ niệm 200 ngày' },
    { days: 365, title: 'Kỷ niệm 1 năm' },
    { days: 500, title: 'Kỷ niệm 500 ngày' },
    { days: 730, title: 'Kỷ niệm 2 năm' },
    { days: 1000, title: 'Kỷ niệm 1.000 ngày' },
    { days: 1095, title: 'Kỷ niệm 3 năm' },
    { days: 1300, title: 'Kỷ niệm 1.300 ngày' },
    { days: 1500, title: 'Kỷ niệm 1.500 ngày' },
    { days: 1826, title: 'Kỷ niệm 5 năm' },
    { days: 2000, title: 'Kỷ niệm 2.000 ngày' },
    { days: 3000, title: 'Kỷ niệm 3.000 ngày' },
];

function formatVi(num) {
    return new Intl.NumberFormat('vi-VN').format(num);
}

function calculateLoveStats(isoDate) {
    const parts = String(isoDate || '').split('-').map((n) => parseInt(n, 10));
    if (parts.length !== 3 || parts.some(Number.isNaN)) return null;

    const start = new Date(parts[0], parts[1] - 1, parts[2]);
    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    const diffMs = Math.max(0, today.getTime() - start.getTime());
    const totalDays = Math.floor(diffMs / 86400000);
    const totalWeeks = Math.floor(totalDays / 7);

    let years = today.getFullYear() - start.getFullYear();
    let months = today.getMonth() - start.getMonth();
    let days = today.getDate() - start.getDate();

    if (days < 0) {
        days += new Date(today.getFullYear(), today.getMonth(), 0).getDate();
        months -= 1;
    }
    if (months < 0) {
        months += 12;
        years -= 1;
    }
    if (years < 0) {
        years = 0;
        months = 0;
        days = 0;
    }

    let next = MILESTONE_STEPS.find((m) => m.days > totalDays);
    if (!next) {
        const nextRound = Math.ceil((totalDays + 1) / 500) * 500;
        next = { days: nextRound, title: `Kỷ niệm ${formatVi(nextRound)} ngày` };
    }

    return {
        totalDays,
        totalWeeks,
        years,
        months,
        days,
        nextTitle: next.title,
        daysLeft: Math.max(1, next.days - totalDays),
    };
}

document.addEventListener('DOMContentLoaded', () => {
    const dateInput = document.getElementById('mayhenLoveCalcDate');
    const daysEl = document.getElementById('mayhenLoveCalcDays');
    const heroPreviewEl = document.getElementById('mayhenLoveHeroDaysPreview');
    const breakdownEl = document.getElementById('mayhenLoveCalcBreakdown');
    const weeksEl = document.getElementById('mayhenLoveCalcWeeks');
    const nextEl = document.getElementById('mayhenLoveCalcNext');
    const nextMetaEl = document.getElementById('mayhenLoveCalcNextMeta');

    if (!dateInput) return;

    const update = () => {
        const stats = calculateLoveStats(dateInput.value);
        if (!stats) return;
        if (daysEl) daysEl.textContent = formatVi(stats.totalDays);
        if (heroPreviewEl) heroPreviewEl.textContent = new Intl.NumberFormat('en-US').format(stats.totalDays);
        if (breakdownEl) breakdownEl.textContent = `${stats.years} năm • ${stats.months} tháng • ${stats.days} ngày`;
        if (weeksEl) weeksEl.textContent = `${formatVi(stats.totalWeeks)} tuần`;
        if (nextEl) nextEl.textContent = stats.nextTitle;
        if (nextMetaEl) nextMetaEl.textContent = `Còn ${formatVi(stats.daysLeft)} ngày tới`;
    };

    dateInput.addEventListener('change', update);
    dateInput.addEventListener('input', update);
    update();
});
