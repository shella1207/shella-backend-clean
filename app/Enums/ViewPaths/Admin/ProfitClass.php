<?php

namespace App\Enums\ViewPaths\Admin;


class ProfitClass
{
    const INDEX = [
        'uri' => '/',
        'view' => 'admin-views.profit-class.index'
    ];

    const CREATE = [
        'uri' => 'create',
        'view' => 'admin-views.profit-class.create'
    ];

    const UPDATE = [
        'uri' => 'update',
        'view' => 'admin-views.profit-class.edit'
    ];

    const DELETE = [
        'uri' => 'delete',
        'view' => ''
    ];
}
