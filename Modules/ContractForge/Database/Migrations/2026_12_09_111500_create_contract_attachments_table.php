<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('contract_attachments')) {
            Schema::create('contract_attachments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();
                $table->string('name');
                $table->string('code', 100);
                $table->string('type', 20)->default('image');
                $table->longText('content')->nullable();
                $table->string('file_path')->nullable();
                $table->string('file_name')->nullable();
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('file_hash', 64)->nullable();
                $table->unsignedSmallInteger('image_width')->nullable()->default(140);
                $table->string('align', 16)->default('center');
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'code'], 'contract_attachments_tenant_code_unique');
            });

            return;
        }

        Schema::table('contract_attachments', function (Blueprint $table) {
            if (Schema::hasColumn('contract_attachments', 'page')) {
                $table->string('page', 191)->nullable()->change();
            }
            if (!Schema::hasColumn('contract_attachments', 'code')) {
                $table->string('code', 100)->nullable()->after('name');
            }
            if (!Schema::hasColumn('contract_attachments', 'type')) {
                $table->string('type', 20)->default('image')->after('code');
            }
            if (!Schema::hasColumn('contract_attachments', 'content')) {
                $table->longText('content')->nullable()->after('type');
            }
            if (!Schema::hasColumn('contract_attachments', 'file_path')) {
                $table->string('file_path')->nullable()->after('content');
            }
            if (!Schema::hasColumn('contract_attachments', 'file_name')) {
                $table->string('file_name')->nullable()->after('file_path');
            }
            if (!Schema::hasColumn('contract_attachments', 'mime_type')) {
                $table->string('mime_type', 120)->nullable()->after('file_name');
            }
            if (!Schema::hasColumn('contract_attachments', 'file_size')) {
                $table->unsignedBigInteger('file_size')->nullable()->after('mime_type');
            }
            if (!Schema::hasColumn('contract_attachments', 'file_hash')) {
                $table->string('file_hash', 64)->nullable()->after('file_size');
            }
            if (!Schema::hasColumn('contract_attachments', 'image_width')) {
                $table->unsignedSmallInteger('image_width')->nullable()->default(140)->after('file_hash');
            }
            if (!Schema::hasColumn('contract_attachments', 'align')) {
                $table->string('align', 16)->default('center')->after('image_width');
            }
        });
    }

    public function down(): void
    {
        // Additive migration; do not drop table owned by earlier migration
    }
};
