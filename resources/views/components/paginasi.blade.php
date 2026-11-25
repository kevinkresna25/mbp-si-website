@props([
    'paginator',
    'label',
])

@if ($paginator->hasPages())
    <nav aria-label="{{ $label }}" class="flex flex-wrap items-center justify-between gap-3 pt-2">
        <p class="text-sm text-neutral-600 tabular-nums">
            Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
        </p>
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @if ($paginator->onFirstPage())
                    aria-disabled="true"
                @else
                    wire:click="previousPage"
                    wire:loading.class="cursor-wait opacity-60"
                    wire:target="previousPage,nextPage"
                @endif
                @class([
                    'inline-flex min-h-11 items-center rounded-lg border px-3.5 py-2 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900',
                    'cursor-default border-neutral-200 bg-neutral-50 font-medium text-neutral-600' => $paginator->onFirstPage(),
                    'cursor-pointer border-neutral-300 bg-white font-semibold text-neutral-900 hover:bg-neutral-100' => ! $paginator->onFirstPage(),
                ])
            >
                Sebelumnya
            </button>

            <button
                type="button"
                @if (! $paginator->hasMorePages())
                    aria-disabled="true"
                @else
                    wire:click="nextPage"
                    wire:loading.class="cursor-wait opacity-60"
                    wire:target="previousPage,nextPage"
                @endif
                @class([
                    'inline-flex min-h-11 items-center rounded-lg border px-3.5 py-2 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900',
                    'cursor-default border-neutral-200 bg-neutral-50 font-medium text-neutral-600' => ! $paginator->hasMorePages(),
                    'cursor-pointer border-neutral-300 bg-white font-semibold text-neutral-900 hover:bg-neutral-100' => $paginator->hasMorePages(),
                ])
            >
                Berikutnya
            </button>
        </div>
    </nav>
@endif
