<?php

namespace Database\Seeders;

use App\IClass;
use Illuminate\Database\Seeder;

class EthiopianEducationStructureSeeder extends Seeder
{
    /**
     * Seed the Ethiopian secondary grades and streams.
     *
     * @return void
     */
    public function run()
    {
        $classes = [
            [
                'name' => 'Grade 9 - General Secondary',
                'numeric_value' => 92,
                'order' => 9,
                'group' => 'General Secondary',
                'have_elective_subject' => true,
            ],
            [
                'name' => 'Grade 10 - General Secondary',
                'numeric_value' => 93,
                'order' => 10,
                'group' => 'General Secondary',
                'have_elective_subject' => true,
            ],
            [
                'name' => 'Grade 11 - Natural Science',
                'numeric_value' => 94,
                'order' => 11,
                'group' => 'Natural Science',
                'have_elective_subject' => true,
            ],
            [
                'name' => 'Grade 11 - Social Science',
                'numeric_value' => 95,
                'order' => 11,
                'group' => 'Social Science',
                'have_elective_subject' => true,
            ],
            [
                'name' => 'Grade 12 - Natural Science',
                'numeric_value' => 96,
                'order' => 12,
                'group' => 'Natural Science',
                'have_elective_subject' => true,
            ],
            [
                'name' => 'Grade 12 - Social Science',
                'numeric_value' => 97,
                'order' => 12,
                'group' => 'Social Science',
                'have_elective_subject' => true,
            ],
        ];

        foreach ($classes as $class) {
            $existingByName = IClass::withTrashed()
                ->where('name', $class['name'])
                ->first();
            $existingByCode = IClass::withTrashed()
                ->where('numeric_value', $class['numeric_value'])
                ->first();

            if ($existingByName && (int) $existingByName->numeric_value !== $class['numeric_value']) {
                throw new RuntimeException(
                    "Class '{$class['name']}' already exists with a different registration code."
                );
            }

            if ($existingByCode && (!$existingByName || (int) $existingByCode->id !== (int) $existingByName->id)) {
                throw new RuntimeException(
                    "Registration code {$class['numeric_value']} is already assigned to '{$existingByCode->name}'."
                );
            }

            $candidate = (string) $class['numeric_value'];
            $hasPrefixConflict = IClass::withTrashed()
                ->where('numeric_value', '<>', $class['numeric_value'])
                ->get(['name', 'numeric_value'])
                ->first(function ($existing) use ($candidate) {
                    $existingCode = (string) $existing->numeric_value;

                    return strpos($candidate, $existingCode) === 0
                        || strpos($existingCode, $candidate) === 0;
                });

            if ($hasPrefixConflict) {
                throw new RuntimeException(
                    "Registration code {$candidate} overlaps with '{$hasPrefixConflict->name}'."
                );
            }
        }

        foreach ($classes as $class) {
            $exists = IClass::withTrashed()
                ->where('name', $class['name'])
                ->where('numeric_value', $class['numeric_value'])
                ->exists();

            if (!$exists) {
                IClass::create(array_merge([
                    'duration' => 1,
                    'have_selective_subject' => false,
                    'max_selective_subject' => null,
                    'status' => 1,
                ], $class));
            }
        }
    }
}
