<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\PaymentGatewayProvider;
use App\PaymentMethod;
use App\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'business_id',
    'order_id',
    'reference',
    'gateway',
    'method',
    'amount',
    'currency',
    'status',
    'external_transaction_id',
    'pse_bank_code',
    'pse_bank_name',
    'pse_person_type',
    'pse_document_type',
    'pse_document_number',
    'payer_email',
    'checkout_url',
    'gateway_payload',
    'verified_at',
    'paid_at',
])]
class Payment extends Model
{
    use BelongsToBusiness, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gateway' => PaymentGatewayProvider::class,
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'gateway_payload' => 'array',
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Get the order this payment belongs to.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the webhook events linked to this payment.
     */
    public function webhookEvents(): HasMany
    {
        return $this->hasMany(PaymentWebhookEvent::class)->latest('received_at');
    }

    /**
     * Determine whether the payment has been approved.
     */
    public function isApproved(): bool
    {
        return $this->status === PaymentStatus::Approved;
    }
}
