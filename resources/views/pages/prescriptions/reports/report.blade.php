@php
    $isPaginator = $items instanceof \Illuminate\Pagination\AbstractPaginator;
    $count = $isPaginator ? $items->total() : $items->count();
@endphp

<form action="{{ route('prescriptions.export-report') }}" method="POST" class="mb-3">
    @csrf
    <input type="hidden" name="patient_name" value="{{ request('patient_name', '') }}">
    <input type="hidden" name="father_name" value="{{ request('father_name', '') }}">
    <input type="hidden" name="department_id" value="{{ request('department_id', '') }}">
    <input type="hidden" name="doctor_id" value="{{ request('doctor_id', '') }}">
    <input type="hidden" name="is_completed" value="{{ request('is_completed', '') }}">
    <input type="hidden" name="pharmacy_id" value="{{ request('pharmacy_id', '') }}">
    <input type="hidden" name="processed_by_user_id" value="{{ request('processed_by_user_id', '') }}">
    <input type="hidden" name="start" value="{{ request('start', '') }}">
    <input type="hidden" name="end" value="{{ request('end', '') }}">

    @if ($count > 0)
        <div class="demo-inline-spacing">
            <button type="submit" name="type" value="excel" class="btn btn-label-primary">
                <i class="fa fa-file-excel me-1"></i>{{ localize('global.export_excel') }}
            </button>
            <button type="submit" name="type" value="pdf" class="btn btn-label-danger">
                <i class="fa fa-file-pdf me-1"></i>{{ localize('global.export_pdf') }}
            </button>
        </div>
    @else
        <div class="alert alert-warning mb-0">
            {{ localize('global.no_item_is_found') }}
        </div>
    @endif
</form>

<div class="col-md-12 mt-2">
    <table class="table table-bordered table-striped table-responsive w-100" id="print_excel_table">
        <thead>
            <tr>
                <th>{{ localize('global.number') }}</th>
                <th>{{ localize('global.patient_name') }}</th>
                <th>{{ localize('global.father_name') }}</th>
                <th>{{ localize('global.patient_id_card') }}</th>
                <th>{{ localize('global.doctor_name') }}</th>
                <th>{{ localize('global.department') }}</th>
                <th>{{ localize('global.branch') }}</th>
                <th>{{ localize('global.pharmacy') }}</th>
                <th>{{ localize('global.processed_by') }}</th>
                <th>{{ localize('global.date') }}</th>
                <th>{{ localize('global.status') }}</th>
            </tr>
        </thead>
        <tbody class="table-border-bottom-0">
            @forelse ($items as $item)
                <tr>
                    <td>
                        @if ($isPaginator)
                            {{ ($items->currentPage() - 1) * $items->perPage() + $loop->iteration }}
                        @else
                            {{ $loop->iteration }}
                        @endif
                    </td>
                    <td>{{ $item->patient_name ?? '-' }}</td>
                    <td>{{ $item->patient_father_name ?? '-' }}</td>
                    <td>{{ $item->patient_id_card ?? '-' }}</td>
                    <td>{{ $item->doctor_name ?? '-' }}</td>
                    <td>{{ $item->department_name ?? '-' }}</td>
                    <td>{{ $item->branch_name ?? '-' }}</td>
                    <td>{{ $item->pharmacy_name ?? '-' }}</td>
                    <td>{{ $item->processor_name ?? '-' }}</td>
                    <td>
                        @if ($item->created_at)
                            {{ \Hekmatinasser\Verta\Verta::instance($item->created_at)->format('Y/m/d H:i') }}
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @if ((string) $item->is_completed === '0')
                            <span class="badge rounded-pill bg-primary">
                                {{ localize('global.undelivered_prescriptions') }}
                            </span>
                        @else
                            <span class="badge rounded-pill bg-success">
                                {{ localize('global.delivered_prescriptions') }}
                            </span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center text-danger">
                        {{ localize('global.no_item_is_found') }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($isPaginator)
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
            <div class="text-muted small">
                {{ localize('global.showing') ?? 'Showing' }}
                {{ $items->firstItem() }}–{{ $items->lastItem() }}
                {{ localize('global.of') ?? 'of' }}
                {{ $items->total() }}
            </div>
            {{ $items->links() }}
        </div>
    @endif
</div>
