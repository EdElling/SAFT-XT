{{-- Neue Rollen des Entwurfs (App gestalten, Schritt Rollen; B-051 P6b.1b, Nr. 71): je Rolle Tabellen × Aktionen,
     weitere Rechte, ausgeblendete Menüeinträge und Zeilenrechte als Satz. Mitglieder gibt es keine. --}}
@php($actions = \App\DynamicData\DataPermissions::ACTIONS)
<div class="items" data-design-items data-design-roles>
    @foreach ($roles as $role)
        <div class="item flex flex-col gap-2" data-design-item="{{ $role['name'] }}">
            <strong>{{ $role['name'] }}</strong>

            @if ($role['tables'] !== [])
                <table data-design-role-tables>
                    <thead>
                        <tr>
                            <td class="note">{{ __('app_design.roles.preview.tables') }}</td>
                            @foreach ($actions as $action)
                                <td class="note text-center">{{ __('roles.data_actions.'.$action) }}</td>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($role['tables'] as $table)
                            <tr data-design-role-table="{{ $table['label'] }}">
                                <td>{{ $table['label'] }}</td>
                                @foreach ($actions as $action)
                                    <td class="text-center" @if (in_array($action, $table['actions'], true)) data-design-role-action="{{ $action }}" @endif>{{ in_array($action, $table['actions'], true) ? '✓' : '' }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @foreach (['permissions', 'hidden', 'row_access'] as $part)
                @if ($role[$part] !== [])
                    <div data-design-role-part="{{ $part }}">
                        <p class="note">{{ __('app_design.roles.preview.'.$part) }}</p>
                        <ul style="list-style: disc; padding-inline-start: 1.5rem;">
                            @foreach ($role[$part] as $line)<li>{{ $line }}</li>@endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
        </div>
    @endforeach
    <p class="note" data-design-roles-members>{{ __('app_design.roles.preview.no_members') }}</p>
</div>
