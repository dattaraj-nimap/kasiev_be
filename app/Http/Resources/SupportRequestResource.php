<?php

namespace App\Http\Resources;

use App\Models\SupportRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupportRequestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var SupportRequest $supportRequest */
        $supportRequest = $this->resource;

        return [
            'id' => $supportRequest->id,
            'type' => $supportRequest->type,
            'topic' => $supportRequest->topic,
            'message' => $supportRequest->message,
            'incident_at' => $supportRequest->incident_at?->toISOString(),
            'location' => $supportRequest->location,
            'has_photo' => $supportRequest->photo_path !== null,
            'photo_url' => $supportRequest->photo_path
                ? route(
                    $request->routeIs('api.v1.agency.driver-support-requests.index')
                        ? 'api.v1.agency.driver-support-requests.photo'
                        : 'api.v1.driver.support-requests.photo',
                    ['supportRequest' => $supportRequest->getKey()],
                )
                : null,
            'status' => $supportRequest->status,
            'created_at' => $supportRequest->created_at?->toISOString(),
            'driver' => $this->whenLoaded('driver', fn (): ?array => $supportRequest->driver ? [
                'id' => $supportRequest->driver->id,
                'driver_number' => $supportRequest->driver->driver_number,
                'name' => $supportRequest->driver->user?->name,
                'phone' => $supportRequest->driver->user?->phone,
            ] : null),
        ];
    }
}
