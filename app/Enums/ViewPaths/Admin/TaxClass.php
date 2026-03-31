<?php

namespace App\Enums\ViewPaths\Admin;


class TaxClass
{
    const INDEX = [
        'uri' => '/',
        'view' => 'admin-views.tax-class.index'
    ];

    const CREATE = [
        'uri' => 'create',
        'view' => 'admin-views.tax-class.create'
    ];

    const UPDATE = [
        'uri' => 'update',
        'view' => 'admin-views.tax-class.edit'
    ];

    const DELETE = [
        'uri' => 'delete',
        'view' => ''
    ];
}
