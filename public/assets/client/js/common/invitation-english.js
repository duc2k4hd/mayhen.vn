/**
 * Bản tiếng Anh của thiệp, phần chạy trên trình duyệt.
 * Máy chủ đã dịch trang; tệp này chỉ lo chữ do JavaScript của mẫu thêm vào sau (thông báo, lịch, nút đổi trạng thái).
 */
const VIETNAMESE = /[ăâđêôơưàáảãạằắẳẵặầấẩẫậèéẻẽẹềếểễệìíỉĩịòóỏõọồốổỗộờớởỡợùúủũụừứửữựỳýỷỹỵ]/i;
const WEEKDAYS = { 'thứ hai': 'Monday', 'thứ ba': 'Tuesday', 'thứ tư': 'Wednesday', 'thứ năm': 'Thursday', 'thứ sáu': 'Friday', 'thứ bảy': 'Saturday', 'chủ nhật': 'Sunday' };
const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
const ATTRIBUTES = ['placeholder', 'title', 'aria-label', 'alt'];

const escapeRegExp = (text) => text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

export function createEnglish(entries) {
    const exact = new Map(Object.entries(entries));
    const patterns = [...exact]
        .filter(([key]) => key.includes('{x}'))
        .map(([key, english]) => [new RegExp(`^${key.split('{x}').map(escapeRegExp).join('(.+?)')}$`, 'i'), english]);
    // Câu ghép với tên khách ("Đã ghi nhận phản hồi của" + tên): dịch cụm ở đầu và cuối câu, cụm dài trước.
    const phrases = [...exact]
        .filter(([key]) => key.length >= 8 && !/[#{]/.test(key))
        .sort(([a], [b]) => b.length - a.length)
        .map(([key, english]) => [new RegExp(`^${escapeRegExp(key)}(?!\\p{L})|(?<!\\p{L})${escapeRegExp(key)}$`, 'giu'), english]);

    const fill = (english, values, marker) => {
        const rest = [...values];
        const text = english.includes('|') ? english.split('|')[Number(rest[0]) === 1 ? 0 : 1] : english;
        return text.replace(marker, () => rest.shift() ?? '');
    };

    const date = (text) => {
        let match;
        if (WEEKDAYS[text]) return WEEKDAYS[text];
        if ((match = text.match(/^(\d{1,2}) tháng (\d{1,2})(?:(?:,| năm)? (\d{4}))?$/)) && MONTHS[match[2] - 1]) {
            return `${Number(match[1])} ${MONTHS[match[2] - 1]}${match[3] ? ` ${match[3]}` : ''}`;
        }
        if ((match = text.match(/^tháng (\d{1,2})(?:(?: ?[/·.,-] ?| năm )(\d{4}))?$/)) && MONTHS[match[1] - 1]) {
            return MONTHS[match[1] - 1] + (match[2] ? ` ${match[2]}` : '');
        }
        return null;
    };

    return (source, { wholeOnly = false } = {}) => {
        if (!source || !/\p{L}/u.test(source)) return null;
        // Chữ không dấu ("Trang 2") chỉ dịch khi khớp trọn vẹn, để không đụng vào tiếng Anh có sẵn.
        const exactOnly = wholeOnly || !VIETNAMESE.test(source);
        const [, before, core, after] = source.normalize('NFC').match(/^([^\p{L}\d]*)([\s\S]*?)([^\p{L}\d]*)$/u);
        const text = core.replace(/\s+/g, ' ');
        const lower = text.toLowerCase();
        const numbers = lower.match(/\d+/g) || [];

        let english = date(lower);
        if (english === null && exact.has(lower.replace(/\d+/g, '#'))) {
            english = fill(exact.get(lower.replace(/\d+/g, '#')), numbers, /#/g);
        }
        for (const [pattern, translation] of english === null ? patterns : []) {
            const match = text.match(pattern);
            if (match) {
                english = fill(translation, match.slice(1), /\{x\}/g);
                break;
            }
        }
        if (english === null) {
            if (exactOnly || text.length > 200) return null;
            const replaced = phrases.reduce((result, [pattern, translation]) => result.replace(pattern, () => translation), text);
            if (replaced === text) return null;
            english = replaced;
        }
        if (/\p{L}.*\p{L}/u.test(text) && text === text.toUpperCase()) english = english.toUpperCase();
        return before + english + after;
    };
}

export function watch(translate, root = document.body) {
    const skip = (node) => node.closest?.('script, style, textarea, [data-no-translate]');
    // Lượt đầu chỉ nhận câu khớp trọn vẹn: chữ của chủ thiệp và lời chúc của khách phải còn nguyên.
    let wholeOnly = true;
    const text = (node) => {
        if (!node.parentElement || skip(node.parentElement)) return;
        const english = translate(node.data, { wholeOnly });
        if (english !== null && english !== node.data) node.data = english;
    };
    const attribute = (element, name) => {
        const value = element.getAttribute(name);
        const english = value && !element.closest('[data-no-translate]') ? translate(value, { wholeOnly }) : null;
        if (english !== null && english !== value) element.setAttribute(name, english);
    };
    const tree = (node) => {
        if (node.nodeType === Node.TEXT_NODE) return text(node);
        if (node.nodeType !== Node.ELEMENT_NODE || skip(node)) return;
        const walker = document.createTreeWalker(node, NodeFilter.SHOW_TEXT);
        while (walker.nextNode()) text(walker.currentNode);
        [node, ...node.querySelectorAll('[placeholder], [title], [aria-label], [alt]')].forEach((element) => {
            ATTRIBUTES.forEach((name) => element.hasAttribute(name) && attribute(element, name));
        });
    };

    tree(root);
    wholeOnly = false;
    new MutationObserver((changes) => changes.forEach((change) => {
        if (change.type === 'characterData') text(change.target);
        else if (change.type === 'attributes') attribute(change.target, change.attributeName);
        else change.addedNodes.forEach(tree);
    })).observe(root, { subtree: true, childList: true, characterData: true, attributes: true, attributeFilter: ATTRIBUTES });

    ['alert', 'confirm'].forEach((name) => {
        const original = window[name].bind(window);
        window[name] = (message) => original(translate(String(message)) ?? message);
    });
}

/** Thay phần chủ thiệp tự nhập khi AI dịch xong. Chỉ đổi khi cả đoạn chữ trùng khớp. */
export function applyTranslations(translations, root = document.body) {
    const clean = (value) => value.replace(/\s+/g, ' ').trim();
    const found = new Map(Object.entries(translations).map(([source, english]) => [clean(source).normalize('NFC'), english]));
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) {
        const node = walker.currentNode;
        const english = found.get(clean(node.data).normalize('NFC'));
        if (english && !node.parentElement?.closest('script, style')) node.data = node.data.replace(node.data.trim(), () => english);
    }
}

async function requestTranslations(url) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const response = await fetch(url, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token }, credentials: 'same-origin' });
    if (!response.ok) return;
    applyTranslations((await response.json()).translations || {});
}

const settings = typeof window === 'undefined' ? null : window.__MAYHEN_ENGLISH;
if (settings) {
    watch(createEnglish(settings.entries));
    if (settings.autoTranslateUrl) requestTranslations(settings.autoTranslateUrl).catch(() => {});
}
