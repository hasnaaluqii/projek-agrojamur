@props([
    'icon' => 'inbox',
    'title' => 'Belum ada catatan pada periode ini.',
    'image' => 'foto-baglog.webp',
    'imageAlt' => 'Ilustrasi kebun jamur',
])

<div {{ $attributes->merge(['class' => 'empty-state']) }}>

    @if ($image)

        <x-foto
            :file="$image"
            :alt="$imageAlt"
            class="empty-state__foto"
            :opsional="true"
        />

    @endif

    <p class="empty-state__title">
        {{ $title }}
    </p>

    @if (trim($slot) !== '')

        <p class="empty-state__text">
            {{ $slot }}
        </p>

    @endif

</div>