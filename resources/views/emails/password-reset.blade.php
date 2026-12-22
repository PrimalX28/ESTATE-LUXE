<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Reset your Estate Luxe password</title>
</head>
<body style="margin:0; padding:0; background-color:#F4F5F7; color:#334155; font-family:Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F4F5F7" style="width:100%; background-color:#F4F5F7;">
        <tr>
            <td align="center" style="padding:36px 16px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:600px;">
                    <tr>
                        <td bgcolor="#0F172A" style="padding:26px 36px; border-top:4px solid #C6A15B; background-color:#0F172A;">
                            <p style="margin:0; color:#FFFFFF; font-size:20px; font-weight:700; letter-spacing:2px;">
                                ESTATE <span style="color:#C6A15B;">LUXE</span>
                            </p>
                            <p style="margin:8px 0 0; color:#CBD5E1; font-size:11px; font-weight:700; letter-spacing:1.5px;">
                                ACCOUNT SECURITY
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td bgcolor="#FFFFFF" style="padding:36px; background-color:#FFFFFF;">
                            <p style="margin:0 0 10px; color:#9A7A40; font-size:12px; font-weight:700; letter-spacing:1px; text-transform:uppercase;">
                                Password reset
                            </p>
                            <h1 style="margin:0 0 18px; color:#0F172A; font-size:26px; line-height:1.3;">
                                Reset your password
                            </h1>
                            <p style="margin:0 0 14px; color:#334155; font-size:15px; line-height:1.7;">
                                Hello,
                            </p>
                            <p style="margin:0 0 24px; color:#475569; font-size:15px; line-height:1.7;">
                                We received a request to reset the password for your Estate Luxe account. Use the button below to choose a new password.
                            </p>
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
                                <tr>
                                    <td align="center" bgcolor="#0F172A" style="border:1px solid #C6A15B; background-color:#0F172A;">
                                        <a href="{{ $resetUrl }}" style="display:inline-block; padding:14px 24px; color:#FFFFFF; font-size:14px; font-weight:700; text-decoration:none;">
                                            Reset password
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0 0 14px; color:#475569; font-size:14px; line-height:1.7;">
                                This secure link expires in {{ $expiration }} minutes.
                            </p>
                            <p style="margin:0 0 24px; color:#475569; font-size:14px; line-height:1.7;">
                                If you did not request a password reset, you can safely ignore this email. Your password will remain unchanged.
                            </p>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="height:1px; background-color:#E2E8F0; font-size:1px; line-height:1px;">&nbsp;</td>
                                </tr>
                            </table>
                            <p style="margin:20px 0 8px; color:#64748B; font-size:12px; line-height:1.6;">
                                If the button does not work, copy and paste this link into your browser:
                            </p>
                            <p style="margin:0; color:#64748B; font-size:12px; line-height:1.6; word-break:break-all; overflow-wrap:anywhere;">
                                <a href="{{ $resetUrl }}" style="color:#9A7A40; text-decoration:underline; word-break:break-all; overflow-wrap:anywhere;">{{ $resetUrl }}</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:20px 24px; color:#64748B; font-size:12px; line-height:1.6;">
                            &copy; {{ date('Y') }} Estate Luxe. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
