{{-- Gemeinsame Darstellung der Chats von Hilfe und Assistent (B-211 Punkt 4). --}}
<style>
    .saft-help { display: grid; grid-template-columns: minmax(11rem, 15rem) minmax(0, 1fr); gap: 1.25rem; align-items: start; }
    .saft-help-compact { grid-template-columns: minmax(0, 1fr); }
    @media (max-width: 1024px) { .saft-help { grid-template-columns: minmax(0, 1fr); } }
    .saft-help-list { font-size: .85rem; display: flex; flex-direction: column; gap: .15rem; }
    .saft-help-list .item { display: flex; align-items: center; gap: .25rem; border-radius: .4rem; }
    .saft-help-list .item button.open { flex: 1; text-align: start; padding: .3rem .45rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .saft-help-list .item:hover, .saft-help-list .item.active { background: var(--gray-100); }
    .dark .saft-help-list .item:hover, .dark .saft-help-list .item.active { background: var(--gray-800); }
    .saft-help-list small { color: var(--gray-500); padding-inline-start: .45rem; }
    .saft-help-chat { display: flex; flex-direction: column; gap: .9rem; min-width: 0; }
    .saft-help-msg { line-height: 1.55; overflow-wrap: anywhere; }
    .saft-help-msg.user { align-self: flex-end; max-width: 85%; background: color-mix(in oklab, var(--primary-500) 12%, transparent); padding: .5rem .8rem; border-radius: .75rem; white-space: pre-wrap; }
    .saft-help-msg.assistant p, .saft-help-msg.assistant ul, .saft-help-msg.assistant ol { margin: 0 0 .6rem; }
    .saft-help-msg.assistant ul { list-style: disc; padding-inline-start: 1.3rem; }
    .saft-help-msg.assistant ol { list-style: decimal; padding-inline-start: 1.3rem; }
    .saft-help-msg.assistant a { color: var(--primary-600); text-decoration: underline; }
    .dark .saft-help-msg.assistant a { color: var(--primary-400); }
    .saft-help-msg.assistant code { font-size: .85em; background: var(--gray-100); padding: .05rem .3rem; border-radius: .25rem; }
    .dark .saft-help-msg.assistant code { background: var(--gray-800); }
    .saft-help-input textarea { width: 100%; min-height: 4.5rem; border: 1px solid var(--gray-300); border-radius: .5rem; padding: .5rem .7rem; background: transparent; resize: vertical; }
    .dark .saft-help-input textarea { border-color: var(--gray-600); }
    .saft-help-note { font-size: .8rem; color: var(--gray-500); }
    .saft-help-card { border: 1px solid var(--gray-200); border-radius: .6rem; padding: .55rem .8rem; margin: 0 0 .6rem; display: flex; flex-direction: column; gap: .15rem; }
    .dark .saft-help-card { border-color: var(--gray-700); }
    .saft-help-card-title { font-size: .8rem; color: var(--gray-500); }
    .saft-help-card-number { font-size: 1.35rem; font-weight: 600; font-variant-numeric: tabular-nums; }
    .saft-help-card-figures { font-size: .85rem; font-variant-numeric: tabular-nums; border-collapse: collapse; }
    .saft-help-card-figures td:last-child { text-align: end; padding-inline-start: 1rem; font-weight: 600; }
    .saft-help-steps { font-size: .8rem; color: var(--gray-500); display: flex; flex-wrap: wrap; gap: .25rem .75rem; margin-bottom: .35rem; }
    .saft-help-steps span::before { content: '✓ '; }
    .saft-help-msg.error { color: var(--danger-600); }
    .saft-help-options { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .5rem; }
</style>
