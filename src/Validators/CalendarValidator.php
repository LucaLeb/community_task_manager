<?php
/**
 * CalendarValidator - Validates calendar event data
 */

declare(strict_types=1);

namespace App\Validators;

class CalendarValidator implements ValidatorInterface
{
    /**
     * Validate calendar event creation data
     */
    public function validate(array $data): array
    {
        $errors = [];

        // Validate title
        $title = trim($data['title'] ?? '');
        if (empty($title)) {
            $errors['title'] = 'El título es obligatorio';
        } elseif (mb_strlen($title) < 3) {
            $errors['title'] = 'El título debe tener al menos 3 caracteres';
        } elseif (mb_strlen($title) > 200) {
            $errors['title'] = 'El título no puede exceder 200 caracteres';
        }

        // Validate description (optional, max 1000 chars)
        $description = trim($data['description'] ?? '');
        if (!empty($description) && mb_strlen($description) > 1000) {
            $errors['description'] = 'La descripción no puede exceder 1000 caracteres';
        }

        // Validate month
        $month = (int)($data['event_month'] ?? 0);
        if ($month < 1 || $month > 12) {
            $errors['event_month'] = 'El mes debe estar entre 1 y 12';
        }

        // Validate day
        $day = (int)($data['event_day'] ?? 0);
        if ($day < 1 || $day > 31) {
            $errors['event_day'] = 'El día debe estar entre 1 y 31';
        }

        // Validate date combination (only if month and day are in valid range)
        if (empty($errors['event_month']) && empty($errors['event_day'])) {
            // Use checkdate() with a leap year to allow Feb 29
            if (!checkdate($month, $day, 2024)) {
                $errors['event_day'] = 'La combinación de mes y día no es válida';
            }
        }

        return $errors;
    }
}
