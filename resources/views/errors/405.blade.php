@php
  $errorBrandName = \App\Models\PlatformSetting::getBrandName();
  $errorBrandNameUpper = \App\Models\PlatformSetting::getBrandNameUpper();
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#faf7f3">
  <meta name="robots" content="noindex, nofollow">
  <meta name="application-name" content="{{ $errorBrandName }}">
  <meta name="description" content="Phương thức truy cập không được hỗ trợ tại đường dẫn này. Quay về trang chính để tiếp tục trải nghiệm {{ $errorBrandName }}.">
  <title>405 – Phương thức không hợp lệ | {{ $errorBrandName }}</title>
  @include('client.components.favicon')
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
  <style>
    /* MAY HEN / 405 — standalone HTML + CSS. No libraries, no CDN JS. */
    :root {
      --mayhen-error-405-bg: #faf7f3;
      --mayhen-error-405-paper: #fffdfa;
      --mayhen-error-405-rose: #805052;
      --mayhen-error-405-rose-dark: #653d43;
      --mayhen-error-405-gold: #b58e6f;
      --mayhen-error-405-gold-light: #e3cbb3;
      --mayhen-error-405-ink: #403539;
      --mayhen-error-405-muted: #8b7975;
      --mayhen-error-405-border: #e8dad2;
      --mayhen-error-405-body-font: 'Inter', 'Segoe UI', Tahoma, Arial, sans-serif;
      --mayhen-error-405-title-font: 'Playfair Display', 'Times New Roman', Georgia, serif;
      --mayhen-error-405-shadow: 0 28px 85px rgba(91, 59, 53, .085), 0 3px 16px rgba(91, 59, 53, .035);
    }
    *, *::before, *::after { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      min-height: 100dvh;
      display: grid;
      place-items: center;
      padding: clamp(16px, 3.2vw, 44px);
      font-family: var(--mayhen-error-405-body-font);
      color: var(--mayhen-error-405-ink);
      background:
        radial-gradient(ellipse 46% 55% at -8% 0%, rgba(221, 188, 175, .24), transparent 95%),
        radial-gradient(ellipse 44% 46% at 105% 96%, rgba(218, 189, 169, .23), transparent 95%),
        var(--mayhen-error-405-bg);
    }
    .mayhen_error_405_shell {
      position: relative;
      width: min(920px, 100%);
      overflow: hidden;
      border: 1px solid #e7d9cf;
      border-radius: 24px;
      background: var(--mayhen-error-405-paper);
      box-shadow: var(--mayhen-error-405-shadow);
      padding: clamp(28px, 4.5vw, 56px);
    }
    .mayhen_error_405_shell::before {
      content: '';
      position: absolute;
      inset: 12px;
      border: 1px solid rgba(190, 157, 128, .35);
      border-radius: 16px;
      pointer-events: none;
    }
    .mayhen_error_405_inner {
      position: relative;
      z-index: 1;
    }
    .mayhen_error_405_header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
      margin-bottom: 32px;
    }
    .mayhen_error_405_brand {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
      color: var(--mayhen-error-405-rose);
      font: 600 18px/1.1 var(--mayhen-error-405-title-font);
      letter-spacing: .12em;
    }
    .mayhen_error_405_pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 6px 14px;
      border-radius: 999px;
      border: 1px solid var(--mayhen-error-405-border);
      background: #fff9f4;
      color: var(--mayhen-error-405-rose);
      font-size: 11px;
      font-weight: 700;
      letter-spacing: .12em;
      text-transform: uppercase;
    }
    .mayhen_error_405_grid {
      display: grid;
      grid-template-columns: minmax(0, 1.2fr) minmax(0, .8fr);
      gap: clamp(24px, 4vw, 48px);
      align-items: center;
    }
    .mayhen_error_405_eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      color: var(--mayhen-error-405-rose);
      font-size: 10.5px;
      font-weight: 700;
      letter-spacing: .2em;
      text-transform: uppercase;
      margin-bottom: 14px;
    }
    .mayhen_error_405_eyebrow_line {
      width: 28px;
      height: 1px;
      background: var(--mayhen-error-405-gold);
    }
    .mayhen_error_405_title {
      margin: 0;
      font: 400 clamp(30px, 3.8vw, 48px)/1.22 var(--mayhen-error-405-title-font);
      letter-spacing: -.015em;
      color: var(--mayhen-error-405-ink);
    }
    .mayhen_error_405_title em {
      color: var(--mayhen-error-405-rose);
      font-style: italic;
    }
    .mayhen_error_405_desc {
      margin: 18px 0 0;
      color: #7c6c68;
      font-size: 14.5px;
      line-height: 1.8;
    }
    .mayhen_error_405_note {
      margin-top: 18px;
      padding: 14px 16px;
      border-radius: 12px;
      border: 1px solid #efe3da;
      background: #fdf8f3;
      color: #6b5854;
      font-size: 13px;
      line-height: 1.65;
    }
    .mayhen_error_405_actions {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      margin-top: 26px;
    }
    .mayhen_error_405_btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 12px 22px;
      border-radius: 999px;
      font-size: 13.5px;
      font-weight: 600;
      text-decoration: none;
      transition: transform .2s ease, box-shadow .2s ease, background-color .2s ease;
    }
    .mayhen_error_405_btn:hover {
      transform: translateY(-1px);
    }
    .mayhen_error_405_btn_primary {
      background: linear-gradient(135deg, var(--mayhen-error-405-rose) 0%, var(--mayhen-error-405-rose-dark) 100%);
      color: #fff;
      box-shadow: 0 8px 20px rgba(128, 80, 82, .22);
    }
    .mayhen_error_405_btn_secondary {
      background: #fffaf5;
      color: var(--mayhen-error-405-rose);
      border: 1px solid #dbc8ba;
    }
    .mayhen_error_405_btn_secondary:hover {
      background: #f7ede6;
    }
    .mayhen_error_405_seal_card {
      display: grid;
      place-items: center;
      padding: 28px 20px;
      border-radius: 18px;
      border: 1px dashed #dfc8b8;
      background: linear-gradient(180deg, #fffcf8 0%, #f9efe7 100%);
      text-align: center;
    }
    .mayhen_error_405_code_num {
      font: 400 clamp(68px, 8vw, 96px)/1 var(--mayhen-error-405-title-font);
      color: var(--mayhen-error-405-rose);
      letter-spacing: -.04em;
    }
    .mayhen_error_405_code_sub {
      margin-top: 8px;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: .2em;
      text-transform: uppercase;
      color: var(--mayhen-error-405-gold);
    }
    .mayhen_error_405_footer {
      margin-top: 32px;
      padding-top: 18px;
      border-top: 1px solid #efe3da;
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      gap: 12px;
      font-size: 12.5px;
      color: var(--mayhen-error-405-muted);
    }
    .mayhen_error_405_footer_links {
      display: flex;
      flex-wrap: wrap;
      gap: 16px;
    }
    .mayhen_error_405_footer_links a {
      color: var(--mayhen-error-405-rose);
      text-decoration: none;
      font-weight: 600;
    }
    .mayhen_error_405_footer_links a:hover {
      text-decoration: underline;
    }
    @media (max-width: 760px) {
      .mayhen_error_405_grid {
        grid-template-columns: 1fr;
      }
      .mayhen_error_405_seal_card {
        order: -1;
        padding: 20px;
      }
    }
  </style>
</head>
<body>
  <main class="mayhen_error_405_shell" role="main">
    <div class="mayhen_error_405_inner">
      <header class="mayhen_error_405_header">
        <a href="{{ route('home') }}" class="mayhen_error_405_brand" aria-label="Về trang chủ {{ $errorBrandName }}">
          <span>{{ $errorBrandNameUpper }}</span>
        </a>
        <span class="mayhen_error_405_pill">HTTP 405 &bull; Method Not Allowed</span>
      </header>

      <section class="mayhen_error_405_grid">
        <div>
          <div class="mayhen_error_405_eyebrow">
            <span class="mayhen_error_405_eyebrow_line"></span>
            <span>Truy cập sai phương thức</span>
          </div>
          <h1 class="mayhen_error_405_title">
            Đường dẫn này chỉ nhận <em>yêu cầu xử lý</em>
          </h1>
          <p class="mayhen_error_405_desc">
            Địa chỉ bạn vừa mở là điểm xử lý dữ liệu nội bộ (ví dụ gửi biểu mẫu hoặc xem trước lịch tự động), không phải trang web hiển thị trực tiếp khi gõ trên thanh địa chỉ trình duyệt.
          </p>
          <div class="mayhen_error_405_note">
            <strong>Gợi ý nhanh:</strong> Nếu bạn đang muốn tra cứu Tử Vi, Bát Tự, Thần Số Học hoặc tạo thiệp cưới, hãy mở trực tiếp trang công cụ tương ứng thay vì mở lại liên kết API/biểu mẫu trung gian.
          </div>
          <div class="mayhen_error_405_actions">
            <a href="{{ route('home') }}" class="mayhen_error_405_btn mayhen_error_405_btn_primary">Về Trang Chủ</a>
            <a href="javascript:history.back()" class="mayhen_error_405_btn mayhen_error_405_btn_secondary">Quay Lại Trang Trước</a>
            <a href="{{ route('tuvi.index') }}" class="mayhen_error_405_btn mayhen_error_405_btn_secondary">Mở Tử Vi Đẩu Số</a>
          </div>
        </div>

        <aside class="mayhen_error_405_seal_card" aria-hidden="true">
          <div class="mayhen_error_405_code_num">405</div>
          <div class="mayhen_error_405_code_sub">Method Not Allowed</div>
        </aside>
      </section>

      <footer class="mayhen_error_405_footer">
        <span>&copy; {{ date('Y') }} {{ $errorBrandName }}. Quiet Luxury Digital Invitations.</span>
        <div class="mayhen_error_405_footer_links">
          <a href="{{ route('templates.index') }}">Kho Mẫu Thiệp</a>
          <a href="{{ route('invitation.create') }}">Tạo Thiệp Ngay</a>
          <a href="{{ route('contact') }}">Hỗ Trợ</a>
        </div>
      </footer>
    </div>
  </main>
</body>
</html>
