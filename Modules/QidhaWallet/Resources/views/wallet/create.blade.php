@extends('layouts.admin.app')
@section('title', translate('messages.add_customer_to_qidha'))
@section('content')
<div class="content container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-header-title">
            <span class="page-header-icon">
                <img src="{{ asset('/public/assets/admin/img/money.png') }}" class="w--26" alt="">
            </span>
            {{ translate('messages.add_customer_to_qidha') }}
        </h1>
    </div>

    <!-- Card -->
    <div class="card">
        <div class="card-body">
            <form id="add_customer_to_qidha" enctype="multipart/form-data" method="POST" action="{{ route('admin.users.qidha-wallet.initiate') }}">
                @csrf

                <!-- Personal + Income Info -->
                <div class="row">
                    <div class="col-12 mb-3">
                        <h4 class="text-primary">{{ translate('messages.personal_information') }}</h4>
                        <hr>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="input-label" for="user_id">{{ translate('messages.related_customer') }}</label>
                        <select class="form-control select2" name="user_id" id="user_id" required>
                            <option value="">{{ translate('messages.related_customer') }}</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" {{ old('user_id') == $user->id ? 'selected' : '' }}>
                                    {{ $user->f_name .' '. $user->l_name ."/". $user->phone }}
                                </option>
                            @endforeach
                        </select>
                        @error('user_id')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    @php
                        $fields = [
                            ['first_name', 'text'], ['father_name', 'text'], ['grandfather_name', 'text'],
                            ['last_name', 'text'], ['birth_date', 'date'], ['national_id', 'text'],
                            ['identity_card_number', 'text'], ['end_date', 'date'], ['mobile', 'text'],
                            ['city', 'text'], ['neighborhood', 'text'], ['number_of_family_members', 'number'],
                            ['name_of_employer', 'text'], ['total_salary', 'number']
                        ];
                    @endphp

                    @foreach ($fields as [$name, $type])
                        <div class="col-md-6 mb-3">
                            <label class="input-label" for="{{ $name }}">{{ translate("messages.$name") }}</label>
                            <input type="{{ $type }}" class="form-control" name="{{ $name }}" id="{{ $name }}"
                                placeholder="{{ translate('messages.enter_' . $name) }}"
                                value="{{ old($name) }}" required>
                            @error($name)
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>
                    @endforeach

                    <div class="col-md-6 mb-3">
                        <label class="input-label" for="marital_status">{{ translate('messages.marital_status') }}</label>
                        <select class="form-control" name="marital_status" id="marital_status" required>
                            <option value="single" {{ old('marital_status') == 'single' ? 'selected' : '' }}>{{ translate('messages.single') }}</option>
                            <option value="married" {{ old('marital_status') == 'married' ? 'selected' : '' }}>{{ translate('messages.married') }}</option>
                            <option value="absolute" {{ old('marital_status') == 'absolute' ? 'selected' : '' }}>{{ translate('messages.absolute') }}</option>
                        </select>
                        @error('marital_status')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="input-label" for="house_type">{{ translate('messages.house_type') }}</label>
                        <select class="form-control" name="house_type" id="house_type" required>
                            <option value="apartment" {{ old('house_type') == 'apartment' ? 'selected' : '' }}>{{ translate('messages.apartment') }}</option>
                            <option value="villa" {{ old('house_type') == 'villa' ? 'selected' : '' }}>{{ translate('messages.villa') }}</option>
                            <option value="castle" {{ old('house_type') == 'castle' ? 'selected' : '' }}>{{ translate('messages.castle') }}</option>
                            <option value="ground_floor" {{ old('house_type') == 'ground_floor' ? 'selected' : '' }}>{{ translate('messages.ground_floor') }}</option>
                        </select>
                        @error('house_type')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-12 mb-3 mt-4">
                        <h4 class="text-primary">{{ translate('messages.income_source') }}</h4>
                        <hr>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="input-label" for="source_of_income">{{ translate('messages.source_of_income') }}</label>
                        <select class="form-control" name="source_of_income" id="source_of_income" required>
                            <option value="government" {{ old('source_of_income') == 'government' ? 'selected' : '' }}>{{ translate('messages.government') }}</option>
                            <option value="private_sector" {{ old('source_of_income') == 'private_sector' ? 'selected' : '' }}>{{ translate('messages.private_sector') }}</option>
                            <option value="freelance_work" {{ old('source_of_income') == 'freelance_work' ? 'selected' : '' }}>{{ translate('messages.freelance_work') }}</option>
                            <option value="retired" {{ old('source_of_income') == 'retired' ? 'selected' : '' }}>{{ translate('messages.retired') }}</option>
                        </select>
                        @error('source_of_income')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="input-label" for="monthly_amount">{{ translate('messages.monthly_amount') }}</label>
                        <input type="number" min="0" class="form-control" name="monthly_amount" id="monthly_amount"
                            placeholder="{{ translate('messages.enter_monthly_amount') }}" value="{{ old('monthly_amount') }}" required>
                        @error('monthly_amount')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="input-label" for="salary_day">{{ translate('messages.salary_day') }}</label>
                        <input type="number" min="1" max="31" class="form-control" name="salary_day" id="salary_day"
                            placeholder="{{ translate('messages.enter_salary_day') }}" value="{{ old('salary_day') }}" required>
                        @error('salary_day')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="input-label" for="Installments">{{ translate('messages.Installments') }}</label>
                        <select class="form-control" name="Installments" id="Installments" required>
                            <option value="yes" {{ old('Installments') == 'yes' ? 'selected' : '' }}>{{ translate('messages.yes') }}</option>
                            <option value="no" {{ old('Installments') == 'no' ? 'selected' : '' }}>{{ translate('messages.no') }}</option>
                        </select>
                        @error('Installments')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-12 mb-4">
                        <label class="input-label" for="attachments">{{ translate('messages.attachments') }}</label>
                        <input type="file" name="attachments[]" id="attachments" class="form-control"
                               accept=".jpg,.jpeg,.png,.pdf" multiple required>
                        <small class="text-muted">{{ translate('messages.max_5_files_and_2mb_each') }}</small>
                        @error('attachments')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="btn--container justify-content-end mt-4">
                    <button type="submit" class="btn btn--primary" id="submitBtn">
                        {{ translate('messages.submit') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('script_2')
<script>
    function showLoading(show) {
        if (!document.getElementById('ajaxLoading')) {
            $('body').append('<div id="ajaxLoading" style="display:none;position:fixed;z-index:10000;left:0;top:0;width:100vw;height:100vh;background:rgba(255,255,255,0.7);align-items:center;justify-content:center;"><div style="margin:auto;"><span class="spinner-border text-primary" role="status"></span><br><span style="color:#333;">{{ translate('messages.loading') }}</span></div></div>');
        }
        document.getElementById('ajaxLoading').style.display = show ? 'flex' : 'none';
    }

    function showPopup(message, showCheckStatusBtn = false, randomValue = null, showSignBtn = false) {
        if (!document.getElementById('formResponsePopup')) {
            $('body').append('<div id="formResponsePopup" class="modal" tabindex="-1" style="display:none;position:fixed;z-index:9999;left:0;top:0;width:100vw;height:100vh;background:rgba(0,0,0,0.4);align-items:center;justify-content:center;"><div style="background:#fff;padding:2rem;border-radius:8px;max-width:400px;margin:auto;text-align:center;"><span id="formResponseText"></span><br><br><button type="button" id="popupCheckStatusBtn" class="btn btn--primary" style="display:none;">{{ translate('messages.check_status') }}</button> <button type="button" id="popupSignBtn" class="btn btn--primary" style="display:none;">{{ translate('messages.sign_and_continue') }}</button> <button type="button" id="popupCloseBtn" onclick="closePopup()" class="btn btn--primary">{{ translate('messages.close') }}</button></div></div>');
        }
        let popupText = message;
        if (randomValue !== null) {
            popupText += '\nرقم عشوائي: ' + randomValue;
        }
        document.getElementById('formResponseText').innerText = popupText;
        document.getElementById('formResponsePopup').style.display = 'flex';
        document.getElementById('popupCheckStatusBtn').style.display = showCheckStatusBtn ? 'inline-block' : 'none';
        document.getElementById('popupSignBtn').style.display = showSignBtn ? 'inline-block' : 'none';
        document.getElementById('popupCloseBtn').style.display = showSignBtn ? 'none' : 'inline-block';
    }
    function closePopup() {
        document.getElementById('formResponsePopup').style.display = 'none';
    }

    $(document).on('ready', function() {
        // INITIALIZATION OF SELECT2
        $('.select2').each(function() {
            var select2 = $.HSCore.components.HSSelect2.init($(this));
        });

        // Intercept form submit
        $('#add_customer_to_qidha').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var formData = new FormData(form[0]);
            showLoading(true);
            $.ajax({
                url: '{{ route('admin.users.qidha-wallet.initiate') }}',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    showLoading(false);
                    let randomValue = null;
                    let showCheckStatusBtn = false;
                    if (response.external_response && response.external_response[0] && response.external_response[0].random) {
                        randomValue = response.external_response[0].random;
                        showCheckStatusBtn = true;
                    }
                    showPopup('تم إرسال الطلب بنجاح. يمكنك الآن التحقق من حالة المصادقة.', showCheckStatusBtn, randomValue);
                },
                error: function(xhr) {
                    showLoading(false);
                    let msg = xhr.responseJSON?.message || 'حدث خطأ أثناء إرسال الطلب.';
                    let randomValue = null;
                    let showCheckStatusBtn = false;
                    if (xhr.responseJSON && xhr.responseJSON.external_response && xhr.responseJSON.external_response[0] && xhr.responseJSON.external_response[0].random) {
                        randomValue = xhr.responseJSON.external_response[0].random;
                        showCheckStatusBtn = true;
                    }
                    if (xhr.responseJSON?.errors) {
                        msg += '\n';
                        for (const [field, errors] of Object.entries(xhr.responseJSON.errors)) {
                            msg += errors.join(' ') + '\n';
                        }
                    }
                    showPopup(msg, showCheckStatusBtn, randomValue);
                }
            });
        });

        // Check Status button in popup
        $(document).on('click', '#popupCheckStatusBtn', function(e) {
            e.preventDefault();
            var nationalId = $('#national_id').val();
            var userId = $('#user_id').val();
            if (!nationalId) {
                showPopup('يرجى إدخال رقم الهوية الوطنية أولاً.');
                return;
            }
            showLoading(true);
            $.ajax({
                url: '{{ route('admin.users.qidha-wallet.checkStatus') }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    national_id: nationalId,
                    user_id: userId
                },
                success: function(response) {
                    showLoading(false);
                    let msg = response.message || 'تم جلب حالة المصادقة.';
                    let showSignBtn = false;
                    let showCheckStatusBtn = false;
                    if (response.status) {
                        msg += '\nالحالة: ' + response.status;
                        if (response.status === 'approved' || response.status === true) {
                            showSignBtn = true;
                            showCheckStatusBtn = false;
                        } else if (response.status === 'pending') {
                            showCheckStatusBtn = true;
                        }
                    }
                    showPopup(msg, showCheckStatusBtn, null, showSignBtn);
                },
                error: function(xhr) {
                    showLoading(false);
                    let msg = xhr.responseJSON?.message || 'حدث خطأ أثناء التحقق من الحالة.';
                    showPopup(msg);
                }
            });
        });

        // Sign and Continue button in popup
        $(document).on('click', '#popupSignBtn', function(e) {
            e.preventDefault();
            var form = $('#add_customer_to_qidha');
            var formData = new FormData(form[0]);
            showLoading(true);
            $.ajax({
                url: '{{ route('admin.users.qidha-wallet.sign') }}',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    showLoading(false);
                    let msg = response.message || 'تم التوقيع والمتابعة بنجاح.';
                    showPopup(msg, false);
                },
                error: function(xhr) {
                    showLoading(false);
                    let msg = xhr.responseJSON?.message || 'حدث خطأ أثناء التوقيع والمتابعة.';
                    if (xhr.responseJSON?.errors) {
                        msg += '\n';
                        for (const [field, errors] of Object.entries(xhr.responseJSON.errors)) {
                            msg += errors.join(' ') + '\n';
                        }
                    }
                    showPopup(msg, false);
                }
            });
        });
    });
</script>
@endpush
