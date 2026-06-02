<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ProfileApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\ConnectKosRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profileService)
    {
    }

    public function show(Request $request): JsonResponse
    {
        return $this->success(
            'Profil berhasil dimuat',
            new ProfileResource($this->profileService->profile($request->user())),
        );
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        return $this->success(
            'Profil berhasil diperbarui',
            new ProfileResource($this->profileService->updateProfile(
                $request->user(),
                $request->validated(),
            )),
        );
    }

    public function connectKos(ConnectKosRequest $request): JsonResponse
    {
        try {
            return $this->success(
                'Pengajuan kamar berhasil dikirim dan menunggu persetujuan owner',
                new ProfileResource($this->profileService->connectKos(
                    $request->user(),
                    $request->validated(),
                )),
            );
        } catch (ProfileApiException $exception) {
            return $this->failure($exception);
        }
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        try {
            $this->profileService->changePassword($request->user(), $request->validated());

            return $this->success('Kata sandi berhasil diubah', []);
        } catch (ProfileApiException $exception) {
            return $this->failure($exception);
        }
    }

    private function success(string $message, mixed $data): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }

    private function failure(ProfileApiException $exception): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $exception->getMessage(),
            'data' => $exception->data(),
        ], $exception->statusCode());
    }
}
