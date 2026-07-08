<?php

namespace Database\Factories;

use App\Enums\PaymentReceiptFileType;
use App\Enums\PaymentReceiptStatus;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\UpgradeRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentReceipt>
 */
class PaymentReceiptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fileType = fake()->randomElement(PaymentReceiptFileType::cases());

        return [
            'upgrade_request_id' => UpgradeRequest::factory(),
            'member_id' => Member::factory(),
            'file_url' => 'demo/'.$fileType->value.'/'.fake()->uuid().'.'.($fileType === PaymentReceiptFileType::Pdf ? 'pdf' : 'jpg'),
            'file_type' => $fileType,
            'amount_claimed' => fake()->randomFloat(2, 500, 6000),
            'member_note' => fake()->optional(0.5)->sentence(),
            'status' => fake()->randomElement(PaymentReceiptStatus::cases()),
            'admin_note' => null,
            'submitted_at' => fake()->dateTimeBetween('-60 days', 'now'),
            'reviewed_at' => null,
            'reviewed_by' => null,
        ];
    }

    public function pendingReview(): static
    {
        return $this->state(fn (): array => [
            'status' => PaymentReceiptStatus::PendingReview,
            'admin_note' => null,
            'reviewed_at' => null,
            'reviewed_by' => null,
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn (): array => [
            'status' => PaymentReceiptStatus::Accepted,
            'admin_note' => fake()->optional(0.3)->sentence(),
            'reviewed_at' => fake()->dateTimeBetween('-14 days', 'now'),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => PaymentReceiptStatus::Rejected,
            'admin_note' => fake()->sentence(),
            'reviewed_at' => fake()->dateTimeBetween('-14 days', 'now'),
        ]);
    }
}
