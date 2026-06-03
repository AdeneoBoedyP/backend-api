<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'display_name' => $this->resource['display_name'],
            'active_bill_amount' => $this->resource['active_bill_amount'],
            'active_bill_label' => $this->resource['active_bill_label'],
            'due_date_text' => $this->resource['due_date_text'],
            'bill_progress' => $this->resource['bill_progress'],
            'announcement_title' => $this->resource['announcement_title'],
            'announcement_subtitle' => $this->resource['announcement_subtitle'],
            'recommendations' => $this->resource['recommendations'],
            'profile_summary' => $this->resource['profile_summary'],
            'active_kos_info' => $this->resource['active_kos_info'],
            'active_room_info' => $this->resource['active_room_info'],
            'billing_summary' => $this->resource['billing_summary'],
            'recent_notifications_summary' => $this->resource['recent_notifications_summary'],
            'recent_order_summary' => $this->resource['recent_order_summary'],
        ];

        return $data + [
            'displayName' => $data['display_name'],
            'activeBillAmount' => $data['active_bill_amount'],
            'activeBillLabel' => $data['active_bill_label'],
            'dueDateText' => $data['due_date_text'],
            'billProgress' => $data['bill_progress'],
            'announcementTitle' => $data['announcement_title'],
            'announcementSubtitle' => $data['announcement_subtitle'],
            'profileSummary' => $data['profile_summary'],
            'activeKosInfo' => $data['active_kos_info'],
            'activeRoomInfo' => $data['active_room_info'],
            'billingSummary' => $data['billing_summary'],
            'recentNotificationsSummary' => $data['recent_notifications_summary'],
            'recentOrderSummary' => $data['recent_order_summary'],
        ];
    }
}
