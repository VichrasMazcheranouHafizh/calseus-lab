<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_dashboard_and_module_routes_follow_role_permissions(): void
    {
        $owner = $this->userFor(Role::OWNER);
        $operator = $this->userFor(Role::OPERATOR);
        $finance = $this->userFor(Role::FINANCE);
        $marketing = $this->userFor(Role::MARKETING);

        $this->actingAs($owner)->get(route('dashboard'))->assertOk();
        $this->actingAs($operator)->get(route('orders.index'))->assertOk();
        $this->actingAs($operator)->get(route('expenses.index'))->assertForbidden();
        $this->actingAs($finance)->get(route('reports.profit-loss'))->assertOk();
        $this->actingAs($finance)->get(route('orders.create'))->assertForbidden();
        $this->actingAs($marketing)->get(route('marketing.insights'))->assertOk();
        $this->actingAs($marketing)->get(route('customers.index'))->assertForbidden();
        $this->actingAs($marketing)->get(route('dashboard'))->assertForbidden();
    }

    public function test_login_throttles_after_five_invalid_attempts(): void
    {
        $user = $this->userFor(Role::OWNER);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.attempt'), [
                'email' => $user->email,
                'password' => 'incorrect-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_account_cannot_authenticate(): void
    {
        $user = $this->userFor(Role::OWNER);
        $user->update(['is_active' => false]);

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'ValidPass123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    private function userFor(string $role): User
    {
        return User::query()->create([
            'name' => ucfirst($role).' Test',
            'email' => $role.'@test.local',
            'password' => Hash::make('ValidPass123!'),
            'role_id' => Role::query()->where('slug', $role)->value('id'),
            'is_active' => true,
        ]);
    }
}
