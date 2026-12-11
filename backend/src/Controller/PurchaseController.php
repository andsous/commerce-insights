<?php

declare(strict_types=1);

namespace App\Controller;

use App\Purchase\Application\FindPurchases;
use App\Purchase\Application\ProcessPurchase;
use App\Purchase\Http\CreatePurchaseRequest;
use App\Purchase\Http\ListPurchasesQuery;
use App\Purchase\Http\PurchaseReadResponse;
use App\Purchase\Http\PurchaseResponse;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class PurchaseController
{
    public function __construct(
        private readonly ValidatorInterface $validator,
        private readonly ProcessPurchase $processPurchase,
        private readonly FindPurchases $findPurchases,
        #[Autowire('%env(API_KEY)%')]
        private readonly string $apiKey,
    ) {
    }

    #[Route('/api/v1/purchases', name: 'api_purchases_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $input = ListPurchasesQuery::fromRequest($request);
        $violations = $this->validator->validate($input);

        if ($violations->count() > 0) {
            return new JsonResponse([
                'message' => 'Os dados informados são inválidos.',
                'violations' => $this->serializeViolations($violations),
            ], 422);
        }

        return new JsonResponse(PurchaseReadResponse::collection($this->findPurchases->list($input)));
    }

    #[Route('/api/v1/purchases/{id}', name: 'api_purchases_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(string $id): JsonResponse
    {
        $purchase = $this->findPurchases->find($id);

        if (null === $purchase) {
            return new JsonResponse(['message' => 'Compra não encontrada.'], 404);
        }

        return new JsonResponse(PurchaseReadResponse::detail($purchase));
    }

    #[Route('/api/v1/purchases', name: 'api_purchases_create', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $provided = $request->headers->get('X-Api-Key');

        if ('' === $this->apiKey || !\is_string($provided) || !hash_equals($this->apiKey, $provided)) {
            return new JsonResponse(['message' => 'Não autorizado.'], 401);
        }

        try {
            $decoded = json_decode($request->getContent(), false, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return new JsonResponse(['message' => 'O corpo da requisição deve ser um JSON válido.'], 400);
        }

        if (!$decoded instanceof \stdClass) {
            return new JsonResponse(['message' => 'O corpo da requisição deve ser um objeto JSON.'], 400);
        }

        /** @var array<string, mixed> $payload */
        $payload = json_decode(json_encode($decoded, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        $input = CreatePurchaseRequest::fromArray($payload);
        $violations = $this->validator->validate($input);

        if ($violations->count() > 0) {
            return new JsonResponse([
                'message' => 'Os dados informados são inválidos.',
                'violations' => $this->serializeViolations($violations),
            ], 422);
        }

        $result = ($this->processPurchase)($input->toCommand());

        return new JsonResponse(
            PurchaseResponse::fromPurchase($result->purchase),
            $result->created ? 201 : 200,
        );
    }

    /**
     * @return list<array{field: string, message: string}>
     */
    private function serializeViolations(ConstraintViolationListInterface $violations): array
    {
        $errors = [];

        foreach ($violations as $violation) {
            $errors[] = [
                'field' => str_replace(
                    ['purchasedAt', 'unitPrice'],
                    ['purchased_at', 'unit_price'],
                    $violation->getPropertyPath(),
                ),
                'message' => (string) $violation->getMessage(),
            ];
        }

        return $errors;
    }
}
