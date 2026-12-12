<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Almost every show/update/delete request looks records up by external_id,
 * which had no index on any table (full table scan per lookup).
 */
return new class () extends Migration {
    private const TABLES = [
        'absences', 'activities', 'appointments', 'clients', 'comments', 'contacts', 'departments',
        'documents', 'industries', 'invoices', 'invoice_lines', 'leads', 'offers', 'payments',
        'permissions', 'products', 'projects', 'roles', 'statuses', 'tasks', 'users',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            if (Schema::hasColumn($name, 'external_id')) {
                Schema::table($name, static function (Blueprint $table): void {
                    $table->index('external_id');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            if (Schema::hasColumn($name, 'external_id')) {
                Schema::table($name, static function (Blueprint $table): void {
                    $table->dropIndex(['external_id']);
                });
            }
        }
    }
};
