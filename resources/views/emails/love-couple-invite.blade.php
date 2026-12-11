<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lời mời kết nối Đếm Ngày Yêu — {{ $brandName }}</title>
</head>
<body style="margin:0;padding:24px 12px;background-color:#FAF6F1;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#2E2522;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background-color:#FFFFFF;border:1px solid #ECE3DA;border-radius:20px;overflow:hidden;">
        <tr>
            <td style="padding:32px 28px 20px;text-align:center;background:linear-gradient(180deg,#FAF2EC 0%,#FFFFFF 100%);">
                <div style="display:inline-block;padding:6px 14px;border-radius:999px;background-color:#F6EAE4;color:#85182A;font-size:12px;font-weight:600;letter-spacing:0.06em;">
                    {{ mb_strtoupper($brandName, 'UTF-8') }} &bull; ĐẾM NGÀY YÊU
                </div>
                <h1 style="margin:16px 0 8px;font-family:'Times New Roman',serif;font-size:28px;font-weight:600;color:#2E2522;">
                    Lời mời kết nối từ {{ $inviterName }}
                </h1>
                <p style="margin:0;font-size:15px;line-height:1.65;color:#7D716B;">
                    {{ $inviterName }} đã tạo một cuốn nhật ký tình yêu riêng tư dành cho hai bạn và muốn mời bạn cùng đếm từng ngày bên nhau.
                </p>
            </td>
        </tr>
        <tr>
            <td style="padding:12px 28px 28px;">
                <div style="padding:18px 20px;border-radius:14px;background-color:#FBF4EA;border:1px solid #EFE4D6;margin-bottom:22px;">
                    <p style="margin:0 0 6px;font-size:13px;color:#7D716B;">Ngày bắt đầu yêu đã lưu:</p>
                    <p style="margin:0;font-size:18px;font-weight:700;color:#C87A6D;">
                        {{ $couple->start_date ? $couple->start_date->format('d.m.Y') : now()->format('d.m.Y') }}
                    </p>
                    <p style="margin:10px 0 0;font-size:13px;line-height:1.6;color:#7D716B;">
                        Mỗi trang <strong>Đếm Ngày Yêu</strong> chỉ kết nối duy nhất <strong>2 địa chỉ email</strong> của hai bạn để giữ trọn sự riêng tư.
                    </p>
                </div>

                <div style="text-align:center;margin:24px 0;">
                    <a href="{{ $acceptUrl }}" style="display:inline-block;padding:13px 28px;border-radius:12px;background-color:#C87A6D;color:#FFFFFF;font-size:15px;font-weight:600;text-decoration:none;">
                        Đồng ý kết nối &amp; Mở nhật ký
                    </a>
                </div>

                <p style="margin:18px 0 0;font-size:12px;line-height:1.6;color:#A39790;text-align:center;">
                    Nếu nút bấm không mở được, bạn có thể sao chép đường dẫn sau vào trình duyệt và đăng nhập bằng đúng email <strong>{{ $couple->partner_two_email }}</strong>:<br>
                    <a href="{{ $acceptUrl }}" style="color:#C87A6D;word-break:break-all;">{{ $acceptUrl }}</a>
                </p>
            </td>
        </tr>
        <tr>
            <td style="padding:16px 28px;border-top:1px solid #F2EAE2;text-align:center;font-size:12px;color:#A39790;">
                Gửi với yêu thương từ <strong>Đếm Ngày Yêu</strong> &bull; {{ $brandName }}
            </td>
        </tr>
    </table>
</body>
</html>
