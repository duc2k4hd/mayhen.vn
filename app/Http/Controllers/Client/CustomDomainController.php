<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\PlatformSetting;
use App\Models\Wedding;
use App\Models\WeddingDomain;
use App\Services\DomainDnsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomDomainController extends Controller
{
    /**
     * Hiển thị giao diện quản lý Vanity Subdomain & Tên miền riêng.
     */
    public function show(int $id): View
    {
        $invitation = Invitation::with(['wedding', 'template', 'domain'])->findOrFail($id);
        $wedding = $invitation->wedding;
        abort_unless($wedding, 404);

        $this->authorizeOwner($wedding);

        $domain = $invitation->domain ?? WeddingDomain::firstOrNew([
            'wedding_id' => $wedding->id,
            'invitation_id' => $invitation->id,
        ]);

        $dnsService = app(DomainDnsService::class);
        $cnameTarget = $dnsService->resolveDefaultCnameTarget();
        $serverIp = $dnsService->resolvePrimaryServerIp($cnameTarget);

        return view('client.pages.account.custom-domain', [
            'invitation' => $invitation,
            'wedding' => $wedding,
            'domain' => $domain,
            'cnameTarget' => $cnameTarget,
            'serverIp' => $serverIp,
        ]);
    }

    /**
     * Tiếp nhận xử lý đa năng (Lưu / Xóa / Cập nhật) khi gửi POST/DELETE trực tiếp tới /thiep/{id}/ten-mien.
     */
    public function storeOrUpdate(Request $request, int $id, DomainDnsService $dnsService): RedirectResponse
    {
        if ($request->isMethod('delete') || strtoupper((string) $request->input('_method')) === 'DELETE' || $request->has('type')) {
            return $this->destroy($request, $id);
        }

        if ($request->has('subdomain')) {
            return $this->updateSubdomain($request, $id);
        }

        if ($request->has('custom_domain')) {
            return $this->updateCustomDomain($request, $id);
        }

        return redirect()->route('account.invitations.domain', $id);
    }

    /**
     * Đăng ký hoặc cập nhật Vanity Subdomain (ví dụ: tuanlan.mayhen.vn).
     */
    public function updateSubdomain(Request $request, int $id): RedirectResponse
    {
        $invitation = Invitation::with('wedding')->findOrFail($id);
        $wedding = $invitation->wedding;
        abort_unless($wedding, 404);

        $this->authorizeOwner($wedding);

        $domain = WeddingDomain::firstOrNew([
            'wedding_id' => $wedding->id,
            'invitation_id' => $invitation->id,
        ]);

        $subdomainInput = strtolower(trim((string) $request->input('subdomain')));

        // Kiểm tra danh sách từ khóa cấm / bảo lưu
        if (in_array($subdomainInput, WeddingDomain::BLACKLISTED_SUBDOMAINS, true)) {
            throw ValidationException::withMessages([
                'subdomain' => "Tên miền phụ '{$subdomainInput}' được bảo lưu cho hệ thống. Vui lòng chọn tên khác.",
            ]);
        }

        $request->merge(['subdomain' => $subdomainInput]);

        $request->validate([
            'subdomain' => [
                'required',
                'string',
                'min:'.WeddingDomain::SUBDOMAIN_MIN_LENGTH,
                'max:'.WeddingDomain::SUBDOMAIN_MAX_LENGTH,
                'regex:/^[a-z0-9][a-z0-9\-]{6,61}[a-z0-9]$/',
                'not_regex:/--/',
                Rule::unique('wedding_domains', 'subdomain')->ignore($domain->id),
            ],
        ], [
            'subdomain.required' => 'Vui lòng nhập tên miền phụ mong muốn.',
            'subdomain.min' => 'Tên miền phụ phải từ '.WeddingDomain::SUBDOMAIN_MIN_LENGTH.' ký tự trở lên.',
            'subdomain.max' => 'Tên miền phụ tối đa '.WeddingDomain::SUBDOMAIN_MAX_LENGTH.' ký tự.',
            'subdomain.regex' => 'Tên miền phụ phải theo chuẩn tên miền: chỉ gồm chữ thường không dấu (a-z), số (0-9) và dấu gạch ngang (-), bắt đầu và kết thúc bằng chữ hoặc số.',
            'subdomain.not_regex' => 'Tên miền phụ không được chứa 2 dấu gạch ngang liên tiếp (--).',
            'subdomain.unique' => 'Tên miền phụ này đã có cặp đôi khác đăng ký. Hãy chọn tên khác.',
        ]);

        $domain->subdomain = $subdomainInput;
        $domain->status = 'active';
        $domain->ssl_status = 'active';
        $domain->save();

        return redirect()->route('account.invitations.domain', $invitation->id)
            ->with('status', "Đã kích hoạt tên miền phụ thành công: {$domain->subdomainUrl()}");
    }

    /**
     * Đăng ký hoặc cập nhật Custom Domain riêng (ví dụ: tuanlan.wedding).
     */
    public function updateCustomDomain(Request $request, int $id): RedirectResponse
    {
        $invitation = Invitation::with('wedding')->findOrFail($id);
        $wedding = $invitation->wedding;
        abort_unless($wedding, 404);

        $this->authorizeOwner($wedding);

        $domain = WeddingDomain::firstOrNew([
            'wedding_id' => $wedding->id,
            'invitation_id' => $invitation->id,
        ]);

        $customDomainInput = strtolower(trim((string) $request->input('custom_domain')));

        // Chuẩn hóa loại bỏ protocol nếu người dùng dán vào
        $customDomainInput = preg_replace('#^https?://#', '', $customDomainInput);
        $customDomainInput = rtrim($customDomainInput, '/');

        // Chặn cấu hình các domain chính của hệ thống
        $baseDomain = parse_url(config('app.url'), PHP_URL_HOST) ?: 'mayhen.vn';
        $systemDomains = array_unique(array_filter([
            $baseDomain,
            'mayhen.vn',
            'localhost',
        ]));

        $isForbidden = false;
        foreach ($systemDomains as $sys) {
            if ($customDomainInput === $sys || str_ends_with($customDomainInput, '.'.$sys)) {
                $isForbidden = true;
                break;
            }
        }

        if ($isForbidden) {
            throw ValidationException::withMessages([
                'custom_domain' => 'Không thể đặt tên miền thuộc hệ thống tại mục này. Hãy sử dụng mục Tên Miền Phụ.',
            ]);
        }

        $request->merge(['custom_domain' => $customDomainInput]);

        $request->validate([
            'custom_domain' => [
                'required',
                'string',
                'min:4',
                'max:191',
                'regex:/^([a-z0-9]+(-[a-z0-9]+)*\.)+[a-z]{2,}$/i',
                Rule::unique('wedding_domains', 'custom_domain')->ignore($domain->id),
            ],
        ], [
            'custom_domain.required' => 'Vui lòng nhập tên miền riêng của bạn.',
            'custom_domain.regex' => 'Định dạng tên miền không hợp lệ (ví dụ: damcuoituanlan.vn hoặc tuanlan.wedding).',
            'custom_domain.unique' => 'Tên miền riêng này đã được gắn cho một thiệp cưới khác.',
        ]);

        // Bắt buộc tên miền phải đã được mua/đăng ký và có Nameserver/DNS hoạt động trên Internet
        $dnsService = app(DomainDnsService::class);
        $existence = $dnsService->checkDomainExists($customDomainInput);
        if (! $existence['exists']) {
            throw ValidationException::withMessages([
                'custom_domain' => $existence['message'],
            ]);
        }

        $domain->custom_domain = $customDomainInput;
        $domain->cname_target = $domain->cname_target ?: PlatformSetting::getValue('routing', 'cname_target', 'cname.mayhen.vn');
        $domain->status = 'pending';
        $domain->ssl_status = 'pending';
        $domain->dns_verified_at = null;
        $domain->save();

        return redirect()->route('account.invitations.domain', $invitation->id)
            ->with('status', "Đã xác nhận tên miền '{$domain->custom_domain}' đang tồn tại và lưu ở trạng thái CHỜ TRỎ DNS (chưa hoạt động). Hãy thêm bản ghi DNS bên dưới — hệ thống sẽ tự động kiểm tra liên tục cho đến khi kết nối thành công.");
    }

    /**
     * API JSON kiểm tra liên tục trạng thái DNS kiểu Cloudflare cho giao diện quản lý tên miền.
     */
    public function checkDnsStatus(Request $request, int $id, DomainDnsService $dnsService): JsonResponse
    {
        $invitation = Invitation::with('wedding')->findOrFail($id);
        $wedding = $invitation->wedding;
        abort_unless($wedding, 404);

        $this->authorizeOwner($wedding);

        $domain = WeddingDomain::where('invitation_id', $invitation->id)->first();
        if (! $domain || ! $domain->custom_domain) {
            return response()->json([
                'verified' => false,
                'status' => 'none',
                'message' => 'Chưa cấu hình tên miền riêng.',
                'checked_at' => now('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y'),
            ], 404);
        }

        $target = $dnsService->resolveDefaultCnameTarget();
        $result = $dnsService->verifyCname($domain->custom_domain, $target);

        if ($result['verified']) {
            $domain->status = 'active';
            $domain->ssl_status = 'active';
            $domain->dns_verified_at = now();
            $domain->dns_records = $result['records'];
            $domain->save();
        } else {
            $domain->status = $domain->status === 'active' ? 'failed' : 'pending';
            $domain->ssl_status = $domain->status === 'failed' ? 'failed' : 'pending';
            $domain->dns_records = $result['records'];
            $domain->save();
        }

        return response()->json([
            'verified' => (bool) $result['verified'],
            'status' => $domain->status,
            'ssl_status' => $domain->ssl_status,
            'message' => $result['message'],
            'custom_domain' => $domain->custom_domain,
            'active_url' => $domain->customDomainUrl(),
            'checked_at' => now('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y'),
        ]);
    }

    /**
     * Xác minh bản ghi DNS CNAME và kích hoạt tên miền riêng.
     */
    public function verifyDns(Request $request, int $id, DomainDnsService $dnsService): RedirectResponse
    {
        $invitation = Invitation::with('wedding')->findOrFail($id);
        $wedding = $invitation->wedding;
        abort_unless($wedding, 404);

        $this->authorizeOwner($wedding);

        $domain = WeddingDomain::where('invitation_id', $invitation->id)->first();
        if (! $domain || ! $domain->custom_domain) {
            return redirect()->route('account.invitations.domain', $invitation->id)
                ->with('error', 'Chưa có tên miền riêng nào được cấu hình để kiểm tra.');
        }

        $result = $dnsService->verifyCname($domain->custom_domain, $dnsService->resolveDefaultCnameTarget());

        if ($result['verified']) {
            $domain->status = 'active';
            $domain->ssl_status = 'active';
            $domain->dns_verified_at = now();
            $domain->dns_records = $result['records'];
            $domain->save();

            return redirect()->route('account.invitations.domain', $invitation->id)
                ->with('status', "Xác minh DNS thành công! Tên miền riêng {$domain->customDomainUrl()} đã chính thức hoạt động.");
        }

        $domain->status = 'failed';
        $domain->dns_records = $result['records'];
        $domain->save();

        return redirect()->route('account.invitations.domain', $invitation->id)
            ->with('error', "Chưa nhận diện được bản ghi DNS: {$result['message']}");
    }

    /**
     * Gỡ bỏ cấu hình tên miền.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $invitation = Invitation::with('wedding')->findOrFail($id);
        $wedding = $invitation->wedding;
        abort_unless($wedding, 404);

        $this->authorizeOwner($wedding);

        $type = $request->input('type', 'all');
        $domain = WeddingDomain::where('invitation_id', $invitation->id)->first();

        if ($domain) {
            if ($type === 'subdomain') {
                $domain->subdomain = null;
                $domain->save();
                $msg = 'Đã gỡ bỏ tên miền phụ thành công.';
            } elseif ($type === 'custom_domain') {
                $domain->custom_domain = null;
                $domain->status = $domain->subdomain ? 'active' : 'pending';
                $domain->ssl_status = $domain->subdomain ? 'active' : 'pending';
                $domain->save();
                $msg = 'Đã gỡ bỏ tên miền riêng thành công.';
            } else {
                $domain->delete();
                $msg = 'Đã xóa toàn bộ cấu hình tên miền của thiệp cưới.';
            }

            return redirect()->route('account.invitations.domain', $invitation->id)->with('status', $msg);
        }

        return redirect()->route('account.invitations.domain', $invitation->id);
    }

    /**
     * Xác thực phân quyền chống IDOR.
     */
    private function authorizeOwner(Wedding $wedding): void
    {
        if (auth()->check() && (int) $wedding->user_id === (int) auth()->id()) {
            return;
        }

        // Đối tác Studio sở hữu đám cưới
        if (auth()->check() && auth()->user()->partner && (int) $wedding->partner_id === (int) auth()->user()->partner->id) {
            return;
        }

        // Quản trị viên hệ thống
        if (auth()->check() && auth()->user()->isAdmin()) {
            return;
        }

        // Khách vãng lai có session sở hữu
        $ownedSlugs = (array) request()->session()->get('owned_invitation_slugs', []);
        if ($ownedSlugs !== [] && $wedding->invitations()->whereIn('slug', $ownedSlugs)->exists()) {
            return;
        }

        abort(404);
    }
}
