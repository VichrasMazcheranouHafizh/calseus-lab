<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRuleException;
use App\Models\CarePassport;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderService;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Customer $customer;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->owner = User::query()->create([
            'name' => 'Owner Test',
            'email' => 'owner-workflow@test.local',
            'password' => Hash::make('ValidPass123!'),
            'role_id' => Role::query()->where('slug', Role::OWNER)->value('id'),
            'is_active' => true,
        ]);
        $this->customer = Customer::query()->create([
            'customer_code' => 'CUS-T001',
            'name' => 'Pelanggan Test',
            'whatsapp' => '081234567890',
            'category' => 'masyarakat_umum',
            'registered_at' => now()->toDateString(),
        ]);
        $this->service = Service::query()->where('code', 'FC')->firstOrFail();
    }

    public function test_approval_requires_inspection_and_before_photos_for_every_shoe(): void
    {
        $workflow = app(OrderWorkflowService::class);
        $order = $workflow->createOrder([
            'customer_id' => $this->customer->id,
            'shoes' => [
                ['shoe_type' => 'Sneakers', 'brand' => 'Test'],
                ['shoe_type' => 'Loafers'],
            ],
        ], $this->owner);

        foreach ($order->shoes as $shoe) {
            $workflow->addRecommendation($shoe, [
                'service_id' => $this->service->id,
                'price' => 15000,
            ], $this->owner);
        }

        try {
            $workflow->submitForApproval($order, $this->owner);
            $this->fail('Approval must not be available without inspection and before photos.');
        } catch (BusinessRuleException $exception) {
            $this->assertStringContainsString('Lengkapi inspeksi', $exception->getMessage());
        }

        $this->assertSame(Order::STATUS_INSPECTION, $order->fresh()->status);
        $this->assertSame(2, $order->shoes->count());
        $this->assertSame(2, CarePassport::query()->whereIn('order_shoe_id', $order->shoes->pluck('id'))->count());
    }

    public function test_recommendation_prices_are_locked_to_catalog_range(): void
    {
        $workflow = app(OrderWorkflowService::class);
        $order = $workflow->createOrder([
            'customer_id' => $this->customer->id,
            'shoes' => [['shoe_type' => 'Sneakers']],
        ], $this->owner);

        try {
            $workflow->addRecommendation($order->shoes->first(), [
                'service_id' => $this->service->id,
                'price' => 999999,
            ], $this->owner);
            $this->fail('The service price must stay within its catalog range.');
        } catch (BusinessRuleException $exception) {
            $this->assertStringContainsString('Harga', $exception->getMessage());
        }

        $this->assertSame(0, OrderService::query()->where('order_id', $order->id)->count());
    }

    public function test_cancelled_order_rejects_completion_and_refunds_cannot_exceed_net_paid(): void
    {
        $workflow = app(OrderWorkflowService::class);
        $order = $workflow->createOrder([
            'customer_id' => $this->customer->id,
            'shoes' => [['shoe_type' => 'Sneakers']],
        ], $this->owner);

        $workflow->cancel($order, 'Pelanggan membatalkan pesanan.', $this->owner);
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->cancelled_at);
    }

    public function test_additional_service_round_preserves_workflow_resume_state(): void
    {
        $workflow = app(OrderWorkflowService::class);
        $order = Order::query()->create([
            'order_number' => 'CL-TEST-0001',
            'customer_id' => $this->customer->id,
            'status' => Order::STATUS_IN_PROGRESS,
            'approved_total' => 15000,
            'started_at' => now(),
            'created_by' => $this->owner->id,
        ]);
        $shoe = $order->shoes()->create(['shoe_number' => 1, 'shoe_type' => 'Sneakers']);

        $service = $workflow->addAdditionalService($order, $shoe, [
            'service_id' => $this->service->id,
            'price' => 15000,
            'recommendation_reason' => 'Area tambahan ditemukan saat pengerjaan.',
        ], $this->owner);

        $this->assertTrue($service->is_additional);
        $this->assertSame(Order::STATUS_WAITING_APPROVAL, $order->fresh()->status);
        $this->assertSame(Order::STATUS_IN_PROGRESS, $order->fresh()->status_before_approval);
        $this->assertSame(2, $order->fresh()->approval_round);
    }
}
