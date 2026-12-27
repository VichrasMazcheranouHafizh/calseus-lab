<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerNotification;

class CustomerNotificationService
{
    public function send(Customer $customer, string $type, string $title, string $body, ?string $url = null): CustomerNotification
    {
        return $this->sendToCustomerId($customer->id, $type, $title, $body, $url);
    }

    public function sendToCustomerId(int $customerId, string $type, string $title, string $body, ?string $url = null): CustomerNotification
    {
        return CustomerNotification::query()->create([
            'customer_id' => $customerId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'url' => $url,
        ]);
    }
}
