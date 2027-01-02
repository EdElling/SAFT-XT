{{-- Fixierte Spalten (B-257, PinsTableColumns): misst die Kopfzellen und setzt am Scrollbereich die Anzahl der stehenden
     Zellen (data-saft-pins, mit Häkchen-Spalte) und ihre Abstände als CSS-Variablen; die Darstellung steht in
     PanelAppearance. Neu gemessen wird bei geänderten Breiten (ResizeObserver) und nach jeder Livewire-Aktualisierung,
     die die gesetzten Attribute wieder entfernt. --}}
<script data-navigate-once>
    window.saftPinnedColumns ??= (() => {
        const MOBILE = 768; // darunter höchstens eine Spalte
        const SHARE = 0.6; // höchstens dieser Anteil der sichtbaren Breite
        const observed = new WeakSet();
        const observer = new ResizeObserver((entries) => {
            new Set(entries.map((entry) => entry.target.closest('.fi-ta'))).forEach((table) => table && measure(table));
        });
        const observe = (element) => {
            if (!observed.has(element)) {
                observed.add(element);
                observer.observe(element);
            }
        };

        const edge = (area) => area.classList.toggle('saft-scrolled', area.hasAttribute('data-saft-pins') && Math.abs(area.scrollLeft) > 0);

        const clear = (area) => {
            area.removeAttribute('data-saft-pins');
            ['--saft-pin-2', '--saft-pin-3', '--saft-pin-4', '--saft-pin-width'].forEach((name) => area.style.removeProperty(name));
            edge(area);
        };

        const measure = (table) => {
            const area = table.querySelector('.fi-ta-content-ctn');
            if (!area) return;
            const wanted = Math.min(Number(table.dataset.saftPinned ?? 0), window.innerWidth < MOBILE ? 1 : 3);
            const cells = [...(area.querySelector('.fi-ta-table > thead > tr:last-child')?.children ?? [])];
            if (!wanted || !cells.length) return clear(area);

            const lead = cells[0].classList.contains('fi-ta-selection-cell') ? 1 : 0;
            const columns = cells.filter((cell) => cell.classList.contains('fi-ta-header-cell')).length;
            const offsets = [0];
            let count = 0;

            observe(area);
            cells.slice(0, lead + Math.min(wanted, columns)).forEach((cell, index) => {
                observe(cell);
                offsets.push(offsets[index] + cell.getBoundingClientRect().width);
                if (count === index && offsets[index + 1] <= area.clientWidth * SHARE) count = index + 1;
            });

            if (count <= lead) return clear(area);

            area.setAttribute('data-saft-pins', count);
            [2, 3, 4].forEach((number) => number <= count
                ? area.style.setProperty(`--saft-pin-${number}`, `${offsets[number - 1]}px`)
                : area.style.removeProperty(`--saft-pin-${number}`));
            area.style.setProperty('--saft-pin-width', `${offsets[count]}px`);
            edge(area);
        };

        const refresh = () => document.querySelectorAll('.fi-ta').forEach(measure);

        document.addEventListener('scroll', (event) => {
            if (event.target instanceof Element && event.target.classList.contains('fi-ta-content-ctn')) edge(event.target);
        }, true);
        // Tastatur: Der Browser lässt eine halb verdeckte Zelle stehen, auch mit scroll-padding. Nur bei sichtbarem Fokus,
        // damit sich beim Klicken nichts verschiebt.
        document.addEventListener('focusin', (event) => {
            const area = event.target.closest?.('.fi-ta-content-ctn[data-saft-pins]');
            const cell = event.target.closest?.('th, td');
            if (!area || !cell || cell.cellIndex < Number(area.dataset.saftPins) || !event.target.matches(':focus-visible')) return;
            const hidden = area.getBoundingClientRect().left + parseFloat(area.style.getPropertyValue('--saft-pin-width')) - cell.getBoundingClientRect().left;
            if (hidden > 0) area.scrollLeft -= hidden;
        });
        document.addEventListener('livewire:navigated', refresh);
        const hook = () => window.Livewire.hook('morphed', refresh);
        window.Livewire ? hook() : document.addEventListener('livewire:init', hook);
        refresh();

        return { refresh };
    })();
</script>
