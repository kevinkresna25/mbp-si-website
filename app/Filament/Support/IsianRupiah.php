<?php

namespace App\Filament\Support;

use App\Support\Rupiah;
use App\Support\Terbilang;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\StateCasts\Contracts\StateCast;
use Filament\Schemas\Components\StateCasts\NumberStateCast;
use Filament\Schemas\Components\StateCasts\StripCharactersStateCast;
use Filament\Support\RawJs;
use Illuminate\Support\HtmlString;

class IsianRupiah
{
    /**
     * Membuat TextInput nominal rupiah dengan mask ribuan, parsing satu pintu, dan keterangan terbilang.
     */
    public static function make(string $name, ?string $catatan = null): TextInput
    {
        $input = (new class($name) extends TextInput
        {
            /**
             * @return array<StateCast>
             */
            public function getDefaultStateCasts(): array
            {
                // Ganti NumberStateCast agar format m-banking (mis. "Rp50.000,00") diparsing lewat Rupiah::parse, bukan intval() menjadi 0.
                $casts = array_values(array_filter(
                    parent::getDefaultStateCasts(),
                    static fn (StateCast $cast): bool => ! ($cast instanceof NumberStateCast || $cast instanceof StripCharactersStateCast),
                ));

                $casts[] = new class implements StateCast
                {
                    public function get(mixed $state): mixed
                    {
                        return IsianRupiah::parseState($state);
                    }

                    public function set(mixed $state): mixed
                    {
                        return IsianRupiah::parseState($state);
                    }
                };

                return $casts;
            }
        })->configure();

        return $input
            ->prefix('Rp')
            ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
            ->stripCharacters('.')
            ->numeric()
            ->live(debounce: 500)
            ->mutateStateForValidationUsing(static fn (mixed $rawState): mixed => self::parseState($rawState))
            ->helperText(static function (mixed $state) use ($catatan): string|HtmlString|null {
                $terbilang = is_int($state) && $state > 0
                    ? Terbilang::rupiah($state)
                    : null;

                if ($terbilang !== null && filled($catatan)) {
                    return new HtmlString(e($terbilang).'<br>'.e($catatan));
                }

                return $terbilang ?? $catatan;
            });
    }

    /**
     * Mengubah string rupiah menjadi integer melalui Rupiah::parse, mempertahankan nilai mentah bila tidak terbaca agar validasi menolak.
     */
    public static function parseState(mixed $state): mixed
    {
        if ($state === null || is_int($state)) {
            return $state;
        }

        if (! is_string($state)) {
            return $state;
        }

        $bersih = preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', $state);
        if ($bersih === null || $bersih === '') {
            return null;
        }

        return Rupiah::parse($bersih) ?? $state;
    }
}
