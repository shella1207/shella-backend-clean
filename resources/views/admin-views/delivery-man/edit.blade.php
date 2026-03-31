@extends('layouts.admin.app')

@section('title', translate('Update delivery-man'))


@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title text-break">
                <span class="page-header-icon">
                    <img src="{{ asset('public/assets/admin/img/edit.png') }}" class="w--26" alt="">
                </span>
                <span>{{ translate('messages.update_deliveryman') }}</span>
            </h1>
        </div>
        <!-- End Page Header -->
        <form action="{{ route('admin.users.delivery-man.update', [$deliveryMan['id']]) }}" method="post" class="js-validate"
            enctype="multipart/form-data" novalidate>
            @csrf
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">
                        <span class="card-title-icon"><i class="tio-user"></i></span>
                        <span>
                            {{ translate('general_information') }}
                        </span>
                        @if ($deliveryMan['application_status'] != 'approved')
                            <span class="badge badge-warning ml-3">
                                {{ $deliveryMan['application_status'] }}
                            </span>
                        @endif
                    </h5>
                </div>
                @if ($deliveryMan['application_status'] != 'approved')
                    <div class="card-body">
                        <div class="form-group mb-3 col-lg-3">
                            <label class="input-label" for="application_status">
                                {{ translate('Delivery Man Status') }}
                                <span class="form-label-secondary text-danger" data-toggle="tooltip" data-placement="right"
                                    data-original-title="{{ translate('messages.Required.') }}"> *</span>
                            </label>
                            <select name="application_status" id="application_status" class="form-control" required>
                                <option value="approved"
                                    {{ $deliveryMan['application_status'] == 'approved' ? 'selected' : '' }}>
                                    {{ translate('messages.approved') }}</option>
                                <option value="denied"
                                    {{ $deliveryMan['application_status'] == 'denied' ? 'selected' : '' }}>
                                    {{ translate('messages.denied') }}</option>
                                <option value="pending"
                                    {{ $deliveryMan['application_status'] == 'pending' ? 'selected' : '' }}>
                                    {{ translate('messages.pending') }}</option>
                            </select>
                        </div>
                    </div>
                @endif
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-lg-8">
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <div class="form-group mb-0">
                                        <label class="input-label"
                                            for="exampleFormControlInput1">{{ translate('messages.first_name') }} <span
                                                class="form-label-secondary text-danger" data-toggle="tooltip"
                                                data-placement="right"
                                                data-original-title="{{ translate('messages.Required.') }}"> *
                                            </span>
                                        </label>
                                        <input type="text" value="{{ $deliveryMan['f_name'] }}" name="f_name"
                                            class="form-control" placeholder="{{ translate('messages.first_name') }}"
                                            required>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group mb-0">
                                        <label class="input-label"
                                            for="exampleFormControlInput1">{{ translate('messages.last_name') }} <span
                                                class="form-label-secondary text-danger" data-toggle="tooltip"
                                                data-placement="right"
                                                data-original-title="{{ translate('messages.Required.') }}"> *
                                            </span>
                                        </label>
                                        <input type="text" value="{{ $deliveryMan['l_name'] }}" name="l_name"
                                            class="form-control" placeholder="{{ translate('messages.last_name') }}"
                                            required>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group mb-0">
                                        <label class="input-label"
                                            for="exampleFormControlInput1">{{ translate('messages.email') }} <span
                                                class="form-label-secondary text-danger" data-toggle="tooltip"
                                                data-placement="right"
                                                data-original-title="{{ translate('messages.Required.') }}"> *
                                            </span>
                                        </label>
                                        <input type="email" value="{{ $deliveryMan['email'] }}" name="email"
                                            class="form-control"
                                            placeholder="{{ translate('messages.Ex:') }} ex@example.com" required>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group mb-0">
                                        <label class="input-label"
                                            for="exampleFormControlInput1">{{ translate('messages.deliveryman_type') }}
                                            <span class="form-label-secondary text-danger" data-toggle="tooltip"
                                                data-placement="right"
                                                data-original-title="{{ translate('messages.Required.') }}"> *
                                            </span>
                                        </label>
                                        <select name="earning" class="form-control  js-select2-custom" required>
                                            <option value="1" {{ $deliveryMan->earning == 1 ? 'selected' : '' }}>
                                                {{ translate('messages.freelancer') }}</option>
                                            <option value="0" {{ $deliveryMan->earning == 0 ? 'selected' : '' }}>
                                                {{ translate('messages.salary_based') }}</option>
                                            <option value="2" {{ $deliveryMan->earning == 2 ? 'selected' : '' }}>
                                                {{ translate('messages.delivery_company') }}</option>
                                        </select>
                                    </div>
                                </div>
                                {{-- Delivery Company Select (hidden by default) --}}
                                <div class="col-sm-6" id="delivery-company-field" style="display:none;">
                                    <div class="form-group mb-0">
                                        <label class="input-label" for="delivery_company_id">
                                            {{ translate('messages.delivery_company') }}
                                            <span class="form-label-secondary text-danger">*</span>
                                        </label>
                                        <select name="delivery_company_id" id="delivery_company_id" class="form-control js-select2-custom">
                                            <option value="">{{ translate('messages.select_delivery_company') }}</option>
                                            @foreach(\App\Models\DeliveryCompany::all() as $company)
                                                <option value="{{ $company->id }}" {{ $deliveryMan->delivery_company_id == $company->id ? 'selected' : '' }}>
                                                    {{ $company->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group mb-0">
                                        <label class="input-label"
                                            for="exampleFormControlInput1">{{ translate('messages.zone') }} <span
                                                class="form-label-secondary text-danger" data-toggle="tooltip"
                                                data-placement="right"
                                                data-original-title="{{ translate('messages.Required.') }}"> *
                                            </span>
                                        </label>
                                        <select name="zone_id" class="form-control  js-select2-custom">
                                            @foreach (\App\Models\Zone::all() as $zone)
                                                @if (isset(auth('admin')->user()->zone_id))
                                                    @if (auth('admin')->user()->zone_id == $zone->id)
                                                        <option value="{{ $zone->id }}"
                                                            {{ $zone->id == $deliveryMan->zone_id ? 'selected' : '' }}>
                                                            {{ $zone->name }}</option>
                                                    @endif
                                                @else
                                                    <option value="{{ $zone->id }}"
                                                        {{ $zone->id == $deliveryMan->zone_id ? 'selected' : '' }}>
                                                        {{ $zone->name }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group m-0">
                                        <label class="input-label"
                                            for="exampleFormControlInput1">{{ translate('messages.vehicle') }}<span
                                                class="form-label-secondary text-danger" data-toggle="tooltip"
                                                data-placement="right"
                                                data-original-title="{{ translate('messages.Required.') }}"> *
                                            </span>
                                        </label>
                                        <select name="vehicle_id" class="form-control js-select2-custom h--45px">
                                            <option value="" readonly="true" hidden="true">
                                                {{ translate('messages.select_vehicle') }}</option>
                                            @foreach (\App\Models\DMVehicle::where('status', 1)->get(['id', 'type']) as $v)
                                                <option value="{{ $v->id }}"
                                                    {{ $v->id == $deliveryMan->vehicle_id ? 'selected' : '' }}>
                                                    {{ $v->type }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="d-flex flex-column h-100">
                                <label>{{ translate('messages.deliveryman_image') }} <small class="text-danger">* (
                                        {{ translate('messages.ratio') }} 1:1 )</small></label>
                                <div class="text-center py-3 my-auto">
                                    <img class="img--100 rounded onerror-image" id="viewer"
                                        src="{{ $deliveryMan['image_full_url'] }}"
                                        data-onerror-image="{{ asset('/public/assets/admin/img/admin.png') }}"
                                        alt="delivery-man image" />
                                </div>
                                <div class="custom-file">
                                    <input type="file" name="image" id="customFileEg1" class="custom-file-input"
                                        accept=".webp, .jpg, .png, .jpeg, .gif, .bmp, .tif, .tiff|image/*">
                                    <label class="custom-file-label"
                                        for="customFileEg1">{{ translate('messages.choose_file') }}</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="row g-3">
                                <div class="col-sm-6 col-lg-12">
                                    <div class="form-group mb-0">
                                        <label class="input-label"
                                            for="exampleFormControlInput1">{{ translate('messages.identity_type') }}<span
                                                class="form-label-secondary text-danger" data-toggle="tooltip"
                                                data-placement="right"
                                                data-original-title="{{ translate('messages.Required.') }}"> *
                                            </span>
                                        </label>
                                        <select name="identity_type" class="form-control  js-select2-custom">
                                            <option value="passport"
                                                {{ $deliveryMan['identity_type'] == 'passport' ? 'selected' : '' }}>
                                                {{ translate('messages.passport') }}
                                            </option>
                                            <option value="driving_license"
                                                {{ $deliveryMan['identity_type'] == 'driving_license' ? 'selected' : '' }}>
                                                {{ translate('messages.driving_license') }}
                                            </option>
                                            <option value="nid"
                                                {{ $deliveryMan['identity_type'] == 'nid' ? 'selected' : '' }}>
                                                {{ translate('messages.nid') }}
                                            </option>
                                            <option value="store_id"
                                                {{ $deliveryMan['identity_type'] == 'store_id' ? 'selected' : '' }}>
                                                {{ translate('messages.store_id') }}
                                            </option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-12">
                                    <div class="form-group mb-0">
                                        <label class="input-label"
                                            for="exampleFormControlInput1">{{ translate('messages.identity_number') }}<span
                                                class="form-label-secondary text-danger" data-toggle="tooltip"
                                                data-placement="right"
                                                data-original-title="{{ translate('messages.Required.') }}"> *
                                            </span>
                                        </label>
                                        <input type="text" name="identity_number"
                                            value="{{ $deliveryMan['identity_number'] }}" class="form-control"
                                            placeholder="{{ translate('messages.Ex:') }} 1234567890" pattern="\d{10}"
                                            title="{{ translate('messages.identity_number_must_be_10_digits') }}"
                                            required>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-8">
                            <div class="row g-3">
                                <div class="col-md-6 pb-0">
                                    <div class="row g-2">
                                        <div class="col-12 pb-0">
                                            <div class="form-group mb-0">
                                                <label class="input-label"
                                                    for="exampleFormControlInput1">{{ translate('messages.identity_images') }}
                                            </div>
                                        </div>
                                        @foreach ($deliveryMan['identity_image_full_url'] as $img)
                                            <div class="col-6 spartan_item_wrapper size--sm">
                                                <img class="rounded border" src="{{ $img }}">
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="input-label"
                                        for="exampleFormControlInput1">{{ translate('messages.update_identity_image') }}</label>
                                    <div>
                                        <div class="row g-2 mt-0" id="coba_identity_image"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-8">
                            <div class="row g-3">
                                <div class="col-md-6 pb-0">
                                    <div class="row g-2">
                                        <div class="col-12 pb-0">
                                            <div class="form-group mb-0">
                                                <label class="input-label"
                                                    for="exampleFormControlInput1">{{ translate('messages.driving_license_image') }}
                                            </div>
                                        </div>
                                        @foreach ($deliveryMan['driving_license_image_full_url'] as $img)
                                            <div class="col-6 spartan_item_wrapper size--sm">
                                                <img class="rounded border" src="{{ $img }}">
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="input-label"
                                        for="exampleFormControlInput1">{{ translate('messages.update_driving_license_image') }}</label>
                                    <div>
                                        <div class="row g-2 mt-0" id="coba_driving_license_image"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-8">
                            <div class="row g-3">
                                <div class="col-md-6 pb-0">
                                    <div class="row g-2">
                                        <div class="col-12 pb-0">
                                            <div class="form-group mb-0">
                                                <label class="input-label"
                                                    for="exampleFormControlInput1">{{ translate('messages.driver_license_image') }}
                                            </div>
                                        </div>
                                        @foreach ($deliveryMan['driver_license_image_full_url'] as $img)
                                            <div class="col-6 spartan_item_wrapper size--sm">
                                                <img class="rounded border" src="{{ $img }}">
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="input-label"
                                        for="exampleFormControlInput1">{{ translate('messages.update_driver_license_image') }}</label>
                                    <div>
                                        <div class="row g-2 mt-0" id="coba_driver_license_image"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div id="tga-section" style="display: {{ $deliveryMan['application_status'] == 'approved' ? 'block' : 'none' }};">
                            <div class="card-header">
                    <h5 class="card-title">
                        <span>{{ translate('messages.tga_information') }}</span>
                    </h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-4">
                            <div class="col-lg-8">
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label for="identityTypeId" class="input-lable">
                                                {{ translate('messages.identity_type_id') }}
                                                <span class="form-label-secondary text-danger" data-toggle="tooltip"
                                                    data-placement="right" data-original-title="Required."> *
                                                </span>
                                            </label>
                                            @php
                                                $identityTypeName = '';
                                                if (isset($identityTypesId) && isset($driver['identityTypeId'])) {
                                                    foreach ($identityTypesId as $identityType) {
                                                        if ($identityType['id'] == $driver['identityTypeId']) {
                                                            $identityTypeName =
                                                                app()->getLocale() === 'ar'
                                                                    ? $identityType['nameAr']
                                                                    : $identityType['nameEn'];
                                                        }
                                                    }
                                                }
                                            @endphp
                                            <select id="identityTypeSelect" name="identity_type" class="form-control">
                                                @if (isset($driver['identityTypeId']) && $identityTypeName)
                                                    <option value="{{ $driver['identityTypeId'] }}" selected>
                                                        {{ $identityTypeName }}</option>
                                                @endif
                                                @if (isset($identityTypesId))
                                                    @foreach ($identityTypesId as $identityType)
                                                        <option value="{{ $identityType['id'] }}"
                                                            {{ isset($driver['identityTypeId']) && $identityType['id'] == $driver['identityTypeId'] ? 'selected' : '' }}>
                                                            {{ app()->getLocale() === 'ar' ? $identityType['nameAr'] : $identityType['nameEn'] }}
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label for="dateOfBirth" class="input-lable">
                                                {{ translate('messages.date_of_birth') }}
                                                <span class="form-label-secondary text-danger" data-toggle="tooltip"
                                                    data-placement="right" data-original-title="Required."> *
                                                </span>
                                            </label>
                                            <input type="date"
                                                value="{{ isset($driver['dateOfBirth']) ? $driver['dateOfBirth'] : '' }}"
                                                name="dateOfBirth" id="dateOfBirth" class="form-control">
                                        </div>
                                    </div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label for="regionId" class="input-lable">
                                                {{ translate('messages.region_id') }}
                                                <span class="form-label-secondary text-danger" data-toggle="tooltip"
                                                    data-placement="right" data-original-title="Required."> *
                                                </span>
                                            </label>
                                            @php
                                                $regionName = '';
                                                if (isset($regions) && isset($driver['regionId'])) {
                                                    foreach ($regions as $region) {
                                                        if ($region['id'] == $driver['regionId']) {
                                                            $regionName =
                                                                app()->getLocale() === 'ar'
                                                                    ? $region['nameAr']
                                                                    : $region['nameEn'];
                                                        }
                                                    }
                                                }
                                            @endphp
                                            <select id="regionSelect" name="regionId" class="form-control" required>
                                                @if (isset($driver['regionId']) && $regionName)
                                                    <option value="{{ $driver['regionId'] }}" selected>{{ $regionName }}
                                                    </option>
                                                @endif
                                                @if (isset($regions))
                                                    @foreach ($regions as $region)
                                                        <option value="{{ $region['id'] }}"
                                                            {{ isset($driver['regionId']) && $region['id'] == $driver['regionId'] ? 'selected' : '' }}>
                                                            {{ app()->getLocale() === 'ar' ? $region['nameAr'] : $region['nameEn'] }}
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label for="cityId" class="input-lable">
                                                {{ translate('messages.city_id') }}
                                                <span class="form-label-secondary text-danger" data-toggle="tooltip"
                                                    data-placement="right" data-original-title="Required."> *
                                                </span>
                                            </label>
                                            <select id="citySelect" name="cityId" class="form-control" required>
                                                @if (isset($driver['cityId']) && isset($selectedCity))
                                                    <option value="{{ $driver['cityId'] }}" selected>{{ $selectedCity }}
                                                    </option>
                                                @else
                                                    <option disabled selected>{{ translate('messages.select_city') }}</option>
                                                @endif
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label for="carTypeId" class="input-lable">
                                                {{ translate('messages.vehicle_type_id') }}
                                                <span class="form-label-secondary text-danger" data-toggle="tooltip"
                                                    data-placement="right" data-original-title="Required."> *
                                                </span>
                                            </label>
                                            @php
                                                $vehicleTypeName = '';
                                                if (isset($vehicles) && isset($driver['carTypeId'])) {
                                                    foreach ($vehicles as $vehicle) {
                                                        if ($vehicle['id'] == $driver['carTypeId']) {
                                                            $vehicleTypeName =
                                                                app()->getLocale() == 'ar'
                                                                    ? $vehicle['nameAr']
                                                                    : (isset($vehicle['nameEn'])
                                                                        ? $vehicle['nameEn']
                                                                        : $vehicle['nameAr']);
                                                        }
                                                    }
                                                }
                                            @endphp
                                            <select id="carType" name="carTypeId" class="form-control">
                                                @if (isset($driver['carTypeId']) && $vehicleTypeName)
                                                    <option value="{{ $driver['carTypeId'] }}" selected>
                                                        {{ $vehicleTypeName }}</option>
                                                @endif
                                                @if (isset($vehicles))
                                                    @foreach ($vehicles as $vehicle)
                                                        <option value="{{ $vehicle['id'] }}">
                                                            {{ app()->getLocale() === 'ar' ? $vehicle['nameAr'] : $vehicle['nameEn'] }}
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label for="carNumber" class="input-lable">
                                                {{ translate('messages.vehicle_number') }}
                                                <span class="form-label-secondary text-danger" data-toggle="tooltip"
                                                    data-placement="right" data-original-title="Required."> *
                                                </span>
                                            </label>
                                            <input type="text"
                                                value="{{ isset($driver['carNumber']) ? $driver['carNumber'] : '' }}"
                                                name="carNumber" class="form-control" required placeholder="Ex: 1444ABC">
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label for="vehicleSequenceNumber" class="input-lable">
                                                        {{ translate('messages.vehicle_sequence_number') }}
                                                        <span class="form-label-secondary text-danger" data-toggle="tooltip"
                                                            data-placement="right" data-original-title="Required."> *
                                                        </span>
                                                    </label>
                                                    <input type="text"
                                                        value="{{ isset($driver['vehicleSequenceNumber']) ? $driver['vehicleSequenceNumber'] : '' }}"
                                                        name="vehicleSequenceNumber" class="form-control" required
                                                        placeholder="Ex: 123456789">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card mt-3">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <span class="card-header-icon">
                                        <i class="tio-user"></i>
                                    </span>
                                    <span>
                                        {{ translate('messages.account_information') }}
                                    </span>
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-sm-4">
                                        <div class="form-group mb-0">
                                            <label class="input-label"
                                                for="exampleFormControlInput1">{{ translate('messages.phone') }}<span
                                                    class="form-label-secondary text-danger" data-toggle="tooltip"
                                                    data-placement="right"
                                                    data-original-title="{{ translate('messages.Required.') }}"> *
                                                </span>
                                            </label>
                                            <input type="text" id="phone" name="phone"
                                                value="{{ $deliveryMan['phone'] }}" class="form-control"
                                                placeholder="{{ translate('messages.Ex:') }} 05XXXXXXXX" pattern="^05\d{8}$"
                                                title="{{ translate('messages.phone_must_start_with_05_and_be_10_digits') }}"
                                                required
                                                oninput="this.setCustomValidity(this.validity.patternMismatch ? '{{ translate('messages.phone_must_start_with_05_and_be_10_digits') }}' : '')"
                                                oninvalid="this.setCustomValidity('{{ translate('messages.phone_must_start_with_05_and_be_10_digits') }}')">
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="js-form-message form-group mb-0">
                                            <label class="input-label"
                                                for="signupSrPassword">{{ translate('messages.password') }}
                                                <span class="form-label-secondary" data-toggle="tooltip"
                                                    data-placement="right"
                                                    data-original-title="{{ translate('messages.Must_contain_at_least_one_number_and_one_uppercase_and_lowercase_letter_and_symbol,_and_at_least_8_or_more_characters') }}"><img
                                                        src="{{ asset('/public/assets/admin/img/info-circle.svg') }}"
                                                        alt="{{ translate('messages.Must_contain_at_least_one_number_and_one_uppercase_and_lowercase_letter_and_symbol,_and_at_least_8_or_more_characters') }}"></span>
                                            </label>

                                            <div class="input-group input-group-merge">
                                                <input type="password" class="js-toggle-password form-control"
                                                    name="password" id="signupSrPassword"
                                                    pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}"
                                                    title="{{ translate('messages.Must_contain_at_least_one_number_and_one_uppercase_and_lowercase_letter_and_symbol,_and_at_least_8_or_more_characters') }}"
                                                    placeholder="{{ translate('messages.password_length_placeholder', ['length' => '8+']) }}"
                                                    aria-label="8+ characters required"
                                                    data-msg="Your password is invalid. Please try again."
                                                    data-hs-toggle-password-options='{
                                        "target": [".js-toggle-password-target-1"],
                                        "defaultClass": "tio-hidden-outlined",
                                        "showClass": "tio-visible-outlined",
                                        "classChangeTarget": ".js-toggle-passowrd-show-icon-1"
                                        }'>
                                                <div class="js-toggle-password-target-1 input-group-append">
                                                    <a class="input-group-text" href="javascript:;">
                                                        <i class="js-toggle-passowrd-show-icon-1 tio-visible-outlined"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="js-form-message form-group mb-0">
                                            <label class="input-label"
                                                for="signupSrConfirmPassword">{{ translate('messages.confirm_password') }}</label>
                                            <div class="input-group input-group-merge">
                                                <input type="password" class="js-toggle-password form-control"
                                                    name="confirmPassword" id="signupSrConfirmPassword"
                                                    pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}"
                                                    title="{{ translate('messages.Must_contain_at_least_one_number_and_one_uppercase_and_lowercase_letter_and_symbol,_and_at_least_8_or_more_characters') }}"
                                                    placeholder="{{ translate('messages.password_length_placeholder', ['length' => '8+']) }}"
                                                    aria-label="8+ characters required"
                                                    data-msg="Password does not match the confirm password."
                                                    data-hs-toggle-password-options='{
                                            "target": [".js-toggle-password-target-2"],
                                            "defaultClass": "tio-hidden-outlined",
                                            "showClass": "tio-visible-outlined",
                                            "classChangeTarget": ".js-toggle-passowrd-show-icon-2"
                                            }'>
                                                <div class="js-toggle-password-target-2 input-group-append">
                                                    <a class="input-group-text" href="javascript:;">
                                                        <i class="js-toggle-passowrd-show-icon-2 tio-visible-outlined"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="btn--container justify-content-end m-3">
                    <button type="reset" id="reset_btn"
                        class="btn btn--reset">{{ translate('messages.reset') }}</button>

                    {{--                @if ($deliveryMan->application_status == 'pending' || $deliveryMan->application_status == 'denied') --}}
                    {{--                    <button type="submit" class="btn btn--primary">{{translate('messages.Edit_&_Approve')}}</button> --}}
                    {{--                @else --}}
                    <button type="submit" class="btn btn--primary">{{ translate('messages.submit') }}</button>
                    {{--                @endif --}}
                </div>
        </form>
    </div>

@endsection

@push('script_2')
    <script>
        $(document).ready(function() {
            $('#delivery_company_id').select2({
                placeholder: "{{ translate('messages.select_delivery_company') }}",
                allowClear: true
            });

            // Show/hide delivery company field based on earning selection
            function toggleDeliveryCompanyField() {
                if ($('select[name="earning"]').val() == '2') {
                    $('#delivery-company-field').show();
                    $('#delivery_company_id').prop('required', true);
                } else {
                    $('#delivery-company-field').hide();
                    $('#delivery_company_id').prop('required', false).val('').trigger('change');
                }
            }

            // Initial check on page load
            toggleDeliveryCompanyField();

            // On change
            $('select[name="earning"]').on('change', function() {
                toggleDeliveryCompanyField();
            });

            // TGA section show/hide logic
            function toggleTgaSection() {
                var status;
                if ($('#application_status').length) {
                    status = $('#application_status').val();
                } else {
                    // Fallback to PHP value if select is not present
                    status = @json($deliveryMan['application_status']);
                }
                if (status === 'approved') {
                    $('#tga-section').show();
                } else {
                    $('#tga-section').hide();
                }
            }
            // Initial check on page load
            toggleTgaSection();
            // On change
            $('#application_status').on('change', function() {
                toggleTgaSection();
            });
        });
    </script>
    <script>
    $(document).ready(function() {
        // Function to load cities via AJAX
        function loadCities(regionId) {
            var citySelect = $('#citySelect');
            citySelect.html('<option disabled selected>Loading...</option>');

            $.ajax({
                type: 'GET',
                url: '{{ url('/') }}/admin/tga/lookup/get-cities-by-region?regionId=' + regionId,
                success: function(data) {
                    citySelect.empty().append('<option disabled selected>Select a city</option>');
                    $.each(data, function(index, city) {
                        var name = city.nameAr || city.nameEn;
                        citySelect.append($('<option>', {
                            value: city.id,
                            text: name
                        }));
                    });
                },
                error: function(xhr) {
                    console.error(xhr);
                    citySelect.html('<option disabled selected>Error loading cities</option>');
                }
            });
        }

        // On document load, check if regionSelect has a value and load the corresponding cities
        var initialRegionId = $('#regionSelect').val();
        if (initialRegionId) {
            loadCities(initialRegionId);
        }

        // Run the function on change event as well
        $('#regionSelect').on('change', function() {
            var regionId = $(this).val();
            loadCities(regionId);
        });
    });
    </script>

    <script src="{{ asset('public/assets/admin/js/spartan-multi-image-picker.js') }}"></script>
    <script>
        "use strict";

        function readURL(input) {
            if (input.files && input.files[0]) {
                let reader = new FileReader();

                reader.onload = function(e) {
                    $('#viewer').attr('src', e.target.result);
                }

                reader.readAsDataURL(input.files[0]);
            }
        }

        $("#customFileEg1").change(function() {
            readURL(this);
        });


        $(function() {
            $("#coba_identity_image").spartanMultiImagePicker({
                fieldName: 'identity_image[]',
                maxCount: 5,
                rowHeight: '100px',
                groupClassName: 'col-6 spartan_item_wrapper size--sm',
                maxFileSize: '',
                placeholderImage: {
                    image: '{{ asset('public/assets/admin/img/400x400/img2.jpg') }}',
                    width: '100%'
                },
                dropFileLabel: "Drop Here",
                onAddRow: function(index, file) {},
                onRenderedPreview: function(index) {},
                onRemoveRow: function(index) {},
                onExtensionErr: function(index, file) {
                    toastr.error('Please only input png or jpg type file', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                },
                onSizeErr: function(index, file) {
                    toastr.error('File size too big', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            });
            $("#coba_driving_license_image").spartanMultiImagePicker({
                fieldName: 'driving_license_image[]',
                maxCount: 5,
                rowHeight: '100px',
                groupClassName: 'col-6 spartan_item_wrapper size--sm',
                maxFileSize: '',
                placeholderImage: {
                    image: '{{ asset('public/assets/admin/img/400x400/img2.jpg') }}',
                    width: '100%'
                },
                dropFileLabel: "Drop Here",
                onAddRow: function(index, file) {},
                onRenderedPreview: function(index) {},
                onRemoveRow: function(index) {},
                onExtensionErr: function(index, file) {
                    toastr.error('Please only input png or jpg type file', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                },
                onSizeErr: function(index, file) {
                    toastr.error('File size too big', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            });
            $("#coba_driver_license_image").spartanMultiImagePicker({
                fieldName: 'driver_license_image[]',
                maxCount: 5,
                rowHeight: '100px',
                groupClassName: 'col-6 spartan_item_wrapper size--sm',
                maxFileSize: '',
                placeholderImage: {
                    image: '{{ asset('public/assets/admin/img/400x400/img2.jpg') }}',
                    width: '100%'
                },
                dropFileLabel: "Drop Here",
                onAddRow: function(index, file) {},
                onRenderedPreview: function(index) {},
                onRemoveRow: function(index) {},
                onExtensionErr: function(index, file) {
                    toastr.error('Please only input png or jpg type file', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                },
                onSizeErr: function(index, file) {
                    toastr.error('File size too big', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            });
        });

        $('#reset_btn').click(function() {
            $('#viewer').attr('src',
                '{{ asset('storage/app/public/delivery-man') }}/{{ $deliveryMan['image'] }}');
            $("#coba_identity_image").empty().spartanMultiImagePicker({
                fieldName: 'identity_image[]',
                maxCount: 5,
                rowHeight: '120px',
                groupClassName: 'col-6 spartan_item_wrapper size--sm',
                maxFileSize: '',
                placeholderImage: {
                    image: '{{ asset('public/assets/admin/img/400x400/img2.jpg') }}',
                    width: '100%'
                },
                dropFileLabel: "Drop Here",
                onAddRow: function(index, file) {},
                onRenderedPreview: function(index) {},
                onRemoveRow: function(index) {},
                onExtensionErr: function(index, file) {
                    toastr.error(
                    '{{ translate('messages.please_only_input_png_or_jpg_type_file') }}', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                },
                onSizeErr: function(index, file) {
                    toastr.error('{{ translate('messages.file_size_too_big') }}', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            });
            $("#coba_driving_license_image").empty().spartanMultiImagePicker({
                fieldName: 'driving_license_image[]',
                maxCount: 5,
                rowHeight: '120px',
                groupClassName: 'col-6 spartan_item_wrapper size--sm',
                maxFileSize: '',
                placeholderImage: {
                    image: '{{ asset('public/assets/admin/img/400x400/img2.jpg') }}',
                    width: '100%'
                },
                dropFileLabel: "Drop Here",
                onAddRow: function(index, file) {},
                onRenderedPreview: function(index) {},
                onRemoveRow: function(index) {},
                onExtensionErr: function(index, file) {
                    toastr.error(
                    '{{ translate('messages.please_only_input_png_or_jpg_type_file') }}', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                },
                onSizeErr: function(index, file) {
                    toastr.error('{{ translate('messages.file_size_too_big') }}', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            });
            $("#coba_driver_license_image").empty().spartanMultiImagePicker({
                fieldName: 'driver_license_image[]',
                maxCount: 5,
                rowHeight: '120px',
                groupClassName: 'col-6 spartan_item_wrapper size--sm',
                maxFileSize: '',
                placeholderImage: {
                    image: '{{ asset('public/assets/admin/img/400x400/img2.jpg') }}',
                    width: '100%'
                },
                dropFileLabel: "Drop Here",
                onAddRow: function(index, file) {},
                onRenderedPreview: function(index) {},
                onRemoveRow: function(index) {},
                onExtensionErr: function(index, file) {
                    toastr.error(
                    '{{ translate('messages.please_only_input_png_or_jpg_type_file') }}', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                },
                onSizeErr: function(index, file) {
                    toastr.error('{{ translate('messages.file_size_too_big') }}', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            });
        })
    </script>
@endpush
