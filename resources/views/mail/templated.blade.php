{{-- Shared layout for editable transactional emails (EmailTemplateService). $body is sanitised template HTML with placeholders already replaced. --}}
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $businessName }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f4f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#18181b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f5;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:8px;border:1px solid #e4e4e7;">
                    <tr>
                        <td style="padding:24px 32px 8px;text-align:{{ $isRtl ? 'right' : 'left' }};">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="{{ $businessName }}" style="max-height:48px;max-width:200px;">
                            @else
                                <span style="font-size:20px;font-weight:700;">{{ $businessName }}</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 32px 24px;font-size:15px;line-height:1.6;text-align:{{ $isRtl ? 'right' : 'left' }};">
                            {!! $body !!}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 32px 24px;border-top:1px solid #e4e4e7;font-size:12px;color:#71717a;text-align:{{ $isRtl ? 'right' : 'left' }};">
                            {{ $businessName }}
                            @if ($contactEmail)
                                · <a href="mailto:{{ $contactEmail }}" style="color:#71717a;">{{ $contactEmail }}</a>
                            @endif
                            @if ($contactPhone)
                                · {{ $contactPhone }}
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
