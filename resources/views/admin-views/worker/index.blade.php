@extends('layouts.admin.app')

@section('title', translate('messages.add_new_worker'))

@section('content')
    <div class="content container-fluid p-0">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{asset('/assets/admin/img/worker.png')}}" class="w--26" alt="">
                </span>
                <span>
                    {{translate('messages.add_new_worker')}}
                </span>
            </h1>
        </div>
        <!-- End Page Header -->
        <form action="{{route('admin.workers.store')}}" method="post" enctype="multipart/form-data" class="js-validate">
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
                                        <label class="input-label" for="last_name">{{translate('messages.last_name')}}</label>
                                        <input type="text" name="last_name" id="last_name" class="form-control" placeholder="{{translate('messages.last_name')}}" required>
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
                                        <label class="input-label" for="driver_type">{{translate('messages.driver_type')}}</label>
                                        <select name="driver_type" id="driver_type" class="form-control" required>
                                            <option value="car">{{translate('messages.car')}}</option>
                                            <option value="bike">{{translate('messages.bike')}}</option>
                                            <option value="truck">{{translate('messages.truck')}}</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="input-label" for="area">{{translate('messages.area')}}</label>
                                        <input type="text" name="area" id="area" class="form-control" placeholder="{{translate('messages.area')}}" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="input-label" for="vehicle_type">{{translate('messages.vehicle_type')}}</label>
                                        <input type="text" name="vehicle_type" id="vehicle_type" class="form-control" placeholder="{{translate('messages.vehicle_type')}}" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="input-label" for="id_type">{{translate('messages.id_type')}}</label>
                                        <select name="id_type" id="id_type" class="form-control" required>
                                            <option value="national_id">{{translate('messages.national_id')}}</option>
                                            <option value="passport">{{translate('messages.passport')}}</option>
                                            <option value="driving_license">{{translate('messages.driving_license')}}</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="input-label" for="id_number">{{translate('messages.id_number')}}</label>
                                        <input type="text" name="id_number" id="id_number" class="form-control" placeholder="{{translate('messages.id_number')}}" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="input-label" for="id_image">{{translate('messages.id_image')}}</label>
                                        <input type="file" name="id_image" id="id_image" class="form-control" accept="image/*">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="input-label" for="status">{{translate('messages.status')}}</label>
                                        <select name="status" id="status" class="form-control">
                                            <option value="1">{{translate('messages.active')}}</option>
                                            <option value="0">{{translate('messages.inactive')}}</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="input-label" for="module_id">{{translate('messages.module')}}</label>
                                        <select name="module_id" id="module_id" class="form-control">
                                            @foreach($modules as $module)
                                                <option value="{{$module->id}}">{{$module->module_name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="input-label" for="zone_id">{{translate('messages.zone')}}</label>
                                        <select name="zone_id" id="zone_id" class="form-control">
                                            @foreach($zones as $zone)
                                                <option value="{{$zone->id}}">{{$zone->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-12 mt-3">
                <div class="btn--container justify-content-end">
                    <button type="reset" id="reset_btn" class="btn btn--reset">{{translate('messages.reset')}}</button>
                    <button type="submit" class="btn btn--primary">{{translate('messages.submit')}}</button>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('script_2')
    <script>
        $(document).on('ready', function () {
            // أي أكواد JavaScript إضافية يمكن إضافتها هنا
        });
    </script>
@endpush
