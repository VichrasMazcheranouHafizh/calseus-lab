<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\CarePassport;
use App\Models\Order;
use App\Models\OrderShoe;
use App\Models\PassportPhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class PassportService
{
    public const MAX_PHOTOS_PER_TYPE = 6;

    public function __construct(
        private readonly NumberGenerator $numbers,
        private readonly SecureFileStore $files,
        private readonly ActivityLogger $logger,
    ) {}

    public function createForShoe(OrderShoe $shoe, ?User $user = null): CarePassport
    {
        return DB::transaction(function () use ($shoe, $user) {
            $existing = CarePassport::query()->where('order_shoe_id', $shoe->id)->first();
            if ($existing) {
                return $existing;
            }

            $passport = CarePassport::query()->create([
                'order_shoe_id' => $shoe->id,
                'passport_number' => $this->numbers->passportNumber(),
                'qc_status' => CarePassport::QC_PENDING,
                'created_by' => $user?->id,
            ]);

            $this->logger->log(
                'passport.created',
                'Care Passport '.$passport->passport_number.' dibuat.',
                $passport
            );

            return $passport;
        });
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @return array<int, PassportPhoto>
     */
    public function addPhotos(CarePassport $passport, array $files, string $type, User $user): array
    {
        if (! in_array($type, [PassportPhoto::TYPE_BEFORE, PassportPhoto::TYPE_AFTER], true)) {
            throw new BusinessRuleException('Jenis foto tidak dikenal.');
        }
        if ($files === []) {
            throw new BusinessRuleException('Pilih minimal satu foto untuk diunggah.');
        }

        return DB::transaction(function () use ($passport, $files, $type, $user) {
            $passport = CarePassport::query()->lockForUpdate()->findOrFail($passport->id);
            $order = $this->lockedOrderForPassport($passport);

            if ($type === PassportPhoto::TYPE_BEFORE) {
                $this->assertBeforeEditable($order);
            } else {
                if ($order->status !== Order::STATUS_IN_PROGRESS) {
                    throw new BusinessRuleException('Foto after hanya dapat ditambahkan saat pesanan sedang dikerjakan.');
                }
            }

            $existing = $passport->photos()->where('type', $type)->count();
            if ($existing + count($files) > self::MAX_PHOTOS_PER_TYPE) {
                throw new BusinessRuleException('Maksimal '.self::MAX_PHOTOS_PER_TYPE.' foto '.$type.' per sepatu.');
            }

            $stored = [];
            foreach ($files as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }
                $meta = $this->files->storeImage($file, 'passports/'.$passport->passport_number, $type);
                $stored[] = PassportPhoto::query()->create([
                    'care_passport_id' => $passport->id,
                    'type' => $type,
                    'path' => $meta['path'],
                    'original_name' => $meta['original_name'],
                    'mime' => $meta['mime'],
                    'size' => $meta['size'],
                    'uploaded_by' => $user->id,
                ]);
            }

            if ($stored === []) {
                throw new BusinessRuleException('Tidak ada foto yang valid untuk diunggah.');
            }

            $this->logger->log(
                'passport.photo_added',
                count($stored).' foto '.$type.' ditambahkan pada '.$passport->passport_number.'.',
                $passport,
                ['type' => $type, 'count' => count($stored)]
            );

            return $stored;
        });
    }

    public function deletePhoto(PassportPhoto $photo, User $user): void
    {
        DB::transaction(function () use ($photo) {
            $photo = PassportPhoto::query()->lockForUpdate()->findOrFail($photo->id);
            $passport = CarePassport::query()->lockForUpdate()->findOrFail($photo->care_passport_id);
            $order = $this->lockedOrderForPassport($passport);

            if ($photo->type === PassportPhoto::TYPE_BEFORE) {
                $this->assertBeforeEditable($order);
            } elseif ($order->status !== Order::STATUS_IN_PROGRESS) {
                throw new BusinessRuleException('Foto after tidak dapat dihapus pada tahap ini.');
            }

            $path = $photo->path;
            $label = $photo->type_label;
            $photo->delete();
            $this->files->delete($path);

            $this->logger->log(
                'passport.photo_deleted',
                $label.' dihapus dari '.$passport->passport_number.'.',
                $passport
            );
        });
    }

    /**
     * @param  array{after_notes: string, aftercare_instructions: string}  $data
     */
    public function saveAfterDocumentation(CarePassport $passport, array $data, User $user): CarePassport
    {
        return DB::transaction(function () use ($passport, $data, $user) {
            $passport = CarePassport::query()->lockForUpdate()->findOrFail($passport->id);
            $order = $this->lockedOrderForPassport($passport);

            if ($order->status !== Order::STATUS_IN_PROGRESS) {
                throw new BusinessRuleException('Dokumentasi after hanya dapat diubah saat pesanan sedang dikerjakan.');
            }

            if (! $passport->afterPhotos()->exists()) {
                throw new BusinessRuleException('Unggah minimal satu foto after sebelum menyimpan dokumentasi setelah pengerjaan.');
            }

            $passport->update([
                'after_notes' => trim($data['after_notes']),
                'aftercare_instructions' => trim($data['aftercare_instructions']),
                'final_operator_id' => $user->id,
                'final_checked_at' => now(),
            ]);

            $this->logger->log(
                'passport.after_documented',
                'Dokumentasi after dan aftercare disimpan untuk '.$passport->passport_number.'.',
                $passport
            );

            return $passport->fresh();
        });
    }

    private function lockedOrderForPassport(CarePassport $passport): Order
    {
        $passport->loadMissing('shoe');
        $orderId = $passport->shoe?->order_id;
        $order = $orderId ? Order::query()->lockForUpdate()->find($orderId) : null;
        if (! $order) {
            throw new BusinessRuleException('Pesanan untuk Care Passport ini tidak ditemukan.');
        }

        return $order;
    }

    private function assertBeforeEditable(Order $order): void
    {
        if (! in_array($order->status, [Order::STATUS_NEW, Order::STATUS_INSPECTION], true)) {
            throw new BusinessRuleException('Foto before hanya dapat diubah selama tahap inspeksi.');
        }
    }
}
