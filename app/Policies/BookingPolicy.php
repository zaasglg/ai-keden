<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    /**
     * Determine whether the user can update the model (cancel booking).
     */
    public function update(User $user, Booking $booking): bool
    {
        // User can only cancel their own bookings
        return (string) $user->id === $booking->user_id;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Booking $booking): bool
    {
        // User can view their own bookings, or admin/inspector can view any
        return (string) $user->id === $booking->user_id 
            || in_array($user->role->value, ['admin', 'inspector']);
    }
}
