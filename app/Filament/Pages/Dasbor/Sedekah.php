<?php

namespace App\Filament\Pages\Dasbor;

use App\Exceptions\QrisException;
use App\Models\Dana;
use App\Models\SedekahQris;
use App\Models\User;
use App\Providers\Filament\PengurusPanelProvider;
use App\Support\Qris\SedekahQrisLayanan;
use App\Support\Rupiah;
use BackedEnum;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Filament\Pages\Page;
use Filament\Support\Facades\FilamentView;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * @property-read bool $qrisSiap
 * @property-read Collection<int, Dana> $daftarDanaQris
 * @property-read bool $bisaSimulasi
 * @property-read string $qrSvg
 * @property-read string $sisaWaktuAwal
 */
class Sedekah extends Page
{
    protected static ?string $slug = 'donate';

    protected static ?string $title = 'Sedekah';

    protected static ?string $navigationLabel = 'Sedekah';

    protected static string|UnitEnum|null $navigationGroup = PengurusPanelProvider::GRUP_MILIK_SAYA;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-qr-code';

    protected string $view = 'filament.pages.dasbor.sedekah';

    #[Url]
    public ?string $ref = null;

    #[Locked]
    public ?SedekahQris $sedekah = null;

    public string $dana_id = '';

    public string $nominal = '';

    public bool $sembunyikan_nama = false;

    public string $pesanGalat = '';

    public function mount(): void
    {
        if (! filled($this->ref)) {
            return;
        }

        $sedekah = SedekahQris::query()
            ->with('dana')
            ->where('referensi', $this->ref)
            ->first();

        abort_if($sedekah === null, 404);
        abort_unless($sedekah->user_id === Auth::id(), 403);

        $this->sedekah = $sedekah;
    }

    public function hydrate(): void
    {
        if ($this->sedekah !== null) {
            abort_unless($this->sedekah->user_id === Auth::id(), 403);
            $this->sedekah->loadMissing('dana');
        }
    }

    public function getTitle(): string|Htmlable
    {
        return $this->sedekah !== null ? 'Bayar Sedekah' : 'Sedekah';
    }

    public function getSubheading(): ?string
    {
        if ($this->sedekah === null) {
            return null;
        }

        return 'Untuk '.$this->sedekah->dana->nama;
    }

    #[Computed]
    public function qrisSiap(): bool
    {
        return app(SedekahQrisLayanan::class)->siap();
    }

    /**
     * @return Collection<int, Dana>
     */
    #[Computed]
    public function daftarDanaQris(): Collection
    {
        return Dana::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->orderBy('id')
            ->get()
            ->reject(fn (Dana $dana): bool => $dana->isZakat())
            ->values();
    }

    #[Computed]
    public function bisaSimulasi(): bool
    {
        return SedekahQrisLayanan::simulasiDiizinkan();
    }

    #[Computed]
    public function qrSvg(): string
    {
        if ($this->sedekah === null) {
            return '';
        }

        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'drawLightModules' => false,
            'connectPaths' => true,
            'cssClass' => '',
        ]);

        $svg = (new QRCode($options))->render($this->sedekah->qr_content);
        $label = e('QR sedekah '.Rupiah::format($this->sedekah->nominal));

        return preg_replace('/^<svg\b/', "<svg role=\"img\" aria-label=\"{$label}\"", $svg, 1) ?? $svg;
    }

    #[Computed]
    public function sisaWaktuAwal(): string
    {
        $kedaluwarsa = $this->sedekah?->kedaluwarsa_at;
        if ($kedaluwarsa === null) {
            return '00:00';
        }

        $detik = max(0, $kedaluwarsa->getTimestamp() - now('Asia/Jakarta')->getTimestamp());
        $menit = intdiv($detik, 60);
        $sisaDetik = $detik % 60;

        return sprintf('%02d:%02d', $menit, $sisaDetik);
    }

    public function buatQris(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403);
        }

        $this->resetValidation();

        $nominalTerbaca = null;
        $nominalKosong = preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', $this->nominal) === '';

        if (! $nominalKosong) {
            $nominalTerbaca = Rupiah::parse($this->nominal);
        }

        $validated = Validator::make([
            'dana_id' => $this->dana_id,
            'nominal' => $nominalKosong ? null : ($nominalTerbaca ?? 'invalid'),
        ], [
            'dana_id' => ['required', 'integer'],
            'nominal' => ['required', 'integer'],
        ], [
            'dana_id.required' => 'Tujuan wajib dipilih.',
            'dana_id.integer' => 'Tujuan tidak valid.',
            'nominal.required' => 'Nominal wajib diisi.',
            'nominal.integer' => 'Nominal tidak terbaca. Tulis angka bulat, mis. 50000 atau 50.000.',
        ])->validate();

        try {
            $sedekah = app(SedekahQrisLayanan::class)->buat(
                $user,
                (int) $validated['dana_id'],
                (int) $validated['nominal'],
                $this->sembunyikan_nama,
            );
        } catch (QrisException $e) {
            $this->addError($this->kolomUntukGalatQris($e->getMessage()), $e->getMessage());

            return;
        }

        $url = self::getUrl(['ref' => $sedekah->referensi]);
        $this->redirect($url, navigate: FilamentView::hasSpaMode($url));
    }

    public function batalkan(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403);
        }

        if ($this->sedekah === null) {
            abort(404);
        }

        $this->pesanGalat = '';

        try {
            app(SedekahQrisLayanan::class)->batalkan($this->sedekah, $user);
        } catch (QrisException $e) {
            $this->pesanGalat = $e->getMessage();
        }

        $this->sedekah->refresh();
        $this->sedekah->loadMissing('dana');
    }

    public function simulasikan(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403);
        }

        if ($this->sedekah === null) {
            abort(404);
        }

        $this->pesanGalat = '';

        try {
            app(SedekahQrisLayanan::class)->simulasikan($this->sedekah, $user);
        } catch (QrisException $e) {
            $this->pesanGalat = $e->getMessage();
        }

        $this->sedekah->refresh();
        $this->sedekah->loadMissing('dana');
    }

    private function kolomUntukGalatQris(string $pesan): string
    {
        return match (true) {
            str_starts_with($pesan, 'Nominal') => 'nominal',
            str_starts_with($pesan, 'Tujuan') => 'dana_id',
            default => 'form',
        };
    }
}
