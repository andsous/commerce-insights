<?php

declare(strict_types=1);

namespace App\Controller;

use App\Purchase\Application\FindAnalytics;
use App\Purchase\Http\AnalyticsResponse;
use App\Purchase\Http\ListPurchasesQuery;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class AnalyticsController
{
    public function __construct(
        private readonly ValidatorInterface $validator,
        private readonly FindAnalytics $findAnalytics,
    ) {
    }

    #[Route('/api/v1/analytics/overview', name: 'api_analytics_overview', methods: ['GET'])]
    public function overview(Request $request): JsonResponse
    {
        $query = $this->validatedQuery($request, false);
        if ($query instanceof JsonResponse) {
            return $query;
        }

        return new JsonResponse($this->findAnalytics->overview($query));
    }

    #[Route('/api/v1/analytics/customers', name: 'api_analytics_customers', methods: ['GET'])]
    public function customers(Request $request): JsonResponse
    {
        $query = $this->validatedQuery($request, true);
        if ($query instanceof JsonResponse) {
            return $query;
        }

        return new JsonResponse(AnalyticsResponse::customers($this->findAnalytics->customers($query)));
    }

    #[Route('/api/v1/analytics/products', name: 'api_analytics_products', methods: ['GET'])]
    public function products(Request $request): JsonResponse
    {
        $query = $this->validatedQuery($request, true);
        if ($query instanceof JsonResponse) {
            return $query;
        }

        return new JsonResponse(AnalyticsResponse::products($this->findAnalytics->products($query)));
    }

    #[Route('/api/v1/analytics/timeline', name: 'api_analytics_timeline', methods: ['GET'])]
    public function timeline(Request $request): JsonResponse
    {
        $query = $this->validatedQuery($request, false);
        if ($query instanceof JsonResponse) {
            return $query;
        }

        $query->applyDefaultTimelineWindow();

        return new JsonResponse(AnalyticsResponse::timeline($this->findAnalytics->timeline($query)));
    }

    private function validatedQuery(Request $request, bool $paginate): ListPurchasesQuery|JsonResponse
    {
        $input = ListPurchasesQuery::fromAnalyticsRequest($request, $paginate);
        $violations = $this->validator->validate($input);

        if ($violations->count() > 0) {
            return new JsonResponse([
                'message' => 'Os dados informados são inválidos.',
                'violations' => $this->serializeViolations($violations),
            ], 422);
        }

        return $input;
    }

    /**
     * @return list<array{field: string, message: string}>
     */
    private function serializeViolations(ConstraintViolationListInterface $violations): array
    {
        $errors = [];

        foreach ($violations as $violation) {
            $errors[] = [
                'field' => $violation->getPropertyPath(),
                'message' => (string) $violation->getMessage(),
            ];
        }

        return $errors;
    }
}
