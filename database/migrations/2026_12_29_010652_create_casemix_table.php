<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('claim_files', function (Blueprint $table) {
            $table->id('claim_files_id');
            $table->foreignId('unit_id')->constrained('units', 'unit_id')->restrictOnDelete();
            $table->string('visit_id', 50)->unique();
            $table->string('no_rm', 30);
            $table->string('patient_name', 150);
            $table->string('no_sep', 50)->nullable();
            $table->string('guarantor_name', 50)->nullable();
            $table->date('service_date');
            $table->enum('status', [
                'menunggu_sep',
                'belum_lengkap',
                'terkumpul',
                'perlu_revisi',
                'terverifikasi',
            ])->default('menunggu_sep');
            $table->text('general_note')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users', 'user_id')->restrictOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users', 'user_id')->restrictOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users', 'user_id')->restrictOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('updated_at')->nullable()->precision(6);
            $table->timestamp('simrs_synced_at')->nullable();

            $table->index(['unit_id', 'service_date', 'status'], 'claim_files_unit_date_status_idx');
            $table->index(['service_date', 'status', 'unit_id'], 'claim_files_date_status_unit_idx');
            $table->index('no_rm', 'claim_files_no_rm_idx');
        });

        Schema::create('master_checklists', function (Blueprint $table) {
            $table->id('checklist_id');
            $table->string('unit_type', 30);
            $table->string('document_name', 150);
            $table->boolean('is_mandatory')->default(true);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users', 'user_id')->restrictOnDelete();

            $table->index(['unit_type', 'is_active', 'is_mandatory'], 'master_checklists_type_active_mandatory_idx');
        });

        Schema::create('claim_file_checklists', function (Blueprint $table) {
            $table->id('checklist_item_id');
            $table->foreignId('claim_files_id')->constrained('claim_files', 'claim_files_id')->restrictOnDelete();
            $table->foreignId('checklist_id')->nullable()->constrained('master_checklists', 'checklist_id')->restrictOnDelete();
            $table->string('document_name', 150);
            $table->boolean('is_custom')->default(false);
            $table->boolean('is_checked')->default(false);
            $table->text('missing_reason')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users', 'user_id')->restrictOnDelete();
            $table->timestamp('updated_at')->nullable()->precision(6);

            $table->unique(['claim_files_id', 'checklist_id'], 'claim_file_checklists_claim_master_uq');
            $table->index(['claim_files_id', 'is_checked'], 'claim_file_checklists_claim_checked_idx');
        });

        Schema::create('claim_feedbacks', function (Blueprint $table) {
            $table->id('feedback_id');
            $table->foreignId('claim_files_id')->constrained('claim_files', 'claim_files_id')->restrictOnDelete();
            $table->foreignId('sender_id')->constrained('users', 'user_id')->restrictOnDelete();
            $table->text('message');
            $table->timestamp('created_at')->nullable();

            $table->index(['claim_files_id', 'created_at'], 'claim_feedbacks_claim_created_idx');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id('notification_id');
            $table->foreignId('claim_files_id')->constrained('claim_files', 'claim_files_id')->restrictOnDelete();
            $table->foreignId('recipient_id')->constrained('users', 'user_id')->restrictOnDelete();
            $table->string('alert_type', 50);
            $table->string('title', 150);
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable();

            $table->index(['recipient_id', 'is_read', 'created_at'], 'notifications_recipient_read_created_idx');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id('audit_logs_id');
            $table->foreignId('claim_files_id')->nullable()->constrained('claim_files', 'claim_files_id')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users', 'user_id')->restrictOnDelete();
            $table->string('action', 50);
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['claim_files_id', 'created_at'], 'audit_logs_claim_created_idx');
            $table->index(['user_id', 'created_at'], 'audit_logs_user_created_idx');
            $table->index(['action', 'created_at'], 'audit_logs_action_created_idx');
        });

        Schema::create('claim_scan_files', function (Blueprint $table) {
            $table->id('scan_id');
            $table->foreignId('claim_files_id')->constrained('claim_files', 'claim_files_id')->restrictOnDelete();
            $table->string('verified_status', 30);
            $table->string('doc_type', 100);
            $table->string('original_filename', 255);
            $table->string('storage_bucket', 100);
            $table->string('storage_key', 500);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size_bytes');
            $table->string('sha256_hash', 64);
            $table->foreignId('uploaded_by')->constrained('users', 'user_id')->restrictOnDelete();
            $table->timestamp('uploaded_at');
            $table->boolean('is_active')->default(true);

            $table->unique(['storage_bucket', 'storage_key'], 'claim_scan_files_bucket_key_uq');
            $table->index(['claim_files_id', 'is_active'], 'claim_scan_files_claim_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claim_scan_files');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('claim_feedbacks');
        Schema::dropIfExists('claim_file_checklists');
        Schema::dropIfExists('master_checklists');
        Schema::dropIfExists('claim_files');
    }
};