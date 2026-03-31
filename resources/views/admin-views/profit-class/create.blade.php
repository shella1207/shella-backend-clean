@extends('layouts.admin.app')
@section('title', 'Create Profit Class')

@section('content')
<div class="container">
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span>
                    {{translate('messages.add_p_margin_class')}}
                </span>
            </h1>
        </div>
    </div>
        <!-- End Page Header -->

    <div class="card">
        <div class="card-body">
            <form action="{{ route('admin.profit-class.store') }}" method="POST">
                @csrf
                <div class="col-sm-6 col-lg-3 mb-3">
                    <div class="form-group">
                        <label class="input-label">{{translate('messages.name_reference')}}
                            <span class="form-label-secondary text-danger"
                                data-toggle="tooltip" data-placement="right"
                                data-original-title="{{ translate('messages.Required.')}}"> *
                            </span>
                        </label>
                    </div>
                    <input type="text" step="0.01" name="name" class="form-control" required>
                </div>
                <div class="col-sm-6 col-lg-3 mb-3">
                    <div class="form-group">
                        <label class="input-label">{{translate('messages.p_margin')}} (%)
                            <span class="form-label-secondary text-danger"
                                data-toggle="tooltip" data-placement="right"
                                data-original-title="{{ translate('messages.Required.')}}"> *
                            </span>
                        </label>
                    </div>
                    <input type="number" name="p_margin" class="form-control" required>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="form-group mb-3">
                        <label class="input-label" for="category_ids">{{translate('messages.category')}}
                        <span class="form-label-secondary text-danger"
                        data-toggle="tooltip" data-placement="right"
                        data-original-title="{{ translate('messages.Required.')}}"> *
                        </span>
                        </label>
                        <select name="category_ids[]" id="category_ids"
                        data-placeholder="Select Category"
                        class="js-data-example-ajax form-control" required multiple>
                    </select>
                    </div>
                </div>
                <div class="btn--container justify-content-end mt-3">
                    <button type="reset" id="reset_btn" class="btn btn--reset">{{translate('messages.reset')}}</button>
                    <button type="submit" class="btn btn--primary">{{isset($category)?translate('messages.update'):translate('messages.add')}}</button>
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
