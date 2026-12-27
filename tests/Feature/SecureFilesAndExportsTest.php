<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MarketingContent;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use App\Services\OrderWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecureFilesAndExportsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');

        $this->owner = User::query()->create([
            'name' => 'Owner Secure Test',
            'email' => 'owner-secure@test.local',
            'password' => Hash::make('ValidPass123!'),
            'role_id' => Role::query()->where('slug', Role::OWNER)->value('id'),
            'is_active' => true,
        ]);
    }

    public function test_uploaded_marketing_document_is_private_and_requires_authorized_login(): void
    {
        $content = MarketingContent::query()->create([
            'title' => 'Materi internal',
            'channel' => 'instagram',
            'type' => 'content',
            'status' => 'draft',
            'file_path' => 'marketing/private-demo.pdf',
            'file_name' => 'materi.pdf',
            'created_by' => $this->owner->id,
            'updated_by' => $this->owner->id,
        ]);
        Storage::disk('local')->put($content->file_path, '%PDF test private file');

        $this->get(route('marketing.contents.file', $content))->assertRedirect(route('login'));

        $marketing = User::query()->create([
            'name' => 'Marketing Secure Test',
            'email' => 'marketing-secure@test.local',
            'password' => Hash::make('ValidPass123!'),
            'role_id' => Role::query()->where('slug', Role::MARKETING)->value('id'),
            'is_active' => true,
        ]);
        $this->actingAs($marketing)
            ->get(route('marketing.contents.file', $content))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'no-store, private');

        $operator = User::query()->create([
            'name' => 'Operator Secure Test',
            'email' => 'operator-secure@test.local',
            'password' => Hash::make('ValidPass123!'),
            'role_id' => Role::query()->where('slug', Role::OPERATOR)->value('id'),
            'is_active' => true,
        ]);
        $this->actingAs($operator)->get(route('marketing.contents.file', $content))->assertForbidden();
    }

    public function test_invoice_and_reports_export_as_csv_and_pdf(): void
    {
        $customer = Customer::query()->create([
            'customer_code' => 'CUS-S001',
            'name' => 'Pelanggan Export',
            'whatsapp' => '081234567890',
            'category' => 'masyarakat_umum',
            'registered_at' => now()->toDateString(),
        ]);
        $order = app(OrderWorkflowService::class)->createOrder([
            'customer_id' => $customer->id,
            'shoes' => [['shoe_type' => 'Sneakers']],
        ], $this->owner);
        $order->update([
            'status' => Order::STATUS_APPROVED,
            'approved_total' => 15000,
            'approved_at' => now(),
        ]);

        $this->actingAs($this->owner)->get(route('orders.invoice', $order))->assertOk();
        $this->get(route('orders.invoice.pdf', $order))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('reports.export', ['report' => 'revenue', 'format' => 'csv']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get(route('reports.export', ['report' => 'profit-loss', 'format' => 'pdf']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_password_and_customer_validation_reject_invalid_input(): void
    {
        $this->actingAs($this->owner)->post(route('customers.store'), [
            'name' => 'Invalid Customer',
            'whatsapp' => 'abc',
            'category' => 'unknown',
        ])->assertSessionHasErrors(['whatsapp', 'category']);

        $this->actingAs($this->owner)->post(route('users.store'), [
            'name' => 'Weak Account',
            'email' => 'weak@test.local',
            'role_id' => Role::query()->where('slug', Role::OPERATOR)->value('id'),
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ])->assertSessionHasErrors('password');
    }
}
