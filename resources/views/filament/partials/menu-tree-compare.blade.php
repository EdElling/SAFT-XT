{{-- Menübaum der App vorher → nachher (App gestalten, Schritt Menüs; B-051 P6b.1b, Nr. 71): eingerückt in Menüreihenfolge,
     nachher mit Markierungen (neu, verschoben, umbenannt, neu einsortiert, Symbol). --}}
<div class="menu-trees" data-design-menu-tree>
    @foreach (array_filter(['before' => $menuTree['before'], 'after' => $menuTree['after']], static fn ($rows) => $rows !== null) as $side => $rows)
        <div data-design-menu-tree-side="{{ $side }}">
            <p class="font-semibold">{{ __('app_design.menus.tree.'.$side) }}</p>
            <ul class="tree">
                @foreach ($rows as $row)
                    <li style="padding-inline-start: {{ $row['depth'] * 1.1 }}rem" @class(['group' => in_array($row['kind'], ['group', 'system'], true), 'changed' => $row['marks'] !== []]) data-menu-row="{{ $row['label'] }}">
                        <span>{{ $row['label'] }}</span>
                        @foreach ($row['marks'] as $mark)
                            <span class="mark" data-menu-mark="{{ $mark }}">{{ __('app_design.menus.marks.'.$mark) }}</span>
                        @endforeach
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>
