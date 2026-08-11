<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $campaign->subject }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F3F4F6;word-spacing:normal;">
    <div style="display:none;max-height:0;overflow:hidden;mso-hide:all;">
        {{ $campaign->preview_text }}
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F3F4F6;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="padding:32px 24px 8px;">
                            <div style="text-align:center;margin-bottom:24px;">
                                <span style="font-family:Arial,Helvetica,sans-serif;font-size:20px;font-weight:bold;color:#111827;letter-spacing:-0.5px;">
                                    {{ \App\Models\StoreSetting::getValue('store_name', config('app.name', 'Our Store')) }}
                                </span>
                            </div>
                            <div style="font-family:Arial,Helvetica,sans-serif;">
                                {!! $html !!}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;border-top:1px solid #E5E7EB;background-color:#F9FAFB;">
                            <p style="margin:0 0 8px;font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#6B7280;text-align:center;">
                                You received this email because you subscribed to our newsletter.
                            </p>
                            <p style="margin:0;font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#6B7280;text-align:center;">
                                <a href="{{ $unsubscribeUrl }}" style="color:#9CA3AF;text-decoration:underline;">Unsubscribe</a>
                                &nbsp;·&nbsp;
                                <a href="{{ $preferencesUrl }}" style="color:#9CA3AF;text-decoration:underline;">Manage preferences</a>
                            </p>
                            <p style="margin:12px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:11px;color:#9CA3AF;text-align:center;">
                                © {{ now()->year }} {{ \App\Models\StoreSetting::getValue('store_name', config('app.name', 'Our Store')) }}. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
                <p style="margin:16px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:10px;color:#9CA3AF;text-align:center;">
                    Would you like to receive fewer emails? <a href="{{ $preferencesUrl }}" style="color:#9CA3AF;">Update your preferences</a>.
                </p>
            </td>
        </tr>
    </table>

    {{-- Tracking pixel --}}
    <img src="{{ $trackOpenUrl }}" width="1" height="1" alt="" style="display:block;width:1px;height:1px;border:0;position:absolute;top:-9999px;left:-9999px;" />
</body>
</html>