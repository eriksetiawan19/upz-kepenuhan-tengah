<x-app-layout :web="$web">
    @include('app.partials.pelaporan.page', ['pengurus' => false, 'datatableRoute' => "$routePrefix.datatable"])
</x-app-layout>
