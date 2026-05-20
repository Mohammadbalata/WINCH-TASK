<?php

declare(strict_types=1);

namespace Presentation\Dispatcher\Controllers;

use Domain\Dispatching\Contracts\AssignmentService;
use Domain\Dispatching\Exceptions\NoAvailableDriverException;
use Domain\Ordering\Exceptions\OrderAlreadyAssignedException;
use Domain\Ordering\Exceptions\OrderNotFoundException;
use Illuminate\Http\JsonResponse;

class AssignOrderController
{
    public function __construct(
        private readonly AssignmentService $assignments,
    ) {}

    /**
     * POST /api/orders/{id}/assign
     *
     * Hands the order id straight to the AssignmentService contract.
     * All business logic — locking, locator query, status transitions —
     * lives behind the contract. The controller only translates domain
     * exceptions into HTTP responses.
     */
    public function __invoke(int $id): JsonResponse
    {
        try {
            $result = $this->assignments->assign($id);
        } catch (OrderNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        } catch (OrderAlreadyAssignedException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (NoAvailableDriverException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $result->toArray()], 200);
    }
}
