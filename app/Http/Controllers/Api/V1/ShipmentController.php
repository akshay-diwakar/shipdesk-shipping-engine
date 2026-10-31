<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ShipmentResource;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ShipmentController extends Controller
{
    /**
     * Display a listing of shipments.
     * Note: Scoped automatically by SellerShipmentScope when authenticated as seller.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $shipments = Shipment::with('statusHistories')
            ->latest('id')
            ->paginate(15);

        return ShipmentResource::collection($shipments);
    }

    /**
     * Display the specified shipment.
     */
    public function show(Shipment $shipment): ShipmentResource
    {
        $shipment->load('statusHistories');

        return new ShipmentResource($shipment);
    }
}
