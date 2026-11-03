<?php

namespace App\Enums\Org;

use App\Enums\Concerns\EnumHelpers;

/**
 * 科室类型（org_department.type）。
 */
enum DepartmentType: string
{
    use EnumHelpers;

    case CLINICAL = 'CLINICAL';
    case MEDICAL_TECH = 'MEDICAL_TECH';
    case NURSING = 'NURSING';
    case ADMIN = 'ADMIN';
    case OTHER = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::CLINICAL => '临床科室',
            self::MEDICAL_TECH => '医技科室',
            self::NURSING => '护理单元',
            self::ADMIN => '行政科室',
            self::OTHER => '其他',
        };
    }
}
