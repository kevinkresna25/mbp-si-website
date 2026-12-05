@props([
    'paginator',
    'label',
])

@if ($paginator->hasPages())
    <nav aria-label="{{ $label }}" class="mt-2 grid grid-cols-2 items-center gap-2 border-t border-current/20 pt-3 min-[720px]:grid-cols-[1fr_auto_1fr]">
        <p class="col-span-2 text-center text-[0.95rem] tabular-nums max-[360px]:text-[0.85rem] min-[720px]:col-span-1 min-[720px]:col-start-2 min-[720px]:row-start-1">
            Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
        </p>

        @if (! $paginator->onFirstPage())
            <button
                type="button"
                wire:click="previousPage"
                wire:loading.class="cursor-wait opacity-60"
                wire:target="previousPage,nextPage"
                class="col-start-1 justify-self-start min-[720px]:row-start-1 inline-flex min-h-[48px] cursor-pointer items-center gap-1 whitespace-nowrap rounded-full border-[1.5px] border-current/55 px-3.5 text-[0.95rem] font-bold max-[360px]:px-2.5 max-[360px]:text-[0.88rem] hover:bg-current/8 focus-visible:outline-3 focus-visible:outline-offset-3"
            >
                <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <path d="M15 6l-6 6 6 6" />
                </svg>
                Sebelumnya
            </button>
        @endif

        @if ($paginator->hasMorePages())
            <button
                type="button"
                wire:click="nextPage"
                wire:loading.class="cursor-wait opacity-60"
                wire:target="previousPage,nextPage"
                class="col-start-2 justify-self-end min-[720px]:col-start-3 min-[720px]:row-start-1 inline-flex min-h-[48px] cursor-pointer items-center gap-1 whitespace-nowrap rounded-full border-[1.5px] border-current/55 px-3.5 text-[0.95rem] font-bold max-[360px]:px-2.5 max-[360px]:text-[0.88rem] hover:bg-current/8 focus-visible:outline-3 focus-visible:outline-offset-3"
            >
                Berikutnya
                <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <path d="M9 6l6 6-6 6" />
                </svg>
            </button>
        @endif
    </nav>
@endif
