{{-- Tampilan pagination bergaya aplikasi --}}

@if ($paginator->hasPages())

    <nav class="pagination"
         role="navigation"
         aria-label="Navigasi halaman">

        @if (method_exists($paginator, 'total'))

            <p class="pagination__info">
                Menampilkan
                {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}
                dari {{ $paginator->total() }} data
            </p>

        @endif

        <div class="pagination__links">

            {{-- Tombol sebelumnya --}}

            @if ($paginator->onFirstPage())

                <span class="pagination__link is-disabled"
                      aria-disabled="true">
                    ‹
                </span>

            @else

                <a class="pagination__link"
                   href="{{ $paginator->previousPageUrl() }}"
                   rel="prev"
                   aria-label="Sebelumnya">
                    ‹
                </a>

            @endif

            {{-- Nomor halaman --}}

            @isset($elements)

                @foreach ($elements as $element)

                    @if (is_string($element))

                        <span class="pagination__link is-disabled">
                            {{ $element }}
                        </span>

                    @endif

                    @if (is_array($element))

                        @foreach ($element as $page => $url)

                            @if ($page == $paginator->currentPage())

                                <span class="pagination__link is-active"
                                      aria-current="page">
                                    {{ $page }}
                                </span>

                            @else

                                <a class="pagination__link"
                                   href="{{ $url }}">
                                    {{ $page }}
                                </a>

                            @endif

                        @endforeach

                    @endif

                @endforeach

            @endisset

            {{-- Tombol berikutnya --}}

            @if ($paginator->hasMorePages())

                <a class="pagination__link"
                   href="{{ $paginator->nextPageUrl() }}"
                   rel="next"
                   aria-label="Berikutnya">
                    ›
                </a>

            @else

                <span class="pagination__link is-disabled"
                      aria-disabled="true">
                    ›
                </span>

            @endif

        </div>

    </nav>

@endif