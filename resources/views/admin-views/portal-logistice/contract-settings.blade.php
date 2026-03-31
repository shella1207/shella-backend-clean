@extends('layouts.admin.app')

@section('title', translate('messages.contract_settings'))

@section('content')
    <div class="content container-fluid p-0">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{asset('assets/admin/img/investor.png')}}" class="w--26" alt="">
                </span>
                <span>
                    إعدادات نموذج العقد
                </span>
            </h1>
        </div>
        <!-- End Page Header -->

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <form action="{{route('admin.portallogistice.contract-settings.update')}}" method="post" class="js-validate">
            @csrf
            <div class="row g-2 m-0">
                <div class="col-lg-12">
                    <div class="card shadow--card-2">
                        <div class="card-header">
                            <h5 class="card-title">إعدادات نموذج العقد</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="input-label" for="motor_year">سنة صنع الدراجة</label>
                                        <input type="text" 
                                               name="motor_year" 
                                               id="motor_year" 
                                               class="form-control" 
                                               value="{{ $settings->motor_year ?? '2024' }}" 
                                               placeholder="مثال: 2024" 
                                               required>
                                        <small class="form-text text-muted">تُستخدم في عقدي البيع والإيجار</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="input-label" for="motor_model">موديل الدراجة</label>
                                        <input type="text" 
                                               name="motor_model" 
                                               id="motor_model" 
                                               class="form-control" 
                                               value="{{ $settings->motor_model ?? 'بايك صيني' }}" 
                                               placeholder="مثال: بايك صيني" 
                                               required>
                                        <small class="form-text text-muted">تُستخدم في عقدي البيع والإيجار</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="input-label" for="rental_ownership_percentage">نسبة التملك في عقد الإيجار (%)</label>
                                        <input type="text" 
                                               name="rental_ownership_percentage" 
                                               id="rental_ownership_percentage" 
                                               class="form-control" 
                                               value="{{ $settings->rental_ownership_percentage ?? '100' }}" 
                                               placeholder="مثال: 100" 
                                               required>
                                        <small class="form-text text-muted">النسبة الافتراضية للمؤجر في عقد الإيجار</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="input-label" for="selling_price">سعر عقد البيع (ريال)</label>
                                        <input type="number" 
                                               name="selling_price" 
                                               id="selling_price" 
                                               class="form-control" 
                                               value="{{ $settings->selling_price ?? '6600' }}" 
                                               placeholder="مثال: 6600" 
                                               step="0.01"
                                               min="0"
                                               required>
                                        <small class="form-text text-muted">السعر الإجمالي لعقد البيع</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="input-label" for="rental_price">سعر عقد الإيجار الشهري (ريال)</label>
                                        <input type="number" 
                                               name="rental_price" 
                                               id="rental_price" 
                                               class="form-control" 
                                               value="{{ $settings->rental_price ?? '660' }}" 
                                               placeholder="مثال: 660" 
                                               step="0.01"
                                               min="0"
                                               required>
                                        <small class="form-text text-muted">السعر الشهري لعقد الإيجار</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">
                                <i class="tio-save"></i> حفظ التغييرات
                            </button>
                            <a href="{{ route('admin.portallogistice.list') }}" class="btn btn-secondary">
                                <i class="tio-back"></i> إلغاء
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
