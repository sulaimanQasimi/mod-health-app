<?php

namespace App\Http\Controllers;

use App\Jobs\SendNewHospitalizationNotification;
use App\Models\Appointment;
use App\Models\Bed;
use App\Models\Department;
use App\Models\FoodType;
use App\Models\Hospitalization;
use App\Models\ICU;
use App\Models\LabType;
use App\Models\Medicine;
use App\Models\MedicineType;
use App\Models\MedicineUsageType;
use App\Models\OperationType;
use App\Models\Relation;
use App\Models\Room;
use App\Models\User;
use App\Models\Doctor;
use App\Models\DiabetesChart;
use App\Models\Nurse;
use App\Models\NurseNote;
use App\Models\MedicationAdministrationRecord;
use Carbon\Carbon;
use Hekmatinasser\Verta\Verta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Excel;
use HanifHefaz\Dcter\Dcter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as WriterXlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Mpdf\Mpdf;

class HospitalizationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        
        // Base query with eager loading and select optimization
        $query = Hospitalization::select([
            'hospitalizations.id',
            'hospitalizations.appointment_id',
            'hospitalizations.department_id',
            'hospitalizations.patient_id',
            'hospitalizations.room_id',
            'hospitalizations.bed_id',
            'hospitalizations.doctor_id',
            'hospitalizations.reason',
            'hospitalizations.created_at',
        ])
            ->where('hospitalizations.branch_id', $branchId)
            ->where('hospitalizations.is_discharged', '0')
            ->visibleForAuthUserDepartment()
            ->with([
                'patient:id,name,id_card,father_name',
                'room:id,name',
                'bed:id,number',
                'doctor:id,name',
                'department:id,name',
            ]);

        // Optimized search using joins instead of whereHas for better performance
        if ($request->filled('search')) {
            $search = $request->search;
            $query->leftJoin('patients', 'hospitalizations.patient_id', '=', 'patients.id')
                ->leftJoin('rooms', 'hospitalizations.room_id', '=', 'rooms.id')
                ->leftJoin('beds', 'hospitalizations.bed_id', '=', 'beds.id')
                ->leftJoin('doctors', 'hospitalizations.doctor_id', '=', 'doctors.id')
                ->where(function($q) use ($search) {
                    $q->where('patients.name', 'like', "%{$search}%")
                      ->orWhere('patients.id_card', 'like', "%{$search}%")
                      ->orWhere('patients.father_name', 'like', "%{$search}%")
                      ->orWhere('rooms.name', 'like', "%{$search}%")
                      ->orWhere('beds.number', 'like', "%{$search}%")
                      ->orWhere('doctors.name', 'like', "%{$search}%")
                      ->orWhere('hospitalizations.reason', 'like', "%{$search}%");
                })
                ->groupBy('hospitalizations.id');
        }

        // Room filter
        if ($request->filled('room_id')) {
            $query->where('hospitalizations.room_id', $request->room_id);
        }

        // Date from filter (Jalali/Dari from datepicker_dari, parsed with Verta)
        if ($request->filled('date_from')) {
            $query->whereDate('hospitalizations.created_at', '>=', Verta::parse($request->date_from)->datetime());
        }

        // Date to filter (Jalali/Dari from datepicker_dari, parsed with Verta)
        if ($request->filled('date_to')) {
            $query->whereDate('hospitalizations.created_at', '<=', Verta::parse($request->date_to)->datetime());
        }

        // Use Laravel's default pagination
        $hospitalizations = $query->orderBy('hospitalizations.id', 'desc')
            ->paginate(25)
            ->withQueryString();

        // Transform data with jalali date
        $hospitalizations->getCollection()->transform(function ($hospitalization) {
            $hospitalization->jalali_date = $hospitalization->created_at 
                ? \HanifHefaz\Dcter\Dcter::GregorianToJalali($hospitalization->created_at->format('Y-m-d'))
                : 'Not set';
            return $hospitalization;
        });

        // Get filter options - optimized with select
        $rooms = \App\Models\Room::select('id', 'name')
            // ->where('branch_id', $branchId)
            ->orderBy('name')
            ->get();
        
        return view('pages.hospitalizations.index', compact('hospitalizations', 'rooms'));
    }
    
    public function discharged(Request $request)
    {
        $rooms = Room::select('id', 'name')->orderBy('name')->get();
        $doctors = Doctor::where('active_status', true)->orderBy('name')->get();

        // DataTables sends `draw`; some clients omit X-Requested-With — still return JSON.
        if ($request->ajax() || $request->has('draw')) {
            $hospitalizations = $this->buildDischargedHospitalizationsQuery($request)
                ->with(['patient', 'room', 'bed', 'doctor'])
                ->orderByDesc('hospitalizations.discharged_at')
                ->orderByDesc('hospitalizations.id')
                ->get()
                ->map(function ($hospitalization) {
                    return $this->mapDischargedHospitalizationRow($hospitalization);
                });

            return response()->json([
                'data' => $hospitalizations,
            ]);
        }

        return view('pages.hospitalizations.discharged', compact('rooms', 'doctors'));
    }

    /**
     * Filters for the discharged hospitalizations DataTables endpoint.
     */
    private function buildDischargedHospitalizationsQuery(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $query = Hospitalization::query()
            ->where('hospitalizations.branch_id', $branchId)
            ->where('hospitalizations.is_discharged', '1')
            ->visibleForAuthUserDepartment();

        $patientId = (int) $request->input('patient_id', 0);
        if ($patientId > 0) {
            $query->where('hospitalizations.patient_id', $patientId);
        }

        $searchTerm = trim((string) $request->input('filter_search', ''));
        if ($searchTerm !== '') {
            $like = '%'.$searchTerm.'%';
            $query->whereHas('patient', function ($pq) use ($like) {
                $pq->where('name', 'like', $like);
            });
        }

        if ($request->filled('room_id')) {
            $query->where('hospitalizations.room_id', $request->room_id);
        }

        if ($request->filled('doctor_id')) {
            $query->where('hospitalizations.doctor_id', $request->doctor_id);
        }

        if ($request->filled('discharge_date_from')) {
            try {
                $query->whereDate('hospitalizations.discharged_at', '>=', Verta::parse($request->discharge_date_from)->datetime());
            } catch (\Exception $e) {
            }
        }
        if ($request->filled('discharge_date_to')) {
            try {
                $query->whereDate('hospitalizations.discharged_at', '<=', Verta::parse($request->discharge_date_to)->datetime());
            } catch (\Exception $e) {
            }
        }

        return $query;
    }

    private function mapDischargedHospitalizationRow(Hospitalization $hospitalization): Hospitalization
    {
        if ($hospitalization->created_at) {
            $hospitalization->jalali_date = Dcter::GregorianToJalali($hospitalization->created_at->format('Y-m-d'));
        } else {
            $hospitalization->jalali_date = 'Not set';
        }

        if ($hospitalization->discharged_at) {
            $hospitalization->jalali_discharged_at = Dcter::GregorianToJalali(Dcter::Carbonize($hospitalization->discharged_at)->format('Y-m-d'));
        } else {
            $hospitalization->jalali_discharged_at = 'Not set';
        }

        return $hospitalization;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'reason' => 'required',
            'remarks' => 'required',
            'room_id' => 'required',
            'patient_id' => 'required',
            'doctor_id' => 'nullable|exists:doctors,id',
            'bed_id' => 'required',
            'appointment_id' => 'required',
            'department_id' => 'nullable|exists:departments,id',
            'is_discharged' => 'nullable',
            'discharge_remark' => 'nullable',
            'branch_id' => 'required',
            'discharge_status' => 'nullable',
            'food_type_id' => 'nullable',
            'patinet_companion' => 'nullable',
            'companion_father_name' => 'nullable',
            'relation_to_patient' => 'nullable',
            'companion_card_type' => 'nullable',
            'discharged_at' => 'nullable',
            'under_review_id' => 'nullable',
            'i_c_u_id' => 'nullable',
        ]);

        // If doctor_id is not provided or doesn't exist, try to get it from appointment
        if (empty($data['doctor_id'])) {
            $appointment = \App\Models\Appointment::find($data['appointment_id']);
            if ($appointment && $appointment->doctor_id) {
                // Verify the doctor exists in doctors table
                if (\App\Models\Doctor::where('id', $appointment->doctor_id)->exists()) {
                    $data['doctor_id'] = $appointment->doctor_id;
                }
            }
        }

        // If still no doctor_id, try to get from authenticated user's doctor relationship
        if (empty($data['doctor_id']) && auth()->user()) {
            $user = auth()->user();
            if ($user->doctor) {
                $data['doctor_id'] = $user->doctor->id;
            }
        }

        // If still no valid doctor_id, set to null (since it's nullable)
        if (!empty($data['doctor_id']) && !\App\Models\Doctor::where('id', $data['doctor_id'])->exists()) {
            $data['doctor_id'] = null;
        }

        if (isset($data['food_type_id'])) {
            $data['food_type_id'] = json_encode($data['food_type_id']);
        } else {
            $data['food_type_id'] = null;
        }

        if (empty($data['department_id'])) {
            $appointment = $appointment ?? Appointment::find($data['appointment_id']);
            $data['department_id'] = $appointment?->department_id
                ?: Room::where('id', $data['room_id'])->value('department_id');
        }

        $room = Room::find($data['room_id']);
        if ($request->filled('department_id') && $room && ! empty($data['department_id']) && (int) $room->department_id !== (int) $data['department_id']) {
            return redirect()->back()
                ->withInput()
                ->with('error', localize('global.room_must_match_selected_department') ?: 'The selected room must belong to the chosen department.');
        }

        $hospitalization = Hospitalization::create($data);

        $occupied_bed = Bed::findOrFail($data['bed_id']);

        $occupied_bed->update(['is_occupied' => true]);
        $occupied_bed->save();

        if (!empty($data['i_c_u_id'])) {
            ICU::where('id', $data['i_c_u_id'])->update(['hospitalization_id' => $hospitalization->id]);
        }

        SendNewHospitalizationNotification::dispatch($hospitalization->created_by, $hospitalization->id);

        return redirect()->back()->with('success', localize('global.hospitalization_created_successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Hospitalization $hospitalization, Request $request)
    {
        if (! $hospitalization->userCanView()) {
            abort(403);
        }

        // Load only essential data for the main page - heavy data is now loaded via AJAX
        $operationTypes = OperationType::where('branch_id', auth()->user()->branch_id)->get();
        $labTypes = LabType::all();
        // Doctors will be loaded via API, no need to pass them here
        // $operation_doctors = Doctor::where('branch_id', auth()->user()->branch_id)
        //     ->where('active_status', true)
        //     ->get();
        $medicineTypes = MedicineType::all();
        $medicines = Medicine::all();
        $foodTypes = FoodType::all();
        $medicineUsageTypes = MedicineUsageType::all();

        // Load only basic hospitalization data with essential relationships
        $hospitalization->load([
            'patient',
            'doctor',
            'room',
            'bed',
            'appointment',
            'department',
            'bloodBanks.patient',
            'bloodBanks.department',
            'bloodBanks.tests',
            'vitalSigns.vitalSignType',
            'vitalSigns.schedules',
        ]);

        // Load current user's nurse relationship for auto-selection
        $currentUser = auth()->user()->load('nurse');

        // Rooms with at least one unoccupied bed (for change room/bed in icuAccordion)
        $roomsWithBeds = Room::where('branch_id', $hospitalization->branch_id)->whereHas('beds')->orderBy('name')->get(['id', 'name']);

        return view('pages.hospitalizations.show', compact(
            'hospitalization', 
            'operationTypes', 
            'labTypes', 
            'medicineTypes', 
            'medicines', 
            'foodTypes', 
            'medicineUsageTypes', 
            'currentUser',
            'roomsWithBeds'
        ));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Hospitalization $hospitalization)
    {
        if (! $hospitalization->userCanView()) {
            abort(403);
        }

        $rooms = Room::all();
        $beds = Bed::all();
        $foodTypes = FoodType::all();
        $relations = Relation::all();
        return view('pages.hospitalizations.edit',compact('hospitalization','rooms','beds','foodTypes','relations'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Hospitalization $hospitalization)
    {
        if (! $hospitalization->userCanView()) {
            abort(403);
        }

        $data = $request->validate([
            'is_discharged' => 'required',
            'discharge_remark' => 'required',
            'discharge_status' => 'required',
            'discharged_at' => 'required',
        ]);

        $hospitalization->update($data);

        $occupied_bed = Bed::findOrFail($hospitalization->bed_id);
        $occupied_bed->update(['is_occupied' => false]);
        $occupied_bed->save();

        return redirect()->route('hospitalizations.show', $hospitalization)->with('success', localize('global.hospitalization_updated_successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Hospitalization $hospitalization)
    {
        if (! $hospitalization->userCanView()) {
            abort(403);
        }

        $hospitalization->delete();

        return redirect()->back()->with('success', localize('global.hospitalization_deleted_successfully.') );
    }

    public function report()
    {
        $doctors = Doctor::orderBy('name')->get(['id', 'name']);
        $branchId = auth()->user()->branch_id;
        $rooms = Room::where('branch_id', $branchId)->orderBy('name')->get(['id', 'name']);
        $departments = Department::query()
            ->where('branch_id', $branchId)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('pages.hospitalizations.reports.index', compact('doctors', 'rooms', 'departments'));
    }

    /**
     * Base query for hospitalization report list / export (branch, department visibility, filters).
     */
    private function hospitalizationReportBaseQuery(Request $request)
    {
        $user = auth()->user();

        $query = DB::table('hospitalizations as h')
            ->join('appointments as appt', 'h.appointment_id', '=', 'appt.id')
            ->leftJoin('patients as p', 'h.patient_id', '=', 'p.id')
            ->leftJoin('branches as b', 'h.branch_id', '=', 'b.id')
            ->leftJoin('doctors as d', 'h.doctor_id', '=', 'd.id')
            ->leftJoin('rooms as rm', 'h.room_id', '=', 'rm.id')
            ->leftJoin('departments as dep', 'h.department_id', '=', 'dep.id')
            ->where('h.branch_id', $user->branch_id);

        if (! $user->hasRole(['admin', 'super_admin'])) {
            if ($user->department_id !== null) {
                $query->where('h.department_id', $user->department_id);
            } else {
                $query->whereRaw('0 = 1');
            }
        }

        if ($request->filled('patient_name')) {
            $query->where('p.name', 'like', '%' . $request->patient_name . '%');
        }

        if ($request->filled('department_id')) {
            $query->where('h.department_id', (int) $request->department_id);
        }

        if ($request->filled('discharge_status')) {
            $query->where('h.discharge_status', $request->discharge_status);
        }

        if ($request->filled('doctor_id')) {
            $query->where('h.doctor_id', $request->doctor_id);
        }

        if ($request->filled('room_id')) {
            $query->where('h.room_id', $request->room_id);
        }

        if ($request->filled('is_discharged') && $request->is_discharged !== '') {
            $query->where('h.is_discharged', (int) $request->is_discharged);
        }

        $dateFrom = $request->input('start', $request->input('from'));
        $dateTo = $request->input('end', $request->input('to'));

        if (filled($dateFrom)) {
            $query->whereDate('h.created_at', '>=', Verta::parse($dateFrom)->datetime());
        }
        if (filled($dateTo)) {
            $query->whereDate('h.created_at', '<=', Verta::parse($dateTo)->datetime());
        }

        if ($request->filled('discharge_start')) {
            $query->whereDate('h.discharged_at', '>=', Verta::parse($request->discharge_start)->datetime());
        }
        if ($request->filled('discharge_end')) {
            $query->whereDate('h.discharged_at', '<=', Verta::parse($request->discharge_end)->datetime());
        }

        return $query->select(
            'h.id',
            'h.created_at',
            'h.discharged_at',
            'h.is_discharged',
            'p.name as patient_name',
            'd.name as doctor_name',
            'b.name as branch_name',
            'rm.name as room_name',
            'dep.name as department_name',
            'h.discharge_status'
        );
    }

    /**
     * @param  \Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Collection  $items
     */
    private function decorateHospitalizationReportRows($items)
    {
        return $items->map(function ($row) {
            if (! empty($row->created_at)) {
                $row->jalali_created_at = Dcter::GregorianToJalali(Carbon::parse($row->created_at)->format('Y-m-d'));
            } else {
                $row->jalali_created_at = '—';
            }
            if (! empty($row->discharged_at)) {
                $row->jalali_discharged_at = Dcter::GregorianToJalali(Dcter::Carbonize($row->discharged_at)->format('Y-m-d'));
            } else {
                $row->jalali_discharged_at = '—';
            }

            return $row;
        });
    }

    public function reportSearch(Request $request)
    {
        $items = $this->decorateHospitalizationReportRows(
            $this->hospitalizationReportBaseQuery($request)->get()->unique('id')
        );

        return view('pages.hospitalizations.reports.report', ['items' => $items]);
    }

    public function exportReport(Request $request)
    {
        $data = json_decode($request->data, true);
        if (! is_array($data) || $data === []) {
            abort(422, 'No rows to export.');
        }

        $items = $this->decorateHospitalizationReportRows(
            $this->hospitalizationReportBaseQuery($request)->whereIn('h.id', $data)->get()->unique('id')
        );
        $reader = new Xlsx();
        $spreadsheet = $reader->load('report_templates/hospitalizations_report.xlsx');
        $sheet = $spreadsheet->getActiveSheet();
        $html = view('pages.hospitalizations.reports.pdf_report', ['items' => $items])->render();
        if ($request->type == 'pdf') {
            $mpdf = $this->createAppFontMpdf(['format' => 'A4-L']);
            $mpdf->WriteHTML($html);
            $mpdf->Output('pdf_report.pdf', 'D');
            return null;
        } else {
            $spreadsheet = $reader->load('report_templates/hospitalizations_report.xlsx');
            $sheet = $spreadsheet->getActiveSheet();
            foreach (['A' => 5, 'B' => 36, 'C' => 22, 'D' => 18, 'E' => 18, 'F' => 22, 'G' => 22, 'H' => 18, 'I' => 18] as $col => $w) {
                $sheet->getColumnDimension($col)->setWidth($w);
            }
            $row = 3;
            $lineNo = 0;

            foreach ($items as $item) {
                $lineNo++;
                $sheet->setCellValue('A' . $row, $lineNo);
                $sheet->setCellValue('B' . $row, $item->patient_name);
                $sheet->setCellValue('C' . $row, $item->department_name);
                $sheet->setCellValue('D' . $row, $item->room_name);
                $sheet->setCellValue('E' . $row, $item->discharge_status);
                $sheet->setCellValue('F' . $row, $item->doctor_name);
                $sheet->setCellValue('G' . $row, $item->branch_name);
                $sheet->setCellValue('H' . $row, $item->jalali_created_at);
                $sheet->setCellValue('I' . $row, $item->jalali_discharged_at);
                $row++;
            }

            $sheet->getStyle('A2:I' . max(2, $row - 1))->getAlignment()->setWrapText(true);

            return $this->exportResponse($spreadsheet);
        }
    }

    public function exportResponse($spreadsheet)
    {
        $writer = new WriterXlsx($spreadsheet);
        $response = new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        });
        $response->headers->set('Content-Type', 'application/vnd.ms-excel');
        $response->headers->set('Content-Disposition', 'attachment;filename="item_report.xls"');
        $response->headers->set('Cache-Control', 'max-age=0');
        return $response;
    }

    /**
     * Create an mPDF instance using the same Persian app font (mod_font.ttf).
     */
    private function createAppFontMpdf(array $options = []): Mpdf
    {
        $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $config = array_merge([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'directionality' => 'rtl',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => array_merge($fontDirs, [
                public_path('assets/fonts'),
            ]),
            'fontdata' => $fontData + [
                'persian_font' => [
                    'R' => 'mod_font.ttf',
                ],
            ],
            'default_font' => 'persian_font',
        ], $options);

        return new Mpdf($config);
    }

    public function updateHospitalization(Request $request, $id)
{
    $hospitalization = Hospitalization::findOrFail($id);
    if (! $hospitalization->userCanView()) {
        abort(403);
    }

    // Validate incoming request
    $data = $request->validate([
        'reason' => 'nullable',
        'remarks' => 'nullable',
        'room_id' => 'nullable',
        'patient_id' => 'nullable',
        'doctor_id' => 'nullable|exists:doctors,id',
        'bed_id' => 'nullable',
        'appointment_id' => 'nullable',
        'department_id' => 'nullable|exists:departments,id',
        'is_discharged' => 'nullable',
        'discharge_remark' => 'nullable',
        'branch_id' => 'nullable',
        'discharge_status' => 'nullable',
        'food_type_id' => 'nullable',
        'patinet_companion' => 'nullable',
        'companion_father_name' => 'nullable',
        'relation_to_patient' => 'nullable',
        'companion_card_type' => 'nullable',
        'discharged_at' => 'nullable',
        'under_review_id' => 'nullable',
        'i_c_u_id' => 'nullable',
    ]);

    // If doctor_id is not provided or doesn't exist, try to get it from appointment
    if (empty($data['doctor_id'])) {
        $appointment = \App\Models\Appointment::find($data['appointment_id']);
        if ($appointment && $appointment->doctor_id) {
            // Verify the doctor exists in doctors table
            if (\App\Models\Doctor::where('id', $appointment->doctor_id)->exists()) {
                $data['doctor_id'] = $appointment->doctor_id;
            }
        }
    }

    // If still no doctor_id, try to get from authenticated user's doctor relationship
    if (empty($data['doctor_id']) && auth()->user()) {
        $user = auth()->user();
        if ($user->doctor) {
            $data['doctor_id'] = $user->doctor->id;
        }
    }

    // If still no valid doctor_id, set to null (since it's nullable)
    if (!empty($data['doctor_id']) && !\App\Models\Doctor::where('id', $data['doctor_id'])->exists()) {
        $data['doctor_id'] = null;
    }

    // Convert food_type_id to JSON if it exists
    if (isset($data['food_type_id'])) {
        $data['food_type_id'] = json_encode($data['food_type_id']);
    }

    // Update the record with validated data
    $hospitalization->update($data);

    // Check and update bed occupancy status
    $occupied_bed = Bed::findOrFail($data['bed_id']);
    $occupied_bed->update(['is_occupied' => true]);

    // Optionally, you can dispatch a notification if needed
    // SendUpdateHospitalizationNotification::dispatch($hospitalization->created_by, $hospitalization->id);

    return redirect()->route('appointments.index')->with('success', localize('global.hospitalization_updated_successfully.'));
}

    /**
     * Get diabetes charts section for AJAX loading
     */
    public function diabetesChartsSection(Request $request)
    {
        $morphableType = $request->morphable_type;
        $morphableId = $request->morphable_id;
        $morphModel = null;
        
        // Load diabetes charts for this hospitalization
        $diabetesChartsQuery = DiabetesChart::where('diabetes_chartable_type', $morphableType)
            ->where('diabetes_chartable_id', $morphableId)
            ->with(['nurse', 'medicine']);

        // Search functionality for diabetes charts
        if ($request->filled('search')) {
            $search = $request->search;
            $diabetesChartsQuery->where(function ($q) use ($search) {
                $q->where('blood_sugar_level', 'like', "%{$search}%")
                  ->orWhere('insulin_dose', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhereHas('nurse', function ($nurseQuery) use ($search) {
                      $nurseQuery->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('medicine', function ($medicineQuery) use ($search) {
                      $medicineQuery->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by date range
        if ($request->filled('start_date')) {
            $diabetesChartsQuery->where('date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $diabetesChartsQuery->where('date', '<=', $request->end_date);
        }

        // Filter by nurse
        if ($request->filled('nurse_id')) {
            $diabetesChartsQuery->where('nurse_id', $request->nurse_id);
        }

        $diabetesCharts = $diabetesChartsQuery->orderBy('date', 'desc')
                                             ->orderBy('time', 'desc')
                                             ->get();
        
        $morphModel = $morphableType::find($morphableId);
        
        return view('pages.diabetes-charts.partials.section', compact('diabetesCharts', 'morphableType', 'morphableId', 'morphModel'));
    }

    /**
     * Get medication administration records section for AJAX loading
     */
    public function medicationAdministrationRecordsSection(Request $request)
    {
        $morphableType = $request->morphable_type;
        $morphableId = $request->morphable_id;
        $morphModel = null;
        
        // Load medication administration records for this hospitalization
        $medicationAdministrationRecordsQuery = MedicationAdministrationRecord::where('morphable_type', $morphableType)
            ->where('morphable_id', $morphableId)
            ->with(['medicine', 'nurse', 'administrationTimes', 'createdBy']);

        // Search functionality for MARs
        if ($request->filled('search')) {
            $search = $request->search;
            $medicationAdministrationRecordsQuery->where(function ($q) use ($search) {
                $q->whereHas('medicine', function ($medicineQuery) use ($search) {
                    $medicineQuery->where('name', 'like', "%{$search}%");
                })
                ->orWhereHas('nurse', function ($nurseQuery) use ($search) {
                    $nurseQuery->where('first_name', 'like', "%{$search}%")
                              ->orWhere('last_name', 'like', "%{$search}%");
                });
            });
        }

        // Filter by date range
        if ($request->filled('start_date')) {
            $medicationAdministrationRecordsQuery->where('order_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $medicationAdministrationRecordsQuery->where('order_date', '<=', $request->end_date);
        }

        // Filter by nurse
        if ($request->filled('nurse_id')) {
            $medicationAdministrationRecordsQuery->where('nurse_id', $request->nurse_id);
        }

        // Filter by medicine
        if ($request->filled('medicine_id')) {
            $medicationAdministrationRecordsQuery->where('medicine_id', $request->medicine_id);
        }

        $medicationAdministrationRecords = $medicationAdministrationRecordsQuery->orderBy('order_date', 'desc')
                                                                               ->orderBy('created_at', 'desc')
                                                                               ->get();
        
        $morphModel = $morphableType::find($morphableId);
        
        return view('pages.medication-administration-records.partials.section', compact('medicationAdministrationRecords', 'morphableType', 'morphableId', 'morphModel'));
    }

    /**
     * Get vital signs section for AJAX loading
     */
    public function vitalSignsSection(Request $request)
    {
        $morphableType = $request->morphable_type;
        $morphableId = $request->morphable_id;
        $morphModel = null;
        
        // Load vital signs for this hospitalization
        $morphModel = $morphableType::find($morphableId);
        $morphModel->load(['vitalSigns.vitalSignType', 'vitalSigns.schedules.nurse']);
        
        return view('pages.vital-signs.partials.section', compact('morphableType', 'morphableId', 'morphModel'));
    }

    /**
     * Get nutrition care section for AJAX loading
     */
    public function nutritionCareSection(Request $request)
    {
        $morphableType = $request->morphable_type;
        $morphableId = $request->morphable_id;
        $morphModel = null;
        
        // Load nutrition cares for this hospitalization
        $morphModel = $morphableType::find($morphableId);
        $morphModel->load(['nutritionCares.createdBy', 'nutritionCares.updatedBy', 'nutritionCares.nurse']);
        
        return view('pages.nutrition-cares.partials.section', compact('morphableType', 'morphableId', 'morphModel'));
    }

    /**
     * Assign a doctor to the hospitalization based on appointment's department
     */
    public function assignDoctor(Request $request, Hospitalization $hospitalization)
    {
        if (! $hospitalization->userCanView()) {
            abort(403);
        }

        // Validate doctor_id is provided
        $request->validate([
            'doctor_id' => 'required|exists:doctors,id'
        ]);
$hospitalization->appointment->update([
    'doctor_id' => $request->doctor_id
]);
        // Update hospitalization with doctor
        $hospitalization->update([
            'doctor_id' => $request->doctor_id
        ]);

        // Return JSON response for AJAX requests
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => localize('global.doctor_assigned_successfully')
            ]);
        }

        return redirect()->back()->with('success', localize('global.doctor_assigned_successfully'));
    }

    /**
     * Show the form for changing room and bed.
     */
    public function changeRoomBed(Hospitalization $hospitalization)
    {
        if (! $hospitalization->userCanView()) {
            abort(403);
        }

        if (! $this->userCanEditHospitalizationRooms()) {
            abort(403, 'Unauthorized action.');
        }

        // Load essential relationships
        $hospitalization->load(['patient', 'room', 'bed', 'department', 'appointment.department']);

        $currentDepartmentId = $hospitalization->department_id ?? $hospitalization->appointment?->department_id;

        $departments = Department::query()
            ->where('branch_id', $hospitalization->branch_id)
            ->orderBy('name')
            ->get(['id', 'name']);

        $rooms = Room::select('id', 'name', 'department_id')
            ->where('branch_id', $hospitalization->branch_id)
            ->when($currentDepartmentId, function ($query) use ($currentDepartmentId) {
                $query->where('department_id', $currentDepartmentId);
            })
            ->orderBy('name')
            ->get();

        return view('pages.hospitalizations.change-room-bed', compact(
            'hospitalization',
            'rooms',
            'departments',
            'currentDepartmentId'
        ));
    }

    /**
     * Rooms with available beds for a department (change room/bed + department transfer UI).
     */
    public function roomsByDepartment(Request $request)
    {
        $data = $request->validate([
            'department_id' => [
                'nullable',
                'exists:departments,id',
            ],
        ]);

        $rooms = Room::select('id', 'name', 'department_id')
            ->where('branch_id', auth()->user()->branch_id)
            ->when(! empty($data['department_id']), function ($query) use ($data) {
                $query->where('department_id', $data['department_id']);
            })
            ->orderBy('name')
            ->get();

        return response()->json(['rooms' => $rooms]);
    }

    /**
     * Update room and bed for hospitalization.
     */
    public function updateRoomBed(Request $request, Hospitalization $hospitalization)
    {
        if (! $hospitalization->userCanView()) {
            abort(403);
        }

        if (! $this->userCanEditHospitalizationRooms()) {
            abort(403, 'Unauthorized action.');
        }

        $data = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'bed_id' => 'required|exists:beds,id',
            'change_department' => 'nullable|boolean',
            'target_department_id' => [
                'nullable',
                Rule::requiredIf($request->boolean('change_department')),
                Rule::exists('departments', 'id')->where(fn ($q) => $q->where('branch_id', auth()->user()->branch_id)),
            ],
        ]);

        $returnToRoomId = $request->input('return_to_room_id');
        if ($returnToRoomId === null || $returnToRoomId === '' || ! Room::where('id', $returnToRoomId)->exists()) {
            $returnToRoomId = null;
        }

        $hospitalization->loadMissing(['appointment', 'department']);
        $currentDeptId = $hospitalization->department_id ?? $hospitalization->appointment?->department_id;

        $newRoom = Room::query()
            ->where('branch_id', $hospitalization->branch_id)
            ->findOrFail($data['room_id']);

        $newBed = Bed::findOrFail($data['bed_id']);
        if ((int) $newBed->room_id !== (int) $newRoom->id) {
            return redirect()->back()
                ->withInput()
                ->with('error', localize('global.bed_must_belong_to_selected_room') ?: 'Bed must belong to the selected room.');
        }

        $bedTaken = Hospitalization::where('bed_id', $data['bed_id'])
            ->where('is_discharged', 0)
            ->where('id', '!=', $hospitalization->id)
            ->exists();
        if ($bedTaken) {
            return redirect()->back()
                ->withInput()
                ->with('error', localize('global.selected_bed_already_occupied') ?: 'The selected bed is already occupied.');
        }

        $changeDepartment = $request->boolean('change_department');
        $targetDepartmentId = $data['target_department_id'] ? (int) $data['target_department_id'] : null;
        $transferToOtherDepartment = $changeDepartment && $targetDepartmentId !== null
            && $currentDeptId !== null
            && $targetDepartmentId !== (int) $currentDeptId;

        if ($transferToOtherDepartment) {
            if ((int) $newRoom->department_id !== $targetDepartmentId) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', localize('global.room_must_match_selected_department') ?: 'The selected room must belong to the chosen department.');
            }

            $dischargeRemark = localize('global.department_transfer_discharge_remark')
                ?: 'Transferred to another department (room/bed change).';

            $newHospitalization = DB::transaction(function () use ($hospitalization, $data, $newBed, $dischargeRemark) {
                $oldBed = Bed::find($hospitalization->bed_id);

                $hospitalization->update([
                    'is_discharged' => 1,
                    'discharge_status' => 'moved',
                    'discharge_remark' => $dischargeRemark,
                    'discharged_at' => now(),
                ]);

                if ($oldBed) {
                    $oldBed->update(['is_occupied' => false]);
                }

                $oldAppointment = $hospitalization->appointment;
                if (! $oldAppointment) {
                    throw new \RuntimeException('Hospitalization has no appointment.');
                }

                $now = now();
                $newAppointment = Appointment::create([
                    'patient_id' => $oldAppointment->patient_id,
                    'doctor_id' => $oldAppointment->doctor_id,
                    'department_id' => (int) $data['target_department_id'],
                    'branch_id' => $oldAppointment->branch_id,
                    'date' => $now->format('Y-m-d'),
                    'time' => $now->format('H:i:s'),
                    'is_completed' => '0',
                    'clinic_type' => $oldAppointment->clinic_type,
                ]);

                $created = Hospitalization::create([
                    'reason' => $hospitalization->reason,
                    'remarks' => $hospitalization->remarks,
                    'appointment_id' => $newAppointment->id,
                    'department_id' => (int) $data['target_department_id'],
                    'doctor_id' => $newAppointment->doctor_id ?? $hospitalization->doctor_id,
                    'patient_id' => $hospitalization->patient_id,
                    'room_id' => $data['room_id'],
                    'bed_id' => $data['bed_id'],
                    'food_type_id' => $hospitalization->food_type_id,
                    'is_discharged' => 0,
                    'branch_id' => $hospitalization->branch_id,
                    'discharge_remark' => null,
                    'discharge_status' => null,
                    'patinet_companion' => $hospitalization->patinet_companion,
                    'companion_father_name' => $hospitalization->companion_father_name,
                    'relation_to_patient' => $hospitalization->relation_to_patient,
                    'companion_card_type' => $hospitalization->companion_card_type,
                    'discharged_at' => null,
                    'under_review_id' => null,
                    'i_c_u_id' => null,
                ]);

                $newBed->update(['is_occupied' => true]);

                SendNewHospitalizationNotification::dispatch($created->created_by, $created->id);

                return $created;
            });

            $message = localize('global.department_transfer_success')
                ?: 'Patient was transferred; a new appointment and hospitalization were created.';

            if ($request->ajax() || $request->wantsJson()) {
                $newHospitalization->load(['room', 'bed']);

                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'hospitalization_id' => $newHospitalization->id,
                    'redirect_url' => route('hospitalizations.show', $newHospitalization),
                    'room_name' => $newHospitalization->room->name ?? null,
                    'bed_number' => $newHospitalization->bed->number ?? null,
                ]);
            }

            return redirect()->route('hospitalizations.show', $newHospitalization)
                ->with('success', $message);
        }

        // Same department: only allow rooms in the current admission department
        if ($currentDeptId && (int) $newRoom->department_id !== (int) $currentDeptId) {
            return redirect()->back()
                ->withInput()
                ->with('error', localize('global.room_must_match_current_department') ?: 'Selected room must belong to the same department as this admission, or enable department transfer.');
        }

        // Get the old bed to free it
        $oldBed = Bed::find($hospitalization->bed_id);

        // Update hospitalization with new room and bed
        $hospitalization->update([
            'room_id' => $data['room_id'],
            'bed_id' => $data['bed_id'],
        ]);

        // Free the old bed
        if ($oldBed && (int) $oldBed->id !== (int) $newBed->id) {
            $oldBed->update(['is_occupied' => false]);
        }

        // Occupy the new bed
        $newBed->update(['is_occupied' => true]);

        $message = localize('global.room_and_bed_updated_successfully') ?: 'Room and bed updated successfully.';

        if ($request->ajax() || $request->wantsJson()) {
            $hospitalization->load(['room', 'bed']);

            return response()->json([
                'success' => true,
                'message' => $message,
                'room_name' => $hospitalization->room->name ?? null,
                'bed_number' => $hospitalization->bed->number ?? null,
            ]);
        }

        if ($returnToRoomId) {
            return redirect()->route('hospitalizations.roomManagement', ['room_id' => $returnToRoomId])
                ->with('success', $message);
        }

        return redirect()->route('hospitalizations.show', $hospitalization)
            ->with('success', $message);
    }

    /**
     * Room management: overview cards (filterable) + room/bed occupancy actions.
     */
    public function roomManagement(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $activeFilter = $this->resolveRoomManagementFilter($request->input('filter'));

        $rooms = Room::query()
            ->with('department:id,name')
            ->withCount([
                'allBeds as beds_count',
                'allBeds as occupied_beds_count' => fn ($q) => $q->where('is_occupied', true),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (Room $room) {
                $emptyBeds = max($room->beds_count - $room->occupied_beds_count, 0);

                return (object) [
                    'id' => $room->id,
                    'name' => $room->name,
                    'department_name' => $room->department?->name,
                    'beds_count' => (int) $room->beds_count,
                    'occupied_beds_count' => (int) $room->occupied_beds_count,
                    'empty_beds_count' => $emptyBeds,
                    'occupancy_rate' => $room->beds_count > 0
                        ? (int) round(($room->occupied_beds_count / $room->beds_count) * 100)
                        : 0,
                ];
            });

        $overview = [
            'rooms_count' => $rooms->count(),
            'beds_count' => $rooms->sum('beds_count'),
            'occupied_beds_count' => $rooms->sum('occupied_beds_count'),
            'empty_beds_count' => $rooms->sum('empty_beds_count'),
            'occupancy_rate' => $rooms->sum('beds_count') > 0
                ? (int) round(($rooms->sum('occupied_beds_count') / $rooms->sum('beds_count')) * 100)
                : 0,
        ];

        $overviewCards = $this->roomManagementOverviewCards($overview, $activeFilter);

        $selectedRoom = null;
        $bedsWithOccupation = collect();
        $showRoomColumn = false;
        $resultsTitle = null;

        $roomIdsWithOccupiedBeds = Hospitalization::where('is_discharged', 0)
            ->whereHas('room', function ($q) use ($branchId) {
                if ($branchId) {
                    $q->where('branch_id', $branchId);
                }
            })
            ->pluck('room_id')
            ->unique()
            ->values()
            ->toArray();
        $roomsWithOccupiedBeds = Room::select('id', 'name')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereIn('id', $roomIdsWithOccupiedBeds)
            ->orderBy('name')
            ->get();

        if ($activeFilter !== null && $activeFilter !== 'rooms') {
            $bedsWithOccupation = $this->loadBedsForRoomManagementFilter($activeFilter);
            $showRoomColumn = true;
            $resultsTitle = collect($overviewCards)->firstWhere('key', $activeFilter)['label'] ?? localize('global.beds');
        } elseif ($request->filled('room_id')) {
            $selectedRoom = Room::with('department:id,name')->find((int) $request->room_id);

            if ($selectedRoom) {
                $bedsWithOccupation = $this->attachActiveHospitalizationsToBeds(
                    $selectedRoom->allBeds()->orderBy('number')->get()
                );
                $resultsTitle = $selectedRoom->name;
            }
        }

        return view(
            'pages.hospitalizations.room-management',
            compact(
                'rooms',
                'overview',
                'overviewCards',
                'activeFilter',
                'selectedRoom',
                'bedsWithOccupation',
                'roomsWithOccupiedBeds',
                'showRoomColumn',
                'resultsTitle'
            )
        );
    }

    /**
     * @return list<string>
     */
    private function roomManagementFilters(): array
    {
        return ['rooms', 'beds', 'occupied', 'empty'];
    }

    private function resolveRoomManagementFilter(mixed $filter): ?string
    {
        $filter = is_string($filter) ? trim($filter) : null;

        if ($filter === null || $filter === '') {
            return null;
        }

        return in_array($filter, $this->roomManagementFilters(), true) ? $filter : null;
    }

    /**
     * @param  array{rooms_count:int,beds_count:int,occupied_beds_count:int,empty_beds_count:int,occupancy_rate:int}  $overview
     * @return list<array{key:string,label:string,value:string|int,border:string,text:string,icon:string,url:string,active:bool}>
     */
    private function roomManagementOverviewCards(array $overview, ?string $activeFilter): array
    {
        $cardDefinitions = [
            [
                'key' => 'rooms',
                'label' => localize('global.rooms'),
                'value_key' => 'rooms_count',
                'border' => 'secondary',
                'text' => 'secondary',
                'icon' => 'bx-building-house',
            ],
            [
                'key' => 'beds',
                'label' => localize('global.beds') ?: 'Beds',
                'value_key' => 'beds_count',
                'border' => 'primary',
                'text' => 'primary',
                'icon' => 'bx-grid-alt',
            ],
            [
                'key' => 'occupied',
                'label' => localize('global.occupied') ?: 'Occupied',
                'value_key' => 'occupied_beds_count',
                'border' => 'warning',
                'text' => 'warning',
                'icon' => 'bx-user-pin',
            ],
            [
                'key' => 'empty',
                'label' => localize('global.empty_bed') ?: 'Empty',
                'value_key' => 'empty_beds_count',
                'border' => 'success',
                'text' => 'success',
                'icon' => 'bx-check-circle',
            ],
        ];

        return array_map(function (array $card) use ($overview, $activeFilter) {
            $value = $overview[$card['value_key']] ?? 0;

            return [
                'key' => $card['key'],
                'label' => $card['label'],
                'value' => $value.($card['suffix'] ?? ''),
                'border' => $card['border'],
                'text' => $card['text'],
                'icon' => $card['icon'],
                'url' => route('hospitalizations.roomManagement', ['filter' => $card['key']]),
                'active' => $activeFilter === $card['key'],
            ];
        }, $cardDefinitions);
    }

    private function loadBedsForRoomManagementFilter(string $filter)
    {
        $bedsQuery = Bed::query()
            ->with('room:id,name,department_id')
            ->orderBy('room_id')
            ->orderBy('number');

        if ($filter === 'occupied') {
            $bedsQuery->where('is_occupied', true);
        } elseif ($filter === 'empty') {
            $bedsQuery->where('is_occupied', false);
        }

        return $this->attachActiveHospitalizationsToBeds($bedsQuery->get());
    }

    private function attachActiveHospitalizationsToBeds($beds)
    {
        if ($beds->isEmpty()) {
            return $beds;
        }

        $activeHospitalizations = Hospitalization::whereIn('bed_id', $beds->pluck('id'))
            ->where('is_discharged', 0)
            ->with('patient:id,name,father_name')
            ->get()
            ->keyBy('bed_id');

        foreach ($beds as $bed) {
            $bed->active_hospitalization = $activeHospitalizations->get($bed->id);
        }

        return $beds;
    }

    /**
     * Room/bed edits (change room, swaps, room management). Super admin and admin match branch-wide listing; others need the permission.
     */
    protected function userCanEditHospitalizationRooms(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return false;
        }

        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('edit-hospitalizations');
    }

    /**
     * Unoccupy a bed: discharge the hospitalization and free the bed.
     */
    public function unoccupyBed(Request $request, Hospitalization $hospitalization)
    {
        if (! $this->userCanEditHospitalizationRooms()) {
            abort(403, 'Unauthorized action.');
        }

        $data = $request->validate([
            'discharge_remark' => 'required|string|max:2000',
            'discharge_status' => 'required|in:recovered,died,moved',
            'discharged_at_date' => 'required|string',
            'discharged_at_time' => 'nullable|date_format:H:i',
        ]);

        // Convert Persian/Jalali date to datetime using Verta
        $dischargedAt = Verta::parse($data['discharged_at_date'])->datetime();
        $carbon = \Carbon\Carbon::instance($dischargedAt);
        if (!empty($data['discharged_at_time'])) {
            $carbon->setTimeFromTimeString($data['discharged_at_time']);
        }

        $hospitalization->update([
            'is_discharged' => 1,
            'discharge_remark' => $data['discharge_remark'],
            'discharge_status' => $data['discharge_status'],
            'discharged_at' => $carbon,
        ]);

        Bed::where('id', $hospitalization->bed_id)->update(['is_occupied' => false]);

        $roomId = $hospitalization->room_id;
        return redirect()->route('hospitalizations.roomManagement', ['room_id' => $roomId])
            ->with('success', localize('global.bed_freed_successfully') ?: 'Bed freed successfully.');
    }

    /**
     * Swap two patients' beds within the same room.
     */
    public function swapBed(Request $request, Hospitalization $hospitalization)
    {
        if (! $this->userCanEditHospitalizationRooms()) {
            abort(403, 'Unauthorized action.');
        }

        $data = $request->validate([
            'target_bed_id' => 'required|exists:beds,id',
        ]);

        $targetBed = Bed::findOrFail($data['target_bed_id']);
        if ($targetBed->room_id != $hospitalization->room_id) {
            return back()->with('error', localize('global.target_bed_must_be_in_same_room') ?: 'Target bed must be in the same room.');
        }
        if ($hospitalization->bed_id == $targetBed->id) {
            return back()->with('error', localize('global.select_different_bed') ?: 'Select a different bed.');
        }

        $otherHospitalization = Hospitalization::where('bed_id', $targetBed->id)
            ->where('is_discharged', 0)
            ->first();
        if (!$otherHospitalization) {
            return back()->with('error', localize('global.target_bed_must_be_occupied_to_swap') ?: 'Target bed must be occupied to swap.');
        }

        $currentBedId = $hospitalization->bed_id;
        $hospitalization->update(['bed_id' => $targetBed->id]);
        $otherHospitalization->update(['bed_id' => $currentBedId]);

        $roomId = $hospitalization->room_id;
        return redirect()->route('hospitalizations.roomManagement', ['room_id' => $roomId])
            ->with('success', localize('global.beds_swapped_successfully') ?: 'Beds swapped successfully.');
    }

    /**
     * Swap two patients between different rooms (and beds).
     */
    public function swapRoom(Request $request, Hospitalization $hospitalization)
    {
        if (! $this->userCanEditHospitalizationRooms()) {
            abort(403, 'Unauthorized action.');
        }

        $data = $request->validate([
            'target_room_id' => 'required|exists:rooms,id',
            'target_bed_id' => 'required|exists:beds,id',
        ]);

        if ($data['target_room_id'] == $hospitalization->room_id) {
            return back()->with('error', localize('global.select_different_room_to_swap') ?: 'Select a different room to swap.');
        }

        $targetBed = Bed::findOrFail($data['target_bed_id']);
        if ($targetBed->room_id != $data['target_room_id']) {
            return back()->with('error', localize('global.bed_must_belong_to_selected_room') ?: 'Bed must belong to the selected room.');
        }

        $otherHospitalization = Hospitalization::where('bed_id', $targetBed->id)
            ->where('is_discharged', 0)
            ->first();
        if (!$otherHospitalization) {
            return back()->with('error', localize('global.target_bed_must_be_occupied_to_swap') ?: 'Target bed must be occupied to swap.');
        }

        $myRoomId = $hospitalization->room_id;
        $myBedId = $hospitalization->bed_id;
        $otherRoomId = $otherHospitalization->room_id;
        $otherBedId = $otherHospitalization->bed_id;

        $hospitalization->update(['room_id' => $otherRoomId, 'bed_id' => $otherBedId]);
        $otherHospitalization->update(['room_id' => $myRoomId, 'bed_id' => $myBedId]);

        $returnRoomId = $request->input('return_to_room_id', $myRoomId);
        return redirect()->route('hospitalizations.roomManagement', ['room_id' => $returnRoomId])
            ->with('success', localize('global.rooms_swapped_successfully') ?: 'Rooms swapped successfully.');
    }
}
