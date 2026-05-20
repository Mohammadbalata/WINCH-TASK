<?php

declare(strict_types=1);

namespace Presentation\Dispatcher\Controllers;

use Domain\Ordering\Contracts\OrderRepository;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Presentation\Dispatcher\Requests\ListActiveOrdersRequest;
use Presentation\Dispatcher\Resources\OrderResource;

class ActiveOrdersController
{
    public function __construct(
        private readonly OrderRepository $orders,
    ) {}

    /**
     * GET /api/orders?status=pending
     *
     * Feeds the dispatcher dashboard. Defaults to status=pending which
     * is exactly the list the Vue component renders.
     */
    public function __invoke(ListActiveOrdersRequest $request): AnonymousResourceCollection
    {
        $paginator = $this->orders->listByStatus(
            status: $request->resolvedStatus(),
            perPage: $request->resolvedPerPage(),
        );

        return OrderResource::collection($paginator);
    }
}
