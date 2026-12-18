<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                $cols = [
                    'delivery_address' => fn () => $table->text('delivery_address')->nullable()->after('pickup_time'),
                    'delivery_lat' => fn () => $table->decimal('delivery_lat', 10, 7)->nullable()->after('delivery_address'),
                    'delivery_lng' => fn () => $table->decimal('delivery_lng', 10, 7)->nullable()->after('delivery_lat'),
                    'delivery_fee' => fn () => $table->decimal('delivery_fee', 10, 2)->default(0)->after('soup_extra'),
                    'is_cod' => fn () => $table->boolean('is_cod')->default(false)->after('payment_method'),
                    'cod_expected_amount' => fn () => $table->decimal('cod_expected_amount', 10, 2)->nullable()->after('is_cod'),
                    'cod_collected_amount' => fn () => $table->decimal('cod_collected_amount', 10, 2)->nullable()->after('cod_expected_amount'),
                    'cod_change_amount' => fn () => $table->decimal('cod_change_amount', 10, 2)->nullable()->after('cod_collected_amount'),
                    'cod_remitted_at' => fn () => $table->timestamp('cod_remitted_at')->nullable()->after('cod_change_amount'),
                    'cod_settlement_id' => fn () => $table->unsignedBigInteger('cod_settlement_id')->nullable()->after('cod_remitted_at')->index(),
                    'rider_status' => fn () => $table->string('rider_status', 32)->nullable()->after('kitchen_step')->index(),
                    'rider_user_id' => fn () => $table->unsignedBigInteger('rider_user_id')->nullable()->after('rider_status')->index(),
                    'rider_name' => fn () => $table->string('rider_name', 120)->nullable()->after('rider_user_id'),
                    'rider_phone' => fn () => $table->string('rider_phone', 40)->nullable()->after('rider_name'),
                    'rider_lat' => fn () => $table->decimal('rider_lat', 10, 7)->nullable()->after('rider_phone'),
                    'rider_lng' => fn () => $table->decimal('rider_lng', 10, 7)->nullable()->after('rider_lat'),
                    'rider_location_updated_at' => fn () => $table->timestamp('rider_location_updated_at')->nullable()->after('rider_lng'),
                    'rider_assigned_at' => fn () => $table->timestamp('rider_assigned_at')->nullable()->after('rider_location_updated_at'),
                    'rider_picked_up_at' => fn () => $table->timestamp('rider_picked_up_at')->nullable()->after('rider_assigned_at'),
                    'rider_arrived_at' => fn () => $table->timestamp('rider_arrived_at')->nullable()->after('rider_picked_up_at'),
                    'rider_delivered_at' => fn () => $table->timestamp('rider_delivered_at')->nullable()->after('rider_arrived_at'),
                    'pod_mode' => fn () => $table->string('pod_mode', 32)->nullable()->after('rider_delivered_at'),
                    'pod_photo_url' => fn () => $table->string('pod_photo_url', 500)->nullable()->after('pod_mode'),
                    'pod_lat' => fn () => $table->decimal('pod_lat', 10, 7)->nullable()->after('pod_photo_url'),
                    'pod_lng' => fn () => $table->decimal('pod_lng', 10, 7)->nullable()->after('pod_lat'),
                    'pod_note' => fn () => $table->text('pod_note')->nullable()->after('pod_lng'),
                ];

                foreach ($cols as $name => $define) {
                    if (!Schema::hasColumn('orders', $name)) {
                        $define();
                    }
                }
            });
        }

        if (Schema::hasTable('chat_messages')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                if (!Schema::hasColumn('chat_messages', 'sender_role')) {
                    $table->string('sender_role', 24)->nullable()->after('sender')->index();
                }
            });
        }

        if (!Schema::hasTable('rider_cod_settlements')) {
            Schema::create('rider_cod_settlements', function (Blueprint $table) {
                $table->id();
                $table->string('settlement_no', 64)->unique();
                $table->unsignedBigInteger('rider_user_id')->nullable()->index();
                $table->string('rider_name', 120)->nullable();
                $table->integer('orders_count')->default(0);
                $table->decimal('total_cash_amount', 12, 2)->default(0);
                $table->decimal('total_transfer_amount', 12, 2)->default(0);
                $table->string('received_by_name', 120)->nullable();
                $table->text('order_nos_json')->nullable();
                $table->text('note')->nullable();
                $table->timestamp('remitted_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('rider_cod_settlements')) {
            Schema::dropIfExists('rider_cod_settlements');
        }

        if (Schema::hasTable('chat_messages') && Schema::hasColumn('chat_messages', 'sender_role')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                $table->dropColumn('sender_role');
            });
        }

        if (Schema::hasTable('orders')) {
            $dropCols = [
                'delivery_address', 'delivery_lat', 'delivery_lng', 'delivery_fee',
                'is_cod', 'cod_expected_amount', 'cod_collected_amount', 'cod_change_amount',
                'cod_remitted_at', 'cod_settlement_id',
                'rider_status', 'rider_user_id', 'rider_name', 'rider_phone',
                'rider_lat', 'rider_lng', 'rider_location_updated_at',
                'rider_assigned_at', 'rider_picked_up_at', 'rider_arrived_at', 'rider_delivered_at',
                'pod_mode', 'pod_photo_url', 'pod_lat', 'pod_lng', 'pod_note',
            ];
            Schema::table('orders', function (Blueprint $table) use ($dropCols) {
                $existing = array_values(array_filter($dropCols, fn ($c) => Schema::hasColumn('orders', $c)));
                if (!empty($existing)) {
                    $table->dropColumn($existing);
                }
            });
        }
    }
};
