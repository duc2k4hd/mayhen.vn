<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $headline }} — {{ $brandName }}</title>
</head>
<body style="margin:0;padding:24px 12px;background-color:#FAF6F1;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#2E2522;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background-color:#FFFFFF;border:1px solid #ECE3DA;border-radius:20px;overflow:hidden;">
        <tr>
            <td style="padding:32px 28px 20px;text-align:center;background:linear-gradient(180deg,#FAF2EC 0%,#FFFFFF 100%);">
                <div style="display:inline-block;padding:6px 14px;border-radius:999px;background-color:#F6EAE4;color:#85182A;font-size:11.5px;font-weight:600;letter-spacing:0.06em;">
                    {{ mb_strtoupper($brandName, 'UTF-8') }} &bull; {{ mb_strtoupper($eyebrow, 'UTF-8') }}
                </div>
                <h1 style="margin:16px 0 6px;font-family:'Times New Roman',serif;font-size:27px;font-weight:600;line-height:1.3;color:#2E2522;">
                    {{ $headline }}
                </h1>
            </td>
        </tr>
        <tr>
            <td style="padding:8px 28px 28px;">
                <p style="margin:0 0 12px;font-size:15px;font-weight:600;color:#2E2522;">
                    {{ $greeting }}
                </p>

                @foreach($bodyLines as $line)
                    <p style="margin:0 0 12px;font-size:14.5px;line-height:1.7;color:#574B46;">
                        {{ $line }}
                    </p>
                @endforeach

                @if(! empty($highlightValue) || ! empty($highlightNote))
                    <div style="margin:18px 0 22px;padding:18px 20px;border-radius:14px;background-color:#FBF4EA;border:1px solid #EFE4D6;">
                        @if(! empty($highlightLabel))
                            <p style="margin:0 0 6px;font-size:12.5px;color:#7D716B;">{{ $highlightLabel }}</p>
                        @endif
                        @if(! empty($highlightValue))
                            <p style="margin:0;font-family:'Times New Roman',serif;font-size:21px;font-weight:600;color:#C87A6D;line-height:1.35;">
                                {{ $highlightValue }}
                            </p>
                        @endif
                        @if(! empty($highlightNote))
                            <p style="margin:8px 0 0;font-size:13.5px;line-height:1.65;color:#574B46;">
                                {{ $highlightNote }}
                            </p>
                        @endif
                    </div>
                @endif

                <div style="text-align:center;margin:24px 0 18px;">
                    <a href="{{ $ctaUrl }}" style="display:inline-block;padding:13px 28px;border-radius:12px;background-color:#C87A6D;color:#FFFFFF;font-size:14.5px;font-weight:600;text-decoration:none;">
                        {{ $ctaLabel }}
                    </a>
                </div>

                <p style="margin:16px 0 0;font-size:12px;line-height:1.6;color:#A39790;text-align:center;">
                    {{ $footerNote }}
                </p>
            </td>
        </tr>
        <tr>
            <td style="padding:15px 28px;border-top:1px solid #F2EAE2;text-align:center;font-size:12px;color:#A39790;">
                Gửi với yêu thương từ <strong>Đếm Ngày Yêu</strong> &bull; {{ $brandName }}
            </td>
        </tr>
    </table>
</body>
</html>
