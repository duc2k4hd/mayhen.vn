{{-- Hộp thoại hướng dẫn cài ứng dụng Đếm Ngày Yêu lên màn hình chính (iPhone/iPad, Android, Máy tính) --}}
<div class="mayhen_love_pwa_modal" id="mayhenLovePwaModal" role="dialog" aria-modal="true" aria-labelledby="mayhenLovePwaModalTitle" hidden>
    <div class="mayhen_love_pwa_dialog">
        <button type="button" class="mayhen_love_pwa_close" data-pwa-modal-close aria-label="Đóng hướng dẫn cài ứng dụng">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/></svg>
        </button>

        <div class="mayhen_love_pwa_head">
            <img
                src="{{ asset('assets/client/images/love-counter/pwa/logo-app.webp') }}"
                alt="Biểu tượng ứng dụng Đếm Ngày Yêu Mây Hẹn"
                width="60"
                height="60"
                class="mayhen_love_pwa_icon"
                loading="lazy"
                decoding="async"
            >
            <div>
                <h3 id="mayhenLovePwaModalTitle">Cài Đếm Ngày Yêu lên thiết bị</h3>
                <p>Mở toàn màn hình mượt mà từ màn hình chính — không chiếm dung lượng, không quảng cáo.</p>
            </div>
        </div>

        <div class="mayhen_love_pwa_tabs" role="tablist" aria-label="Chọn thiết bị của bạn">
            <button type="button" class="mayhen_love_pwa_tab is-active" role="tab" aria-selected="true" data-pwa-guide-tab="ios">iPhone / iPad</button>
            <button type="button" class="mayhen_love_pwa_tab" role="tab" aria-selected="false" data-pwa-guide-tab="android">Android</button>
            <button type="button" class="mayhen_love_pwa_tab" role="tab" aria-selected="false" data-pwa-guide-tab="desktop">Máy tính</button>
        </div>

        <div class="mayhen_love_pwa_panels">
            <ol class="mayhen_love_pwa_steps" data-pwa-guide-panel="ios">
                <li>Mở trang này bằng trình duyệt <strong>Safari</strong> trên iPhone hoặc iPad.</li>
                <li>Chạm vào biểu tượng <strong>Chia sẻ</strong> (ô vuông có mũi tên hướng lên) ở thanh dưới cùng.</li>
                <li>Cuộn xuống chọn <strong>Thêm vào Màn hình chính</strong> rồi bấm <strong>Thêm</strong> để hoàn tất.</li>
            </ol>

            <ol class="mayhen_love_pwa_steps" data-pwa-guide-panel="android" hidden>
                <li>Mở trang này bằng trình duyệt <strong>Chrome</strong> hoặc <strong>Samsung Internet</strong>.</li>
                <li>Chạm biểu tượng <strong>ba chấm (⋮)</strong> ở góc trên bên phải màn hình.</li>
                <li>Chọn <strong>Cài đặt ứng dụng</strong> (hoặc <em>Thêm vào màn hình chính</em>) và xác nhận <strong>Cài đặt</strong>.</li>
            </ol>

            <ol class="mayhen_love_pwa_steps" data-pwa-guide-panel="desktop" hidden>
                <li>Mở trang này trên <strong>Google Chrome</strong>, <strong>Microsoft Edge</strong> hoặc <strong>Safari (macOS)</strong>.</li>
                <li>Nhấp vào biểu tượng <strong>Cài đặt ứng dụng</strong> ở góc phải thanh địa chỉ (hoặc chọn <em>Tệp → Thêm vào Dock</em> trên Safari).</li>
                <li>Xác nhận <strong>Cài đặt</strong> để mở Đếm Ngày Yêu như một ứng dụng độc lập trên máy tính.</li>
            </ol>
        </div>

        <div class="mayhen_love_pwa_foot">
            <button type="button" class="mayhen_love_pwa_done_btn" data-pwa-modal-close>Đã hiểu</button>
        </div>
    </div>
</div>
