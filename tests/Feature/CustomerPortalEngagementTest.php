<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\CustomerAppointment;
use App\Models\CustomerNotification;
use App\Models\CustomerPaymentSubmission;
use App\Models\CustomerReview;
use App\Models\Inspection;
use App\Models\Order;
use App\Models\OrderService;
use App\Models\PassportPhoto;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Service;
use App\Models\SystemSetting;
use App\Models\TreatmentRecord;
use App\Models\User;
use App\Services\CustomerBookingService;
use App\Services\CustomerNotificationService;
use App\Services\OrderWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerPortalEngagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    public function test_booking_authorization_photo_privacy_capacity_and_reschedule(): void
    {
        [$customer, $user] = $this->customerAccount('booking-owner@test.local');
        [$otherCustomer, $otherUser] = $this->customerAccount('booking-other@test.local');
        $operator = $this->staff(Role::OPERATOR);
        SystemSetting::set('appointment_capacity', '1');
        $date = $this->nextOpenDate();
        $slots = app(CustomerBookingService::class)->availableSlots($date);
        $this->assertGreaterThanOrEqual(2, count($slots), 'Default schedule must expose multiple appointment hours.');

        $this->actingAs($user)->post(route('portal.bookings.store'), [
            'scheduled_at' => $slots[0]->starts_at->format('Y-m-d H:i:s'),
            'appointment_type' => 'dropoff',
            'shoes' => [[
                'shoe_type' => 'Sneakers',
                'brand' => 'Private Brand',
                'condition_notes' => 'Noda pada upper',
                'service_unknown' => '1',
                'photos' => [UploadedFile::fake()->image('shoe.jpg', 80, 80)],
            ]],
        ])->assertRedirect();

        $appointment = CustomerAppointment::query()->firstOrFail();
        $photo = $appointment->shoes()->first()->photos()->firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($photo->path));
        $this->assertSame(1, $appointment->slot->fresh()->reserved_count);
        $this->assertDatabaseHas('customer_notifications', [
            'customer_id' => $customer->id,
            'type' => 'booking_received',
        ]);

        $this->actingAs($otherUser)->get(route('portal.bookings.show', $appointment))->assertNotFound();
        $this->actingAs($otherUser)->post(route('portal.bookings.cancel', $appointment))->assertNotFound();
        $this->actingAs($otherUser)->get(route('portal.booking-photos.file', $photo))->assertNotFound();
        auth()->logout();
        $this->get(route('portal.booking-photos.file', $photo))->assertRedirect(route('login'));

        $this->actingAs($operator)->get(route('appointments.photos.file', $photo))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($otherUser)->post(route('portal.bookings.store'), [
            'scheduled_at' => $slots[0]->starts_at->format('Y-m-d H:i:s'),
            'appointment_type' => 'dropoff',
            'shoes' => [['shoe_type' => 'Loafers', 'service_unknown' => '1']],
        ])->assertSessionHas('error');
        $this->assertSame(1, CustomerAppointment::query()->count());
        $this->assertSame(1, $appointment->slot->fresh()->reserved_count);

        $this->actingAs($operator)->post(route('appointments.reject', $appointment))->assertSessionHas('success');
        $this->assertSame(CustomerAppointment::STATUS_REJECTED, $appointment->fresh()->status);
        $this->assertSame(0, $appointment->slot->fresh()->reserved_count);
        $this->assertDatabaseHas('customer_notifications', [
            'customer_id' => $customer->id,
            'type' => 'appointment_rejected',
        ]);

        $this->actingAs($otherUser)->post(route('portal.bookings.store'), [
            'scheduled_at' => $slots[0]->starts_at->format('Y-m-d H:i:s'),
            'appointment_type' => 'dropoff',
            'shoes' => [['shoe_type' => 'Loafers', 'service_unknown' => '1']],
        ])->assertRedirect();
        $second = CustomerAppointment::query()->where('customer_id', $otherCustomer->id)->firstOrFail();
        $this->assertSame(1, $second->slot->fresh()->reserved_count);

        $this->actingAs($operator)->put(route('appointments.reschedule', $second), [
            'scheduled_at' => $slots[1]->starts_at->format('Y-m-d H:i:s'),
        ])->assertSessionHas('success');
        $second->refresh();
        $this->assertSame($slots[1]->id, $second->appointment_slot_id);
        $this->assertSame(CustomerAppointment::STATUS_PENDING, $second->status);
        $this->assertSame(0, $slots[0]->fresh()->reserved_count);
        $this->assertSame(1, $slots[1]->fresh()->reserved_count);

        $this->actingAs($operator)->put(route('appointments.reschedule', $second), [
            'scheduled_at' => $slots[1]->starts_at->format('Y-m-d H:i:s'),
        ])->assertSessionHas('success');
        $this->assertSame(1, $slots[1]->fresh()->reserved_count);

        try {
            app(CustomerBookingService::class)->create($customer, [
                'scheduled_at' => $slots[1]->starts_at->format('Y-m-d H:i:s'),
                'appointment_type' => 'dropoff',
                'shoes' => [['shoe_type' => 'Boots']],
            ]);
            $this->fail('A full slot must not accept another booking.');
        } catch (BusinessRuleException $exception) {
            $this->assertStringContainsString('Slot tersebut baru saja penuh', $exception->getMessage());
        }
    }

    public function test_customer_can_approve_reject_and_request_clarification_with_round_isolation(): void
    {
        [$customer, $user] = $this->customerAccount('approval-owner@test.local');
        [$otherCustomer, $otherUser] = $this->customerAccount('approval-other@test.local');
        $owner = $this->staff(Role::OWNER);
        $fastClean = Service::query()->where('code', 'FC')->firstOrFail();
        $deepClean = Service::query()->where('code', 'DC')->firstOrFail();
        $reglue = Service::query()->where('code', 'REG')->firstOrFail();

        $workflow = app(OrderWorkflowService::class);
        $order = $this->orderReadyForApproval($customer, $owner, [
            [$fastClean, 15000, 'Pembersihan ringan'],
            [$deepClean, 30000, 'Kotor menyeluruh'],
        ]);
        [$fc, $dc] = $order->orderServices()->orderBy('id')->get()->all();
        $this->assertSame(2, $order->orderServices()->where('status', OrderService::STATUS_RECOMMENDED)->where('approval_batch', 1)->count());
        $this->assertDatabaseHas('customer_notifications', [
            'customer_id' => $customer->id,
            'type' => 'approval_requested',
        ]);

        $this->actingAs($user)->get(route('portal.orders.show', $order))->assertOk()->assertSee('Tinjau rekomendasi layanan');
        $this->actingAs($otherUser)->get(route('portal.orders.show', $order))->assertNotFound();
        $this->actingAs($otherUser)->post(route('portal.orders.approval', $order), [
            'decisions' => [$fc->id => 'approved', $dc->id => 'rejected'],
        ])->assertNotFound();

        $this->actingAs($user)->post(route('portal.orders.clarification', $order), [
            'message' => 'Apakah biaya deep clean termasuk pengeringan?',
        ])->assertSessionHas('success');
        $this->assertStringContainsString('pengeringan', $order->fresh()->customer_notes);

        $this->actingAs($user)->post(route('portal.orders.approval', $order), [
            'decisions' => [$fc->id => 'approved'],
        ])->assertSessionHas('error');
        $this->assertSame(Order::STATUS_WAITING_APPROVAL, $order->fresh()->status);

        $this->actingAs($user)->post(route('portal.orders.approval', $order), [
            'decisions' => [$fc->id => 'approved', $dc->id => 'rejected'],
            'approval_notes' => 'Setuju fast clean, deep clean menyusul.',
        ])->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(Order::STATUS_APPROVED, $order->status);
        $this->assertSame('15000.00', $order->approved_total);
        $this->assertSame($customer->name, $order->approved_by_name);
        $this->assertSame(OrderService::STATUS_APPROVED, $fc->fresh()->status);
        $this->assertSame(OrderService::STATUS_REJECTED, $dc->fresh()->status);
        $this->assertDatabaseHas('customer_notifications', [
            'customer_id' => $customer->id,
            'type' => 'approval_recorded',
        ]);

        $additional = $workflow->addAdditionalService($order, $order->shoes()->first(), [
            'service_id' => $reglue->id,
            'price' => 25000,
            'recommendation_reason' => 'Sol mulai terlepas saat pengerjaan.',
        ], $owner);
        $this->assertSame(Order::STATUS_WAITING_APPROVAL, $order->fresh()->status);
        $this->assertSame(2, $order->fresh()->approval_round);

        $response = $this->actingAs($user)->get(route('portal.orders.show', $order->fresh()));
        $response->assertOk()->assertSee('decisions['.$additional->id.']', false);
        $response->assertDontSee('decisions['.$fc->id.']', false);
        $response->assertDontSee('decisions['.$dc->id.']', false);
        $this->actingAs($user)->post(route('portal.orders.approval', $order->fresh()), [
            'decisions' => [$additional->id => 'approved'],
        ])->assertSessionHas('success');
        $order->refresh();
        $this->assertSame(Order::STATUS_APPROVED, $order->status);
        $this->assertSame('40000.00', $order->approved_total);
    }

    public function test_payment_proof_upload_is_private_and_finance_verification_updates_ledger(): void
    {
        [$customer, $user] = $this->customerAccount('payment-owner@test.local');
        [$otherCustomer, $otherUser] = $this->customerAccount('payment-other@test.local');
        $owner = $this->staff(Role::OWNER);
        $finance = $this->staff(Role::FINANCE);
        $operator = $this->staff(Role::OPERATOR);
        SystemSetting::set('payment_instructions', 'Transfer ke rekening resmi Calseus Lab.');
        $order = $this->approvedOrderFor($customer, 100000);
        $otherOrder = $this->approvedOrderFor($otherCustomer, 50000);

        $this->actingAs($otherUser)->get(route('portal.orders.payment', $order))->assertNotFound();
        $this->actingAs($user)->get(route('portal.orders.payment', $otherOrder))->assertNotFound();
        $this->actingAs($user)->get(route('portal.orders.payment', $order))
            ->assertOk()
            ->assertSee('Transfer ke rekening resmi Calseus Lab.')
            ->assertSee('Kirim bukti pembayaran');

        $this->actingAs($user)->post(route('portal.orders.payment-submissions.store', $order), [
            'amount' => 120000,
            'method' => 'transfer',
            'reference_number' => 'TRX-OVER',
            'proof' => UploadedFile::fake()->image('over.jpg'),
        ])->assertSessionHas('error');
        $this->assertSame(0, CustomerPaymentSubmission::query()->count());

        $this->actingAs($user)->post(route('portal.orders.payment-submissions.store', $order), [
            'amount' => 40000,
            'method' => 'transfer',
            'reference_number' => 'TRX-001',
            'proof' => UploadedFile::fake()->image('first.jpg'),
        ])->assertSessionHas('success');
        $first = CustomerPaymentSubmission::query()->firstOrFail();
        $this->assertSame(CustomerPaymentSubmission::STATUS_PENDING, $first->status);
        $this->assertTrue(Storage::disk('local')->exists($first->proof_path));
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(100000.0, $order->fresh()->remainingBalance());

        $this->actingAs($user)->post(route('portal.orders.payment-submissions.store', $order), [
            'amount' => 30000,
            'method' => 'qris',
            'proof' => UploadedFile::fake()->image('second.jpg'),
        ])->assertSessionHas('success');
        $second = CustomerPaymentSubmission::query()->where('id', '!=', $first->id)->firstOrFail();

        $this->actingAs($user)->post(route('portal.orders.payment-submissions.store', $order), [
            'amount' => 40000,
            'method' => 'transfer',
            'proof' => UploadedFile::fake()->image('third.jpg'),
        ])->assertSessionHas('error');
        $this->assertSame(2, CustomerPaymentSubmission::query()->where('order_id', $order->id)->count());

        $this->actingAs($user)->get(route('payment-submissions.index'))->assertForbidden();
        $this->actingAs($user)->get(route('payment-submissions.proof', $first))->assertForbidden();
        $this->actingAs($operator)->get(route('payment-submissions.index'))->assertForbidden();
        $this->actingAs($finance)->get(route('payment-submissions.index'))->assertOk();
        $this->actingAs($finance)->get(route('payment-submissions.proof', $first))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($finance)->post(route('payment-submissions.verify', $first), [
            'review_notes' => 'Sesuai mutasi.',
        ])->assertSessionHas('success');
        $first->refresh();
        $this->assertSame(CustomerPaymentSubmission::STATUS_VERIFIED, $first->status);
        $this->assertNotNull($first->payment_id);
        $payment = Payment::query()->findOrFail($first->payment_id);
        $this->assertSame('40000.00', $payment->amount);
        $this->assertSame($first->proof_path, $payment->proof_path);
        $this->assertSame(60000.0, $order->fresh()->remainingBalance());
        $this->assertDatabaseHas('customer_notifications', [
            'customer_id' => $customer->id,
            'type' => 'payment_verified',
        ]);

        $this->actingAs($finance)->post(route('payment-submissions.verify', $first))->assertSessionHas('error');
        $this->assertSame(1, Payment::query()->where('order_id', $order->id)->count());

        $this->actingAs($finance)->post(route('payment-submissions.reject', $second), [
            'review_notes' => '',
        ])->assertSessionHasErrors('review_notes');
        $this->actingAs($finance)->post(route('payment-submissions.reject', $second), [
            'review_notes' => 'Nominal tidak sesuai bukti.',
        ])->assertSessionHas('success');
        $this->assertSame(CustomerPaymentSubmission::STATUS_REJECTED, $second->fresh()->status);
        $this->assertSame(60000.0, $order->fresh()->remainingBalance());
        $this->assertDatabaseHas('customer_notifications', [
            'customer_id' => $customer->id,
            'type' => 'payment_rejected',
        ]);

        $this->actingAs($user)->get(route('portal.orders.payment', $order))
            ->assertOk()
            ->assertSee('Terverifikasi')
            ->assertSee('Nominal tidak sesuai bukti.');
        $this->actingAs($owner)->get(route('payment-submissions.proof', $second))->assertOk();
    }

    public function test_reviews_require_completed_owned_orders_and_public_display_only_after_moderation(): void
    {
        [$customer, $user] = $this->customerAccount('review-owner@test.local');
        [$otherCustomer, $otherUser] = $this->customerAccount('review-other@test.local');
        $marketing = $this->staff(Role::MARKETING);
        $finance = $this->staff(Role::FINANCE);
        $completed = $this->approvedOrderFor($customer, 30000);
        $completed->update([
            'status' => Order::STATUS_COMPLETED,
            'completed_at' => now(),
            'completed_by' => $this->staff(Role::OWNER)->id,
        ]);
        $active = $this->approvedOrderFor($customer, 20000);
        $otherCompleted = $this->approvedOrderFor($otherCustomer, 30000);
        $otherCompleted->update(['status' => Order::STATUS_COMPLETED, 'completed_at' => now()]);

        $payload = [
            'rating' => 5,
            'title' => 'Hasil rapi dan wangi',
            'body' => 'Sepatu kembali bersih dan dokumentasi prosesnya sangat jelas.',
        ];
        $this->actingAs($user)->post(route('portal.reviews.store', $active), $payload)->assertForbidden();
        $this->actingAs($user)->post(route('portal.reviews.store', $otherCompleted), $payload)->assertNotFound();
        $this->actingAs($user)->post(route('portal.reviews.store', $completed), $payload)
            ->assertRedirect(route('portal.reviews.index'))
            ->assertSessionHas('success');

        $review = CustomerReview::query()->firstOrFail();
        $this->assertFalse($review->is_visible);
        $this->assertNull($review->moderated_at);
        $this->assertSame($customer->id, $review->customer_id);

        $this->actingAs($user)->post(route('portal.reviews.store', $completed), $payload)->assertStatus(409);
        $this->get(route('home'))->assertOk()->assertDontSee('Hasil rapi dan wangi');

        $this->actingAs($finance)->get(route('reviews.admin.index'))->assertForbidden();
        $this->actingAs($user)->get(route('reviews.admin.index'))->assertForbidden();
        $this->actingAs($marketing)->get(route('reviews.admin.index'))->assertOk()->assertSee('Hasil rapi dan wangi');
        $this->actingAs($marketing)->put(route('reviews.admin.moderate', $review), [
            'is_visible' => '1',
            'response' => 'Terima kasih telah mempercayakan sepatu Anda.',
        ])->assertSessionHas('success');

        $review->refresh();
        $this->assertTrue($review->is_visible);
        $this->assertNotNull($review->moderated_at);
        $this->assertSame($marketing->id, $review->responded_by);
        $this->get(route('home'))->assertOk()
            ->assertSee('Hasil rapi dan wangi')
            ->assertSee('Terima kasih telah mempercayakan sepatu Anda.');
        $this->actingAs($user)->get(route('portal.reviews.index'))->assertOk()->assertSee('Ditampilkan');

        $this->actingAs($marketing)->put(route('reviews.admin.moderate', $review), [
            'is_visible' => '0',
            'response' => '',
        ])->assertSessionHas('success');
        $this->get(route('home'))->assertOk()->assertDontSee('Hasil rapi dan wangi');
    }

    public function test_notifications_are_scoped_and_can_be_marked_read(): void
    {
        [$customer, $user] = $this->customerAccount('notif-owner@test.local');
        [$otherCustomer, $otherUser] = $this->customerAccount('notif-other@test.local');
        $service = app(CustomerNotificationService::class);
        $first = $service->send($customer, 'order_ready', 'Siap diambil', 'Silakan ambil pesanan Anda.', 'https://example.test/order');
        $second = $service->send($customer, 'work_started', 'Dikerjakan', 'Pengerjaan dimulai.');
        $other = $service->send($otherCustomer, 'order_ready', 'Milik orang lain', 'Tidak boleh terlihat.');

        $this->actingAs($otherUser)->get(route('portal.notifications.read', $first))->assertNotFound();
        $this->actingAs($otherUser)->get(route('portal.notifications.index'))
            ->assertOk()
            ->assertSee('Milik orang lain')
            ->assertDontSee('Siap diambil');
        $this->actingAs($user)->get(route('portal.notifications.index'))
            ->assertOk()
            ->assertSee('Siap diambil')
            ->assertDontSee('Milik orang lain');

        $this->actingAs($user)->get(route('portal.notifications.read', $first))
            ->assertRedirect('https://example.test/order');
        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNull($second->fresh()->read_at);
        $this->assertNull($other->fresh()->read_at);

        $this->actingAs($user)->post(route('portal.notifications.read-all'))->assertSessionHas('success');
        $this->assertNotNull($second->fresh()->read_at);
        $this->assertNull($other->fresh()->read_at);
        $this->assertSame(1, CustomerNotification::query()->where('customer_id', $otherCustomer->id)->whereNull('read_at')->count());
    }

    public function test_shoe_collection_and_care_passport_files_are_customer_scoped(): void
    {
        [$customer, $user] = $this->customerAccount('shoe-owner@test.local');
        [$otherCustomer, $otherUser] = $this->customerAccount('shoe-other@test.local');
        $owner = $this->staff(Role::OWNER);
        $service = Service::query()->where('code', 'FC')->firstOrFail();

        $order = $this->orderReadyForApproval($customer, $owner, [[$service, 15000, 'Pembersihan ringan']]);
        $order->update(['status' => Order::STATUS_IN_PROGRESS, 'approved_total' => 15000, 'approved_at' => now(), 'started_at' => now()]);
        $order->orderServices()->update(['status' => OrderService::STATUS_COMPLETED]);
        $shoe = $order->shoes()->firstOrFail();
        $shoe->update(['brand' => 'Atelier Sneaker', 'material' => 'Kulit']);
        TreatmentRecord::query()->create([
            'order_service_id' => $order->orderServices()->firstOrFail()->id,
            'order_shoe_id' => $shoe->id,
            'operator_id' => $owner->id,
            'status' => TreatmentRecord::STATUS_COMPLETED,
            'started_at' => now()->subHour(),
            'finished_at' => now(),
            'duration_seconds' => 3600,
            'notes' => 'Upper dibersihkan bertahap.',
        ]);
        $passport = $shoe->passport()->firstOrFail();
        $photo = PassportPhoto::query()->create([
            'care_passport_id' => $passport->id,
            'type' => PassportPhoto::TYPE_BEFORE,
            'path' => 'passports/'.$passport->passport_number.'/before/photo.jpg',
            'original_name' => 'photo.jpg',
            'mime' => 'image/jpeg',
            'size' => 123,
            'uploaded_by' => $owner->id,
        ]);
        Storage::disk('local')->put($photo->path, 'binary-image');

        $otherOrder = $this->orderReadyForApproval($otherCustomer, $owner, [[$service, 15000, 'Milik orang lain']]);
        $otherShoe = $otherOrder->shoes()->firstOrFail();
        $otherShoe->update(['brand' => 'Secret Brand']);
        $otherPassport = $otherShoe->passport()->firstOrFail();

        $this->actingAs($user)->get(route('portal.shoes.index'))
            ->assertOk()
            ->assertSee('Atelier Sneaker')
            ->assertDontSee('Secret Brand');
        $this->actingAs($user)->get(route('portal.shoes.show', $shoe))
            ->assertOk()
            ->assertSee('Upper dibersihkan bertahap.')
            ->assertSee('Fast Clean');
        $this->actingAs($user)->get(route('portal.shoes.show', $otherShoe))->assertNotFound();

        $this->actingAs($otherUser)->get(route('portal.passports.show', $passport))->assertNotFound();
        $this->actingAs($otherUser)->get(route('portal.photos.file', $photo))->assertNotFound();
        $this->actingAs($user)->get(route('portal.passports.show', $passport))
            ->assertOk()
            ->assertSee('Before &amp; after', false)
            ->assertSee('Atelier Sneaker');
        $this->actingAs($user)->get(route('portal.photos.file', $photo))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($user)->get(route('portal.passports.show', $otherPassport))->assertNotFound();
        $this->actingAs($user)->get(route('portal.passports.pdf', $otherPassport))->assertNotFound();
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

    private function staff(string $role): User
    {
        return User::query()->create([
            'name' => ucfirst($role).' Portal Test',
            'email' => $role.'-portal-test-'.uniqid().'@test.local',
            'password' => Hash::make('ValidPass123!'),
            'role_id' => Role::query()->where('slug', $role)->value('id'),
            'is_active' => true,
        ]);
    }

    private function nextOpenDate(): string
    {
        $date = now()->addDay()->startOfDay();
        while (! in_array((int) $date->dayOfWeek, [1, 2, 3, 4, 5, 6], true)) {
            $date->addDay();
        }

        return $date->toDateString();
    }

    /**
     * @param  array<int, array{0: Service, 1: int, 2: string}>  $recommendations
     */
    private function orderReadyForApproval(Customer $customer, User $owner, array $recommendations): Order
    {
        $workflow = app(OrderWorkflowService::class);
        $order = $workflow->createOrder([
            'customer_id' => $customer->id,
            'shoes' => [['shoe_type' => 'Sneakers', 'brand' => 'Test Brand', 'material' => 'Canvas']],
        ], $owner);
        $shoe = $order->shoes->firstOrFail();
        Inspection::query()->create([
            'order_shoe_id' => $shoe->id,
            'inspected_by' => $owner->id,
            'inspected_at' => now(),
            'upper_condition' => 'ringan',
            'midsole_condition' => 'baik',
            'outsole_condition' => 'baik',
            'stitching_condition' => 'baik',
            'glue_condition' => 'baik',
            'other_damage_condition' => 'baik',
            'condition_grade' => 'ringan',
            'damage_description' => 'Noda ringan pada upper.',
        ]);
        $passport = $shoe->passport()->firstOrFail();
        $path = 'passports/'.$passport->passport_number.'/before/initial.jpg';
        Storage::disk('local')->put($path, 'binary-image');
        PassportPhoto::query()->create([
            'care_passport_id' => $passport->id,
            'type' => PassportPhoto::TYPE_BEFORE,
            'path' => $path,
            'original_name' => 'initial.jpg',
            'mime' => 'image/jpeg',
            'size' => 12,
            'uploaded_by' => $owner->id,
        ]);
        foreach ($recommendations as [$service, $price, $reason]) {
            $workflow->addRecommendation($shoe, [
                'service_id' => $service->id,
                'price' => $price,
                'recommendation_reason' => $reason,
            ], $owner);
        }
        $workflow->submitForApproval($order, $owner);

        return $order->fresh(['shoes.passport', 'orderServices']);
    }

    private function approvedOrderFor(Customer $customer, int $amount): Order
    {
        $order = Order::query()->create([
            'order_number' => 'CL-T-'.strtoupper(substr(md5((string) microtime(true)), 0, 8)),
            'customer_id' => $customer->id,
            'status' => Order::STATUS_APPROVED,
            'subtotal' => $amount,
            'approved_total' => $amount,
            'approved_at' => now(),
            'approved_by_name' => $customer->name,
        ]);
        $order->shoes()->create(['shoe_number' => 1, 'shoe_type' => 'Sneakers']);

        return $order;
    }
}
