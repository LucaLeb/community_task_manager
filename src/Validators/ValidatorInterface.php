<?php
/**
 * ValidatorInterface - Contract for validators
 */

declare(strict_types=1);

namespace App\Validators;

interface ValidatorInterface
{
    public function validate(array $data): array;
}
