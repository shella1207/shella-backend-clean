<?php

return [
    'upload_receipt' => [
        'context_summary' => [
            'en' => 'Your selling contract #{contract_number} was approved on {approved_date}. Upload your bank transfer receipt within 48 hours to proceed with creating your rental contract.',
            'ar' => 'تم اعتماد عقد البيع رقم {contract_number} في {approved_date}. ارفع إيصال التحويل البنكي خلال 48 ساعة للمتابعة في إنشاء عقد الإيجار.',
        ],
        'help' => [
            'en' => [
                'text' => 'Take a clear photo of your bank transfer receipt showing: amount ({amount} SAR), contract number ({contract_number}), and transfer date.',
                'common_mistakes' => [
                    'Blurry or unclear photo',
                    'Missing contract number',
                    'Wrong amount shown',
                ],
                'tips' => [
                    'Make sure all text is readable',
                    'Include full receipt in photo',
                    'Check amount matches contract',
                ],
            ],
            'ar' => [
                'text' => 'التقط صورة واضحة لإيصال التحويل البنكي تظهر: المبلغ ({amount} ريال)، رقم العقد ({contract_number})، وتاريخ التحويل.',
                'common_mistakes' => [
                    'صورة غير واضحة',
                    'رقم العقد مفقود',
                    'المبلغ خاطئ',
                ],
                'tips' => [
                    'تأكد من أن جميع النصوص قابلة للقراءة',
                    'قم بتضمين الإيصال الكامل في الصورة',
                    'تحقق من تطابق المبلغ مع العقد',
                ],
            ],
        ],
        'estimated_time_minutes' => 2,
        'icon' => 'fa-receipt',
        'color_scheme' => 'urgent',
    ],
    
    'upload_doc' => [
        'context_summary' => [
            'en' => 'Your profile is missing required documents. Upload {doc_type} to complete your profile and access all features.',
            'ar' => 'ملفك الشخصي ينقصه مستندات مطلوبة. ارفع {doc_type} لإكمال ملفك الشخصي والوصول إلى جميع الميزات.',
        ],
        'help' => [
            'en' => [
                'text' => 'Upload a clear photo or scan of your {doc_type}. Make sure all information is visible and readable.',
                'common_mistakes' => [
                    'Blurry photo',
                    'Missing information',
                    'Wrong document type',
                ],
            ],
            'ar' => [
                'text' => 'ارفع صورة واضحة أو مسح ضوئي لـ {doc_type}. تأكد من ظهور جميع المعلومات.',
                'common_mistakes' => [
                    'صورة غير واضحة',
                    'معلومات ناقصة',
                    'نوع المستند خاطئ',
                ],
            ],
        ],
        'estimated_time_minutes' => 3,
        'icon' => 'fa-file-upload',
        'color_scheme' => 'normal',
    ],
    
    'create_rental' => [
        'context_summary' => [
            'en' => 'You have an approved selling contract #{contract_number} without a linked rental contract. Create a rental contract to start receiving monthly payments.',
            'ar' => 'لديك عقد بيع معتمد رقم {contract_number} بدون عقد إيجار مرتبط. أنشئ عقد إيجار لبدء استلام الدفعات الشهرية.',
        ],
        'help' => [
            'en' => [
                'text' => 'Create a rental contract linked to your selling contract. This will generate your monthly payment schedule.',
            ],
            'ar' => [
                'text' => 'أنشئ عقد إيجار مرتبط بعقد البيع الخاص بك. سيتم إنشاء جدول الدفعات الشهرية.',
            ],
        ],
        'estimated_time_minutes' => 5,
        'icon' => 'fa-file-contract',
        'color_scheme' => 'normal',
    ],
    
    'payment_overdue' => [
        'context_summary' => [
            'en' => 'Payment #{payment_month} for contract #{contract_number} is overdue. Amount: {amount} SAR.',
            'ar' => 'الدفعة رقم {payment_month} للعقد رقم {contract_number} متأخرة. المبلغ: {amount} ريال.',
        ],
        'help' => [
            'en' => [
                'text' => 'This payment is past its due date. Contact support if you have not received it.',
            ],
            'ar' => [
                'text' => 'هذه الدفعة تجاوزت تاريخ الاستحقاق. اتصل بالدعم إذا لم تستلمها.',
            ],
        ],
        'estimated_time_minutes' => 1,
        'icon' => 'fa-exclamation-triangle',
        'color_scheme' => 'urgent',
    ],
    
    'document_rejected' => [
        'context_summary' => [
            'en' => 'Your {doc_type} was rejected. Reason: {rejection_reason}. Please re-upload with corrections.',
            'ar' => 'تم رفض {doc_type}. السبب: {rejection_reason}. يرجى إعادة الرفع مع التصحيحات.',
        ],
        'help' => [
            'en' => [
                'text' => 'Review the rejection reason and upload a corrected document. Make sure to address all issues mentioned.',
            ],
            'ar' => [
                'text' => 'راجع سبب الرفض وارفع مستنداً مصححاً. تأكد من معالجة جميع المشاكل المذكورة.',
            ],
        ],
        'estimated_time_minutes' => 5,
        'icon' => 'fa-times-circle',
        'color_scheme' => 'warning',
    ],
    
    'complete_profile' => [
        'context_summary' => [
            'en' => 'Your profile is missing some required information. Complete it to create contracts and access all features.',
            'ar' => 'ملفك الشخصي ينقصه بعض المعلومات المطلوبة. أكملها لإنشاء العقود والوصول إلى جميع الميزات.',
        ],
        'help' => [
            'en' => [
                'text' => 'Update your profile with missing information. This is required for contract processing.',
            ],
            'ar' => [
                'text' => 'قم بتحديث ملفك الشخصي بالمعلومات الناقصة. هذا مطلوب لمعالجة العقود.',
            ],
        ],
        'estimated_time_minutes' => 3,
        'icon' => 'fa-user-edit',
        'color_scheme' => 'normal',
    ],
    
    'contract_pending' => [
        'context_summary' => [
            'en' => 'Your contract #{contract_number} is pending admin approval. You will be notified when it is reviewed.',
            'ar' => 'عقدك رقم {contract_number} قيد انتظار موافقة الإدارة. سيتم إشعارك عند المراجعة.',
        ],
        'help' => [
            'en' => [
                'text' => 'Your contract is being reviewed. This typically takes 24-48 hours.',
            ],
            'ar' => [
                'text' => 'عقدك قيد المراجعة. عادة ما يستغرق هذا 24-48 ساعة.',
            ],
        ],
        'estimated_time_minutes' => null,
        'icon' => 'fa-clock',
        'color_scheme' => 'normal',
    ],
    
    'contract_approved' => [
        'context_summary' => [
            'en' => 'Your contract #{contract_number} has been approved! You can now proceed with the next steps.',
            'ar' => 'تم اعتماد عقدك رقم {contract_number}! يمكنك الآن المتابعة مع الخطوات التالية.',
        ],
        'help' => [
            'en' => [
                'text' => 'Your contract is approved. Follow the next steps to complete the process.',
            ],
            'ar' => [
                'text' => 'تم اعتماد عقدك. اتبع الخطوات التالية لإكمال العملية.',
            ],
        ],
        'estimated_time_minutes' => null,
        'icon' => 'fa-check-circle',
        'color_scheme' => 'success',
    ],
    
    'contract_denied' => [
        'context_summary' => [
            'en' => 'Your contract #{contract_number} was denied. Please review the reason and contact support if needed.',
            'ar' => 'تم رفض عقدك رقم {contract_number}. يرجى مراجعة السبب والاتصال بالدعم إذا لزم الأمر.',
        ],
        'help' => [
            'en' => [
                'text' => 'Your contract was denied. Review the reason and contact support for assistance.',
            ],
            'ar' => [
                'text' => 'تم رفض عقدك. راجع السبب واتصل بالدعم للحصول على المساعدة.',
            ],
        ],
        'estimated_time_minutes' => null,
        'icon' => 'fa-times-circle',
        'color_scheme' => 'warning',
    ],
    
    'payment_received' => [
        'context_summary' => [
            'en' => 'Payment #{payment_month} for contract #{contract_number} has been received. Amount: {amount} SAR.',
            'ar' => 'تم استلام الدفعة رقم {payment_month} للعقد رقم {contract_number}. المبلغ: {amount} ريال.',
        ],
        'help' => [
            'en' => [
                'text' => 'Your payment has been successfully received and processed.',
            ],
            'ar' => [
                'text' => 'تم استلام دفعتك ومعالجتها بنجاح.',
            ],
        ],
        'estimated_time_minutes' => null,
        'icon' => 'fa-check-circle',
        'color_scheme' => 'success',
    ],
];
