<?php

namespace App\Services\Academico;

use App\Models\PlanCurricular;
use App\Models\ProgramaEstudio;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlanCurricularService
{
    public function marcarVigente(PlanCurricular $plan): void
    {
        try {
            DB::transaction(function () use ($plan): void {
                ProgramaEstudio::query()
                    ->whereKey($plan->programa_estudio_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $plan = PlanCurricular::query()
                    ->whereKey($plan->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($plan->vigente) {
                    return;
                }

                PlanCurricular::query()
                    ->where('programa_estudio_id', $plan->programa_estudio_id)
                    ->where('vigente', true)
                    ->update(['vigente' => false]);

                $plan->forceFill(['vigente' => true])->save();
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'vigente' => 'El plan vigente cambió mientras se procesaba la solicitud. Actualice el listado e intente nuevamente.',
            ]);
        }
    }
}
