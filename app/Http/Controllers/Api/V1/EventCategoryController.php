<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventCategoryResource;
use App\Http\Resources\EventResource;
use App\Models\EventCategory;

class EventCategoryController extends Controller
{
    public function index()
    {
        $categories = EventCategory::query()
            ->orderBy('name')
            ->get();

        return EventCategoryResource::collection($categories);
    }

    public function show(EventCategory $category)
    {
        return new EventCategoryResource($category);
    }

    public function events(EventCategory $category)
    {
        $events = $category->events()

            ->with([
                'category',

                'venueRecord',

               'ticketTypes' => fn ($query) =>
                    $query->active()->withInventory(),
            ])

            ->when(
                !app()->isLocal(),
                fn ($query) => $query->where(
                    'status',
                    'published'
                )
            )

            ->orderBy('starts_at')
            ->orderBy('title')
            ->get();

        return EventResource::collection($events);
    }
}