<?php

namespace App\Booking;

use App\Models\User;

class ImportBookingWriter
{
    /**
     * Build the raw booking insert rows for one event's confirmed import guests.
     */
    public function rows(int $eventId, array $guests, ?string $createdByName = null): array
    {
        $now = now();
        $rows = [];

        $userIdByRemoteId = $this->resolveUserIds($guests);

        foreach ($guests as $guest) {
            $remoteUserId = $guest['remote_user_id'] ?? null;
            $userId = $remoteUserId !== null ? ($userIdByRemoteId[$remoteUserId] ?? null) : null;
            $bookingCode = ($guest['booking_code'] ?? '') !== '' ? $guest['booking_code'] : null;
            $createdAt = ($guest['booked_at'] ?? null) !== null ? $guest['booked_at'] : $now;

            foreach ($guest['seat_ids'] as $seatId) {
                $rows[] = [
                    'type' => 'admin',
                    'event_id' => $eventId,
                    'user_id' => $userId,
                    'created_by_name' => $createdByName,
                    'seat_id' => $seatId,
                    'name' => $guest['guest_name'],
                    'comment' => $guest['comment'] ?? null,
                    // One code shared across a guest's seats, as the reservation flow does.
                    'booking_code' => $bookingCode,
                    'picked_up_at' => $guest['picked_up_at'] ?? null,
                    'created_at' => $createdAt,
                    'updated_at' => $now,
                ];
            }
        }

        return $rows;
    }

    /** Map the distinct remote_ids present on these guests to their local user ids in one query. */
    private function resolveUserIds(array $guests): array
    {
        $remoteIds = array_values(array_unique(array_filter(
            array_map(fn ($guest) => $guest['remote_user_id'] ?? null, $guests),
            fn ($id) => $id !== null && $id !== ''
        )));

        if ($remoteIds === []) {
            return [];
        }

        return User::whereIn('remote_id', $remoteIds)
            ->pluck('id', 'remote_id')
            ->all();
    }
}
