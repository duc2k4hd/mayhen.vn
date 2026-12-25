<?php

namespace App\Http\Middleware;

use App\Models\Invitation;
use App\Services\InvitationAutoTranslationService;
use App\Services\InvitationTranslator;
use App\Services\MultilingualInvitationService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Js;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as BaseResponse;

/** Khi khách chọn English, dịch trang thiệp vừa dựng xong. Trong Studio và khung nhúng thì giữ tiếng Việt. */
class TranslateInvitation
{
    public const SESSION_KEY = 'invitation_untranslated.';

    public function __construct(private readonly InvitationAutoTranslationService $autoTranslation) {}

    public function handle(Request $request, Closure $next): BaseResponse
    {
        $response = $next($request);
        if (! $response instanceof Response || $response->getStatusCode() !== 200 || ! $response->original instanceof View) {
            return $response;
        }

        $data = $response->original->getData();
        $invitation = ($data['invitation'] ?? null) instanceof Invitation ? $data['invitation'] : null;
        $isEmbed = ! empty($data['isEmbed']) || $request->boolean('embed') || $request->boolean('in_modal') || $request->query('mode') !== null;
        if ($isEmbed || MultilingualInvitationService::resolveLocale($request->query('lang'), $invitation) !== 'en') {
            return $response;
        }

        $wedding = $data['wedding'] ?? null;
        $slug = $data['template']->slug ?? null;
        $extra = is_array($wedding?->extra_data) ? $wedding->extra_data : [];
        $responses = [...($data['wishes'] ?? []), ...($data['rsvpResponses'] ?? [])];

        $translator = (new InvitationTranslator($slug))
            ->withNames([
                'groom' => $wedding?->groom_name,
                'bride' => $wedding?->bride_name,
                'venue' => $wedding?->venue_name,
                'address' => $wedding?->venue_address,
                'guest' => ($data['guest'] ?? null)?->name,
            ])
            ->keepProperNouns(array_filter($extra, fn ($value, $key) => is_string($value) && preg_match('/name|father|mother|address|venue|bank|account/i', (string) $key), ARRAY_FILTER_USE_BOTH))
            ->keepVerbatim(collect($responses)->flatMap(fn ($row) => array_filter([$row->name ?? null, $row->message ?? null, $row->reply ?? null, $row->guest_name ?? null, $row->wishes ?? null, $row->dietary_requirements ?? null])));

        if ($invitation?->exists) {
            $translator->withOwnTranslations([
                ...$this->autoTranslation->stored($invitation, 'en'),
                ...MultilingualInvitationService::ownWording('en', $invitation),
            ]);
        }

        $html = (string) $response->getContent();
        $translated = $translator->translateHtml($html);
        $missing = $invitation?->exists && ! empty($data['isPublicInvitationRoute']) ? $translator->missing() : [];
        if ($missing !== []) {
            // Danh sách câu nằm ở phiên của khách, nên không ai gửi được nội dung tùy ý cho AI dịch.
            $request->session()->put(self::SESSION_KEY.$invitation->id, $missing);
        }

        $script = view('client.components.invitation-english', [
            'entries' => Js::from($translator->runtimeEntries($this->scripts($html, $slug))['entries']),
            'autoTranslateUrl' => $missing === [] ? null : route('invitation.translate', $invitation->slug, false),
        ])->render();
        $end = strripos($translated, '</body>');
        $response->setContent($end === false ? $translated : substr_replace($translated, $script, $end, 0));

        if ($etag = $response->headers->get('ETag')) {
            $response->headers->set('ETag', rtrim($etag, '"').'_en"');
        }

        return $response;
    }

    private function scripts(string $html, ?string $slug): string
    {
        preg_match_all('/<script\b[^>]*>(.*?)<\/script>/is', $html, $inline);
        $file = is_string($slug) && preg_match('/^[a-z0-9-]+$/', $slug) ? resource_path("views/client/invitations/{$slug}/script.js") : '';

        return implode("\n", $inline[1])."\n".(is_file($file) ? file_get_contents($file) : '');
    }
}
