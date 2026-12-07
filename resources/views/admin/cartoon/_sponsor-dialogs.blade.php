{{-- The add and edit sponsor dialogs. A dialog whose form came back with errors opens on load. --}}
@include('admin.cartoon._sponsor-form', ['action' => route('admin.cartoon.sponsors.store', $event), 'sponsor' => null])

@foreach ($sponsors as $sponsor)
    @include('admin.cartoon._sponsor-form', ['action' => route('admin.cartoon.sponsors.update', [$event, $sponsor]), 'sponsor' => $sponsor])
@endforeach
