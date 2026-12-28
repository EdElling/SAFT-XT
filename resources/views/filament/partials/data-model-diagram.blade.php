{{-- Mermaid-ER-Diagramm mit „Felder anzeigen“ (Datenmodell einer Menügruppe oder App, Vorschau beim Installieren).
     Erwartet: compact, expanded, script, storageKey, hasOutside, hasExternal, hasLinks. Hell-/Dunkel-Modus: Filament
     setzt die Klasse „dark“ am html-Element, der Observer zeichnet neu. Zoom je Ansicht (kompakt/Felder) im
     localStorage; Strg + Mausrad zoomt um den Mauszeiger, Ziehen verschiebt, Vollbild über die Fullscreen-API. --}}
<div
    wire:ignore
    class="saft-data-model"
    style="display: flex; flex-direction: column; gap: 1rem;"
    x-data="{
        fields: false,
        compact: @js($compact),
        expanded: @js($expanded),
        script: @js($script),
        key: @js($storageKey),
        counter: 0,
        error: null,
        observer: null,
        zoom: { compact: 1, fields: 1 },
        size: null,
        full: false,
        drag: null,
        get view() { return this.fields ? 'fields' : 'compact' },
        get scale() { return this.zoom[this.view] ?? 1 },
        get percent() { return Math.round(this.scale * 100) + ' %' },
        async init() {
            try { this.fields = window.localStorage.getItem(this.key) === '1' } catch (e) {}
            try { Object.assign(this.zoom, JSON.parse(window.localStorage.getItem(this.key + '.zoom') ?? '{}')) } catch (e) {}
            try {
                await this.load()
            } catch (e) {
                this.error = @js(__('data_model.load_failed'));
                return;
            }
            this.$watch('fields', (value) => {
                try { window.localStorage.setItem(this.key, value ? '1' : '0') } catch (e) {}
                this.draw()
            })
            this.observer = new MutationObserver(() => this.draw())
            this.observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })
            this.onFullscreen = () => { this.full = document.fullscreenElement === this.$root }
            document.addEventListener('fullscreenchange', this.onFullscreen)
            await this.draw()
        },
        destroy() {
            this.observer?.disconnect()
            document.removeEventListener('fullscreenchange', this.onFullscreen)
        },
        load() {
            if (window.mermaid) return Promise.resolve()
            window.saftMermaidLoading ??= new Promise((resolve, reject) => {
                const tag = document.createElement('script')
                tag.src = this.script
                tag.onload = resolve
                tag.onerror = () => { window.saftMermaidLoading = null; reject() }
                document.head.appendChild(tag)
            })
            return window.saftMermaidLoading
        },
        async draw() {
            const dark = document.documentElement.classList.contains('dark')
            {{-- Eine Farbe für alle Tabellen (Orange bleibt den angebundenen), mehr Abstand, damit kurze Linien sichtbar
                 gestrichelt sind; höhere Kästen nur in der kompakten Ansicht (entityPadding wirkt auf jede Feldzeile). --}}
            window.mermaid.initialize({ startOnLoad: false, securityLevel: 'strict', theme: dark ? 'dark' : 'default', themeVariables: { borderColorArray: [] }, er: { useMaxWidth: false, rankSpacing: 140, entityPadding: this.fields ? 15 : 28 } })
            try {
                const { svg } = await window.mermaid.render('saft-data-model-' + (++this.counter), this.fields ? this.expanded : this.compact)
                this.$refs.canvas.innerHTML = svg
                this.$refs.canvas.dataset.fields = this.fields ? '1' : '0'
                const box = this.$refs.canvas.querySelector('svg')?.viewBox?.baseVal
                this.size = box && box.width > 0 ? { width: box.width, height: box.height } : null
                this.apply()
                this.error = null
            } catch (e) {
                this.error = @js(__('data_model.render_failed')) + ' ' + String(e?.message ?? e);
            }
        },
        apply() {
            const svg = this.$refs.canvas.querySelector('svg')
            if (! svg || ! this.size) return
            svg.style.maxWidth = 'none'
            svg.setAttribute('width', String(Math.round(this.size.width * this.scale)))
            svg.setAttribute('height', String(Math.round(this.size.height * this.scale)))
        },
        setZoom(value, around = null) {
            const canvas = this.$refs.canvas
            const before = this.scale
            const next = Math.min(3, Math.max(0.25, Math.round(value * 100) / 100))
            if (next === before) return
            const x = around?.x ?? canvas.clientWidth / 2
            const y = around?.y ?? canvas.clientHeight / 2
            const left = (canvas.scrollLeft + x) * next / before - x
            const top = (canvas.scrollTop + y) * next / before - y
            this.zoom[this.view] = next
            try { window.localStorage.setItem(this.key + '.zoom', JSON.stringify(this.zoom)) } catch (e) {}
            this.apply()
            canvas.scrollLeft = left
            canvas.scrollTop = top
        },
        fit() {
            if (! this.size) return
            const canvas = this.$refs.canvas
            const width = canvas.clientWidth - 32
            const height = (this.full ? canvas.clientHeight : window.innerHeight * 0.75) - 32
            this.setZoom(Math.min(width / this.size.width, height / this.size.height, 3))
        },
        wheel(event) {
            if (! event.ctrlKey && ! event.metaKey) return
            event.preventDefault()
            const rect = this.$refs.canvas.getBoundingClientRect()
            this.setZoom(this.scale * (event.deltaY < 0 ? 1.1 : 1 / 1.1), { x: event.clientX - rect.left, y: event.clientY - rect.top })
        },
        grab(event) {
            if (event.button !== 0) return
            const canvas = this.$refs.canvas
            this.drag = { x: event.clientX, y: event.clientY, left: canvas.scrollLeft, top: canvas.scrollTop }
            canvas.setPointerCapture(event.pointerId)
        },
        move(event) {
            if (! this.drag) return
            this.$refs.canvas.scrollLeft = this.drag.left - (event.clientX - this.drag.x)
            this.$refs.canvas.scrollTop = this.drag.top - (event.clientY - this.drag.y)
        },
        async toggleFullscreen() {
            try {
                if (document.fullscreenElement) {
                    await document.exitFullscreen()
                } else {
                    await this.$root.requestFullscreen()
                }
            } catch (e) {}
        },
    }"
>
    {{-- Verbindungslinien und Krähenfüsse dünner als die Tabellenrahmen (mermaid 13 hat dafür nur eine gemeinsame Stärke). --}}
    <style>
        .saft-data-model .relationshipLine path { stroke-width: 1.25px; }
        .saft-data-model:fullscreen { background: #fff; padding: 1.5rem; }
        .dark .saft-data-model:fullscreen { background: var(--gray-950); }
        .saft-data-model:fullscreen [data-data-model-canvas] { flex: 1; max-height: none !important; }
        .saft-data-model [data-data-model-canvas] { cursor: grab; }
        .saft-data-model [data-data-model-canvas].dragging { cursor: grabbing; user-select: none; }
    </style>

    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem 1rem;">
        <label style="display: inline-flex; align-items: center; gap: .5rem; font-size: .875rem;">
            <x-filament::input.checkbox x-model="fields" data-data-model-toggle />
            {{ __('data_model.show_fields') }}
        </label>

        <div style="display: inline-flex; align-items: center; gap: .125rem;" data-data-model-zoom>
            <x-filament::icon-button
                icon="heroicon-m-magnifying-glass-minus"
                color="gray"
                :label="__('data_model.zoom.out')"
                :tooltip="__('data_model.zoom.out')"
                x-on:click="setZoom(scale / 1.25)"
                data-data-model-zoom-out
            />
            <button
                type="button"
                x-on:click="setZoom(1)"
                x-text="percent"
                title="{{ __('data_model.zoom.reset') }}"
                aria-label="{{ __('data_model.zoom.reset') }}"
                style="min-width: 3.5rem; font-size: .8125rem; font-variant-numeric: tabular-nums; color: var(--gray-600);"
                class="dark:text-gray-300"
                data-data-model-zoom-reset
            >100 %</button>
            <x-filament::icon-button
                icon="heroicon-m-magnifying-glass-plus"
                color="gray"
                :label="__('data_model.zoom.in')"
                :tooltip="__('data_model.zoom.in')"
                x-on:click="setZoom(scale * 1.25)"
                data-data-model-zoom-in
            />
            <x-filament::icon-button
                icon="heroicon-m-viewfinder-circle"
                color="gray"
                :label="__('data_model.zoom.fit')"
                :tooltip="__('data_model.zoom.fit')"
                x-on:click="fit()"
                data-data-model-zoom-fit
            />
            <span x-show="! full">
                <x-filament::icon-button
                    icon="heroicon-m-arrows-pointing-out"
                    color="gray"
                    :label="__('data_model.zoom.fullscreen')"
                    :tooltip="__('data_model.zoom.fullscreen')"
                    x-on:click="toggleFullscreen()"
                    data-data-model-fullscreen
                />
            </span>
            <span x-show="full" x-cloak>
                <x-filament::icon-button
                    icon="heroicon-m-x-mark"
                    color="gray"
                    :label="__('data_model.zoom.fullscreen_exit')"
                    :tooltip="__('data_model.zoom.fullscreen_exit')"
                    x-on:click="toggleFullscreen()"
                    data-data-model-fullscreen-exit
                />
            </span>
        </div>
    </div>

    <template x-if="error">
        <x-filament::callout color="danger" icon="heroicon-o-exclamation-triangle">
            <x-slot name="description"><span x-text="error"></span></x-slot>
        </x-filament::callout>
    </template>

    <div
        x-ref="canvas"
        data-data-model-canvas
        x-on:wheel="wheel($event)"
        x-on:pointerdown="grab($event)"
        x-on:pointermove="move($event)"
        x-on:pointerup="drag = null"
        x-on:pointercancel="drag = null"
        x-bind:class="{ 'dragging': drag !== null }"
        style="overflow: auto; max-height: 75vh; padding: 1rem; border: 1px solid var(--gray-200); border-radius: .75rem;"
        class="dark:border-white/10"
    ></div>

    <ul style="font-size: .8125rem; color: var(--gray-500); display: flex; flex-wrap: wrap; gap: .25rem 1.5rem; list-style: none; padding: 0; margin: 0;">
        <li>{{ __('data_model.legend.solid') }}</li>
        <li>{{ __('data_model.legend.dashed') }}</li>
        @if ($hasLinks ?? false)
            <li>{{ __('data_model.legend.link') }}</li>
        @endif
        <li>{{ __('data_model.legend.cardinality') }}</li>
        @if ($hasOutside)
            <li>{{ __('data_model.legend.outside') }}</li>
        @endif
        @if ($hasExternal)
            <li>{{ __('data_model.legend.external') }}</li>
        @endif
        <li x-show="fields">{{ __('data_model.legend.fields') }}</li>
        <li>{{ __('data_model.zoom.hint') }}</li>
    </ul>
</div>
