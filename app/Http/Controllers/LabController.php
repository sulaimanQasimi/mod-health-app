<?php

namespace App\Http\Controllers;

use App\Jobs\SendNewLabNotification;
use App\Models\Appointment;
use App\Models\Lab;
use App\Models\LabItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Excel;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as WriterXlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Mpdf\Mpdf;

/**
 * @deprecated This controller is deprecated and will be removed in a future version.
 * Use LabTestController and LabTestRegistrationAjaxController instead.
 * This controller is kept for historical reference only.
 */
class LabController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Ensure user has a section_id
        $user = auth()->user();
        if (!$user->section_id) {
            abort(403, 'User does not have an assigned section.');
        }

        $query = Lab::whereHas('labTypeSection', function($q) use ($user) {
                $q->where('section_id', $user->section_id);
            })
            ->with(['labType', 'patient', 'doctor', 'labTypeSection.relatedSection']);

        // Search by patient name, ID card, or father name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('patient', function($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('last_name', 'like', '%' . $search . '%')
                  ->orWhere('id_card', 'like', '%' . $search . '%')
                  ->orWhere('father_name', 'like', '%' . $search . '%');
            });
        }

        // Filter by lab type
        if ($request->filled('lab_type_id')) {
            $query->where('lab_type_id', $request->lab_type_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            // Default: show only not completed
            $query->where('status', false);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', \Hekmatinasser\Verta\Verta::parse($request->date_from)->datetime());
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', \Hekmatinasser\Verta\Verta::parse($request->date_to)->datetime());
        }

        $labs = $query->latest()->paginate(10)->withQueryString();

        // Handle AJAX requests
        if ($request->ajax()) {
            return response()->json([
                'html' => view('pages.labs.partials.lab-table', compact('labs'))->render(),
                'pagination' => view('pagination::bootstrap-4', ['paginator' => $labs])->render(),
                'current_page' => $labs->currentPage(),
                'last_page' => $labs->lastPage(),
                'total' => $labs->total()
            ]);
        }

        // Get department-scoped lab types for filter dropdown
        $labTypes = \App\Models\LabType::query()
            ->forLaboratoryUser(auth()->user())
            ->orderByDesc('is_primary')
            ->orderBy('name')
            ->get();

        return view('pages.labs.index', compact('labs', 'labTypes'));
    }

    public function completed()
    {
        $user = auth()->user();
        $labs = Lab::whereHas('labTypeSection', function($query) use ($user) {
                $query->where('section_id', $user->section_id);
            })
            ->where('status', true)
            ->with(['labType', 'patient', 'doctor', 'labTypeSection.relatedSection'])
            ->latest()
            ->paginate(10);
        return view('pages.labs.completed',compact('labs'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
{
    // return $request->doctor_id;
    $data = $request->validate([
        'lab_type_id' => 'required|array',
        'appointment_id' => 'required',
        'patient_id' => 'required',
        'doctor_id' => 'required',
        'branch_id' => 'required',
        'status' => 'nullable',
        'hospitalization_id' => 'nullable',
        'under_review_id' => 'nullable',
        'i_c_u_id' => 'nullable',
    ]);

    $labTypeIds = $data['lab_type_id'];
    unset($data['lab_type_id']);
// dd($request->all());
    $lab_item_data = [
        'branch_id' => $request->branch_id,
        'appointment_id' => $request->appointment_id,
        'hospitalization_id' => $request->hospitalization_id,
        'under_review_id' => $request->under_review_id,
        'i_c_u_id' => $request->i_c_u_id,
        'lab_type_id' => $labTypeIds[0],
        'patient_id' => $request->patient_id,
        'doctor_id' => $request->doctor_id,
        'lab_type_section_id' => $request->lab_type_section,
    ];
    $lab = Lab::create($lab_item_data);

    $data['lab_id'] = $lab->id;
    foreach ($labTypeIds as $labTypeId) {
        $labData = array_merge($data, ['lab_type_id' => $labTypeId]);
        $lab_item = LabItem::create($labData);
    }

    SendNewLabNotification::dispatch($lab->created_by, $lab->id);

    return redirect()->back()->with('success', localize('global.lab_test_created_successfully.'));
}

    /**
     * Display the specified resource.
     */
    public function show(Lab $lab)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Lab $lab)
    {
        return view('pages.labs.edit',compact('lab'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Lab $lab)
    {
        $data = $request->validate([
            'result' => 'required',
            'result_file' => 'nullable|mimes:pdf,jpeg,png,jpg,gif|max:2048',
            'status' => 'required',
        ]);

        // Handle the result file upload
        if ($request->hasFile('result_file')) {
            $resultFile = $request->file('result_file');
            $resultFileName = time().'.'.$resultFile->getClientOriginalExtension();

            // Store the result file in the storage/app/public directory
            $resultFile->storeAs('public', $resultFileName);

            // Update the result_file field
            $data['result_file'] = $resultFileName;
        }

        $lab->update($data);

        return redirect()->route('lab_tests.index')->with('success', localize('global.lab_test_updated_successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Lab $lab)
    {
        $lab->delete();

        return redirect()->back()->with('success', localize('global.lab_test_deleted_successfully.'));
    }

    public function printCard($lab)
    {

        $lab = Lab::findOrFail($lab);

        $patient = $lab->patient;

        return view('pages.labs.print_card', compact('patient','lab'));
    }



    public function report()
    {
        return view('pages.labs.reports.index');
    }
    public function reportSearch(Request $request)
    {
        $query = DB::table('labs as l')
        ->leftJoin('patients as p', 'l.patient_id' , '=', 'p.id')
        ->leftJoin('doctors as d', 'l.doctor_id' , '=', 'd.id')
        ->leftJoin('branches as b', 'l.branch_id' , '=', 'b.id')
        ->leftJoin('lab_type_sections as lts', 'l.lab_type_section_id' , '=', 'lts.id')
        ->select('l.id','p.name as patient_name', 'd.name as doctor_name','b.name as branch_name','lts.section as lab_type_section_name', 'l.status');

        if ($request->filled('patient_name')) {
            $query->where('p.name', 'like', '%' . $request->patient_name . '%');
        }

        if ($request->filled('lab_type_section_id')) {
            $query->where('l.lab_type_section_id', $request->lab_type_section_id);
        }

        if ($request->filled('status')) {
            $query->where('l.status', $request->status);
        }

        if ($request->filled('from') && $request->filled('to')) {
            $query->whereBetween('l.created_at', [$request->from, $request->to]);
        }

        $items = $query->get();
    return view('pages.labs.reports.report', ['items' => $items]);

    }


    public function exportReport(Request $request)
    {

        $data = json_decode($request->data, true);

        $items = DB::table('labs as l')
        ->leftJoin('patients as p', 'l.patient_id' , '=', 'p.id')
        ->leftJoin('doctors as d', 'l.doctor_id' , '=', 'd.id')
        ->leftJoin('branches as b', 'l.branch_id' , '=', 'b.id')
        ->leftJoin('lab_type_sections as lts', 'l.lab_type_section_id' , '=', 'lts.id')
        ->select('l.id','p.name as patient_name', 'd.name as doctor_name','b.name as branch_name','lts.section as lab_type_section_name', 'l.status')
        ->whereIn('l.id', $data)->get();
        $reader = new Xlsx();
        $spreadsheet = $reader->load("report_templates/lab_report.xlsx");
        $sheet = $spreadsheet->getActiveSheet();
        $html = view('pages.labs.reports.pdf_report',  ['items' => $items])->render();
        if ($request->type == 'pdf') {
            $mpdf = new Mpdf(['format' => 'A4-L']);
            $mpdf->WriteHTML($html);
            $mpdf->Output('pdf_report.pdf', 'D');
        }else {
            $spreadsheet = $reader->load("report_templates/lab_report.xlsx");
            $sheet = $spreadsheet->getActiveSheet();
            $row = 3;

            foreach ($items as $index => $item) {


                $sheet->getStyle('A2:G' . $sheet->getHighestRow())->getAlignment()->setWrapText(true);
                $sheet->getColumnDimension('A')->setWidth(5);
                $sheet->getColumnDimension('B')->setWidth(40);
                $sheet->getColumnDimension('C')->setWidth(20);
                $sheet->getColumnDimension('D')->setWidth(20);
                $sheet->getColumnDimension('E')->setWidth(20);
                $sheet->getColumnDimension('F')->setWidth(20);
                $styleArray = array(
                    'font' => array(
                        'name' => 'B Nazanin',
                        'color' => 15,
                        'bold' => true

                    ),
                );

                $status = '';
                if ($item->status == '0') {
                    $status = 'معاینات تحت کار';
                } else {
                    $status = 'معاینات تکمیل شده';
                }
                    $sheet->setCellValue('A' . $row . '', ++$index);
                    $sheet->setCellValue('B' . $row . '', $item->patient_name);
                    $sheet->setCellValue('C' . $row . '', $status);
                    $sheet->setCellValue('D' . $row . '', $item->doctor_name);
                    $sheet->setCellValue('E' . $row . '', $item->lab_type_section_name);
                    $sheet->setCellValue('F' . $row . '', $item->branch_name);

                $row++;
            }

return $this->exportResponse($spreadsheet);
}
    }


    public function exportResponse($spreadsheet){
        $writer = new WriterXlsx($spreadsheet);
        $response =  new StreamedResponse(
            function () use ($writer) {
                $writer->save('php://output');
            }
        );
        $response->headers->set('Content-Type', 'application/vnd.ms-excel');
        $response->headers->set('Content-Disposition', 'attachment;filename="item_report.xls"');
        $response->headers->set('Cache-Control', 'max-age=0');
        return $response;

    }
}
