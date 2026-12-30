{{-- Badge status sebuah $periode. --}}
@use('App\Models\Periode')
<span class="badge badge-dot app-soft-{{ [Periode::STATUS_UPCOMING => 'warning', Periode::STATUS_OPEN => 'success', Periode::STATUS_CLOSED => 'danger'][$periode->status] }}">{{ Periode::STATUSES[$periode->status] }}</span>
