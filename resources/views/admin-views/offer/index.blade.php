@extends('layouts.admin.app')


@section('content')

    <div class="content container-fluid">
        <div class="page-header">
            <div class="row align-items-center">
                <h1 class="page-header-title text-capitalize m-0">
                    <span>
                        {{ translate('messages.offers') }}
                    </span>
                    <span class="badge badge-soft-dark ml-2">{{count($offers)}}</span>

                </h1>
            </div>
        </div>
        <div class="card">
            <div class="card-header py-1 border-0">
                <div class="btn--container justify-content-end mb-4">
                    <a href="{{ route('admin.offer.create') }}" class="btn btn--primary m-3"> {{ translate('messages.add_offer') }}</a>
                </div>
            </div>

            <div class="table-responsive datatable-custom">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th class="text-center">ID</th>
                                        <th>{{ translate('messages.reference_code') }}</th>
                                        <th>{{ translate('messages.name') }}</th>
                                        <th class="text-center">{{ translate('messages.date_range') }}</th>
                                        <th class="text-center">{{ translate('messages.discount') }}</th>
                                        <th class="text-center">{{ translate('messages.items') }}</th>
                                        <th class="text-center">{{ translate('messages.status') }}</th>
                                        <th class="text-center">{{ translate('messages.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($offers as $offer)
                                    <tr>
                                        <td class="text-center">{{ $offer->id }}</td>
                                        <td>
                                            <a class="text-primary font-weight-bold" href="{{ route('admin.offer.view', $offer->id) }}">
                                                {{ $offer->reference }}
                                            </a>
                                        </td>
                                        <td>
                                            <a class="text-dark" href="{{ route('admin.offer.view', $offer->id) }}">
                                                {{ $offer->name }}
                                            </a>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex flex-column">
                                                <small class="text-muted">Start: {{ $offer->start_date ? $offer->start_date->format('M d, Y') : 'None' }}</small>
                                                <small class="text-muted">End: {{ $offer->end_date ? $offer->end_date->format('M d, Y') : 'None' }}</small>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-soft-primary py-2 px-3">
                                                {{ $offer->discount_max }}%
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-soft-info py-2 px-3">
                                                {{ $offer->items_count }} items
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            @php
                                                $statusClass = [
                                                    'active' => 'success',
                                                    'upcoming' => 'warning',
                                                    'expired' => 'danger'
                                                ][$offer->status] ?? 'secondary';
                                            @endphp
                                            <span class="badge badge-{{ $statusClass }} py-2 px-3">
                                                {{ ucfirst($offer->status) }}
                                                @if($offer->status === 'active' && !$offer->start_date && !$offer->end_date)
                                                    <i class="tio-infinity ml-1" title="Permanent offer"></i>
                                                @endif
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a class="btn btn-sm btn-white" href="{{ route('admin.offer.edit', $offer->id) }}"
                                                data-toggle="tooltip" title="Edit">
                                                    <i class="tio-edit"></i>
                                                </a>
                                                <a class="btn btn-sm btn-white btn-delete" href="javascript:"
                                                data-id="{{ $offer->id }}"
                                                data-message="{{ translate('messages.Want_to_delete_this_offer') }}"
                                                data-toggle="tooltip" title="Delete">
                                                    <i class="tio-delete-outlined text-danger"></i>
                                                </a>
                                                <a class="btn btn-sm btn-white" href="{{ route('admin.offer.view', $offer->id) }}"
                                                data-toggle="tooltip" title="View Details">
                                                    <i class="tio-visible"></i>
                                                </a>
                                            </div>
                                            <form action="{{ route('admin.offer.destroy', $offer->id) }}"
                                                method="post" id="form-{{ $offer->id }}" class="d-none">
                                                @csrf @method('delete')
                                            </form>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('script_2')
<script>
$(document).ready(function() {
    // Initialize tooltips
    $('[data-toggle="tooltip"]').tooltip();

    // Delete confirmation
    $('.btn-delete').on('click', function() {
        const id = $(this).data('id');
        const message = $(this).data('message');

        Swal.fire({
            title: 'Are you sure?',
            text: message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#form-' + id).submit();
            }
        });
    });
});
</script>
@endpush
