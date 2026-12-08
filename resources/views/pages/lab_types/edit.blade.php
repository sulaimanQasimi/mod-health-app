@extends('layouts.master')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="content-wrapper">
            @if (Session::has('success') || Session::has('error'))
                @include('components.toast')
            @endif
            <div class="col-xl">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">{{ localize('global.edit_lab_type') }}</h5>
                    </div>

                    <div class="card-body">
                        <form action="{{ route('lab_types.update', $labType->id) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="name">{{ localize('global.name') }} <span class="text-danger">*</span></label>
                                        <input type="text" name="name" id="name" value="{{ old('name', $labType->name) }}" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="category_id">{{ localize('global.category') }} <span class="text-danger">*</span></label>
                                        <select class="form-control select2" name="category_id" id="category_id" required>
                                            <option value="">{{ localize('global.select_category') }}</option>
                                            @foreach($categories as $category)
                                                <option value="{{ $category->id }}" {{ old('category_id', $labType->category_id) == $category->id ? 'selected' : '' }}>
                                                    {{ $category->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="department_id">{{ localize('global.department') }} <span class="text-danger">*</span></label>
                                        <select class="form-control select2" name="department_id" id="department_id" required>
                                            <option value="">{{ localize('global.select_department') }}</option>
                                            @foreach($departments as $department)
                                                <option value="{{ $department->id }}" {{ old('department_id', $labType->department_id) == $department->id ? 'selected' : '' }}>
                                                    {{ $department->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check mb-3 mt-4">
                                        <input class="form-check-input" type="checkbox" value="1" id="is_primary" name="is_primary" {{ old('is_primary', $labType->is_primary) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_primary">{{ localize('global.primary') }}</label>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">{{ localize('global.update') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
