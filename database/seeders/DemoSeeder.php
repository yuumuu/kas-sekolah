<?php

namespace Database\Seeders;

use App\Enums\CategoryType;
use App\Enums\TransactionSource;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AuditService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Seeder data contoh untuk pengembangan & demo lokal.
 * Mengaktifkan ocr_enabled=true khusus lingkungan demo; produksi tetap memakai DatabaseSeeder (false).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $setting = AppSetting::query()->firstOrFail();
        $setting->update(['ocr_enabled' => true]);

        if (Transaction::query()->exists()) {
            return;
        }

        $today = CarbonImmutable::now('Asia/Jakarta');
        $prevMonth = $today->subMonthNoOverflow()->startOfMonth();
        $currMonth = $today->startOfMonth();
        $openingDate = $today->startOfYear()->min($prevMonth)->format('Y-m-d');

        $bank = Account::query()->where('name', 'Rekening Sekolah')->firstOrFail();
        $cash = Account::query()->where('name', 'Kas Tunai')->firstOrFail();
        $bank->update(['opening_balance' => 15000000, 'opening_date' => $openingDate]);
        $cash->update(['opening_balance' => 2500000, 'opening_date' => $openingDate]);

        $bendahara = User::query()->where('email', 'bendahara@sekolah.sch.id')->firstOrFail();
        $auditService = app(AuditService::class);

        $sources = FundSource::query()->pluck('id', 'name');
        $inCats = Category::query()->where('type', CategoryType::In->value)->pluck('id', 'name');
        $outCats = Category::query()->where('type', CategoryType::Out->value)->pluck('id', 'name');

        $currDay = (int) $today->format('j');
        $d = fn (int $targetDay): string => $currMonth->day(max(1, min($targetDay, $currDay)))->format('Y-m-d');

        $entries = [
            // Bulan lalu (membentuk saldo awal periode bulan ini — FR-LED-01)
            [
                'account' => $bank, 'type' => TransactionType::In, 'trx_date' => $prevMonth->day(2)->format('Y-m-d'),
                'amount' => 12000000, 'category_id' => $inCats['Dana BOS'], 'fund_source_id' => $sources['BOS'],
                'description' => 'Pencairan Dana BOS tahap triwulan', 'counterparty' => 'Dinas Pendidikan', 'reference_no' => 'BKM-2611-001',
            ],
            [
                'account' => $cash, 'type' => TransactionType::In, 'trx_date' => $prevMonth->day(5)->format('Y-m-d'),
                'amount' => 3200000, 'category_id' => $inCats['SPP'], 'fund_source_id' => $sources['SPP'],
                'description' => 'Penerimaan SPP agregat harian (BR-14)', 'counterparty' => 'Wali Murid Kelas 1–6', 'reference_no' => 'BKM-2611-002',
            ],
            [
                'account' => $bank, 'type' => TransactionType::Out, 'trx_date' => $prevMonth->day(8)->format('Y-m-d'),
                'amount' => 1850000, 'category_id' => $outCats['Listrik & Internet'], 'fund_source_id' => $sources['BOS'],
                'description' => 'Pembayaran tagihan listrik & internet sekolah', 'counterparty' => 'PLN & Telkom', 'reference_no' => 'BKK-2611-001',
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $prevMonth->day(12)->format('Y-m-d'),
                'amount' => 650000, 'category_id' => $outCats['ATK & Perlengkapan'], 'fund_source_id' => $sources['BOS'],
                'description' => 'Pembelian kertas HVS, tinta printer, dan spidol', 'counterparty' => 'Toko ATK Harapan', 'reference_no' => 'BKK-2611-002',
            ],
            [
                'account' => $bank, 'type' => TransactionType::In, 'trx_date' => $prevMonth->day(18)->format('Y-m-d'),
                'amount' => 1500000, 'category_id' => $inCats['Sumbangan Komite'], 'fund_source_id' => $sources['Komite'],
                'description' => 'Setoran dana komite bulanan', 'counterparty' => 'Komite Sekolah', 'reference_no' => 'BKM-2611-003',
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $prevMonth->day(22)->format('Y-m-d'),
                'amount' => 85000, 'category_id' => $outCats['Konsumsi Rapat'], 'fund_source_id' => $sources['Komite'],
                'description' => 'Air mineral & snack rapat guru', 'counterparty' => 'Warung Bu Sari', 'reference_no' => 'BKK-2611-003',
            ],
            // Bulan ini (dengan 2 transaksi pada tanggal sama untuk uji urutan FR-LED-02)
            [
                'account' => $cash, 'type' => TransactionType::In, 'trx_date' => $d(2),
                'amount' => 2400000, 'category_id' => $inCats['SPP'], 'fund_source_id' => $sources['SPP'],
                'description' => 'Penerimaan SPP agregat harian (8 siswa)', 'counterparty' => 'Wali Murid', 'reference_no' => 'BKM-2612-001',
            ],
            [
                'account' => $bank, 'type' => TransactionType::In, 'trx_date' => $d(4),
                'amount' => 2000000, 'category_id' => $inCats['Donasi'], 'fund_source_id' => $sources['Donasi'],
                'description' => 'Donasi alumni untuk perpustakaan', 'counterparty' => 'Ikatan Alumni', 'reference_no' => 'BKM-2612-002',
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $d(5),
                'amount' => 420000, 'category_id' => $outCats['ATK & Perlengkapan'], 'fund_source_id' => $sources['BOS'],
                'description' => 'Pembelian buku tulis & alat tulis ujian', 'counterparty' => 'CV Media Belajar', 'reference_no' => 'BKK-2612-001',
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $d(5),
                'amount' => 75000, 'category_id' => $outCats['Konsumsi Rapat'], 'fund_source_id' => $sources['Komite'],
                'description' => 'Kopi & jajanan tamu pengawas', 'counterparty' => 'Toko Kue Melati', 'reference_no' => 'BKK-2612-002',
            ],
            [
                'account' => $bank, 'type' => TransactionType::Out, 'trx_date' => $d(10),
                'amount' => 1750000, 'category_id' => $outCats['Listrik & Internet'], 'fund_source_id' => $sources['BOS'],
                'description' => 'Tagihan listrik & Wi-Fi bulan berjalan', 'counterparty' => 'PLN & ISP', 'reference_no' => 'BKK-2612-003',
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $d(12),
                'amount' => 950000, 'category_id' => $outCats['Pemeliharaan Sarana'], 'fund_source_id' => $sources['Donasi'],
                'description' => 'Perbaikan lampu & kipas kelas 4B', 'counterparty' => 'Toko Bangunan Jaya', 'reference_no' => 'BKK-2612-004',
            ],
            [
                'account' => $bank, 'type' => TransactionType::In, 'trx_date' => $d(15),
                'amount' => 1800000, 'category_id' => $inCats['Sumbangan Komite'], 'fund_source_id' => $sources['Komite'],
                'description' => 'Penerimaan iuran komite kegiatan siswa', 'counterparty' => 'Komite Sekolah', 'reference_no' => 'BKM-2612-003',
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $d(18),
                'amount' => 1250000, 'category_id' => $outCats['Kegiatan Siswa'], 'fund_source_id' => $sources['Komite'],
                'description' => 'Transportasi & pendaftaran lomba cerdas cermat', 'counterparty' => 'Panitia Kecamatan', 'reference_no' => 'BKK-2612-005',
            ],
            [
                'account' => $cash, 'type' => TransactionType::In, 'trx_date' => $d(20),
                'amount' => 1600000, 'category_id' => $inCats['SPP'], 'fund_source_id' => $sources['SPP'],
                'description' => 'Penerimaan SPP agregat harian (6 siswa)', 'counterparty' => 'Wali Murid', 'reference_no' => 'BKM-2612-004',
            ],
            // 1 transaksi berstatus void untuk demo audit & BR-05
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $d(21),
                'amount' => 300000, 'category_id' => $outCats['Pengeluaran Lain-lain'], 'fund_source_id' => $sources['Lainnya'],
                'description' => 'Salah catat ganda pembelian materai', 'counterparty' => 'Kantor Pos', 'reference_no' => 'BKK-2612-VOID',
                'status' => TransactionStatus::Void,
                'void_reason' => 'Duplikat pencatatan oleh bendahara cadangan',
            ],
        ];

        $threshold = (int) $setting->receipt_required_threshold;

        foreach ($entries as $entry) {
            $status = $entry['status'] ?? TransactionStatus::Posted;
            $trx = Transaction::query()->create([
                'account_id' => $entry['account']->id,
                'category_id' => $entry['category_id'],
                'fund_source_id' => $entry['fund_source_id'],
                'type' => $entry['type'],
                'trx_date' => $entry['trx_date'],
                'amount' => $entry['amount'],
                'description' => $entry['description'],
                'counterparty' => $entry['counterparty'],
                'reference_no' => $entry['reference_no'],
                'status' => $status,
                'source' => TransactionSource::Manual,
                'void_reason' => $entry['void_reason'] ?? null,
                'voided_at' => $status === TransactionStatus::Void ? now() : null,
                'voided_by' => $status === TransactionStatus::Void ? $bendahara->id : null,
                'created_by' => $bendahara->id,
            ]);

            if ($entry['type'] === TransactionType::Out && $threshold > 0 && $entry['amount'] >= $threshold) {
                $this->attachDemoReceipt($trx, $bendahara);
            }

            $auditService->record(
                actor: $bendahara,
                entity: $trx,
                action: 'transaction.created',
                newValues: [
                    'trx_date' => $trx->trx_date->format('Y-m-d'),
                    'type' => $trx->type->value,
                    'amount' => $trx->amount,
                    'description' => $trx->description,
                    'status' => TransactionStatus::Posted->value,
                ],
                ip: '127.0.0.1',
            );

            if ($status === TransactionStatus::Void) {
                $auditService->record(
                    actor: $bendahara,
                    entity: $trx,
                    action: 'transaction.voided',
                    oldValues: ['status' => TransactionStatus::Posted->value],
                    newValues: ['status' => TransactionStatus::Void->value, 'void_reason' => $trx->void_reason],
                    ip: '127.0.0.1',
                );
            }
        }
    }

    private function attachDemoReceipt(Transaction $transaction, User $actor): void
    {
        $image = imagecreatetruecolor(420, 220);
        $bg = imagecolorallocate($image, 250, 250, 250);
        $border = imagecolorallocate($image, 210, 214, 222);
        $text = imagecolorallocate($image, 27, 29, 33);
        $accent = imagecolorallocate($image, 38, 109, 240);

        imagefilledrectangle($image, 0, 0, 420, 220, $bg);
        imagerectangle($image, 8, 8, 412, 212, $border);
        imagestring($image, 5, 24, 24, 'BUKTI DEMO - BUKU KAS SEKOLAH', $accent);
        imagestring($image, 4, 24, 62, 'Ref   : '.($transaction->reference_no ?? '#'.$transaction->id), $text);
        imagestring($image, 4, 24, 92, 'Tgl   : '.$transaction->trx_date->format('Y-m-d'), $text);
        imagestring($image, 4, 24, 122, 'Toko  : '.Str::limit((string) $transaction->counterparty, 28), $text);
        imagestring($image, 4, 24, 152, 'Total : Rp'.number_format($transaction->amount, 0, ',', '.'), $text);

        ob_start();
        imagepng($image, null, 6);
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        $path = 'demo/'.Str::uuid().'.png';
        Storage::disk('private_proofs')->put($path, $binary);

        Attachment::query()->create([
            'transaction_id' => $transaction->id,
            'ocr_scan_id' => null,
            'sort_order' => 0,
            'disk' => 'private_proofs',
            'path' => $path,
            'original_name' => 'bukti-'.strtolower((string) $transaction->reference_no).'.png',
            'mime' => 'image/png',
            'size' => strlen($binary),
            'sha256' => hash('sha256', $binary),
            'uploaded_by' => $actor->id,
        ]);
    }
}
