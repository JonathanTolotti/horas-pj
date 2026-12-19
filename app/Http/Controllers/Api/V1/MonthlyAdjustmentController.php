<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateMonthlyAdjustmentRequest;
use App\Http\Resources\Api\StatsResource;
use App\Models\MonthlyAdjustment;
use App\Services\TimeCalculatorService;
use Illuminate\Http\JsonResponse;

class MonthlyAdjustmentController extends Controller
{
    public function __construct(
        protected TimeCalculatorService $calculator
    ) {}

    /**
     * Valor/hora, acréscimo e desconto específicos de um ciclo (YYYY-MM).
     */
    public function update(UpdateMonthlyAdjustmentRequest $request, string $month): JsonResponse
    {
        $userId = $request->user()->id;

        MonthlyAdjustment::updateOrCreate(
            ['user_id' => $userId, 'month_reference' => $month],
            $request->validated()
        );

        return response()->json([
            'data' => [
                'month' => $month,
                'stats' => new StatsResource($this->calculator->getMonthlyStats($userId, $month)),
            ],
        ]);
    }
}
