<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artist_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('active_user_id')->nullable()->unique();
            $table->string('status', 32)->default('pending')->index();

            // Artist Information
            $table->string('artist_display_name', 120);
            $table->text('short_bio');
            $table->json('artistic_styles');

            // External Portfolio & Social Links
            $table->json('portfolio_links');

            // Marketplace Expectations
            $table->text('why_join_quirka');
            $table->boolean('sold_online_before')->default(false);
            $table->string('previous_sales_channels', 500)->nullable();
            $table->text('marketplace_expectations');

            // Policy & Consent Audit Trail
            $table->string('policy_version', 64);
            $table->timestamp('policy_accepted_at');
            $table->timestamp('accuracy_confirmed_at');

            // Review Metadata
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('reapply_eligible_at')->nullable();
            $table->timestamp('submitted_at');

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('artist_applications');
    }
};
