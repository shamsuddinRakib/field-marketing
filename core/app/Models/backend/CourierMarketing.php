<?php

namespace App\Models\backend;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourierMarketing extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'pending'            => 'Pending',
        'packaging'          => 'Packaging',
        'dispatched'         => 'Dispatched',
        'in_transit'         => 'In Transit',
        'delivered'          => 'Delivered',
        'partially_received' => 'Partially Received',
        'received'           => 'Received',
        'failed'             => 'Failed',
        'returned'           => 'Returned',
        'rejected'           => 'Rejected',
    ];

    public const STAGE_APPROVAL    = 'approval';
    public const STAGE_PACKAGING   = 'packaging';
    public const STAGE_CALL_CENTER = 'call_center';
    public const STAGE_COMPLETED   = 'completed';

    protected $fillable = [
        'marketing_representative_id',
        'teacher_id',
        'institution_id',
        'quantity',
        'request_date',
        'courier_company',
        'tracking_number',
        'dispatch_date',
        'delivery_date',
        'status',
        'received_by',
        'received_at',
        'created_by',
        'note',
    ];

    protected $casts = [
        'request_date' => 'date',
        'dispatch_date' => 'date',
        'delivery_date' => 'date',
        'received_at' => 'datetime',
    ];

    public function representative(): BelongsTo
    {
        return $this->belongsTo(
            MarketingRepresentative::class,
            'marketing_representative_id'
        );
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'institution_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(
            CourierMarketingItem::class,
            'courier_marketing_id'
        );
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status]
            ?? ucfirst((string) $this->status);
    }

    public static function stageForStatus(?string $status): string
    {
        return match ($status) {
            'pending' => self::STAGE_APPROVAL,
            'packaging' => self::STAGE_PACKAGING,
            'dispatched', 'in_transit', 'partially_received', 'failed', 'delivered' => self::STAGE_CALL_CENTER,
            'received', 'returned', 'rejected' => self::STAGE_COMPLETED,
            default => self::STAGE_APPROVAL,
        };
    }

    /**
     * Valid sequential next status options for a given current status.
     *
     * @return array<string, string>
     */
    public static function allowedNextStatuses(?string $status): array
    {
        return match ($status) {
            'pending' => [
                'packaging' => 'Approve to Packaging (প্যাকিংয়ের জন্য অনুমোদন)',
                'rejected'  => 'Reject Request (অনুরোধ বাতিল)',
            ],
            'packaging' => [
                'dispatched' => 'Packaging Complete / Send to Call Center (প্যাকিং সম্পন্ন ও ডিসপ্যাচ)',
                'rejected'   => 'Reject / Cancel (বাতিল)',
            ],
            'dispatched', 'in_transit', 'failed' => [
                'received'           => 'Confirmed / Received (টিচার বই হাতে পেয়েছেন)',
                'in_transit'         => 'In Transit / Not Received Yet (এখনও পৌঁছায়নি)',
                'partially_received' => 'Partially Received (আংশিক পেয়েছেন)',
                'failed'             => 'Call Attempted / No Answer (ফোন ধরেননি / ব্যস্ত ছিল)',
                'returned'           => 'Returned / Rejected (পার্সেল ফেরত এসেছে)',
            ],
            'partially_received' => [
                'received'           => 'Confirmed / Received (বাকি বইও পেয়েছেন)',
                'partially_received' => 'Partially Received (এখনও আংশিক)',
                'failed'             => 'Call Attempted / No Answer (ফোন ধরেননি / ব্যস্ত ছিল)',
                'returned'           => 'Returned / Rejected (পার্সেল ফেরত এসেছে)',
            ],
            'delivered' => [
                'received'           => 'Confirmed / Received (টিচার বই হাতে পেয়েছেন)',
                'partially_received' => 'Partially Received (আংশিক পেয়েছেন)',
                'returned'           => 'Returned / Rejected (পার্সেল ফেরত এসেছে)',
            ],
            default => [],
        };
    }

    public function userCanActOnStage(?User $user, ?string $status = null): bool
    {
        if (!$user) {
            return false;
        }

        $stage = self::stageForStatus($status ?? $this->status);
        if ($stage === self::STAGE_COMPLETED) {
            return false;
        }

        if ($user->isSuper()) {
            return true;
        }

        $roleKey = strtolower((string) ($user->role?->key ?? ''));

        return match ($stage) {
            self::STAGE_PACKAGING   => $roleKey === 'packaging',
            self::STAGE_CALL_CENTER => $roleKey === 'call_center',
            self::STAGE_APPROVAL    => !in_array($roleKey, ['packaging', 'call_center', 'mr'], true),
            default                 => false,
        };
    }

    /**
     * Extract per-stage actor & timestamp metadata from the structured activity note log.
     *
     * @return array<string, array{by: string, time: string, body: string}|null>
     */
    public function auditStages(): array
    {
        $stages = [
            'approved'    => null,
            'packed'      => null,
            'rejected'    => null,
            'call_center' => null,
        ];

        $rawNote = trim((string) ($this->note ?? ''));
        if ($rawNote === '') {
            return $stages;
        }

        foreach (preg_split('/\r\n|\r|\n/', $rawNote) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            if (preg_match('/^\[(?P<time>[^\]]+?)\s+by\s+(?P<by>[^\]]+?)\]:\s*(?P<body>.+)$/', $line, $m)) {
                $entry = [
                    'time' => trim($m['time']),
                    'by'   => trim($m['by']),
                    'body' => trim($m['body']),
                ];

                if (str_starts_with($entry['body'], 'Approved for Packaging')) {
                    $stages['approved'] = $entry;
                } elseif (str_starts_with($entry['body'], 'Packaging Completed & Dispatched')) {
                    $stages['packed'] = $entry;
                } elseif (str_starts_with($entry['body'], 'Request Rejected')) {
                    $stages['rejected'] = $entry;
                } else {
                    $stages['call_center'] = $entry;
                }
            }
        }

        return $stages;
    }
}
