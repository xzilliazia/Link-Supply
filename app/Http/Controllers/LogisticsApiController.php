<?php

namespace App\Http\Controllers;

use App\Models\LogisticsPartner;
use Illuminate\Http\JsonResponse;

final class LogisticsApiController extends Controller
{
    public function index(): JsonResponse
    {
        $partners = LogisticsPartner::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderByDesc('is_sponsored')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar mitra logistik berhasil dimuat.',
            'data' => [
                'default_fee_rate' => (float) config('supplylink.transaction_fee.default_rate', 2.0),
                'partners' => $partners,
            ],
        ]);
    }
}
