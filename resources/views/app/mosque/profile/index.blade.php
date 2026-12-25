@php
    $mosque = $staff->mosque;
    $accountDetails = [
        'Username' => '@' . $staff->username,
        __('app.Phone') => $staff->phone,
        __('app.Last login') => FunctionHelper::dateTimeFormatter($staff->last_login_at),
    ];
    $mosqueDetails = [
        __('app.Mosque') => $mosque->name,
        __('app.Address') => $mosque->address,
        'RT/RW' => $mosque->rt_rw,
        __('app.Mosque Chairman') => $mosque->chairman_name,
        __('app.Phone') => $mosque->phone,
    ];
@endphp
<x-app-layout :web="$web">
    <div class="row g-3 g-xl-4">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body text-center p-4">
                    <span class="app-avatar app-soft-primary mb-3" style="width: 5rem; height: 5rem; font-size: 2rem">{{ FunctionHelper::initials($staff->name) }}</span>
                    <h2 class="h5 mb-1">{{ $staff->name }}</h2>
                    <span class="badge app-soft-primary">{{ __('app.Mosque Staff') }}</span>
                    @foreach ([$accountDetails, $mosqueDetails] as $details)
                        <hr>
                        <div class="text-start fs-7">
                            @foreach ($details as $label => $value)
                                <div class="d-flex justify-content-between gap-3 py-1">
                                    <span class="text-muted text-nowrap">{{ $label }}</span>
                                    <span class="text-end">{{ $value ?: '-' }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                    <div class="alert alert-light fs-7 text-start mt-3 mb-0">
                        <i class="ph-duotone ph-info"></i> {{ __('app.Mosque and staff data can only be changed by the UPZ administrator.') }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            @include('app.partials.change-password', ['action' => route('mosque.profile.update_password')])
        </div>
    </div>
</x-app-layout>
