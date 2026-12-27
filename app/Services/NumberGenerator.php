<?php

namespace App\Services;

use App\Models\CarePassport;
use App\Models\Customer;
use App\Models\CustomerAppointment;
use App\Models\Expense;
use App\Models\Material;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class NumberGenerator
{
    /**
     * Generate a sequential document number. Must be called inside a DB transaction.
     *
     * @param  class-string<Model>  $modelClass
     */
    public function next(string $modelClass, string $column, string $prefix, int $pad = 4): string
    {
        $query = $modelClass::query();
        if (in_array(SoftDeletes::class, class_uses_recursive($modelClass), true)) {
            $query->withTrashed();
        }
        $latest = $query
            ->where($column, 'like', $prefix.'%')
            ->orderByDesc($column)
            ->lockForUpdate()
            ->value($column);

        $sequence = 1;
        if (is_string($latest) && str_starts_with($latest, $prefix)) {
            $sequence = (int) substr($latest, strlen($prefix)) + 1;
        }

        return $prefix.str_pad((string) $sequence, $pad, '0', STR_PAD_LEFT);
    }

    public function orderNumber(): string
    {
        return $this->next(Order::class, 'order_number', 'CL-'.now()->format('Ym').'-');
    }

    public function passportNumber(): string
    {
        return $this->next(CarePassport::class, 'passport_number', 'CP-'.now()->format('Ym').'-');
    }

    public function bookingNumber(): string
    {
        return $this->next(CustomerAppointment::class, 'booking_number', 'BK-'.now()->format('Ym').'-');
    }

    public function paymentNumber(): string
    {
        return $this->next(Payment::class, 'payment_number', 'PAY-'.now()->format('Ym').'-');
    }

    public function expenseNumber(): string
    {
        return $this->next(Expense::class, 'expense_number', 'EXP-'.now()->format('Ym').'-');
    }

    public function customerCode(): string
    {
        return $this->next(Customer::class, 'customer_code', 'CUS-');
    }

    public function materialCode(): string
    {
        return $this->next(Material::class, 'code', 'MAT-');
    }
}
