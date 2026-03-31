@extends('layouts.admin.app')
@section('title', 'Add Profit Class Relation')

@section('content')
    <div class="content container-fluid">
        <div class="page-header">
            <h1 class="page-header-title">
                <span>
                    {{translate('messages.add_p_margin_class_relation')}}
                </span>
            </h1>
        </div>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.category-store-profit-class.store') }}">
                    @csrf
                    <div class="col-sm-8 col-lg-5">
                        <div class="form-group mb-3">
                            <label class="input-label"
                                for="category_id">{{ translate('messages.category') }}<span class="form-label-secondary text-danger"
                                data-toggle="tooltip" data-placement="right"
                                data-original-title="{{ translate('messages.Required.')}}"> *
                                </span></label>
                            <select name="category_id" id="category_id" data-placeholder="{{ translate('messages.select_category') }}"
                                class="js-data-example-ajax form-control">
                            </select>
                        </div>
                    </div>
                    <div class="col-sm-8 col-lg-5">
                        <div id="profit_class_group" class="form-group mb-3" style="display:none;">
                            <label class="input-lable" for="profit_class_id">
                                {{translate('messages.p_margin_class')}}
                                <span class="form-label-secondary text-danger"
                                data-toggle="tooltip" data-placement="right"
                                data-original-title="{{ translate('messages.Required.')}}"> *
                                </span>
                            </label>
                            <select id="profit_class_id" name="profit_class_id" data-placeholder="Select Profit Class"
                                class="js-data-example-ajax form-control" required>
                            </select>
                        </div>
                    </div>
                    <div class="col-sm-8 col-lg-5">
                        <div id="store_group" class="form-group mb-3" style="display:none;">
                            <div id="store_selection" class="mb-3">
                                <label class="input-label" for="store_ids">
                                    {{translate('messages.store')}}
                                    <span class="form-label-secondary text-danger"
                                    data-toggle="tooltip" data-placement="right"
                                    data-original-title="{{ translate('messages.Required.')}}"> *
                                    </span>
                                </label>
                                <select id="store_ids" name="store_ids[]" class="js-data-example-ajax form-control"
                                    data-placeholder="Select Store" multiple>
                                </select>
                            </div>
                            <div class="form-group mb-3">
                                <div class="form-check">
                                    <input type="hidden" name="all_stores" value="0">
                                    <input type="checkbox" class="form-check-input" id="all_stores" name="all_stores" value="1">
                                    <label class="form-check-label" for="all_stores">
                                        {{translate('messages.all_stores')}}
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="btn--container justify-content-end mt-3">
                        <button type="submit" class="btn btn--primary">{{translate('messages.add')}}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
@push('script_2')
<script src="{{ asset('public/assets/admin') }}/js/tags-input.min.js"></script>
<script src="{{ asset('public/assets/admin/js/spartan-multi-image-picker.js') }}"></script>
<script src="{{asset('public/assets/admin')}}/js/view-pages/product-index.js"></script>
<script>
$(document).ready(function () {
    $('#category_id').select2({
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
            },
        }
    });

    // Initialize the other two selects as empty Select2 dropdowns
    $('#profit_class_id').select2({
        placeholder: "Select Profit Class",
        allowClear: true,
        width: '100%'
    });

    $('#store_ids').select2({
        placeholder: "Select Store",
        allowClear: true,
        width: '100%'
    });

    // On category change: load profit classes
    $('#category_id').change(function () {
        var categoryId = $(this).val();

        if (categoryId) {
            $('#profit_class_group').show();

            $.ajax({
                url: '/admin/item/get-profit-classes/' + categoryId,
                type: 'GET',
                success: function (data) {
                    var profitClassSelect = $('#profit_class_id');
                    profitClassSelect.empty();

                    data.forEach(function (profitClass) {
                        profitClassSelect.append('<option value="' + profitClass.id + '">' + profitClass.name + '</option>');
                    });

                    profitClassSelect.select2({
                        placeholder: "Select Profit Class",
                        allowClear: true,
                        width: '100%'
                    });
                }
            });

            // Show store group and load stores
            $('#store_group').show();

            $.ajax({
                url: '/admin/store/get-stores-by-cat/' + categoryId,
                type: 'GET',
                success: function (data) {
                    var storeSelect = $('#store_ids');
                    storeSelect.empty();

                    data.forEach(function (store) {
                        storeSelect.append(
                            $('<option>', {
                                value: store.id,
                                text: store.text
                            })
                        );
                    });

                    storeSelect.select2({
                        placeholder: "Select Store",
                        allowClear: true,
                        width: '100%'
                    });
                }
            });
        } else {
            $('#profit_class_group').hide();
            $('#store_group').hide();
        }
    });

    $('#all_stores').change(function () {
    if ($(this).is(':checked')) {
        // Hide store selector and clear its value
        $('#store_selection').hide();
        $('#store_ids').val(null).trigger('change'); // Clear Select2 selection
    } else {
        // Show the store selector if category is selected
        if ($('#category_id').val()) {
            $('#store_selection').show();
        }
    }
    });
});

</script>
@endpush
