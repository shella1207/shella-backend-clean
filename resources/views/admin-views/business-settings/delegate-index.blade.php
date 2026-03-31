@extends('layouts.admin.app')

@section('title', translate('messages.delegate_settings'))

@push('css_or_js')
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title mr-3">
                <span class="page-header-icon">
                    <img src="{{ asset('public/assets/admin/img/business.png') }}" class="w--26" alt="">
                </span>
                <span>
                    {{ translate('business_setup') }}
                </span>
            </h1>

            @include('admin-views.business-settings.partials.nav-menu')

        </div>
        <!-- Page Header -->





        <form action="{{ route('admin.users.delegates.update-settings') }}" method="post" enctype="multipart/form-data"
            id="update-settings">
            @csrf

            <div class="row g-3">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header card-header-shadow">
                            <h5 class="card-title d-flex align-items-center">
                                <img src="{{ asset('/public/assets/admin/img/ic_round-campaign.png') }}" alt=""
                                    class="card-header-icon align-self-center mr-1">
                                <span>
                                    {{ translate('delegate_Setup') }}
                                </span>
                                <span class="input-label-secondary" data-toggle="tooltip" data-placement="right"
                                    data-original-title="{{ translate('delegate_Setup') }}"><img
                                        src="{{ asset('/public/assets/admin/img/info-circle.svg') }}"
                                        alt="{{ translate('delegate_Setup') }}"></span>
                            </h5>
                        </div>
                    </div>

                    <div class="card mt-2">
                        <div class="card-header card-header-shadow">
                            <h5 class="card-title d-flex align-items-center">
                                <img src="{{ asset('/public/assets/admin/img/info-circle.svg') }}" alt=""
                                    class="card-header-icon align-self-center mr-1">
                                <span>{{ translate('delegate_badge_Settings') }}</span>
                            </h5>
                        </div>

                        <div class="card-body">
                            <div class="row g-4">
                                <!-- معاينة الصورة -->
                                <div class="col-md-4">
                                    <label
                                        class="input-label d-block mb-2">{{ translate('Current Badge Preview') }}</label>
                                    <div class="border rounded shadow-sm p-2 text-center">
                                        @if (!empty($data['delegate_badge_background']))
                                            <img src="{{ asset('storage/app/public/' . $data['delegate_badge_background']) }}"
                                                alt="Badge Background"
                                                style="max-width: 100%; height: auto; border-radius: 8px;">
                                        @else
                                            <div class="text-muted py-5">{{ translate('No Image Uploaded') }}</div>
                                        @endif
                                    </div>
                                </div>

                                <!-- الحقول -->
                                <div class="col-md-8">
                                    <div class="row g-3">
                                        <!-- Badge Width -->
                                        <div class="col-sm-6">
                                            <div class="form-group mb-0">
                                                <label class="input-label"
                                                    for="delegate_badge_width">{{ translate('Badge Width (cm)') }}</label>
                                                <input type="number" class="form-control" name="delegate_badge_width"
                                                    id="delegate_badge_width" min="0" step="1"
                                                    value="{{ $data['delegate_badge_width'] ?? '8' }}">
                                            </div>
                                        </div>

                                        <!-- Badge Height -->
                                        <div class="col-sm-6">
                                            <div class="form-group mb-0">
                                                <label class="input-label"
                                                    for="delegate_badge_height">{{ translate('Badge Height (cm)') }}</label>
                                                <input type="number" class="form-control" name="delegate_badge_height"
                                                    id="delegate_badge_height" min="0" step="1"
                                                    value="{{ $data['delegate_badge_height'] ?? '14' }}">
                                            </div>
                                        </div>

                                        <!-- Delegate Title -->
                                        <div class="col-sm-12">
                                            <div class="form-group mb-0">
                                                <label class="input-label"
                                                    for="delegate_badge_title">{{ translate('Delegate Title') }}</label>
                                                <input type="text" class="form-control" name="delegate_badge_title"
                                                    id="delegate_badge_title"
                                                    value="{{ $data['delegate_badge_title'] ?? '' }}">
                                            </div>
                                        </div>

                                        <!-- Badge Background Upload -->
                                        <div class="col-sm-12">
                                            <div class="form-group mb-0">
                                                <label class="input-label"
                                                    for="delegate_badge_background">{{ translate('Upload New Background') }}</label>
                                                <input type="file" class="form-control" name="delegate_badge_background"
                                                    id="delegate_badge_background" accept="image/*">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>




                    <div class="col-lg-12">
                        <div class="btn--container justify-content-end mt-3">
                            <button type="reset" id="reset_btn"
                                class="btn btn--reset location-reload">{{ translate('reset') }}</button>
                            <button type="submit" id="submit"
                                class="btn btn--primary">{{ translate('Save Information') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <!-- End Table -->
    </div>
@endsection

@push('script_2')
    <script></script>
@endpush
