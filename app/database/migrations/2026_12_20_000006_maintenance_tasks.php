<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_tasks', function (Blueprint $table): void {
            $table->id();
            $table->string('source')->unique();
            $table->string('title');
            $table->string('owner');
            $table->date('due')->nullable()->index();
            $table->boolean('recurring')->default(false);
            $table->unsignedInteger('version')->default(1);
        });
        Schema::create('maintenance_checks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained('maintenance_tasks');
            $table->foreignId('user_id')->constrained();
            $table->string('owner');
            $table->text('notes');
            $table->timestamp('checked_at');
            $table->date('next_due')->nullable();
        });
        $today = today()->toDateString();
        $monthly = today()->addMonthNoOverflow()->startOfMonth()->toDateString();
        foreach ([
            ['backup', 'Verify database and private media backups', 'Technical lead', $today, true],
            ['restore', 'Restore to an isolated site and download a sample from its permanent link', 'Technical lead', $monthly, true],
            ['roles', 'Review school memberships and administrator access', 'Project coordinator', $monthly, true],
            ['updates', 'Review PHP and dependency updates and test the release', 'Technical lead', $monthly, true],
            ['video', 'Check upload scanning, video playback and captions', 'Technical lead', $monthly, true],
            ['cost', 'Review storage quotas, hosting costs and renewal dates', 'Site owner', $monthly, true],
            ['reports', 'Export monthly usage and reconcile overlaps with other platforms', 'Reporting lead', $monthly, true],
            ['links', 'Check public links, files and permissions against the inventory', 'Publishing lead', $monthly, true],
            ['archive', 'Start monthly checks of guidebook, course, boards and translations through July 2028', 'Translation coordinator', '2027-11-01', false],
            ['archive-close', 'Confirm publication dates, language gaps and final resource links', 'Publishing lead', '2028-07-31', false],
            ['results', 'Verify final results, permanent links and domain renewal', 'Site owner', '2029-02-01', false],
            ['handover', 'Confirm maintenance handover, test successor access and revoke former roles', 'Project coordinator', '2029-02-28', false],
        ] as [$source,$title,$owner,$due,$recurring]) {
            DB::table('maintenance_tasks')->insert(compact('source', 'title', 'owner', 'due', 'recurring'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_checks');
        Schema::dropIfExists('maintenance_tasks');
    }
};
