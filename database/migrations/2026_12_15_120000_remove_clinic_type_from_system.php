<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS set_appointment_clinic_type_on_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS set_appointment_clinic_type_on_update');
        DB::unprepared('DROP PROCEDURE IF EXISTS only_get_docters_base_on_clinic_type');

        foreach (['appointments', 'users', 'doctors'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'clinic_type')) {
                Schema::table($table, function (Blueprint $blueprint) use ($table) {
                    $blueprint->dropColumn('clinic_type');
                });
            }
        }

        $this->recreateDoctorStoredProcedures();
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'clinic_type')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('clinic_type', ['hospital', 'clinic', 'both'])->nullable()->after('is_doctor');
            });
        }

        if (Schema::hasTable('appointments') && ! Schema::hasColumn('appointments', 'clinic_type')) {
            Schema::table('appointments', function (Blueprint $table) {
                $table->enum('clinic_type', ['hospital', 'clinic'])->nullable()->after('department_id');
            });
        }

        if (Schema::hasTable('doctors') && ! Schema::hasColumn('doctors', 'clinic_type')) {
            Schema::table('doctors', function (Blueprint $table) {
                $table->enum('clinic_type', ['hospital', 'clinic'])->nullable()->after('room_no');
            });
        }
    }

    private function recreateDoctorStoredProcedures(): void
    {
        DB::unprepared('
            DROP PROCEDURE IF EXISTS sp_doctor_create;

            CREATE PROCEDURE sp_doctor_create(
                IN p_name VARCHAR(255),
                IN p_gender ENUM("Male", "Female", "Other"),
                IN p_father_name VARCHAR(255),
                IN p_contact_number VARCHAR(255),
                IN p_address TEXT,
                IN p_specialization VARCHAR(255),
                IN p_qualification VARCHAR(255),
                IN p_room_no VARCHAR(255),
                IN p_account_type VARCHAR(255),
                IN p_join_date DATE,
                IN p_active_status BOOLEAN,
                IN p_branch_id BIGINT UNSIGNED,
                IN p_department_id BIGINT UNSIGNED,
                IN p_created_by INT,
                OUT p_doctor_id BIGINT UNSIGNED
            )
            BEGIN
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                START TRANSACTION;

                IF p_name IS NULL OR p_name = "" THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "Doctor name is required";
                END IF;

                IF p_branch_id IS NULL THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "Branch ID is required";
                END IF;

                IF p_department_id IS NULL THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "Department ID is required";
                END IF;

                INSERT INTO doctors (
                    name, gender, father_name, contact_number, address,
                    specialization, qualification, room_no, account_type,
                    join_date, active_status,
                    branch_id, department_id, created_by, created_at, updated_at
                ) VALUES (
                    p_name, p_gender, p_father_name, p_contact_number, p_address,
                    p_specialization, p_qualification, p_room_no, p_account_type,
                    p_join_date, COALESCE(p_active_status, TRUE),
                    p_branch_id, p_department_id, p_created_by, NOW(), NOW()
                );

                SET p_doctor_id = LAST_INSERT_ID();
                COMMIT;
            END
        ');

        DB::unprepared('
            DROP PROCEDURE IF EXISTS sp_doctor_update;

            CREATE PROCEDURE sp_doctor_update(
                IN p_doctor_id BIGINT UNSIGNED,
                IN p_name VARCHAR(255),
                IN p_gender ENUM("Male", "Female", "Other"),
                IN p_father_name VARCHAR(255),
                IN p_contact_number VARCHAR(255),
                IN p_address TEXT,
                IN p_specialization VARCHAR(255),
                IN p_qualification VARCHAR(255),
                IN p_room_no VARCHAR(255),
                IN p_account_type VARCHAR(255),
                IN p_join_date DATE,
                IN p_active_status BOOLEAN,
                IN p_branch_id BIGINT UNSIGNED,
                IN p_department_id BIGINT UNSIGNED,
                IN p_updated_by INT,
                OUT p_success BOOLEAN
            )
            BEGIN
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                START TRANSACTION;

                IF NOT EXISTS (SELECT 1 FROM doctors WHERE id = p_doctor_id AND deleted_at IS NULL) THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "Doctor not found";
                END IF;

                UPDATE doctors SET
                    name = p_name,
                    gender = p_gender,
                    father_name = p_father_name,
                    contact_number = p_contact_number,
                    address = p_address,
                    specialization = p_specialization,
                    qualification = p_qualification,
                    room_no = p_room_no,
                    account_type = p_account_type,
                    join_date = p_join_date,
                    active_status = COALESCE(p_active_status, active_status),
                    branch_id = p_branch_id,
                    department_id = p_department_id,
                    updated_by = p_updated_by,
                    updated_at = NOW()
                WHERE id = p_doctor_id AND deleted_at IS NULL;

                SET p_success = TRUE;
                COMMIT;
            END
        ');
    }
};