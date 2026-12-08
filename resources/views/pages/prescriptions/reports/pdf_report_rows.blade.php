@foreach ($items as $item)
    <tr>
        <td>{{ $startIndex + $loop->iteration }}</td>
        <td>{{ $item->patient_name ?? '-' }}</td>
        <td>{{ $item->patient_father_name ?? '-' }}</td>
        <td>{{ $item->patient_id_card ?? '-' }}</td>
        <td>{{ $item->doctor_name ?? '-' }}</td>
        <td>{{ $item->department_name ?? '-' }}</td>
        <td>{{ $item->branch_name ?? '-' }}</td>
        <td>{{ $item->pharmacy_name ?? '-' }}</td>
        <td>{{ $item->processor_name ?? '-' }}</td>
        <td>
            {{ $item->created_at ? \Hekmatinasser\Verta\Verta::instance($item->created_at)->format('Y/m/d H:i') : '-' }}
        </td>
        <td>
            @if ((string) $item->is_completed === '0')
                {{ localize('global.undelivered_prescriptions') }}
            @else
                {{ localize('global.delivered_prescriptions') }}
            @endif
        </td>
    </tr>
@endforeach
