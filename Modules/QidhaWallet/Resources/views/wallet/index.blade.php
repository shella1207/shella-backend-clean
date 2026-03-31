@extends('layouts.admin.app')

@section('title', 'طلبات محفظة قيدها')

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    <div class="content container-fluid">
        <div class="page-header">
            <h1 class="page-header-title"><i class="tio-wallet"></i> طلبات محفظة قيدها</h1>
            <div class="page-header-actions">
                <a href="{{ route('admin.users.qidha-wallet.create') }}" class="btn btn--primary">
                    <i class="tio-add"></i> إضافة محفظة قيدها
                </a>
        </div>

        <div class="card">
            <div class="card-header py-2">
                <h5 class="card-title">قائمة الطلبات <span class="badge badge-soft-dark ml-2"
                        id="itemCount">{{ $wallets->total() }}</span></h5>
                <form action="javascript:" id="search-form" class="search-form">
                    @csrf
                    <div class="input-group input--group">
                        <input id="datatableSearch_" type="search" name="search" class="form-control"
                            placeholder="ابحث باسم العميل..." value="{{ request('search') }}" required>
                        <button type="submit" class="btn btn--secondary"><i class="tio-search"></i></button>
                    </div>
                </form>
            </div>

            <div class="table-responsive datatable-custom">
                <table class="table table-borderless table-thead-bordered table-nowrap card-table">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>معلومات العميل</th>
                            <th>تاريخ الطلب</th>
                            <th>الحد الائتماني</th>
                            <th>النسبة المئوية للاستخدام(كل فاتورة)</th>
                            <th>النسبة المئوية للاستخدام(شهري)</th>
                            <th>الرصيد المتاح</th>
                            <th>الرصيد المستخدم</th>
                            <th>اقل نسبة استحقاق</th>
                            <th>رصيد كوبون الخصم</th>
                            {{-- <th>فتح يدوي حتى</th>
                            <th>فتح يدوي؟</th> --}}
                            <th>الحالة</th>
                            <th>الإجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($wallets as $key => $wallet)
                            <tr>
                                <td>{{ $key + $wallets->firstItem() }}</td>
                                <td>
                                    <a class="text-body" href="{{ route('admin.customer.view', [$wallet->user->id]) }}">
                                        <strong>{{ $wallet->user->full_name }}</strong>
                                    </a>
                                    <a href="tel:{{ $wallet->user->phone }}">
                                        <div>{{ $wallet->user->phone }}</div>
                                    </a>
                                </td>
                                <td>
                                    <div>
                                        <div>{{ \App\CentralLogics\Helpers::date_format($wallet->created_at) }}</div>
                                        <div class="d-block text-uppercase">{{ \App\CentralLogics\Helpers::time_format($wallet->created_at) }}</div>
                                    </div>
                                </td>
                                <td>{!! \App\CentralLogics\Helpers::format_currency($wallet->credit_limit , true) !!}</td>
                                <td>{{ $wallet->usage_percentage_limit}}%</td>
                                <td>{{ $wallet->usage_percentage_limit_by_monthly}}%</td>
                                <td>{!! \App\CentralLogics\Helpers::format_currency($wallet->available_balance , true) !!}</td>

                                <td>{!! \App\CentralLogics\Helpers::format_currency($wallet->used_balance , true) !!}</td>
                                <td>{{ $wallet->minimum_due}}%</td>
                                <td>{!! \App\CentralLogics\Helpers::format_currency($wallet->coupon_discount_amount , true) !!}</td>


                                 
                                 {{-- <td>{{ $wallet->manual_unlock_expiry_date ?? 'لا يوجد' }}</td>
                                <td>
                                    @if($wallet->manually_unlocked)
                                        <span class="badge badge-soft-success">نعم</span>
                                    @else
                                        <span class="badge badge-soft-secondary">لا</span>
                                    @endif
                                </td>  --}}
                                <td>
                                    @if ($wallet->status === 'Pending')
                                    <span class="badge badge-soft-warning">قيد المراجعة</span>
                                @elseif($wallet->status === 'Active')
                                    <span class="badge badge-soft-success">مفعّلة</span>
                                @elseif($wallet->status === 'Rejected')
                                    <span class="badge badge-soft-danger">مرفوضة</span>
                                @elseif($wallet->status === 'Locked')
                                    <span class="badge badge-soft-dark">مقفلة</span>
                                @endif


                                </td>

                                <td>
                                    <div class="btn--container justify-content-center">
                                        <a class="ml-2 btn btn-sm btn--warning btn-outline-warning action-btn"
                                            href="{{route('admin.users.qidha-wallet.show', $wallet)}}">
                                            <i class="tio-invisible"></i>
                                        </a>



                                        @if ($wallet->status === 'Pending')
                                            <a class="ml-2 btn btn-sm btn--primary btn-outline-primary action-btn"
                                                onclick="showApproveModal({{ $wallet->id }})">
                                                <i class="tio-checkmark-circle"></i>
                                            </a>
                                            <a class="ml-2 btn btn-sm btn--danger btn-outline-danger action-btn request_alert"
                                                data-url="{{ route('admin.users.qidha-wallet.reject', $wallet->id) }}"
                                                data-message="هل تريد رفض هذا الطلب؟">
                                                <i class="tio-clear"></i>
                                            </a>
                                        @elseif ($wallet->status === 'Active')
                                            <a class="ml-2 btn btn-sm  btn-outline-dark action-btn request_alert"
                                                data-url="{{ route('admin.users.qidha-wallet.lock', $wallet->id) }}"
                                                data-message="هل تريد قفل هذه المحفظة؟">
                                                <i class="tio-lock"></i>
                                            </a>
                                            <a class="ml-2 btn btn-sm  btn-outline-info action-btn"
                                            onclick="showEditModal({{ $wallet->id }},
                                                {{ $wallet->credit_limit }},
                                                {{ $wallet->usage_percentage_limit }},
                                                {{ $wallet->usage_percentage_limit_by_monthly }},
                                                {{ $wallet->minimum_due }})">
                                            <i class="tio-edit"></i>
                                            </a>

                                        @elseif ($wallet->status === 'Locked')
                                            <a class="ml-2 btn btn-sm  btn-outline-success action-btn request_alert"
                                                data-url="{{ route('admin.users.qidha-wallet.reactivate', $wallet->id) }}"
                                                data-message="هل تريد إعادة تفعيل هذه المحفظة؟">
                                                <i class="tio-play-circle"></i>
                                            </a>
                                        @endif


                                    </div>
                                </td>

                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($wallets->total())
                <hr>
                <div class="page-area">{!! $wallets->withQueryString()->links() !!}</div>
            @else
                <div class="empty--data text-center">
                    <img src="{{ asset('/public/assets/admin/svg/illustrations/sorry.svg') }}" alt="">
                    <h5>لا توجد بيانات</h5>
                </div>
            @endif
        </div>
    </div>

    <!-- Modal قبول الطلب -->
    <div class="modal fade" id="approveModal" tabindex="-1" aria-labelledby="approveModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form id="approve-form" action="{{ route('admin.users.qidha-wallet.approve') }}" method="POST">
                @csrf
                <input type="hidden" name="wallet_id" id="wallet_id_input">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">قبول الطلب</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <label for="credit_limit">الرصيد :</label>
                        <input type="number" name="credit_limit" id="credit_limit" class="form-control" min="0" step="0.01" required>

                        <label for="usage_percentage_limit" class="mt-2">نسبة الاستخدام المسموح بها  لكل فاتورة(%) :</label>
                        <input type="number" name="usage_percentage_limit" id="usage_percentage_limit" class="form-control" min="1" max="100" value="20" required>

                        <label for="usage_percentage_limit_by_monthly" class="mt-2">نسبة الاستخدام المسموح بها  ضمن الشهر (%) :</label>
                        <input type="number" name="usage_percentage_limit_by_monthly" id="usage_percentage_limit_by_monthly" class="form-control" min="1" max="100" value="75" required>

                         {{-- <label for="auto_lock_day" class="mt-2">يوم القفل التلقائي :</label>
                        <input type="number" name="auto_lock_day" id="auto_lock_day" class="form-control" min="1" max="30" value="30" required> --}}

                        <label for="minimum_due" class="mt-2">اقل نسبة استحقاق :</label>
                        <input type="number" name="minimum_due" id="minimum_due" class="form-control" min="1" max="100" required>
                        {{-- <label for="manual_unlock_expiry_date" class="mt-2">فتح يدوي حتى (اختياري):</label>
                        <input type="date" name="manual_unlock_expiry_date" id="manual_unlock_expiry_date" class="form-control"> --}}
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn--primary">تأكيد القبول</button>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <!-- Modal تعديل الطلب -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form id="edit-form" action="{{ route('admin.users.qidha-wallet.update') }}" method="POST">
            @csrf
            <input type="hidden" name="wallet_id" id="edit_wallet_id">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تعديل المحفظة</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <label for="edit_credit_limit">الرصيد :</label>
                    <input type="number" name="credit_limit" id="edit_credit_limit" class="form-control" min="0" step="0.01" required>

                    <label for="edit_usage_percentage_limit" class="mt-2">نسبة الاستخدام المسموح بها (%) :</label>
                    <input type="number" name="usage_percentage_limit" id="edit_usage_percentage_limit" class="form-control" min="1" max="100" required>

                    <label for="usage_percentage_limit_by_monthly" class="mt-2">نسبة الاستخدام المسموح بها  ضمن الشهر (%) :</label>
                    <input type="number" name="usage_percentage_limit_by_monthly" id="edit_usage_percentage_limit_by_monthly" class="form-control" min="1" max="100"  required>

                    {{-- <label for="edit_auto_lock_day" class="mt-2">يوم القفل التلقائي :</label>
                    <input type="number" name="auto_lock_day" id="edit_auto_lock_day" class="form-control" min="1" max="30" required> --}}

                    <label for="edit_minimum_due" class="mt-2">اقل نسبة استحقاق :</label>
                    <input type="number" name="minimum_due" id="edit_minimum_due" class="form-control" min="1" max="100" required>

                    {{-- <label for="edit_manual_unlock_expiry_date" class="mt-2">فتح يدوي حتى (اختياري):</label>
                    <input type="date" name="manual_unlock_expiry_date" id="edit_manual_unlock_expiry_date" class="form-control"> --}}
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn--primary">حفظ التعديلات</button>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                </div>
            </div>
        </form>
    </div>
</div>

@endsection

@push('script_2')
    @php
        $successMessage = session('success');
        $errorMessage = session('error');
    @endphp

    @if ($successMessage)
        <script>
            Swal.fire({
                icon: 'success',
                title: 'تم بنجاح',
                text: '{{ $successMessage }}',
            });
        </script>
    @endif

    @if ($errorMessage)
        <script>
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: '{{ $errorMessage }}',
            });
        </script>
    @endif

    <script>
        $('.request_alert').on('click', function() {
            let url = $(this).data('url');
            let message = $(this).data('message');
            Swal.fire({
                title: 'هل أنت متأكد؟',
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'نعم',
                cancelButtonText: 'لا',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = url;
                }
            });
        });

        $('#search-form').on('submit', function() {
            let formData = new FormData(this);
            let url = new URL(window.location.href);
            url.searchParams.set('search', formData.get('search'));
            window.location.href = url.toString();
        });

        function showApproveModal(walletId) {
            $('#wallet_id_input').val(walletId);
            $('#approveModal').modal('show');
        }
    </script>
    <script>
        function showEditModal(walletId, creditLimit, usagePercentage, usagePercentageMonthly, minimum_due) {
            $('#edit_wallet_id').val(walletId);
            $('#edit_credit_limit').val(creditLimit);
            $('#edit_usage_percentage_limit').val(usagePercentage);
            $('#edit_usage_percentage_limit_by_monthly').val(usagePercentageMonthly);
            $('#edit_minimum_due').val(minimum_due);
            $('#editModal').modal('show');

    }

    </script>
@endpush
