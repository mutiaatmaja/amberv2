<?php

namespace App\Http\Controllers;

use App\Models\QrSet;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

use function Spatie\LaravelPdf\Support\pdf;

class QrSetManagementController extends Controller
{
    /**
     * @var list<string>
     */
    private const CLEANING_QR_POINT_TYPES = [
        'CLEANING_CHECKIN',
        'CLEANING_BREAK_IN',
        'CLEANING_BREAK_OUT',
        'CLEANING_CHECKOUT',
    ];

    /**
     * @var list<string>
     */
    private const PRINTABLE_QR_POINT_TYPES = [
        ...QrSet::QR_POINT_TYPES,
        ...self::CLEANING_QR_POINT_TYPES,
    ];

    public function index(): View
    {
        return view('qr-sets.index', [
            'qrSets' => QrSet::query()
                ->with(['points', 'generator.roles'])
                ->orderByDesc('id')
                ->paginate(10),
        ]);
    }

    public function store(): RedirectResponse
    {
        DB::transaction(function (): void {
            $hasActiveSet = QrSet::query()->where('is_active', true)->exists();

            $qrSet = QrSet::query()->create([
                'code' => $this->generateSetCode(),
                'token_prefix' => Str::upper(Str::random(40)),
                'is_active' => ! $hasActiveSet,
                'activated_at' => $hasActiveSet ? null : now(),
                'generated_by' => Auth::id(),
            ]);

            foreach (self::PRINTABLE_QR_POINT_TYPES as $pointType) {
                $qrSet->points()->create([
                    'point_type' => $pointType,
                    'token' => Str::upper(Str::random(48)),
                ]);
            }
        });

        return redirect()
            ->route('qr-sets.index')
            ->with('toast', [
                'type' => 'success',
                'message' => 'Satu set QR berhasil dibuat ('.count(self::PRINTABLE_QR_POINT_TYPES).' titik: Satpam + Kebersihan).',
            ]);
    }

    public function activate(QrSet $qrSet): RedirectResponse
    {
        DB::transaction(function () use ($qrSet): void {
            QrSet::query()->where('is_active', true)->update([
                'is_active' => false,
                'activated_at' => null,
            ]);

            QrSet::query()->whereKey($qrSet->getKey())->update([
                'is_active' => true,
                'activated_at' => now(),
            ]);
        });

        return redirect()
            ->route('qr-sets.index')
            ->with('toast', [
                'type' => 'success',
                'message' => 'Set QR berhasil diaktifkan.',
            ]);
    }

    public function download(QrSet $qrSet)
    {
        $qrSet->load('points');

        if (! $this->isPdfDriverReady()) {
            return redirect()
                ->route('qr-sets.index')
                ->with('toast', [
                    'type' => 'error',
                    'message' => 'PDF belum bisa dibuat. Konfigurasi driver PDF belum lengkap.',
                ]);
        }

        $points = $qrSet->points
            ->sortBy(fn ($point) => array_search($point->point_type, self::PRINTABLE_QR_POINT_TYPES, true))
            ->map(function ($point) {
                $scanUrl = $this->buildScanUrl($point->token, $point->point_type);

                return [
                    'point_type' => $point->point_type,
                    'label' => $this->pointLabel($point->point_type),
                    'token' => $point->token,
                    'scan_url' => $scanUrl,
                    'image_url' => $this->qrImageDataUri($scanUrl),
                ];
            })
            ->values();

        try {
            return pdf()
                ->view('pdf.qr-set', [
                    'qrSet' => $qrSet,
                    'points' => $points,
                ])
                ->name('qr-set-'.$qrSet->code.'.pdf')
                ->download();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('qr-sets.index')
                ->with('toast', [
                    'type' => 'error',
                    'message' => 'PDF belum bisa dibuat. Konfigurasi driver PDF belum lengkap.',
                ]);
        }
    }

    private function generateSetCode(): string
    {
        return 'QR-'.now()->format('Ymd-His').'-'.Str::upper(Str::random(4));
    }

    /**
     * Gambar QR dibuat di server agar token absen tidak terkirim ke layanan luar.
     */
    private function qrImageDataUri(string $content): string
    {
        return (new QRCode(new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'eccLevel' => EccLevel::M,
            'scale' => 10,
        ])))->render($content);
    }

    private function buildScanUrl(string $token, string $pointType): string
    {
        $baseUrl = rtrim((string) (config('app.url') ?: url('/')), '/');

        if (str_starts_with($pointType, 'CLEANING_')) {
            return $baseUrl.'/absen-kebersihan/'.$token.'/'.$pointType;
        }

        return $baseUrl.'/absen/'.$token.'/'.$pointType;
    }

    private function pointLabel(string $pointType): string
    {
        return match ($pointType) {
            'CLEANING_CHECKIN' => 'Kebersihan - Checkin',
            'CLEANING_BREAK_IN' => 'Kebersihan - Istirahat IN',
            'CLEANING_BREAK_OUT' => 'Kebersihan - Istirahat OUT',
            'CLEANING_CHECKOUT' => 'Kebersihan - Checkout',
            default => QrSet::pointLabel($pointType),
        };
    }

    private function isPdfDriverReady(): bool
    {
        $driver = (string) config('laravel-pdf.driver', 'browsershot');

        return match ($driver) {
            'browsershot' => class_exists('Spatie\\Browsershot\\Browsershot'),
            'dompdf' => class_exists('Dompdf\\Dompdf'),
            'chrome' => class_exists('HeadlessChromium\\BrowserFactory'),
            default => true,
        };
    }
}
