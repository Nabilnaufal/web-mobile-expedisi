<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ShipmentStatus;
use App\Models\CustomerProfile;
use App\Models\Shipment;
use App\Services\AuditLogService;
use App\Services\ShipmentStatusService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerController extends BaseApiController
{
    public function __construct(
        protected TrackingService $trackingService,
        protected ShipmentStatusService $statusService,
        protected AuditLogService $auditLogService
    ) {}

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = $user->customerProfile ?: $user->customerProfile()->create([
            'name' => $user->name,
            'phone' => $user->phone ?: '',
            'address' => '',
        ]);

        return $this->successResponse([
            'user' => $this->userPayload($user),
            'profile' => $profile->load('region'),
        ], 'Profil pelanggan berhasil dimuat');
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => ['sometimes', 'required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => 'nullable|string',
            'password' => 'nullable|string|min:8|confirmed',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:2000',
            'region_id' => 'nullable|exists:regions,id',
        ]);

        $emailChanged = array_key_exists('email', $validated) && $validated['email'] !== $user->email;
        $passwordChanged = !empty($validated['password']);

        if (($emailChanged || $passwordChanged) && (!isset($validated['current_password']) || !Hash::check($validated['current_password'], $user->password))) {
            throw ValidationException::withMessages([
                'current_password' => ['Masukkan password saat ini untuk mengubah email atau password.'],
            ]);
        }

        $oldUser = $user->only(['name', 'email', 'phone']);
        $userData = array_intersect_key($validated, array_flip(['name', 'email', 'phone']));
        if ($passwordChanged) {
            $userData['password'] = Hash::make($validated['password']);
        }
        if (!empty($userData)) {
            $user->update($userData);
        }

        $profile = $user->customerProfile ?: $user->customerProfile()->create([
            'name' => $user->name,
            'phone' => $user->phone ?: '',
            'address' => '',
        ]);
        $profileData = array_intersect_key($validated, array_flip(['name', 'phone', 'address', 'region_id']));
        if (!empty($profileData)) {
            $profile->update($profileData);
        }

        $this->auditLogService->log('customer.profile_updated', $user, $oldUser, [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'password_changed' => $passwordChanged,
        ], $user, $request);

        return $this->successResponse([
            'user' => $this->userPayload($user->fresh()),
            'profile' => $profile->fresh()->load('region'),
        ], 'Profil pelanggan berhasil diperbarui');
    }

    private function userPayload($user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'role_label' => $user->role->label(),
            'phone' => $user->phone,
            'is_active' => $user->is_active,
        ];
    }

    public function track(string $trackingNumber): JsonResponse
    {
        $result = $this->trackingService->track($trackingNumber);

        return $this->successResponse($result, 'Data pelacakan resi berhasil ditemukan');
    }

    public function confirmReceipt(Request $request, string $trackingNumber): JsonResponse
    {
        $shipment = Shipment::where('tracking_number', $trackingNumber)->firstOrFail();

        if ($shipment->current_status !== ShipmentStatus::DALAM_PENGIRIMAN) {
            return $this->errorResponse(
                "Konfirmasi penerimaan hanya dapat dilakukan jika paket berstatus 'dalam_pengiriman'. Status saat ini: '{$shipment->current_status->value}'.",
                [],
                'ILLEGAL_STATUS_TRANSITION',
                409
            );
        }

        $validated = $request->validate([
            'note' => 'nullable|string',
        ]);

        $updated = $this->statusService->transition(
            $shipment,
            ShipmentStatus::DITERIMA,
            $request->user(),
            [
                'note' => $validated['note'] ?? 'Penerimaan barang telah dikonfirmasi oleh penerima/customer.',
                'source' => 'web',
            ]
        );

        return $this->successResponse($updated, 'Penerimaan barang berhasil dikonfirmasi');
    }
}
