<?php

namespace Tests\Feature;

use App\ContactAudience;
use App\Models\Business;
use App\Models\ContactMessage;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\User;
use App\OrderStatus;
use App\PaymentGatewayProvider;
use App\PaymentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentsAndContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_button_is_visible_only_in_authenticated_panel_and_redirects_to_home(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Cerrar sesión');

        $this->get(route('contact.create'))
            ->assertOk()
            ->assertDontSee('Cerrar sesión');

        $business = Business::factory()->create();
        $owner = User::factory()->for($business)->create(['role' => 'owner']);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Cerrar sesión');

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Cerrar sesión');

        $this->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_customer_can_complete_pse_payment_through_sandbox_simulator_webhook(): void
    {
        $business = Business::factory()->create([
            'slug' => 'la-parrilla-co',
            'payment_gateway' => PaymentGatewayProvider::Sandbox,
            'pse_enabled' => true,
        ]);
        $menuItem = MenuItem::factory()->for($business)->create([
            'price' => '25000.00',
            'cost' => '12000.00',
        ]);

        $this->post(route('public.orders.store', $business->slug), [
            'customer_name' => 'Valentina Rojas',
            'customer_phone' => '+57 311 222 3344',
            'channel' => 'takeaway',
            'idempotency_key' => (string) Str::uuid(),
            'items' => [$menuItem->id => ['quantity' => 2]],
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        // Mark delivered first so approving PSE automatically issues a receipt
        $order->update([
            'status' => OrderStatus::Delivered,
            'delivered_at' => now(),
        ]);

        $this->get(route('public.orders.show', [$business->slug, $order->public_token]))
            ->assertOk()
            ->assertSee('Pagar con PSE');

        $this->get(route('public.payments.pse', [$business->slug, $order->public_token]))
            ->assertOk()
            ->assertSee('Apartado de pagos por PSE')
            ->assertSee('Bancolombia');

        $response = $this->post(route('public.payments.pse.store', [$business->slug, $order->public_token]), [
            'bank_code' => '1007',
            'person_type' => 'natural',
            'document_type' => 'CC',
            'document_number' => '1061700999',
            'payer_email' => 'valentina@example.test',
        ]);

        $payment = Payment::query()->sole();
        $response->assertRedirect(route('public.payments.pse.simulator', [$business->slug, $payment->reference]));

        $this->get(route('public.payments.pse.simulator', [$business->slug, $payment->reference]))
            ->assertOk()
            ->assertSee('Bancolombia')
            ->assertSee($payment->reference);

        $this->post(route('public.payments.pse.simulator.complete', [$business->slug, $payment->reference]), [
            'decision' => 'APPROVED',
        ])->assertRedirect(route('public.orders.show', [$business->slug, $order->public_token]));

        $payment->refresh();
        $order->refresh();

        $this->assertSame(PaymentStatus::Approved, $payment->status);
        $this->assertNotNull($payment->verified_at);
        $this->assertNotNull($payment->paid_at);
        $this->assertNotNull($order->paid_at);
        $this->assertNotNull($order->completed_at);
        $this->assertNotNull($order->sold_at);
        $this->assertDatabaseCount('receipts', 1);
        $this->assertDatabaseHas('payment_webhook_events', [
            'payment_id' => $payment->id,
            'gateway' => 'sandbox',
            'signature_valid' => true,
            'status' => 'processed',
        ]);
    }

    public function test_declined_sandbox_pse_payment_leaves_order_unpaid(): void
    {
        $business = Business::factory()->create([
            'slug' => 'arepas-del-sur',
            'payment_gateway' => PaymentGatewayProvider::Sandbox,
            'pse_enabled' => true,
        ]);
        $menuItem = MenuItem::factory()->for($business)->create(['price' => '15000.00']);

        $this->post(route('public.orders.store', $business->slug), [
            'customer_name' => 'Carlos Ruiz',
            'customer_phone' => '+57 315 000 1122',
            'channel' => 'takeaway',
            'idempotency_key' => (string) Str::uuid(),
            'items' => [$menuItem->id => ['quantity' => 1]],
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->post(route('public.payments.pse.store', [$business->slug, $order->public_token]), [
            'bank_code' => '1507',
            'person_type' => 'natural',
            'document_type' => 'CC',
            'document_number' => '100200300',
            'payer_email' => 'carlos@example.test',
        ])->assertRedirect();

        $payment = Payment::query()->sole();

        $this->post(route('public.payments.pse.simulator.complete', [$business->slug, $payment->reference]), [
            'decision' => 'DECLINED',
        ])->assertRedirect();

        $payment->refresh();
        $order->refresh();

        $this->assertSame(PaymentStatus::Declined, $payment->status);
        $this->assertNull($order->paid_at);
        $this->assertDatabaseHas('order_events', [
            'order_id' => $order->id,
            'event_type' => 'payment_failed',
            'to_value' => 'declined',
        ]);
    }

    public function test_wompi_webhook_verifies_sha256_signature_amount_and_idempotency(): void
    {
        $eventsSecret = 'test_events_secret_wompi_123';
        $business = Business::factory()->create([
            'payment_gateway' => PaymentGatewayProvider::Wompi,
            'pse_enabled' => true,
            'payment_public_key' => 'pub_test_demo',
            'payment_integrity_secret' => 'test_integrity_secret_wompi_123',
            'payment_events_secret' => $eventsSecret,
        ]);
        $order = Order::factory()->for($business)->create([
            'total' => '42000.00',
            'subtotal' => '42000.00',
        ]);
        $payment = Payment::create([
            'business_id' => $business->id,
            'order_id' => $order->id,
            'reference' => 'FS-WOMPI-REF-001',
            'gateway' => PaymentGatewayProvider::Wompi,
            'method' => 'pse',
            'amount' => '42000.00',
            'currency' => 'COP',
            'status' => PaymentStatus::Pending,
            'pse_bank_code' => '1051',
            'pse_bank_name' => 'Banco Davivienda',
        ]);

        // 1. Invalid signature must return 401 and leave order unpaid
        $invalidPayload = $this->buildWompiWebhookPayload(
            transactionId: 'tx-wompi-999',
            reference: $payment->reference,
            status: 'APPROVED',
            amountInCents: 4200000,
            eventsSecret: 'wrong-secret',
        );

        $this->postJson(route('webhooks.payments', 'wompi'), $invalidPayload)
            ->assertUnauthorized();

        $this->assertNull($order->fresh()->paid_at);
        $this->assertDatabaseHas('payment_webhook_events', [
            'payment_id' => $payment->id,
            'signature_valid' => false,
            'status' => 'rejected',
        ]);

        // 2. Valid signature with mismatched amount must return 422
        $mismatchedPayload = $this->buildWompiWebhookPayload(
            transactionId: 'tx-wompi-999',
            reference: $payment->reference,
            status: 'APPROVED',
            amountInCents: 100000,
            eventsSecret: $eventsSecret,
        );

        $this->postJson(route('webhooks.payments', 'wompi'), $mismatchedPayload)
            ->assertUnprocessable();

        $this->assertNull($order->fresh()->paid_at);

        // 3. Valid signature and matching amount confirms payment
        $validPayload = $this->buildWompiWebhookPayload(
            transactionId: 'tx-wompi-999',
            reference: $payment->reference,
            status: 'APPROVED',
            amountInCents: 4200000,
            eventsSecret: $eventsSecret,
        );

        $this->postJson(route('webhooks.payments', 'wompi'), $validPayload)
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => 'processed']);

        $payment->refresh();
        $order->refresh();

        $this->assertSame(PaymentStatus::Approved, $payment->status);
        $this->assertSame('tx-wompi-999', $payment->external_transaction_id);
        $this->assertNotNull($order->paid_at);

        // 4. Duplicate webhook is idempotent and ignored
        $this->postJson(route('webhooks.payments', 'wompi'), $validPayload)
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => 'ignored']);

        $this->assertSame(1, $order->events()->where('event_type', 'payment')->count());
        $this->assertSame(4, PaymentWebhookEvent::query()->where('payment_id', $payment->id)->count());
    }

    public function test_staff_can_verify_wompi_payment_status_and_businesses_are_isolated(): void
    {
        Http::fake([
            'https://sandbox.wompi.co/v1/transactions*' => Http::response([
                'data' => [
                    [
                        'id' => 'wompi-tx-555',
                        'reference' => 'FS-API-CHECK-1',
                        'status' => 'APPROVED',
                    ],
                ],
            ], 200),
        ]);

        $business = Business::factory()->create([
            'payment_gateway' => PaymentGatewayProvider::Wompi,
            'payment_public_key' => 'pub_test_123',
        ]);
        $otherBusiness = Business::factory()->create();
        $owner = User::factory()->for($business)->create(['role' => 'owner']);
        $employee = User::factory()->for($business)->create(['role' => 'employee']);
        $otherUser = User::factory()->for($otherBusiness)->create(['role' => 'owner']);

        $order = Order::factory()->for($business)->create(['total' => '30000.00']);
        $payment = Payment::create([
            'business_id' => $business->id,
            'order_id' => $order->id,
            'reference' => 'FS-API-CHECK-1',
            'gateway' => PaymentGatewayProvider::Wompi,
            'method' => 'pse',
            'amount' => '30000.00',
            'currency' => 'COP',
            'status' => PaymentStatus::Pending,
            'pse_bank_code' => '1007',
            'pse_bank_name' => 'Bancolombia',
        ]);

        $this->actingAs($otherUser)
            ->post(route('payments.verify', $payment))
            ->assertNotFound();

        $this->actingAs($employee)
            ->put(route('settings.payments.update'), [
                'payment_gateway' => 'sandbox',
            ])
            ->assertForbidden();

        $this->actingAs($owner)
            ->put(route('settings.payments.update'), [
                'payment_gateway' => 'wompi',
                'pse_enabled' => '1',
                'payment_public_key' => 'pub_test_updated',
            ])
            ->assertRedirect();

        $this->assertSame('pub_test_updated', $business->fresh()->payment_public_key);

        $this->actingAs($employee)
            ->get(route('payments.index'))
            ->assertOk()
            ->assertSee('FS-API-CHECK-1');

        $this->post(route('payments.verify', $payment))
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Approved, $payment->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);
    }

    public function test_contact_section_supports_technical_support_and_restaurants_with_tenant_isolation(): void
    {
        $this->get(route('contact.create'))
            ->assertOk()
            ->assertSee('Soporte técnico')
            ->assertSee('Restaurantes y alianzas');

        // Restaurant inquiries require restaurant_name
        $this->post(route('contact.store'), [
            'audience' => ContactAudience::Restaurants->value,
            'name' => 'Mateo Gómez',
            'email' => 'mateo@asador.test',
            'subject' => 'Afiliación de restaurante',
            'message' => 'Queremos activar Food-Sama para nuestra sede principal.',
        ])->assertSessionHasErrors('restaurant_name');

        $this->post(route('contact.store'), [
            'audience' => ContactAudience::Restaurants->value,
            'name' => 'Mateo Gómez',
            'email' => 'mateo@asador.test',
            'phone' => '+57 320 111 2233',
            'restaurant_name' => 'Asador del Cauca',
            'subject' => 'Afiliación de restaurante',
            'message' => 'Queremos activar Food-Sama para nuestra sede principal.',
        ])->assertRedirect();

        $this->assertDatabaseHas('contact_messages', [
            'audience' => 'restaurants',
            'restaurant_name' => 'Asador del Cauca',
            'business_id' => null,
        ]);

        $businessA = Business::factory()->create(['name' => 'Restaurante A']);
        $businessB = Business::factory()->create(['name' => 'Restaurante B']);
        $userA = User::factory()->for($businessA)->create(['role' => 'owner']);
        $userB = User::factory()->for($businessB)->create(['role' => 'owner']);

        $this->actingAs($userA)
            ->post(route('support.store'), [
                'audience' => ContactAudience::TechnicalSupport->value,
                'name' => $userA->name,
                'email' => $userA->email,
                'phone' => $businessA->phone,
                'restaurant_name' => $businessA->name,
                'subject' => 'Ayuda con webhook PSE del negocio A',
                'message' => 'Necesitamos validar la firma de eventos de nuestra pasarela.',
            ])
            ->assertRedirect(route('support.index'));

        $this->actingAs($userA)
            ->get(route('support.index'))
            ->assertOk()
            ->assertSee('Ayuda con webhook PSE del negocio A')
            ->assertDontSee('Afiliación de restaurante');

        $this->actingAs($userB)
            ->get(route('support.index'))
            ->assertOk()
            ->assertDontSee('Ayuda con webhook PSE del negocio A');

        $this->assertSame(2, ContactMessage::query()->withoutGlobalScopes()->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function buildWompiWebhookPayload(
        string $transactionId,
        string $reference,
        string $status,
        int $amountInCents,
        string $eventsSecret,
    ): array {
        $timestamp = now()->timestamp;
        $properties = ['transaction.id', 'transaction.status', 'transaction.amount_in_cents'];
        $checksum = hash('sha256', "{$transactionId}{$status}{$amountInCents}{$timestamp}{$eventsSecret}");

        return [
            'event' => 'transaction.updated',
            'timestamp' => $timestamp,
            'data' => [
                'transaction' => [
                    'id' => $transactionId,
                    'reference' => $reference,
                    'status' => $status,
                    'amount_in_cents' => $amountInCents,
                    'currency' => 'COP',
                    'payment_method_type' => 'PSE',
                ],
            ],
            'signature' => [
                'properties' => $properties,
                'checksum' => $checksum,
            ],
        ];
    }
}
