{{-- Cards on small screens (see app.css; give each td a data-label), a table from md up. --}}
<div class="overflow-x-auto">
    <table {{ $attributes->class('table table-cards md:table-zebra md:whitespace-nowrap') }}>{{ $slot }}</table>
</div>
