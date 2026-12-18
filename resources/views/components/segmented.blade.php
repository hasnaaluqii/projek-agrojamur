@props([
    'name',
    'options' => [],
    'value' => null,
    'label' => null,
    'variant' => 'dark',
])

@php
    $terpilih = (string) old(
        $name,
        $value ?? array_key_first($options)
    );

    $uid = 'seg_'.preg_replace('/\W/', '_', $name)
        .'_'.substr(md5(uniqid('', true)), 0, 6);
@endphp

<div class="form-group">

    @if ($label)
        <span class="form-label" id="{{ $uid }}_label">
            {{ $label }}
        </span>
    @endif

    <div {{ $attributes->merge([
        'class' => 'segmented'.($variant === 'light' ? ' segmented--light' : '')
    ]) }}
         role="radiogroup"
         @if ($label) aria-labelledby="{{ $uid }}_label" @endif>

        @foreach ($options as $nilai => $opsi)

            @php
                $teks = is_array($opsi) ? $opsi['label'] : $opsi;
                $ekstra = is_array($opsi) ? ($opsi['attrs'] ?? []) : [];
                $idOpsi = $uid.'_'.$loop->index;
            @endphp

            <div class="segmented__item">

                <input
                    type="radio"
                    name="{{ $name }}"
                    id="{{ $idOpsi }}"
                    value="{{ $nilai }}"
                    @checked($terpilih === (string) $nilai)
                    @foreach ($ekstra as $k => $v)
                        {{ $k }}="{{ $v }}"
                    @endforeach
                >

                <label for="{{ $idOpsi }}">
                    <span>{{ $teks }}</span>
                </label>

            </div>

        @endforeach

    </div>

    @error($name)
        <p class="form-error">{{ $message }}</p>
    @enderror

</div>