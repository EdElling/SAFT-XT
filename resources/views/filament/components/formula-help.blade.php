{{--
    Hilfetext zu den Formeln: zugeklappt, damit er im Formular keinen Platz wegnimmt. Aufgeklappt je Satz eine Zeile
    mit kleinem Abstand; reicht der Platz nicht, scrollt der Text. Abkürzungen wie „z. B.“ beenden keinen Satz.
--}}
@php
    $sentences = [];

    foreach (preg_split('/(?<=[.!?])(?<!\b\p{L}\.)\s+(?=\p{Lu})/u', trim((string) $text)) ?: [] as $part) {
        if ($sentences !== [] && preg_match('/(z\. B\.|e\.g\.|i\.e\.|p\. ex\.|ad es\.|bzw\.|d\. h\.|etc\.)$/u', end($sentences)) === 1) {
            $sentences[array_key_last($sentences)] .= ' '.$part;

            continue;
        }

        $sentences[] = $part;
    }
@endphp
<details data-formula-help style="font-size: .875rem">
    <summary style="cursor: pointer; font-weight: 500; color: var(--primary-600)" class="dark:!text-primary-400">{{ $summary }}</summary>
    <div style="margin-top: .4rem; max-height: 40vh; overflow-y: auto; padding-right: .25rem; color: var(--gray-600)" class="dark:!text-gray-400">
        @foreach ($sentences as $sentence)
            <p style="margin-bottom: .5em">{{ $sentence }}</p>
        @endforeach
    </div>
</details>
