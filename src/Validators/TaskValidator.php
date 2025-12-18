<?php
/**
 * TaskValidator - Validates task data
 */

declare(strict_types=1);

namespace App\Validators;

class TaskValidator implements ValidatorInterface
{
    /**
     * Validate task creation data
     */
    public function validate(array $data): array
    {
        $errors = [];

        // Title validation
        if (empty($data['title'])) {
            $errors['title'] = 'El título es obligatorio';
        } elseif (strlen($data['title']) < 3) {
            $errors['title'] = 'El título debe tener al menos 3 caracteres';
        } elseif (strlen($data['title']) > 200) {
            $errors['title'] = 'El título no debe exceder 200 caracteres';
        }

        // Description validation (optional)
        if (!empty($data['description']) && strlen($data['description']) > 1000) {
            $errors['description'] = 'La descripción no debe exceder 1000 caracteres';
        }

        // Assigned to validation
        if (empty($data['assigned_to']) || !is_numeric($data['assigned_to'])) {
            $errors['assigned_to'] = 'Debe asignar la tarea a un usuario';
        } elseif ((int)$data['assigned_to'] <= 0) {
            $errors['assigned_to'] = 'Usuario asignado inválido';
        }

        return $errors;
    }

    /**
     * Validate task completion data
     */
    public function validateCompletion(array $data): array
    {
        $errors = [];

        // Observations validation
        if (empty($data['observations'])) {
            $errors['observations'] = 'Las observaciones son obligatorias al completar una tarea';
        } elseif (strlen($data['observations']) > 1000) {
            $errors['observations'] = 'Las observaciones no deben exceder 1000 caracteres';
        }

        // Amount spent validation (optional)
        if (!empty($data['amount_spent'])) {
            if (!is_numeric($data['amount_spent'])) {
                $errors['amount_spent'] = 'El monto debe ser un número válido';
            } elseif ((float)$data['amount_spent'] < 0) {
                $errors['amount_spent'] = 'El monto no puede ser negativo';
            } elseif ((float)$data['amount_spent'] > 9999999.99) {
                $errors['amount_spent'] = 'El monto es demasiado grande';
            }
        }

        return $errors;
    }
}
