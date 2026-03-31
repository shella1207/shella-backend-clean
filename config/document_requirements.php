<?php

return [
    'iban_doc' => [
        'required' => true,
        'file_types' => ['pdf', 'jpg', 'jpeg', 'png'],
        'max_size_mb' => 5,
        'instructions' => [
            'en' => 'Upload a clear photo or scan of your IBAN document. Make sure all information is visible and readable.',
            'ar' => 'ارفع صورة واضحة أو مسح ضوئي لمستند الآيبان. تأكد من ظهور جميع المعلومات.',
        ],
        'common_mistakes' => [
            'en' => [
                'Blurry photo',
                'Missing information',
                'Wrong document type',
                'File too large',
            ],
            'ar' => [
                'صورة غير واضحة',
                'معلومات ناقصة',
                'نوع المستند خاطئ',
                'الملف كبير جداً',
            ],
        ],
        'tips' => [
            'en' => [
                'Make sure all text is readable',
                'Include full document in photo',
                'Check file size before uploading',
            ],
            'ar' => [
                'تأكد من أن جميع النصوص قابلة للقراءة',
                'قم بتضمين المستند الكامل في الصورة',
                'تحقق من حجم الملف قبل الرفع',
            ],
        ],
    ],
    
    'national_address_doc' => [
        'required' => true,
        'file_types' => ['pdf', 'jpg', 'jpeg', 'png'],
        'max_size_mb' => 5,
        'instructions' => [
            'en' => 'Upload a clear photo or scan of your National Address document. Ensure all details are visible.',
            'ar' => 'ارفع صورة واضحة أو مسح ضوئي لمستند العنوان الوطني. تأكد من ظهور جميع التفاصيل.',
        ],
        'common_mistakes' => [
            'en' => [
                'Blurry photo',
                'Missing information',
                'Expired document',
                'Wrong document type',
            ],
            'ar' => [
                'صورة غير واضحة',
                'معلومات ناقصة',
                'مستند منتهي الصلاحية',
                'نوع المستند خاطئ',
            ],
        ],
        'tips' => [
            'en' => [
                'Ensure document is not expired',
                'All text should be clear and readable',
                'Include full document in photo',
            ],
            'ar' => [
                'تأكد من أن المستند غير منتهي الصلاحية',
                'يجب أن تكون جميع النصوص واضحة وقابلة للقراءة',
                'قم بتضمين المستند الكامل في الصورة',
            ],
        ],
    ],
    
    'receipt' => [
        'required' => true,
        'file_types' => ['pdf', 'jpg', 'jpeg', 'png'],
        'max_size_mb' => 5,
        'instructions' => [
            'en' => 'Upload a clear photo of your bank transfer receipt. Make sure the amount, contract number, and transfer date are visible.',
            'ar' => 'ارفع صورة واضحة لإيصال التحويل البنكي. تأكد من ظهور المبلغ ورقم العقد وتاريخ التحويل.',
        ],
        'common_mistakes' => [
            'en' => [
                'Blurry or unclear photo',
                'Missing contract number',
                'Wrong amount shown',
                'Missing transfer date',
            ],
            'ar' => [
                'صورة غير واضحة',
                'رقم العقد مفقود',
                'المبلغ خاطئ',
                'تاريخ التحويل مفقود',
            ],
        ],
        'tips' => [
            'en' => [
                'Take photo in good lighting',
                'Ensure all text is readable',
                'Check amount matches contract',
                'Verify contract number is visible',
            ],
            'ar' => [
                'التقط الصورة في إضاءة جيدة',
                'تأكد من أن جميع النصوص قابلة للقراءة',
                'تحقق من تطابق المبلغ مع العقد',
                'تأكد من ظهور رقم العقد',
            ],
        ],
    ],
];
