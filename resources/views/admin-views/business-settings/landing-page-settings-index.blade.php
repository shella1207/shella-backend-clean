@extends('layouts.admin.app')


@section('title', translate('landing-page-settings.title'))

@php($lang = app()->getLocale())

@push('css_or_js')
    <link rel="stylesheet" href="{{asset('public/assets/admin/css/landing-page.css')}}">
@endpush


@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title mr-3">
                <span class="page-header-icon">
                    <img src="{{ asset('public/assets/admin/img/business.png') }}" class="w--26" alt="">
                </span>
                <span>
                    {{translate('business_setup')}}
                </span>
            </h1>
            @include('admin-views.business-settings.partials.nav-menu')
        </div>
        <!-- Page Header -->

        <!-- End Page Header -->
        <div class="d-flex flex-wrap overflow-hidden rounded-2">
            @foreach ($pages as $p)
            <div class="p-1">
                <div class="sub-page {{ $p == $page ? 'selected-page-tab':'' }}" onclick="handlePageTabClick({{ $p->id }})">
                    {{ $p->page }}
                </div>
            </div>
            @endforeach
        </div>
        <div class="row g-2">
            <div class="col-lg-12">
                <form id="page-form" action="{{route('landing-page.update', $page->id)}}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="id" value="{{ $page->id }}">
                    <div class="card">
                        <div class="card-body">
                            <div class="row w-100">
                                <div class="col-md-8 lang_form1 default-form1">
                                    <label for="reason" class="form-label" style="padding-inline-start: 0.8rem; padding-block-start: 1rem;font-size:18px;width:100%; border-top:1px solid rgba(200,200,200);width:100%; border-top:1px solid rgba(200,200,200,0.8);">{{ translate('landing-page-settings.page-title') }}</label>
                                    <div class="row">
                                        <div class="col-md-6 pe-md-3">
                                            <input id="reason"
                                                type="text"
                                                class="form-control h--45px"
                                                name="page"
                                                placeholder="{{ translate('landing-page-settings.page-title').'(ar)' }}"
                                                value="{{ $page->page }}"
                                            >
                                        </div>
                                        <div class="col-md-6 pe-md-3">
                                            <input id="reason"
                                                type="text"
                                                class="form-control h--45px"
                                                name="apge_en"
                                                placeholder="{{ translate('landing-page-settings.page-title').'(en)' }}"
                                                value="{{ $page->page_en }}"
                                            >
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12"></div>
                                @foreach ($page->PageItems as $index => $item)
                                    @php($arr = 'items[' . $index . ']')
                                    <input type="hidden" readonly name="{{ $arr }}[id]" value="{{ $item->id }}">
                                    <input type="hidden" readonly name="{{ $arr }}[page_id]" value="{{ $item->page_id }}">
                                    <input type="hidden" readonly name="{{ $arr }}[type]" value="{{ $item->type }}">
                                    @if($item->type == 'text')
                                    <div class="col-md-12 lang_form1 default-form1">
                                        <label  class="form-label" style="padding-inline-start: 1rem; padding-block-start: 1rem;font-size:18px;width:100%; border-top:1px solid rgba(200,200,200);">{{ $lang=='ar'?$item->key:$item->key_en }}</label>
                                        <div class="row">
                                            <div class="col-md-6 pe-md-3">
                                                <input
                                                    type="text"
                                                    class="form-control h--45px"
                                                    name="{{ $arr }}[value]"
                                                    placeholder="{{ translate('landing-page-settings.page-title').'(ar)' }}"
                                                    value="{{ $item->value }}"
                                                >
                                            </div>
                                            <div class="col-md-6 pe-md-3">
                                                <input
                                                    type="text"
                                                    class="form-control h--45px"
                                                    name="{{ $arr }}[value_en]"
                                                    placeholder="{{ translate('landing-page-settings.page-title').'(en)' }}"
                                                    value="{{ $item->value_en }}"
                                                >
                                            </div>
                                        </div>
                                    </div>
                                    @elseif($item->type == 'slider-media')
                                    @php($list = $item->value)
                                    <div class="col-md-12 lang_form1 default-form1">
                                        <label class="form-label" style="padding-inline-start: 1rem; padding-block-start: 1rem;font-size:18px;width:100%; border-top:1px solid rgba(200,200,200);">{{ $lang=='ar'?$item->key:$item->key_en }}</label>
                                        <div class="row slider-media-container">
                                            <div id="slider" name='{{ $arr }}[items]' class="col-auto pe-md-3 slider-media-list d-flex flex-wrap">
                                                @if($list && count($list))
                                                    @foreach ($list as $i => $sliderMedia)
                                                        @if($sliderMedia)
                                                        <div id={{ $i }} class="p-2 img-container">
                                                            <div class="d-flex ratio ratio-16x9 rounded overflow-hidden shadow position-relative" style="height: 81px;width:144px">
                                                                <input
                                                                    type = "text"
                                                                    hidden
                                                                    name="{{ $arr }}[items][{{ $i }}][type]"
                                                                    value="{{ $sliderMedia->type }}"
                                                                />
                                                                <input
                                                                    type = "text"
                                                                    hidden
                                                                    name="{{ $arr }}[items][{{ $i }}][value]"
                                                                    value="{{ $sliderMedia->name }}"
                                                                />
                                                                @if(str_starts_with($sliderMedia->type,"video"))
                                                                <video
                                                                    src="{{ $sliderMedia->name }}"
                                                                    class="media-item"
                                                                    style="width:100%; height:100%"
                                                                ></video>
                                                                @else
                                                                <img
                                                                    src="{{ $sliderMedia->name }}"
                                                                    class="media-item"
                                                                    style="width:100%; height:100%"
                                                                />
                                                                @endif
                                                                <div class="close-button" onclick="$('#{{ $i }}').remove();">
                                                                    <div class="material-symbols-outlined m-auto">
                                                                        close
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        @endif
                                                    @endforeach
                                                @endif
                                            </div>
                                            <div class="col-md-auto pe-md-3 d-flex">
                                                <div class="d-flex">
                                                    <div class=" inputDnD-1 bg-white rounded d-flex m-auto" onclick="handleFileClicked(this,'{{ $arr }}[items]')">
                                                        <div class="d-flex text--primary font-weight-bold read-file m-auto">
                                                            <div class="">
                                                                Image / Video
                                                            </div>
                                                            <div class="material-symbols-outlined">add</div>
                                                        </div>
                                                        {{-- <input
                                                            type="file"
                                                            class="form-control-file text--primary font-weight-bold read-file"
                                                            accept="image/*, video/*"
                                                            data-title="+ image"
                                                            hidden
                                                            onclick="handleFileClicked(this,'{{ $arr }}[items]')"
                                                        > --}}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @elseif ($item->type == 'img')
                                    <div class="col-md-12 lang_form1 default-form1">
                                        <label class="form-label" style="padding-inline-start: 1rem; padding-block-start: 1rem;font-size:18px;width:100%; border-top:1px solid rgba(200,200,200);">{{ $lang=='ar'?$item->key:$item->key_en }}</label>
                                        <div class="row">
                                            <div class="col-md-6 pe-md-3">
                                                <div class="uploadDnD">
                                                    <div class="form-group mb-0 inputDnD bg-white rounded">
                                                        <input
                                                            type="file"
                                                            name="{{ $arr }}[value]"
                                                            class="form-control-file text--primary font-weight-bold read-file"
                                                            id="{{ $item->key_en }}"
                                                            accept="image/*"
                                                            data-title="Drag & drop or Browse image"
                                                            onchange="handleCardImageChanged('{{ $arr }}[value]' , this)"
                                                        >
                                                        @if (strlen($item->value??'')>0)
                                                        <input
                                                            name="{{ $arr }}[value]"
                                                            hidden
                                                            type="text"
                                                            value="{{ $item->value }}"
                                                        />
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="p-3 d-flex ratio ratio-16x9 object-cover">
                                                    <div class="rounded-3 overflow-hidden shadow m-auto">
                                                        <img id="{{ $arr }}[value]" src="{{ $item->value }}" style="height: 100%; max-height:100px">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @elseif ($item->type == 'object')
                                        @if($item->value != null)
                                            @php($object = $item->value)

                                            @if($object)
                                                @if($object->type == "benefitsCards")
                                                    <div class="cards-container">
                                                        <label class="form-label" style="padding-inline-start: 1rem; padding-block-start: 1rem;font-size:18px;width:100%; border-top:1px solid rgba(200,200,200);">{{ $lang=='ar'?$object->title:$object->title_en }}</label>
                                                        <div class="cards-list row">
                                                            @foreach ($object->cards as $i => $obj)
                                                                @if($obj->type == 'benefitCard')
                                                                    <div class="col-md-12 lang_form1 default-form1 benefitCard">
                                                                        <div class="p-4" style="background:{{ $i %2 == 0 ?'rgba(240,240,240,1)':'rgba(250,250,250,1)' }}">
                                                                            <label class="form-label">{{ $lang=='ar'?'صورة الكارت':'card image' }}</label>
                                                                            <div class="row">
                                                                                <div class="col-md-6 pe-md-3">
                                                                                    <div class="uploadDnD m-auto">
                                                                                        <div class="form-group mb-0 inputDnD bg-white rounded m-auto">
                                                                                            <input
                                                                                                type="file"
                                                                                                name="{{ $arr }}[cards][{{ $i }}][img]"
                                                                                                class="form-control-file text--primary font-weight-bold read-file"
                                                                                                accept="image/*"
                                                                                                data-title="{{$lang === 'ar' ? 'اسحب وأسقط أو تصفح الصورة' : 'Drag & drop or Browse image'}}"
                                                                                                onchange="handleCardImageChanged('{{ $arr }}[cards][{{ $i }}][img]' , this)"
                                                                                            >
                                                                                            @if (strlen($obj->img??'')>0)
                                                                                            <input
                                                                                                name="{{ $arr }}[cards][{{ $i }}][img]"
                                                                                                hidden
                                                                                                type="text"
                                                                                                value="{{ $obj->img }}"
                                                                                            />
                                                                                            @endif

                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                                <div class="col-md-6">
                                                                                    <div class="p-3 d-flex ratio ratio-16x9 object-cover">
                                                                                        <div class="rounded-3 overflow-hidden shadow m-auto">
                                                                                            <img id="{{ $arr }}[cards][{{ $i }}][img]" src="{{ $obj->img }}" style="height: 100%; max-height:100px">
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                            <label class="form-label">{{ $lang=='ar'?'عنوان الكارت':'card title' }}</label>
                                                                            <div class="row">
                                                                                <div class="col-md-6 pe-md-3">
                                                                                    <input
                                                                                        type="text"
                                                                                        class="form-control h--45px"
                                                                                        name="{{ $arr }}[cards][{{ $i }}][title]"
                                                                                        placeholder="عنوان الكارت"
                                                                                        value="{{ $obj->title }}"
                                                                                    >
                                                                                </div>
                                                                                <div class="col-md-6 pe-md-3">
                                                                                    <input
                                                                                        type="text"
                                                                                        class="form-control h--45px"
                                                                                        name="{{ $arr }}[cards][{{ $i }}][title_en]"
                                                                                        placeholder="card title"
                                                                                        value="{{ $obj->title_en }}"
                                                                                    >
                                                                                </div>
                                                                            </div>
                                                                            <label class="form-label">{{ $lang=='ar'?'وصف الكارت':'card description' }}</label>
                                                                            <div class="row">
                                                                                <div class="col-md-6 pe-md-3">
                                                                                    <input
                                                                                        type="text"
                                                                                        class="form-control h--45px"
                                                                                        name="{{ $arr }}[cards][{{ $i }}][description]"
                                                                                        placeholder="وصف الكارت"
                                                                                        value="{{ $obj->description }}"
                                                                                    >
                                                                                </div>
                                                                                <div class="col-md-6 pe-md-3">
                                                                                    <input
                                                                                        type="text"
                                                                                        class="form-control h--45px"
                                                                                        name="{{ $arr }}[cards][{{ $i }}][description_en]"
                                                                                        placeholder="card description"
                                                                                        value="{{ $obj->description_en }}"
                                                                                    >
                                                                                </div>
                                                                            </div>
                                                                            <button class="btn btn-danger btn-sm mt-2" onclick="handleRemoveCard(this)">{{ $lang === 'ar' ? 'حذف' : 'Delete' }}</button>
                                                                        </div>
                                                                    </div>
                                                                @endif
                                                            @endforeach
                                                        </div>
                                                        <div class="d-flex" style="font-weight: 700;cursor:pointer" onclick="handleAddCardClicked(this,'{{ $arr }}[cards]','{{ $lang }}')">
                                                            <div class="material-symbols-outlined my-auto" style="font-size: 18px">
                                                                Add
                                                            </div>
                                                            <div class="my-auto" style="font-size: 16px">
                                                                {{ translate('landing-page-settings.add-card') }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                @elseif ($object->type == 'appDownload' || $object->type == 'qaydha' )
                                                <div class="cards-container w-100">
                                                    <label class="form-label" style="padding-inline-start: 1rem; padding-block-start: 1rem;font-size:18px;width:100%; border-top:1px solid rgba(200,200,200);">{{ $lang=='ar'?$object->title:$object->title_en }}</label>
                                                    <div class="cards-list row">
                                                        <div class="p-4 w-100" style="background:'rgba(250,250,250,1)'">
                                                        @foreach ($object->items as $i => $obj)
                                                            <input
                                                                name="{{ $arr }}[items][{{ $i }}][type]"
                                                                hidden
                                                                type="text"
                                                                value="{{ $obj->type }}"
                                                            />
                                                            <input
                                                                name="{{ $arr }}[items][{{ $i }}][key]"
                                                                hidden
                                                                type="text"
                                                                value="{{ $obj->key }}"
                                                            />
                                                            <input
                                                                name="{{ $arr }}[items][{{ $i }}][key_en]"
                                                                hidden
                                                                type="text"
                                                                value="{{ $obj->key_en }}"
                                                            />
                                                            @if($obj->type == 'img')
                                                            <label class="form-label">{{ $lang=='ar'?$obj->key:$obj->key_en }}</label>
                                                            <div class="row">
                                                                <div class="col-md-6 pe-md-3">
                                                                    <div class="uploadDnD m-auto">
                                                                        <div class="form-group mb-0 inputDnD bg-white rounded m-auto">

                                                                            <input
                                                                                type="file"
                                                                                name="{{ $arr }}[items][{{ $i }}][value]"
                                                                                class="form-control-file text--primary font-weight-bold read-file"
                                                                                accept="image/*"
                                                                                data-title="{{$lang === 'ar' ? 'اسحب وأسقط أو تصفح الصورة' : 'Drag & drop or Browse image'}}"
                                                                                onchange="handleCardImageChanged('{{ $arr }}[items][{{ $i }}][value]' , this)"
                                                                            >
                                                                            @if (strlen($obj->value??'')>0)
                                                                            <input
                                                                                name="{{ $arr }}[items][{{ $i }}][value]"
                                                                                hidden
                                                                                type="text"
                                                                                value="{{ $obj->value }}"
                                                                            />
                                                                            @endif

                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <div class="p-3 d-flex ratio ratio-16x9 object-cover">
                                                                        <div class="rounded-3 overflow-hidden shadow m-auto">
                                                                            <img id="{{ $arr }}[items][{{ $i }}][value]" src="{{ $obj->value }}" style="height: 100%; max-height:100px">
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            @elseif ($obj->type == 'text')
                                                            <div class="p-2">
                                                                <label class="form-label">{{ $lang=='ar'?$obj->key:$obj->key }}</label>
                                                                <div class="row">
                                                                    <div class="col-md-6 pe-md-3">
                                                                        <input
                                                                            type="text"
                                                                            class="form-control h--45px"
                                                                            name="{{ $arr }}[items][{{ $i }}][value]"
                                                                            placeholder="عنوان الكارت"
                                                                            value="{{ $obj->value }}"
                                                                        >
                                                                    </div>
                                                                    <div class="col-md-6 pe-md-3">
                                                                        <input
                                                                            type="text"
                                                                            class="form-control h--45px"
                                                                            name="{{ $arr }}[items][{{ $i }}][value_en]"
                                                                            placeholder="card title"
                                                                            value="{{ $obj->value_en }}"
                                                                        >
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            @elseif ($obj->type == 'url')
                                                            <div class="p-2">
                                                                <label class="form-label">{{ $lang=='ar'?$obj->key:$obj->key }}</label>
                                                                <div class="row">
                                                                    <div class="col-md-6 pe-md-3">
                                                                        <input
                                                                            type="text"
                                                                            class="form-control h--45px"
                                                                            name="{{ $arr }}[items][{{ $i }}][value]"
                                                                            placeholder="عنوان الكارت"
                                                                            value="{{ $obj->value }}"
                                                                        >
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            @endif
                                                        @endforeach
                                                        </div>
                                                    </div>
                                                </div>
                                                @elseif ($object->type == 'registrationCards')
                                                <div class="cards-container">
                                                    <label class="form-label" style="padding-inline-start: 1rem; padding-block-start: 1rem;font-size:18px;width:100%; border-top:1px solid rgba(200,200,200);width:100%; border-top:1px solid rgba(200,200,200,0.8);">{{ $lang=='ar'?$object->title:$object->title_en }}</label>
                                                    <div class="cards-list row">
                                                        @foreach ($object->cards as $i => $obj)
                                                            @if($obj->type == 'registrationCard')
                                                                <div class="col-md-12 lang_form1 default-form1 benefitCard">
                                                                    <div class="p-4" style="background:{{ $i %2 == 0 ?'rgba(240,240,240,1)':'rgba(250,250,250,1)' }}">
                                                                        @php($it = $obj->items[0])
                                                                        <input
                                                                            hidden
                                                                            name="{{ $arr }}[registrationCards][{{ $i }}][items][0][type]"
                                                                            value="{{ $it->type }}"
                                                                        />
                                                                        <input
                                                                            hidden
                                                                            name="{{ $arr }}[registrationCards][{{ $i }}][items][0][key]"
                                                                            value="{{ $it->key }}"
                                                                        />
                                                                        <input
                                                                            hidden
                                                                            name="{{ $arr }}[registrationCards][{{ $i }}][items][0][key_en]"
                                                                            value="{{ $it->key_en }}"
                                                                        />
                                                                        <label class="form-label">{{ $lang=='ar'?$it->key:$it->key_en }}</label>
                                                                        <div class="row">
                                                                            <div class="col-md-6 pe-md-3">
                                                                                <div class="uploadDnD m-auto">
                                                                                    <div class="form-group mb-0 inputDnD bg-white rounded m-auto">
                                                                                        <input
                                                                                            type="file"
                                                                                            name="{{ $arr }}[registrationCards][{{ $i }}][items][0][value]"
                                                                                            class="form-control-file text--primary font-weight-bold read-file"
                                                                                            accept="image/*"
                                                                                            data-title="{{$lang === 'ar' ? 'اسحب وأسقط أو تصفح الصورة' : 'Drag & drop or Browse image'}}"
                                                                                            onchange="handleCardImageChanged('{{ $arr }}[registrationCards][{{ $i }}][items][0][value]' , this)"
                                                                                        >
                                                                                        @if (strlen($it->value??'')>0)
                                                                                        <input
                                                                                            name="{{ $arr }}[registrationCards][{{ $i }}][items][0][value]"
                                                                                            hidden
                                                                                            type="text"
                                                                                            value="{{ $it->value }}"
                                                                                        />
                                                                                        @endif
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <div class="p-3 d-flex ratio ratio-16x9 object-cover">
                                                                                    <div class="rounded-3 overflow-hidden shadow m-auto">
                                                                                        <img id="{{ $arr }}[registrationCards][{{ $i }}][items][0][value]" src="{{ $it->value }}" style="height: 100%; max-height:100px">
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                        @php($it = $obj->items[1])
                                                                        <input
                                                                            hidden
                                                                            name="{{ $arr }}[registrationCards][{{ $i }}][items][1][type]"
                                                                            value="{{ $it->type }}"
                                                                        />
                                                                        <input
                                                                            hidden
                                                                            name="{{ $arr }}[registrationCards][{{ $i }}][items][1][key]"
                                                                            value="{{ $it->key }}"
                                                                        />
                                                                        <input
                                                                            hidden
                                                                            name="{{ $arr }}[registrationCards][{{ $i }}][items][1][key_en]"
                                                                            value="{{ $it->key_en }}"
                                                                        />
                                                                        <label class="form-label">{{ $lang=='ar'?$it->key:$it->key_en }}</label>
                                                                        <div class="row">
                                                                            <div class="col-md-6 pe-md-3">
                                                                                <input
                                                                                    type="text"
                                                                                    class="form-control h--45px"
                                                                                    name="{{ $arr }}[registrationCards][{{ $i }}][items][1][value]"
                                                                                    placeholder="عنوان الكارت"
                                                                                    value="{{ $it->value }}"
                                                                                >
                                                                            </div>
                                                                            <div class="col-md-6 pe-md-3">
                                                                                <input
                                                                                    type="text"
                                                                                    class="form-control h--45px"
                                                                                    name="{{ $arr }}[registrationCards][{{ $i }}][items][1][value_en]"
                                                                                    placeholder="card title"
                                                                                    value="{{ $it->value_en }}"
                                                                                >
                                                                            </div>
                                                                        </div>
                                                                        @php($it = $obj->items[2])
                                                                        <input
                                                                            hidden
                                                                            name="{{ $arr }}[registrationCards][{{ $i }}][items][2][type]"
                                                                            value="{{ $it->type }}"
                                                                        />
                                                                        <input
                                                                            hidden
                                                                            name="{{ $arr }}[registrationCards][{{ $i }}][items][2][key]"
                                                                            value="{{ $it->key }}"
                                                                        />
                                                                        <input
                                                                            hidden
                                                                            name="{{ $arr }}[registrationCards][{{ $i }}][items][2][key_en]"
                                                                            value="{{ $it->key_en }}"
                                                                        />
                                                                        <label class="form-label">{{ $lang=='ar'?$it->key:$it->key_en }}</label>
                                                                        <div class="row">
                                                                            <div class="col-md-6 pe-md-3">
                                                                                <input
                                                                                    type="text"
                                                                                    class="form-control h--45px"
                                                                                    name="{{ $arr }}[registrationCards][{{ $i }}][items][2][value]"
                                                                                    placeholder="وصف الكارت"
                                                                                    value="{{ $it->value }}"
                                                                                >
                                                                            </div>
                                                                            <div class="col-md-6 pe-md-3">
                                                                                <input
                                                                                    type="text"
                                                                                    class="form-control h--45px"
                                                                                    name="{{ $arr }}[registrationCards][{{ $i }}][items][2][value_en]"
                                                                                    placeholder="card description"
                                                                                    value="{{ $it->value_en }}"
                                                                                >
                                                                            </div>
                                                                        </div>
                                                                        @php($it = $obj->items[3])
                                                                        <input
                                                                            hidden
                                                                            name="{{ $arr }}[registrationCards][{{ $i }}][items][3][type]"
                                                                            value="{{ $it->type }}"
                                                                        />
                                                                        <input
                                                                            hidden
                                                                            name="{{ $arr }}[registrationCards][{{ $i }}][items][3][key]"
                                                                            value="{{ $it->key }}"
                                                                        />
                                                                        <input
                                                                            hidden
                                                                            name="{{ $arr }}[registrationCards][{{ $i }}][items][3][key_en]"
                                                                            value="{{ $it->key_en }}"
                                                                        />
                                                                        <label class="form-label">{{ $lang=='ar'?$it->key:$it->key_en }}</label>
                                                                        <div class="row">
                                                                            <div class="col-md-6 pe-md-3">
                                                                                <input
                                                                                    type="text"
                                                                                    class="form-control h--45px"
                                                                                    name="{{ $arr }}[registrationCards][{{ $i }}][items][3][value]"
                                                                                    placeholder="وصف الكارت"
                                                                                    value="{{ $it->value }}"
                                                                                >
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                </div>
                                                @elseif ($object->type == 'SocialMedia')
                                                <div class="cards-container w-100">
                                                    <label class="form-label" style="padding-inline-start: 1rem; padding-block-start: 1rem;font-size:18px;width:100%; border-top:1px solid rgba(200,200,200);">{{ $lang=='ar'?$object->title:$object->title_en }}</label>
                                                    <div class="cards-list row">
                                                        <div class="p-4 w-100" style="background:'rgba(250,250,250,1)'">
                                                        @foreach ($object->items as $i => $obj)
                                                            <input
                                                                name="{{ $arr }}[items][{{ $i }}][type]"
                                                                hidden
                                                                type="text"
                                                                value="{{ $obj->type }}"
                                                            />
                                                            <input
                                                                name="{{ $arr }}[items][{{ $i }}][key]"
                                                                hidden
                                                                type="text"
                                                                value="{{ $obj->key }}"
                                                            />
                                                            <input
                                                                name="{{ $arr }}[items][{{ $i }}][key_en]"
                                                                hidden
                                                                type="text"
                                                                value="{{ $obj->key_en }}"
                                                            />

                                                            @if ($obj->type == 'url')
                                                            <div class="p-2">
                                                                <label class="form-label">{{ $lang=='ar'?$obj->key:$obj->key }}</label>
                                                                <div class="row">
                                                                    <div class="col-md-6 pe-md-3">
                                                                        <input
                                                                            type="url"
                                                                            class="form-control h--45px"
                                                                            name="{{ $arr }}[items][{{ $i }}][value]"
                                                                            placeholder="عنوان الكارت"
                                                                            value="{{ $obj->value }}"
                                                                        >
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            @endif
                                                        @endforeach
                                                        </div>
                                                    </div>
                                                </div>
                                                @endif
                                            @endif
                                        @endif
                                    @endif
                                @endforeach
                            </div>
                            <div class="btn--container justify-content-end mt-5">
                                <button type="submit" id="submit" class="btn btn--primary">{{ translate('messages.save_information') }}</button>
                            </div>
                        </div>
                    </div>
                </form>

            </div>
        </div>
    </div>
@endsection


@push('script')
    <script>
        var filesList = [];
        var lastIndex = document.getElementsByClassName('media-item').length;
        var cardsLastIndex = document.getElementsByClassName('benefitCard').length;
        console.log(cardsLastIndex)
        //handleSubmit();

        function handleCardImageChanged(id,e){
            const url =URL.createObjectURL(e.files[0])

            const img = document.getElementById(id)
            img.setAttribute('src',url)
            //$(`#${id}`).attr('src','')
        }


        function handleAddCardClicked(item,name,lang){
            console.log('ddd')
            const container = $(item).closest('.cards-container')
            const carsList = container.find('.cards-list')


            const newCard = createCardClone(
            name,
            lang,
            {
                title: 'عنوان الكارت',
                title_en: 'Card title',
                description: 'وصف الكارت',
                description_en: 'Card description'
            });

            carsList.append(newCard)
        }

        function createCardClone( name, lang, obj = {}) {

            const newDiv = $('<div>', {
                class: 'col-md-12 lang_form1 default-form1 benefitCard'

            });

            const innerContent = `
                <div class="p-4" style="background: ${cardsLastIndex %2 == 0 ?'rgba(240,240,240,1)':'rgba(250,250,250,1)'} ">
                    <label class="form-label">${lang === 'ar' ? 'صورة الكارت' : 'card image'}</label>
                    <div class="row">
                        <div class="col-md-6 pe-md-3">
                            <div class="uploadDnD">
                                <div class="form-group mb-0 inputDnD bg-white rounded">
                                    <input
                                        type="file"
                                        name="${name}[${cardsLastIndex}][img]"
                                        class="form-control-file text--primary font-weight-bold read-file"
                                        accept="image/*"
                                        data-title="${lang === 'ar' ? 'اسحب وأسقط أو تصفح الصورة' : 'Drag & drop or Browse image'}"
                                        onchange="handleCardImageChanged('${name}[${cardsLastIndex}][img]' , this)"
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 d-flex ratio ratio-16x9 object-cover">
                                <div class="rounded-3 overflow-hidden shadow m-auto">
                                    <img id="${name}[${cardsLastIndex}][img]" src="" style="height: 100%; max-height:100px">
                                </div>
                            </div>
                        </div>
                    </div>
                    <label class="form-label">${lang === 'ar' ? 'عنوان الكارت' : 'card title'}</label>
                    <div class="row">
                        <div class="col-md-6 pe-md-3">
                            <input
                                type="text"
                                class="form-control h--45px"
                                name="${name}[${cardsLastIndex}][title]"
                                placeholder="${lang === 'ar' ? 'عنوان الكارت' : 'card title'}"
                                value="${obj.title || ''}"
                            >
                        </div>
                        <div class="col-md-6 pe-md-3">
                            <input
                                type="text"
                                class="form-control h--45px"
                                name="${name}[${cardsLastIndex}][title_en]"
                                placeholder="${lang === 'ar' ? 'عنوان الكارت بالإنجليزية' : 'card title'}"
                                value="${obj.title_en || ''}"
                            >
                        </div>
                    </div>
                    <label class="form-label">${lang === 'ar' ? 'وصف الكارت' : 'card description'}</label>
                    <div class="row">
                        <div class="col-md-6 pe-md-3">
                            <input
                                type="text"
                                class="form-control h--45px"
                                name="${name}[${cardsLastIndex}][description]"
                                placeholder="${lang === 'ar' ? 'وصف الكارت' : 'card description'}"
                                value="${obj.description || ''}"
                            >
                        </div>
                        <div class="col-md-6 pe-md-3">
                            <input
                                type="text"
                                class="form-control h--45px"
                                name="${name}[${cardsLastIndex++}][description_en]"
                                placeholder="${lang === 'ar' ? 'وصف الكارت بالإنجليزية' : 'card description'}"
                                value="${obj.description_en || ''}"
                            >
                        </div>
                    </div>
                </div>
            `;

            newDiv.html(innerContent);

            const deleteButton = $('<button>', {
                class: 'btn btn-danger btn-sm mt-2',
                text: lang === 'ar' ? 'حذف' : 'Delete',
                click: function() {
                    newDiv.remove();
                }
            });

            newDiv.find('.p-4').append(deleteButton);

            return newDiv;
        }

        function handleRemoveCard(button){
            $(button).closest('.benefitCard').remove()
        }

        function handleFileClicked(input,name){
            const container = $(input).closest('.slider-media-container');
            const previewDiv = container.find('.slider-media-list');
            const id = generateUniqueId()

            const contImgDev = $('<div>',{
                id:id,
                class :'p-2 img-container',
            })
             const inp = $('<input>',{
                 type:'file',
                 accept:"image/*, video/*",
                 hidden: true,
                 name : `${name}[${lastIndex}][value]`,
                 change:(e)=>handleFileChange(e,contImgDev,name),
             })


            contImgDev.append(inp)
            previewDiv.append(contImgDev)

            inp.click()
        }

        function handleFileChange(f,parent,name) {
            if (f.target.files.length == 0) {
                $(parent).remove()
                return;
            }
            var file = f.target.files[0]
            var isImage = true;
            if (file.type.startsWith('image/')) {
                isImage = true
            } else if (file.type.startsWith('video/')) {
                isImage = false
            } else {
                return
            }

            const img = $(isImage?'<img>':'<video>', {
                src: URL.createObjectURL(file),
                class:'media-item',
                style: 'width:100%; height:100%',
            });
            const type = $('<input>',{
                 type:'text',
                 hidden: true,
                 name : `${name}[${lastIndex++}][type]`,
                value:isImage?'img':'video'
            })

            const imgDev = $('<div>',{
                class :'d-flex ratio ratio-16x9 rounded overflow-hidden shadow position-relative',
                style: 'height: 81px;width:144px',
            })

            const closeButtonIcon = $('<div>',{
                class:'material-symbols-outlined m-auto',
                text:'close',
            })
            const closeButton = $('<div>',{
                class :'close-button',
                click:()=>handleRemoveImage(parent),
            })

            closeButton.append(closeButtonIcon)

            imgDev.append(img)
            imgDev.append(type)
            imgDev.append(closeButton)

            parent.append(imgDev)
            //filesList.push({type:isImage?'img':'video' , value:file, parentId :contImgDev.attr('id')});
        }
        function handleInputDivClicked(div){
            $(div).find('input')[0].click()
        }

        function handleRemoveImage(imgRemoveButton){
            const container = $(imgRemoveButton).closest('.img-container');
            filesList = filesList.filter(d=>d.parentId!=container.attr('id'))
            container.remove();
        }

        function handlePageTabClick(page){
            const url = new URL(window.location.href);
            url.searchParams.set('page', page);
            window.location.href = url.toString();
        }
        function fillFilesList(){

            var result = {};

            return result
        }
        function generateUniqueId(){ return Date.now() + '-' + Math.floor(Math.random() * 1000000); }
    </script>
@endpush
