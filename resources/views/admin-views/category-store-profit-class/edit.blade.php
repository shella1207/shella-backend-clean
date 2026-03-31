@extends('layouts.admin.app')
@section('title', 'Edit Profit Class Relation')

@section('content')
<div class="content container-fluid">
    <div class="page-header">
        <h1 class="page-header-title">
            <span>{{translate('messages.edit_p_margin_class_relation')}}</span>
        </h1>
    </div>
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.category-store-profit-class.update', $mapping->id) }}">
                @csrf
                @method('PUT')

                <div class="col-sm-8 col-lg-5">
                    <div class="form-group mb-3">
                        <input type="hidden" id="category_id" name="category_id" class="form-control" value="{{ $mapping->category->id }}">
                        <input type="text" id="category_name" class="form-control" value="{{ $mapping->category->name }}" readonly>
                    </div>
                </div>

                <div class="col-sm-8 col-lg-5">
                    <div id="profit_class_group" class="form-group mb-3" style="display:block;">
                        <label class="input-label" for="profit_class_id">
                            {{translate('messages.p_margin_class')}}
                            <span class="form-label-secondary text-danger" data-toggle="tooltip"
                                data-placement="right" data-original-title="{{ translate('messages.Required.') }}"> *</span>
                        </label>
                        <select id="profit_class_id" name="profit_class_id" class="form-control js-data-example-ajax" required>
                            @if($mapping->profitClass)
                                <option value="{{ $mapping->profitClass->id }}" selected>{{ $mapping->profitClass->name }}</option>
                            @endif
                        </select>
                    </div>
                </div>

                <div class="col-sm-8 col-lg-5">
                    <div id="store_group" class="form-group mb-3" style="display:block;">
                        <div id="store_selection" class="mb-3" @if($mapping->all_stores) style="display: none;" @endif>
                            <label class="input-label" for="store_ids">
                                {{translate('messages.store')}}
                                <span class="form-label-secondary text-danger" data-toggle="tooltip"
                                    data-placement="right" data-original-title="{{ translate('messages.Required.') }}"> *</span>
                            </label>
                            <select id="store_ids" name="store_ids[]" class="js-data-example-ajax form-control"
                                data-placeholder="Select Store" multiple>
                                @foreach(\App\Models\Store::whereIn('id', $mapping->store_ids ?? [])->get() as $store)
                                    <option value="{{ $store->id }}" selected>{{ $store->name }}</option>
                                @endforeach
                            </select>
                            @foreach($old_stores as $storeId)
                                <input type="hidden" name="old_stores[]" value="{{ $storeId }}">
                            @endforeach
                        </div>
                        <div class="form-group mb-3">
                            <div class="form-check">
                                <input type="hidden" name="all_stores" value="0">
                                <input type="checkbox" class="form-check-input" id="all_stores" name="all_stores" value="1"
                                    {{ $mapping->all_stores ? 'checked' : '' }}>
                                <label class="form-check-label" for="all_stores">
                                    {{translate('messages.all_stores')}}
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="btn--container justify-content-end mt-3">
                    <button type="submit" class="btn btn--primary">{{ translate('messages.update') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('script_2')
    <script>
        $(document).ready(function () {

        var categoryId = $('#category_id').val();
        $('#profit_class_id').select2({
            ajax: {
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
            }
        });

        $('#store_ids').select2({
            ajax: {
                url: '/admin/store/get-stores-by-cat/' + categoryId,
                dataType: 'json',
                data: function (params) {
                    return {
                        q: params.term // search term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });


        $('#all_stores').change(function () {
            if ($(this).is(':checked')) {
                $('#store_selection').hide();
                $('#store_ids').val(null).trigger('change');
            } else {
                if ($('#category_id').val()) {
                    $('#store_selection').show();
                }
            }
        });
    });
    </script>
@endpush
