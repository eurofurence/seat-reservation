<?php

namespace App\Booking;

use App\Models\User;

class ImportBookingWriter
{
    /**
     * Build the raw booking insert rows for one event's confirmed import guests.
     * A guest with a User ID becomes that user's own booking; one without stays an admin booking.
     */
    public function rows(int $eventId, array $guests, ?string $createdByName = null): array
    {
        $now = now();
        $rows = [];

        $userIdByRemoteId = $this->userIdsByRemoteId($guests);

        foreach ($guests as $guest) {
            $remoteUserId = $guest['remote_user_id'] ?? null;
            $userId = $remoteUserId !== null ? $userIdByRemoteId[$remoteUserId] : null;
            $bookingCode = ($guest['booking_code'] ?? '') !== '' ? $guest['booking_code'] : null;
            $createdAt = ($guest['booked_at'] ?? null) !== null ? $guest['booked_at'] : $now;

            foreach ($guest['seat_ids'] as $seatId) {
                $rows[] = [
                    'type' => $userId !== null ? 'online' : 'admin',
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

    /**
     * Local user ids for every remote_id on these guests. Unknown remote_ids get a placeholder
     * account, which the login callback fills in (updateOrCreate by remote_id) on first login.
     */
    private function userIdsByRemoteId(array $guests): array
    {
        $guestNameByRemoteId = [];
        foreach ($guests as $guest) {
            $remoteUserId = $guest['remote_user_id'] ?? null;
            if ($remoteUserId !== null && ! isset($guestNameByRemoteId[$remoteUserId])) {
                $guestNameByRemoteId[$remoteUserId] = $guest['guest_name'];
            }
        }

        if ($guestNameByRemoteId === []) {
            return [];
        }

        $userIds = User::whereIn('remote_id', array_keys($guestNameByRemoteId))
            ->pluck('id', 'remote_id')
            ->all();

        foreach ($guestNameByRemoteId as $remoteUserId => $guestName) {
            $userIds[$remoteUserId] ??= User::create([
                'remote_id' => $remoteUserId,
                'name' => $guestName,
                'is_admin' => false,
            ])->id;
        }

        return $userIds;
    }
}
