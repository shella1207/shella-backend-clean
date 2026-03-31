<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بيانات تسجيل الدخول | Login Credentials</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
            direction: rtl;
        }
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .email-header {
            background: linear-gradient(135deg, {{ $headerColor ?? '#667eea' }} 0%, #764ba2 100%);
            color: #ffffff;
            padding: 30px 20px;
            text-align: center;
        }
        .email-header h1 {
            font-size: 24px;
            margin-bottom: 10px;
        }
        .email-body {
            padding: 30px 20px;
            direction: rtl;
            text-align: right;
        }
        .welcome-title {
            font-size: 22px;
            font-weight: bold;
            color: #333333;
            margin-bottom: 15px;
            line-height: 1.4;
            direction: rtl;
            text-align: right;
        }
        .welcome-title-en {
            font-size: 18px;
            color: #666666;
            margin-bottom: 20px;
            font-weight: normal;
        }
        .credentials-box {
            background-color: #f8f9fa;
            border: 2px solid #667eea;
            border-radius: 8px;
            padding: 20px;
            margin: 25px 0;
        }
        .credentials-item {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e0e0e0;
        }
        .credentials-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        .credentials-label {
            font-size: 14px;
            color: #666666;
            margin-bottom: 5px;
            display: block;
        }
        .credentials-label-en {
            font-size: 12px;
            color: #999999;
            margin-bottom: 8px;
        }
        .credentials-value {
            font-size: 18px;
            font-weight: bold;
            color: #333333;
            font-family: 'Courier New', monospace;
            background-color: #ffffff;
            padding: 10px 15px;
            border-radius: 4px;
            border: 1px solid #ddd;
            word-break: break-all;
        }
        .info-box {
            background-color: #e7f3ff;
            border-right: 4px solid #0d6efd;
            border-radius: 4px;
            padding: 15px;
            margin: 20px 0;
            font-size: 14px;
            color: #004085;
            line-height: 1.6;
        }
        .info-box-en {
            font-size: 12px;
            color: #0056b3;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid #b3d7ff;
        }
        .login-button {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 30px;
            background-color: #667eea;
            color: #ffffff;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            font-size: 16px;
            text-align: center;
        }
        .login-button:hover {
            opacity: 0.9;
        }
        .email-footer {
            background-color: #f8f9fa;
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: #666666;
            border-top: 1px solid #e0e0e0;
        }
        .email-footer a {
            color: #667eea;
            text-decoration: none;
        }
        .security-warning {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 4px;
            padding: 12px 15px;
            margin: 20px 0;
            font-size: 13px;
            color: #856404;
        }
        .security-warning-en {
            font-size: 12px;
            color: #856404;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid #ffc107;
        }
        .notification-description {
            font-size: 16px;
            color: #555555;
            line-height: 1.6;
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-right: 4px solid {{ $headerColor ?? '#667eea' }};
            border-radius: 4px;
            direction: rtl;
            text-align: right;
        }
        .notification-description-en {
            font-size: 14px;
            color: #777777;
            line-height: 1.5;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #e0e0e0;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="email-header">
            <h1>بوابة التسهيل للخدمات اللوجيستية</h1>
            <p style="margin-top: 5px; font-size: 14px;">Portal Logistics Platform</p>
        </div>
        
        <div class="email-body">
            @if(isset($useTemplate) && $useTemplate && isset($emailSubject))
                <h2 class="welcome-title" style="direction: rtl; text-align: right;">{{ $emailSubject }}</h2>
                @if($emailSubjectEn)
                <p class="welcome-title-en">{{ $emailSubjectEn }}</p>
                @endif
                
                <div class="notification-description" style="direction: rtl; text-align: right;">
                    {!! nl2br(e($emailBody)) !!}
                    @if($emailBodyEn)
                    <div class="notification-description-en" style="direction: ltr; text-align: left;">
                        {!! nl2br(e($emailBodyEn)) !!}
                    </div>
                    @endif
                </div>
                
                @if(isset($template) && $template->include_action_button)
                <div style="text-align: center; margin-top: 25px;">
                    <a href="{{ $loginUrl ?? 'https://portallogisticejoin-as-investor.com/login' }}" class="login-button">
                        {{ $template->action_button_text ?? 'تسجيل الدخول' }}
                        @if($template->action_button_text_en)
                            | {{ $template->action_button_text_en }}
                        @endif
                    </a>
                </div>
                @endif
            @else
                <h2 class="welcome-title">مرحباً {{ $user->full_name ?? 'عزيزي المستخدم' }}</h2>
                <p class="welcome-title-en">Welcome {{ $user->full_name ?? 'Dear User' }}</p>
                
                <div class="info-box">
                    <strong>تم إنشاء حسابك بنجاح في بوابة التسهيل للخدمات اللوجيستية</strong>
                    <div class="info-box-en">
                        <strong>Your account has been successfully created on the Portal Logistics Platform</strong>
                    </div>
                </div>
                
                <div class="credentials-box">
                    <div class="credentials-item">
                        <span class="credentials-label">اسم المستخدم / Login Identifier:</span>
                        <span class="credentials-label-en">يمكنك استخدام البريد الإلكتروني أو رقم الهاتف أو رقم الهوية الوطنية</span>
                        <div class="credentials-value">{{ $loginIdentifier }}</div>
                        <div class="credentials-label-en" style="margin-top: 5px;">You can use email, phone number, or national ID</div>
                    </div>
                    
                    <div class="credentials-item">
                        <span class="credentials-label">كلمة المرور / Password:</span>
                        <div class="credentials-value">{{ $password }}</div>
                    </div>
                </div>
                
                <div class="security-warning">
                    <strong>⚠️ تنبيه أمني / Security Warning:</strong><br>
                    يرجى تغيير كلمة المرور بعد تسجيل الدخول الأول للمحافظة على أمان حسابك
                    <div class="security-warning-en">
                        Please change your password after first login to maintain account security
                    </div>
                </div>
                
                <div style="text-align: center;">
                    <a href="https://portallogisticejoin-as-investor.com/login" class="login-button">
                        تسجيل الدخول / Login
                    </a>
                </div>
                
                <div class="info-box" style="margin-top: 30px;">
                    <strong>معلومات إضافية / Additional Information:</strong><br>
                    @if($user->email)
                        <strong>البريد الإلكتروني / Email:</strong> {{ $user->email }}<br>
                    @endif
                    @if($user->phone)
                        <strong>رقم الهاتف / Phone:</strong> {{ $user->phone }}<br>
                    @endif
                    @if($user->national_id)
                        <strong>رقم الهوية الوطنية / National ID:</strong> {{ $user->national_id }}<br>
                    @endif
                </div>
            @endif
        </div>
        
        <div class="email-footer">
            <p>هذا بريد إلكتروني تلقائي من بوابة التسهيل للخدمات اللوجيستية</p>
            <p style="margin-top: 5px;">This is an automated email from Portal Logistics Platform</p>
            <p style="margin-top: 10px;">
                <a href="{{ config('app.url') }}">{{ config('app.url') }}</a>
            </p>
        </div>
    </div>
</body>
</html>
