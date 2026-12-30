<x-app-layout :web="$web">
    @include('app.partials.pelaporan.page', ['pengurus' => true, 'datatableRoute' => FunctionHelper::routeDatatable($routePrefix)])
</x-app-layout>
