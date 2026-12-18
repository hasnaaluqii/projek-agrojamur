@props([
    'name',
    'label',
    'value' => 0,
    'min' => 0,
    'max' => null,
    'step' => 1,
    'unit' => null,
    'hint' => null,
    'quick' => [],
    'quickSuffix' => '',
    'preset' => [],
    'presetSuffix' => '',
    'inputmode' => 'numeric',
    'id' => null,
])

@php
    $id = $id ?? $name;
    $nilai = old($name, $value);
    $adaError = $errors->has($name);
@endphp

<div {{ $attributes->merge([
    'class' => 'stepper'.($adaError ? ' has-error' : '')
]) }} data-stepper>

    <div class="stepper__main">

        <div class="stepper__text">

            <div class="stepper__title">
                <label class="stepper__label" for="{{ $id }}">
                    {{ $label }}
                </label>

                {{ $badge ?? '' }}
            </div>

            @if ($hint)
                <p class="stepper__hint">{{ $hint }}</p>
            @endif

        </div>

        <div class="stepper__control">

            <button type="button"
                    class="stepper__btn stepper__btn--minus"
                    data-step="-1"
                    aria-label="Kurangi {{ $label }}">
                <i data-lucide="minus"></i>
            </button>

            <input
                type="number"
                id="{{ $id }}"
                name="{{ $name }}"
                value="{{ $nilai }}"
                min="{{ $min }}"
                @if ($max !== null) max="{{ $max }}" @endif
                step="{{ $step }}"
                inputmode="{{ $inputmode }}"
                class="stepper__input{{ $adaError ? ' is-invalid' : '' }}"
                data-stepper-input
                @if ($adaError)
                    aria-invalid="true"
                    aria-describedby="{{ $id }}-error"
                @endif
            >

            @if ($unit)
                <span class="stepper__unit">{{ $unit }}</span>
            @endif

            <button type="button"
                    class="stepper__btn stepper__btn--plus"
                    data-step="1"
                    aria-label="Tambah {{ $label }}">
                <i data-lucide="plus"></i>
            </button>

        </div>
    </div>

    @if (count($preset))
        <div class="quick-chips">
            <span class="quick-chips__label">Pilih:</span>

            @foreach ($preset as $p)
                <button type="button"
                        class="quick-chip{{ (float) $nilai == (float) $p ? ' is-active' : '' }}"
                        data-quick-set="{{ $p }}">
                    {{ angka($p, 1) }}{{ $presetSuffix }}
                </button>
            @endforeach
        </div>
    @endif

    @if (count($quick))
        <div class="quick-chips">
            <span class="quick-chips__label">Cepat:</span>

            @foreach ($quick as $q)
                <button type="button"
                        class="quick-chip"
                        data-quick-add="{{ $q }}">
                    +{{ angka($q, 1) }}{{ $quickSuffix }}
                </button>
            @endforeach
        </div>
    @endif

    @error($name)
        <p class="form-error" id="{{ $id }}-error">
            <i data-lucide="circle-alert"></i>
            {{ $message }}
        </p>
    @enderror

</div>