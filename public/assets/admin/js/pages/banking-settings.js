/**
 * MAYHEN.VN — ADMIN DUAL PAYMENT GATEWAY (SEPAY & TINOPAY) CONTROLLER
 * Pure Vanilla ES Module — Zero External Libraries
 */
document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('mayhen-admin-banking-app');
    if (!root) {
        return;
    }

    const radioInputs = Array.from(root.querySelectorAll('input[name="active_gateway"]'));
    const radioCards = Array.from(root.querySelectorAll('[data-gateway-card]'));
    const tabButtons = Array.from(root.querySelectorAll('[data-gateway-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-gateway-panel]'));

    const previewBadge = document.getElementById('mayhen-qr-preview-badge');
    const previewImg = document.getElementById('mayhen-qr-preview-img');
    const previewName = document.getElementById('mayhen-qr-preview-name');
    const previewAcc = document.getElementById('mayhen-qr-preview-acc');
    const previewRootAcc = document.getElementById('mayhen-qr-preview-root-acc');
    const previewBank = document.getElementById('mayhen-qr-preview-bank');
    const defaultBrandName = root.dataset.brandAscii || 'MAY HEN ATELIER';

    const getSelectedGateway = () => {
        const checked = radioInputs.find((input) => input.checked);
        return checked ? checked.value : 'tinopay';
    };

    const showTabPanel = (gateway) => {
        tabButtons.forEach((btn) => {
            const isMatch = btn.dataset.gatewayTab === gateway;
            btn.classList.toggle('is-active', isMatch);
            btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
        });
        panels.forEach((panel) => {
            const isMatch = panel.dataset.gatewayPanel === gateway;
            panel.hidden = !isMatch;
        });
    };

    const syncBankHiddenName = (gateway) => {
        const selectEl = document.getElementById(`${gateway}_bank_code`);
        const hiddenEl = document.getElementById(`${gateway}_bank_name`);
        if (!selectEl || !hiddenEl) {
            return;
        }
        const opt = selectEl.options[selectEl.selectedIndex];
        const shortName = opt ? opt.getAttribute('data-name') : '';
        if (shortName) {
            hiddenEl.value = shortName;
        }
    };

    const updateQrPreview = () => {
        const gw = getSelectedGateway();
        const bankCode = (document.getElementById(`${gw}_bank_code`)?.value || (gw === 'tinopay' ? 'BIDV' : 'MB')).trim();
        const bankName = (document.getElementById(`${gw}_bank_name`)?.value || bankCode).trim();
        const rootAccount = (document.getElementById(`${gw}_bank_account`)?.value || '').trim();
        const virtualAccount = gw === 'tinopay'
            ? (document.getElementById('tinopay_virtual_account')?.value || '').trim()
            : '';
        const accountName = (document.getElementById(`${gw}_bank_account_name`)?.value || defaultBrandName).trim();
        const qrTemplate = (document.getElementById(`${gw}_qr_template`)?.value || (gw === 'tinopay' ? 'compact' : 'compact2')).trim();
        const shopName = gw === 'tinopay'
            ? (document.getElementById('tinopay_shop_name')?.value || 'Hộ kinh doanh Thiệp cưới online Mây Hẹn').trim()
            : '';

        const targetAcc = virtualAccount !== '' ? virtualAccount : (rootAccount || (gw === 'tinopay' ? '8803470055' : '0000000552004'));
        let qrUrl = '';
        if (gw === 'tinopay') {
            const normalizedTpl = ['compact', 'standee', 'qronly'].includes(qrTemplate) ? qrTemplate : 'compact';
            const params = new URLSearchParams({
                bank: bankCode,
                acc: targetAcc,
                template: normalizedTpl,
                amount: '99000',
                des: 'MHDEMO12345',
            });
            if (accountName !== '') {
                params.set('holder', accountName);
            }
            if (shopName !== '') {
                params.set('shop', shopName);
            }
            qrUrl = `https://api.tino.vn/vietqr/img?${params.toString().replace(/\+/g, '%20')}`;
        } else {
            qrUrl = `https://img.vietqr.io/image/${encodeURIComponent(bankCode)}-${encodeURIComponent(targetAcc)}-${encodeURIComponent(qrTemplate)}.png?accountName=${encodeURIComponent(accountName)}&amount=99000&addInfo=MHDEMO12345`;
        }

        if (previewBadge) {
            previewBadge.textContent = gw === 'tinopay' ? 'Đang chọn: TinoPay' : 'Đang chọn: SePay';
        }
        if (previewImg) {
            previewImg.src = qrUrl;
            previewImg.alt = `VietQR ${gw === 'tinopay' ? 'TinoPay' : 'SePay'} Demo Preview`;
        }
        if (previewName) {
            previewName.textContent = accountName || defaultBrandName;
        }
        if (previewAcc) {
            previewAcc.textContent = virtualAccount !== '' ? `VA nhận tiền: ${virtualAccount}` : `STK: ${targetAcc}`;
        }
        if (previewRootAcc) {
            if (virtualAccount !== '' && rootAccount !== '') {
                previewRootAcc.textContent = `TK gốc liên kết: ${rootAccount}`;
                previewRootAcc.hidden = false;
            } else {
                previewRootAcc.textContent = '';
                previewRootAcc.hidden = true;
            }
        }
        if (previewBank) {
            previewBank.textContent = `Ngân hàng: ${bankName} (${bankCode})`;
        }
    };

    const syncRadioCards = () => {
        const gw = getSelectedGateway();
        radioCards.forEach((card) => {
            card.classList.toggle('is-selected', card.dataset.gatewayCard === gw);
        });
    };

    radioInputs.forEach((radio) => {
        radio.addEventListener('change', () => {
            syncRadioCards();
            showTabPanel(radio.value);
            updateQrPreview();
        });
    });

    tabButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            showTabPanel(btn.dataset.gatewayTab || 'tinopay');
        });
    });

    ['sepay', 'tinopay'].forEach((gw) => {
        const bankSelect = document.getElementById(`${gw}_bank_code`);
        if (bankSelect) {
            bankSelect.addEventListener('change', () => {
                syncBankHiddenName(gw);
                updateQrPreview();
            });
        }

        ['bank_account', 'virtual_account', 'bank_account_name', 'shop_name', 'qr_template'].forEach((field) => {
            const el = document.getElementById(`${gw}_${field}`);
            if (el) {
                el.addEventListener('input', updateQrPreview);
                el.addEventListener('change', updateQrPreview);
            }
        });
    });

    syncRadioCards();
    showTabPanel(getSelectedGateway());
    updateQrPreview();
});
