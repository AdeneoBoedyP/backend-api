<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ProfileApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProfileResource;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class LegacyApiController extends Controller
{
    public function session(Request $request): JsonResponse
    {
        return app(AuthController::class)->me($request);
    }

    public function logout(Request $request): JsonResponse
    {
        return app(AuthController::class)->logout($request);
    }

    public function userOrders(Request $request): JsonResponse
    {
        $id = $this->optionalId($request);

        return $id !== ''
            ? app(OrderController::class)->show($request, $id)
            : app(OrderController::class)->index($request);
    }

    public function updateUserOrder(Request $request): JsonResponse
    {
        $id = $this->id($request);
        $action = strtolower((string) $request->input('action', ''));

        return match ($action) {
            'confirm_payment' => app(OrderController::class)->confirmPayment($request, $id),
            'cancel_subscription' => app(OrderController::class)->cancelSubscription($request, $id),
            default => app(OrderController::class)->cancel($request, $id),
        };
    }

    public function merchantOrders(Request $request): JsonResponse
    {
        $id = $this->optionalId($request);

        return $id !== ''
            ? app(MerchantOrderController::class)->show($request, $id)
            : app(MerchantOrderController::class)->index($request);
    }

    public function updateMerchantOrder(Request $request): JsonResponse
    {
        return app(MerchantOrderController::class)->update($request, $this->id($request));
    }

    public function updateMerchantProduct(Request $request): JsonResponse
    {
        return app(MerchantProductController::class)->update($request, $this->id($request));
    }

    public function deleteMerchantProduct(Request $request): JsonResponse
    {
        return app(MerchantProductController::class)->destroy($request, $this->id($request));
    }

    public function updateMerchantPromo(Request $request): JsonResponse
    {
        return app(MerchantPromoController::class)->update($request, $this->id($request));
    }

    public function deleteMerchantPromo(Request $request): JsonResponse
    {
        return app(MerchantPromoController::class)->destroy($request, $this->id($request));
    }

    public function updateLaundryEstimate(Request $request): JsonResponse
    {
        return app(MerchantLaundryEstimateController::class)->update($request, $this->id($request));
    }

    public function deleteLaundryEstimate(Request $request): JsonResponse
    {
        return app(MerchantLaundryEstimateController::class)->destroy($request, $this->id($request));
    }

    public function ownerRooms(Request $request): JsonResponse
    {
        $id = (string) ($request->route('id')
            ?? $request->query('roomId')
            ?? $request->query('room_id')
            ?? $request->input('roomId')
            ?? $request->input('room_id')
            ?? $request->query('id')
            ?? $request->input('id')
            ?? '');

        return $id !== ''
            ? app(OwnerRoomController::class)->show($request, $id)
            : app(OwnerRoomController::class)->index($request);
    }

    public function updateOwnerListing(Request $request): JsonResponse
    {
        return app(OwnerListingController::class)->update($request, $this->id($request));
    }

    public function updateOwnerRoom(Request $request): JsonResponse
    {
        return app(OwnerRoomController::class)->update($request, $this->id($request));
    }

    public function deleteOwnerRoom(Request $request): JsonResponse
    {
        return app(OwnerRoomController::class)->destroy($request, $this->id($request));
    }

    public function updateOwnerFinance(Request $request): JsonResponse
    {
        $id = $this->id($request);

        return app(OwnerFinanceController::class)->confirm($request, $id);
    }

    public function merchantProductReviews(Request $request): JsonResponse
    {
        if (! Schema::hasTable('merchant_reviews') || ! Schema::hasTable('products')) {
            return response()->json([
                'success' => true,
                'message' => 'Ulasan produk belum tersedia',
                'data' => [],
            ]);
        }

        $merchantId = $this->merchantIdForUser($request);
        if ($merchantId === '') {
            return response()->json([
                'success' => true,
                'message' => 'Merchant belum tersedia',
                'data' => [],
            ]);
        }

        $rating = (int) $request->query('rating', 0);
        $reviewQuery = DB::table('merchant_reviews as mr')
            ->leftJoin('users as u', 'u.id', '=', 'mr.user_id')
            ->select([
                'mr.id',
                'mr.product_id',
                'mr.rating',
                'mr.comment',
                'mr.created_at',
                'mr.updated_at',
                'u.display_name as reviewer',
                'u.email as reviewer_email',
            ])
            ->where('mr.merchant_id', $merchantId);

        if (Schema::hasColumn('merchant_reviews', 'deleted_at')) {
            $reviewQuery->whereNull('mr.deleted_at');
        }
        if ($rating > 0) {
            $reviewQuery->where('mr.rating', $rating);
        }

        $reviews = $reviewQuery
            ->orderByDesc('mr.created_at')
            ->get()
            ->groupBy(fn (object $row): string => (string) ($row->product_id ?? ''));

        $products = DB::table('products')
            ->where('merchant_id', $merchantId)
            ->orderBy('nama_produk')
            ->get()
            ->map(function (object $product) use ($reviews): array {
                $productReviews = $reviews->get((string) $product->id, collect())
                    ->map(fn (object $review): array => [
                        'id' => (string) $review->id,
                        'rating' => (float) ($review->rating ?? 0),
                        'comment' => (string) ($review->comment ?? ''),
                        'reviewer' => (string) ($review->reviewer ?? 'User'),
                        'reviewerEmail' => (string) ($review->reviewer_email ?? ''),
                        'createdAt' => $review->created_at ? (string) $review->created_at : null,
                        'updatedAt' => $review->updated_at ? (string) $review->updated_at : null,
                    ])
                    ->values();

                return [
                    'product' => [
                        'id' => (string) $product->id,
                        'name' => (string) ($product->nama_produk ?? ''),
                        'description' => (string) ($product->deskripsi ?? ''),
                        'price' => (float) ($product->harga ?? 0),
                        'category' => (string) ($product->category ?? ''),
                        'unit' => (string) ($product->unit ?? ''),
                        'pricingType' => (string) ($product->pricing_type ?? 'per_kg'),
                        'imageUrl' => (string) ($product->gambar ?? ''),
                        'isActive' => (bool) ($product->is_active ?? true),
                        'serviceType' => (string) ($product->service_type ?? ''),
                        'rating' => round((float) $productReviews->avg('rating'), 1),
                        'reviewCount' => $productReviews->count(),
                    ],
                    'reviews' => $productReviews->all(),
                ];
            })
            ->filter(fn (array $product): bool => $rating <= 0 || $product['reviews'] !== [])
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Ulasan produk berhasil dimuat',
            'data' => $products,
        ]);
    }

    public function readUserNotification(Request $request): JsonResponse
    {
        return $this->readNotification($request, NotificationController::class);
    }

    public function readMerchantNotification(Request $request): JsonResponse
    {
        return $this->readNotification($request, MerchantNotificationController::class);
    }

    public function readOwnerNotification(Request $request): JsonResponse
    {
        return $this->readNotification($request, OwnerNotificationController::class);
    }

    public function ownerTenantAction(Request $request, string $registration = ''): JsonResponse
    {
        $registration = $registration !== ''
            ? $registration
            : (string) (
                $request->input('registrationId')
                ?? $request->input('registration_id')
                ?? $request->input('id')
                ?? ''
            );

        if ($registration === '') {
            throw new RuntimeException('ID registrasi wajib diisi', 400);
        }

        $action = strtolower((string) (
            $request->input('action')
            ?? $request->input('status')
            ?? 'approve'
        ));

        return $action === 'reject'
            || $action === 'rejected'
            ? app(OwnerTenantController::class)->reject($request, $registration)
            : app(OwnerTenantController::class)->approve($request, $registration);
    }

    public function userProfile(Request $request): JsonResponse
    {
        return $this->isOwner($request)
            ? app(OwnerProfileController::class)->show($request)
            : app(ProfileController::class)->show($request);
    }

    public function updateUserProfile(Request $request): JsonResponse
    {
        if ($this->isOwner($request)) {
            return app(OwnerProfileController::class)->update($request);
        }

        $payload = $request->all();
        $payload['display_name'] = $payload['display_name'] ?? $payload['displayName'] ?? null;
        $payload['photo_url'] = $payload['photo_url'] ?? $payload['photoUrl'] ?? null;

        $validator = Validator::make($payload, [
            'display_name' => ['required', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'photo_url' => ['sometimes', 'nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return $this->validationFailure($validator);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui',
            'data' => new ProfileResource(app(ProfileService::class)->updateProfile(
                $request->user(),
                $validator->validated(),
            )),
        ]);
    }

    public function connectUserKos(Request $request): JsonResponse
    {
        $payload = $request->all();
        $payload['access_code'] = $payload['access_code'] ?? $payload['accessCode'] ?? null;
        $payload['room_number'] = $payload['room_number'] ?? $payload['roomNumber'] ?? null;
        $payload['confirm_stop_previous_rent'] = $payload['confirm_stop_previous_rent']
            ?? $payload['confirmStopPreviousRent']
            ?? false;

        $validator = Validator::make($payload, [
            'access_code' => ['required', 'string', 'max:20'],
            'room_number' => ['required', 'string', 'max:20'],
            'confirm_stop_previous_rent' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->validationFailure($validator);
        }

        try {
            return response()->json([
                'success' => true,
                'message' => 'Pengajuan kamar berhasil dikirim dan menunggu persetujuan owner',
                'data' => new ProfileResource(app(ProfileService::class)->connectKos(
                    $request->user(),
                    $validator->validated(),
                )),
            ]);
        } catch (ProfileApiException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'data' => $exception->data(),
            ], $exception->statusCode());
        }
    }

    public function accepted(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Request diterima oleh backend Laravel',
            'data' => [],
        ]);
    }

    private function readNotification(Request $request, string $controller): JsonResponse
    {
        $action = strtolower((string) $request->input('action', ''));
        if ($action === 'read_all' || $action === 'mark_all_read' || ! $request->filled('id')) {
            return app($controller)->readAll($request);
        }

        return app($controller)->read($request);
    }

    private function validationFailure(\Illuminate\Contracts\Validation\Validator $validator): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $validator->errors()->first(),
            'data' => [
                'errors' => $validator->errors(),
            ],
        ], 422);
    }

    private function id(Request $request): string
    {
        $id = $this->optionalId($request);

        if ($id === '') {
            throw new RuntimeException('ID wajib diisi', 400);
        }

        return $id;
    }

    private function optionalId(Request $request): string
    {
        return (string) ($request->route('id')
            ?? $request->route('registration')
            ?? $request->query('id')
            ?? $request->query('orderId')
            ?? $request->query('order_id')
            ?? $request->query('productId')
            ?? $request->query('product_id')
            ?? $request->query('promoId')
            ?? $request->query('promo_id')
            ?? $request->query('estimateId')
            ?? $request->query('estimate_id')
            ?? $request->query('roomId')
            ?? $request->query('room_id')
            ?? $request->query('kosId')
            ?? $request->query('kos_id')
            ?? $request->query('paymentId')
            ?? $request->query('payment_id')
            ?? $request->input('id')
            ?? $request->input('order_id')
            ?? $request->input('orderId')
            ?? $request->input('productId')
            ?? $request->input('product_id')
            ?? $request->input('promoId')
            ?? $request->input('promo_id')
            ?? $request->input('estimateId')
            ?? $request->input('estimate_id')
            ?? $request->input('roomId')
            ?? $request->input('room_id')
            ?? $request->input('kosId')
            ?? $request->input('kos_id')
            ?? $request->input('paymentId')
            ?? $request->input('payment_id')
            ?? $request->input('registrationId')
            ?? $request->input('registration_id')
            ?? '');
    }

    private function isOwner(Request $request): bool
    {
        return strtolower((string) ($request->user()?->role ?? '')) === 'owner';
    }

    private function merchantIdForUser(Request $request): string
    {
        $user = $request->user();
        if (! $user || ! Schema::hasTable('merchants')) {
            return '';
        }

        $merchantId = DB::table('merchants')
            ->where('user_id', $user->id)
            ->value('id');

        return (string) ($merchantId ?? '');
    }
}
