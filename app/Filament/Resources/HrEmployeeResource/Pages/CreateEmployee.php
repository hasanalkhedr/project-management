<?php

namespace App\Filament\Resources\HrEmployeeResource\Pages;

use App\Filament\Resources\HrEmployeeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployee extends CreateRecord
{
    protected static string $resource = HrEmployeeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Calculate total salary
        $data['total_salary'] = ($data['basic_salary'] ?? 0) +
                               ($data['housing_allowance'] ?? 0) +
                               ($data['transportation_allowance'] ?? 0) +
                               ($data['other_allowances'] ?? 0);

        return $data;
    }
}
