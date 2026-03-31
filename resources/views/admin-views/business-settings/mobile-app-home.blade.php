@extends('layouts.admin.app')

@section('title', translate('messages.mobile_app_home_screen'))

@push('css_or_js')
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
                    {{ translate('business_setup') }}
                </span>
            </h1>

            @include('admin-views.business-settings.partials.nav-menu')

        </div>

        <!-- Main Content -->
        <div class="card">
            <form action="{{ route('admin.business-settings.update-mobile-app') }}" method="POST">
                @csrf
                <div class="card-body">
                    <div class="form-group row align-items-center mb-3">
                        <label class="col-sm-3 col-form-label" for="categories_section">Categories Section</label>
                        <div class="col-sm-9">
                            <input type="hidden" name="categories_section" value="0">
                            <label class="toggle-switch toggle-switch-sm" for="categories_section">
                                <input type="checkbox" class="toggle-switch-input" name="categories_section" id="categories_section" value="1"
                                {{isset($categories_section) && $categories_section == '1' ? 'checked' : ''}}>
                                <span class="toggle-switch-label">
                                    <span class="toggle-switch-indicator"></span>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group row align-items-center mb-3">
                        <label class="col-sm-3 col-form-label" for="banners_section">Banners Section</label>
                        <div class="col-sm-9">
                            <input type="hidden" name="banners_section" value="0">
                            <label class="toggle-switch toggle-switch-sm" for="banners_section">
                                <input type="checkbox" class="toggle-switch-input" name="banners_section" id="banners_section" value="1"
                                {{isset($banners_section) && $banners_section == '1' ? 'checked' : ''}}>
                                <span class="toggle-switch-label">
                                    <span class="toggle-switch-indicator"></span>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group row align-items-center mb-3">
                        <label class="col-sm-3 col-form-label" for="visit_again_section">Visit Again Section</label>
                        <div class="col-sm-9">
                            <input type="hidden" name="visit_again_section" value="0">
                            <label class="toggle-switch toggle-switch-sm" for="visit_again_section">
                                <input type="checkbox" class="toggle-switch-input" name="visit_again_section" id="visit_again_section" value="1"
                                {{isset($visit_again_section) && $visit_again_section == '1' ? 'checked' : ''}}>
                                <span class="toggle-switch-label">
                                    <span class="toggle-switch-indicator"></span>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group row align-items-center mb-3">
                        <label class="col-sm-3 col-form-label" for="popular_products_section">Popular Products Section</label>
                        <div class="col-sm-9">
                            <input type="hidden" name="popular_products_section" value="0">
                            <label class="toggle-switch toggle-switch-sm" for="popular_products_section">
                                <input type="checkbox" class="toggle-switch-input" name="popular_products_section" id="popular_products_section" value="1"
                                {{isset($popular_products_section) && $popular_products_section == '1' ? 'checked' : ''}}>
                                <span class="toggle-switch-label">
                                    <span class="toggle-switch-indicator"></span>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group row align-items-center mb-3">
                        <label class="col-sm-3 col-form-label" for="flash_sales_section">Flash Sales Section</label>
                        <div class="col-sm-9">
                            <input type="hidden" name="flash_sales_section" value="0">
                            <label class="toggle-switch toggle-switch-sm" for="flash_sales_section">
                                <input type="checkbox" class="toggle-switch-input" name="flash_sales_section" id="flash_sales_section" value="1"
                                {{isset($flash_sales_section) && $flash_sales_section == '1' ? 'checked' : ''}}>
                                <span class="toggle-switch-label">
                                    <span class="toggle-switch-indicator"></span>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group row align-items-center mb-3">
                        <label class="col-sm-3 col-form-label" for="campaigns_basic_section">Campaigns Basic Section</label>
                        <div class="col-sm-9">
                            <input type="hidden" name="campaigns_basic_section" value="0">
                            <label class="toggle-switch toggle-switch-sm" for="campaigns_basic_section">
                                <input type="checkbox" class="toggle-switch-input" name="campaigns_basic_section" id="campaigns_basic_section" value="1"
                                {{isset($campaigns_basic_section) && $campaigns_basic_section == '1' ? 'checked' : ''}}>
                                <span class="toggle-switch-label">
                                    <span class="toggle-switch-indicator"></span>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group row align-items-center mb-3">
                        <label class="col-sm-3 col-form-label" for="advertisement_list_section">Advertisement List Section</label>
                        <div class="col-sm-9">
                            <input type="hidden" name="advertisement_list_section" value="0">
                            <label class="toggle-switch toggle-switch-sm" for="advertisement_list_section">
                                <input type="checkbox" class="toggle-switch-input" name="advertisement_list_section" id="advertisement_list_section" value="1"
                                {{isset($advertisement_list_section) && $advertisement_list_section == '1' ? 'checked' : ''}}>
                                <span class="toggle-switch-label">
                                    <span class="toggle-switch-indicator"></span>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group row align-items-center mb-3">
                        <label class="col-sm-3 col-form-label" for="popular_stores_section">Popular Stores Section</label>
                        <div class="col-sm-9">
                            <input type="hidden" name="popular_stores_section" value="0">
                            <label class="toggle-switch toggle-switch-sm" for="popular_stores_section">
                                <input type="checkbox" class="toggle-switch-input" name="popular_stores_section" id="popular_stores_section" value="1"
                                {{isset($popular_stores_section) && $popular_stores_section == '1' ? 'checked' : ''}}>
                                <span class="toggle-switch-label">
                                    <span class="toggle-switch-indicator"></span>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group row align-items-center mb-3">
                        <label class="col-sm-3 col-form-label" for="brand_section">Brand Section</label>
                        <div class="col-sm-9">
                            <input type="hidden" name="brand_section" value="0">
                            <label class="toggle-switch toggle-switch-sm" for="brand_section">
                                <input type="checkbox" class="toggle-switch-input" name="brand_section" id="brand_section" value="1"
                                {{isset($brand_section) && $brand_section == '1' ? 'checked' : ''}}>
                                <span class="toggle-switch-label">
                                    <span class="toggle-switch-indicator"></span>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group row align-items-center mb-3">
                        <label class="col-sm-3 col-form-label" for="discounted_products_section">Discounted Products Section</label>
                        <div class="col-sm-9">
                            <input type="hidden" name="discounted_products_section" value="0">
                            <label class="toggle-switch toggle-switch-sm" for="discounted_products_section">
                                <input type="checkbox" class="toggle-switch-input" name="discounted_products_section" id="discounted_products_section" value="1"
                                {{isset($discounted_products_section) && $discounted_products_section == '1' ? 'checked' : ''}}>
                                <span class="toggle-switch-label">
                                    <span class="toggle-switch-indicator"></span>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group row align-items-center mb-3">
                        <label class="col-sm-3 col-form-label" for="most_reviewed_products_section">Most Reviewed Products Section</label>
                        <div class="col-sm-9">
                            <input type="hidden" name="most_reviewed_products_section" value="0">
                            <label class="toggle-switch toggle-switch-sm" for="most_reviewed_products_section">
                                <input type="checkbox" class="toggle-switch-input" name="most_reviewed_products_section" id="most_reviewed_products_section" value="1"
                                {{isset($most_reviewed_products_section) && $most_reviewed_products_section == '1' ? 'checked' : ''}}>
                                <span class="toggle-switch-label">
                                    <span class="toggle-switch-indicator"></span>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group row align-items-center mb-3">
                        <label class="col-sm-3 col-form-label" for="top_stores_offers_near_me_section">Top Stores Offers Near Me Section</label>
                        <div class="col-sm-9">
                            <input type="hidden" name="top_stores_offers_near_me_section" value="0">
                            <label class="toggle-switch toggle-switch-sm" for="top_stores_offers_near_me_section">
                                <input type="checkbox" class="toggle-switch-input" name="top_stores_offers_near_me_section" id="top_stores_offers_near_me_section" value="1"
                                {{isset($top_stores_offers_near_me_section) && $top_stores_offers_near_me_section == '1' ? 'checked' : ''}}>
                                <span class="toggle-switch-label">
                                    <span class="toggle-switch-indicator"></span>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group row align-items-center mb-3">
                        <label class="col-sm-3 col-form-label" for="featured_products_section">Featured Products Section</label>
                        <div class="col-sm-9">
                            <input type="hidden" name="featured_products_section" value="0">
                            <label class="toggle-switch toggle-switch-sm" for="featured_products_section">
                                <input type="checkbox" class="toggle-switch-input" name="featured_products_section" id="featured_products_section" value="1"
                                {{isset($featured_products_section) && $featured_products_section == '1' ? 'checked' : ''}}>
                                <span class="toggle-switch-label">
                                    <span class="toggle-switch-indicator"></span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="text-right">
                        <button type="submit" class="btn btn-primary">{{ translate('messages.save') }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('script_2')


@endpush
