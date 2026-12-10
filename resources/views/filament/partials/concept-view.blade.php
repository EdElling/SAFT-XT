{{-- Fachkonzept bildschirmfüllend (App gestalten, Knopf „Vergrössern“). Das Fenster hat die Höhe des Bildschirms und
     scrollt selbst nicht; der Text bekommt darum einen eigenen Scrollbereich. --}}
<div class="prose max-w-none dark:prose-invert" style="max-height: calc(100vh - 12rem); overflow-y: auto; padding-inline-end: .5rem;" data-design-concept-full>{!! $html !!}</div>
