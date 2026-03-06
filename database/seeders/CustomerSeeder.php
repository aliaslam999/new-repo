<?php

namespace Database\Seeders;

use Botble\Base\Supports\BaseSeeder;
use Botble\Ecommerce\Models\Address;
use Botble\Ecommerce\Models\Customer;
use Carbon\Carbon;

class CustomerSeeder extends BaseSeeder
{
    public function run(): void
    {
        $this->uploadFiles('customers');

        Customer::query()->truncate();
        Address::query()->truncate();

        $customers = [
            'john.smith@botble.com',
            'customer@botble.com',
        ];

        foreach ($customers as $item) {
            $customer = Customer::query()->create([
                'name' => 'John Smith',
                'email' => $item,
                'password' => bcrypt('12345678'),
                'phone' => '+15555555555',
                'avatar' => 'customers/' . rand(1, 8) . '.jpg',
                'dob' => Carbon::now()->subYears(rand(20, 50))->subDays(rand(1, 30)),
            ]);

            $customer->confirmed_at = Carbon::now();
            $customer->save();

            Address::query()->create([
                'name' => $customer->name,
                'phone' => '+15555555555',
                'email' => $customer->email,
                'country' => 'US',
                'state' => 'New York',
                'city' => 'New York',
                'address' => '123 Main St',
                'zip_code' => '10001',
                'customer_id' => $customer->id,
                'is_default' => true,
            ]);

            Address::query()->create([
                'name' => $customer->name,
                'phone' => '+15555555555',
                'email' => $customer->email,
                'country' => 'US',
                'state' => 'New York',
                'city' => 'New York',
                'address' => '456 Elm St',
                'zip_code' => '10002',
                'customer_id' => $customer->id,
                'is_default' => false,
            ]);
        }

        for ($i = 0; $i < 8; $i++) {
            $customer = Customer::query()->create([
                'name' => 'Customer ' . ($i + 1),
                'email' => 'customer' . ($i + 1) . '@botble.com',
                'password' => bcrypt('12345678'),
                'phone' => '+1555555555' . $i,
                'avatar' => 'customers/' . ($i + 1) . '.jpg',
                'dob' => Carbon::now()->subYears(rand(20, 50))->subDays(rand(1, 30)),
            ]);

            $customer->confirmed_at = Carbon::now();
            $customer->save();

            Address::query()->create([
                'name' => $customer->name,
                'phone' => '+1555555555' . $i,
                'email' => $customer->email,
                'country' => 'US',
                'state' => 'New York',
                'city' => 'New York',
                'address' => '789 Oak St',
                'zip_code' => '10003',
                'customer_id' => $customer->id,
                'is_default' => true,
            ]);
        }
    }
}
