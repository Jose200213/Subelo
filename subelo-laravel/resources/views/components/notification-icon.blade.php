@props(['data'])

{{-- Icono de una notificación según su tipo, dentro de una ficha de color suave --}}
@php
    [$icon, $tone] = match ($data['kind'] ?? null) {
        'report' => ['fa-flag', 'bg-danger-soft text-danger-text'],
        'report-resolved' => ['fa-circle-check', 'bg-brand-soft text-brand-text'],
        'sanction' => ['fa-gavel', 'bg-warn-soft text-warn-text'],
        'sanction-lifted' => ['fa-unlock', 'bg-brand-soft text-brand-text'],
        'content-removed' => ['fa-trash-can', 'bg-danger-soft text-danger-text'],
        'appeal' => ['fa-scale-balanced', 'bg-warn-soft text-warn-text'],
        'mention' => ['fa-at', 'bg-brand-soft text-brand-text'],
        'reply' => ['fa-reply', 'bg-sunken text-ink'],
        'verified' => ['fa-circle-check', 'bg-brand-soft text-brand-text'],
        'signup' => ['fa-user-plus', 'bg-brand-soft text-brand-text'],
        'team-complete' => ['fa-people-group', 'bg-brand-soft text-brand-text'],
        'level-up' => [$data['level_icon'] ?? 'fa-arrow-up', 'bg-brand-soft text-brand-text'],
        'season-trophy' => ['fa-trophy', 'trophy-tile trophy-'.($data['trophy'] ?? 'oro')],
        'appeal-resolved' => ['fa-scale-balanced', ($data['accepted'] ?? false) ? 'bg-brand-soft text-brand-text' : 'bg-sunken text-ink'],
        default => isset($data['vote_id'])
            ? ['fa-caret-up', 'bg-mint text-mint-ink']
            : ['fa-comment', 'bg-sunken text-ink'],
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-grid place-items-center size-9 rounded-tile shrink-0 {$tone}"]) }} aria-hidden="true">
    <i class="fa-solid {{ $icon }}"></i>
</span>
