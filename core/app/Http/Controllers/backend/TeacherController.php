<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\CourseClass;
use App\Models\backend\Department;
use App\Models\backend\District;
use App\Models\backend\Division;
use App\Models\backend\Institution;
use App\Models\backend\Subject;
use App\Models\backend\Teacher;
use App\Models\backend\Upazila;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

class TeacherController extends Controller
{
    public function index()
    {
        $subjects  = Subject::orderBy('subject_name')->get(['id', 'subject_name']);
        $classes   = CourseClass::orderBy('name')->get(['id', 'name']);
        $districts = District::when(Schema::hasColumn('districts', 'is_trash'), fn($q) => $q->where('is_trash', 0))->orderBy('district_name')->get(['district_id', 'district_name', 'district_division_id']);
        $divisions = Division::orderBy('name')->get(['id', 'name', 'bn_name']);
        $upazilas  = Upazila::with(['upazila_district:district_id,district_name,district_division_id'])
            ->orderBy('upazila_name')
            ->get(['id', 'upazila_name', 'upazila_district_id']);

        return view('backend.modules.teachers.index', compact('subjects', 'classes', 'districts', 'divisions', 'upazilas'));
    }

    public function createModal()
    {
        $subjects = Subject::orderBy('subject_name')->get(['id', 'subject_name']);
        $classes  = CourseClass::orderBy('name')->get(['id', 'name']);
        return view('backend.modules.teachers.create_modal', compact('subjects', 'classes'));
    }

    public function editModal(Teacher $teacher)
    {
        $teacher->loadMissing([
            'institution.district',
            'institution.upazila',
            'institution.division',
            'district',
            'upazila',
            'division',
        ]);
        $subjects = Subject::orderBy('subject_name')->get(['id', 'subject_name']);
        $classes  = CourseClass::orderBy('name')->get(['id', 'name']);
        return view('backend.modules.teachers.edit_modal', compact('teacher', 'subjects', 'classes'));
    }

    public function importModal()
    {
        return view('backend.modules.teachers.import_modal');
    }

    public function importChunk(Request $request)
    {
        if (!Schema::hasTable('teachers')) {
            return response()->json(['ok' => false, 'msg' => 'Teachers table not found.'], 422);
        }

        $rows = $request->input('rows', []);
        if (!is_array($rows) || empty($rows)) {
            return response()->json(['ok' => true, 'inserted' => 0, 'skipped' => 0, 'errors' => []]);
        }

        $defaultInstitutionId = $request->input('default_institution_id');
        $defaultInst = !empty($defaultInstitutionId) ? Institution::find($defaultInstitutionId) : null;

        $inserted = 0;
        $skipped = 0;
        $insertedItems = [];
        $skippedItems = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            $rowNum = $row['row_num'] ?? ($index + 1);
            $teacherName = trim($row['teacher_name'] ?? $row['name'] ?? '');
            $rawPhone = trim((string)($row['phone'] ?? $row['mobile'] ?? ''));

            // Clean phone number (strip hyphens, spaces, leading +880 / 880 / 00880)
            $phoneDigits = preg_replace('/[^\d]/', '', $rawPhone);
            if (str_starts_with($phoneDigits, '880') && strlen($phoneDigits) === 13) {
                $phone = '0' . substr($phoneDigits, 3);
            } elseif (str_starts_with($phoneDigits, '00880') && strlen($phoneDigits) === 15) {
                $phone = '0' . substr($phoneDigits, 5);
            } elseif (strlen($phoneDigits) === 10 && str_starts_with($phoneDigits, '1')) {
                $phone = '0' . $phoneDigits;
            } else {
                $phone = $phoneDigits;
            }

            // Skip entirely empty rows
            if ($teacherName === '' && $rawPhone === '') {
                continue;
            }

            $instName = trim($row['institution'] ?? $row['institute_name'] ?? $row['institution_name'] ?? $row['institute'] ?? '');
            $districtName = trim($row['district'] ?? '');
            $upazilaName = trim($row['upazila'] ?? $row['upazilla'] ?? '');
            $divisionName = trim($row['division'] ?? '');
            $address = trim($row['address'] ?? '');

            // Resolve subjects: support multiple comma / plus / slash separated subjects
            $subjectRaw = trim((string)($row['subject'] ?? ''));
            $subject = null;
            if ($subjectRaw !== '') {
                $subParts = preg_split('/[,+\/]+/', $subjectRaw);
                $subPartsClean = array_filter(array_map('trim', $subParts));
                $subject = !empty($subPartsClean) ? implode(', ', $subPartsClean) : $subjectRaw;
            }

            // Resolve classes: support Excel date serial numbers (e.g. 45910 -> 9-10) and composite classes
            $classRaw = trim((string)($row['class_name'] ?? $row['class'] ?? ''));
            $className = null;
            if ($classRaw !== '') {
                if (is_numeric($classRaw) && (int)$classRaw >= 30000 && (int)$classRaw <= 60000) {
                    $serial = (int)$classRaw;
                    $ts = ($serial - 25569) * 86400;
                    $m = (int)gmdate('n', $ts);
                    $d = (int)gmdate('j', $ts);
                    $className = "{$m}-{$d}";
                } else {
                    $clsParts = preg_split('/[,+\/]+/', $classRaw);
                    $clsPartsClean = array_filter(array_map('trim', $clsParts));
                    $className = !empty($clsPartsClean) ? implode(', ', $clsPartsClean) : $classRaw;
                }
            }

            // Validation: Teacher Name is required
            if ($teacherName === '') {
                $skipped++;
                $skippedItems[] = [
                    'row'         => $rowNum,
                    'name'        => '-',
                    'phone'       => $phone ?: ($rawPhone ?: '-'),
                    'institution' => $instName ?: '-',
                    'subject'     => $subject ?: '-',
                    'class'       => $className ?: '-',
                    'upazila'     => $upazilaName ?: '-',
                    'district'    => $districtName ?: '-',
                    'address'     => $address ?: '-',
                    'reason'      => 'Teacher name is required',
                ];
                continue;
            }

            // Validation: Phone is required
            if ($phone === '') {
                $skipped++;
                $skippedItems[] = [
                    'row'         => $rowNum,
                    'name'        => $teacherName,
                    'phone'       => '-',
                    'institution' => $instName ?: '-',
                    'subject'     => $subject ?: '-',
                    'class'       => $className ?: '-',
                    'upazila'     => $upazilaName ?: '-',
                    'district'    => $districtName ?: '-',
                    'address'     => $address ?: '-',
                    'reason'      => 'Valid phone number is required',
                ];
                continue;
            }

            // 1. Resolve District (Like Institution import)
            $district = $districtName !== '' && function_exists('resolve_district_by_name')
                ? resolve_district_by_name($districtName)
                : null;
            $districtId = $district ? $district->district_id : null;
            $divisionId = $district ? $district->district_division_id : null;

            // Strict Validation: If user specified a District in Excel, but it was not recognized in DB
            if ($districtName !== '' && !$districtId) {
                $skipped++;
                $skippedItems[] = [
                    'row'         => $rowNum,
                    'name'        => $teacherName,
                    'phone'       => $phone ?: '-',
                    'institution' => $instName ?: '-',
                    'subject'     => $subject ?: '-',
                    'class'       => $className ?: '-',
                    'upazila'     => $upazilaName ?: '-',
                    'district'    => $districtName,
                    'address'     => $address ?: '-',
                    'reason'      => "District '{$districtName}' not recognized in database. Please check spelling.",
                ];
                continue;
            }

            // 2. Resolve Upazila (strictly scoped by districtId if district is known)
            $upazila = $upazilaName !== '' && function_exists('resolve_upazila_by_name')
                ? resolve_upazila_by_name($upazilaName, $districtId)
                : null;
            $upazilaId = $upazila ? $upazila->id : null;

            // Strict Validation: If user specified an Upazila in Excel
            if ($upazilaName !== '') {
                $locText = $district ? ($district->district_bn_name ?: $district->district_name) : $districtName;

                if ($districtId && !$upazilaId) {
                    $skipped++;
                    $skippedItems[] = [
                        'row'         => $rowNum,
                        'name'        => $teacherName,
                        'phone'       => $phone ?: '-',
                        'institution' => $instName ?: '-',
                        'subject'     => $subject ?: '-',
                        'class'       => $className ?: '-',
                        'upazila'     => $upazilaName,
                        'district'    => $locText ?: '-',
                        'address'     => $address ?: '-',
                        'reason'      => "Upazila '{$upazilaName}' not found under District '{$locText}'.",
                    ];
                    continue;
                }

                if (!$districtId && !$upazilaId) {
                    $skipped++;
                    $skippedItems[] = [
                        'row'         => $rowNum,
                        'name'        => $teacherName,
                        'phone'       => $phone ?: '-',
                        'institution' => $instName ?: '-',
                        'subject'     => $subject ?: '-',
                        'class'       => $className ?: '-',
                        'upazila'     => $upazilaName,
                        'district'    => $districtName ?: '-',
                        'address'     => $address ?: '-',
                        'reason'      => "Upazila '{$upazilaName}' exists in multiple districts. District name is required in Excel.",
                    ];
                    continue;
                }
            }

            // If district wasn't in Excel, but upazila was unique nationally: inherit district and division
            if (!$districtId && $upazila && $upazila->upazila_district) {
                $districtId = $upazila->upazila_district->district_id;
                $divisionId = $upazila->upazila_district->district_division_id;
            }

            // Fallback inheritance from default institution if row lacks location
            if (!$districtId && $defaultInst && $defaultInst->district_id) {
                $districtId = $defaultInst->district_id;
                $divisionId = $defaultInst->division_id;
            }
            if (!$upazilaId && $defaultInst && $defaultInst->upazila_id) {
                $upazilaId = $defaultInst->upazila_id;
            }

            // Validation: District & Upazila cannot be guessed/predicted; they must be provided or matched
            if (!$districtId) {
                $skipped++;
                $skippedItems[] = [
                    'row'         => $rowNum,
                    'name'        => $teacherName,
                    'phone'       => $phone ?: '-',
                    'institution' => $instName ?: '-',
                    'subject'     => $subject ?: '-',
                    'class'       => $className ?: '-',
                    'upazila'     => $upazilaName ?: '-',
                    'district'    => $districtName ?: '-',
                    'address'     => $address ?: '-',
                    'reason'      => 'District is required for teacher location and cannot be predicted.',
                ];
                continue;
            }

            if (!$upazilaId) {
                $skipped++;
                $skippedItems[] = [
                    'row'         => $rowNum,
                    'name'        => $teacherName,
                    'phone'       => $phone ?: '-',
                    'institution' => $instName ?: '-',
                    'subject'     => $subject ?: '-',
                    'class'       => $className ?: '-',
                    'upazila'     => $upazilaName ?: '-',
                    'district'    => $district ? ($district->district_name) : ($districtName ?: '-'),
                    'address'     => $address ?: '-',
                    'reason'      => 'Upazila is required for teacher location and cannot be predicted.',
                ];
                continue;
            }

            // If division was passed and divisionId not resolved yet:
            if (!$divisionId && $divisionName !== '') {
                $div = \App\Models\backend\Division::where('name', 'like', "%{$divisionName}%")
                    ->orWhere('bn_name', 'like', "%{$divisionName}%")
                    ->first();
                if ($div) {
                    $divisionId = $div->id;
                }
            }

            // Resolve or create Institution
            $institutionId = null;
            if ($instName !== '') {
                $instQuery = Institution::where('institution_name', $instName);
                if ($upazilaId) {
                    $inst = (clone $instQuery)->where('upazila_id', $upazilaId)->first();
                } else {
                    $inst = null;
                }

                if (!$inst && $districtId) {
                    $inst = (clone $instQuery)->where('district_id', $districtId)->first();
                }

                if (!$inst) {
                    $inst = $instQuery->first();
                }

                if ($inst) {
                    $updateData = [];
                    if (!$inst->upazila_id && $upazilaId) {
                        $updateData['upazila_id'] = $upazilaId;
                    }
                    if (!$inst->district_id && $districtId) {
                        $updateData['district_id'] = $districtId;
                    }
                    if (!$inst->division_id && $divisionId) {
                        $updateData['division_id'] = $divisionId;
                    }
                    if (!$inst->address && $address !== '') {
                        $updateData['address'] = $address;
                    }
                    if (!empty($updateData)) {
                        $inst->update($updateData);
                    }
                    $institutionId = $inst->id;
                } else {
                    $inst = Institution::create([
                        'institution_name' => $instName,
                        'upazila_id'       => $upazilaId,
                        'district_id'      => $districtId,
                        'division_id'      => $divisionId,
                        'address'          => $address !== '' ? $address : null,
                        'status'           => 1,
                    ]);
                    $institutionId = $inst->id;
                }
            } elseif ($defaultInst) {
                $institutionId = $defaultInst->id;
                if (!$districtId && $defaultInst->district_id) {
                    $districtId = $defaultInst->district_id;
                    $divisionId = $defaultInst->division_id;
                }
                if (!$upazilaId && $defaultInst->upazila_id) {
                    $upazilaId = $defaultInst->upazila_id;
                }
            }

            $designation = trim($row['designation'] ?? '');
            $department = trim($row['department'] ?? '');
            $statusRaw = trim($row['status'] ?? 'Active');
            $status = in_array(strtolower($statusRaw), ['1', 'active', 'true', 'সক্রিয়']) ? 1 : 0;

            // Duplicate Check Policy:
            $existingTeacher = null;
            if ($phone !== '') {
                $existingTeacher = Teacher::where('phone', $phone)->first();
            } elseif ($institutionId) {
                $existingTeacher = Teacher::where('teacher_name', $teacherName)
                    ->where('institution_id', $institutionId)
                    ->first();
            } else {
                $existingTeacher = Teacher::where('teacher_name', $teacherName)->first();
            }

            if ($existingTeacher) {
                // If existing teacher is missing institution/location and incoming row has it, update & backfill
                if (!$existingTeacher->institution_id && $institutionId) {
                    $existingTeacher->update([
                        'institution_id' => $institutionId,
                        'upazila_id'     => $existingTeacher->upazila_id ?: $upazilaId,
                        'district_id'    => $existingTeacher->district_id ?: $districtId,
                        'division_id'    => $existingTeacher->division_id ?: $divisionId,
                        'address'        => $existingTeacher->address ?: ($address !== '' ? $address : null),
                        'subject'        => $existingTeacher->subject ?: ($subject ?: null),
                        'class_name'     => $existingTeacher->class_name ?: ($className ?: null),
                    ]);
                    $inserted++;
                    $insertedItems[] = [
                        'row'         => $rowNum,
                        'name'        => $teacherName,
                        'phone'       => $phone ?: '-',
                        'institution' => $instName ?: ($existingTeacher->institution?->institution_name ?: '-'),
                        'subject'     => $subject ?: '-',
                        'class'       => $className ?: '-',
                        'upazila'     => $upazila ? $upazila->upazila_name : ($upazilaName ?: '-'),
                        'district'    => $district ? $district->district_name : ($districtName ?: '-'),
                        'address'     => $address ?: '-',
                        'action'      => 'updated',
                    ];
                    continue;
                }

                $skipped++;
                $skippedItems[] = [
                    'row'         => $rowNum,
                    'name'        => $teacherName,
                    'phone'       => $phone ?: '-',
                    'institution' => $instName ?: ($existingTeacher->institution?->institution_name ?: '-'),
                    'subject'     => $subject ?: '-',
                    'class'       => $className ?: '-',
                    'upazila'     => $upazila ? $upazila->upazila_name : ($upazilaName ?: '-'),
                    'district'    => $district ? $district->district_name : ($districtName ?: '-'),
                    'address'     => $address ?: '-',
                    'reason'      => $phone !== '' ? "Phone '{$phone}' already exists for Teacher '{$existingTeacher->teacher_name}'" : "Teacher '{$teacherName}' already exists",
                ];
                continue;
            }

            try {
                Teacher::create([
                    'teacher_name'   => $teacherName,
                    'phone'          => $phone !== '' ? $phone : null,
                    'institution_id' => $institutionId,
                    'designation'    => $designation ?: null,
                    'department'     => $department ?: null,
                    'subject'        => $subject ?: null,
                    'class_name'     => $className ?: null,
                    'upazila_id'     => $upazilaId,
                    'district_id'    => $districtId,
                    'division_id'    => $divisionId,
                    'address'        => $address !== '' ? $address : null,
                    'status'         => $status,
                ]);
                $inserted++;
                $insertedItems[] = [
                    'row'         => $rowNum,
                    'name'        => $teacherName,
                    'phone'       => $phone ?: '-',
                    'institution' => $instName ?: '-',
                    'subject'     => $subject ?: '-',
                    'class'       => $className ?: '-',
                    'upazila'     => $upazila ? $upazila->upazila_name : ($upazilaName ?: '-'),
                    'district'    => $district ? $district->district_name : ($districtName ?: '-'),
                    'address'     => $address ?: '-',
                    'action'      => 'inserted',
                ];
            } catch (\Throwable $e) {
                $errors[] = [
                    'row'     => $rowNum,
                    'name'    => $teacherName,
                    'phone'   => $phone ?: '-',
                    'message' => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'ok'             => true,
            'inserted'       => $inserted,
            'skipped'        => $skipped,
            'inserted_items' => $insertedItems,
            'skipped_items'  => $skippedItems,
            'errors'         => $errors,
        ]);
    }

    public function listAjax(Request $request)
    {
        if (!Schema::hasTable('teachers')) {
            return response()->json([
                'draw' => (int) $request->input('draw'),
                'iTotalRecords' => 0,
                'iTotalDisplayRecords' => 0,
                'aaData' => [],
            ]);
        }

        $columns = [
            'id',
            'teacher_name',
            'phone',
            'institution_name',
            'designation',
            'department',
            'subject',
            'class_name',
            'upazila',
            'district',
            'division',
            'address',
            'status',
            'id'
        ];
        $draw = (int) $request->input('draw');
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);
        $orderIndex = (int) $request->input('order.0.column', 0);
        $orderDirection = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $search = trim($request->input('search.value', ''));

        $query = Teacher::query()
            ->leftJoin('institutions as i', 'i.id', '=', 'teachers.institution_id')
            ->leftJoin('upazilas as tu', 'tu.id', '=', 'teachers.upazila_id')
            ->leftJoin('districts as td', 'td.district_id', '=', 'teachers.district_id')
            ->leftJoin('divisions as tdiv', 'tdiv.id', '=', 'teachers.division_id')
            ->leftJoin('upazilas as iu', 'iu.id', '=', 'i.upazila_id')
            ->leftJoin('districts as idist', 'idist.district_id', '=', 'i.district_id')
            ->leftJoin('divisions as idiv', 'idiv.id', '=', 'i.division_id')
            ->leftJoin('districts as tud', 'tud.district_id', '=', 'tu.upazila_district_id')
            ->leftJoin('districts as iud', 'iud.district_id', '=', 'iu.upazila_district_id')
            ->leftJoin('divisions as tddiv', 'tddiv.id', '=', 'td.district_division_id')
            ->leftJoin('divisions as iddiv', 'iddiv.id', '=', 'idist.district_division_id')
            ->select(
                'teachers.*',
                'i.institution_name as inst_name',
                DB::raw("COALESCE(i.institution_name) as institution_name"),
                DB::raw("COALESCE(tu.upazila_name, iu.upazila_name) as display_upazila"),
                DB::raw("COALESCE(td.district_name, idist.district_name, tud.district_name, iud.district_name) as display_district"),
                DB::raw("COALESCE(tddiv.name, tddiv.bn_name, iddiv.name, iddiv.bn_name, tdiv.name, tdiv.bn_name, idiv.name, idiv.bn_name) as display_division"),
                DB::raw("COALESCE(teachers.address, i.address) as display_address")
            );

        $total = (clone $query)->count('teachers.id');

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('teachers.teacher_name', 'like', "%{$search}%")
                    ->orWhere('teachers.phone', 'like', "%{$search}%")
                    ->orWhere('teachers.designation', 'like', "%{$search}%")
                    ->orWhere('teachers.department', 'like', "%{$search}%")
                    ->orWhere('teachers.subject', 'like', "%{$search}%")
                    ->orWhere('teachers.class_name', 'like', "%{$search}%")
                    ->orWhere('teachers.address', 'like', "%{$search}%")
                    ->orWhere(DB::raw("COALESCE(tu.upazila_name, iu.upazila_name)"), 'like', "%{$search}%")
                    ->orWhere(DB::raw("COALESCE(td.district_name, idist.district_name, tud.district_name, iud.district_name)"), 'like', "%{$search}%")
                    ->orWhere(DB::raw("COALESCE(tdiv.name, idiv.name, tddiv.name, iddiv.name)"), 'like', "%{$search}%")
                    ->orWhere(DB::raw("COALESCE(tdiv.bn_name, idiv.bn_name, tddiv.bn_name, iddiv.bn_name)"), 'like', "%{$search}%")
                    ->orWhere('i.institution_name', 'like', "%{$search}%")
                    ->orWhere('i.code', 'like', "%{$search}%");
            });
        }

        // =========================================================================
        // COLUMN-WISE FILTERS (Subject, Class, Upazila, District, Division)
        // =========================================================================
        $filterSubject = trim((string) ($request->input('filter_subject') ?: $request->input('columns.6.search.value', '')));
        if ($filterSubject !== '') {
            $query->where('teachers.subject', 'like', "%{$filterSubject}%");
        }

        $filterClass = trim((string) ($request->input('filter_class') ?: $request->input('columns.7.search.value', '')));
        if ($filterClass !== '') {
            $query->where('teachers.class_name', 'like', "%{$filterClass}%");
        }

        $filterUpazila   = trim((string) ($request->input('filter_upazila') ?: $request->input('columns.8.search.value', '')));
        $filterUpazilaId = $request->input('filter_upazila_id');
        $filterDistrict   = trim((string) ($request->input('filter_district') ?: $request->input('columns.9.search.value', '')));
        $filterDistrictId = $request->input('filter_district_id');
        $filterDivision   = trim((string) ($request->input('filter_division') ?: $request->input('columns.10.search.value', '')));
        $filterDivisionId = $request->input('filter_division_id');

        // Hierarchical Specific-Wins Filtering aligned 1-to-1 with COALESCE display priority:
        // Teacher's own valid location -> Institution's location -> Upazila's parent district.
        // Using COALESCE prevents a teacher whose own district_id is Chandpur from matching
        // an unrelated institution's district_id (Mymensingh) via OR.
        if (!empty($filterUpazilaId)) {
            $query->whereRaw('COALESCE(tu.id, iu.id) = ?', [$filterUpazilaId]);
        } elseif ($filterUpazila !== '') {
            $query->where(DB::raw("COALESCE(tu.upazila_name, iu.upazila_name)"), 'like', "%{$filterUpazila}%");
        } elseif (!empty($filterDistrictId)) {
            $query->where(function ($q) use ($filterDistrictId, $filterDistrict) {
                $q->whereRaw('COALESCE(td.district_id, idist.district_id, tud.district_id, iud.district_id) = ?', [$filterDistrictId]);

                if ($filterDistrict !== '') {
                    $q->orWhereRaw('COALESCE(td.district_name, idist.district_name, tud.district_name, iud.district_name) = ?', [$filterDistrict]);
                }
            });
        } elseif ($filterDistrict !== '') {
            $query->where(DB::raw("COALESCE(td.district_name, idist.district_name, tud.district_name, iud.district_name)"), 'like', "%{$filterDistrict}%");
        } elseif (!empty($filterDivisionId)) {
            $query->whereRaw(
                'COALESCE(tddiv.id, iddiv.id, tud.district_division_id, iud.district_division_id, tdiv.id, idiv.id) = ?',
                [$filterDivisionId]
            );
        } elseif ($filterDivision !== '') {
            $query->where(function ($q) use ($filterDivision) {
                $q->where(DB::raw("COALESCE(tddiv.name, iddiv.name, tdiv.name, idiv.name)"), 'like', "%{$filterDivision}%")
                  ->orWhere(DB::raw("COALESCE(tddiv.bn_name, iddiv.bn_name, tdiv.bn_name, idiv.bn_name)"), 'like', "%{$filterDivision}%");
            });
        }

        $filtered = (clone $query)->count('teachers.id');
        $orderColumn = $columns[$orderIndex] ?? 'id';
        $orderMap = [
            'institution_name' => 'institution_name',
            'upazila'          => 'display_upazila',
            'district'         => 'display_district',
            'division'         => 'display_division',
            'address'          => 'display_address',
        ];
        $orderBy = $orderMap[$orderColumn] ?? 'teachers.' . $orderColumn;
        if ($orderColumn === 'institution_name') {
            $orderBy = 'institution_name';
        }
        $query->orderBy($orderBy, $orderDirection);

        $rows = $query->skip($start)->take($length)->get();
        $ratingMap = \App\Models\backend\MrRating::summaryMapFor(
            \App\Models\backend\MrRating::TYPE_TEACHER,
            $rows->pluck('id')->all()
        );

        $data = $rows->map(function ($teacher) use ($ratingMap) {
            $status = $teacher->status
                ? '<span class="bg-success-focus text-success-600 border border-success-main px-12 py-4 radius-4 fw-medium text-sm">Active</span>'
                : '<span class="bg-danger-focus text-danger-600 border border-danger-main px-12 py-4 radius-4 fw-medium text-sm">Inactive</span>';

            $editUrl = Route::has('teacher.teachers.editModal')
                ? route('teacher.teachers.editModal', $teacher->id)
                : '#';
            $deleteUrl = Route::has('teacher.teachers.destroy')
                ? route('teacher.teachers.destroy', $teacher->id)
                : '#';

            $actions = '<div class="d-inline-flex align-items-center justify-content-end gap-1 w-100">'
                . '<a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-success-focus text-success-main AjaxModal" data-ajax-modal="' . $editUrl . '" data-size="xl" data-onload="TeachersIndex.onLoad" data-onsuccess="TeachersIndex.onSaved" title="Edit"><iconify-icon icon="lucide:edit"></iconify-icon></a>'
                . '<a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-danger-focus text-danger-main btn-teacher-delete" data-url="' . $deleteUrl . '" title="Delete"><iconify-icon icon="mdi:delete"></iconify-icon></a>'
                . '</div>';

            $teacherName = $teacher->teacher_name;
            // $institutionName = Str::limit($teacher->institution_name ?: $teacher->inst_name ?: $teacher->inst_name2, 20, '...');
            $institutionName = $teacher->institution_name ?: $teacher->inst_name ?: $teacher->inst_name2;
            $ratingCell = \App\Models\backend\MrRating::columnHtmlFor((int) $teacher->id, $ratingMap);

            return [
                (int) $teacher->id,
                e($teacherName ?: '-'),
                e($teacher->phone ?: '-'),
                e($institutionName ?: '-'),
                e($teacher->designation ?: '-'),
                e($teacher->department ?: '-'),
                e($teacher->subject ?: '-'),
                e($teacher->class_name ?: '-'),
                e($teacher->display_upazila ?: '-'),
                e($teacher->display_district ?: '-'),
                e($teacher->display_division ?: '-'),
                e($teacher->display_address ?: '-'),
                $ratingCell,
                $status,
                $actions,
            ];
        })->values();

        return response()->json([
            'draw' => $draw,
            'iTotalRecords' => $total,
            'iTotalDisplayRecords' => $filtered,
            'aaData' => $data,
        ]);
    }

    public function store(Request $request)
    {
        if (!Schema::hasTable('teachers')) {
            return response()->json(['ok' => false, 'msg' => 'Teachers table not migrated yet.'], 422);
        }
        $teacher = Teacher::create($this->validated($request));
        $teacher->loadMissing(['institution.upazila', 'institution.district', 'institution.division', 'upazila', 'district', 'division']);

        $inst     = $teacher->institution;
        $upazila  = $teacher->upazila ?? $inst?->upazila;
        $district = $teacher->district ?? $inst?->district;
        $division = $teacher->division ?? $inst?->division;

        return response()->json([
            'ok'               => true,
            'id'               => $teacher->id,
            'teacher_name'     => $teacher->teacher_name,
            'phone'            => $teacher->phone ?? '',
            'institution_id'   => $teacher->institution_id,
            'institution_name' => $inst?->institution_name ?? '',
            'upazila_id'       => $upazila?->id,
            'upazila_name'     => $upazila?->upazila_name ?? '',
            'district_id'      => $district?->district_id,
            'district_name'    => $district?->district_name ?? '',
            'division_id'      => $division?->id,
            'division_name'    => $division?->name ?? ($division?->bn_name ?? ''),
            'address'          => $teacher->address ?: ($inst?->address ?? ''),
            'msg'              => 'Teacher created successfully.',
        ]);
    }

    public function update(Request $request, Teacher $teacher)
    {
        $teacher->update($this->validated($request, $teacher));

        return response()->json(['ok' => true, 'msg' => 'Teacher updated.']);
    }

    public function destroy(Teacher $teacher)
    {
        $teacher->delete();

        return response()->json(['ok' => true, 'msg' => 'Teacher deleted.']);
    }

    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'min:1'],
        ]);

        $deleted = 0;
        DB::transaction(function () use ($validated, &$deleted) {
            $items = Teacher::whereIn('id', $validated['ids'])->get();
            foreach ($items as $item) {
                $item->delete();
                $deleted++;
            }
        });

        return response()->json([
            'ok'  => true,
            'msg' => $deleted . ' teacher(s) deleted.',
        ]);
    }

    public function institutionsSelect2(Request $request)
    {
        $term = trim($request->input('q', ''));
        $upazilaId = $request->input('upazila_id');
        $institutions = Institution::query()
            ->with(['upazila', 'district', 'division'])
            ->when($upazilaId, function ($q) use ($upazilaId) {
                $q->where(function ($sub) use ($upazilaId) {
                    $sub->where('upazila_id', $upazilaId)
                        ->orWhereHas('teachers', fn($t) => $t->where('upazila_id', $upazilaId));
                });
            })
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($b) use ($term) {
                    $b->where('institution_name', 'like', "%{$term}%")
                        ->orWhere('code', 'like', "%{$term}%");
                });
            })
            ->orderBy('institution_name')
            ->limit(30)
            ->get();

        return response()->json(['results' => $institutions->map(function ($inst) {
            $name = $inst->institution_name ?: $inst->name;
            return [
                'id'            => $inst->id,
                'text'          => $name . ($inst->code ? " ({$inst->code})" : ''),
                'upazila_id'    => $inst->upazila_id,
                'upazila_name'  => $inst->upazila?->upazila_name ?? '',
                'district_id'   => $inst->district_id,
                'district_name' => $inst->district?->district_name ?? '',
                'division_id'   => $inst->division_id,
                'division_name' => $inst->division?->name ?? ($inst->division?->bn_name ?? ''),
                'address'       => $inst->address ?? '',
            ];
        })->values()]);
    }

    public function select2(Request $request)
    {
        $term = trim($request->input('q', ''));
        $teachers = Teacher::query()
            ->with(['institution.district', 'institution.upazila', 'district', 'upazila'])
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($b) use ($term) {
                    $b->where('phone', 'like', "%{$term}%")
                        ->orWhere('teacher_name', 'like', "%{$term}%");
                });
            })
            ->orderBy('id', 'desc')
            ->limit(30)
            ->get();

        return response()->json([
            'results' => $teachers->map(function ($teacher) {
                $inst = $teacher->institution;
                $districtName = $teacher->district?->district_name ?? ($inst?->district?->district_name ?? '');
                $upazilaName = $teacher->upazila?->upazila_name ?? ($inst?->upazila?->upazila_name ?? '');
                $locParts = array_filter([$upazilaName, $districtName]);
                $locationStr = !empty($locParts) ? implode(', ', $locParts) : '';

                $phone = $teacher->phone ?: '';
                $text = $phone ? "{$phone} — {$teacher->teacher_name}" : $teacher->teacher_name;
                if ($inst?->institution_name) {
                    $text .= " ({$inst->institution_name})";
                }

                return [
                    'id'               => $teacher->id,
                    'text'             => $text,
                    'teacher_name'     => $teacher->teacher_name,
                    'phone'            => $teacher->phone ?? '',
                    'institution_id'   => $teacher->institution_id,
                    'institution_name' => $inst?->institution_name ?? '',
                    'district'         => $districtName,
                    'upazila'          => $upazilaName,
                    'location'         => $locationStr,
                    'address'          => $teacher->address ?: ($inst?->address ?? ''),
                ];
            })->values(),
        ]);
    }

    private function validated(Request $request, ?Teacher $teacher = null): array
    {
        $data = $request->validate([
            'teacher_name' => ['required', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:50'],
            'institution_id' => ['nullable', 'integer', 'exists:institutions,id'],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'subject' => ['nullable'],
            'class_name' => ['nullable'],
            'upazila_id' => ['nullable', 'integer'],
            'district_id' => ['nullable', 'integer'],
            'division_id' => ['nullable', 'integer'],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'boolean'],
        ]);

        // Clean phone number (format BD with leading 0)
        if (!empty($data['phone']) && function_exists('clean_phone_number')) {
            $data['phone'] = clean_phone_number($data['phone']);
        }

        // Sync location from institution if institution is provided
        if (!empty($data['institution_id'])) {
            $inst = Institution::find($data['institution_id']);
            if ($inst) {
                $data['upazila_id']  = $data['upazila_id'] ?? $inst->upazila_id;
                $data['district_id'] = $data['district_id'] ?? $inst->district_id;
                $data['division_id'] = $data['division_id'] ?? $inst->division_id;
                if (empty($data['address']) && !empty($inst->address)) {
                    $data['address'] = $inst->address;
                }
            }
        }

        // Resolve department: if select2 sent department ID (numeric), convert to department_name
        if (!empty($data['department']) && ctype_digit((string) $data['department'])) {
            $dept = Department::find((int) $data['department']);
            if ($dept) {
                $data['department'] = $dept->department_name;
            }
        }

        // Resolve multiple subjects: strictly validate against backend subjects (or existing teacher subjects)
        $rawSubject = $request->input('subject');
        if (is_array($rawSubject)) {
            $subjectNames = [];
            foreach ($rawSubject as $s) {
                $s = trim((string) $s);
                if ($s === '') continue;
                $subj = ctype_digit($s)
                    ? Subject::find((int) $s)
                    : Subject::whereRaw('LOWER(TRIM(subject_name)) = ?', [strtolower($s)])->first();

                if ($subj) {
                    $subjectNames[] = $subj->subject_name;
                } elseif ($teacher && in_array(strtolower($s), array_map('strtolower', array_map('trim', explode(',', (string) $teacher->subject))), true)) {
                    $subjectNames[] = $s;
                }
            }
            $data['subject'] = !empty($subjectNames) ? mb_substr(implode(', ', array_unique($subjectNames)), 0, 255) : null;
        } elseif (is_string($rawSubject)) {
            $trimmed = trim($rawSubject);
            if ($trimmed !== '') {
                $subj = ctype_digit($trimmed)
                    ? Subject::find((int) $trimmed)
                    : Subject::whereRaw('LOWER(TRIM(subject_name)) = ?', [strtolower($trimmed)])->first();
                if ($subj) {
                    $data['subject'] = $subj->subject_name;
                } elseif ($teacher && in_array(strtolower($trimmed), array_map('strtolower', array_map('trim', explode(',', (string) $teacher->subject))), true)) {
                    $data['subject'] = $trimmed;
                } else {
                    $data['subject'] = null;
                }
            } else {
                $data['subject'] = null;
            }
        } else {
            $data['subject'] = null;
        }

        // Resolve multiple classes: strictly validate against backend classes (or existing teacher classes)
        $rawClass = $request->input('class_name');
        if (is_array($rawClass)) {
            $classNames = [];
            foreach ($rawClass as $c) {
                $c = trim((string) $c);
                if ($c === '') continue;
                $cls = ctype_digit($c)
                    ? CourseClass::find((int) $c)
                    : CourseClass::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($c)])->first();

                if ($cls) {
                    $classNames[] = $cls->name;
                } elseif ($teacher && in_array(strtolower($c), array_map('strtolower', array_map('trim', explode(',', (string) $teacher->class_name))), true)) {
                    $classNames[] = $c;
                }
            }
            $data['class_name'] = !empty($classNames) ? mb_substr(implode(', ', array_unique($classNames)), 0, 100) : null;
        } elseif (is_string($rawClass)) {
            $trimmed = trim($rawClass);
            if ($trimmed !== '') {
                $cls = ctype_digit($trimmed)
                    ? CourseClass::find((int) $trimmed)
                    : CourseClass::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($trimmed)])->first();
                if ($cls) {
                    $data['class_name'] = $cls->name;
                } elseif ($teacher && in_array(strtolower($trimmed), array_map('strtolower', array_map('trim', explode(',', (string) $teacher->class_name))), true)) {
                    $data['class_name'] = $trimmed;
                } else {
                    $data['class_name'] = null;
                }
            } else {
                $data['class_name'] = null;
            }
        } else {
            $data['class_name'] = null;
        }

        return $data;
    }
}
