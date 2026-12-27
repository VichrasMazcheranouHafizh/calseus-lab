<?php

namespace Database\Seeders;

use App\Models\CarePassport;
use App\Models\Customer;
use App\Models\ExpenseCategory;
use App\Models\MarketingContent;
use App\Models\Material;
use App\Models\Order;
use App\Models\OrderService;
use App\Models\OrderShoe;
use App\Models\QualityCheck;
use App\Models\Role;
use App\Models\Service;
use App\Models\Supplier;
use App\Models\SystemSetting;
use App\Models\TreatmentRecord;
use App\Models\User;
use App\Services\AssetService;
use App\Services\ExpenseService;
use App\Services\InspectionService;
use App\Services\InventoryService;
use App\Services\NumberGenerator;
use App\Services\OrderWorkflowService;
use App\Services\PassportService;
use App\Services\PaymentService;
use App\Services\QualityControlService;
use App\Services\SettingService;
use App\Services\TreatmentService;
use App\Services\WorkLogService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * DEMO DATA ONLY.
 *
 * Every record created here is fictional demonstration data for Calseus Lab.
 * The seeder sets the "demo_mode" system setting so the whole UI (and exports)
 * clearly labels the database as DEMO. It must never be run against a real
 * production database.
 */
class DemoSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'CalseusDemo2026!';

    private User $owner;

    private User $operator;

    private User $finance;

    private User $marketing;

    /** @var array<string, Service> */
    private array $services = [];

    /** @var array<string, Material> */
    private array $materials = [];

    /** @var array<int, Customer> */
    private array $customers = [];

    private string $photoDir;

    public function __construct(
        private readonly OrderWorkflowService $workflow,
        private readonly InspectionService $inspections,
        private readonly PassportService $passports,
        private readonly TreatmentService $treatments,
        private readonly WorkLogService $workLogs,
        private readonly InventoryService $inventory,
        private readonly PaymentService $payments,
        private readonly ExpenseService $expenses,
        private readonly AssetService $assets,
        private readonly QualityControlService $qc,
        private readonly SettingService $settings,
        private readonly NumberGenerator $numbers,
    ) {}

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DemoSeeder tidak boleh dijalankan di lingkungan production.');
        }

        if (Order::query()->exists()) {
            $this->settings->markDemoMode(true);
            SystemSetting::flushCache();
            $this->command?->warn('Data pesanan sudah ada; DemoSeeder dilewati agar tidak menduplikasi data.');

            return;
        }

        $this->photoDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'calseus-demo-photos-'.Str::random(6);
        @mkdir($this->photoDir, 0777, true);
        $this->createPlaceholderPhotos();

        try {
            $this->services = Service::query()->get()->keyBy('code')->all();
            $this->seedUsers();
            $this->seedSopExampleSteps();
            $this->seedSuppliers();
            $this->seedMaterials();
            $this->seedOpeningBalance();
            $this->seedAssets();
            $this->seedPurchases();
            $this->seedManualExpenses();
            $this->seedCustomers();
            $this->seedHistoricalOrders();
            $this->seedActiveOrders();
            $this->seedMarketingContents();
            $this->settings->markDemoMode(true);
            SystemSetting::flushCache();
        } finally {
            Carbon::setTestNow();
            foreach (glob($this->photoDir.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->photoDir);
        }

        $this->command?->info('Data DEMO Calseus Lab berhasil dibuat: '.Order::query()->count().' pesanan, '.Customer::query()->count().' pelanggan, '.Material::query()->count().' bahan.');
    }

    // ---------------------------------------------------------------------
    // Master data
    // ---------------------------------------------------------------------

    private function seedUsers(): void
    {
        $roles = Role::query()->pluck('id', 'slug');
        $accounts = [
            ['email' => 'owner@calseuslab.test', 'name' => 'Owner Calseus (DEMO)', 'role' => Role::OWNER],
            ['email' => 'operator@calseuslab.test', 'name' => 'Operator Calseus (DEMO)', 'role' => Role::OPERATOR],
            ['email' => 'finance@calseuslab.test', 'name' => 'Finance Calseus (DEMO)', 'role' => Role::FINANCE],
            ['email' => 'marketing@calseuslab.test', 'name' => 'Marketing Calseus (DEMO)', 'role' => Role::MARKETING],
        ];

        foreach ($accounts as $account) {
            $user = User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role_id' => $roles[$account['role']] ?? null,
                    'password' => Hash::make(self::DEMO_PASSWORD),
                    'is_active' => true,
                ]
            );

            match ($account['role']) {
                Role::OWNER => $this->owner = $user,
                Role::OPERATOR => $this->operator = $user,
                Role::FINANCE => $this->finance = $user,
                Role::MARKETING => $this->marketing = $user,
            };
        }
    }

    private function seedSopExampleSteps(): void
    {
        foreach (Service::query()->with('sopTemplate.steps')->get() as $service) {
            $template = $service->sopTemplate;
            if (! $template || $template->steps->isNotEmpty()) {
                continue;
            }
            $steps = [
                ['Persiapan area dan alat kerja', 'Contoh langkah DEMO: siapkan alas kerja, sikat, kain microfiber, dan bahan sesuai layanan.'],
                ['Pemeriksaan awal kondisi sepatu', 'Contoh langkah DEMO: cocokkan kondisi fisik dengan hasil inspeksi dan foto before.'],
                ['Pengerjaan '.$service->name.' sesuai standar', 'Contoh langkah DEMO: ikuti takaran bahan dan waktu kerja wajar. Sesuaikan dengan SOP resmi Calseus Lab.'],
                ['Pemeriksaan akhir dan pembersihan area', 'Contoh langkah DEMO: periksa hasil, rapikan sepatu, dan bersihkan area kerja.'],
            ];
            foreach ($steps as $index => [$title, $description]) {
                $template->steps()->create([
                    'position' => $index + 1,
                    'title' => $title,
                    'description' => $description,
                    'is_required' => true,
                ]);
            }
            $template->update([
                'description' => 'Template DEMO berisi contoh langkah kerja. Sunting sesuai SOP resmi Calseus Lab.',
                'updated_by' => $this->owner->id,
            ]);
        }
    }

    private function seedSuppliers(): void
    {
        $suppliers = [
            ['name' => 'Toko Bahan Sepatu Sumber Rejeki (DEMO)', 'contact_person' => 'Budi', 'phone' => '081100000001', 'address' => 'Pasar Atom, Surabaya Utara'],
            ['name' => 'CV Kimia Pembersih Nusantara (DEMO)', 'contact_person' => 'Sari', 'phone' => '081100000002', 'address' => 'Jl. Bunguran, Surabaya Utara'],
            ['name' => 'Grosir Kemasan Pasar Baru (DEMO)', 'contact_person' => 'Andi', 'phone' => '081100000003', 'address' => 'Pasar Baru, Surabaya Utara'],
        ];
        foreach ($suppliers as $supplier) {
            Supplier::query()->updateOrCreate(['name' => $supplier['name']], $supplier + ['is_active' => true]);
        }
    }

    private function seedMaterials(): void
    {
        Carbon::setTestNow($this->openingDate()->copy()->setTime(12, 0));

        $supplierIds = Supplier::query()->orderBy('id')->pluck('id')->values();
        $items = [
            ['key' => 'sikat_pembersih', 'name' => 'Sikat pembersih sepatu', 'category' => 'alat', 'unit' => 'pcs', 'stock' => 20, 'min' => 5, 'cost' => 15000],
            ['key' => 'sikat_kawat', 'name' => 'Sikat kawat', 'category' => 'alat', 'unit' => 'pcs', 'stock' => 10, 'min' => 3, 'cost' => 12000],
            ['key' => 'microfiber', 'name' => 'Kain microfiber', 'category' => 'alat', 'unit' => 'pcs', 'stock' => 60, 'min' => 15, 'cost' => 8000],
            ['key' => 'shoe_cleaner', 'name' => 'Shoe cleaner (cairan pembersih)', 'category' => 'cleaning', 'unit' => 'ml', 'stock' => 2000, 'min' => 500, 'cost' => 45],
            ['key' => 'deodorizer', 'name' => 'Deodorizer sepatu', 'category' => 'cleaning', 'unit' => 'pcs', 'stock' => 20, 'min' => 5, 'cost' => 25000],
            ['key' => 'silica_gel', 'name' => 'Silica gel', 'category' => 'packaging', 'unit' => 'pcs', 'stock' => 200, 'min' => 50, 'cost' => 500],
            ['key' => 'plastik', 'name' => 'Plastik kemasan', 'category' => 'packaging', 'unit' => 'pcs', 'stock' => 500, 'min' => 100, 'cost' => 300],
            ['key' => 'lem', 'name' => 'Lem sepatu khusus', 'category' => 'restoration', 'unit' => 'ml', 'stock' => 600, 'min' => 150, 'cost' => 70],
            ['key' => 'cat', 'name' => 'Cat sepatu (leather paint)', 'category' => 'finishing', 'unit' => 'ml', 'stock' => 500, 'min' => 120, 'cost' => 1500],
            ['key' => 'unyellowing', 'name' => 'Cairan unyellowing', 'category' => 'restoration', 'unit' => 'ml', 'stock' => 600, 'min' => 150, 'cost' => 300],
            ['key' => 'finisher', 'name' => 'Finisher / coating', 'category' => 'finishing', 'unit' => 'ml', 'stock' => 400, 'min' => 100, 'cost' => 1000],
            ['key' => 'aplikator', 'name' => 'Aplikator restorasi', 'category' => 'alat', 'unit' => 'pcs', 'stock' => 80, 'min' => 20, 'cost' => 5000],
        ];

        foreach ($items as $index => $item) {
            $material = $this->inventory->createMaterial([
                'name' => $item['name'],
                'category' => $item['category'],
                'unit' => $item['unit'],
                'min_stock' => $item['min'],
                'supplier_id' => $supplierIds[$index % max(1, $supplierIds->count())] ?? null,
                'notes' => 'Data DEMO — stok awal persediaan.',
                'initial_stock' => $item['stock'],
                'initial_unit_cost' => $item['cost'],
                'opening_date' => $this->openingDate()->format('Y-m-d'),
            ], $this->finance);
            $this->materials[$item['key']] = $material;
        }

        Carbon::setTestNow();
    }

    private function openingDate(): Carbon
    {
        return Carbon::now()->startOfDay()->subDays(70);
    }

    private function seedOpeningBalance(): void
    {
        Carbon::setTestNow();
        $inventoryValue = round((float) collect($this->materials)->sum(fn (Material $m) => $m->stockValue()), 2);
        $cash = 3000000.0;
        $liabilities = 150000.0;
        $equity = round($cash + $inventoryValue - $liabilities, 2);

        SystemSetting::set('opening_date_demo_reference', $this->openingDate()->format('Y-m-d'));
        $result = $this->settings->saveOpeningBalance([
            'opening_cash_balance' => $cash,
            'opening_liabilities' => $liabilities,
            'opening_equity' => $equity,
            'opening_balance_date' => $this->openingDate()->format('Y-m-d'),
        ], $this->owner);
        SystemSetting::query()->where('key', 'opening_date_demo_reference')->delete();
        SystemSetting::flushCache();

        if (! $result['valid']) {
            throw new RuntimeException('Saldo awal DEMO tidak seimbang: selisih '.$result['difference']);
        }
    }

    private function seedAssets(): void
    {
        $base = Carbon::now()->startOfDay();
        $assets = [
            ['name' => 'Blower / mesin pengering sepatu (DEMO)', 'category' => 'elektronik', 'purchase_date' => $base->copy()->subDays(62)->format('Y-m-d'), 'purchase_cost' => 750000, 'residual_value' => 50000, 'useful_life_months' => 36, 'payment_method' => 'transfer'],
            ['name' => 'Meja kerja & rak penyimpanan (DEMO)', 'category' => 'mebel', 'purchase_date' => $base->copy()->subDays(60)->format('Y-m-d'), 'purchase_cost' => 600000, 'residual_value' => 0, 'useful_life_months' => 48, 'payment_method' => 'cash'],
            ['name' => 'Set alat kuas & aplikator restorasi (DEMO)', 'category' => 'peralatan', 'purchase_date' => $base->copy()->subDays(45)->format('Y-m-d'), 'purchase_cost' => 250000, 'residual_value' => 0, 'useful_life_months' => 24, 'payment_method' => 'cash'],
        ];
        foreach ($assets as $asset) {
            $this->assets->create($asset + ['funded_from_cash' => true, 'notes' => 'Data DEMO'], $this->finance, true);
        }
    }

    private function seedPurchases(): void
    {
        $base = Carbon::now()->startOfDay();
        $batches = [
            $base->copy()->subDays(38)->format('Y-m-d') => [
                'shoe_cleaner' => [1000, 48], 'microfiber' => [30, 8500], 'cat' => [250, 1650],
                'unyellowing' => [300, 320], 'lem' => [300, 75],
            ],
            $base->copy()->subDays(16)->format('Y-m-d') => [
                'shoe_cleaner' => [1000, 50], 'plastik' => [300, 320], 'finisher' => [200, 1100], 'deodorizer' => [10, 27000],
            ],
        ];

        foreach ($batches as $date => $items) {
            foreach ($items as $key => [$quantity, $unitCost]) {
                $material = $this->materials[$key];
                Carbon::setTestNow(Carbon::parse($date)->setTime(11, 0));
                $this->inventory->purchase($material, [
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'purchase_date' => $date,
                    'payment_method' => 'transfer',
                    'supplier_id' => $material->supplier_id,
                    'reference_number' => 'DEMO-PO-'.$date,
                    'notes' => 'Pembelian DEMO',
                ], $this->finance);
                $this->materials[$key] = $material->fresh();
            }
        }
        Carbon::setTestNow();
    }

    private function seedManualExpenses(): void
    {
        $categories = ExpenseCategory::query()->pluck('id', 'slug');
        $base = Carbon::now()->startOfDay();
        $rows = [
            [-66, 'operasional', 45000, 'Iuran kebersihan & keamanan lingkungan (DEMO)', 'cash'],
            [-58, 'promosi', 75000, 'Cetak kartu promo & stiker (DEMO)', 'cash'],
            [-49, 'utilitas', 180000, 'Listrik & air bulan pertama (DEMO)', 'transfer'],
            [-40, 'perlengkapan', 60000, 'Wadah bahan & label (DEMO)', 'cash'],
            [-33, 'operasional', 50000, 'Transportasi ambil bahan (DEMO)', 'cash'],
            [-25, 'promosi', 100000, 'Iklan Instagram @calseus_lab (DEMO)', 'transfer'],
            [-19, 'utilitas', 195000, 'Listrik & air bulan kedua (DEMO)', 'transfer'],
            [-12, 'perlengkapan', 45000, 'Kuas tambahan & masker (DEMO)', 'cash'],
            [-6, 'promosi', 90000, 'Endorsement mikro KOL lokal (DEMO)', 'qris'],
            [-2, 'operasional', 40000, 'Konsumsi kerja (DEMO)', 'cash'],
        ];

        foreach ($rows as [$daysAgo, $slug, $amount, $description, $method]) {
            $date = $base->copy()->subDays(abs($daysAgo));
            Carbon::setTestNow($date->copy()->setTime(16, 0));
            $this->expenses->recordManual([
                'expense_category_id' => $categories[$slug] ?? $categories['lainnya'],
                'expense_date' => $date->format('Y-m-d'),
                'amount' => $amount,
                'description' => $description,
                'payment_method' => $method,
                'notes' => 'Data DEMO',
            ], $this->finance);
        }
        Carbon::setTestNow();
    }

    private function seedCustomers(): void
    {
        $base = Carbon::now()->startOfDay();
        $rows = [
            ['Rizky Pratama (DEMO)', '081234567801', 'Sukolilo', 'mahasiswa', 'Jl. Kejawan Putih Tambak', 66],
            ['Anisa Rahmawati (DEMO)', '081234567802', 'Mulyorejo', 'mahasiswa', 'Jl. Kalijudan', 64],
            ['Dimas Saputra (DEMO)', '081234567803', 'Tambahrejo', 'pegiat_olahraga', 'Jl. Kenjeran', 62],
            ['Salsabila Putri (DEMO)', '081234567804', 'Semampir', 'masyarakat_umum', 'Jl. Raya Kenjeran', 59],
            ['Fajar Nugroho (DEMO)', '081234567805', 'Bulak', 'pelajar', 'Jl. Bulak Banteng', 55],
            ['Nabila Azzahra (DEMO)', '081234567806', 'Kenjeran', 'mahasiswa', 'Jl. Tambak Deres', 50],
            ['Yoga Firmansyah (DEMO)', '081234567807', 'Simokerto', 'pegiat_olahraga', 'Jl. Simokerto', 44],
            ['Intan Permata (DEMO)', '081234567808', 'Pabean Cantian', 'masyarakat_umum', 'Jl. Teluk Nibung Barat', 39],
            ['Bagas Setiawan (DEMO)', '081234567809', 'Krembangan', 'pelajar', 'Jl. Krembangan Barat', 33],
            ['Putri Maharani (DEMO)', '081234567810', 'Sukolilo', 'mahasiswa', 'Jl. Keputih Tegal', 27],
            ['Andre Wijaya (DEMO)', '081234567811', 'Tandes', 'masyarakat_umum', 'Jl. Tandes Lor', 20],
            ['Citra Lestari (DEMO)', '081234567812', 'Rungkut', 'mahasiswa', 'Jl. Rungkut Asri', 9],
        ];

        Carbon::setTestNow();
        foreach ($rows as [$name, $wa, $area, $category, $address, $daysAgo]) {
            $registered = $base->copy()->subDays($daysAgo);
            $customer = Customer::query()->create([
                'customer_code' => $this->numbers->customerCode(),
                'name' => $name,
                'whatsapp' => $wa,
                'area' => $area,
                'address' => $address,
                'category' => $category,
                'notes' => 'Data DEMO — pelanggan fiktif untuk demonstrasi.',
                'registered_at' => $registered->format('Y-m-d'),
                'is_archived' => false,
            ]);
            // Backdate the created_at for consistent registration history.
            Customer::query()->whereKey($customer->id)->update(['created_at' => $registered, 'updated_at' => $registered]);
            $this->customers[] = $customer;
        }
    }

    private function seedMarketingContents(): void
    {
        Carbon::setTestNow();
        $rows = [
            ['title' => '[DEMO] Tips merawat sepatu putih agar tidak menguning', 'channel' => 'instagram', 'type' => 'content', 'status' => 'published', 'published_at' => now()->subDays(19), 'content' => 'Konten DEMO: edukasi singkat 3 langkah mencegah midsole menguning.'],
            ['title' => '[DEMO] Promo Deep Clean + Unyellowing', 'channel' => 'instagram', 'type' => 'promo', 'status' => 'published', 'published_at' => now()->subDays(9), 'content' => 'Konten DEMO: paket perawatan untuk sepatu kuliah dan kerja.'],
            ['title' => '[DEMO] Katalog layanan Calseus Lab 2026', 'channel' => 'print', 'type' => 'catalog', 'status' => 'draft', 'scheduled_for' => null, 'content' => 'Draf DEMO katalog layanan: Fast Clean, Deep Clean, Unyellowing, Recolour, ReGlue, Sewing.'],
            ['title' => '[DEMO] Jadwal konten aftercare minggu depan', 'channel' => 'instagram', 'type' => 'content', 'status' => 'scheduled', 'scheduled_for' => now()->addDays(5)->format('Y-m-d'), 'content' => 'Konten DEMO: pentingnya silica gel dan cara menyimpan sepatu.'],
        ];
        foreach ($rows as $row) {
            MarketingContent::query()->create($row + [
                'created_by' => $this->marketing->id,
                'updated_by' => $this->marketing->id,
            ]);
        }
    }

    // ---------------------------------------------------------------------
    // Orders
    // ---------------------------------------------------------------------

    private function seedHistoricalOrders(): void
    {
        mt_srand(20260701);
        $weekStart = Carbon::now()->startOfWeek(Carbon::MONDAY)->startOfDay();

        // Nine completed weeks + the current week up to yesterday.
        for ($week = 9; $week >= 0; $week--) {
            $base = $weekStart->copy()->subWeeks($week);
            foreach ([0, 2, 3, 5] as $dayOffset) {
                $at = $base->copy()->addDays($dayOffset)->setTime(9, 30);
                if ($at->greaterThanOrEqualTo(Carbon::now()->subHours(8))) {
                    continue;
                }
                $count = $dayOffset === 3 ? 2 : 1;
                for ($n = 0; $n < $count; $n++) {
                    $time = $at->copy()->addMinutes($n * 75 + mt_rand(0, 20));
                    $customer = $this->pickCustomer();
                    $shoeCount = in_array($dayOffset, [0, 3], true) ? (mt_rand(0, 100) < 70 ? 2 : 1) : 1;
                    $plans = [];
                    for ($i = 0; $i < $shoeCount; $i++) {
                        $plans[] = $this->randomShoePlan();
                    }
                    $method = ['cash', 'cash', 'transfer', 'qris'][mt_rand(0, 3)];
                    $this->seedCompletedOrder($time, $customer, $plans, $method);
                }
            }
        }

        // A cancelled-and-refunded order to demonstrate the cancellation flow.
        Carbon::setTestNow();
        $cancelAt = Carbon::now()->subDays(11)->setTime(14, 0);
        $customer = $this->customers[6];
        $plans = [[
            'shoe' => ['shoe_type' => 'Sneakers', 'brand' => 'New Balance', 'material' => 'Suede', 'color' => 'Abu-abu', 'size' => '42'],
            'services' => [['code' => 'DC', 'price' => 30000], ['code' => 'UNY', 'price' => 40000]],
        ]];
        $order = $this->draftOrder($cancelAt, $customer, $plans);
        $dp = $this->approveAll($order, $customer, 'transfer');
        $order = $this->workflow->startWork($order->fresh(), $this->operator);
        $treatment = $order->fresh()->orderServices->first()->treatmentRecord;
        $this->partialChecklist($treatment, 2, 25);

        Carbon::setTestNow($cancelAt->copy()->addHours(5));
        $this->workflow->cancel($order->fresh(), 'DEMO: pelanggan membatalkan karena jadwal keberangkatan berubah.', $this->operator);
        Carbon::setTestNow($cancelAt->copy()->addHours(6));
        $this->payments->refund($order->fresh(), [
            'amount' => $dp,
            'method' => 'transfer',
            'paid_at' => Carbon::now()->toDateTimeString(),
            'reference_number' => 'DEMO-REFUND-'.$order->id,
            'notes' => 'Pengembalian dana penuh DP (DEMO).',
        ], $this->finance);
        Carbon::setTestNow();
    }

    /**
     * @param  array<int, array{shoe: array<string, string>, services: array<int, array{code: string, price: int}>}>  $plans
     */
    private function seedCompletedOrder(Carbon $at, Customer $customer, array $plans, string $method): void
    {
        $order = $this->draftOrder($at, $customer, $plans);
        $this->approveAll($order, $customer, $method);
        $order = $this->workflow->startWork($order->fresh(), $this->operator);
        $this->completeAllTreatments($order->fresh());
        $this->finishAfterQc($order->fresh(), settleRemaining: true);
    }

    private function seedActiveOrders(): void
    {
        Carbon::setTestNow();
        $now = Carbon::now();
        $c = $this->customers;

        // 1. Brand new order (intake) — 2 shoes, awaiting inspection.
        $this->workflow->createOrder([
            'customer_id' => $c[11]->id,
            'estimated_completion_date' => $now->copy()->addDays(3)->format('Y-m-d'),
            'customer_notes' => 'DEMO: sepatu untuk dibersihkan sebelum dipakai kerja.',
            'internal_notes' => 'DEMO: pelanggan menunggu konfirmasi via WhatsApp.',
            'shoes' => [
                ['shoe_type' => 'Pantofel', 'brand' => 'Bata', 'material' => 'Kulit asli', 'color' => 'Hitam', 'size' => '41'],
                ['shoe_type' => 'Sneakers', 'brand' => 'Converse', 'material' => 'Kanvas', 'color' => 'Putih', 'size' => '40'],
            ],
        ], $this->operator);

        // 2. Inspection started — inspection + before photo + one recommendation.
        $order = $this->workflow->createOrder([
            'customer_id' => $c[10]->id,
            'estimated_completion_date' => $now->copy()->addDays(2)->format('Y-m-d'),
            'customer_notes' => 'DEMO: minta dicek juga bagian sol.',
            'shoes' => [
                ['shoe_type' => 'Running Shoes', 'brand' => 'Asics', 'material' => 'Mesh', 'color' => 'Navy', 'size' => '43'],
            ],
        ], $this->operator);
        $shoe = $order->shoes->first();
        $this->inspections->save($shoe, $this->inspectionData('sedang', 'Sol depan mulai terlepas ringan (DEMO).'), $this->operator);
        $this->addPhoto($shoe->passport, 'before', 0);
        $this->workflow->addRecommendation($shoe->fresh(), [
            'service_id' => $this->services['DC']->id,
            'price' => 30000,
            'recommendation_reason' => 'Pembersihan menyeluruh (DEMO).',
        ], $this->operator);

        // 3. Waiting for customer approval — 2 shoes, batch 1.
        $order = $this->draftOrder(Carbon::now(), $c[8], [
            [
                'shoe' => ['shoe_type' => 'Sneakers', 'brand' => 'Nike', 'material' => 'Kulit sintetis', 'color' => 'Putih', 'size' => '42'],
                'services' => [['code' => 'DC', 'price' => 30000, 'reason' => 'Kotor di seluruh upper (DEMO).'], ['code' => 'UNY', 'price' => 40000, 'reason' => 'Midsole menguning (DEMO).']],
            ],
            [
                'shoe' => ['shoe_type' => 'Canvas', 'brand' => 'Vans', 'material' => 'Kanvas', 'color' => 'Hitam', 'size' => '41'],
                'services' => [['code' => 'FC', 'price' => 15000, 'reason' => 'Debu ringan (DEMO).']],
            ],
        ]);
        $this->workflow->submitForApproval($order, $this->operator);

        // 4. Approved — ready to start work, with a down payment.
        $order = $this->draftOrder(Carbon::now(), $c[7], [
            [
                'shoe' => ['shoe_type' => 'Sneakers', 'brand' => 'Adidas', 'material' => 'Knit', 'color' => 'Abu-abu', 'size' => '40'],
                'services' => [['code' => 'DC', 'price' => 30000, 'reason' => 'Pembersihan menyeluruh (DEMO).'], ['code' => 'REG', 'price' => 25000, 'reason' => 'Sol belakang terlepas (DEMO).']],
            ],
        ]);
        $this->approveAll($order, $c[7], 'cash');

        // 5. In progress — shoe 1 done & documented; shoe 2 partially worked, no after docs yet.
        $order = $this->draftOrder(Carbon::now(), $c[9], [
            [
                'shoe' => ['shoe_type' => 'Sneakers', 'brand' => 'Puma', 'material' => 'Mesh', 'color' => 'Hitam', 'size' => '39'],
                'services' => [['code' => 'DC', 'price' => 30000], ['code' => 'UNY', 'price' => 40000]],
            ],
            [
                'shoe' => ['shoe_type' => 'Sneakers', 'brand' => 'Nike', 'material' => 'Kulit sintetis', 'color' => 'Krem', 'size' => '42'],
                'services' => [['code' => 'DC', 'price' => 30000], ['code' => 'REG', 'price' => 30000]],
            ],
        ]);
        $this->approveAll($order, $c[9], 'qris');
        $order = $this->workflow->startWork($order->fresh(), $this->operator);
        $order->load(['shoes.orderServices.treatmentRecord.completions', 'orderServices.treatmentRecord.completions']);
        $shoeOne = $order->shoes->first();
        foreach ($shoeOne->orderServices as $svc) {
            $this->completeTreatment($svc->treatmentRecord, $svc->service_code === 'DC' ? 35 : 25);
        }
        $this->documentAfter($order->shoes->first());
        $shoeTwo = $order->shoes->last();
        $firstService = $shoeTwo->orderServices->first();
        $this->partialChecklist($firstService->treatmentRecord, 2, 20);

        // 6. Additional service awaiting customer approval (round 2, resumes in_progress).
        $order = $this->draftOrder(Carbon::now(), $c[5], [
            [
                'shoe' => ['shoe_type' => 'Sneakers', 'brand' => 'New Balance', 'material' => 'Suede', 'color' => 'Hijau zaitun', 'size' => '41'],
                'services' => [['code' => 'DC', 'price' => 30000]],
            ],
        ]);
        $this->approveAll($order, $c[5], 'transfer');
        $order = $this->workflow->startWork($order->fresh(), $this->operator);
        $order->load('orderServices.treatmentRecord.completions');
        $this->partialChecklist($order->orderServices->first()->treatmentRecord, 2, 15);
        $this->workflow->addAdditionalService($order->fresh(), $order->shoes->first(), [
            'service_id' => $this->services['UNY']->id,
            'price' => 40000,
            'recommendation_reason' => 'Ditemukan midsole menguning saat pengerjaan (DEMO).',
        ], $this->operator);

        // 7. Quality control — shoe 1 passed, shoe 2 still pending.
        $order = $this->draftOrder(Carbon::now(), $c[4], [
            [
                'shoe' => ['shoe_type' => 'Sneakers', 'brand' => 'Nike', 'material' => 'Kulit sintetis', 'color' => 'Putih', 'size' => '43'],
                'services' => [['code' => 'DC', 'price' => 30000], ['code' => 'UNY', 'price' => 40000]],
            ],
            [
                'shoe' => ['shoe_type' => 'Sneakers', 'brand' => 'Skechers', 'material' => 'Mesh', 'color' => 'Hitam', 'size' => '42'],
                'services' => [['code' => 'DC', 'price' => 30000]],
            ],
        ]);
        $this->approveAll($order, $c[4], 'cash');
        $order = $this->workflow->startWork($order->fresh(), $this->operator);
        $this->completeAllTreatments($order->fresh());
        $order = $this->workflow->submitToQc($order->fresh(), $this->operator);
        $firstPassport = $order->fresh()->shoes->first()->passport;
        $this->qc->record($firstPassport, $this->qcData(true), $this->owner);

        // 8. Ready for pickup — only a down payment received (settle then complete).
        $order = $this->draftOrder(Carbon::now(), $c[3], [
            [
                'shoe' => ['shoe_type' => 'Sneakers', 'brand' => 'Adidas', 'material' => 'Kulit sintetis', 'color' => 'Putih', 'size' => '38'],
                'services' => [['code' => 'DC', 'price' => 30000], ['code' => 'REG', 'price' => 20000]],
            ],
        ]);
        $this->approveAll($order, $c[3], 'cash');
        $order = $this->workflow->startWork($order->fresh(), $this->operator);
        $this->completeAllTreatments($order->fresh());
        $this->finishAfterQc($order->fresh(), settleRemaining: false);

        // 9. Ready for pickup — fully paid (complete button can be used right away).
        $order = $this->draftOrder(Carbon::now(), $c[2], [
            [
                'shoe' => ['shoe_type' => 'Running Shoes', 'brand' => 'Nike', 'material' => 'Mesh', 'color' => 'Hitam', 'size' => '44'],
                'services' => [['code' => 'DC', 'price' => 30000], ['code' => 'UNY', 'price' => 40000]],
            ],
        ]);
        $this->approveAll($order, $c[2], 'qris');
        $order = $this->workflow->startWork($order->fresh(), $this->operator);
        $this->completeAllTreatments($order->fresh());
        $this->finishAfterQc($order->fresh(), settleRemaining: true);

        Carbon::setTestNow();
    }

    /**
     * Create an order with completed inspection, before photos and recommendations.
     *
     * @param  array<int, array{shoe: array<string, string>, services: array<int, array{code: string, price: int, reason?: string}>}>  $plans
     */
    private function draftOrder(Carbon $at, Customer $customer, array $plans): Order
    {
        Carbon::setTestNow($at);
        $order = $this->workflow->createOrder([
            'customer_id' => $customer->id,
            'estimated_completion_date' => $at->copy()->addDays(2)->format('Y-m-d'),
            'customer_notes' => 'Pesanan DEMO — mohon sepatu dikembalikan dalam kondisi bersih dan wangi.',
            'internal_notes' => 'Data DEMO. Catatan internal: cek ulang hasil sebelum dihubungi.',
            'shoes' => array_map(fn ($plan) => $plan['shoe'], $plans),
        ], $this->operator);

        $order->load('shoes.passport');
        foreach ($order->shoes as $index => $shoe) {
            $plan = $plans[$index];
            Carbon::setTestNow($at->copy()->addMinutes(10 + $index * 20));
            $this->inspections->save($shoe, $this->inspectionData($index === 0 ? 'sedang' : 'ringan'), $this->operator);
            $this->addPhoto($shoe->fresh()->passport, 'before', $index % 2);
            foreach ($plan['services'] as $servicePlan) {
                $service = $this->services[$servicePlan['code']];
                $this->workflow->addRecommendation($shoe->fresh(), [
                    'service_id' => $service->id,
                    'price' => $servicePlan['price'],
                    'recommendation_reason' => $servicePlan['reason'] ?? 'Rekomendasi sesuai hasil inspeksi (DEMO).',
                ], $this->operator);
            }
        }
        Carbon::setTestNow($at->copy()->addMinutes(45));

        return $order->fresh(['shoes.orderServices']);
    }

    /**
     * Submit order for approval, approve all pending recommendations and record a 50% down payment.
     */
    private function approveAll(Order $order, Customer $customer, string $method): float
    {
        $workflowNow = Carbon::now();
        $this->workflow->submitForApproval($order->fresh(), $this->operator);

        Carbon::setTestNow($workflowNow->copy()->addMinutes(25));
        $pending = OrderService::query()
            ->where('order_id', $order->id)
            ->where('status', OrderService::STATUS_RECOMMENDED)
            ->where('approval_batch', $order->fresh()->approval_round)
            ->get();
        $decisions = [];
        foreach ($pending as $item) {
            $decisions[$item->id] = 'approved';
        }
        $this->workflow->approve($order->fresh(), $decisions, $customer->name, 'DEMO: pelanggan menyetujui seluruh rekomendasi via WhatsApp.', $this->operator);
        $approved = $order->fresh();
        $dp = round(((float) $approved->approved_total) * 0.5, 2);
        if ($dp > 0 && $approved->canRecordPayment()) {
            $this->payments->record($approved, [
                'amount' => $dp,
                'method' => $method,
                'paid_at' => Carbon::now()->format('Y-m-d H:i:s'),
                'reference_number' => 'DEMO-DP-'.$approved->id,
                'notes' => 'Uang muka 50% (DEMO).',
            ], $this->finance);
        }

        return $dp;
    }

    /**
     * Complete every active treatment with work log, checklist, materials and after documentation.
     */
    private function completeAllTreatments(Order $order): void
    {
        $order->load(['shoes.orderServices.treatmentRecord.completions', 'shoes.orderServices.treatmentRecord.workLogs', 'orderServices.treatmentRecord.completions']);
        $minutesByCode = ['FC' => 20, 'DC' => 40, 'UNY' => 25, 'REC' => 55, 'REG' => 20, 'SEW' => 45];

        foreach ($order->shoes as $shoe) {
            foreach ($shoe->orderServices as $service) {
                if (! in_array($service->status, OrderService::INCLUDED_STATUSES, true) || ! $service->treatmentRecord) {
                    continue;
                }
                if ($service->treatmentRecord->isCompleted()) {
                    continue;
                }
                $this->completeTreatment($service->treatmentRecord, $minutesByCode[$service->service_code] ?? 30);
            }
            $this->documentAfter($shoe->fresh());
        }
    }

    private function completeTreatment(TreatmentRecord $treatment, int $minutes): void
    {
        $treatment = $treatment->fresh(['completions', 'workLogs', 'orderService']);
        $now = Carbon::now()->addMinutes(5);
        Carbon::setTestNow($now->copy()->addMinutes($minutes));
        $this->workLogs->addManual($treatment, $now->copy(), $now->copy()->addMinutes($minutes), 'Pengerjaan DEMO oleh operator.', $this->operator);

        $treatment = $treatment->fresh(['completions']);
        if ($treatment->completions->isNotEmpty()) {
            $this->treatments->syncChecklist($treatment, $treatment->completions->pluck('id')->all(), $this->operator);
        }

        foreach ($this->usageFor($treatment->orderService->service_code) as [$key, $quantity]) {
            $material = $this->materials[$key]->fresh();
            if ((float) $material->stock >= $quantity) {
                $this->inventory->useMaterial($treatment, $material, $quantity, 'Pemakaian DEMO', $this->operator);
            }
        }

        $this->treatments->complete($treatment->fresh(), $this->operator);
        Carbon::setTestNow(Carbon::now()->addMinutes(3));
    }

    private function partialChecklist(TreatmentRecord $treatment, int $checkedCount, int $logMinutes): void
    {
        $treatment = $treatment->fresh(['completions']);
        $now = Carbon::now()->addMinutes(5);
        Carbon::setTestNow($now->copy()->addMinutes($logMinutes));
        $this->workLogs->addManual($treatment, $now->copy(), $now->copy()->addMinutes($logMinutes), 'Pengerjaan sebagian DEMO.', $this->operator);
        $ids = $treatment->fresh('completions')->completions->pluck('id')->take($checkedCount)->all();
        if ($ids !== []) {
            $this->treatments->syncChecklist($treatment->fresh('completions'), $ids, $this->operator);
        }
        if ($checkedCount > 0) {
            $usage = $this->usageFor($treatment->orderService->service_code);
            if ($usage !== []) {
                [$key, $quantity] = $usage[0];
                $material = $this->materials[$key]->fresh();
                if ((float) $material->stock >= $quantity) {
                    $this->inventory->useMaterial($treatment, $material, $quantity, 'Pemakaian DEMO (sebagian)', $this->operator);
                }
            }
        }
        Carbon::setTestNow(Carbon::now()->addMinutes(3));
    }

    private function documentAfter(OrderShoe $shoe): void
    {
        $shoe->loadMissing('passport');
        $passport = $shoe->passport;
        if (! $passport || $passport->afterPhotos()->exists()) {
            return;
        }
        Carbon::setTestNow(Carbon::now()->addMinutes(5));
        $this->passports->addPhotos($passport, [$this->photoFile('after', $shoe->shoe_number % 2)], 'after', $this->operator);
        $this->passports->saveAfterDocumentation($passport->fresh(), [
            'after_notes' => 'DEMO: Sepatu sudah dibersihkan, dikeringkan, dan dirapikan. Warna lebih cerah dan tidak ada sisa kotoran pada upper maupun sol.',
            'aftercare_instructions' => 'DEMO: Simpan dengan silica gel di tempat kering dan sejuk. Bersihkan debu dengan kain microfiber lembut; hindari mesin cuci dan sinar matahari langsung.',
        ], $this->operator);
        Carbon::setTestNow(Carbon::now()->addMinutes(3));
    }

    /**
     * Submit to QC, pass every relevant passport.
     */
    private function finishAfterQc(Order $order, bool $settleRemaining): void
    {
        Carbon::setTestNow(Carbon::now()->addMinutes(10));
        $order = $this->workflow->submitToQc($order->fresh(), $this->operator);
        Carbon::setTestNow(Carbon::now()->addMinutes(20));
        foreach ($order->fresh()->shoes as $shoe) {
            $passport = $shoe->passport;
            if ($passport && $passport->qc_status !== 'passed') {
                $this->qc->record($passport, $this->qcData(true), $this->owner);
            }
        }
        if ($settleRemaining) {
            Carbon::setTestNow(Carbon::now()->addMinutes(10));
            $fresh = $order->fresh();
            $remaining = $remaining = $fresh->remainingBalance();
            if ($remaining > 0.009) {
                $this->payments->record($fresh, [
                    'amount' => $remaining,
                    'method' => ['cash', 'transfer', 'qris'][array_rand(['cash', 'transfer', 'qris'])],
                    'paid_at' => Carbon::now()->format('Y-m-d H:i:s'),
                    'reference_number' => 'DEMO-SETTLE-'.$fresh->id,
                    'notes' => 'Pelunasan saat pengambilan (DEMO).',
                ], $this->finance);
            }
            Carbon::setTestNow(Carbon::now()->addMinutes(10));
            $this->workflow->complete($fresh->fresh(), $this->operator);
            Carbon::setTestNow(Carbon::now()->addMinutes(5));
        }
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    private function pickCustomer(): Customer
    {
        // ~55% of orders come from the first five customers to create repeat customers.
        if (mt_rand(1, 100) <= 55) {
            return $this->customers[mt_rand(0, 4)];
        }

        return $this->customers[mt_rand(5, count($this->customers) - 1)];
    }

    /**
     * @return array{shoe: array<string, string>, services: array<int, array{code: string, price: int}>}
     */
    private function randomShoePlan(): array
    {
        $types = ['Sneakers', 'Running Shoes', 'Canvas', 'Pantofel', 'Slip On', 'Basketball Shoes', 'Casual Shoes', 'Skate Shoes'];
        $brands = ['Nike', 'Adidas', 'New Balance', 'Vans', 'Converse', 'Puma', 'Asics', 'Skechers', 'Bata', 'Compass'];
        $materials = ['Kulit sintetis', 'Kanvas', 'Mesh', 'Suede', 'Kulit asli', 'Knit'];
        $colors = ['Putih', 'Hitam', 'Abu-abu', 'Navy', 'Krem', 'Merah bata', 'Hijau zaitun'];
        $size = (string) mt_rand(38, 44);

        $shoe = [
            'shoe_type' => $types[array_rand($types)],
            'brand' => $brands[array_rand($brands)],
            'material' => $materials[array_rand($materials)],
            'color' => $colors[array_rand($colors)],
            'size' => $size,
        ];

        $priceFor = fn (string $code): int => match ($code) {
            'FC' => 15000,
            'DC' => 30000,
            'UNY' => 40000,
            'REC' => [50000, 75000, 100000][mt_rand(0, 2)],
            'REG' => [15000, 20000, 30000][mt_rand(0, 2)],
            'SEW' => 40000,
            default => 0,
        };

        $roll = mt_rand(1, 100);
        if ($roll <= 35) {
            $codes = ['DC'];
        } elseif ($roll <= 55) {
            $codes = ['DC', 'UNY'];
        } elseif ($roll <= 70) {
            $codes = ['DC', 'REG'];
        } elseif ($roll <= 82) {
            $codes = ['FC'];
        } elseif ($roll <= 91) {
            $codes = ['DC', 'REC'];
        } else {
            $codes = ['SEW', 'FC'];
        }

        $reasons = [
            'DC' => 'Kotor dan berdebu setelah dipakai harian (DEMO).',
            'FC' => 'Pembersihan ringan rutin (DEMO).',
            'UNY' => 'Midsole tampak menguning (DEMO).',
            'REC' => 'Warna upper mulai pudar (DEMO).',
            'REG' => 'Sol terlepas ringan (DEMO).',
            'SEW' => 'Jahitan bagian tumit terbuka (DEMO).',
        ];

        return [
            'shoe' => $shoe,
            'services' => array_map(fn ($code) => ['code' => $code, 'price' => $priceFor($code), 'reason' => $reasons[$code]], $codes),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function inspectionData(string $grade, ?string $damage = null): array
    {
        $grades = ['upper_condition' => $grade, 'midsole_condition' => $grade, 'outsole_condition' => 'ringan', 'stitching_condition' => 'baik', 'glue_condition' => $grade === 'sedang' ? 'sedang' : 'ringan', 'other_damage_condition' => 'baik'];
        if ($grade === 'ringan') {
            $grades['outsole_condition'] = 'baik';
        }

        return $grades + [
            'condition_grade' => $grade,
            'damage_description' => $damage ?? 'Kotoran menempel pada upper dan sol; kondisi umum masih baik (DEMO).',
            'inspector_notes' => 'Hasil inspeksi DEMO oleh operator.',
            'recommendation_notes' => 'Rekomendasi layanan tercantum di daftar rekomendasi (DEMO).',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function qcData(bool $passed): array
    {
        $data = [];
        foreach (array_keys(QualityCheck::CHECK_FIELDS) as $field) {
            $data[$field] = $passed;
        }
        $data['notes'] = $passed ? 'Seluruh butir pemeriksaan sesuai standar (DEMO).' : 'Perlu perbaikan pada finishing (DEMO).';

        return $data;
    }

    /**
     * @return array<int, array{0: string, 1: float}>
     */
    private function usageFor(string $serviceCode): array
    {
        return match ($serviceCode) {
            'FC' => [['shoe_cleaner', 10], ['microfiber', 0.03], ['plastik', 0.1]],
            'DC' => [['shoe_cleaner', 30], ['microfiber', 0.08], ['deodorizer', 0.05], ['silica_gel', 0.1], ['plastik', 0.1]],
            'UNY' => [['unyellowing', 20], ['aplikator', 0.1], ['plastik', 0.1]],
            'REC' => [['cat', 15], ['finisher', 5], ['aplikator', 0.1], ['plastik', 0.1]],
            'REG' => [['lem', 6], ['aplikator', 0.05], ['plastik', 0.1]],
            'SEW' => [['lem', 2], ['sikat_kawat', 0.01], ['plastik', 0.1]],
            default => [],
        };
    }

    private function addPhoto(CarePassport $passport, string $type, int $variant): void
    {
        $this->passports->addPhotos($passport->fresh(), [$this->photoFile($type, $variant)], $type, $this->operator);
    }

    private function photoFile(string $type, int $variant): UploadedFile
    {
        $path = $this->photoDir.DIRECTORY_SEPARATOR.$type.'-'.$variant.'.jpg';

        return new UploadedFile($path, 'demo-'.$type.'.jpg', 'image/jpeg', null, true);
    }

    private function createPlaceholderPhotos(): void
    {
        $palettes = [
            'before' => [[214, 205, 189], [196, 186, 170]],
            'after' => [[117, 131, 90], [52, 82, 103]],
        ];
        foreach ($palettes as $type => $colors) {
            foreach ($colors as $variant => $rgb) {
                $img = imagecreatetruecolor(480, 360);
                $bg = imagecolorallocate($img, $rgb[0], $rgb[1], $rgb[2]);
                imagefilledrectangle($img, 0, 0, 480, 360, $bg);
                $lighter = imagecolorallocate($img, min(255, $rgb[0] + 28), min(255, $rgb[1] + 28), min(255, $rgb[2] + 28));
                imagefilledellipse($img, 240, 190, 300, 130, $lighter);
                $ink = imagecolorallocate($img, 255, 253, 249);
                imagestring($img, 5, 150, 30, 'CALSEUS LAB - DATA DEMO', $ink);
                imagestring($img, 5, 168, 52, strtoupper($type).' PHOTO', $ink);
                imagestring($img, 2, 160, 330, 'Foto placeholder demonstrasi, bukan sepatu nyata.', $ink);
                imagejpeg($img, $this->photoDir.DIRECTORY_SEPARATOR.$type.'-'.$variant.'.jpg', 72);
                imagedestroy($img);
            }
        }
    }
}
