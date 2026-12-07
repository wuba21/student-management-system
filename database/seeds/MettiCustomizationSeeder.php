<?php

use App\AppMeta;
use App\Grade;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MettiCustomizationSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            $record = AppMeta::where('meta_key', 'institute_settings')->first();
            $settings = $record ? json_decode($record->meta_value, true) : [];

            if (!is_array($settings)) {
                throw new RuntimeException('Institute settings must contain valid JSON.');
            }

            $settings['name'] = 'TINISHU METTI HIGH SCHOOL';
            $settings['short_name'] = 'METTI';

            AppMeta::updateOrCreate(
                ['meta_key' => 'institute_settings'],
                ['meta_value' => json_encode($settings, JSON_UNESCAPED_UNICODE)]
            );
            AppMeta::updateOrCreate(
                ['meta_key' => 'language'],
                ['meta_value' => 'en']
            );
            AppMeta::updateOrCreate(
                ['meta_key' => 'disable_language'],
                ['meta_value' => '0']
            );

            $rules = [
                ['grade' => 1, 'point' => 4.00, 'marks_from' => 90, 'marks_upto' => 100],
                ['grade' => 2, 'point' => 3.75, 'marks_from' => 85, 'marks_upto' => 89],
                ['grade' => 3, 'point' => 3.50, 'marks_from' => 80, 'marks_upto' => 84],
                ['grade' => 4, 'point' => 3.00, 'marks_from' => 70, 'marks_upto' => 79],
                ['grade' => 5, 'point' => 2.00, 'marks_from' => 60, 'marks_upto' => 69],
                ['grade' => 6, 'point' => 1.00, 'marks_from' => 50, 'marks_upto' => 59],
                ['grade' => 7, 'point' => 0.00, 'marks_from' => 0, 'marks_upto' => 49],
            ];

            Grade::updateOrCreate(
                ['name' => 'Metti Demo Grades 9-12 (100 marks)'],
                ['rules' => json_encode($rules)]
            );
        });

        Cache::forget('app_settings');
        Cache::forget('app_permissions');
    }
}
