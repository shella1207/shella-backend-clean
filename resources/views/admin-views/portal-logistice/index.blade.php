@extends('layouts.admin.app')

@section('title', translate('messages.add_new_portallogistic_investor'))

@section('content')
    <div class="content container-fluid p-0">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{asset('assets/admin/img/investor.png')}}" class="w--26" alt="">
                </span>
                <span>
                    {{translate('messages.add_new_portallogistic_investor')}}
                </span>
            </h1>
        </div>
        <!-- End Page Header -->
        <form id="investorForm" action="{{route('admin.portallogistice.initiate')}}" method="post" enctype="multipart/form-data" class="js-validate">
            @csrf
            <div class="row g-2 m-0">
            <div class="col-lg-12">
                <div class="card shadow--card-2">
                <div class="card-body">
                    <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                        <label class="input-label" for="first_name">{{translate('messages.first_name')}}</label>
                        <input type="text" name="first_name" id="first_name" class="form-control" placeholder="{{translate('messages.first_name')}}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                        <label class="input-label" for="father_name">{{translate('messages.father_name')}}</label>
                        <input type="text" name="father_name" id="father_name" class="form-control" placeholder="{{translate('messages.father_name')}}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                        <label class="input-label" for="grandfather_name">{{translate('messages.grandfather_name')}}</label>
                        <input type="text" name="grandfather_name" id="grandfather_name" class="form-control" placeholder="{{translate('messages.grandfather_name')}}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                        <label class="input-label" for="family_name">{{translate('messages.family_name')}}</label>
                        <input type="text" name="family_name" id="family_name" class="form-control" placeholder="{{translate('messages.family_name')}}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                        <label class="input-label" for="national_id">{{translate('messages.national_id')}}</label>
                        <input type="text" name="national_id" id="national_id" class="form-control" placeholder="{{translate('messages.national_id')}}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                        <label class="input-label" for="birth_date">{{translate('messages.birth_date')}}</label>
                        <input type="date" name="birth_date" id="birth_date" class="form-control" placeholder="{{translate('messages.birth_date')}}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                        <label class="input-label" for="phone">{{translate('messages.phone')}}</label>
                        <input type="tel" name="phone" id="phone" class="form-control" placeholder="{{translate('messages.phone')}}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                        <label class="input-label" for="email">{{translate('messages.email')}}</label>
                        <input type="email" name="email" id="email" class="form-control" placeholder="{{translate('messages.email')}}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                        <label class="input-label" for="region">{{translate('messages.region')}}</label>
                        <input type="text" name="region" id="region" class="form-control" placeholder="{{translate('messages.region')}}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                        <label class="input-label" for="national_address_email">{{translate('messages.national_address_email')}}</label>
                        <input type="email" name="national_address_email" id="national_address_email" class="form-control" placeholder="{{translate('messages.national_address_email')}}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                        <label class="input-label" for="bank_name">{{translate('messages.bank_name')}}</label>
                        <input type="text" name="bank_name" id="bank_name" class="form-control" placeholder="{{translate('messages.bank_name')}}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                        <label class="input-label" for="iban">{{translate('messages.iban')}}</label>
                        <input type="text" name="iban" id="iban" class="form-control" placeholder="{{translate('messages.iban')}}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                        <label class="input-label" for="amount">{{translate('messages.investment_amount')}}</label>
                        <input type="number" name="amount" id="amount" class="form-control" placeholder="{{translate('messages.amount')}}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="input-label" for="contract_type">{{ translate('messages.contract_type') }}</label>
                            <select name="type" id="contract_type" class="form-control" required>
                                <option value="0">{{ translate('messages.buy_and_rent') }}</option>
                                <option value="1">{{ translate('messages.buy') }}</option>
                                <option value="3">{{ translate('messages.rent') }}</option>
                            </select>
                        </div>
                    </div>
                    <!-- <div class="col-md-6">
                        <div class="form-group">
                            <label class="input-label d-block" for="is_completed">{{ translate('messages.is_complete') }}</label>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="is_completed" id="is_completed_yes" value="1" required>
                                <label class="form-check-label" for="is_completed_yes">{{ translate('messages.yes') }}</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="is_completed" id="is_completed_no" value="0">
                                <label class="form-check-label" for="is_completed_no">{{ translate('messages.no') }}</label>
                            </div>
                        </div>
                    </div> -->
                    </div>
                </div>
                </div>
            </div>
            </div>
            <div class="col-lg-12 mt-3">
            <div class="btn--container justify-content-end">
                <button type="reset" id="reset_btn" class="btn btn--reset">{{translate('messages.reset')}}</button>
                <button type="button" id="initiateBtn" class="btn btn--primary">{{translate('messages.initiate')}}</button>
            </div>
            </div>
        </form>
    </div>
@endsection

@push('script_2')
    <script>

        function showLoading(show) {
            document.getElementById('ajaxLoading').style.display = show ? 'flex' : 'none';
        }

        function showPopup(message, showCheckStatusBtn = false, randomValue = null, showSignBtn = false) {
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

        $(document).on('ready', function () {
            // Add loading overlay if not present
            if (!document.getElementById('ajaxLoading')) {
                $('body').append('<div id="ajaxLoading" style="display:none;position:fixed;z-index:10000;left:0;top:0;width:100vw;height:100vh;background:rgba(255,255,255,0.7);align-items:center;justify-content:center;"><div style="margin:auto;"><span class="spinner-border text-primary" role="status"></span><br><span style="color:#333;">{{ translate('messages.loading') }}</span></div></div>');
            }
            // Add popup HTML if not present
            if (!document.getElementById('formResponsePopup')) {
                $('body').append('<div id="formResponsePopup" class="modal" tabindex="-1" style="display:none;position:fixed;z-index:9999;left:0;top:0;width:100vw;height:100vh;background:rgba(0,0,0,0.4);align-items:center;justify-content:center;"><div style="background:#fff;padding:2rem;border-radius:8px;max-width:400px;margin:auto;text-align:center;"><span id="formResponseText"></span><br><br><button type="button" id="popupCheckStatusBtn" class="btn btn--primary" style="display:none;">{{ translate('messages.check_status') }}</button> <button type="button" id="popupSignBtn" class="btn btn--primary" style="display:none;">{{ translate('messages.sign_and_continue') }}</button> <button type="button" id="popupCloseBtn" onclick="closePopup()" class="btn btn--primary">{{ translate('messages.close') }}</button></div></div>');
            }

            // Initiate button click
            $('#initiateBtn').on('click', function(e) {
                e.preventDefault();
                var form = $('#investorForm');
                var formData = new FormData(form[0]);
                showLoading(true);
                $.ajax({
                    url: form.attr('action'),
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
                        let randomValue = null;
                        let showCheckStatusBtn = false;
                        if (xhr.responseJSON && xhr.responseJSON.external_response && xhr.responseJSON.external_response[0] && xhr.responseJSON.external_response[0].random) {
                            randomValue = xhr.responseJSON.external_response[0].random;
                            showCheckStatusBtn = true;
                        }
                        showPopup(xhr.responseJSON?.message || 'حدث خطأ أثناء إرسال الطلب.', showCheckStatusBtn, randomValue);
                    }
                });
            });

            // Add popup check status button if not present
            if (!document.getElementById('popupCheckStatusBtn')) {
                $('#formResponsePopup .modal-content').append('<button type="button" id="popupCheckStatusBtn" class="btn btn--primary" style="display:none;">{{ translate('messages.check_status') }}</button>');
            }

            // Check Status button in popup
            $(document).on('click', '#popupCheckStatusBtn', function(e) {
                e.preventDefault();
                var nationalId = $('#national_id').val();
                if (!nationalId) {
                    showPopup('يرجى إدخال رقم الهوية الوطنية أولاً.');
                    return;
                }
                showLoading(true);
                $.ajax({
                    url: '{{ route('admin.portallogistice.check-status') }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        national_id: nationalId
                    },
                    success: function(response) {
                        showLoading(false);
                        let msg = response.message || 'تم جلب حالة المصادقة.';
                        let showSignBtn = false;
                        let showCheckStatusBtn = false;
                        
                        // Aziz: normalize status to string to prevent infinite loops 🔧
                        let status = response.status;
                        if (status === true || status === 1) {
                            status = 'approved';
                        } else if (status === false || status === 0) {
                            status = 'failed';
                        } else if (!status) {
                            status = 'pending';
                        }
                        
                        msg += '\nالحالة: ' + status;
                        if (status === 'approved') {
                            showSignBtn = true;
                            showCheckStatusBtn = false;
                        } else if (status === 'pending') {
                            showCheckStatusBtn = true;
                        } else {
                            // failed or other status - don't show check status button
                            showCheckStatusBtn = false;
                        }
                        showPopup(msg, showCheckStatusBtn, null, showSignBtn);
                    },
                    error: function(xhr) {
                        showLoading(false);
                        showPopup(xhr.responseJSON?.message || 'حدث خطأ أثناء التحقق من الحالة.');
                    }
                });
            });

            // Sign and Continue button in popup
            $(document).on('click', '#popupSignBtn', function(e) {
                e.preventDefault();
                var form = $('#investorForm');
                var formData = new FormData(form[0]);
                showLoading(true);
                $.ajax({
                    url: '{{ route('admin.portallogistice.register') }}',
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
