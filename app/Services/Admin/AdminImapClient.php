<?php

declare(strict_types=1);

namespace App\Services\Admin;

use Carbon\Carbon;
use RuntimeException;

/**
 * Pure-PHP IMAP4rev1 Client qua stream_socket_client + OpenSSL (không cần extension php-imap).
 * Hỗ trợ SSL (993), STARTTLS (143), UID SEARCH, UID FETCH BODY.PEEK[], giải mã MIME UTF-8 & file đính kèm.
 */
class AdminImapClient
{
    /** @var resource|null */
    protected $socket = null;

    protected int $tagCounter = 0;

    protected string $connectedTarget = '';

    public function __destruct()
    {
        $this->disconnect();
    }

    public function connect(
        string $host,
        int $port = 993,
        string $encryption = 'ssl',
        int $timeoutSeconds = 15
    ): void {
        $this->disconnect();

        $prefix = strtolower($encryption) === 'ssl' ? 'ssl://' : 'tcp://';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            $prefix.$host.':'.$port,
            $errno,
            $errstr,
            $timeoutSeconds,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (! is_resource($socket)) {
            throw new RuntimeException("Không thể kết nối IMAP {$host}:{$port} ({$errno}: {$errstr}).");
        }

        stream_set_timeout($socket, $timeoutSeconds);
        $this->socket = $socket;
        $this->connectedTarget = "{$host}:{$port}";

        $greeting = $this->readLine();
        if (! str_starts_with($greeting, '* OK')) {
            $this->disconnect();
            throw new RuntimeException('Máy chủ IMAP không phản hồi sẵn sàng: '.trim($greeting));
        }

        if (strtolower($encryption) === 'tls') {
            $this->sendCommand('STARTTLS');
            $crypto = @stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($crypto !== true) {
                $this->disconnect();
                throw new RuntimeException('Không thể nâng cấp kết nối IMAP STARTTLS.');
            }
        }
    }

    public function login(string $username, string $password): void
    {
        $u = $this->quoteImapString($username);
        $p = $this->quoteImapString($password);

        try {
            $this->sendCommand("LOGIN {$u} {$p}");
        } catch (RuntimeException $loginErr) {
            // Fallback sang AUTHENTICATE PLAIN (hỗ trợ tốt mật khẩu chứa ký tự đặc biệt / UTF-8)
            try {
                $token = base64_encode("\0{$username}\0{$password}");
                $this->sendCommand("AUTHENTICATE PLAIN {$token}");
            } catch (RuntimeException) {
                throw new RuntimeException(
                    "Đăng nhập IMAP ({$this->connectedTarget}) thất bại cho {$username}: {$loginErr->getMessage()}"
                );
            }
        }
    }

    /**
     * Chọn thư mục IMAP (ví dụ INBOX) và trả về tổng số thư trong hộp.
     */
    public function selectMailbox(string $folder = 'INBOX'): int
    {
        $response = $this->sendCommand('SELECT '.$this->quoteImapString($folder));
        if (preg_match('/\*\s+(\d+)\s+EXISTS/i', $response, $m)) {
            return (int) $m[1];
        }

        return 0;
    }

    /**
     * Lấy danh sách UID mới hơn $afterUid (tối đa $limit thư mới nhất).
     *
     * @return list<int>
     */
    public function searchNewUids(int $afterUid = 0, int $limit = 40): array
    {
        $criteria = $afterUid > 0 ? 'UID '.($afterUid + 1).':*' : 'ALL';
        $response = $this->sendCommand("UID SEARCH {$criteria}");

        $uids = [];
        foreach (explode("\n", $response) as $line) {
            if (preg_match('/^\*\s+SEARCH\s+(.+)$/i', trim($line), $m)) {
                foreach (preg_split('/\s+/', trim($m[1])) ?: [] as $token) {
                    if (ctype_digit($token)) {
                        $uid = (int) $token;
                        if ($uid > $afterUid) {
                            $uids[] = $uid;
                        }
                    }
                }
            }
        }

        sort($uids);
        if (count($uids) > $limit) {
            $uids = array_slice($uids, -$limit);
        }

        return $uids;
    }

    /**
     * Tải toàn bộ nguồn RFC822 của 1 thư theo UID mà không tự đánh dấu đã đọc trên server (BODY.PEEK[]).
     *
     * @return array{raw: string, is_seen: bool, internal_date: ?string}|null
     */
    public function fetchRawMessage(int $uid): ?array
    {
        $response = $this->sendCommand("UID FETCH {$uid} (FLAGS INTERNALDATE BODY.PEEK[])");

        $isSeen = (bool) preg_match('/\\\\Seen\b/i', $response);
        $internalDate = null;
        if (preg_match('/INTERNALDATE\s+"([^"]+)"/i', $response, $dm)) {
            $internalDate = $dm[1];
        }

        // Trích xuất literal {bytes}\r\n<raw>
        if (preg_match('/BODY\[\]\s*\{(\d+)\}\r?\n/i', $response, $m, PREG_OFFSET_CAPTURE)) {
            $byteLength = (int) $m[1][0];
            $startPos = (int) $m[0][1] + strlen($m[0][0]);
            $raw = substr($response, $startPos, $byteLength);

            return [
                'raw' => $raw,
                'is_seen' => $isSeen,
                'internal_date' => $internalDate,
            ];
        }

        return null;
    }

    public function disconnect(): void
    {
        if (is_resource($this->socket)) {
            try {
                @fwrite($this->socket, "A9999 LOGOUT\r\n");
            } catch (\Throwable) {
                // Bỏ qua lỗi khi đóng socket
            }
            @fclose($this->socket);
        }

        $this->socket = null;
    }

    /**
     * Phân tích nguồn email RFC822 thô thành cấu trúc sạch (headers, text, html, attachments).
     *
     * @return array{
     *     message_id: ?string,
     *     in_reply_to: ?string,
     *     from_name: ?string,
     *     from_email: string,
     *     to_emails: list<string>,
     *     cc_emails: list<string>,
     *     subject: string,
     *     body_text: string,
     *     body_html: string,
     *     snippet: string,
     *     received_at: Carbon,
     *     attachments: list<array{filename: string, mime: string, content: string}>
     * }
     */
    public static function parseRawEmail(string $raw, ?string $fallbackDate = null): array
    {
        $parts = preg_split("/\r?\n\r?\n/", $raw, 2);
        $headerBlock = $parts[0] ?? '';
        $bodyBlock = $parts[1] ?? '';

        $headers = self::parseHeaders($headerBlock);

        $fromParsed = self::parseAddressHeader($headers['from'] ?? '');
        $toEmails = self::extractEmailList($headers['to'] ?? '');
        $ccEmails = self::extractEmailList($headers['cc'] ?? '');
        $subject = self::decodeMimeHeader($headers['subject'] ?? '') ?: '(Không có tiêu đề)';

        $dateStr = $headers['date'] ?? $fallbackDate;
        try {
            $receivedAt = $dateStr ? Carbon::parse($dateStr) : now();
        } catch (\Throwable) {
            $receivedAt = now();
        }

        $contentType = $headers['content-type'] ?? 'text/plain; charset=UTF-8';
        $transferEncoding = $headers['content-transfer-encoding'] ?? '';

        $extracted = [
            'text' => '',
            'html' => '',
            'attachments' => [],
        ];
        self::extractMimeParts($bodyBlock, $contentType, $transferEncoding, $extracted);

        $plainSource = trim($extracted['text']) !== ''
            ? $extracted['text']
            : trim(html_entity_decode(strip_tags($extracted['html']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $snippet = mb_substr(preg_replace('/\s+/u', ' ', trim($plainSource)) ?? '', 0, 260, 'UTF-8');

        return [
            'message_id' => isset($headers['message-id']) ? trim($headers['message-id'], " <>\t\r\n") : null,
            'in_reply_to' => isset($headers['in-reply-to']) ? trim($headers['in-reply-to'], " <>\t\r\n") : null,
            'from_name' => $fromParsed['name'],
            'from_email' => $fromParsed['email'] ?: 'unknown@unknown',
            'to_emails' => $toEmails,
            'cc_emails' => $ccEmails,
            'subject' => mb_substr($subject, 0, 490, 'UTF-8'),
            'body_text' => $extracted['text'],
            'body_html' => $extracted['html'],
            'snippet' => $snippet,
            'received_at' => $receivedAt,
            'attachments' => $extracted['attachments'],
        ];
    }

    /**
     * @param  array{text: string, html: string, attachments: list<array{filename: string, mime: string, content: string}>}  $out
     */
    protected static function extractMimeParts(string $body, string $contentType, string $encoding, array &$out): void
    {
        $ctLower = strtolower($contentType);

        if (str_contains($ctLower, 'multipart/')) {
            if (preg_match('/boundary\s*=\s*"?([^";\r\n]+)"?/i', $contentType, $bm)) {
                $boundary = trim($bm[1]);
                $segments = explode('--'.$boundary, $body);
                array_shift($segments);

                foreach ($segments as $segment) {
                    if (str_starts_with(ltrim($segment), '--')) {
                        break;
                    }
                    $segment = ltrim($segment, "\r\n");
                    $split = preg_split("/\r?\n\r?\n/", $segment, 2);
                    if (count($split) < 2) {
                        continue;
                    }
                    $partHeaders = self::parseHeaders($split[0]);
                    $partCt = $partHeaders['content-type'] ?? 'text/plain; charset=UTF-8';
                    $partEnc = $partHeaders['content-transfer-encoding'] ?? '';
                    $partDisp = strtolower($partHeaders['content-disposition'] ?? '');

                    if (str_contains(strtolower($partCt), 'multipart/')) {
                        self::extractMimeParts($split[1], $partCt, $partEnc, $out);

                        continue;
                    }

                    $filename = self::extractFilename($partHeaders['content-disposition'] ?? '', $partCt);
                    $isAttachment = str_contains($partDisp, 'attachment') || ($filename !== null && ! str_contains(strtolower($partCt), 'text/'));

                    if ($isAttachment && $filename !== null) {
                        $decodedBytes = self::decodeTransferEncoding($split[1], $partEnc);
                        $mimeOnly = trim(explode(';', $partCt)[0]);
                        $out['attachments'][] = [
                            'filename' => $filename,
                            'mime' => $mimeOnly ?: 'application/octet-stream',
                            'content' => $decodedBytes,
                        ];

                        continue;
                    }

                    self::extractMimeParts($split[1], $partCt, $partEnc, $out);
                }

                return;
            }
        }

        $decoded = self::decodeTransferEncoding($body, $encoding);
        $decoded = self::convertToUtf8($decoded, $contentType);

        if (str_contains($ctLower, 'text/html')) {
            $out['html'] .= ($out['html'] !== '' ? "\n" : '').$decoded;
        } elseif (str_contains($ctLower, 'text/plain') || ! str_contains($ctLower, '/')) {
            $out['text'] .= ($out['text'] !== '' ? "\n" : '').$decoded;
        }
    }

    protected static function decodeTransferEncoding(string $content, string $encoding): string
    {
        return match (strtolower(trim($encoding))) {
            'base64' => base64_decode(preg_replace('/\s+/', '', $content) ?? '', true) ?: '',
            'quoted-printable' => quoted_printable_decode($content),
            default => $content,
        };
    }

    protected static function convertToUtf8(string $content, string $contentType): string
    {
        $charset = 'UTF-8';
        if (preg_match('/charset\s*=\s*"?([^";\s]+)"?/i', $contentType, $m)) {
            $charset = strtoupper(trim($m[1]));
        }

        if ($charset !== 'UTF-8' && $charset !== 'UTF8') {
            $converted = @mb_convert_encoding($content, 'UTF-8', $charset);
            if (is_string($converted) && $converted !== '') {
                return $converted;
            }
        }

        return $content;
    }

    /**
     * @return array<string, string>
     */
    protected static function parseHeaders(string $headerBlock): array
    {
        // Unfold RFC822 folded headers
        $unfolded = preg_replace("/\r?\n[ \t]+/", ' ', $headerBlock) ?? $headerBlock;
        $headers = [];

        foreach (preg_split("/\r?\n/", $unfolded) ?: [] as $line) {
            if (! str_contains($line, ':')) {
                continue;
            }
            [$name, $value] = explode(':', $line, 2);
            $key = strtolower(trim($name));
            $headers[$key] = trim($value);
        }

        return $headers;
    }

    protected static function decodeMimeHeader(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        if (function_exists('iconv_mime_decode')) {
            $decoded = @iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
            if (is_string($decoded) && $decoded !== '') {
                return $decoded;
            }
        }

        return @mb_decode_mimeheader($value) ?: $value;
    }

    /**
     * @return array{name: ?string, email: string}
     */
    protected static function parseAddressHeader(string $raw): array
    {
        $decoded = self::decodeMimeHeader($raw);
        if (preg_match('/^(.*?)<\s*([^<>\s]+@[^<>\s]+)\s*>/', $decoded, $m)) {
            $name = trim($m[1], " \t\"'");

            return [
                'name' => $name !== '' ? $name : null,
                'email' => strtolower(trim($m[2])),
            ];
        }

        if (preg_match('/([a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,})/', $decoded, $m)) {
            return [
                'name' => null,
                'email' => strtolower(trim($m[1])),
            ];
        }

        return ['name' => null, 'email' => ''];
    }

    /**
     * @return list<string>
     */
    protected static function extractEmailList(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        preg_match_all('/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/', $raw, $matches);
        $list = array_values(array_unique(array_map('strtolower', $matches[0] ?? [])));

        return $list;
    }

    protected static function extractFilename(string $disposition, string $contentType): ?string
    {
        foreach ([$disposition, $contentType] as $header) {
            if (preg_match('/(?:filename|name)\s*=\s*"([^"]+)"/i', $header, $m)) {
                return self::decodeMimeHeader($m[1]);
            }
            if (preg_match('/(?:filename|name)\s*=\s*([^;\r\n]+)/i', $header, $m)) {
                return self::decodeMimeHeader(trim($m[1], " \t\"'"));
            }
        }

        return null;
    }

    protected function sendCommand(string $command): string
    {
        if (! is_resource($this->socket)) {
            throw new RuntimeException('Chưa có kết nối IMAP hợp lệ.');
        }

        $tag = sprintf('A%04d', ++$this->tagCounter);
        fwrite($this->socket, "{$tag} {$command}\r\n");

        $buffer = '';
        while (! feof($this->socket)) {
            $line = $this->readLine();
            if ($line === '') {
                $meta = stream_get_meta_data($this->socket);
                if (! empty($meta['timed_out'])) {
                    throw new RuntimeException("Quá thời gian chờ phản hồi từ máy chủ IMAP cho lệnh {$tag}.");
                }
                break;
            }

            $buffer .= $line;

            // Nếu dòng chứa literal {N}\r\n thì đọc chính xác N byte trước khi tìm tag kết thúc
            if (preg_match('/\{(\d+)\}\r?\n$/', $line, $lm)) {
                $bytesRemaining = (int) $lm[1];
                while ($bytesRemaining > 0 && ! feof($this->socket)) {
                    $chunk = fread($this->socket, min(8192, $bytesRemaining));
                    if ($chunk === false || $chunk === '') {
                        break;
                    }
                    $buffer .= $chunk;
                    $bytesRemaining -= strlen($chunk);
                }

                continue;
            }

            if (preg_match('/^'.preg_quote($tag, '/').'\s+(OK|NO|BAD)\b(.*)$/i', trim($line), $tm)) {
                if (strtoupper($tm[1]) !== 'OK') {
                    throw new RuntimeException('Lỗi máy chủ IMAP: '.trim($tm[2]));
                }

                return $buffer;
            }
        }

        throw new RuntimeException("Kết nối IMAP đóng đột ngột trước khi hoàn tất lệnh {$tag}.");
    }

    protected function readLine(): string
    {
        if (! is_resource($this->socket)) {
            return '';
        }

        $line = fgets($this->socket, 65536);

        return $line === false ? '' : $line;
    }

    protected function quoteImapString(string $value): string
    {
        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }
}
