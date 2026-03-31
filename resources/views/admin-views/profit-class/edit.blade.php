@extends('layouts.admin.app')
@section('title', 'Edit Profit Class')

@section('content')
<div class="container">
    <!-- Page Header -->
    <div class="content container-fluid">
        <div class="page-header">
            <h1 class="page-header-title">
                <span>
                    {{translate('messages.edit_p_margin_class')}}
                </span>
            </h1>
        </div>
    </div>
    <!-- End Page Header -->
    <div class="card">
        <div class="card-body">
            <form action="{{ route('admin.profit-class.update', $profitClass->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="col-sm-6 col-lg-3">
                    <div class="form-group mb-3">
                        <label>{{translate('messages.name_reference')}}
                            <span class="form-label-secondary text-danger"
                            data-toggle="tooltip" data-placement="right"
                            data-original-title="{{ translate('messages.Required.')}}"> *
                            </span>
                        </label>
                        <input type="text" name="name" class="form-control" value="{{ $profitClass->name }}" required>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="form-group mb-3">
                        <label>{{translate('messages.p_margin')}} (%)
                            <span class="form-label-secondary text-danger"
                            data-toggle="tooltip" data-placement="right"
                            data-original-title="{{ translate('messages.Required.')}}"> *
                            </span>
                        </label>
                        <input type="number" step="0.01" name="p_margin" class="form-control" value="{{ $profitClass->p_margin }}" required>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="form-group mb-3">
                        @foreach ($profitClass->categories as $category)
                            <input type="hidden" name="old_category_ids[]" value="{{$category->id}}">
                        @endforeach
                        <label class="input-label" for="category_ids">{{translate('messages.category')}}
                        <span class="form-label-secondary text-danger"
                        data-toggle="tooltip" data-placement="right"
                        data-original-title="{{ translate('messages.Required.')}}"> *
                        </span>
                        </label>
                        <select name="category_ids[]" id="category_ids"
                        data-placeholder="Select Category"
                        class="js-data-example-ajax form-control" required multiple>
                        @foreach ($profitClass->categories as $category)
                            <option value="{{$category->id}}" selected>{{$category->name}}</option>
                        @endforeach
                    </select>
                    </div>
                </div>
                <div class="btn--container justify-content-end mt-3">
                    <button type="submit" class="btn btn--primary">{{translate('messages.update')}}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@push('script_2')
    <script src="{{ asset('public/assets/admin') }}/js/view-pages/category-index.js"></script>
    <script>
        "use strict";
        $('.location-reload-to-category').on('click', function() {
            const url = $(this).data('url');
            let nurl = new URL(url);
            nurl.searchParams.delete('search');
            location.href = nurl;
        });

        $("#customFileEg1").change(function() {
            readURL(this);
            $('#viewer').show(1000)
        });
        $('#reset_btn').click(function() {
            $('#exampleFormControlSelect1').val(null).trigger('change');
            $('#viewer').attr('src', "{{ asset('public/assets/admin/img/upload-img.png') }}");
        })
        $('#category_ids').select2({
            ajax: {
                url: '{{ url('/') }}/admin/item/get-categories?parent_id=0',
                data: function(params) {
                    return {
                        q: params.term,
                        page: params.page,
                        module_id: {{ Config::get('module.current_module_id') }},
                    };
                },
                processResults: function(data) {
                    return {
                        results: data
                    };
                }
            }
        });
    </script>
@endpush
