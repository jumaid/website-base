<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marketing (MKT-001 → MKT-008): campaigns with their platforms and manual results;
 * customer segments; and promotional messages sent to a segment with a per-recipient log.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('campaign_platforms', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('campaign_platforms')->insert(array_map(
            fn (array $platform): array => $platform + ['is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            [
                ['code' => 'INSTAGRAM', 'name' => 'Instagram'],
                ['code' => 'FACEBOOK', 'name' => 'Facebook'],
                ['code' => 'TIKTOK', 'name' => 'TikTok'],
                ['code' => 'X', 'name' => 'X'],
            ],
        ));

        Schema::create('marketing_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->string('name');
            $table->string('objective', 30)->default('sales');
            $table->string('status', 20)->default('planned');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->decimal('budget_amount', 15, 4)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamps();

            $table->index(['status', 'starts_on']);
        });

        Schema::create('marketing_campaign_platform', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marketing_campaign_id')->constrained('marketing_campaigns')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('campaign_platform_id')->constrained('campaign_platforms')->cascadeOnDelete()->cascadeOnUpdate();
            $table->timestamps();

            $table->unique(['marketing_campaign_id', 'campaign_platform_id'], 'campaign_platform_unique');
        });

        Schema::create('campaign_metrics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marketing_campaign_id')->constrained('marketing_campaigns')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('campaign_platform_id')->nullable()->constrained('campaign_platforms')->nullOnDelete()->cascadeOnUpdate();
            $table->date('recorded_on');
            $table->unsignedBigInteger('impressions')->nullable();
            $table->unsignedBigInteger('reach')->nullable();
            $table->unsignedBigInteger('clicks')->nullable();
            $table->unsignedBigInteger('engagements')->nullable();
            $table->unsignedInteger('orders')->nullable();
            $table->decimal('revenue', 15, 4)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamps();

            $table->index(['marketing_campaign_id', 'recorded_on']);
        });

        Schema::create('customer_segments', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('rules');
            $table->timestamps();
        });

        Schema::create('marketing_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marketing_campaign_id')->nullable()->constrained('marketing_campaigns')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('customer_segment_id')->nullable()->constrained('customer_segments')->nullOnDelete()->cascadeOnUpdate();
            $table->string('audience_label');
            $table->string('subject');
            $table->text('body');
            $table->string('link_url', 2048)->nullable();
            $table->json('channels');
            $table->string('status', 20)->default('queued');
            $table->unsignedInteger('recipients_count')->default(0);
            $table->unsignedInteger('emails_count')->default(0);
            $table->unsignedInteger('pushes_count')->default(0);
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('marketing_message_recipients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marketing_message_id')->constrained('marketing_messages')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('newsletter_subscriber_id')->nullable()->constrained('newsletter_subscribers')->nullOnDelete()->cascadeOnUpdate();
            $table->string('email')->nullable();
            $table->boolean('emailed')->default(false);
            $table->boolean('pushed')->default(false);
            $table->timestamps();

            $table->unique(['marketing_message_id', 'customer_id'], 'marketing_recipient_customer_unique');
            $table->unique(['marketing_message_id', 'newsletter_subscriber_id'], 'marketing_recipient_subscriber_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marketing_message_recipients');
        Schema::dropIfExists('marketing_messages');
        Schema::dropIfExists('customer_segments');

        Schema::dropIfExists('campaign_metrics');
        Schema::dropIfExists('marketing_campaign_platform');
        Schema::dropIfExists('marketing_campaigns');
        Schema::dropIfExists('campaign_platforms');
    }
};
