<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

### ⚠️ MANDATORY AI PROTOCOL — CONTEXT MANAGEMENT
- **READ FIRST**: Any AI Agent (Gemini, Claude, GPT, Cursor, etc.) working on this repository **MUST ALWAYS READ `context.gemini.md` FIRST** before undertaking any task or writing any code.
- **ALWAYS UPDATE AFTER CODING**: After finishing any task, bugfix, or new feature inside the project repo, the AI **MUST UPDATE `context.gemini.md`** to record all changes, new routes, UI updates, and current project state so the repository context on Git is always 100% up-to-date for future sessions. *Lưu ý quan trọng*: Khi thao tác hoặc sửa file ngoài dự án (ví dụ ổ `D:\...`, file tạm...), tuyệt đối **KHÔNG** ghi vào context.
- **ALWAYS PROVIDE VIETNAMESE COMMIT MESSAGE (NEVER AUTO-COMMIT)**: Sau mỗi lần hoàn thành sửa code / tính năng / sửa lỗi, **BẮT BUỘC tự động đính kèm sẵn gợi ý nội dung Git Commit bằng Tiếng Việt có dấu** (mở đầu chuẩn Conventional Commits như `feat(...)`, `fix(...)`, `refactor(...)`, `style(...)`, mức độ chi tiết vừa đủ đọc hiểu) ở cuối câu trả lời mà **không để người dùng phải nhắc lại**. Tuyệt đối không tự chạy lệnh `git commit` hay `git push`.
- **TRANSPARENT FILE EDITING**: Always edit files directly using `edit_file` so the user can inspect the visual diff for every single change. Never use hidden background scripts (python/powershell/bash) to modify source files without user visibility.
- **HARDWARE PROTECTION — CPU THẤP NHẤT CÓ THỂ (1 LUỒNG, ƯU TIÊN THẤP NHẤT)**: Chậm hơn cũng được. Luôn bảo vệ CPU/GPU/phần cứng máy tính khi chạy bất kỳ lệnh nặng nào (Blender, Playwright/Headless Chrome/SwiftShader, Pest/PHPUnit, Vite/Node build, Python/NumPy).
  1. *Chạy tuần tự & khóa vào đúng 1 luồng CPU*: Luôn chạy các lệnh nặng **tuần tự** (chỉ 1 tiến trình nặng tại một thời điểm). Trước khi chạy, hạ chính shell đang dùng: `$me = Get-Process -Id $PID; $me.ProcessorAffinity = [IntPtr]1; $me.PriorityClass = 'Idle'` (mọi tiến trình con tự kế thừa; máy 16 luồng -> tối đa ~6% CPU). Với Bash tool thì bọc lệnh bằng `cmd //c "start /b /wait /low /affinity 1 ..."`.
  2. *Blender*: Luôn truyền `-t 1` kết hợp `$env:OMP_NUM_THREADS=1; $env:OPENBLAS_NUM_THREADS=1; $env:MKL_NUM_THREADS=1`, chạy sau khi đã khóa shell như mục 1.
     - **Tiết kiệm RAM (tránh hỏng/treo máy)**: (a) Chỉ cần thông tin (lưới, morph, xương, texture, số đỉnh) thì **KHÔNG mở Blender**, đọc phần JSON của GLB bằng `node`. (b) Cần nhìn hình thì chạy nền `-b --factory-startup -t 1`, **không bao giờ mở giao diện**, mỗi lần một tiến trình và một file GLB, dùng [`snapshot_glb.py`](Blender/scripts/snapshot_glb.py) (Workbench, 360x480, tắt undo; đo được đỉnh ~400 MB ≈ 1,3% của 31 GB). (c) Không render Cycles/EEVEE, không nạp cả sảnh `.glb` chỉ để xem một chi tiết; nếu bắt buộc thì hỏi người dùng trước.
  3. *Playwright / Headless Chrome / WebGL2 SwiftShader*: Bắt buộc khóa 1 luồng như mục 1, chỉ mở **1 tab**, truyền thêm `--renderer-process-limit=1`, và dùng độ phân giải vừa đủ (VD: `1280x720`, mức `medium`) thay vì ép render đa khung 2K/Ultra kéo dài.
  4. *Pest / PHPUnit / Node / Vite*: Chạy tuần tự (không bật `--parallel` chiếm toàn bộ lõi), giữ `$env:UV_THREADPOOL_SIZE=1; $env:RAYON_NUM_THREADS=1`, và luôn lọc chạy bộ test hẹp nhất liên quan đến thay đổi (`--filter` hoặc file test cụ thể).
- **RESEARCH FIRST (GITHUB / OPEN SOURCE)**: Đối với những chức năng chưa quen thuộc, đừng viết từ con số 0, hãy tìm kiếm các dự án mã nguồn mở trên GitHub để so sánh ý tưởng trước khi bắt tay vào làm.
- **TEST FILES LOCATION**: Khi viết file test, bắt buộc phải đặt trong `tests/` (`tests/Feature/` hoặc `tests/Unit/`). Các file test tạm thời có thể xóa đi sau khi hoàn tất kiểm tra và code xong để giữ kho mã nguồn tinh gọn.
- **TEMPLATE CREATION LOGIC**: Khi tạo mẫu thiệp mới hoặc sửa mẫu thiệp cũ, **BẮT BUỘC TUÂN THỦ ĐÚNG 9 NGUYÊN TẮC CHUẨN HÓA** để tạo thiệp trơn tru, mượt mà và chuyển mẫu không bị lỗi:
  1. *Khung 10 Section Tiêu Chuẩn*: Mọi mẫu thiệp bắt buộc có đủ 10 Section theo đúng thứ tự logic chuẩn hóa (1. Opening -> 2. Hero Cover -> 3. Love Story & Quote -> 4. Family & Couple -> 5. Countdown & Calendar -> 6. Events & Maps -> 7. Timeline -> 8. Dresscode -> 9. Album 10 Photos -> 10. Gift, Interactive & Ending). Chi tiết xem tại `.agents/skills/mayhen-invitation-standards/SKILL.md`.
  2. *Hệ thống Class Chuẩn Toàn Cục (`mayhen_invitation_*`)*: 100% mẫu thiệp dùng chung hệ thống class BEM cốt lõi bất biến. Tùy biến kiểu dáng theo mẫu bằng Modifier (ví dụ: `mayhen_invitation_hero--celestial`).
  3. *100% Flow Layout (Flexbox & CSS Grid)*: Tự co giãn theo nội dung, tuyệt đối CẤM layout định vị tuyệt đối `position: absolute` kéo-thả kiểu LadiPage.
  4. *Hợp đồng Live Sync Tuyệt Đối*: Gắn đầy đủ `data-sync-target="{tên_trường}"` cho mọi vị trí hiển thị dữ liệu trong `template.blade.php`, tuyệt đối không hardcode tĩnh.
  5. *Phòng vệ nhúng Studio Editor (`$isEmbed = true`)*: Tự động mở sẵn cánh thiệp (`opened`), ẩn màn mở đầu (`display: none !important;`), không gắn class khóa cuộn `no-scroll` lên `html`/`body`, cưỡng chế `.card-wrapper { display: block !important; }` để không bao giờ bị màn hình trắng trơn.
  6. *Phòng vệ ảnh lỗi & 100% Local Assets*: Mọi hàm `$resolveAsset` phải có fallback chỉ đến file ảnh có thật trong thư mục `assets/` của mẫu. CẤM tuyệt đối dùng URL từ server bên ngoài (`builder.27biggroup.com`, `ladicdn.com`, `unsplash.com`, `iili.io`). Toàn bộ ảnh, font, icon, audio phải tải về và đặt trực tiếp trong `assets/` của mẫu đó.
  7. *Kế thừa Layout chung*: Mọi mẫu thiệp bắt buộc `@extends('client.layouts.invitation')` để tích hợp tự động `editor-bridge.blade.php` và handshake 2 chiều `MAYHEN_BRIDGE_READY`.
  8. *Bắt buộc có Ký tên & RSVP, CẤM tuyệt đối chèn ảnh cặp đôi vào 2 phần này*: Mọi mẫu thiệp bắt buộc có đủ Sổ ký tên (`Signature`) và Xác nhận tham dự (`RSVP`). Tuyệt đối CẤM đặt ảnh chụp cặp đôi hay ảnh stock người vào 2 phần này (cả ảnh nền canvas ký tên và ảnh minh họa RSVP). Chỉ được phép dùng hiệu ứng thuần (CSS canvas, stardust), sticker SVG, tem niêm phong sáp (wax seal) hoặc hoa văn đồ họa hoàng gia để trang trí, ngăn chặn việc thiệp mời của khách xuất hiện ảnh của người lạ.
  9. *Bắt buộc có bản tiếng Anh*: Mọi câu tiếng Việt cứng của mẫu (Blade, `script.js`, giá trị mặc định) phải có bản tiếng Anh tự soạn trong `{slug}/lang/en.json` hoặc đã có sẵn ở `resources/i18n/invitation/en.json`; không gọi AI để dịch chữ cứng. `tests/Feature/InvitationEnglishTest.php` phải đạt. Quy tắc viết xem mục 1.7 của `.agents/skills/mayhen-invitation-standards/SKILL.md`.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.
- After the feature tests pass, ask the user to run the complete suite with `php artisan test --compact`.

=== mayhen rules ===

# MÂY HẸN (MAYHEN.VN) PROJECT RULES

## 1. Brand & Aesthetic
- Style: Quiet Luxury, Editorial, Minimal, Romantic, Modern.
- Tone: Warm Cream, Soft Beige, Ivory White, Charcoal, Muted Gold, Dusty Rose, Sage Green.
- Focus: High-emotional value, beautiful invitations, smooth natural animations, mobile-first excellence.

## 2. Frontend Strict Rules
- BẮT BUỘC: HTML thuần + CSS thuần + JavaScript thuần (Native ES Modules).
- CẤM TUYỆT ĐỐI: Bootstrap, Tailwind CSS, Bulma, Foundation, jQuery, Vue, React, Alpine.js, GSAP, Anime.js, AOS, Swiper.js, Slick Slider.
- CẤM: Không sử dụng CDN bên ngoài, không nhúng inline style hoặc script vào Blade.
- MANDATORY CSS CLASS PREFIX:
  - Client Home: `mayhen_home_*`
  - Client Services: `mayhen_service_*`
  - Client Pricing: `mayhen_pricing_*`
  - Client Templates: `mayhen_templates_*`
  - Client Template Detail: `mayhen_template_detail_*`
  - Client Blog: `mayhen_blog_*`
  - Client About: `mayhen_about_*`
  - Client Contact: `mayhen_contact_*`
  - Client FAQ: `mayhen_faq_*`
  - Client Auth: `mayhen_auth_*`
  - Client Dashboard: `mayhen_dashboard_*`
  - Client Editor: `mayhen_editor_*`
  - Client Guests: `mayhen_guest_*`
  - Public Invitation: `mayhen_invitation_*`
  - Shared Client Components: `mayhen_client_*` (e.g. `mayhen_client_header_*`, `mayhen_client_button_*`, `mayhen_client_modal_*`)
  - Admin: `mayhen_admin_*`

## 3. Blade & File Organization
- One independent Blade file per page (e.g., `client/pages/home.blade.php`).
- Client CSS lives in `public/assets/client/css/` (e.g., `common/tokens.css`, `common/base.css`, `pages/home.css`).
- Client JS lives in `public/assets/client/js/` (e.g., `common/dom.js`, `pages/home.js`).
- Admin assets strictly isolated in `public/assets/admin/`.

## 4. Skills Dispatch Table
Activate and read the corresponding skill in `.agents/skills/` before executing:
- Architecture / Folders -> `mayhen-project-architecture`
- Brand, Colors, Typography -> `mayhen-brand-design`
- UI/UX, Responsive, Mobile -> `mayhen-ui-ux`
- Founder Hero / Landing / Editorial UI/UX & Connected Animations -> `mayhen-founder-ui-ux`
- Blade Templates -> `mayhen-blade`
- CSS Styling & Prefix -> `mayhen-css`
- JavaScript & DOM -> `mayhen-javascript`
- Invitation Animations -> `mayhen-animation`
- Template Engine -> `mayhen-invitation-templates`
- Invitation 10 Sections & Classes Standards -> `mayhen-invitation-standards`
- Database & Migrations -> `mayhen-database`
- Backend, Controllers, Services -> `mayhen-laravel-backend`
- Auth, Security, Privacy -> `mayhen-auth-security`
- Payments & Webhooks -> `mayhen-payments`
- Guest Management & RSVP -> `mayhen-guest-rsvp`
- Admin Modules -> `mayhen-admin`
- Partner & Studio -> `mayhen-partners`
- SEO, OpenGraph -> `mayhen-seo`
- Performance & Core Web Vitals -> `mayhen-performance`
- Testing & Quality -> `mayhen-testing-quality`
- Deployment -> `mayhen-deployment`
- Code Review & Quality Checklist -> `mayhen-code-review`

</laravel-boost-guidelines>

