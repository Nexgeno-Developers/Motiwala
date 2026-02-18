<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plan Closed – Motiwala Jewels</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f4f4; font-family:'Helvetica Neue', Arial, sans-serif;">
    <table width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f4f4f4; padding:40px 0;">
        <tr>
            <td align="center">
                <table width="900" cellpadding="0" cellspacing="0" border="0" style="width:900px; max-width:100%; background:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 4px 20px rgba(0,0,0,0.08);">
                    <!-- Header -->
                    <tr>
                        <td align="center" style="background:linear-gradient(135deg,#b8860b,#f2c94c); padding:30px;">
                            <img src="https://motiwalajewels.in/public/assets/img/logo.png" alt="Motiwala Jewels" width="120" style="display:block; margin-bottom:10px;">
                            {{-- OLD HEADER - COMMENTED OUT
                            <h1 style="color:#fff; font-size:24px; margin:0;">Plan Closed Successfully</h1>
                            <p style="color:rgba(255,255,255,0.95); font-size:14px; margin:8px 0 0 0;">Thank you for being part of the Motiwala family</p>
                            --}}
                            <h1 style="color:#fff; font-size:24px; margin:0;">Plan Closed Successfully</h1>
                            <p style="color:rgba(255,255,255,0.95); font-size:14px; margin:8px 0 0 0;">Thank you for being part of the Motiwala family</p>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:35px 30px;">
                            <h2 style="color:#b8860b; font-size:22px; margin-top:0; margin-bottom:16px;">Dear {{ $customerName }},</h2>
                            
                            {{-- OLD CONTENT - COMMENTED OUT
                            <p style="font-size:16px; color:#444; line-height:1.6; margin-bottom:20px;">
                                This is to confirm that your plan <strong>"{{ $planName }}"</strong> has been successfully closed. We have recorded the following details for your reference.
                            </p>
                            --}}
                            
                            {{-- NEW CONTENT --}}
                            <p style="font-size:17px; color:#444; line-height:1.7; margin-bottom:20px;">
                                Your scheme <strong>"{{ $planName }}"</strong> has been closed, and we truly don't want you to miss the continued advantages of being one of our valued members.
                            </p>
                            
                            <p style="font-size:16px; color:#555; line-height:1.7; margin-bottom:20px;">
                                Our programs are thoughtfully designed to help you save more, gain more, and experience more — and we would be delighted to see you benefit from them again.
                            </p>
                            
                            <p style="font-size:16px; color:#555; line-height:1.7; margin-bottom:20px;">
                                Re-enrolling today gives you immediate access to:
                            </p>
                            
                            <table cellpadding="0" cellspacing="0" border="0" style="width:100%; margin:20px 0; background:#faf7f0; border-radius:8px; padding:20px;">
                                <tr>
                                    <td style="padding:8px 0; font-size:16px; color:#333;">
                                        <strong style="color:#b8860b;">*</strong> Priority service support
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0; font-size:16px; color:#333;">
                                        <strong style="color:#b8860b;">*</strong> Enhanced savings opportunities
                                    </td>
                                </tr>
                            </table>
                            
                            <p style="font-size:16px; color:#555; line-height:1.7; margin-bottom:20px;">
                                The longer you wait, the more benefits you may be missing.
                            </p>
                            
                            <p style="font-size:16px; color:#555; line-height:1.7; margin-bottom:25px;">
                                Take a moment today to re-activate your membership and return to enjoying the advantages you deserve.
                            </p>

                            {{--
                            <!-- Closing details card -->
                            <table cellpadding="0" cellspacing="0" border="0" style="width:100%; margin-bottom:24px; background:#faf7f0; border-radius:8px; border:1px solid #eee;">
                                <tr>
                                    <td style="padding:20px;">
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td style="padding:6px 0; font-size:15px; color:#555;"><strong style="color:#333;">Plan name</strong></td>
                                                <td style="padding:6px 0; font-size:15px; color:#333; text-align:right;">{{ $planName }}</td>
                                            </tr>
                                            <tr><td colspan="2" style="border-bottom:1px solid #eee;"></td></tr>
                                            <tr>
                                                <td style="padding:6px 0; font-size:15px; color:#555;"><strong style="color:#333;">Closing date</strong></td>
                                                <td style="padding:6px 0; font-size:15px; color:#333; text-align:right;">{{ $closingDate }}</td>
                                            </tr>
                                            <tr><td colspan="2" style="border-bottom:1px solid #eee;"></td></tr>
                                            <tr>
                                                <td style="padding:6px 0; font-size:15px; color:#555;"><strong style="color:#333;">Reason for closing</strong></td>
                                                <td style="padding:6px 0; font-size:15px; color:#333; text-align:right;">{{ $reasonForClosing }}</td>
                                            </tr>
                                            <tr><td colspan="2" style="border-bottom:1px solid #eee;"></td></tr>
                                            <tr>
                                                <td style="padding:6px 0; font-size:15px; color:#555;"><strong style="color:#333;">Received at closing</strong></td>
                                                <td style="padding:6px 0; font-size:15px; color:#333; text-align:right;">{{ $receivedAtClosing }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <p style="font-size:15px; color:#555; line-height:1.6; margin-bottom:16px;">
                                Summary of installments completed under this plan:
                            </p>

                            <!-- Installment table -->
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; table-layout:fixed; border-collapse:collapse; margin-bottom:24px; font-size:14px;">
                                <colgroup>
                                    <col style="width:50px;">
                                    <col style="width:95px;">
                                    <col style="width:85px;">
                                    <col style="width:85px;">
                                    <col style="width:110px;">
                                    <col style="width:120px;">
                                    <col style="width:95px;">
                                </colgroup>
                                <thead>
                                    <tr style="background:linear-gradient(135deg,#b8860b,#d4a017);">
                                        <th style="padding:12px 8px; text-align:left; color:#fff; font-weight:600;">Sr.no</th>
                                        <th style="padding:12px 8px; text-align:left; color:#fff; font-weight:600;">Receipt Date</th>
                                        <th style="padding:12px 8px; text-align:left; color:#fff; font-weight:600;">Due Date</th>
                                        <th style="padding:12px 8px; text-align:center; color:#fff; font-weight:600;">Installment No</th>
                                        <th style="padding:12px 8px; text-align:right; color:#fff; font-weight:600;">Installment Amount</th>
                                        <th style="padding:12px 8px; text-align:right; color:#fff; font-weight:600;">{{ $goldOrProfitColumnLabel }}</th>
                                        <th style="padding:12px 8px; text-align:left; color:#fff; font-weight:600;">Payment Type</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($installmentRows as $row)
                                    <tr style="background:#fff; border-bottom:1px solid #eee;">
                                        <td style="padding:10px 8px; color:#333; overflow:hidden;">{{ $row['sr_no'] }}</td>
                                        <td style="padding:10px 8px; color:#333; overflow:hidden;">{{ $row['receipt_date'] }}</td>
                                        <td style="padding:10px 8px; color:#333; overflow:hidden;">{{ $row['due_date'] }}</td>
                                        <td style="padding:10px 8px; color:#333; text-align:center;">{{ $row['installment_no'] }}</td>
                                        <td style="padding:10px 8px; color:#333; text-align:right;">{{ $row['installment_amount'] }}</td>
                                        <td style="padding:10px 8px; color:#333; text-align:right;">{{ $row['gold_or_profit'] }}</td>
                                        <td style="padding:10px 8px; color:#333; overflow:hidden;">{{ $row['payment_type'] }}</td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="7" style="padding:16px; text-align:center; color:#888;">No installments to display.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                            --}}

                            {{-- OLD CLOSING TEXT - COMMENTED OUT
                            <p style="font-size:15px; color:#555; line-height:1.6;">
                                If you have any questions or wish to start a new plan, we are here to help. We hope to serve you again soon.
                            </p>
                            --}}

                            {{-- <div style="text-align:center; margin:30px 0;">
                                <a href="https://treasure.motiwalajewels.in/?login=true" style="background:linear-gradient(135deg,#b8860b,#f2c94c); color:#fff; text-decoration:none; padding:12px 30px; border-radius:30px; font-weight:bold; display:inline-block;">Re-enroll Today</a>
                            </div> --}}

                            {{-- OLD SIGNATURE - COMMENTED OUT
                            <p style="color:#888; font-size:14px; line-height:1.6; text-align:center;">
                                Thank you for trusting Motiwala Jewels.<br>
                                <strong>— The Motiwala Jewels Team</strong>
                            </p>
                            --}}
                            
                            {{-- NEW SIGNATURE --}}
                            <p style="color:#888; font-size:14px; line-height:1.6; text-align:center; margin-top:30px;">
                                <strong>— The Motiwala Jewels Team</strong>
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" style="background:#f9f9f9; padding:20px; font-size:13px; color:#999;">
                            © {{ date('Y') }} Motiwala Jewels. All rights reserved.<br>
                            <a href="https://treasure.motiwalajewels.in" style="color:#b8860b; text-decoration:none;">Visit Website</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
