<?php

namespace App\Console\Commands\ResourceLibrary;

use Illuminate\Console\Command;

class InitiateModels extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:initiate-models';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'initial creation of the model structure';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        //delivery_order_type
        $columns = ['name'];
        $children = ['delivery_orders'];
        $name = 'DeliveryOrderType';

        $data = [
            [
                'name' => 'DeliveryOrderType',
                '--cs' => ['name'],
                '--r' => ['delivery_orders']
            ],
            [
                'name' => 'CarDetail',
                '--cs' => ['name', 'type', 'company_manifactoried', 'note'],
                '--r' => ['delivery_orders']
            ],
            [
                'name' => 'DeliveryCompany',
                '--cs' => ['name', 'address', 'country', 'city', 'area', 'area_coverage'],
                '--r' => ['delivery_orders', 'delivery_men']
            ],
            [
                'name' => 'DeliveryMan',
                '--cs' => ['fname', 'lname', 'delivery_company_id', 'status', 'work_time'],
                '--r' => ['delivery_orders']
            ],
            [
                'name' => 'DeliveryOrder',
                '--cs' => ['delivery_man_id', 'take_car', 'car_detail_id', 'note', 'delivery_order_type_id', 'distance', 'order_code', 'delivery_company_id', 'expected_price', 'status'],
                '--r' => ['order_cost', 'addresses', 'delivery_order_detail', 'order_history']
            ],
            [
                'name' => 'OrderHistory',
                '--cs' => ['status', 'order_history', 'delivery_order_id'],
                '--r' => []
            ],
            [
                'name' => 'OrderCost',
                '--cs' => ['total_cast', 'tax', 'delivery_order_id', 'added_cost'],
                '--r' => []
            ],
            [
                'name' => 'Address',
                '--cs' => ['phone', 'email', 'city', 'area', 'street', 'home', 'floor', 'name', 'delivery_order_id', 'station_number', 'note', 'time_attending'],
                '--r' => []
            ],
            [
                'name' => 'DeliveryOrderDetail',
                '--cs' => ['name', 'hieght', 'width', 'tall', 'breakabel', 'description', 'delivery_order_id', 'number', 'note', 'wieght', 'fast'],
                '--r' => []
            ]
        ];
        foreach ($data as $model) {
            $this->call('make:s-model', ['name' => $model['name'], '--cs' => implode(',', $model['--cs']), '--r' => implode(',', $model['--r'])]);
        }



        /*$deliveryOrderColumns = ['delivery_men_id', 'take_car', 'car_details_id', 'note', 'delivery_order_type_id', 'distance', 'order_code', 'delivery_companies_id', 'expected_price', 'status'];
        $deliveryOrderRelations = ['order_cost', 'addresses', 'delivery_order_detail', 'order_history'];
        $this->call('make:s-model', ['name' => 'DeliveryOrder', '--cs' => implode(',', $deliveryOrderColumns), '--r' =>  implode(',', $deliveryOrderRelations)]);*/

        $this->info('All done!');
    }
}
