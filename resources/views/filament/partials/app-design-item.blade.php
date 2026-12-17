{{-- Ein Eintrag eines Schritts in „App gestalten“; Vorlagen mit Notiz des Vorlagen-Assistenten und Quelltext (B-245), Muster, Regeln, Läufe und Prozesse mit ihren Schritten in Sätzen (P6b.3a/b). --}}
<div class="item" data-design-item="{{ $item['title'] }}">
    @if (filled($item['url'] ?? null))
        <a href="{{ $item['url'] }}" class="font-semibold text-primary-600 hover:underline dark:text-primary-400" data-design-item-link>{{ $item['title'] }}</a>
    @else
        <strong>{{ $item['title'] }}</strong>
    @endif
    @if (filled($item['description']))<p class="note">{{ $item['description'] }}</p>@endif
    @if (filled($item['summary']))<p class="note" data-design-item-summary>{{ $item['summary'] }}</p>@endif
    @if (filled($item['note'] ?? null))<p class="note" data-design-item-note><em>{{ $item['note'] }}</em></p>@endif
    @if (($item['steps'] ?? []) !== [])
        <details data-design-item-steps>
            <summary class="note" style="cursor: pointer">{{ $item['steps_label'] ?? __('app_design.automation.item.steps') }}</summary>
            <ul class="note" style="list-style: disc; padding-inline-start: 1.25rem;">
                @foreach ($item['steps'] as $line)
                    <li style="margin-inline-start: {{ $line['depth'] * 1.25 }}rem">{{ $line['text'] }}</li>
                @endforeach
            </ul>
        </details>
    @endif
    @if (filled($item['source'] ?? null))
        <details data-design-item-source>
            <summary class="note" style="cursor: pointer">{{ __('app_design.templates.item.source') }}</summary>
            <pre class="source">{{ $item['source'] }}</pre>
        </details>
    @endif
</div>
