{{-- Общий шаблон писем EcoCity: стили встроены, так как почтовые клиенты не загружают CSS --}}
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>{{ $subject ?? 'EcoCity' }}</title>
</head>
<body style="margin:0;padding:24px;background:#eaf6ec;font-family:Arial,Helvetica,sans-serif;color:#1b2a21;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:12px;">
        <tr>
            <td style="padding:20px 28px;background:#16452c;border-radius:12px 12px 0 0;color:#ffffff;font-size:22px;font-weight:bold;">EcoCity</td>
        </tr>
        <tr>
            <td style="padding:28px;font-size:16px;line-height:1.55;">
                {{ $slot }}
            </td>
        </tr>
        <tr>
            <td style="padding:16px 28px;font-size:13px;color:#5a6b60;border-top:1px solid #dfe9e2;">
                EcoCity · г. Астана, ул. Кенесары, 40, офис 12 · +7 (7172) 55-12-34 · info@ecocity.kz
            </td>
        </tr>
    </table>
</body>
</html>
