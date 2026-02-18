<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Happy Birthday - Motiwala Jewels</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f4f4; font-family:'Helvetica Neue', Arial, sans-serif;">
    <table width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f4f4f4; padding:40px 0;">
        <tr>
            <td align="center">
                <table width="900" cellpadding="0" cellspacing="0" border="0" style="width:900px; max-width:100%; background:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 4px 20px rgba(0,0,0,0.08);">
                    <!-- Header with Birthday/Anniversary Theme -->
                    <tr>
                        <td align="center" style="background:linear-gradient(135deg,#ff6b6b,#ffa500,#ffd700); padding:40px 30px; position:relative;">
                            {{-- OLD HEADER - COMMENTED OUT
                            <!-- Decorative elements -->
                            <div style="position:absolute; top:10px; left:20px; font-size:40px; color:rgba(255,255,255,0.3);">🎉</div>
                            <div style="position:absolute; top:10px; right:20px; font-size:40px; color:rgba(255,255,255,0.3);">🎂</div>
                            <div style="position:absolute; bottom:10px; left:50%; transform:translateX(-50%); font-size:35px; color:rgba(255,255,255,0.3);">✨</div>
                            
                            <img src="https://motiwalajewels.in/public/assets/img/logo.png" alt="Motiwala Jewels" width="120" style="display:block; margin-bottom:15px; position:relative; z-index:1;">
                            <h1 style="color:#fff; font-size:32px; margin:0; font-weight:700; text-shadow:2px 2px 4px rgba(0,0,0,0.2); position:relative; z-index:1;">
                                🎂 Happy Birthday! 🎉
                            </h1>
                            <p style="color:rgba(255,255,255,0.95); font-size:18px; margin:12px 0 0 0; font-weight:500; position:relative; z-index:1;">
                                {{ $customerName }}
                                @if($age)
                                    <span style="font-size:16px; display:block; margin-top:5px;">Turning {{ $age }} Today!</span>
                                @endif
                            </p>
                            --}}
                            
                            {{-- NEW HEADER --}}
                            <img src="https://motiwalajewels.in/public/assets/img/logo.png" alt="Motiwala Jewels" width="120" style="display:block; margin-bottom:15px; position:relative; z-index:1;">
                            <h1 style="color:#fff; font-size:32px; margin:0; font-weight:700; text-shadow:2px 2px 4px rgba(0,0,0,0.2); position:relative; z-index:1;">
                                @if($type === 'birthday')
                                    🎂 Happy Birthday! 🎉
                                @else
                                    🎉 Happy Anniversary 🎉
                                @endif
                            </h1>
                            <p style="color:rgba(255,255,255,0.95); font-size:18px; margin:12px 0 0 0; font-weight:500; position:relative; z-index:1;">
                                {{ $customerName }}
                            </p>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:45px 35px;">
                            {{-- OLD BODY CONTENT - COMMENTED OUT
                            <h2 style="color:#b8860b; font-size:26px; margin-top:0; margin-bottom:20px; text-align:center;">
                                Wishing You a Year Filled with Prosperity & Joy! 🌟
                            </h2>
                            
                            <p style="font-size:18px; color:#444; line-height:1.8; margin-bottom:22px; text-align:center;">
                                Dear <strong>{{ $customerName }}</strong>,
                            </p>

                            <p style="font-size:17px; color:#555; line-height:1.8; margin-bottom:20px;">
                                On this special day, we at <strong style="color:#b8860b;">Motiwala Jewels</strong> want to celebrate with you! Your birthday is not just a milestone—it's a perfect opportunity to invest in your future and secure your dreams.
                            </p>

                            <p style="font-size:17px; color:#555; line-height:1.8; margin-bottom:25px;">
                                As you celebrate another year of life, why not start a new savings journey? Our flexible plans are designed to help you build wealth while you enjoy the golden moments of life.
                            </p>

                            <!-- Special Birthday Offer Card -->
                            <table cellpadding="0" cellspacing="0" border="0" style="width:100%; margin:30px 0; background:linear-gradient(135deg,#fff8e7,#fffbf0); border-radius:12px; border:3px solid #ffd700; overflow:hidden;">
                                <tr>
                                    <td style="padding:30px; text-align:center;">
                                        <div style="font-size:48px; margin-bottom:15px;">🎁</div>
                                        <h3 style="color:#b8860b; font-size:24px; margin-top:0; margin-bottom:12px;">Special Birthday Offer</h3>
                                        <p style="font-size:18px; color:#333; line-height:1.7; margin-bottom:20px;">
                                            Start a new plan today and take the first step towards a secure financial future. Our expert team is ready to help you choose the perfect plan that matches your goals.
                                        </p>
                                        <div style="background:#fff; border-radius:8px; padding:20px; margin-top:20px;">
                                            <p style="font-size:16px; color:#555; margin:8px 0;">
                                                <strong style="color:#b8860b;">✓</strong> Flexible installment options
                                            </p>
                                            <p style="font-size:16px; color:#555; margin:8px 0;">
                                                <strong style="color:#b8860b;">✓</strong> Secure gold savings plans
                                            </p>
                                            <p style="font-size:16px; color:#555; margin:8px 0;">
                                                <strong style="color:#b8860b;">✓</strong> Competitive returns
                                            </p>
                                            <p style="font-size:16px; color:#555; margin:8px 0;">
                                                <strong style="color:#b8860b;">✓</strong> Easy online management
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- CTA Section -->
                            <div style="text-align:center; margin:35px 0;">
                                <a href="https://treasure.motiwalajewels.in/?login=true" 
                                   style="background:linear-gradient(135deg,#b8860b,#d4a017); color:#fff; text-decoration:none; padding:18px 45px; border-radius:35px; font-weight:bold; font-size:18px; display:inline-block; box-shadow:0 6px 20px rgba(184,134,11,0.4); transition:all 0.3s;">
                                    🎁 Explore New Plans on Your Special Day
                                </a>
                            </div>

                            <p style="font-size:16px; color:#666; line-height:1.8; margin-bottom:15px; text-align:center;">
                                <strong>Make your birthday count!</strong> Start a new plan today and give yourself the gift of financial security.
                            </p>

                            <p style="font-size:15px; color:#666; line-height:1.8; margin-bottom:20px;">
                                Our customer support team is here to assist you in choosing the perfect plan. Whether you're looking for gold savings or profit-based plans, we have options tailored just for you.
                            </p>

                            <!-- Birthday Message -->
                            <table cellpadding="0" cellspacing="0" border="0" style="width:100%; margin:30px 0; background:#faf7f0; border-radius:10px; border-left:4px solid #b8860b;">
                                <tr>
                                    <td style="padding:25px;">
                                        <p style="font-size:16px; color:#555; line-height:1.8; margin:0; font-style:italic; text-align:center;">
                                            "Every birthday is a new beginning. Start your savings journey today and watch your wealth grow year after year."
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <p style="color:#888; font-size:15px; line-height:1.8; text-align:center; margin-top:40px; padding-top:30px; border-top:1px solid #eee;">
                                Once again, <strong style="color:#b8860b;">Happy Birthday!</strong> 🎉<br>
                                May this year bring you prosperity, happiness, and success.<br><br>
                                <strong>— The Motiwala Jewels Team</strong>
                            </p>
                            --}}
                            
                            {{-- NEW BODY CONTENT --}}
                            <h2 style="color:#b8860b; font-size:26px; margin-top:0; margin-bottom:20px; text-align:center;">
                                @if($type === 'birthday')
                                    Happy Birthday! 🎂 🎉
                                @else
                                    Happy Anniversary 🎉
                                @endif
                            </h2>
                            
                            <p style="font-size:18px; color:#444; line-height:1.8; margin-bottom:22px; text-align:center;">
                                Dear <strong>{{ $customerName }}</strong>,
                            </p>

                            <p style="font-size:17px; color:#555; line-height:1.8; margin-bottom:20px; text-align:center;">
                                @if($type === 'birthday')
                                    Happy Birthday! 🎂 🎉
                                @else
                                    Happy Anniversary 🎉
                                @endif
                            </p>

                            <p style="font-size:17px; color:#555; line-height:1.8; margin-bottom:25px;">
                                Wishing you a year filled with happiness, success, and beautiful new beginnings.
                            </p>

                            <p style="font-size:17px; color:#555; line-height:1.8; margin-bottom:25px;">
                                To make your day even more special, we're inviting you to re-enroll in our scheme and enjoy exclusive 
                                @if($type === 'birthday')
                                    birthday
                                @else
                                    anniversary
                                @endif
                                 benefits created just for valued members like you.
                            </p>

                            <p style="font-size:17px; color:#555; line-height:1.8; margin-bottom:25px;">
                                Celebrate your new year with fresh opportunities and exciting rewards.
                            </p>

                            <!-- Special Offer Card -->
                            <table cellpadding="0" cellspacing="0" border="0" style="width:100%; margin:30px 0; background:linear-gradient(135deg,#fff8e7,#fffbf0); border-radius:12px; border:3px solid #ffd700; overflow:hidden;">
                                <tr>
                                    <td style="padding:30px; text-align:center;">
                                        <div style="font-size:48px; margin-bottom:15px;">🎁</div>
                                        <h3 style="color:#b8860b; font-size:24px; margin-top:0; margin-bottom:12px;">
                                            🎁 Celebrate Your Day, Secure Your Future!
                                        </h3>
                                        <p style="font-size:18px; color:#333; line-height:1.7; margin-bottom:20px;">
                                            Reconnect today and make this 
                                            @if($type === 'birthday')
                                                birthday
                                            @else
                                                anniversary
                                            @endif
                                             truly rewarding.
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <!-- CTA Section -->
                            <div style="text-align:center; margin:35px 0;">
                                <a href="https://treasure.motiwalajewels.in/?login=true" 
                                   style="background:linear-gradient(135deg,#b8860b,#d4a017); color:#fff; text-decoration:none; padding:18px 45px; border-radius:35px; font-weight:bold; font-size:18px; display:inline-block; box-shadow:0 6px 20px rgba(184,134,11,0.4); transition:all 0.3s;">
                                    🎁 Re-enroll Today
                                </a>
                            </div>

                            <p style="color:#888; font-size:15px; line-height:1.8; text-align:center; margin-top:40px; padding-top:30px; border-top:1px solid #eee;">
                                With warmest wishes,<br><br>
                                <strong style="color:#b8860b;">From :- Motiwala Jewels Team</strong>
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
