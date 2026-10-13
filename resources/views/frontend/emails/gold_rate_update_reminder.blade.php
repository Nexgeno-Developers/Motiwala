<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gold Rate Update Reminder</title>
</head>
<body style="margin:0; padding:0; background-color:#f5f1ed; color:#3e3938; font-family:Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f5f1ed; padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%; max-width:600px; background:#fffdfb; border:1px solid #e5d1b2; border-radius:16px; overflow:hidden;">
                    <tr>
                        <td align="center" style="padding:28px 24px 24px; background:linear-gradient(135deg, #7f511e, #c58a29); color:#ffffff;">
                            <div style="font-size:12px; letter-spacing:2px; text-transform:uppercase; opacity:.9;">Motiwala &amp; Sons</div>
                            <div style="margin-top:8px; font-family:Georgia, 'Times New Roman', serif; font-size:28px; font-weight:bold;">Gold Rate Update Reminder</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:30px 32px 12px; font-size:16px; line-height:1.6;">
                            <p style="margin:0 0 14px;">Dear Super Admin,</p>
                            <p style="margin:0;">Please review and update the 22 kt gold rate displayed on the website for today.</p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:20px 32px 26px;">
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="width:100%; max-width:420px; background:#fffaf5; border:2px solid #bd8127; border-radius:26px;">
                                <tr>
                                    <td align="center" style="padding:24px 18px 22px;">
                                        <div style="font-size:13px; letter-spacing:1px; color:#806b58; text-transform:uppercase;">Current website rate</div>
                                        <div style="margin-top:8px; font-family:Georgia, 'Times New Roman', serif; font-size:42px; line-height:1.1; font-weight:bold; color:#9d6013;">₹{{ $goldRate }}</div>
                                        <div style="margin-top:9px; color:#6d625c; font-size:17px;">22 kt &bull; Per 1 gram</div>
                                        <div style="margin-top:15px; color:#a94f60; font-size:14px; font-weight:bold;">{{ $updatedForDate }}</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:0 32px 30px;">
                            <a href="{{ $settingsUrl }}" style="display:inline-block; padding:13px 24px; background-color:#9d6013; border-radius:7px; color:#ffffff; font-size:15px; font-weight:bold; text-decoration:none;">Update Gold Rate</a>
                            <p style="margin:18px 0 0; color:#766d67; font-size:13px; line-height:1.5;">This automated reminder is sent daily at 12:00 AM. Please update the rate if it has changed.</p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:18px 24px; background:#3e3028; color:#e7d6bf; font-size:12px;">Motiwala &amp; Sons &mdash; Gold Rate Management</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
