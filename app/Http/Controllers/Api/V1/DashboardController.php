<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\DashboardResource;
use App\Services\CycleDashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Painel do ciclo (mesmos dados do Dashboard Beta).
     * Mês ausente, inválido ou fora do histórico do plano → ciclo atual.
     */
    public function show(Request $request, CycleDashboardService $dashboard): DashboardResource
    {
        $user = $request->user();
        $months = $dashboard->availableMonths($user);
        $month = $dashboard->resolveMonth($user, $request->query('month'), $months);

        return new DashboardResource($dashboard->build($user, $month, $months));
    }
}
