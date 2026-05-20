<?php

declare(strict_types=1);

namespace Presentation\Dispatcher\Controllers;

use Domain\Ordering\Contracts\OrderRepository;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Presentation\Dispatcher\Requests\ListDriverOrdersRequest;
use Presentation\Dispatcher\Resources\OrderResource;

class DriverOrdersController
{
    public function __construct(
        private readonly OrderRepository $orders,
    ) {}

    /**
     * GET /api/drivers/{id}/orders
     *
     * Paginated list of a driver's orders with an optional status filter.
     * Pagination links come from Laravel's LengthAwarePaginator.
     */
    public function __invoke(int $id, ListDriverOrdersRequest $request): AnonymousResourceCollection
    {
        $paginator = $this->orders->listForDriver(
            driverId: $id,
            status: $request->resolvedStatus(),
            perPage: $request->resolvedPerPage(),
        );

        return OrderResource::collection($paginator);
    }
}
