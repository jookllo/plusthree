<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('newsletters', function (Blueprint $table): void {
            $table->id();
            $table->string('subject', 200);
            $table->string('preheader', 200)->nullable();
            $table->string('template', 20)->default('digest');
            $table->longText('intro')->nullable();
            $table->longText('body')->nullable();
            $table->boolean('include_jobs')->default(true);
            $table->boolean('include_articles')->default(true);
            $table->boolean('include_events')->default(true);
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('recipients_count')->default(0);
            $table->unsignedInteger('delivered_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletters');
    }
};
