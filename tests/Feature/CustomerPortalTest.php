<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerAppointment;
use App\Models\Order;
use App\Models\Role;
use App\Models\Service;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\CustomerBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_customer_can_only_view_their_own_orders(): void
    {
        [$customer, $user] = $this->customerAccount('customer-one@test.local');
        [$otherCustomer] = $this->customerAccount('customer-two@test.local');
        $ownedOrder = $this->orderFor($customer, 'CL-OWN-001');
        $otherOrder = $this->orderFor($otherCustomer, 'CL-OTHER-1');

        $this->actingAs($user)->get(route('portal.dashboard'))->assertOk()->assertSee($ownedOrder->order_number);
        $this->actingAs($user)->get(route('portal.orders.show', $ownedOrder))->assertOk();
        $this->actingAs($user)->get(route('portal.orders.show', $otherOrder))->assertNotFound();
        $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
    }

    public function test_staff_cannot_access_customer_portal(): void
    {
        $staff = User::query()->create([
            'name' => 'Operator',
            'email' => 'operator-portal@test.local',
            'password' => Hash::make('ValidPass123!'),
            'role_id' => Role::query()->where('slug', Role::OPERATOR)->value('id'),
            'is_active' => true,
        ]);

        $this->actingAs($staff)->get(route('portal.dashboard'))->assertForbidden();
    }

    public function test_public_customer_site_uses_the_live_service_catalog(): void
    {
        $service = Service::query()->where('code', 'FC')->firstOrFail();

        $this->get(route('home'))->assertOk()->assertSee('Give your shoes a better second life.');
        $this->get(route('services.index'))->assertOk()->assertSee($service->name)->assertSee($service->priceLabel());
        $this->get(route('services.show', $service->slug))->assertOk()->assertSee($service->name);
        $this->get(route('public.how-it-works'))->assertOk();
        $this->get(route('public.about'))->assertOk();
    }

    public function test_customer_can_register_and_is_attached_to_the_main_customer_record(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ayu Customer',
            'whatsapp' => '081234567890',
            'email' => 'ayu-registration@test.local',
            'password' => 'SafePassword123!',
            'password_confirmation' => 'SafePassword123!',
            'privacy_consent' => '1',
        ])->assertRedirect(route('portal.dashboard'));

        $user = User::query()->where('email', 'ayu-registration@test.local')->firstOrFail();
        $this->assertSame(Role::CUSTOMER, $user->role->slug);
        $this->assertNotNull($user->customer_id);
        $this->assertNotNull($user->customer->privacy_consented_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_customer_booking_reserves_a_slot_and_admin_can_convert_it_to_an_order(): void
    {
        [$customer, $user] = $this->customerAccount('booking-customer@test.local');
        SystemSetting::set('appointment_capacity', '1');
        $date = now()->addDays(1)->toDateString();
        while (! in_array((int) now()->parse($date)->dayOfWeek, [1, 2, 3, 4, 5, 6], true)) {
            $date = now()->parse($date)->addDay()->toDateString();
        }
        $slot = app(CustomerBookingService::class)->availableSlots($date)[0];

        $this->actingAs($user)->get(route('portal.bookings.create'))->assertOk()->assertSee('Ceritakan sepatu Anda.');
        $this->actingAs($user)->post(route('portal.bookings.store'), [
            'scheduled_at' => $slot->starts_at->format('Y-m-d H:i:s'),
            'appointment_type' => 'dropoff',
            'inspection_requested' => '1',
            'shoes' => [[
                'shoe_type' => 'Sneakers',
                'brand' => 'Example Brand',
                'condition_notes' => 'Noda pada upper',
                'service_unknown' => '1',
            ]],
        ])->assertRedirect();

        $appointment = CustomerAppointment::query()->firstOrFail();
        $this->assertSame(CustomerAppointment::STATUS_PENDING, $appointment->status);
        $this->assertSame(1, $appointment->slot->reserved_count);
        $this->assertSame($customer->id, $appointment->customer_id);
        $this->assertNotContains($slot->id, collect(app(CustomerBookingService::class)->availableSlots($date))->pluck('id')->all());

        $operator = User::query()->create([
            'name' => 'Operator',
            'email' => 'appointment-operator@test.local',
            'password' => Hash::make('ValidPass123!'),
            'role_id' => Role::query()->where('slug', Role::OPERATOR)->value('id'),
            'is_active' => true,
        ]);
        $this->actingAs($operator)->get(route('appointments.show', $appointment))->assertOk();
        $this->post(route('appointments.confirm', $appointment))->assertSessionHas('success');
        $this->post(route('appointments.convert', $appointment))->assertRedirect();

        $appointment->refresh();
        $this->assertNotNull($appointment->order_id);
        $this->assertSame($customer->id, $appointment->order->customer_id);
        $this->assertCount(1, $appointment->order->shoes);
        $this->assertNotNull($appointment->shoes()->first()->order_shoe_id);
        $this->actingAs($user)->get(route('portal.orders.show', $appointment->order))->assertOk()->assertSee('Perkembangan pesanan');
        $this->get(route('portal.passports.show', $appointment->order->shoes->first()->passport))->assertOk()->assertSee('Before &amp; after', false);
    }

    /** @return array{Customer, User} */
    private function customerAccount(string $email): array
    {
        $customer = Customer::query()->create([
            'customer_code' => strtoupper(substr(md5($email), 0, 10)),
            'name' => 'Pelanggan '.strtok($email, '@'),
            'whatsapp' => '081234567890',
            'category' => 'masyarakat_umum',
            'registered_at' => now()->toDateString(),
        ]);

        $user = User::query()->create([
            'customer_id' => $customer->id,
            'name' => $customer->name,
            'email' => $email,
            'password' => Hash::make('ValidPass123!'),
            'role_id' => Role::query()->where('slug', Role::CUSTOMER)->value('id'),
            'is_active' => true,
        ]);

        return [$customer, $user];
    }

    private function orderFor(Customer $customer, string $number): Order
    {
        return Order::query()->create([
            'order_number' => $number,
            'customer_id' => $customer->id,
            'status' => Order::STATUS_NEW,
        ]);
    }
}
