<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $headline }}</title>
</head>
<body style="margin:0;padding:24px 16px;background-color:#FFFFFF;color:#111111;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;line-height:1.6;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;border:1px solid #E5E7EB;background-color:#FFFFFF;">
        <tr>
            <td style="padding:24px 28px;border-bottom:1px solid #E5E7EB;">
                <div style="font-size:12px;letter-spacing:0.08em;text-transform:uppercase;color:#6B7280;margin-bottom:6px;">
                    {{ $brandName }} · Gian hàng Đối tác
                </div>
                <h1 style="margin:0;font-size:20px;line-height:1.35;color:#111111;font-weight:700;">
                    {{ $headline }}
                </h1>
            </td>
        </tr>
        <tr>
            <td style="padding:24px 28px;">
                <p style="margin:0 0 14px;font-size:15px;color:#111111;">{{ $greeting }}</p>

                @foreach($bodyLines as $line)
                    <p style="margin:0 0 12px;font-size:15px;color:#374151;">{{ $line }}</p>
                @endforeach

                @if(! empty($summaryItems))
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:18px 0;border-top:1px solid #E5E7EB;border-bottom:1px solid #E5E7EB;">
                        @foreach($summaryItems as $item)
                            <tr>
                                <td style="padding:10px 0;font-size:14px;color:#6B7280;border-bottom:1px solid #F3F4F6;width:44%;">
                                    {{ $item['label'] }}
                                </td>
                                <td style="padding:10px 0;font-size:14px;color:#111111;font-weight:600;border-bottom:1px solid #F3F4F6;text-align:right;">
                                    {{ $item['value'] }}
                                </td>
                            </tr>
                        @endforeach
                    </table>
                @endif

                <div style="margin:24px 0 8px;">
                    <a href="{{ $ctaUrl }}" style="display:inline-block;padding:12px 22px;background-color:#111111;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;border-radius:6px;">
                        {{ $ctaLabel }}
                    </a>
                    @if(! empty($secondaryCtaLabel) && ! empty($secondaryCtaUrl))
                        <a href="{{ $secondaryCtaUrl }}" style="display:inline-block;margin-left:10px;padding:12px 18px;background-color:#FFFFFF;color:#111111;text-decoration:none;font-size:14px;font-weight:600;border:1px solid #D1D5DB;border-radius:6px;">
                            {{ $secondaryCtaLabel }}
                        </a>
                    @endif
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding:16px 28px;border-top:1px solid #E5E7EB;font-size:12px;color:#6B7280;">
                {{ $footerNote }}
            </td>
        </tr>
    </table>
</body>
</html>
