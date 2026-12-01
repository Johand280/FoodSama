<?php

namespace App\Models;

use App\PaymentGatewayProvider;
use Database\Factories\BusinessFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'phone',
    'email',
    'address',
    'tax_id',
    'tax_rate',
    'currency',
    'order_counter',
    'receipt_counter',
    'payment_gateway',
    'pse_enabled',
    'payment_public_key',
    'payment_integrity_secret',
    'payment_events_secret',
])]
class Business extends Model
{
    /** @use HasFactory<BusinessFactory> */
    use HasFactory;

    protected $attributes = [
        'currency' => 'COP',
        'payment_gateway' => 'sandbox',
        'pse_enabled' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tax_rate' => 'decimal:2',
            'order_counter' => 'integer',
            'receipt_counter' => 'integer',
            'payment_gateway' => PaymentGatewayProvider::class,
            'pse_enabled' => 'boolean',
            'payment_integrity_secret' => 'encrypted',
            'payment_events_secret' => 'encrypted',
        ];
    }

    /**
     * Get the users that belong to the business.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get the menu items for the business.
     */
    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }

    /**
     * Get the orders for the business.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the receipts for the business.
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    /**
     * Get the operating expenses for the business.
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * Get the payment transactions for the business.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Get the payment webhook events for the business.
     */
    public function paymentWebhookEvents(): HasMany
    {
        return $this->hasMany(PaymentWebhookEvent::class);
    }

    /**
     * Get the support and contact messages submitted by the business.
     */
    public function contactMessages(): HasMany
    {
        return $this->hasMany(ContactMessage::class);
    }

    /**
     * Determine whether PSE online payments are enabled for this business.
     */
    public function supportsPsePayments(): bool
    {
        return $this->payment_gateway !== PaymentGatewayProvider::Disabled && $this->pse_enabled;
    }

    /**
     * Resolve the secret used to sign and verify payment webhooks for this business.
     */
    public function resolvedEventsSecret(): string
    {
        if (is_string($this->payment_events_secret) && $this->payment_events_secret !== '') {
            return $this->payment_events_secret;
        }

        if ($this->payment_gateway === PaymentGatewayProvider::Wompi) {
            return (string) config('services.wompi.events_secret', '');
        }

        return (string) (config('services.payments.sandbox_secret')
            ?: hash_hmac('sha256', "foodsama-sandbox-{$this->id}", (string) config('app.key')));
    }
}
