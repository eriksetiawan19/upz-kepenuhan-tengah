<?php

namespace App\Http\Requests\Masjid;

use App\Http\Requests\User\ZakatFitrah\MustahikRequest as MustahikPengurusRequest;

/** Aturan sama dengan form pengurus; masjid diambil dari petugas yang login. */
class MustahikRequest extends MustahikPengurusRequest {}
