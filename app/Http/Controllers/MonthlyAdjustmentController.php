<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateMonthlyAdjustmentRequest;
use App\Models\MonthlyAdjustment;
use App\Services\TimeCalculatorService;
use Illuminate\Http\JsonResponse;

class MonthlyAdjustmentController extends Controller
{
    public function __construct(
        protected TimeCalculatorService $calculator
    ) {}

    public function update(UpdateMonthlyAdjustmentRequest $request, string $month): JsonResponse
    {
        $validated = $request->validated();

        // Validar formato do mês (YYYY-MM)
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            return response()->json(['success' => false, 'message' => 'Mês inválido.'], 422);
        }

        $userId = auth()->id();

        MonthlyAdjustment::updateOrCreate(
            ['user_id' => $userId, 'month_reference' => $month],
            $validated
        );

        $stats = $this->calculator->getMonthlyStats($userId, $month);

        return response()->json([
            'success' => true,
            'message' => 'Ajustes do mês salvos com sucesso.',
            'stats'   => [
                'hourly_rate'            => $stats['hourly_rate'],
                'extra_value'            => $stats['extra_value'],
                'discount_value'         => $stats['discount_value'],
                'total_revenue'          => $stats['total_revenue'],
                'total_with_extra'       => $stats['total_with_extra'],
                'total_final'            => $stats['total_final'],
                'total_final_with_on_call' => $stats['total_final_with_on_call'],
            ],
        ]);
    }
}
