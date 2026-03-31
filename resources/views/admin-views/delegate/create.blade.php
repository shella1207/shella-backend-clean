@extends('layouts.admin.app')

@section('title', translate('messages.add_delegate'))

@push('css_or_js')
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title mr-3">
                <span class="page-header-icon">
                    <img src="{{ asset('/public/assets/admin/img/money.png') }}" class="w--26" alt="">
                </span>
                <span>
                    {{ translate('messages.add_delegate') }}
                </span>
            </h1>
        </div>
        <!-- Page Header -->
        <div class="card gx-2 gx-lg-3">
            <div class="card-body">
                <form action="{{ route('admin.users.delegates.store') }}" method="post" enctype="multipart/form-data"
                    id="add_delegate">
                    @csrf
                    <div class="row">
                        <div class="col-sm-6 col-12">
                            <div class="form-group">
                                <label class="input-label" for="customer">{{ translate('messages.customer') }}
                                    <span class="form-label-secondary text-danger" data-toggle="tooltip"
                                        data-placement="right" data-original-title="{{ translate('messages.Required.') }}">
                                        *
                                    </span>
                                </label>
                                <select id='user_id' name="user_id"
                                    data-placeholder="{{ translate('messages.select_customer_by_name_or_phone') }}"
                                    class="js-select2-custom form-control" required>
                                    @foreach ($users as $user )
                                        <option value="{{ $user->id }}">{{ $user->f_name ." ". $user->l_name }} </option>
                                        
                                    @endforeach

                                </select>
                            </div>
                        </div>
                       
                    </div>
                    <div class="btn--container justify-content-end">
                       
                        <button type="submit" id="submit"
                            class="btn btn--primary">{{ translate('messages.submit') }}</button>
                    </div>
                </form>
            </div>
            <!-- End Table -->
        </div>
    </div>

@endsection

@push('script_2')
    <script>
        $(document).on('ready', function() {
            // INITIALIZATION OF DATATABLES
            // =======================================================
            var datatable = $.HSCore.components.HSDatatables.init($('#columnSearchDatatable'));

            $('#column1_search').on('keyup', function() {
                datatable
                    .columns(1)
                    .search(this.value)
                    .draw();
            });


            $('#column3_search').on('change', function() {
                datatable
                    .columns(2)
                    .search(this.value)
                    .draw();
            });


            // INITIALIZATION OF SELECT2
            // =======================================================
            $('.js-select2-custom').each(function() {
                var select2 = $.HSCore.components.HSSelect2.init($(this));
            });
        });
    </script>

    <script>
        $('#add_delegate').on('submit', function(e) {

            e.preventDefault();
            var formData = new FormData(this);

            Swal.fire({
                title: '{{ translate('messages.are_you_sure') }}',
                type: 'info',
                showCancelButton: true,
                cancelButtonColor: 'default',
                confirmButtonColor: 'primary',
                cancelButtonText: '{{ translate('messages.no') }}',
                confirmButtonText: '{{ translate('messages.add_delegate') }}',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    });
                    $.post({
                        url: '{{ route('admin.users.delegates.store') }}',
                        data: formData,
                        cache: false,
                        contentType: false,
                        processData: false,
                        beforeSend: function() {
                            $('#loading').show();
                        },
                        success: function(data) {
                            if (data.errors) {
                                for (var i = 0; i < data.errors.length; i++) {
                                    toastr.error(data.errors[i].message, {
                                        CloseButton: true,
                                        ProgressBar: true
                                    });
                                }
                            } else {
                                $('#loading').hide();
                                toastr.success(
                                    '{{ translate('messages.delegate_added_successfully') }}', {
                                        CloseButton: true,
                                        ProgressBar: true
                                    });
                                setTimeout(function() {
                                    window.location.reload();
                                }, 2000);

                            }
                        }
                    });
                }
            })
        })

      
    </script>
@endpush
