<?php
/**
 * CalendarService - Business logic for calendar events
 */

declare(strict_types=1);

namespace App\Services;

use App\Repositories\CalendarEventRepository;
use App\Validators\CalendarValidator;
use App\DTOs\CreateEventDTO;

class CalendarService
{
    private CalendarEventRepository $calendarRepository;
    private CalendarValidator $validator;

    public function __construct(
        CalendarEventRepository $calendarRepository,
        CalendarValidator $validator
    ) {
        $this->calendarRepository = $calendarRepository;
        $this->validator = $validator;
    }

    /**
     * Get all active events visible to user
     */
    public function getAllActiveEvents(int $userId): array
    {
        return $this->calendarRepository->findAllActive($userId);
    }

    /**
     * Create new calendar event
     */
    public function createEvent(array $data, int $creatorId): array
    {
        // Validate input
        $errors = $this->validator->validate($data);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Create DTO
        $dto = CreateEventDTO::fromArray($data);

        // Prepare data for repository
        $eventData = $dto->toArray();
        $eventData['created_by'] = $creatorId;

        // Create event
        $eventId = $this->calendarRepository->create($eventData);

        if ($eventId > 0) {
            // NOTE: Alert generation (3 months and 30 days before) will be handled
            // by a cron worker in future PASO. For now, just create the event.

            return [
                'success' => true,
                'message' => 'Evento creado exitosamente',
                'event_id' => $eventId,
            ];
        }

        return [
            'success' => false,
            'error' => 'No se pudo crear el evento',
        ];
    }

    /**
     * Deactivate event (soft delete)
     * Only creator can deactivate their own event
     */
    public function deactivateEvent(int $eventId, int $userId): array
    {
        // Get event to verify ownership
        $event = $this->calendarRepository->find($eventId);

        if (!$event) {
            return ['success' => false, 'error' => 'Evento no encontrado'];
        }

        // Verify ownership
        if ((int)$event['created_by'] !== $userId) {
            return ['success' => false, 'error' => 'Solo el creador puede eliminar este evento'];
        }

        // Deactivate event
        $success = $this->calendarRepository->deactivate($eventId);

        if ($success) {
            return [
                'success' => true,
                'message' => 'Evento eliminado exitosamente',
            ];
        }

        return [
            'success' => false,
            'error' => 'No se pudo eliminar el evento',
        ];
    }

    /**
     * Calculate alert dates for an event
     * Returns array with 'three_months_before' and 'thirty_days_before' as [month, day]
     *
     * NOTE: This is prepared for future alert generation worker (PASO 8)
     * Not used in PASO 7
     */
    public function calculateAlertDates(int $eventMonth, int $eventDay): array
    {
        // Calculate 3 months before
        $threeMonthsBefore = $eventMonth - 3;
        if ($threeMonthsBefore < 1) {
            $threeMonthsBefore += 12; // Wrap to previous year
        }

        // Calculate 30 days before (approximate - use same day in previous month)
        $thirtyDaysBefore = $eventMonth - 1;
        if ($thirtyDaysBefore < 1) {
            $thirtyDaysBefore = 12; // December
        }

        return [
            'three_months_before' => ['month' => $threeMonthsBefore, 'day' => $eventDay],
            'thirty_days_before' => ['month' => $thirtyDaysBefore, 'day' => $eventDay],
        ];
    }
}
