@extends('layouts.admin.app')
@section('title', 'Edit Tax Class')

@section('content')
<div class="container">
    <!-- Page Header -->
    <div class="content container-fluid">
        <div class="page-header">
            <h1 class="page-header-title">
                <span>
                    {{translate('messages.edt_tax_class')}}
                </span>
            </h1>
        </div>
    </div>
    <!-- End Page Header -->
    <div class="card">
        <div class="card-body">
            <form action="{{ route('admin.tax-class.update', $taxClass->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="col-sm-6 col-lg-3">
                    <div class="form-group mb-3">
                        <label>Name/Reference
                            <span class="form-label-secondary text-danger"
                            data-toggle="tooltip" data-placement="right"
                            data-original-title="{{ translate('messages.Required.')}}"> *
                            </span>
                        </label>
                        <input type="text" name="name" class="form-control" value="{{ $taxClass->name }}" required>
                    </div>
                </div>
                {{-- <div class="col-sm-6 col-lg-3">
                    <div class="form-group mb-3">
                        <label>Tax
                            <span class="form-label-secondary text-danger"
                            data-toggle="tooltip" data-placement="right"
                            data-original-title="{{ translate('messages.Required.')}}"> *
                            </span>
                        </label>
                        <input type="number" step="0.01" min="0.00" max="99.99" name="tax" class="form-control" value="{{ $taxClass->tax }}" required>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="form-group mb-3">
                        <label>Tax Calculation
                            <span class="form-label-secondary text-danger"
                            data-toggle="tooltip" data-placement="right"
                            data-original-title="{{ translate('messages.Required.')}}"> *
                            </span>
                        </label>
                        <input type="text" name="tax_cal" class="form-control" value="{{ $taxClass->tax_cal }}" required>
                    </div>
                </div> --}}
                <div class="row">
                    <div class="col-auto">
                        <div class="form-group">
                            <label class="form-label fw-bold" for="tax_cal">{{ translate('messages.tax_cal') }}:</label>

                            <div class="form-check d-flex align-items-center">
                                <input class="form-check-input me-2" type="radio" name="tax_cal" value="default" id="default" onchange="toggleTaxInput()"
                                {{ old('tax_cal', $taxClass['tax_cal'] ?? '') === 'default' ? 'checked' : '' }}>
                                <label class="form-check-label" for="default">{{translate('messages.default')}}</label>
                            </div>

                            <div class="form-check d-flex align-items-center">
                                <input class="form-check-input me-2" type="radio" name="tax_cal" value="on_p_margin" id="on_p_margin" onchange="toggleTaxInput()"
                                {{ old('tax_cal', $taxClass['tax_cal'] ?? '') === 'on_p_margin' ? 'checked' : '' }}>
                                <label class="form-check-label" for="on_p_margin">{{translate('messages.on_p_margin')}}</label>
                            </div>

                            <div class="form-check d-flex align-items-center">
                                <input class="form-check-input me-2" type="radio" name="tax_cal" value="on_total_price" id="on_total_price" onchange="toggleTaxInput()"
                                {{ old('tax_cal', $taxClass['tax_cal'] ?? '') === 'on_total_price' ? 'checked' : '' }}>
                                <label class="form-check-label" for="on_total_price">{{translate('messages.on_total_price')}}</label>
                            </div>

                            <div class="form-check d-flex align-items-center">
                                <input class="form-check-input me-2" type="radio" name="tax_cal" value="both" id="both" onchange="toggleTaxInput()"
                                {{ old('tax_cal', $taxClass['tax_cal'] ?? '') === 'both' ? 'checked' : '' }}>
                                <label class="form-check-label" for="both">{{translate('messages.both')}}</label>
                            </div>
                        </div>
                    </div>
                    @php
                        $selectedTaxCal = old('tax_cal', $taxClass['tax_cal'] ?? 'default');
                        $taxValue = $selectedTaxCal === 'default' ? $taxClass->store?->tax : $taxClass->tax;
                    @endphp
                    <!-- Tax Input Field -->
                    <div class="col-sm-3 col-6" id="taxPercentageInput">
                        <label class="form-label fw-bold" for="tax">{{translate('messages.tax')}} (%)
                            <span class="form-label-secondary text-danger"
                            data-toggle="tooltip" data-placement="right"
                            data-original-title="{{ translate('messages.Required.')}}"> *
                            </span>
                        </label>
                        <input type="number" class="form-control" name="tax" id="tax"
                        value="{{ old('tax', $taxClass->tax) }}" min="0" max="100" required>
                    </div>
                        <div class="small text-muted mt-1 md-1">
                            {{translate('messages.default_tax_note_cat')}}
                        </div>
                    </div>
                    <script>
                        function toggleTaxInput() {
                            let taxInput = document.getElementById("tax");

                            // Get the checked radio button value
                            let selectedValue = document.querySelector('input[name="tax_cal"]:checked')?.value;

                            // Default and category tax values from Blade template
                            let defaultTax = {{ $taxClass->store?->tax }};
                            let categoryTax = {{ $taxClass->tax }};

                            // Update tax input based on selected radio button
                            if (selectedValue === "default") {
                                taxInput.value = defaultTax;
                                taxInput.readOnly = true;
                            } else {
                                taxInput.value = categoryTax;
                                taxInput.readOnly = false;
                            }
                        }

                        // Run the function on page load to handle pre-selected values
                        document.addEventListener("DOMContentLoaded", toggleTaxInput);
                    </script>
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
                            @foreach($stores as $store)
                                <option value="{{ $store->id }}" @if($taxClass->store_id == $store->id) selected @endif>{{ $store->name }}</option>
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
