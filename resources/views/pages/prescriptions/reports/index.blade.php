@extends('layouts.master')
@section('title', localize('global.prescriptions_report_title'))

@section('content')
    <div class="content-wrapper">
        <div class="container-xxl flex-grow-1 container-p-y">
            <div class="card">
                <div class="accordion m-3" id="accordionWithIcon">
                    <div class="card accordion-item active">
                        <h2 class="accordion-header d-flex align-items-center">
                            <button type="button" class="accordion-button" data-bs-toggle="collapse"
                                data-bs-target="#accordionWithIcon-1" aria-expanded="true">
                                <i class="bx bx-search"></i>
                                {{ localize('global.documents.search') }}
                            </button>
                        </h2>
                        <div id="accordionWithIcon-1" class="accordion-collapse collapse show">
                            <div class="accordion-body">
                                <form method="GET" action="{{ route('prescriptions.report') }}" id="prescription-report-form">
                                    <div class="row g-2">
                                        <div class="col-md-3">
                                            <label for="patient_name" class="form-label">{{ localize('global.patient_name') }}</label>
                                            <input type="text" class="form-control" name="patient_name" id="patient_name"
                                                value="{{ old('patient_name', request('patient_name')) }}"
                                                placeholder="{{ localize('global.patient_name') }}" />
                                        </div>
                                        <div class="col-md-3">
                                            <label for="father_name" class="form-label">{{ localize('global.father_name') }}</label>
                                            <input type="text" class="form-control" name="father_name" id="father_name"
                                                value="{{ old('father_name', request('father_name')) }}"
                                                placeholder="{{ localize('global.father_name') }}" />
                                        </div>
                                        <div class="col-md-3">
                                            <label for="department_id" class="form-label">{{ localize('global.department') }}</label>
                                            <select class="form-control select2" name="department_id" id="department_id">
                                                <option value="">{{ localize('global.select') }}</option>
                                                @foreach ($departments ?? [] as $department)
                                                    <option value="{{ $department->id }}"
                                                        @selected((string) old('department_id', request('department_id')) === (string) $department->id)>
                                                        {{ $department->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label for="doctor_id" class="form-label">{{ localize('global.doctor') }}</label>
                                            <select class="form-control select2" name="doctor_id" id="doctor_id">
                                                <option value="">{{ localize('global.select') }}</option>
                                                @foreach ($doctors ?? [] as $doctor)
                                                    <option value="{{ $doctor->id }}"
                                                        @selected((string) old('doctor_id', request('doctor_id')) === (string) $doctor->id)>
                                                        {{ $doctor->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label for="is_completed" class="form-label">{{ localize('global.status') }}</label>
                                            <select class="form-control select2" name="is_completed" id="is_completed">
                                                <option value="">{{ localize('global.select') }}</option>
                                                <option value="1" @selected((string) old('is_completed', request('is_completed')) === '1')>
                                                    {{ localize('global.delivered_prescriptions') }}
                                                </option>
                                                <option value="0" @selected((string) old('is_completed', request('is_completed')) === '0')>
                                                    {{ localize('global.undelivered_prescriptions') }}
                                                </option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label for="pharmacy_id" class="form-label">{{ localize('global.pharmacy') }}</label>
                                            <select class="form-control select2" name="pharmacy_id" id="pharmacy_id">
                                                <option value="">{{ localize('global.select') }}</option>
                                                @foreach ($pharmacies ?? [] as $pharmacy)
                                                    <option value="{{ $pharmacy->id }}"
                                                        @selected((string) old('pharmacy_id', request('pharmacy_id')) === (string) $pharmacy->id)>
                                                        {{ $pharmacy->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label for="processed_by_user_id" class="form-label">{{ localize('global.processed_by') }}</label>
                                            <select class="form-control select2" name="processed_by_user_id" id="processed_by_user_id"
                                                @disabled(! request('pharmacy_id') && ! old('pharmacy_id'))>
                                                <option value="">{{ localize('global.select') }}</option>
                                                @foreach ($users ?? [] as $user)
                                                    <option value="{{ $user->id }}"
                                                        @selected((string) old('processed_by_user_id', request('processed_by_user_id')) === (string) $user->id)>
                                                        {{ trim($user->name.' '.($user->last_name ?? '')) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <small class="text-muted">{{ localize('global.select_pharmacy_first_for_user') }}</small>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">{{ localize('global.between_two_date') }}</label>
                                            <div class="input-group input-daterange">
                                                <input type="text" name="start"
                                                    value="{{ old('start', request('start')) }}"
                                                    placeholder="{{ localize('global.from') }}"
                                                    class="form-control datepicker_dari" autocomplete="off" />
                                                <span class="input-group-text">...</span>
                                                <input type="text" name="end"
                                                    value="{{ old('end', request('end')) }}"
                                                    placeholder="{{ localize('global.to') }}"
                                                    class="form-control datepicker_dari" autocomplete="off" />
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row g-2 mt-2 align-items-end">
                                        <div class="col-md-6">
                                            <button type="submit" class="btn btn-label-primary">
                                                <i class="fa fa-search m-2"></i>
                                                <span>{{ localize('global.documents.search') }}</span>
                                            </button>
                                            <a href="{{ route('prescriptions.report') }}" class="btn btn-label-secondary">
                                                <i class="fa fa-history m-2"></i>
                                                <span>{{ localize('global.reset') }}</span>
                                            </a>
                                        </div>
                                        <div class="col-md-3">
                                            <label for="per_page" class="form-label">{{ localize('global.per_page') }}</label>
                                            <select class="form-select" name="per_page" id="per_page">
                                                @foreach ([10, 15, 25, 50, 100] as $size)
                                                    <option value="{{ $size }}" @selected((string) request('per_page', 15) === (string) $size)>
                                                        {{ $size }}
                                                    </option>
                                                @endforeach
                                                <option value="all" @selected(request('per_page') === 'all')>
                                                    {{ localize('global.all') }}
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive m-3">
                    @if (isset($items))
                        @include('pages.prescriptions.reports.report', ['items' => $items])
                    @else
                        <div class="alert alert-info m-3 mb-0">
                            {{ localize('global.documents.search') }} — {{ localize('global.no_item_is_found') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('custom-js')
    <script>
        var reportPharmacyUsersUrl = "{{ route('prescriptions.report-pharmacy-users', ['pharmacy' => '__PHARMACY_ID__']) }}";
        var selectedProcessedBy = "{{ old('processed_by_user_id', request('processed_by_user_id', '')) }}";

        function loadPharmacyUsers(pharmacyId, selectedId) {
            var $userSelect = $('#processed_by_user_id');
            $userSelect.empty().append($('<option value="">').text(@json(localize('global.select'))));

            if (!pharmacyId) {
                $userSelect.prop('disabled', true).trigger('change');
                return;
            }

            $userSelect.prop('disabled', true);
            $.get(reportPharmacyUsersUrl.replace('__PHARMACY_ID__', pharmacyId))
                .done(function(users) {
                    users.forEach(function(u) {
                        $userSelect.append($('<option value="' + u.id + '">').text(u.name || ('User #' + u.id)));
                    });
                    $userSelect.prop('disabled', false);
                    if (selectedId) {
                        $userSelect.val(String(selectedId));
                    }
                    $userSelect.trigger('change');
                })
                .fail(function() {
                    $userSelect.prop('disabled', false).trigger('change');
                });
        }

        $('#pharmacy_id').on('change', function() {
            loadPharmacyUsers($(this).val(), null);
        });

        @if (old('pharmacy_id', request('pharmacy_id')))
            loadPharmacyUsers(@json((string) old('pharmacy_id', request('pharmacy_id'))), selectedProcessedBy);
        @endif

        $('#per_page').on('change', function() {
            $('#prescription-report-form').submit();
        });
    </script>
@endpush
