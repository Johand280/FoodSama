<?php

namespace App\Models;

use App\ContactAudience;
use App\ContactStatus;
use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'business_id',
    'user_id',
    'ticket_number',
    'audience',
    'name',
    'email',
    'phone',
    'restaurant_name',
    'subject',
    'message',
    'status',
])]
class ContactMessage extends Model
{
    use BelongsToBusiness;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audience' => ContactAudience::class,
            'status' => ContactStatus::class,
        ];
    }

    /**
     * Get the authenticated user who submitted the message, if any.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
