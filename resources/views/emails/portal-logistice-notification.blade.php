<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $notification->title }}</title>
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
        .priority-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            color: #ffffff;
            margin-bottom: 20px;
            background-color: {{ $priorityColor }};
        }
        .notification-title {
            font-size: 22px;
            font-weight: bold;
            color: #333333;
            margin-bottom: 15px;
            line-height: 1.4;
            direction: rtl;
            text-align: right;
        }
        .notification-title-en {
            font-size: 18px;
            color: #666666;
            margin-bottom: 20px;
            font-weight: normal;
        }
        .notification-description {
            font-size: 16px;
            color: #555555;
            line-height: 1.6;
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-right: 4px solid {{ $priorityColor }};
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
        .deadline-info {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 4px;
            padding: 12px 15px;
            margin: 20px 0;
            font-size: 14px;
            color: #856404;
        }
        .deadline-info strong {
            display: block;
            margin-bottom: 5px;
        }
        .action-button {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 30px;
            background-color: {{ $priorityColor }};
            color: #ffffff;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            font-size: 16px;
            text-align: center;
        }
        .action-button:hover {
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
        .notification-details {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
            font-size: 14px;
            color: #666666;
        }
        .notification-details-item {
            margin-bottom: 8px;
        }
        .notification-details-item strong {
            color: #333333;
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
            @if($notification->priority)
            <span class="priority-badge">
                @if($notification->priority === 'urgent')
                    عاجل | Urgent
                @elseif($notification->priority === 'normal')
                    عادي | Normal
                @else
                    منخفض | Low
                @endif
            </span>
            @endif
            
            @if(isset($useTemplate) && $useTemplate && isset($emailSubject))
                <h2 class="notification-title" style="direction: rtl; text-align: right;">{{ $emailSubject }}</h2>
                @if($emailSubjectEn)
                <p class="notification-title-en">{{ $emailSubjectEn }}</p>
                @endif
                
                <div class="notification-description" style="direction: rtl; text-align: right;">
                    {!! nl2br(e($emailBody)) !!}
                    @if($emailBodyEn)
                    <div class="notification-description-en" style="direction: ltr; text-align: left;">
                        {!! nl2br(e($emailBodyEn)) !!}
                    </div>
                    @endif
                </div>
            @else
                <h2 class="notification-title" style="direction: rtl; text-align: right;">{{ $notification->title }}</h2>
                
                @if($notification->title_en)
                <p class="notification-title-en">{{ $notification->title_en }}</p>
                @endif
                
                <div class="notification-description" style="direction: rtl; text-align: right;">
                    {{ $notification->description }}
                    @if($notification->description_en)
                    <div class="notification-description-en" style="direction: ltr; text-align: left;">
                        {{ $notification->description_en }}
                    </div>
                    @endif
                </div>
            @endif
            
            @if($deadlineText)
            <div class="deadline-info">
                <strong>⏰ الموعد النهائي / Deadline:</strong>
                {{ $deadlineText }}
                @if($deadlineHours !== null && $deadlineHours >= 0)
                <br>
                <small>({{ $notification->deadline->format('Y-m-d H:i') }})</small>
                @endif
            </div>
            @endif
            
            @if(isset($includeActionButton) && $includeActionButton && $actionUrl)
            <div style="text-align: center;">
                <a href="{{ $actionUrl }}" class="action-button">
                    {{ $actionButtonText ?? 'عرض التفاصيل / View Details' }}
                    @if(isset($actionButtonTextEn) && $actionButtonTextEn)
                        | {{ $actionButtonTextEn }}
                    @endif
                </a>
            </div>
            @elseif($notification->action_url)
            <div style="text-align: center;">
                <a href="{{ $actionUrl }}" class="action-button">
                    عرض التفاصيل / View Details
                </a>
            </div>
            @endif
            
            <div class="notification-details">
                <div class="notification-details-item">
                    <strong>نوع الإشعار / Type:</strong> 
                    {{ $notification->type }}
                </div>
                <div class="notification-details-item">
                    <strong>الحالة / Status:</strong> 
                    @if($notification->status === 'pending')
                        معلق | Pending
                    @elseif($notification->status === 'completed')
                        مكتمل | Completed
                    @else
                        مرفوض | Dismissed
                    @endif
                </div>
                @if($notification->related_contract_id)
                <div class="notification-details-item">
                    <strong>رقم العقد / Contract ID:</strong> 
                    #{{ $notification->related_contract_id }}
                </div>
                @endif
                <div class="notification-details-item">
                    <strong>التاريخ / Date:</strong> 
                    {{ $notification->created_at->format('Y-m-d H:i') }}
                </div>
            </div>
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
