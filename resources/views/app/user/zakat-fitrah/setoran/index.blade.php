<x-app-layout :web="$web">
    @include('app.partials.setoran.page', ['pengurus' => true, 'datatableRoute' => FunctionHelper::routeDatatable($routePrefix)])
</x-app-layout>
