<?php

namespace App\Services;

/**
 * Dịch trang thiệp đã dựng xong sang tiếng Anh, nên mẫu thiệp không phải viết hai lần.
 *
 * Thứ tự tra một câu: bản dịch riêng của thiệp → từ điển → ngày tháng, xưng hô → tách câu ghép.
 * Tên riêng và địa chỉ giữ nguyên. Câu không có trong từ điển nằm ở missing().
 *
 * Từ điển: resources/i18n/invitation/en.json, cộng với {mẫu}/lang/en.json nếu mẫu có câu riêng.
 * Trong khóa: số viết là #, tên viết là {groom} {bride} {venue} {address} {guest}, phần JS điền vào là {x}.
 */
class InvitationTranslator
{
    private const VIETNAMESE = '/[ăâđêôơưàáảãạằắẳẵặầấẩẫậèéẻẽẹềếểễệìíỉĩịòóỏõọồốổỗộờớởỡợùúủũụừứửữựỳýỷỹỵ]/iu';

    private const WEEKDAYS = [
        'thứ hai' => 'Monday', 'thứ ba' => 'Tuesday', 'thứ tư' => 'Wednesday', 'thứ năm' => 'Thursday',
        'thứ sáu' => 'Friday', 'thứ bảy' => 'Saturday', 'chủ nhật' => 'Sunday',
        'thứ 2' => 'Monday', 'thứ 3' => 'Tuesday', 'thứ 4' => 'Wednesday', 'thứ 5' => 'Thursday',
        'thứ 6' => 'Friday', 'thứ 7' => 'Saturday',
        't2' => 'Mon', 't3' => 'Tue', 't4' => 'Wed', 't5' => 'Thu', 't6' => 'Fri', 't7' => 'Sat', 'cn' => 'Sun',
    ];

    private const MONTHS = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

    private const MONTH_WORDS = ['một' => 1, 'giêng' => 1, 'hai' => 2, 'ba' => 3, 'tư' => 4, 'năm' => 5, 'sáu' => 6, 'bảy' => 7, 'tám' => 8, 'chín' => 9, 'mười' => 10, 'mười một' => 11, 'mười hai' => 12, 'chạp' => 12];

    private const ZODIAC = ['tý' => 'Rat', 'sửu' => 'Ox', 'dần' => 'Tiger', 'mão' => 'Cat', 'mẹo' => 'Cat', 'thìn' => 'Dragon', 'tỵ' => 'Snake', 'tị' => 'Snake', 'ngọ' => 'Horse', 'mùi' => 'Goat', 'thân' => 'Monkey', 'dậu' => 'Rooster', 'tuất' => 'Dog', 'hợi' => 'Pig'];

    /** @var array<string, string> */
    private array $text;

    /** @var array<string, string> */
    private array $runtime;

    /** @var array<string, string> cách viết tên trên thiệp => groom, bride, venue, address hoặc guest; tên dài đứng trước */
    private array $names = [];

    /** @var array<string, string> câu gốc => bản dịch riêng của thiệp này */
    private array $own = [];

    /** @var array<string, true> chữ phải giữ nguyên, ví dụ lời chúc của khách */
    private array $verbatim = [];

    /** @var array<string, true> tên người, địa chỉ do chủ thiệp nhập */
    private array $properNouns = [];

    /** @var array<string, true> */
    private array $missing = [];

    public function __construct(?string $templateSlug = null)
    {
        $files = [resource_path('i18n/invitation/en.json')];
        if ($templateSlug !== null && preg_match('/^[a-z0-9-]+$/', $templateSlug)) {
            $files[] = resource_path("views/client/invitations/{$templateSlug}/lang/en.json");
        }

        $this->text = $this->runtime = [];
        foreach (array_filter($files, 'is_file') as $file) {
            $data = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            foreach (['text', 'runtime'] as $section) {
                foreach ($data[$section] ?? [] as $source => $translation) {
                    $this->{$section}[self::key($source)] = $translation;
                }
            }
        }
    }

    /** @param array<string, ?string> $names groom, bride, venue, address, guest */
    public function withNames(array $names): static
    {
        foreach ($names as $token => $name) {
            $name = self::clean((string) $name);
            $this->names[$name] ??= $token;
            // Nhiều mẫu chỉ gọi tên: "Long & Yến".
            if (in_array($token, ['groom', 'bride'], true)) {
                $this->names[(string) preg_replace('/^.*\s/u', '', $name)] ??= $token;
            }
        }
        $this->names = array_filter($this->names, fn (string $name) => mb_strlen($name) > 1, ARRAY_FILTER_USE_KEY);
        uksort($this->names, fn (string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));

        return $this;
    }

    /** @param array<string, string> $translations câu gốc => bản dịch */
    public function withOwnTranslations(array $translations): static
    {
        foreach ($translations as $source => $translation) {
            // Dấu câu hai đầu lấy theo câu gốc.
            $this->own[mb_strtolower(self::core((string) $source)[1])] = self::core($translation)[1];
        }

        return $this;
    }

    /** @param iterable<mixed> $texts */
    public function keepVerbatim(iterable $texts): static
    {
        foreach ($texts as $text) {
            $this->verbatim[self::clean((string) $text)] = true;
        }

        return $this;
    }

    /** @param iterable<mixed> $texts */
    public function keepProperNouns(iterable $texts): static
    {
        foreach ($texts as $text) {
            $this->properNouns[mb_strtolower(self::core((string) $text)[1])] = true;
        }

        return $this;
    }

    /** @return list<string> các câu tiếng Việt chưa có bản dịch, theo thứ tự xuất hiện */
    public function missing(): array
    {
        return array_map('strval', array_keys($this->missing));
    }

    public function translateHtml(string $html): string
    {
        $tokens = preg_split(
            '/(<!--.*?-->|<(?:script|style)\b.*?<\/(?:script|style)>|<[a-z\/!](?:"[^"]*"|\'[^\']*\'|[^\'">])*>)/is',
            $html, -1, PREG_SPLIT_DELIM_CAPTURE
        );
        if ($tokens === false) {
            return $html;
        }

        foreach ($tokens as $i => $token) {
            if ($i % 2 === 0) {
                if (trim($token) !== '') {
                    $plain = self::decode($token);
                    // "Ngày" đứng cạnh "Giờ" là đồng hồ đếm ngược, còn lại là nhãn ngày tháng.
                    $translated = self::key($plain) === 'ngày' && $this->isCountdown($tokens, $i) ? 'Days' : $this->translate($plain);
                    if ($translated !== null) {
                        preg_match('/^\s*/', $token, $before);
                        preg_match('/\s*$/', $token, $after);
                        $tokens[$i] = $before[0].self::encode(trim($translated)).$after[0];
                    }
                }
            } elseif (! preg_match('/^<(?:!|\/|script|style)/i', $token)) {
                $tokens[$i] = $this->translateTag($token);
            }
        }

        return implode('', $tokens);
    }

    /** Trả về null khi giữ nguyên câu gốc. */
    public function translate(string $source): ?string
    {
        $source = self::clean($source);
        if ($source === '' || isset($this->verbatim[$source])) {
            return null;
        }

        [$before, $core, $after] = self::core($source);
        if ($core === '') {
            return null;
        }
        $translated = $this->lookup($core);
        if ($translated !== null) {
            return $before.$translated.$after;
        }

        if ($this->needsTranslation($core)) {
            $this->missing[$source] = true;
        }

        return null;
    }

    /**
     * Các câu mà JavaScript của mẫu có thể hiện ra sau khi trang đã tải.
     *
     * @return array{entries: array<string, string>, missing: list<string>}
     */
    public function runtimeEntries(string $scripts): array
    {
        $entries = $this->runtime;
        $missing = [];
        $scripts = (string) preg_replace(['/\/\*.*?\*\//s', '/^\s*\/\/.*$/m', '/\s\/\/ .*$/m'], '', $scripts);
        preg_match_all('/\'((?:[^\'\\\\\n]|\\\\.)*)\'|"((?:[^"\\\\\n]|\\\\.)*)"|`((?:[^`\\\\]|\\\\.)*)`/', $scripts, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $string = self::decode(stripslashes((string) end($match)));
            if (str_contains($string, '<')) {
                $pieces = preg_split('/<[^>]*>/', $string) ?: [];
                preg_match_all('/(?:placeholder|title|aria-label|alt)="([^"]*)"/', $string, $attributes);
                $pieces = [...$pieces, ...$attributes[1]];
            } else {
                $pieces = [$string];
            }
            foreach ($pieces as $piece) {
                $core = self::core((string) preg_replace('/\$\{[^}]*\}/', '{x}', self::clean($piece)))[1];
                $key = self::key($core);
                if ($core === '' || isset($entries[$key])) {
                    continue;
                }
                // Phần điền vào thường là số ("Mở ảnh ${i}"), nên thử tra như một con số.
                $sample = str_replace('{x}', '1', $core);
                if (($translated = $this->lookup($sample)) !== null) {
                    $entries[self::key($sample)] = $this->text[self::key($sample)] ?? $translated;
                } elseif ($this->needsTranslation($core) && $this->lookup((string) preg_replace('/1(?!.*1)/', '2027', $sample)) === null) {
                    $missing[$core] = true;
                }
            }
        }

        return ['entries' => $entries, 'missing' => array_map('strval', array_keys($missing))];
    }

    private function lookup(string $core): ?string
    {
        $own = $this->own[mb_strtolower($core)] ?? null;
        if ($own !== null) {
            return $own;
        }

        return $this->fromDictionary($core, [])
            ?? $this->fromNames($core)
            ?? $this->fromDate($core)
            ?? $this->fromPerson($core)
            ?? $this->fromParts($core);
    }

    private function fromNames(string $core): ?string
    {
        $found = [];
        $withTokens = $core;
        foreach ($this->names as $name => $token) {
            $withTokens = (string) preg_replace_callback(
                self::namePattern((string) $name),
                function (array $match) use ($token, &$found): string {
                    $found[$token] = $match[0];

                    return '{'.$token.'}';
                },
                $withTokens
            );
        }

        return $found === [] ? null : $this->fromDictionary($withTokens, $found);
    }

    /** Tên một chữ phải đúng hoa thường: chú rể tên Long thì "răng long" vẫn là chữ thường. */
    private static function namePattern(string $name): string
    {
        $words = str_contains($name, ' ') ? preg_quote($name, '/') : preg_quote($name, '/').'|'.preg_quote(mb_strtoupper($name), '/');

        return '/(?<!\p{L})(?:'.$words.')(?!\p{L})/u'.(str_contains($name, ' ') ? 'i' : '');
    }

    /** @param array<string, string> $names tên thật thay cho {groom}, {bride}... */
    private function fromDictionary(string $core, array $names): ?string
    {
        $translation = $this->text[self::key($core)] ?? $this->runtime[self::key($core)] ?? null;
        if ($translation === null) {
            return null;
        }

        preg_match_all('/\d+/', $core, $numbers);
        $numbers = $numbers[0];
        if (str_contains($translation, '|')) {
            [$one, $many] = explode('|', $translation, 2);
            $translation = (int) ($numbers[0] ?? 0) === 1 ? $one : $many;
        }
        $upper = self::isUpper((string) preg_replace('/\{\w+\}/', '', $core));
        $parts = preg_split('/(\{\w+\}|#)/', $translation, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];

        return implode('', array_map(function (string $part) use ($names, &$numbers, $upper): string {
            if ($part === '#') {
                return (string) array_shift($numbers);
            }
            if (preg_match('/^\{(\w+)\}$/', $part, $match)) {
                return $names[$match[1]] ?? $part;
            }

            return $upper ? mb_strtoupper($part) : $part;
        }, $parts));
    }

    private function fromDate(string $core): ?string
    {
        $text = mb_strtolower($core);
        $weekday = '(?:thứ (?:hai|ba|tư|năm|sáu|bảy|[2-7])|chủ nhật)';
        $result = match (true) {
            isset(self::WEEKDAYS[$text]) && (mb_strlen($text) > 2 || $core === mb_strtoupper($core)) => self::WEEKDAYS[$text],
            (bool) preg_match("/^(?:({$weekday}),?\s*)?(?:ngày\s+)?(\d{1,2})\s+tháng\s+(\d{1,2})(?:\s*(?:,|năm)?\s*(\d{4}))?$/u", $text, $m) && isset(self::MONTHS[(int) $m[3]]) => (($m[1] ?? '') !== '' ? self::WEEKDAYS[$m[1]].', ' : '').(int) $m[2].' '.self::MONTHS[(int) $m[3]].(isset($m[4]) ? ' '.$m[4] : ''),
            (bool) preg_match("/^({$weekday}),?\s*(?:ngày\s+)?([\d.\/-]+)$/u", $text, $m) => self::WEEKDAYS[$m[1]].', '.$m[2],
            (bool) preg_match('/^tháng\s+(\d{1,2})(?:\s*[\/·.,-]\s*|\s+năm\s+)(\d{4})$/u', $text, $m) && isset(self::MONTHS[(int) $m[1]]) => self::MONTHS[(int) $m[1]].' '.$m[2],
            (bool) preg_match('/^tháng\s+(\d{1,2})$/u', $text, $m) && isset(self::MONTHS[(int) $m[1]]) => self::MONTHS[(int) $m[1]],
            (bool) preg_match('/^tháng\s+(\D+)$/u', $text, $m) && isset(self::MONTH_WORDS[$m[1]]) => self::MONTHS[self::MONTH_WORDS[$m[1]]],
            (bool) preg_match('/^(?:tức|nhằm|âm lịch|tức là)?\s*(?:ngày\s+)?(\d{1,2})\s+tháng\s+(\d{1,2})\s+(?:năm\s+)?(\p{L}+)\s+(\p{L}+)(?:\s+âm lịch)?$/u', $text, $m) && isset(self::ZODIAC[$m[4]]) => 'Lunar date: day '.(int) $m[1].' of month '.(int) $m[2].', Year of the '.self::ZODIAC[$m[4]],
            (bool) preg_match('/^(\d{1,2})\s+giờ(?:\s+(\d{1,2})(?:\s+phút)?)?$/u', $text, $m) => $m[1].':'.str_pad($m[2] ?? '00', 2, '0', STR_PAD_LEFT),
            default => null,
        };

        return $result !== null && self::isUpper($core) ? mb_strtoupper($result) : $result;
    }

    private function fromPerson(string $core): ?string
    {
        if (preg_match('/^(chú rể|cô dâu|cụ ông|cụ bà|ông|bà|anh|chị|cô)\s*:?\s+(.+)$/iu', $core, $match) && $this->isProperNoun($match[2])) {
            $title = match (mb_strtolower($match[1])) {
                'bà', 'cụ bà' => 'Mrs.',
                'cô', 'chị' => 'Ms.',
                'chú rể' => 'Groom',
                'cô dâu' => 'Bride',
                default => 'Mr.',
            };

            return $title.' '.$match[2];
        }
        // Tên chủ tài khoản viết hoa không dấu đứng cuối câu: "Mã QR Chú rể NGUYEN QUANG HUY".
        if (preg_match('/^(.*\p{Ll}) (\p{Lu}{2,}(?: \p{Lu}{2,})+)$/u', $core, $match) && ($translated = $this->lookup($match[1])) !== null) {
            return $translated.' '.$match[2];
        }

        return null;
    }

    /** Câu ghép như "Tư gia Nhà Gái · Quận 3, TP. Hồ Chí Minh": dịch từng vế, vế nào là địa chỉ thì giữ. */
    private function fromParts(string $core): ?string
    {
        // Dấu phẩy chỉ tách một lần: "Tư gia Nhà Trai, Phường Tây Hồ, Hà Nội".
        foreach (['/(\s+[·•—–|]\s+)/u' => -1, '/(\s+-\s+)/u' => -1, '/(\s*:\s+)/u' => -1, '/(,\s+)/u' => 2] as $separator => $limit) {
            $parts = preg_split($separator, $core, $limit, PREG_SPLIT_DELIM_CAPTURE) ?: [];
            if (count($parts) < 3) {
                continue;
            }
            $changed = false;
            foreach ($parts as $i => $part) {
                if ($i % 2 === 1) {
                    continue;
                }
                [$before, $inner, $after] = self::core($part);
                $translated = $inner === '' ? null : $this->lookup($inner);
                if ($translated !== null) {
                    $parts[$i] = $before.$translated.$after;
                    $changed = true;
                } elseif (preg_match(self::VIETNAMESE, $inner) && ! $this->isProperNoun($inner)) {
                    continue 2;
                }
            }
            if ($changed) {
                return implode('', $parts);
            }
        }

        return null;
    }

    private function needsTranslation(string $core): bool
    {
        foreach (array_keys($this->names) as $name) {
            $core = (string) preg_replace(self::namePattern((string) $name), '', $core);
        }
        foreach (preg_split('/\s+[·•—–|-]\s+/u', $core) ?: [] as $part) {
            if (preg_match(self::VIETNAMESE, $part) && ! $this->isProperNoun(self::core($part)[1])) {
                return true;
            }
        }

        return false;
    }

    private function isProperNoun(string $text): bool
    {
        $text = trim($text);
        if (isset($this->properNouns[mb_strtolower($text)]) || in_array(mb_strtolower($text), array_map('mb_strtolower', array_map('strval', array_keys($this->names))), true)) {
            return true;
        }
        // Chữ cái đầu của tên, ví dụ "ĐL".
        if (preg_match('/^\p{Lu}{1,3}(?:\s?&\s?\p{Lu}{1,3})?$/u', $text)) {
            return true;
        }
        // Thương hiệu, tên ngôn ngữ, số tiền ("20đ") và mã mẫu cũng không dịch.
        if (preg_match('/^(?:mây hẹn(?: atelier| \(mayhen\.vn| chamber ensemble)?|tiếng (?:việt|anh|hàn|trung)|chọn ngôn ngữ \/ language|[\d.,]+\s?đ|mẫu [a-z0-9-]+)$/iu', $text)) {
            return true;
        }
        // Địa chỉ: có đơn vị hành chính, hoặc kết thúc bằng tên tỉnh thành.
        if (preg_match('/(?<!\p{L})(phường|quận|huyện|xã|thôn|ấp|tdp|tp\.|thành phố|tỉnh|đường|phố|tổ \d|khu \d|p\.|q\.|x\.)(?!\p{L})/iu', $text) && mb_strlen($text) < 160 && ! preg_match('/[!?]|chúng|mình|bạn/iu', $text)) {
            return true;
        }
        if (preg_match('/^số \d+\w* \p{Lu}[^!?]{3,120}$/iu', $text) || preg_match('/^(?:\p{Lu}[\p{L}.]*\s*){1,4},\s*(?:\p{Lu}[\p{L}.]*\s*){1,4}$/u', $text) || preg_match('/^(CN|Chi nhánh|Vietcombank|Techcombank|BIDV|VietinBank|MB|ACB|TPBank)\b/iu', $text)) {
            return true;
        }
        $surname = 'nguyễn|trần|lê|phạm|hoàng|huỳnh|phan|vũ|võ|đặng|bùi|đỗ|hồ|ngô|dương|lý|đinh|cao|lâm|lưu|hà|trịnh|đoàn|trương|mai|tô|tạ|chu|châu|thái|kiều|quách|âu|la|tăng|đào|lương|vương|triệu|phùng|nghiêm|văn|tống|khổng|mạc|đồng|ninh|lại|bạch';
        $words = '(?:\s+\p{Lu}[\p{L}]*){1,4}';

        return (bool) preg_match("/^(?:{$surname}){$words}$/iu", $text) && (bool) preg_match('/^(?:\p{Lu}\p{L}*\s*)+$/u', $text)
            || (bool) preg_match('/^\p{Lu}\p{L}*(?:\s\p{Lu}\p{L}*)?\s&\s\p{Lu}\p{L}*(?:\s\p{Lu}\p{L}*)?$/u', $text);
    }

    private function translateTag(string $tag): string
    {
        return (string) preg_replace_callback(
            '/(\s)(placeholder|title|aria-label|alt|content|data-[\w-]*(?:wish|text|label|msg|message|title|caption|placeholder)[\w-]*)=("([^"]*)"|\'([^\']*)\')/i',
            function (array $match): string {
                $translated = $this->translate(self::decode($match[5] ?? $match[4]));

                return $translated === null ? $match[0] : $match[1].$match[2].'="'.self::encode($translated).'"';
            },
            $tag
        );
    }

    /** @param list<string> $tokens */
    private function isCountdown(array $tokens, int $from): bool
    {
        for ($i = $from + 2, $seen = 0; $seen < 5 && isset($tokens[$i]); $i += 2) {
            if (trim($tokens[$i]) === '') {
                continue;
            }
            if (self::key(self::decode($tokens[$i])) === 'giờ') {
                return true;
            }
            $seen++;
        }

        return false;
    }

    /** @return array{0: string, 1: string, 2: string} ký hiệu đầu câu, phần chữ, ký hiệu cuối câu */
    private static function core(string $text): array
    {
        preg_match('/^([^\p{L}\d{]*)(.*?)([^\p{L}\d}]*)$/us', self::clean($text), $match);

        return [$match[1] ?? '', $match[2] ?? '', $match[3] ?? ''];
    }

    private static function key(string $text): string
    {
        return mb_strtolower((string) preg_replace('/\d+/', '#', self::keyCore($text)));
    }

    private static function keyCore(string $text): string
    {
        return (string) preg_replace('/^[^\p{L}\d{#]+|[^\p{L}\d}#]+$/u', '', self::clean($text));
    }

    private static function clean(string $text): string
    {
        return trim((string) preg_replace('/[\s\x{00A0}\x{200B}]+/u', ' ', class_exists(\Normalizer::class) ? (\Normalizer::normalize($text) ?: $text) : $text));
    }

    private static function isUpper(string $text): bool
    {
        return preg_match_all('/\p{L}/u', $text) > 1 && mb_strtoupper($text) === $text;
    }

    private static function decode(string $text): string
    {
        return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private static function encode(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
