<?php

namespace App\Models\backend;

use Illuminate\Database\Eloquent\Model;

class AssignSpecimen extends Model
{
    public const VISIT_TYPE_SPECIMEN   = 'specimen';
    public const VISIT_TYPE_VISIT_ONLY = 'visit_only';

    public const VISIT_TYPES = [
        self::VISIT_TYPE_SPECIMEN   => 'With Specimen Product',
        self::VISIT_TYPE_VISIT_ONLY => 'Visit Only (No Product)',
    ];

    protected $table = 'assign_specimens';
    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    public function resolvedVisitType(): string
    {
        if (in_array($this->visit_type, [self::VISIT_TYPE_SPECIMEN, self::VISIT_TYPE_VISIT_ONLY], true)) {
            return $this->visit_type;
        }

        return self::VISIT_TYPE_SPECIMEN;
    }

    public function isVisitOnly(): bool
    {
        return $this->resolvedVisitType() === self::VISIT_TYPE_VISIT_ONLY;
    }

    public function items()
    {
        return $this->hasMany(AssignSpecimenItem::class, 'assign_specimen_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
    public function library()
    {
        return $this->belongsTo(Library::class);
    }
    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function upazila()
    {
        return $this->belongsTo(Upazila::class, 'upazila_id');
    }

    public function district()
    {
        return $this->belongsTo(District::class, 'district_id', 'district_id');
    }

    public function division()
    {
        return $this->belongsTo(Division::class, 'division_id');
    }
}
