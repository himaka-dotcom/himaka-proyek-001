<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Http\Requests\AdjustStockRequest;
use App\Models\PaperType;
use App\Services\StockAdmin;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StokController extends Controller
{
    public function index(StockAdmin $stock): View
    {
        return view('admin.stok.index', $stock->overview());
    }

    public function adjust(AdjustStockRequest $request, StockAdmin $stock): RedirectResponse
    {
        $data = $request->validated();
        $paperType = PaperType::query()->findOrFail($data['paper_type_id']);

        $stock->adjust(
            $paperType,
            $data['type'] === 'opname' ? StockMovementType::Adjustment : StockMovementType::In,
            (int) $data['amount'],
            $data['note'] ?? null,
            $request->user(),
        );

        return back()->with('status', "Stok {$paperType->name} diperbarui.");
    }
}
