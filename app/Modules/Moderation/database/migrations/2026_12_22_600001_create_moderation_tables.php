<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Issue #12: moderation. This adds:
//   - "suspended_at" on users, so a moderator can suspend someone
//   - "reports", for reports about a listing, a listing photo or a request
//   - "blocks", for people who have blocked each other
//   - "audit_logs", a record of everything moderators and admins do, which nobody can change
return new class extends Migration
{
    // This part runs when I set up or update the database.
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // When a moderator suspended them. Empty means they're not suspended.
            $table->timestamp('suspended_at')->nullable();
        });

        Schema::create('reports', function (Blueprint $table) {
            // A number that identifies each report.
            $table->id();

            // Who made the report. If they delete their account, their reports go too.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // What was reported: the kind of item ("listing", "listing_photo" or "food_request")
            // and its id. There's no foreign key, because the id can point at three tables.
            $table->string('reportable_type', 30);
            $table->unsignedBigInteger('reportable_id');

            // Why they reported it (see the ReportReason enum), and an optional note.
            $table->string('reason', 30);
            $table->text('note')->nullable();

            // "open" until a moderator deals with it, then "dismissed" or "actioned".
            $table->string('status', 20)->default('open');

            // Which moderator dealt with it, and when. If the moderator's account is deleted,
            // this just goes empty (the audit log still has the details).
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();

            // When the row was made and last changed.
            $table->timestamps();

            // Each person can only report each item once.
            $table->unique(['user_id', 'reportable_type', 'reportable_id']);

            // Makes "the open reports about this item" quick for the queue.
            $table->index(['reportable_type', 'reportable_id', 'status']);
        });

        Schema::create('blocks', function (Blueprint $table) {
            // A number that identifies each block.
            $table->id();

            // Who blocked, and who they blocked. If either account is deleted, the block goes too.
            $table->foreignId('blocker_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();

            // Where they blocked the person from, e.g. "Listing: Tins of chickpeas".
            // The "Blocked people" page shows this, not the person's name, because the app
            // never shows a donor's or requester's name to other people.
            $table->string('blocked_from', 120);

            // When they blocked them.
            $table->timestamp('created_at')->nullable();

            // Each person can only block someone once.
            $table->unique(['blocker_id', 'blocked_id']);

            // Makes "who has blocked me" quick, for hiding their listings.
            $table->index('blocked_id');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            // A number that identifies each entry.
            $table->id();

            // Who did it. If their account is deleted this goes empty, and the page shows
            // "deleted user", but the entry itself is kept.
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();

            // What they did (see the AuditAction enum).
            $table->string('action', 40);

            // Which item it was done to, e.g. "listing" and 12. Empty for things like a role change.
            // No foreign key, so the entry stays even if the item is deleted later.
            $table->string('subject_type', 30)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();

            // Which user it affected, if any. Empty (shown as "deleted user") if their account is deleted.
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();

            // A few extra facts, e.g. the old and new role, or the listing's title. Never names or emails.
            $table->json('details');

            // When it happened. There's no "updated_at", because entries never change.
            $table->timestamp('created_at');

            // Makes the newest-first list quick.
            $table->index('created_at');
        });

        // Nobody can edit or delete an audit log entry, not even with SQL.
        // This database trigger runs before every UPDATE or DELETE on audit_logs and stops it.
        // The only change it lets through is the database itself setting actor_id or
        // target_user_id to empty when that user's account is deleted (the nullOnDelete above).
        // "OR REPLACE" is needed because "migrate:fresh" drops tables but not functions.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION audit_logs_read_only() RETURNS trigger AS $$
            BEGIN
                -- Deleting is never allowed.
                IF TG_OP = 'DELETE' THEN
                    RAISE EXCEPTION 'Audit log entries cannot be deleted';
                END IF;

                -- actor_id and target_user_id can only change to empty (an account was deleted),
                -- and every other column must stay exactly the same.
                IF (NEW.actor_id IS NOT NULL AND NEW.actor_id IS DISTINCT FROM OLD.actor_id)
                    OR (NEW.target_user_id IS NOT NULL AND NEW.target_user_id IS DISTINCT FROM OLD.target_user_id)
                    OR (to_jsonb(NEW) - 'actor_id' - 'target_user_id') <> (to_jsonb(OLD) - 'actor_id' - 'target_user_id') THEN
                    RAISE EXCEPTION 'Audit log entries cannot be changed';
                END IF;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER audit_logs_read_only
                BEFORE UPDATE OR DELETE ON audit_logs
                FOR EACH ROW EXECUTE FUNCTION audit_logs_read_only();
        SQL);
    }

    // This part runs if I undo it. It removes everything above.
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        DB::unprepared('DROP FUNCTION IF EXISTS audit_logs_read_only()');
        Schema::dropIfExists('blocks');
        Schema::dropIfExists('reports');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('suspended_at');
        });
    }
};
