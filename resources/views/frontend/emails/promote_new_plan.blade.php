<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Start Your Next Journey - Motiwala Jewels</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f4f4; font-family:'Helvetica Neue', Arial, sans-serif;">
    <table width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f4f4f4; padding:40px 0;">
        <tr>
            <td align="center">
                <table width="900" cellpadding="0" cellspacing="0" border="0" style="width:900px; max-width:100%; background:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 4px 20px rgba(0,0,0,0.08);">
                    <!-- Header -->
                    <tr>
                        <td align="center" style="background:linear-gradient(135deg,#b8860b,#f2c94c); padding:35px 30px;">
                            <img src="https://motiwalajewels.in/public/assets/img/logo.png" alt="Motiwala Jewels" width="120" style="display:block; margin-bottom:12px;">
                            {{-- OLD HEADER - COMMENTED OUT
                            <h1 style="color:#fff; font-size:26px; margin:0; font-weight:600;">
                                @if($promotionType === '15days')
                                    Continue Your Savings Journey
                                @else
                                    Exclusive Offer Awaits You
                                @endif
                            </h1>
                            <p style="color:rgba(255,255,255,0.95); font-size:15px; margin:10px 0 0 0;">Your trusted partner in building wealth</p>
                            --}}
                            <h1 style="color:#fff; font-size:26px; margin:0; font-weight:600;">We'd Love to Welcome You Back</h1>
                            <p style="color:rgba(255,255,255,0.95); font-size:15px; margin:10px 0 0 0;">Re-enroll Today</p>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:40px 35px;">
                            <h2 style="color:#b8860b; font-size:24px; margin-top:0; margin-bottom:18px;">Dear {{ $customerName }},</h2>
                            
                            {{-- OLD CONTENT - COMMENTED OUT
                            @if($promotionType === '15days')
                                <p style="font-size:17px; color:#444; line-height:1.7; margin-bottom:20px;">
                                    It's been <strong>{{ $daysSinceClosing }} days</strong> since your plan <strong>"{{ $planName }}"</strong> was closed. We hope you enjoyed your savings journey with us!
                                </p>
                                <p style="font-size:16px; color:#555; line-height:1.7; margin-bottom:20px;">
                                    Why stop here? <strong>Start a new plan today</strong> and continue building your wealth with Motiwala Jewels. Our flexible plans are designed to help you achieve your financial goals while securing your future.
                                </p>
                            @else
                                <p style="font-size:17px; color:#444; line-height:1.7; margin-bottom:20px;">
                                    A month has passed since your plan <strong>"{{ $planName }}"</strong> was closed. We've missed having you as part of our Motiwala family!
                                </p>
                                <p style="font-size:16px; color:#555; line-height:1.7; margin-bottom:20px;">
                                    Don't let your savings momentum slow down. <strong>Start a new plan now</strong> and take advantage of our exclusive benefits designed just for you. Your journey towards financial security continues here.
                                </p>
                            @endif
                            --}}
                            
                            {{-- NEW CONTENT --}}
                            @if($promotionType === '15days')
                                <p style="font-size:17px; color:#444; line-height:1.7; margin-bottom:20px;">
                                    It has been <strong>15 days</strong> since your scheme was closed, and we truly don't want you to miss the continued advantages of being one of our valued members.
                                </p>
                            @else
                                <p style="font-size:17px; color:#444; line-height:1.7; margin-bottom:20px;">
                                    It has been <strong>one month</strong> since your scheme was closed, and we truly don't want you to miss the continued advantages of being one of our valued members.
                                </p>
                            @endif
                            
                            <p style="font-size:16px; color:#555; line-height:1.7; margin-bottom:20px;">
                                Our programs are thoughtfully designed to help you save more, gain more, and experience more — and we would be delighted to see you benefit from them again.
                            </p>
                            
                            <p style="font-size:16px; color:#555; line-height:1.7; margin-bottom:20px;">
                                Re-enrolling today gives you immediate access to:
                            </p>

                            <!-- Benefits Card -->
                            <table cellpadding="0" cellspacing="0" border="0" style="width:100%; margin:28px 0; background:linear-gradient(135deg,#faf7f0,#fff8e7); border-radius:10px; border:2px solid #f2c94c;">
                                <tr>
                                    <td style="padding:25px;">
                                        {{-- OLD BENEFITS - COMMENTED OUT
                                        <h3 style="color:#b8860b; font-size:20px; margin-top:0; margin-bottom:16px; text-align:center;">Why Choose Motiwala Jewels?</h3>
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td style="padding:8px 0; font-size:15px; color:#555;">
                                                    <strong style="color:#b8860b;">✓</strong> Flexible installment plans tailored to your needs
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding:8px 0; font-size:15px; color:#555;">
                                                    <strong style="color:#b8860b;">✓</strong> Secure and transparent gold savings
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding:8px 0; font-size:15px; color:#555;">
                                                    <strong style="color:#b8860b;">✓</strong> Competitive returns and profit options
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding:8px 0; font-size:15px; color:#555;">
                                                    <strong style="color:#b8860b;">✓</strong> Trusted by thousands of satisfied customers
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding:8px 0; font-size:15px; color:#555;">
                                                    <strong style="color:#b8860b;">✓</strong> Easy online account management
                                                </td>
                                            </tr>
                                        </table>
                                        --}}
                                        
                                        {{-- NEW BENEFITS --}}
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0">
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
                                    </td>
                                </tr>
                            </table>
                            
                            <p style="font-size:16px; color:#555; line-height:1.7; margin-bottom:20px;">
                                The longer you wait, the more benefits you may be missing.
                            </p>
                            
                            <p style="font-size:16px; color:#555; line-height:1.7; margin-bottom:25px;">
                                Take a moment today to re-activate your membership and return to enjoying the advantages you deserve.
                            </p>

                            <!-- CTA Section -->
                            <div style="text-align:center; margin:35px 0;">
                                <a href="https://treasure.motiwalajewels.in/?login=true" 
                                   style="background:linear-gradient(135deg,#b8860b,#d4a017); color:#fff; text-decoration:none; padding:16px 40px; border-radius:35px; font-weight:bold; font-size:17px; display:inline-block; box-shadow:0 4px 15px rgba(184,134,11,0.3);">
                                    Re-enroll Today
                                </a>
                            </div>

                            {{-- OLD CTA TEXT - COMMENTED OUT
                            <p style="font-size:15px; color:#666; line-height:1.7; margin-bottom:12px;">
                                <strong>Ready to start?</strong> Log in to your account and browse our range of plans. Whether you're looking for gold savings or profit-based plans, we have the perfect option for you.
                            </p>

                            <p style="font-size:15px; color:#666; line-height:1.7;">
                                If you have any questions or need assistance choosing the right plan, our customer support team is always ready to help. We're here to make your savings journey smooth and rewarding.
                            </p>
                            --}}

                            <p style="color:#888; font-size:14px; line-height:1.7; text-align:center; margin-top:40px; padding-top:30px; border-top:1px solid #eee;">
                                Thank you for being part of the Motiwala family.<br>
                                <strong style="color:#b8860b;">— The Motiwala Jewels Team</strong>
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" style="background:#f9f9f9; padding:25px; font-size:13px; color:#999;">
                            © {{ date('Y') }} Motiwala Jewels. All rights reserved.<br>
                            <a href="https://treasure.motiwalajewels.in" style="color:#b8860b; text-decoration:none; margin:0 8px;">Visit Website</a> | 
                            <a href="https://treasure.motiwalajewels.in/?login=true" style="color:#b8860b; text-decoration:none; margin:0 8px;">Login</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
