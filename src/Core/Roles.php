<?php
declare(strict_types=1);

namespace App\Core;

final class Roles
{
    public const HR_MANAGER = 'HR_Manager';
    public const PROJECT_MANAGER = 'Project_Manager';
    public const PROJECT_ADMIN_OFFICER = 'Project_Administrative_Officer';
    public const FINANCE_MANAGER = 'Finance_Manager';
    public const CEO = 'CEO';

    public static function all(): array
    {
        return [
            self::HR_MANAGER,
            self::PROJECT_MANAGER,
            self::PROJECT_ADMIN_OFFICER,
            self::FINANCE_MANAGER,
            self::CEO,
        ];
    }
}

