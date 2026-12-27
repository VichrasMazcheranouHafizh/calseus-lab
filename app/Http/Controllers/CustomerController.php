<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Services\ActivityLogger;
use App\Services\NumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(
        private readonly NumberGenerator $numbers,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $query = Customer::query()->withCount(['orders as orders_count' => fn ($q) => $q->where('status', '!=', Order::STATUS_CANCELLED)]);

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('whatsapp', 'like', '%'.$search.'%')
                    ->orWhere('customer_code', 'like', '%'.$search.'%');
            });
        }
        if ($category = $request->query('category')) {
            if (array_key_exists($category, Customer::CATEGORIES)) {
                $query->where('category', $category);
            }
        }
        $status = $request->query('status', 'active');
        if ($status === 'archived') {
            $query->where('is_archived', true);
        } elseif ($status === 'active') {
            $query->where('is_archived', false);
        }
        if (! $request->user()->isOwner() && ! $request->user()->isFinance()) {
            // Operators can see full customer data; other roles never reach this controller.
        }

        return view('customers.index', [
            'customers' => $query->orderBy('name')->paginate(12)->withQueryString(),
            'filters' => [
                'q' => $search ?? '',
                'category' => $category ?? '',
                'status' => $status,
            ],
        ]);
    }

    public function create(): View
    {
        return view('customers.form', ['customer' => new Customer(['category' => 'masyarakat_umum', 'registered_at' => now()])]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $customer = DB::transaction(function () use ($data) {
            $customer = Customer::query()->create([
                'customer_code' => $this->numbers->customerCode(),
                'name' => trim($data['name']),
                'whatsapp' => $data['whatsapp'],
                'area' => filled($data['area'] ?? null) ? trim($data['area']) : null,
                'address' => filled($data['address'] ?? null) ? trim($data['address']) : null,
                'category' => $data['category'],
                'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
                'registered_at' => $data['registered_at'] ?? now()->format('Y-m-d'),
                'is_archived' => false,
            ]);
            $this->logger->log('customer.created', 'Pelanggan '.$customer->customer_code.' ('.$customer->name.') ditambahkan.', $customer);

            return $customer;
        });

        return redirect()->route('customers.show', $customer)->with('success', 'Pelanggan '.$customer->name.' berhasil ditambahkan.');
    }

    public function show(Request $request, Customer $customer): View
    {
        $customer->loadCount(['orders as orders_count' => fn ($q) => $q->where('status', '!=', Order::STATUS_CANCELLED)]);
        $orders = $customer->orders()
            ->withCount('shoes')
            ->latest()
            ->paginate(10);

        return view('customers.show', [
            'customer' => $customer,
            'orders' => $orders,
            'totalPaid' => $request->user()->hasAnyRole(['owner', 'finance'])
                ? round((float) $customer->orders()->where('status', Order::STATUS_COMPLETED)->sum('approved_total'), 2)
                : null,
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('customers.form', ['customer' => $customer]);
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $data = $request->validated();
        $customer->update([
            'name' => trim($data['name']),
            'whatsapp' => $data['whatsapp'],
            'area' => filled($data['area'] ?? null) ? trim($data['area']) : null,
            'address' => filled($data['address'] ?? null) ? trim($data['address']) : null,
            'category' => $data['category'],
            'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
            'registered_at' => $data['registered_at'] ?? $customer->registered_at?->format('Y-m-d'),
        ]);
        $this->logger->log('customer.updated', 'Data pelanggan '.$customer->customer_code.' diperbarui.', $customer);

        return redirect()->route('customers.show', $customer)->with('success', 'Data pelanggan berhasil diperbarui.');
    }

    public function toggleArchive(Request $request, Customer $customer): RedirectResponse
    {
        $archive = ! $customer->is_archived;
        if ($archive && $customer->orders()->whereNotIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])->exists()) {
            throw new BusinessRuleException('Pelanggan masih memiliki pesanan berjalan dan belum dapat diarsipkan.');
        }
        $customer->update(['is_archived' => $archive]);
        $this->logger->log(
            $archive ? 'customer.archived' : 'customer.restored',
            'Pelanggan '.$customer->customer_code.' '.($archive ? 'diarsipkan' : 'diaktifkan kembali').'.',
            $customer
        );

        return back()->with('success', $archive ? 'Pelanggan berhasil diarsipkan.' : 'Pelanggan berhasil diaktifkan kembali.');
    }
}
