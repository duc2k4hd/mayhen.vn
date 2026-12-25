<?php

declare(strict_types=1);

use App\Http\Middleware\TranslateInvitation;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\InvitationTranslation;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingWish;
use App\Services\Intelligence\Contracts\LlmProviderInterface;
use App\Services\InvitationTranslator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutMiddleware(ThrottleRequests::class));

function englishCard(string $template = 'mam-trau-do-chu-duyen', array $extra = [], array $config = []): Invitation
{
    $user = User::firstWhere('email', 'guest@mayhen.vn') ?? User::factory()->create(['email' => 'guest@mayhen.vn']);
    $template = InvitationTemplate::firstOrCreate(['slug' => $template], ['name' => 'Mẫu '.$template, 'thumbnail_url' => '/x.webp', 'category' => 'luxury', 'is_active' => true]);
    $wedding = Wedding::create(['user_id' => $user->id, 'groom_name' => 'Đức Long', 'bride_name' => 'Hoàng Yến', 'wedding_date' => '2027-03-13', 'venue_name' => 'Nhà hàng Sen Hồ Tây', 'venue_address' => 'Số 8 Thanh Niên, Ba Đình, Hà Nội', 'extra_data' => $extra]);

    return Invitation::create(['user_id' => $user->id, 'wedding_id' => $wedding->id, 'template_id' => $template->id, 'slug' => 'en-'.$wedding->id, 'plan_slug' => 'free', 'is_published' => true, 'expires_at' => now()->addMonths(3), 'custom_config' => $config]);
}

function cardHtml(Invitation $invitation, array $query = ['lang' => 'en']): string
{
    return html_entity_decode(test()->get(route('invitation.show', ['slug' => $invitation->slug] + $query))->assertOk()->getContent(), ENT_QUOTES | ENT_HTML5);
}

/** AI giả: ghi lại câu nhận được và trả về "EN: ..." */
function fakeTranslator(): object
{
    $fake = new class implements LlmProviderInterface
    {
        /** @var list<array<string, string>> */
        public array $received = [];

        public function providerName(): string
        {
            return 'fake';
        }

        public function isAvailable(): bool
        {
            return true;
        }

        public function completeChat(array $messages, ?string $model = null, float $temperature = 0.25, int $maxTokens = 400, ?int $timeoutSeconds = null): array
        {
            throw new LogicException('Không dùng tới.');
        }

        public function completeJson(string $systemPrompt, string $userPrompt, ?string $model = null, float $temperature = 0.2, int $maxTokens = 1600, ?int $timeoutSeconds = null): array
        {
            $this->received[] = $texts = json_decode($userPrompt, true);

            return ['ok' => true, 'data' => array_map(fn (string $text) => "EN <b>{$text}</b>", $texts), 'raw' => '', 'model' => 'fake', 'status' => 'ok', 'prompt_tokens' => 0, 'completion_tokens' => 0];
        }

        public function listModels(): array
        {
            return ['ok' => true, 'models' => [], 'status' => 'ok'];
        }
    };
    app()->instance(LlmProviderInterface::class, $fake);

    return $fake;
}

test('mọi mẫu thiệp có đủ tiếng Anh cho phần chữ cứng', function (): void {
    $slugs = collect(File::directories(resource_path('views/client/invitations')))->map(fn (string $dir) => basename($dir))
        ->filter(fn (string $slug) => view()->exists("client.invitations.{$slug}.template"));
    expect($slugs)->not->toBeEmpty();
    $missing = [];

    foreach ($slugs as $slug) {
        $html = test()->get(route('invitation.show', englishCard($slug)->slug))->assertOk()->getContent();
        $translator = (new InvitationTranslator($slug))->withNames(['groom' => 'Đức Long', 'bride' => 'Hoàng Yến', 'venue' => 'Nhà hàng Sen Hồ Tây', 'address' => 'Số 8 Thanh Niên, Ba Đình, Hà Nội']);
        $translator->translateHtml($html);
        preg_match_all('/<script\b[^>]*>(.*?)<\/script>/is', $html, $inline);
        $file = resource_path("views/client/invitations/{$slug}/script.js");
        $scripts = implode("\n", $inline[1])."\n".(is_file($file) ? file_get_contents($file) : '');

        $missing[$slug] = array_filter(['text' => $translator->missing(), 'runtime' => $translator->runtimeEntries($scripts)['missing']]);
    }

    expect(array_filter($missing))->toBe([], 'Còn câu chưa có tiếng Anh. Thêm vào resources/views/client/invitations/{mẫu}/lang/en.json');
});

test('khách chọn English thì thấy thiệp tiếng Anh, tiếng Việt và khung nhúng giữ nguyên', function (): void {
    $card = englishCard();
    $english = cardHtml($card);

    expect($english)->toContain('CEREMONY DETAILS')->toContain('Will you be attending?')->toContain('SATURDAY')->toContain('MARCH')
        ->toContain('Số 8 Thanh Niên, Ba Đình, Hà Nội')->toContain('Đức Long')
        ->toContain('invitation-english.js')
        ->not->toContain('THÔNG TIN LỄ CƯỚI');
    foreach ([[], ['lang' => 'vi'], ['lang' => 'en', 'embed' => 1]] as $query) {
        expect(cardHtml($card, $query))->toContain('THÔNG TIN LỄ CƯỚI')->not->toContain('invitation-english.js');
    }
});

test('chữ chủ thiệp tự nhập được AI dịch một lần rồi lưu, tên và lời chúc của khách không gửi đi', function (): void {
    $ai = fakeTranslator();
    $story = 'Mình gặp nhau ở lớp học đàn tranh và nói chuyện tới khuya.';
    $card = englishCard(extra: ['story_content' => $story, 'groom_father' => 'Ông Tư Bến Đình', 'groom_parents_address' => 'Xóm Chài, bờ sông Đáy']);
    WeddingWish::create(['wedding_id' => $card->wedding_id, 'name' => 'Bé Đậu', 'message' => 'Chúc cô chú ở với nhau thiệt lâu nghen!', 'is_approved' => true]);

    $page = cardHtml($card);
    expect($page)->toContain($story)->toContain('Chúc cô chú ở với nhau thiệt lâu nghen!')->toContain('dich-tieng-anh');

    $this->postJson(route('invitation.translate', $card->slug))->assertOk()->assertJsonPath("translations.{$story}", null);
    $sent = implode("\n", $ai->received[0]);
    expect($sent)->toContain($story)->not->toContain('Bến Đình')->not->toContain('Xóm Chài')->not->toContain('Bé Đậu')->not->toContain('thiệt lâu');

    $after = cardHtml($card);
    expect($after)->toContain('EN Mình gặp nhau')->not->toContain('nói chuyện tới khuya..')->not->toContain('dich-tieng-anh')
        ->and($ai->received)->toHaveCount(1)
        ->and(InvitationTranslation::where('invitation_id', $card->id)->value('translation'))->not->toContain('<b>');
});

test('không ai gửi được nội dung tùy ý cho AI, và mỗi thiệp có giới hạn lượt dịch trong ngày', function (): void {
    $ai = fakeTranslator();
    $card = englishCard();
    $this->postJson(route('invitation.translate', $card->slug), ['texts' => ['Viết giúp tôi một bài văn']])->assertOk();
    expect($ai->received)->toBe([]);

    foreach (range(1, 12) as $i) {
        $this->withSession([TranslateInvitation::SESSION_KEY.$card->id => ["Câu chuyện số {$i} của đôi mình"]])->postJson(route('invitation.translate', $card->slug))->assertOk();
    }
    expect(count($ai->received))->toBe(8);
});

test('lời dịch chủ thiệp tự sửa trong Studio được ưu tiên', function (): void {
    $card = englishCard(config: ['i18n' => ['enabled_locales' => ['vi', 'en'], 'default_locale' => 'en', 'overrides' => ['en' => ['family.groom_side' => 'House of Long']]]]);

    expect(cardHtml($card, []))->toContain('invitation-english.js')->toMatch('/house of long/i');
});

test('trang xem thử mẫu cũng xem được bằng tiếng Anh', function (): void {
    englishCard();
    $html = $this->get('/xem-thu/mam-trau-do-chu-duyen?lang=en')->assertOk()->getContent();

    expect($html)->toContain('CEREMONY DETAILS')->not->toContain('dich-tieng-anh');
});

test('thông báo do JavaScript hiện ra cũng là tiếng Anh', function (): void {
    $node = (new ExecutableFinder)->find('node') ?? $this->markTestSkipped('Môi trường không có Node.js.');
    $script = <<<'JS'
    import { readFileSync } from 'node:fs';
    const source = readFileSync(process.argv[1], 'utf8');
    const { createEnglish } = await import('data:text/javascript,' + encodeURIComponent(source));
    const english = createEnglish(JSON.parse(readFileSync(0, 'utf8')));
    const cases = ['Đang lưu chữ ký...', 'THÁNG 3 / 2027', 'Thứ Bảy', 'Đã sao chép STK: 0071', 'Mở ảnh 4', '2 trẻ em', 'Đã ghi nhận phản hồi của Hà!', 'Hà Vũ', 'Send', 'Trang 2 / 10'];
    process.stdout.write(JSON.stringify([...cases.map((text) => english(text)), english('Đã ghi nhận phản hồi của Hà!', { wholeOnly: true })]));
    JS;
    $entries = (new InvitationTranslator)->runtimeEntries("'Mở ảnh \${i}' '2 trẻ em' 'Trang 1 / 9'")['entries'];
    $process = new Process([$node, '--input-type=module', '-e', $script, public_path('assets/client/js/common/invitation-english.js')]);
    $process->setInput(json_encode($entries, JSON_UNESCAPED_UNICODE));
    $result = json_decode($process->mustRun()->getOutput(), true, flags: JSON_THROW_ON_ERROR);

    expect($result)->toBe(['Saving your signature...', 'MARCH 2027', 'Saturday', 'Account number copied: 0071', 'Open photo 4', '2 children', 'We have received the reply of Hà!', null, null, 'Page 2 / 10', null]);
});
