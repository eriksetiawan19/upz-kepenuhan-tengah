<x-app-layout :web="$web">
    @include('app.partials.setoran.page', ['pengurus' => false, 'datatableRoute' => "$routePrefix.datatable"])
</x-app-layout>
