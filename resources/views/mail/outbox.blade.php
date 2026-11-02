<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Pembaruan RONCE</title>
</head>
<body style="font-family: Arial, sans-serif; color: #263640; background: #F5F8F7; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #DCE5E3; border-radius: 16px; padding: 24px;">
        <p style="margin: 0 0 8px; color: #107B72; font-weight: 700;">RONCE</p>
        <h1 style="font-size: 20px; margin: 0 0 16px;">Pembaruan dari workspace Anda</h1>
        <p style="margin: 0 0 16px;">Ada pembaruan penting terkait permintaan atau pekerjaan Anda.</p>

        @if (! empty($payload['url']))
            <p style="margin: 24px 0;">
                <a href="{{ $payload['url'] }}" style="background: #107B72; color: #ffffff; padding: 12px 18px; border-radius: 8px; text-decoration: none;">Buka tautan aman</a>
            </p>
            <p style="font-size: 12px; color: #667780;">Tautan ini bersifat pribadi. Jangan teruskan kepada orang lain.</p>
        @endif

        <p style="font-size: 12px; color: #667780; margin-top: 24px;">
            Email ini dikirim karena ada aktivitas pada akun atau permintaan Anda. Jangan membalas email otomatis ini.
        </p>
    </div>
</body>
</html>
