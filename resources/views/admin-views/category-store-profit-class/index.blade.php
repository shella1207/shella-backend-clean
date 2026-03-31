@extends('layouts.admin.app')
@section('title', 'Profit Class Relation')

@section('content')
<div class="content container-fluid">
    <div class="page-header">
        <div class="row align-items-center g-2">
            <h1 class="page-header-title">
                <span>
                    {{translate('messages.p_margin_class_relation')}}
                </span>
            </h1>
        </div>
    </div>
    <a href="{{ route('admin.category-store-profit-class.create') }}" class="btn btn-primary mb-3">Add New</a>
    <div class="card mb-3">
        <div class="card-body p-0">
            <div class="table-responsive datatable-custom">
                <table class="table table-borderless table-thead-bordered table-align-middle"
                data-hs-datatable-options='{
                "isResponsive": false,
                "isShowPaging": flase,
                "paging": false
                }'>
                    <thead class="thead-light">
                        <tr>
                            <th class="border-0 text-center">ID</th>
                            <th class="border-0">{{translate('messages.category')}}</th>
                            <th class="border-0">{{translate('messages.p_margin_class')}}</th>
                            <th class="border-0">{{translate('messages.stores')}}</th>
                            <th class="border-0 text-center">{{translate('messages.actions')}}</th>
                        </tr>
                    </thead>
                    <tbody id="table-div">
                        @foreach($mappings as $mapping)
                        <tr>
                            <td class="border-0 text-center">{{ $mapping->id}}</td>
                            <td class="border-0">{{ $mapping->category->name }}</td>
                            <td class="border-0">{{ $mapping->profitClass->name }}</td>
                            <td class="border-0">
                                @if ($mapping->all_stores)
                                    <span class="badge btn-primary">{{translate('messages.all_stores')}}</span>
                                    <button type="button" class="btn btn-sm" onclick="toggleStores(this)">
                                        <i class="tio-visible tio-sm border-0"></i>
                                    </button>
                                    <div class="store-names d-none">
                                        {{ App\Models\Store::whereHas('categories', function ($query) use ($mapping) {
                                            $query->where('categories.id', $mapping->category_id);
                                        })->pluck('name')->implode(', ') }}
                                    </div>
                                    <script>
                                        function toggleStores(button) {
                                            const storeNamesDiv = button.nextElementSibling;
                                            if (storeNamesDiv.classList.contains('d-none')) {
                                                storeNamesDiv.classList.remove('d-none');
                                                button.innerHTML = '<i class="tio-invisible tio-sm border-0"></i>';
                                            } else {
                                                storeNamesDiv.classList.add('d-none');
                                                button.innerHTML = '<i class="tio-visible tio-sm border-0"></i>';
                                            }
                                        }
                                    </script>
                                @else
                                    @foreach(App\Models\Store::whereIn('id', $mapping->store_ids)->get() as $store)
                                        {{ $store->name }}<br>
                                    @endforeach
                                @endif
                            </td>
                            <td>
                                <div class="btn--container justify-content-center d-flex gap-2">
                                    {{-- Edit Button --}}
                                    <a class="btn action-btn btn--primary btn-outline-primary"
                                       href="{{ route('admin.category-store-profit-class.edit', $mapping->id) }}">
                                        <i class="tio-edit"></i>
                                    </a>

                                    {{-- Delete Button --}}
                                    <form action="{{ route('admin.category-store-profit-class.destroy', $mapping->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this mapping?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn action-btn btn--danger btn-outline-danger">
                                            <i class="tio-delete"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
