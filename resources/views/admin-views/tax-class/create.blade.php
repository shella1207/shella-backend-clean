@extends('layouts.admin.app')
@section('title', 'Create Tax Class')

@section('content')
<div class="container">
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span>
                    {{translate('messages.tax_class')}}
                </span>
            </h1>
        </div>
    </div>
        <!-- End Page Header -->

    <div class="card">
        <div class="card-body">
            <form action="{{ route('admin.tax-class.store') }}" method="POST">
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
                <div class="col-sm-6 col-lg-3">
                    <div class="form-group mb-3">
                        <label class="input-label" for="store_id">{{ translate('messages.store') }}
                        <span class="form-label-secondary text-danger"
                        data-toggle="tooltip" data-placement="right"
                        data-original-title="{{ translate('messages.Required.')}}"> *
                        </span>
                        </label>
                        <select name="store_id" id="store_id"
                        data-placeholder="{{ translate('messages.select_store') }}"
                        class="js-data-example-ajax form-control" required>
                        <option value="" disabled selected>{{ translate('messages.select_store') }}</option>
                    </select>
                    </div>
                </div>
                <div class="col-auto">
                    <div class="row">
                        <div class="col-auto">
                            <div class="form-group mb-1">
                                <label class="form-label fw-bold" for="tax_cal">{{translate('messages.tax_cal')}}:</label>

                                <div class="form-check d-flex align-items-center">
                                    <input class="form-check-input me-2" type="radio" name="tax_cal" value="default" id="default" checked onchange="toggleTaxInput()">
                                    <label class="form-check-label" for="default">{{translate('messages.default')}}</label>
                                </div>

                                <div class="form-check d-flex align-items-center">
                                    <input class="form-check-input me-2" type="radio" name="tax_cal" value="on_p_margin" id="on_p_margin" onchange="toggleTaxInput()">
                                    <label class="form-check-label" for="on_p_margin">{{translate('messages.on_p_margin')}}</label>
                                </div>

                                <div class="form-check d-flex align-items-center">
                                    <input class="form-check-input me-2" type="radio" name="tax_cal" value="on_total_price" id="on_total_price" onchange="toggleTaxInput()">
                                    <label class="form-check-label" for="on_total_price">{{translate('messages.on_total_price')}}</label>
                                </div>

                                <div class="form-check d-flex align-items-center">
                                    <input class="form-check-input" type="radio" name="tax_cal" value="both" id="both" onchange="toggleTaxInput()">
                                    <label class="form-check-label" for="both">{{translate('messages.both')}}</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-2" id="taxPercentageInput" style="display: none;">
                            <label class="form-label fw-bold" for="tax">{{translate('messages.tax')}} (%)
                                <span class="form-label-secondary text-danger"
                                data-toggle="tooltip" data-placement="right"
                                data-original-title="{{ translate('messages.Required.')}}"> *
                                </span>
                            </label>
                            <input type="number" class="form-control" name="tax" id="tax" value="15" min="0" max="100">
                        </div>
                    </div>
                    <div class="small text-muted mb-3">
                        {{translate('messages.default_tax_note_cat')}}
                    </div>
                </div>
                {{-- Display or Hide the tax field if Default is not chosen  --}}
                <script>
                    function toggleTaxInput() {
                        const defaultOption = document.getElementById('default');
                        const taxInputDiv = document.getElementById('taxPercentageInput');
                        const taxInput = document.getElementById('tax');

                        if (defaultOption.checked) {
                            taxInputDiv.style.display = 'none';
                            taxInput.value = ""; // clear if needed
                        } else {
                            taxInputDiv.style.display = 'block';
                            if (!taxInput.value) taxInput.value = 15;
                        }
                    }
                </script>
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
        $('#store_id').select2({
            ajax: {
                url: '{{ url('/') }}/admin/store/get-stores',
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

