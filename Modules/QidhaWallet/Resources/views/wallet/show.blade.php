@php use App\CentralLogics\Helpers; @endphp

@extends('layouts.admin.app')
@section('title', translate('تفاصيل طلب محفظة قيدها'))


@section('content')
    <section class="about-section py-5 position-relative">
        <div class="container">
            <!-- Page Header -->
            <div class="section-header">
                {{-- <h2 class="title mb-2">تفاصيل طلب محفظة قيدها <span class="text--base"></span></h2> --}}
            </div>
            <div class="d-flex flex-wrap ">
                <div class="p-1">
                    <div id="tab-1" onclick="handleTabClicked('tab-1')" class="px-3 py-2"
                        style="border: 1px solid rgba(36, 186, 195); border-radius:5px; background:rgba(36, 186, 195); color:white;">
                        المعاملات</div>
                </div>
                <div class="p-1">
                    <div id="tab-2" onclick="handleTabClicked('tab-2')" class="px-3 py-2"
                        style="border: 1px solid rgba(36, 186, 195); border-radius:5px;">بيانات العميل</div>
                </div>
                <div class="p-1">
                    <div id="tab-3" onclick="handleTabClicked('tab-3')" class="px-3 py-2"
                        style="border: 1px solid rgba(36, 186, 195); border-radius:5px;">اثبات الدخل</div>
                </div>
                @if ($Wallet->signature_path)
                    <div class="p-1">
                        <div  class="px-3 py-2" style="border: 1px solid rgba(36, 186, 195); border-radius:5px;">
                            <a href="{{ route('admin.users.qidha-wallet.show.contract',$Wallet->id) }}" target="_blank">طباعة العقد</a>
                        </div>

                    </div>
                @endif

            </div>

            <!-- End Page Header -->
            <div class="row" id="printableArea">
                <div class="col-12 py-3" id="request-table">
                    <div class="card">
                        <div class="card-header border-0 py-2 d-flex flex-wrap gap-2">
                            <div class="search--button-wrapper">
                                <h5 class="card-title d-flex gap-2 align-items-center">
                                    المعاملات
                                    <span class="badge badge-soft-secondary">{{ $Wallet->transactions->count() }}</span>
                                </h5>


                            </div>
                            <!-- Unfold -->
                            {{-- <div class="hs-unfold mr-2">
                            <a class="js-hs-unfold-invoker btn btn-sm btn-white dropdown-toggle min-height-40" href="javascript:;"
                                data-hs-unfold-options='{
                                        "target": "#usersExportDropdown",
                                        "type": "css-animation"
                                    }'>
                                <i class="tio-download-to mr-1"></i> {{ translate('messages.export') }}
                            </a>

                            <div id="usersExportDropdown"
                                class="hs-unfold-content dropdown-unfold dropdown-menu dropdown-menu-sm-right">
                                <span class="dropdown-header">{{ translate('messages.download_options') }}</span>
                                <a id="export-excel" class="dropdown-item" href="{{route('admin.customer.order-export', ['type'=>'excel','id'=>$Wallet->personalInfo->id,request()->getQueryString()])}}">
                                    <img class="avatar avatar-xss avatar-4by3 mr-2"
                                        src="{{ asset('public/assets/admin') }}/svg/components/excel.svg"
                                        alt="Image Description">
                                    {{ translate('messages.excel') }}
                                </a>
                                <a id="export-csv" class="dropdown-item" href="{{route('admin.customer.order-export', ['type'=>'csv','id'=>$Wallet->personalInfo->id,request()->getQueryString()])}}">
                                    <img class="avatar avatar-xss avatar-4by3 mr-2"
                                        src="{{ asset('public/assets/admin') }}/svg/components/placeholder-csv-format.svg"
                                        alt="Image Description">
                                    .{{ translate('messages.csv') }}
                                </a>
                            </div>
                        </div> --}}
                            <!-- End Unfold -->
                        </div>

                        <!-- Table -->
                        <div class="table-responsive datatable-custom">
                            <table id="columnSearchDatatable"
                                class="table table-borderless table-thead-bordered table-nowrap table-align-middle card-table"
                                data-hs-datatables-options='{
                                     "order": [],
                                     "orderCellsTop": true,
                                     "paging":false
                                   }'>
                                <thead class="thead-light">
                                    <tr>
                                        <th class="border-0">{{ translate('sl') }}</th>
                                        <th class="border-0">{{ translate('messages.transaction_id') }}</th>
                                        <th class="border-0">{{ translate('messages.customer_info') }}</th>
                                        <th class="border-0">القيمة</th>
                                        <th class="border-0">الوصف</th>
                                        <th class="border-0">{{ translate('messages.transaction_type') }}</th>
                                        <th class="border-0">{{ translate('messages.created_at') }}</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach ($Wallet->transactions as $k => $wt)
                                        <tr scope="row">
                                            <td>{{ $k + 1 }}</td>
                                            <td>{{ $wt->transaction_id }}</td>
                                            <td title="{{ $wt?->wallet->user?->f_name . ' ' . $wt?->wallet->user?->l_name }}">
                                                <a class="text-dark"
                                                    href="{{ route('admin.users.customer.view', ['user_id' => $wt->wallet->user->id]) }}">{{ Str::limit($wt->wallet->user ? $wt->wallet->user->f_name . ' ' . $wt->wallet->user->l_name : translate('messages.not_found'), 20, '...') }}</a>
                                            </td>
                                            <td>{{ Helpers::format_currency($wt->amount) }}</td>
                                            <td>{{ $wt->description }}</td>

                                            <td>
                                                <span
                                                    class="badge badge-soft-{{ $wt->transaction_type == 'order_refund'
                                                        ? 'danger'
                                                        : ($wt->transaction_type == 'loyalty_point'
                                                            ? 'warning'
                                                            : ($wt->transaction_type == 'order_place'
                                                                ? 'info'
                                                                : 'success')) }}">
                                                    {{ $wt->type }}
                                                </span>
                                            </td>


                                            <td>
                                                <span class="d-block">{{ Helpers::date_format($wt['created_at']) }}</span>
                                                <span class="d-block">{{ Helpers::time_format($wt['created_at']) }}</span>
                                            </td>
                                        </tr>
                                    @endforeach

                                </tbody>
                            </table>
                        </div>

                        <div class="empty--data">
                            <img src="{{ asset('/public/assets/admin/svg/illustrations/sorry.svg') }}" alt="public">
                            <h5>
                                {{ translate('no_data_found') }}
                            </h5>
                        </div>
                        {{--  @endif --}}
                    </div>
                </div>

                <div class="col-12 py-3" id="user-info-card">
                    <div class="card">
                        <!-- Header -->
                        <div class="card-header">
                            <h4 class="card-title d-flex flex-wrap align-items-center gap-2">
                                <div class="d-flex align-items-center gap-1">
                                    <span class="card-header-icon">
                                        <i class="tio-user"></i>
                                    </span>
                                    <span class=""> {{ translate('customer_information') }}</span>
                                </div>
                                {{-- <span class="badge badge-soft-info">{{ translate('total_order') }}: {{ $orders->total() }}</span> --}}
                            </h4>
                        </div>
                        <!-- End Header -->

                        <!-- Body -->
                        @if ($Wallet->personalInfo)
                        <div class="card-body">
                            <div class="media gap-3 flex-column">
                                <div class="media-body py-4">
                                    <div class="key-value-list row text-dark text-start" style="--min-width: 60px">

                                        {{-- First Name --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('first_name') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['first_name'] }}</div>
                                            </div>
                                        </div>

                                        {{-- Father Name --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('father_name') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['father_name'] }}</div>
                                            </div>
                                        </div>

                                        {{-- Grandfather Name --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('grandfather_name') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['grandfather_name'] }}</div>
                                            </div>
                                        </div>

                                        {{-- Last Name --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('last_name') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['last_name'] }}</div>
                                            </div>
                                        </div>

                                        {{-- Mobile --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('contact') }}<span class="px-2">:</span></div>
                                                <a href="tel:{{ $Wallet->personalInfo['mobile'] }}"
                                                   class="text-dark font-semibold col-12 col-sm-6">
                                                    {{ $Wallet->personalInfo['mobile'] ?? translate('messages.N/A') }}
                                                </a>
                                            </div>
                                        </div>

                                        {{-- Birth Date --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('birth_date') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['birth_date'] }}</div>
                                            </div>
                                        </div>

                                        {{-- National ID --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('nationalty') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['national_id'] }}</div>
                                            </div>
                                        </div>

                                        {{-- Marital Status --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('marital_status') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['marital_status'] }}</div>
                                            </div>
                                        </div>

                                        {{-- Number of Family Members --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('number_of_family_members') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['number_of_family_members'] }}</div>
                                            </div>
                                        </div>

                                        {{-- Identity Card Number --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('identity_card_number') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['identity_card_number'] }}</div>
                                            </div>
                                        </div>

                                        {{-- End Date --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('end_date') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['end_date'] }}</div>
                                            </div>
                                        </div>

                                        {{-- House Type --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('house_type') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['house_type'] }}</div>
                                            </div>
                                        </div>

                                        {{-- City --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('city') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['city'] }}</div>
                                            </div>
                                        </div>

                                        {{-- Neighborhood --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('neighborhood') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['neighborhood'] }}</div>
                                            </div>
                                        </div>

                                        {{-- Name of Employer --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('name_of_employer') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['name_of_employer'] }}</div>
                                            </div>
                                        </div>

                                        {{-- Total Salary --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('total_salary') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['total_salary'] }}</div>
                                            </div>
                                        </div>

                                        {{-- Installments --}}
                                        <div class="key-val-list-item d-flex p-2 col-12 col-md-6 col-xl-4">
                                            <div class="row w-100">
                                                <div class="col-12 col-sm-6">{{ translate('Installments') }}<span class="px-2">:</span></div>
                                                <div class="font-semibold col-12 col-sm-6">{{ $Wallet->personalInfo['Installments'] }}</div>
                                            </div>
                                        </div>



                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                        <!-- End Body -->
                    </div>
                    <!-- End Card -->
                </div>
                <div class="col-12 py-3" id="income-resource-card">
                    <div class="card">
                        <!-- Header -->
                        <div class="card-header">
                            <h4 class="card-title d-flex flex-wrap align-items-center gap-2">
                                <div class="d-flex align-items-center gap-1">
                                    <span class="card-header-icon">
                                        <i class="tio-user"></i>
                                    </span>
                                    <span class=""> {{ translate('income-resource_information') }}</span>
                                </div>
                            </h4>
                        </div>
                        <!-- End Header -->

                        <!-- Body -->
                        @if ($Wallet->incomeSource)
                            <div class="card-body">
                                <div class="media gap-3 flex-column">
                                    <div class="media-body py-4 w-100">
                                        <div class="key-value-list row text-dark text-start" style="--min-width: 60px">
                                            <div class="key-val-list-item d-flex p-2 col-12 col-md-6">
                                                <div class="row w-100">
                                                    <div class="col-auto">{{ translate('source_of_income') }}<span
                                                            class="px-2">:</span></div>
                                                    <div class="font-semibold col-auto">
                                                        {{ $Wallet->incomeSource['source_of_income'] ? $Wallet->incomeSource['source_of_income'] : '' }}
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="key-val-list-item d-flex p-2 col-12 col-md-6">
                                                <div class="row w-100">
                                                    <div class="col-auto">{{ translate('monthly_amount') }}<span
                                                            class="px-2">:</span></div>
                                                    <div class="font-semibold col-auto">
                                                        {{ $Wallet->incomeSource['monthly_amount'] ? $Wallet->incomeSource['monthly_amount'] : '' }}
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="key-val-list-item d-flex p-2 col-12 col-md-6">
                                                <div class="row w-100">
                                                    <div class="col-auto">{{ translate('salary_day') }}<span
                                                            class="px-2">:</span></div>
                                                    <div class="font-semibold col-auto">
                                                        {{ $Wallet->incomeSource['salary_day'] ? $Wallet->incomeSource['salary_day'] : '' }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="py-3">
                                            <label class="input-label">{{ translate('messages.attachments') }}</label>
                                            <div class="d-flex flex-wrap">


                                                @foreach ($Wallet->incomeSource->attachments as $attachment)
                                                    <div class="d-flex p-2"
                                                        style="width: 10ch; height:100px; object-fit:contain">
                                                        <div class=" m-auto w-100 h-100">
                                                            <div class="position-relative w-100 h-100 d-flex">
                                                                <div class="m-auto">
                                                                    <a href="{{ asset('storage/'.$attachment->file_path) }}"

                                                                       target="_blank" class="btn btn-primary" style="height: auto; width:100%; object-fit:contain">مرفق</a>
                                                                </div>
                                                            </div>

                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                        <!-- End Body -->
                    </div>
                    <!-- End Card -->
                </div>
            </div>
        </div>
    </section>

@endsection


@push('script')
    <script>
        handleTabClicked('tab-1')



        function handleTabClicked(id) {
            const tab1 = document.getElementById('tab-1')
            const tab2 = document.getElementById('tab-2')
            const tab3 = document.getElementById('tab-3')

            const card1 = document.getElementById('request-table')
            const card2 = document.getElementById('user-info-card')
            const card3 = document.getElementById('income-resource-card')

            switch (id) {
                case 'tab-2': {
                    tab2.style.background = 'rgba(36, 186, 195)'
                    tab2.style.color = 'white'
                    card2.style.display = 'block'

                    tab1.style.background = 'white'
                    tab1.style.color = 'rgba(36, 186, 195)'
                    card1.style.display = 'none'

                    tab3.style.background = 'white'
                    tab3.style.color = 'rgba(36, 186, 195)'
                    card3.style.display = 'none'
                    break;
                }
                case 'tab-3': {
                    tab3.style.background = 'rgba(36, 186, 195)'
                    tab3.style.color = 'white'
                    card3.style.display = 'block'

                    tab1.style.background = 'white'
                    tab1.style.color = 'rgba(36, 186, 195)'
                    card1.style.display = 'none'

                    tab2.style.background = 'white'
                    tab2.style.color = 'rgba(36, 186, 195)'
                    card2.style.display = 'none'
                    break;
                }
                default: {
                    tab1.style.background = 'rgba(36, 186, 195)'
                    tab1.style.color = 'white'
                    card1.style.display = 'block'

                    tab2.style.background = 'white'
                    tab2.style.color = 'rgba(36, 186, 195)'
                    card2.style.display = 'none'

                    tab3.style.background = 'white'
                    tab3.style.color = 'rgba(36, 186, 195)'
                    card3.style.display = 'none'
                    break;
                }
            }
        }
    </script>
@endpush
