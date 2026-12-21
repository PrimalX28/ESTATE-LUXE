<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Estate Luxe inquiry response</title>
</head>
<body style="margin:0; padding:0; background-color:#F3F5F7; color:#172033; font-family:Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%; background-color:#F3F5F7;">
        <tr>
            <td align="center" style="padding:36px 16px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%; max-width:600px; overflow:hidden; background-color:#FFFFFF; border:1px solid #E5E9EF; border-radius:12px;">
                    <tr>
                        <td style="padding:24px 32px; background-color:#111827; border-bottom:3px solid #C6A15B;">
                            <p style="margin:0; color:#FFFFFF; font-size:17px; font-weight:700; letter-spacing:2px;">ESTATE <span style="color:#D6B779;">LUXE</span></p>
                            <p style="margin:6px 0 0; color:#CBD5E1; font-size:11px; letter-spacing:1.5px;">PROPERTY INQUIRY</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:36px 32px 32px;">
                            <p style="margin:0 0 10px; color:#9A7740; font-size:11px; font-weight:700; letter-spacing:1.4px;">A PERSONAL RESPONSE</p>
                            <h1 style="margin:0 0 22px; color:#111827; font-size:24px; font-weight:600; line-height:1.35;">Thank you for reaching out</h1>
                            <div style="padding:20px 22px; border:1px solid #E7EAF0; border-left:3px solid #C6A15B; border-radius:8px; background-color:#FAFBFC; color:#334155; font-size:15px; line-height:1.75;">
                                {!! nl2br(preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($replyMessage))) !!}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 32px; border-top:1px solid #E7EAF0; background-color:#FAFBFC;">
                            <p style="margin:0; color:#64748B; font-size:12px; line-height:1.6;">This message was sent in response to your property inquiry.</p>
                            <p style="margin:7px 0 0; color:#94A3B8; font-size:11px;">&copy; {{ now()->year }} Estate Luxe</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
