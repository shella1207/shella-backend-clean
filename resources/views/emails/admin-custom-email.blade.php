<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject }}</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        .email-subject {
            font-size: 20px;
            font-weight: bold;
            color: #333333;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0e0e0;
            direction: rtl;
            text-align: right;
        }
        .email-content {
            font-size: 16px;
            color: #555555;
            line-height: 1.8;
            white-space: pre-wrap;
            direction: rtl;
            text-align: right;
        }
        .email-footer {
            background-color: #f8f9fa;
            padding: 20px;
            text-align: center;
            color: #777777;
            font-size: 12px;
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
        
        <div class="email-body" style="direction: rtl; text-align: right;">
            <div class="email-subject" style="direction: rtl; text-align: right;">{{ $subject }}</div>
            <div class="email-content" style="direction: rtl; text-align: right;">{!! nl2br(e($body)) !!}</div>
        </div>
        
        <div class="email-footer">
            <p>© {{ date('Y') }} بوابة التسهيل للخدمات اللوجيستية - جميع الحقوق محفوظة</p>
            <p>Portal Logistics Platform - All Rights Reserved</p>
        </div>
    </div>
</body>
</html>
