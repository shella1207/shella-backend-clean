@extends('layouts.admin.app')

@section('title', 'Kitchen Categories Management')

@push('css_or_js')
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{ asset('public/assets/admin/img/category.png') }}" class="w--20" alt="">
                </span>
                <span>
                    Kitchen Categories Management
                </span>
            </h1>
        </div>
        <!-- End Page Header -->

        <!-- aziz: Tab navigation for modules 6, 7, 8, 9 🔥 -->
        <div class="card">
            <div class="card-header border-0">
                <ul class="nav nav-tabs border-0" role="tablist">
                    @foreach([6, 7, 8, 9] as $moduleId)
                        @php
                            $module = $modules[$moduleId] ?? null;
                            $moduleName = $module ? $module->module_name : "Module {$moduleId}";
                            $isActive = $loop->first;
                        @endphp
                        <li class="nav-item">
                            <a class="nav-link {{ $isActive ? 'active' : '' }}" 
                               id="module-{{ $moduleId }}-tab" 
                               data-toggle="tab" 
                               href="#module-{{ $moduleId }}" 
                               role="tab"
                               aria-controls="module-{{ $moduleId }}"
                               aria-selected="{{ $isActive ? 'true' : 'false' }}">
                                {{ $moduleName }} ({{ $categoriesByModule[$moduleId]->count() ?? 0 }})
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="card-body">
                <!-- Tab panes -->
                <div class="tab-content">
                    @foreach([6, 7, 8, 9] as $moduleId)
                        @php
                            $module = $modules[$moduleId] ?? null;
                            $categories = $categoriesByModule[$moduleId] ?? collect();
                            $isActive = $loop->first;
                        @endphp
                        <div class="tab-pane fade {{ $isActive ? 'show active' : '' }}" 
                             id="module-{{ $moduleId }}" 
                             role="tabpanel"
                             aria-labelledby="module-{{ $moduleId }}-tab">
                            
                            @if($categories->count() > 0)
                                <div class="table-responsive datatable-custom">
                                    <table class="table table-borderless table-thead-bordered table-align-middle">
                                        <thead class="thead-light">
                                            <tr>
                                                <th class="border-0">{{ translate('sl') }}</th>
                                                <th class="border-0">{{ translate('messages.id') }}</th>
                                                <th class="border-0">{{ translate('messages.image') }}</th>
                                                <th class="border-0 w--1">{{ translate('messages.name') }}</th>
                                                <th class="border-0 text-center">{{ translate('messages.stores') }}</th>
                                                <th class="border-0 text-center">{{ translate('messages.status') }}</th>
                                                <th class="border-0 text-center">{{ translate('messages.featured') }}</th>
                                                <th class="border-0 text-center">{{ translate('messages.priority') }}</th>
                                                <th class="border-0 text-center">{{ translate('messages.action') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($categories as $key => $category)
                                                <tr>
                                                    <td>{{ $key + 1 }}</td>
                                                    <td>{{ $category->id }}</td>
                                                    <td>
                                                        <img src="{{ $category->image_full_url }}" 
                                                             alt="{{ $category->name }}"
                                                             class="img--60 rounded"
                                                             onerror="this.src='{{ asset('public/assets/admin/img/upload-img.png') }}'">
                                                    </td>
                                                    <td>
                                                        <span class="d-block font-size-sm text-body">
                                                            {{ Str::limit($category->name, 30, '...') }}
                                                        </span>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge badge-soft-info">
                                                            {{ $category->stores_count ?? $category->stores->count() }}
                                                        </span>
                                                    </td>
                                                    <td class="text-center">
                                                        <label class="toggle-switch toggle-switch-sm" 
                                                               for="statusCheckbox{{ $category->id }}_{{ $moduleId }}">
                                                            <input type="checkbox" 
                                                                   data-url="{{ route('admin.category.status', [$category->id, $category->status ? 0 : 1]) }}" 
                                                                   class="toggle-switch-input redirect-url" 
                                                                   id="statusCheckbox{{ $category->id }}_{{ $moduleId }}" 
                                                                   {{ $category->status ? 'checked' : '' }}>
                                                            <span class="toggle-switch-label mx-auto">
                                                                <span class="toggle-switch-indicator"></span>
                                                            </span>
                                                        </label>
                                                    </td>
                                                    <td class="text-center">
                                                        <label class="toggle-switch toggle-switch-sm" 
                                                               for="featuredCheckbox{{ $category->id }}_{{ $moduleId }}">
                                                            <input type="checkbox" 
                                                                   data-url="{{ route('admin.category.featured', [$category->id, $category->featured ? 0 : 1]) }}" 
                                                                   class="toggle-switch-input redirect-url" 
                                                                   id="featuredCheckbox{{ $category->id }}_{{ $moduleId }}" 
                                                                   {{ $category->featured ? 'checked' : '' }}>
                                                            <span class="toggle-switch-label mx-auto">
                                                                <span class="toggle-switch-indicator"></span>
                                                            </span>
                                                        </label>
                                                    </td>
                                                    <td class="text-center">
                                                        <form action="{{ route('admin.category.priority', $category->id) }}" 
                                                              class="priority-form">
                                                            <select name="priority" 
                                                                    class="form-control form--control-select priority-select mx-auto {{ $category->priority == 0 ? 'text-title' : '' }} {{ $category->priority == 1 ? 'text-info' : '' }} {{ $category->priority == 2 ? 'text-success' : '' }}">
                                                                <option value="0" class="text--title" {{ $category->priority == 0 ? 'selected' : '' }}>
                                                                    {{ translate('messages.normal') }}
                                                                </option>
                                                                <option value="1" class="text--title" {{ $category->priority == 1 ? 'selected' : '' }}>
                                                                    {{ translate('messages.medium') }}
                                                                </option>
                                                                <option value="2" class="text--title" {{ $category->priority == 2 ? 'selected' : '' }}>
                                                                    {{ translate('messages.high') }}
                                                                </option>
                                                            </select>
                                                        </form>
                                                    </td>
                                                    <td>
                                                        <div class="btn--container justify-content-center">
                                                            <a class="btn action-btn btn--primary btn-outline-primary"
                                                               href="{{ route('admin.category.edit', [$category->id]) }}"
                                                               title="{{ translate('messages.edit_category') }}">
                                                                <i class="tio-edit"></i>
                                                            </a>
                                                            <a class="btn action-btn btn--danger btn-outline-danger form-alert"
                                                               href="javascript:" 
                                                               data-id="category-{{ $category->id }}_{{ $moduleId }}"
                                                               data-message="{{ translate('Want to delete this category') }}"
                                                               title="{{ translate('messages.delete_category') }}">
                                                                <i class="tio-delete-outlined"></i>
                                                            </a>
                                                            <form action="{{ route('admin.category.delete', [$category->id]) }}"
                                                                  method="post" 
                                                                  id="category-{{ $category->id }}_{{ $moduleId }}">
                                                                @csrf @method('delete')
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="empty--data">
                                    <img src="{{ asset('/public/assets/admin/svg/illustrations/sorry.svg') }}" alt="public">
                                    <h5>
                                        {{ translate('no_data_found') }}
                                    </h5>
                                    <p class="text-muted">
                                        No kitchen categories found for this module
                                    </p>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

@endsection

@push('script_2')
    <script>
        "use strict";
        
        // aziz: Handle priority change submission 🔥
        $('.priority-form select').on('change', function() {
            $(this).closest('form').submit();
        });
    </script>
@endpush

